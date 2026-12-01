<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentType: string
{
    case Cash = 'cash';

    case Transfer = 'transfer';

    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Наличные',
            self::Transfer => 'Перевод',
            self::Other => 'Другой способ'
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => '💵',
            self::Transfer => '💳',
            self::Other => '💰'
        };
    }
}