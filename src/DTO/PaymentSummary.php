<?php

declare(strict_types=1);

namespace App\DTO;

use App\Support\Money;

final readonly class PaymentSummary
{
    public function __construct(
        public int $orderId,
        public int $totalKopecks,
        public int $paidKopecks,
        public int $paymentCount
    ) {
    }

    public function remainingKopecks(): int
    {
        return max(
            0,
            $this->totalKopecks - $this->paidKopecks
        );
    }

    public function isFullyPaid(): bool
    {
        return $this->paidKopecks >= $this->totalKopecks;
    }

    public function formattedTotal(): string
    {
        return Money::format($this->totalKopecks);
    }

    public function formattedPaid(): string
    {
        return Money::format($this->paidKopecks);
    }

    public function formattedRemaining(): string
    {
        return Money::format(
            $this->remainingKopecks()
        );
    }
}