<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class ReportData
{
    public function __construct(
        public IncomeStatistics $statistics,
        public array $orders,
        public array $payments,
        public array $outstandingOrders
    ) {
    }
}