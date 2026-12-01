<?php

declare(strict_types=1);

namespace App\Commands;

use App\Keyboards\MainKeyboard;
use App\Services\UserService;
use SergiX44\Nutgram\Nutgram;

final class StartCommand
{
    public function __construct(
        private readonly UserService $userService
    ) {
    }

    public function __invoke(Nutgram $bot): void
    {
        $telegramUser = $bot->user();

        if ($telegramUser === null) {
            return;
        }

        $user = $this->userService->register(
            telegramId: $telegramUser->id,
            username: $telegramUser->username,
            firstName: $telegramUser->first_name,
            lastName: $telegramUser->last_name
        );

        $message = "👋 Привет, {$user->firstName}!\n\n";

        $message .= "Добро пожаловать в калькулятор ";
        $message .= "поклейки обоев.\n\n";

        $message .= "Здесь вы можете:\n\n";
        $message .= "🧮 Рассчитывать стоимость работ\n";
        $message .= "📋 Управлять заказами\n";
        $message .= "💰 Учитывать заработок\n";
        $message .= "📊 Формировать Excel-отчёты\n\n";

        $message .= "Выберите необходимое действие:";

        $bot->sendMessage(
            text: $message,
            reply_markup: MainKeyboard::make()
        );
    }
}