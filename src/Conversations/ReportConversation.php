<?php

declare(strict_types=1);

namespace App\Conversations;

use App\Enums\ConversationStep;

use App\Models\UserSession;

use App\Keyboards\MainKeyboard;
use App\Keyboards\ReportKeyboard;

use App\Services\SessionService;
use App\Services\StatisticsService;
use App\Services\ReportService;

use App\Reports\ReportSender;

use SergiX44\Nutgram\Nutgram;

use InvalidArgumentException;
use DomainException;

final class ReportConversation
{
    public function __construct(
        private readonly SessionService $sessionService,
        private readonly StatisticsService $statisticsService,
        private readonly ReportService $reportService,
        private readonly ReportSender $reportSender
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

            ConversationStep::ReportStartDate,

            [
                'start_date' => null
            ]
        );

        $bot->sendMessage(
            text: "📊 Excel-отчёт\n\n"
            . "Введите начальную дату.\n\n"
            . "Формат: ДД.ММ.ГГГГ\n"
            . "Например: 01.11.2026",

            reply_markup: ReportKeyboard::cancel()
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

                ConversationStep::ReportStartDate =>
                $this->enterStartDate(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                ConversationStep::ReportEndDate =>
                $this->enterEndDate(
                    $bot,
                    $userId,
                    $payload,
                    $text
                ),

                default => throw new DomainException(
                    'Неизвестный этап формирования отчёта'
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

        $this->statisticsService->getCustomRange(
            $text,
            $text
        );

        $payload['start_date'] = $text;

        $this->sessionService->next(
            $userId,

            ConversationStep::ReportEndDate,

            $payload
        );

        $bot->sendMessage(
            text: "Начальная дата: {$text}\n\n"
            . "Введите конечную дату:\n\n"
            . "Формат: ДД.ММ.ГГГГ",

            reply_markup: ReportKeyboard::cancel()
        );
    }

    private function enterEndDate(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        $text = trim($text);

        $data = $this->reportService->getCustomReport(
            userId: $userId,

            startDate: $payload['start_date'],

            endDate: $text
        );

        $this->reportSender->send(
            $bot,
            $data
        );

        $this->sessionService->clear(
            $userId
        );

        $bot->sendMessage(
            text: 'Отчёт успешно отправлен.',

            reply_markup: MainKeyboard::make()
        );
    }
}