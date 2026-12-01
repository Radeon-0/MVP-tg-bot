<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class IncomeStatistics
{
    public function __construct(
        public DateRange $range,

        public string $receivedAmount,

        public string $cashAmount,

        public string $transferAmount,

        public string $otherAmount,

        public int $paymentCount,

        public int $completedOrderCount,

        public string $completedArea,

        public string $completedAmount,

        public string $outstandingAmount
    ) {
    }

    public static function formatMoney(
        string $amount
    ): string {

        $parts = explode('.', $amount, 2);

        $rubles = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            ' ',
            $parts[0]
        );

        $kopecks = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return "{$rubles},{$kopecks} ₽";
    }

    public function formattedReceived(): string
    {
        return self::formatMoney(
            $this->receivedAmount
        );
    }

    public function formattedCompleted(): string
    {
        return self::formatMoney(
            $this->completedAmount
        );
    }

    public function formattedOutstanding(): string
    {
        return self::formatMoney(
            $this->outstandingAmount
        );
    }
}