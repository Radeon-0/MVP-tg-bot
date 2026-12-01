<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\DateRange;
use App\DTO\IncomeStatistics;

use PDO;
use Throwable;

final class StatisticsRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function getStatistics(
        int $userId,
        DateRange $range
    ): IncomeStatistics {

        // Получаем согласованный снимок данных
        // для всех трёх запросов.

        $ownsTransaction = !$this->pdo->inTransaction();

        if ($ownsTransaction) {

            $this->pdo->exec(
                'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'
            );

            $this->pdo->beginTransaction();
        }

        try {

            $payments = $this->getPaymentStatistics(
                $userId,
                $range
            );

            $orders = $this->getCompletedStatistics(
                $userId,
                $range
            );

            $outstanding = $this->getOutstandingAmount(
                $userId
            );

            $result = new IncomeStatistics(
                range: $range,

                receivedAmount:
                (string) $payments['received_amount'],

                cashAmount:
                (string) $payments['cash_amount'],

                transferAmount:
                (string) $payments['transfer_amount'],

                otherAmount:
                (string) $payments['other_amount'],

                paymentCount:
                (int) $payments['payment_count'],

                completedOrderCount:
                (int) $orders['completed_count'],

                completedArea:
                (string) $orders['completed_area'],

                completedAmount:
                (string) $orders['completed_amount'],

                outstandingAmount: $outstanding
            );

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $result;

        } catch (Throwable $exception) {

            if (
                $ownsTransaction
                && $this->pdo->inTransaction()
            ) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function getPaymentStatistics(
        int $userId,
        DateRange $range
    ): array {

        $sql = "
            SELECT
                COALESCE(
                    SUM(p.amount), 0
                ) AS received_amount,

                COALESCE(
                    SUM(
                        CASE
                            WHEN p.payment_type = 'cash'
                            THEN p.amount
                            ELSE 0
                        END
                    ), 0
                ) AS cash_amount,

                COALESCE(
                    SUM(
                        CASE
                            WHEN p.payment_type = 'transfer'
                            THEN p.amount
                            ELSE 0
                        END
                    ), 0
                ) AS transfer_amount,

                COALESCE(
                    SUM(
                        CASE
                            WHEN p.payment_type = 'other'
                            THEN p.amount
                            ELSE 0
                        END
                    ), 0
                ) AS other_amount,

                COUNT(p.id) AS payment_count

            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id

            WHERE o.user_id = :user_id

            AND o.object_name NOT LIKE '[TEST]%'
        ";

        $params = [
            'user_id' => $userId
        ];

        if ($range->startUtc() !== null) {

            $sql .= ' AND p.paid_at >= :start_date';

            $params['start_date'] = $range->startUtc();
        }

        if ($range->endUtc() !== null) {

            $sql .= ' AND p.paid_at < :end_date';

            $params['end_date'] = $range->endUtc();
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetch();
    }

    private function getCompletedStatistics(
        int $userId,
        DateRange $range
    ): array {

        $sql = "
            SELECT
                COUNT(*) AS completed_count,

                COALESCE(
                    SUM(total_area), 0
                ) AS completed_area,

                COALESCE(
                    SUM(total_price), 0
                ) AS completed_amount

            FROM orders

            WHERE user_id = :user_id

            AND status = 'completed'

            AND object_name NOT LIKE '[TEST]%'
        ";

        $params = [
            'user_id' => $userId
        ];

        if ($range->startUtc() !== null) {

            $sql .= ' AND completed_at >= :start_date';

            $params['start_date'] = $range->startUtc();
        }

        if ($range->endUtc() !== null) {

            $sql .= ' AND completed_at < :end_date';

            $params['end_date'] = $range->endUtc();
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetch();
    }

    private function getOutstandingAmount(
        int $userId
    ): string {

        $sql = "
            SELECT
                COALESCE(
                    SUM(
                        GREATEST(
                            o.total_price
                            - COALESCE(p.paid_amount, 0),
                            0
                        )
                    ), 0
                ) AS outstanding_amount

            FROM orders AS o

            LEFT JOIN (
                SELECT
                    order_id,
                    SUM(amount) AS paid_amount
                FROM payments
                GROUP BY order_id
            ) AS p ON p.order_id = o.id

            WHERE o.user_id = :user_id

            AND o.status != 'cancelled'

            AND o.object_name NOT LIKE '[TEST]%'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId
        ]);

        return (string) $stmt->fetchColumn();
    }
}
