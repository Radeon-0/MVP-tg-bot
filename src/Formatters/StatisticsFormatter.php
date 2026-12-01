<?php

declare(strict_types=1);

namespace App\Formatters;

use App\DTO\IncomeStatistics;

final class StatisticsFormatter
{
    public static function format(
        IncomeStatistics $statistics
    ): string {

        $message = "📊 Статистика заработка\n\n";

        $message .= "📅 Период:\n";

        $message .= $statistics->range->label();

        $message .= "\n\n━━━━━━━━━━━━━━\n\n";

        $message .= "💰 Получено денег:\n";

        $message .= $statistics->formattedReceived();

        $message .= "\n\n";

        $message .= '💵 Наличными: ';

        $message .= IncomeStatistics::formatMoney(
            $statistics->cashAmount
        );

        $message .= "\n";

        $message .= '💳 Переводами: ';

        $message .= IncomeStatistics::formatMoney(
            $statistics->transferAmount
        );

        $message .= "\n";

        $message .= '💰 Другие способы: ';

        $message .= IncomeStatistics::formatMoney(
            $statistics->otherAmount
        );

        $message .= "\n";

        $message .= 'Количество платежей: '
            . $statistics->paymentCount;

        $message .= "\n\n━━━━━━━━━━━━━━\n\n";

        $message .= "✅ Выполненные работы\n\n";

        $message .= 'Завершено заказов: '
            . $statistics->completedOrderCount
            . "\n";

        $message .= 'Общая площадь: '
            . self::formatArea(
                $statistics->completedArea
            )
            . " м²\n";

        $message .= 'Стоимость работ: '
            . $statistics->formattedCompleted();

        $message .= "\n\n━━━━━━━━━━━━━━\n\n";

        $message .= "📋 Общая текущая задолженность\n";

        $message .= $statistics->formattedOutstanding();

        $message .= "\n\n";

        $message .= 'Задолженность рассчитана по всем '
            . 'неотменённым заказам, независимо '
            . 'от выбранного периода.';

        return $message;
    }

    private static function formatArea(
        string $area
    ): string {

        $parts = explode('.', $area, 2);

        $integer = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            ' ',
            $parts[0]
        );

        $fraction = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return "{$integer},{$fraction}";
    }
}