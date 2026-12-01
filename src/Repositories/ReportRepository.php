<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\DateRange;

use PDO;
use DomainException;

final class ReportRepository
{
    private const MAX_ROWS = 10000;

    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function getCompletedOrders(
        int $userId,
        DateRange $range
    ): array {

        $sql = "
            SELECT
                o.id,
                o.object_name,
                o.total_area,
                o.total_price,
                o.created_at,
                o.completed_at

            FROM orders AS o

            WHERE o.user_id = :user_id

            AND o.status = 'completed'

            AND o.object_name NOT LIKE '[TEST]%'
        ";

        $params = [
            'user_id' => $userId
        ];

        $this->applyDateRange(
            $sql,
            $params,
            $range,
            'o.completed_at'
        );

        $sql .= '
            ORDER BY o.completed_at ASC, o.id ASC
        ';

        return $this->fetchRows($sql, $params);
    }

    public function getPayments(
        int $userId,
        DateRange $range
    ): array {

        $sql = "
            SELECT
                p.id,
                p.order_id,
                o.object_name,
                p.amount,
                p.payment_type,
                p.notes,
                p.paid_at

            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id

            WHERE o.user_id = :user_id

            AND o.object_name NOT LIKE '[TEST]%'
        ";

        $params = [
            'user_id' => $userId
        ];

        $this->applyDateRange(
            $sql,
            $params,
            $range,
            'p.paid_at'
        );

        $sql .= '
            ORDER BY p.paid_at ASC, p.id ASC
        ';

        return $this->fetchRows($sql, $params);
    }

    public function getOutstandingOrders(
        int $userId
    ): array {

        $sql = "
            SELECT
                o.id,
                o.object_name,
                o.status,
                o.total_price,

                COALESCE(
                    SUM(p.amount), 0
                ) AS paid_amount,

                GREATEST(
                    o.total_price
                    - COALESCE(SUM(p.amount), 0),
                    0
                ) AS remaining_amount

            FROM orders AS o

            LEFT JOIN payments AS p
                ON p.order_id = o.id

            WHERE o.user_id = :user_id

            AND o.status != 'cancelled'

            AND o.object_name NOT LIKE '[TEST]%'

            GROUP BY
                o.id,
                o.object_name,
                o.status,
                o.total_price

            HAVING remaining_amount > 0

            ORDER BY remaining_amount DESC
        ";

        return $this->fetchRows(
            $sql,
            ['user_id' => $userId]
        );
    }

    private function applyDateRange(
        string &$sql,
        array &$params,
        DateRange $range,
        string $column
    ): void {

        // Разрешаем только известные колонки.

        if (!in_array(
            $column,
            ['o.completed_at', 'p.paid_at'],
            true
        )) {

            throw new \InvalidArgumentException(
                'Недопустимая колонка даты'
            );
        }

        if ($range->startUtc() !== null) {

            $sql .= " AND {$column} >= :start_date";

            $params['start_date'] = $range->startUtc();
        }

        if ($range->endUtc() !== null) {

            $sql .= " AND {$column} < :end_date";

            $params['end_date'] = $range->endUtc();
        }
    }

    private function fetchRows(
        string $sql,
        array $params
    ): array {

        $limit = self::MAX_ROWS + 1;

        $sql .= " LIMIT {$limit}";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($params);

        $rows = $stmt->fetchAll();

        if (count($rows) > self::MAX_ROWS) {

            throw new DomainException(
                'Слишком большой отчёт. '
                . 'Выберите меньший период.'
            );
        }

        return $rows;
    }
}