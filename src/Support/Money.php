<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    // Максимум для DECIMAL(12, 2).
    public const MAX_KOPECKS = 999999999999;

    public static function toKopecks(string $amount): int
    {
        $amount = trim($amount);

        $amount = str_replace(
            [' ', "\u{00A0}", "\u{202F}"],
            '',
            $amount
        );

        $amount = str_replace(',', '.', $amount);

        if (!preg_match(
            '/^\d{1,10}(?:\.\d{1,2})?$/D',
            $amount
        )) {
            throw new InvalidArgumentException(
                'Введите корректную денежную сумму'
            );
        }

        $parts = explode('.', $amount, 2);

        $rubles = (int) $parts[0];

        $kopecks = (int) str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return $rubles * 100 + $kopecks;
    }

    public static function toDecimal(int $kopecks): string
    {
        self::validate($kopecks);

        return sprintf(
            '%d.%02d',
            intdiv($kopecks, 100),
            $kopecks % 100
        );
    }

    public static function format(int $kopecks): string
    {
        self::validate($kopecks);

        $rubles = (string) intdiv($kopecks, 100);

        $rubles = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            ' ',
            $rubles
        );

        return sprintf(
            '%s,%02d ₽',
            $rubles,
            $kopecks % 100
        );
    }

    private static function validate(int $kopecks): void
    {
        if (
            $kopecks < 0
            || $kopecks > self::MAX_KOPECKS
        ) {
            throw new InvalidArgumentException(
                'Недопустимая денежная сумма'
            );
        }
    }
}