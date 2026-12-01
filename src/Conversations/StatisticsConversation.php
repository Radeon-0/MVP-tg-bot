<?php

declare(strict_types=1);

namespace App\Conversations;

use App\Enums\ConversationStep;

use App\Models\UserSession;

use App\Keyboards\MainKeyboard;
use App\Keyboards\StatisticsKeyboard;

use App\Formatters\StatisticsFormatter;

use App\Services\SessionService;
use App\Services\StatisticsService;

use SergiX44\Nutgram\Nutgram;

use InvalidArgumentException;
use DomainException;

final class StatisticsConversation
{
    public function __construct(
        private readonly SessionService $sessionService,
        private readonly StatisticsService $statisticsService
    ) {
    }

    public function start(
        Nutgram $bot,
        int $userId
    ): void {

        if (
            $this->sessionService->get($userId)
            !== null
        ) {

            throw new DomainException(
                'Сначала завершите текущий диалог '
                . 'или отправьте /cancel'
            );
        }

        $this->sessionService->next(
            $userId,

            ConversationStep::StatisticsStartDate,

            [
                'start_date' => null,
                'end_date' => null
            ]
        );

        $bot->sendMessage(
            text: "📅 Выбор периода\n\n"
            . "Введите начальную дату.\n\n"
            . "Формат: ДД.ММ.ГГГГ\n"
            . "Например: 01.11.2026",

            reply_markup: StatisticsKeyboard::cancel()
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

                ConversationStep::StatisticsStartDate =>
                $this->enterStartDate(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                ConversationStep::StatisticsEndDate =>
                $this->enterEndDate(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                default => throw new DomainException(
                    'Неизвестный этап диалога статистики'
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

    private function enterStartDate(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        $text = trim($text);

        // Проверяем корректность введённой даты.
        // Используем существующий StatisticsService.

        $this->statisticsService->getCustomRange(
            $text,
            $text
        );

        $payload['start_date'] = $text;

        $this->sessionService->next(
            $userId,

            ConversationStep::StatisticsEndDate,

            $payload
        );

        $bot->sendMessage(
            text: "Начальная дата: {$text}\n\n"
            . "Введите конечную дату:\n\n"
            . "Формат: ДД.ММ.ГГГГ",

            reply_markup: StatisticsKeyboard::cancel()
        );
    }

    private function enterEndDate(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        $text = trim($text);

        $statistics = $this->statisticsService
            ->getCustomStatistics(
                userId: $userId,

                startDate: $payload['start_date'],

                endDate: $text
            );

        $message = StatisticsFormatter::format(
            $statistics
        );

        $bot->sendMessage(
            text: $message,

            reply_markup: MainKeyboard::make()
        );

        $this->sessionService->clear($userId);

        $bot->sendMessage(
            text: 'Посмотреть статистику за другой период:',

            reply_markup: StatisticsKeyboard::result()
        );
    }
}