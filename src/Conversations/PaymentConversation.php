<?php

declare(strict_types=1);

namespace App\Conversations;

use App\Enums\ConversationStep;
use App\Enums\OrderStatus;
use App\Enums\PaymentType;

use App\Keyboards\MainKeyboard;
use App\Keyboards\PaymentKeyboard;

use App\Models\UserSession;

use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SessionService;

use App\Support\Money;

use SergiX44\Nutgram\Nutgram;

use InvalidArgumentException;
use DomainException;

final class PaymentConversation
{
    public function __construct(
        private readonly SessionService $sessionService,
        private readonly PaymentService $paymentService,
        private readonly OrderService $orderService
    ) {
    }

    public function start(
        Nutgram $bot,
        int $userId,
        int $orderId,
        bool $payRemaining = false
    ): void {

        if ($this->sessionService->get($userId) !== null) {
            throw new DomainException(
                'Сначала завершите текущий диалог '
                . 'или отправьте /cancel'
            );
        }

        $order = $this->orderService->getOrder(
            $orderId,
            $userId
        );

        if ($order === null) {
            throw new DomainException(
                'Заказ не найден'
            );
        }

        if ($order->status === OrderStatus::Cancelled) {
            throw new DomainException(
                'Заказ отменён'
            );
        }

        $summary = $this->paymentService->getSummary(
            $orderId,
            $userId
        );

        if ($summary->isFullyPaid()) {
            throw new DomainException(
                'Заказ уже полностью оплачен'
            );
        }

        $payload = [
            'order_id' => $orderId,

            'request_id' => bin2hex(random_bytes(16)),

            'amount' => null,

            'payment_type' => null
        ];

        if ($payRemaining) {

            $payload['amount'] = Money::toDecimal(
                $summary->remainingKopecks()
            );

            $this->sessionService->next(
                $userId,
                ConversationStep::PaymentMethod,
                $payload
            );

            $bot->sendMessage(
                text: 'Сумма оплаты: '
                . $summary->formattedRemaining()
                . "\n\nВыберите способ оплаты:",

                reply_markup: PaymentKeyboard::methods()
            );

            return;
        }

        $this->sessionService->next(
            $userId,
            ConversationStep::PaymentAmount,
            $payload
        );

        $bot->sendMessage(
            text: "💰 Регистрация оплаты\n\n"
            . "Заказ №{$orderId}\n"
            . "Объект: {$order->objectName}\n"
            . 'Остаток: '
            . $summary->formattedRemaining()
            . "\n\nВведите полученную сумму:",

            reply_markup: PaymentKeyboard::cancel()
        );
    }

    public function handle(
        Nutgram $bot,
        int $userId,
        UserSession $session,
        string $text
    ): void {

        $payload = $session->payload;

        $messageId = $bot->message()->message_id;

        if (
            $messageId
            <= ($payload['last_message_id'] ?? 0)
        ) {
            return;
        }

        $payload['last_message_id'] = $messageId;

        try {

            match ($session->currentStep) {

                ConversationStep::PaymentAmount =>
                $this->enterAmount(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                ConversationStep::PaymentMethod =>
                $this->selectMethod(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                ConversationStep::PaymentConfirm =>
                $this->confirm(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                default => throw new DomainException(
                    'Неизвестный этап оплаты'
                )
            };

        } catch (
        InvalidArgumentException |
        DomainException $exception
        ) {

            $bot->sendMessage(
                '⚠️ ' . $exception->getMessage()
            );
        }
    }

    private function enterAmount(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        $amount = Money::toKopecks($text);

        if ($amount <= 0) {

            throw new InvalidArgumentException(
                'Сумма должна быть больше нуля'
            );
        }

        $summary = $this->paymentService->getSummary(
            $payload['order_id'],
            $userId
        );

        if ($amount > $summary->remainingKopecks()) {

            throw new DomainException(
                'Сумма превышает задолженность. '
                . 'Максимум: '
                . $summary->formattedRemaining()
            );
        }

        $payload['amount'] = Money::toDecimal($amount);

        $this->sessionService->next(
            $userId,
            ConversationStep::PaymentMethod,
            $payload
        );

        $bot->sendMessage(
            text: 'Выберите способ оплаты:',

            reply_markup: PaymentKeyboard::methods()
        );
    }

    private function selectMethod(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        $type = PaymentKeyboard::parseType($text);

        if ($type === null) {

            throw new InvalidArgumentException(
                'Выберите способ оплаты с помощью кнопок'
            );
        }

        $payload['payment_type'] = $type->value;

        $summary = $this->paymentService->getSummary(
            $payload['order_id'],
            $userId
        );

        $amount = Money::toKopecks(
            $payload['amount']
        );

        if ($amount > $summary->remainingKopecks()) {
            throw new DomainException(
                'Задолженность изменилась. '
                . 'Отмените диалог и начните оплату заново.'
            );
        }

        $remaining = $summary->remainingKopecks()
            - $amount;

        $this->sessionService->next(
            $userId,
            ConversationStep::PaymentConfirm,
            $payload
        );

        $message = "Подтвердите получение оплаты\n\n";

        $message .= "Заказ №{$payload['order_id']}\n";

        $message .= 'Сумма: '
            . Money::format($amount) . "\n";

        $message .= 'Способ: '
            . $type->label() . "\n\n";

        $message .= 'Остаток после оплаты: '
            . Money::format($remaining);

        $bot->sendMessage(
            text: $message,

            reply_markup: PaymentKeyboard::confirm()
        );
    }

    private function confirm(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        if ($text !== PaymentKeyboard::CONFIRM) {

            throw new InvalidArgumentException(
                'Подтвердите или отмените оплату'
            );
        }

        $payment = $this->paymentService->addPayment(
            orderId: $payload['order_id'],

            userId: $userId,

            amount: $payload['amount'],

            paymentType: PaymentType::from(
                $payload['payment_type']
            ),

            requestId: $payload['request_id']
        );

        $summary = $this->paymentService->getSummary(
            $payload['order_id'],
            $userId
        );

        $this->sessionService->clear($userId);

        $message = "✅ Оплата зарегистрирована!\n\n";

        $message .= "Платёж №{$payment->id}\n";

        $message .= "Заказ №{$payment->orderId}\n";

        $message .= 'Сумма: '
            . $payment->formattedAmount() . "\n";

        $message .= 'Способ: '
            . $payment->paymentType->label() . "\n\n";

        $message .= 'Стоимость заказа: '
            . $summary->formattedTotal() . "\n";

        $message .= 'Всего получено: '
            . $summary->formattedPaid() . "\n";

        $message .= 'Остаток: '
            . $summary->formattedRemaining() . "\n";

        if ($summary->isFullyPaid()) {
            $message .= "\n✅ Заказ полностью оплачен";
        }

        $bot->sendMessage(
            text: $message,

            reply_markup: MainKeyboard::make()
        );
    }
}