<?php

declare(strict_types=1);

namespace App\Enums;

enum CalculationType: string
{
    case Quick = 'quick';
    case Detailed = 'detailed';

    public function label(): string
    {
        return match ($this) {
            self::Quick => 'Быстрый расчёт',
            self::Detailed => 'Подробный расчёт',
        };
    }
}