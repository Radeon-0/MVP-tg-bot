<?php

declare(strict_types=1);

namespace App\Enums;

enum ReportPeriod: string
{
    case Today = 'today';
    case Yesterday = 'yesterday';
    case Week = 'week';
    case Month = 'month';
    case PreviousMonth = 'previous_month';
    case AllTime = 'all_time';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Сегодня',
            self::Yesterday => 'Вчера',
            self::Week => 'Эта неделя',
            self::Month => 'Этот месяц',
            self::PreviousMonth => 'Прошлый месяц',
            self::AllTime => 'За всё время',
            self::Custom => 'Произвольный период'
        };
    }
}