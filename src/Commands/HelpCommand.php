<?php

declare(strict_types=1);

namespace App\Commands;

use App\Keyboards\MainKeyboard;
use SergiX44\Nutgram\Nutgram;

final class HelpCommand
{
    public function __invoke(Nutgram $bot): void
    {
        $message = "📖 Помощь\n\n";

        $message .= "/start — главное меню\n";
        $message .= "/help — помощь\n\n";

        $message .= "Калькулятор поклейки обоев ";
        $message .= "поможет рассчитывать стоимость ";
        $message .= "работ, вести учёт заказов ";
        $message .= "и формировать финансовые отчёты.";

        $bot->sendMessage(
            text: $message,
            reply_markup: MainKeyboard::make()
        );
    }
}