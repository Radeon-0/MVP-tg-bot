<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Conversations\PaymentConversation;

use App\Repositories\UserRepository;

use App\Services\PaymentService;
use App\Services\SessionService;

use SergiX44\Nutgram\Nutgram;

use GuzzleHttp\Exception\ClientException;

use DomainException;
use RuntimeException;
use PDO;

final class PaymentHandler
{
    public function __construct(
        private readonly PaymentConversation $conversation,
        private readonly PaymentService $paymentService,
        private readonly UserRepository $userRepository,
        private readonly SessionService $sessionService,
        private readonly PDO $pdo
    ) {
    }

    public function callback(Nutgram $bot): void
    {
        try {
            $bot->answerCallbackQuery();

        } catch (ClientException $exception) {

            $response = $exception->getResponse();

            $body = (string) $response?->getBody();

            if (
                $response?->getStatusCode() === 400
                && (
                    str_contains($body, 'query is too old')
                    || str_contains($body, 'query ID is invalid')
                )
            ) {
                return;
            }

            throw $exception;
        }

        $telegramUser = $bot->user();

        if (
            $telegramUser === null
            || $bot->chatId() !== $telegramUser->id
        ) {
            return;
        }

        $user = $this->userRepository->findByTelegramId(
            $telegramUser->id
        );

        if ($user === null) {

            $bot->sendMessage('Сначала отправьте /start');

            return;
        }

        $data = $bot->callbackQuery()?->data ?? '';

        if (!preg_match(
            '/^payment:(add|remaining|history):([1-9]\d*)$/D',
            $data,
            $matches
        )) {
            return;
        }

        $action = $matches[1];

        $orderId = (int) $matches[2];

        // Используем ту же блокировку, что и OrderConversation.

        $lockName = 'wallpaper_order_' . $user->id;

        $stmt = $this->pdo->prepare(
            'SELECT GET_LOCK(:name, 5)'
        );

        $stmt->execute(['name' => $lockName]);

        if ((int) $stmt->fetchColumn() !== 1) {

            throw new RuntimeException(
                'Не удалось заблокировать диалог'
            );
        }

        try {

            if ($this->sessionService->get($user->id) !== null) {

                throw new DomainException(
                    'Сначала завершите текущий диалог '
                    . 'или отправьте /cancel'
                );
            }

            switch ($action) {

                case 'add':

                    $this->conversation->start(
                        $bot,
                        $user->id,
                        $orderId
                    );

                    break;

                case 'remaining':

                    $this->conversation->start(
                        $bot,
                        $user->id,
                        $orderId,
                        true
                    );

                    break;

                case 'history':

                    $this->showHistory(
                        $bot,
                        $orderId,
                        $user->id
                    );

                    break;
            }

        } catch (DomainException $exception) {

            $bot->sendMessage(
                '⚠️ ' . $exception->getMessage()
            );

        } finally {

            $stmt = $this->pdo->prepare(
                'SELECT RELEASE_LOCK(:name)'
            );

            $stmt->execute([
                'name' => $lockName
            ]);
        }
    }

    private function showHistory(
        Nutgram $bot,
        int $orderId,
        int $userId
    ): void {

        $summary = $this->paymentService->getSummary(
            $orderId,
            $userId
        );

        $payments = $this->paymentService->getPayments(
            $orderId,
            $userId
        );

        $message = "📜 История платежей\n";

        $message .= "Заказ №{$orderId}\n\n";

        if ($payments === []) {

            $message .= "Платежей пока нет.\n\n";
        }

        foreach (array_slice($payments, 0, 10) as $payment) {

            $message .= $payment->paymentType->icon()
                . ' Платёж №'
                . $payment->id . "\n";

            $message .= 'Сумма: '
                . $payment->formattedAmount() . "\n";

            $message .= 'Способ: '
                . $payment->paymentType->label() . "\n";

            $message .= "Дата: {$payment->paidAt} UTC\n";

            if ($payment->notes !== null) {

                $message .= 'Комментарий: '
                    . mb_strimwidth(
                        $payment->notes,
                        0,
                        80,
                        '…'
                    ) . "\n";
            }

            $message .= "\n";
        }

        if (count($payments) > 10) {

            $message .= "Показаны 10 последних платежей.\n\n";
        }

        $message .= 'Всего платежей: '
            . $summary->paymentCount . "\n";

        $message .= 'Стоимость: '
            . $summary->formattedTotal() . "\n";

        $message .= 'Получено: '
            . $summary->formattedPaid() . "\n";

        $message .= 'Остаток: '
            . $summary->formattedRemaining();

        $bot->sendMessage($message);
    }
}