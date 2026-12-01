<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\DateRange;
use App\DTO\ReportData;

use App\Enums\ReportPeriod;

use App\Repositories\ReportRepository;
use App\Repositories\StatisticsRepository;

use PDO;
use Throwable;

final class ReportService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ReportRepository $reportRepository,
        private readonly StatisticsRepository $statisticsRepository,
        private readonly StatisticsService $statisticsService
    ) {
    }

    public function getReport(
        int $userId,
        ReportPeriod $period
    ): ReportData {

        $range = $this->statisticsService->getRange(
            $period
        );

        return $this->getByRange($userId, $range);
    }

    public function getCustomReport(
        int $userId,
        string $startDate,
        string $endDate
    ): ReportData {

        $range = $this->statisticsService
            ->getCustomRange(
                $startDate,
                $endDate
            );

        return $this->getByRange($userId, $range);
    }

    public function getByRange(
        int $userId,
        DateRange $range
    ): ReportData {

        $this->pdo->exec(
            'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'
        );

        $this->pdo->beginTransaction();

        try {

            $statistics = $this->statisticsRepository
                ->getStatistics($userId, $range);

            $orders = $this->reportRepository
                ->getCompletedOrders($userId, $range);

            $payments = $this->reportRepository
                ->getPayments($userId, $range);

            $outstandingOrders = $this->reportRepository
                ->getOutstandingOrders($userId);

            $report = new ReportData(
                statistics: $statistics,
                orders: $orders,
                payments: $payments,
                outstandingOrders: $outstandingOrders
            );

            $this->pdo->commit();

            return $report;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}