<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Payment;
use App\DTO\PaymentSummary;
use App\Enums\PaymentType;
use App\Support\Money;
use PDO;

final class PaymentRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function create(
        int $orderId,
        int $amountKopecks,
        PaymentType $paymentType,
        string $requestId,
        ?string $notes = null
    ): int {

        $sql = '
            INSERT INTO payments (
                order_id,
                amount,
                payment_type,
                notes,
                paid_at,
                request_id
            )
            VALUES (
                :order_id,
                :amount,
                :payment_type,
                :notes,
                UTC_TIMESTAMP(),
                :request_id
            )
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'order_id' => $orderId,

            'amount' => Money::toDecimal(
                $amountKopecks
            ),

            'payment_type' => $paymentType->value,

            'notes' => $notes,

            'request_id' => $requestId
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findById(
        int $paymentId,
        int $userId
    ): ?Payment {

        $sql = '
            SELECT p.*
            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id

            WHERE p.id = :payment_id
            AND o.user_id = :user_id

            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'payment_id' => $paymentId,
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        return $data
            ? Payment::fromArray($data)
            : null;
    }

    public function findByRequestId(
        string $requestId,
        int $userId
    ): ?Payment {

        $sql = '
            SELECT p.*
            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id

            WHERE p.request_id = :request_id
            AND o.user_id = :user_id

            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'request_id' => $requestId,
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        return $data
            ? Payment::fromArray($data)
            : null;
    }

    public function findByOrderId(
        int $orderId,
        int $userId
    ): array {

        $sql = '
            SELECT p.*
            FROM payments AS p

            INNER JOIN orders AS o
                ON o.id = p.order_id

            WHERE p.order_id = :order_id
            AND o.user_id = :user_id

            ORDER BY p.paid_at DESC, p.id DESC
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'order_id' => $orderId,
            'user_id' => $userId
        ]);

        return array_map(
            static fn(array $data): Payment =>
            Payment::fromArray($data),

            $stmt->fetchAll()
        );
    }

    public function getSummary(
        int $orderId,
        int $userId
    ): ?PaymentSummary {

        $sql = '
            SELECT
                o.id,
                o.total_price,

                COALESCE(
                    SUM(p.amount), 0
                ) AS paid_amount,

                COUNT(p.id) AS payment_count

            FROM orders AS o

            LEFT JOIN payments AS p
                ON p.order_id = o.id

            WHERE o.id = :order_id
            AND o.user_id = :user_id

            GROUP BY o.id, o.total_price
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'order_id' => $orderId,
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        return new PaymentSummary(
            orderId: (int) $data['id'],

            totalKopecks: Money::toKopecks(
                (string) $data['total_price']
            ),

            paidKopecks: Money::toKopecks(
                (string) $data['paid_amount']
            ),

            paymentCount: (int) $data['payment_count']
        );
    }
}