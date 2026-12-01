<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Enums\ReportPeriod;

use App\Conversations\StatisticsConversation;

use App\Formatters\StatisticsFormatter;

use App\Keyboards\StatisticsKeyboard;

use App\Repositories\UserRepository;

use App\Services\StatisticsService;
use App\Services\SessionService;

use SergiX44\Nutgram\Nutgram;

use GuzzleHttp\Exception\ClientException;

use DomainException;
use RuntimeException;
use PDO;

final class StatisticsHandler
{
    public function __construct(
        private readonly StatisticsService $statisticsService,
        private readonly StatisticsConversation $conversation,
        private readonly UserRepository $userRepository,
        private readonly SessionService $sessionService,
        private readonly PDO $pdo
    ) {
    }

    public function showMenu(Nutgram $bot): void
    {
        $bot->sendMessage(
            text: "📊 Статистика заработка\n\n"
            . "Выберите интересующий период:",

            reply_markup: StatisticsKeyboard::periods()
        );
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
                    || str_contains(
                        $body,
                        'query ID is invalid'
                    )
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

            $bot->sendMessage(
                'Сначала отправьте /start'
            );

            return;
        }

        $data = $bot->callbackQuery()?->data ?? '';

        // Используем общую блокировку диалогов.

        $lockName = 'wallpaper_order_' . $user->id;

        $stmt = $this->pdo->prepare(
            'SELECT GET_LOCK(:name, 5)'
        );

        $stmt->execute([
            'name' => $lockName
        ]);

        if ((int) $stmt->fetchColumn() !== 1) {

            throw new RuntimeException(
                'Не удалось заблокировать диалог'
            );
        }

        try {

            if (
                $this->sessionService->get($user->id)
                !== null
            ) {

                throw new DomainException(
                    'Сначала завершите текущий диалог '
                    . 'или отправьте /cancel'
                );
            }

            if ($data === 'statistics:menu') {

                $this->showMenu($bot);

                return;
            }

            if ($data === 'statistics:custom') {

                $this->conversation->start(
                    $bot,
                    $user->id
                );

                return;
            }

            if (preg_match(
                '/^statistics:period:([a-z_]+)$/D',
                $data,
                $matches
            )) {

                $period = ReportPeriod::tryFrom(
                    $matches[1]
                );

                if (
                    $period === null
                    || $period === ReportPeriod::Custom
                ) {

                    throw new DomainException(
                        'Некорректный период'
                    );
                }

                $this->showStatistics(
                    $bot,
                    $user->id,
                    $period
                );

                return;
            }

            throw new DomainException(
                'Неизвестное действие'
            );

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

    private function showStatistics(
        Nutgram $bot,
        int $userId,
        ReportPeriod $period
    ): void {

        $statistics = $this->statisticsService
            ->getStatistics(
                $userId,
                $period
            );

        $bot->sendMessage(
            text: StatisticsFormatter::format(
                $statistics
            ),

            reply_markup: StatisticsKeyboard::result()
        );
    }
}