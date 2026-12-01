<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;
use App\Enums\OrderStatus;
use PDO;

final class OrderRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function create(
        int $userId,
        string $objectName,
        ?string $clientName = null,
        ?string $clientPhone = null,
        ?string $notes = null,
        ?string $requestId = null
    ): int {

        $sql = '
            INSERT INTO orders (
                user_id,
                object_name,
                client_name,
                client_phone,
                notes,
                status,
                request_id
            )
            VALUES (
                :user_id,
                :object_name,
                :client_name,
                :client_phone,
                :notes,
                :status,
                :request_id
            )
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
            'object_name' => $objectName,
            'client_name' => $clientName,
            'client_phone' => $clientPhone,
            'notes' => $notes,
            'status' => OrderStatus::Pending->value,
            'request_id' => $requestId
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findById(
        int $orderId,
        int $userId
    ): ?Order {

        $sql = '
            SELECT *
            FROM orders
            WHERE id = :id
            AND user_id = :user_id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id' => $orderId,
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        return $data
            ? Order::fromArray($data)
            : null;
    }

    public function findByUserId(
        int $userId,
        int $limit = 20,
        int $offset = 0
    ): array {

        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);

        $sql = '
            SELECT *
            FROM orders
            WHERE user_id = :user_id
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return array_map(
            static fn(array $data): Order =>
            Order::fromArray($data),
            $stmt->fetchAll()
        );
    }

    public function lockById(
        int $orderId,
        int $userId
    ): ?Order {

        $sql = '
            SELECT *
            FROM orders
            WHERE id = :id
            AND user_id = :user_id
            FOR UPDATE
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id' => $orderId,
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        return $data
            ? Order::fromArray($data)
            : null;
    }

    public function recalculateTotals(
        int $orderId
    ): void {

        $sql = '
            UPDATE orders
            SET
                total_area = (
                    SELECT COALESCE(SUM(working_area), 0)
                    FROM order_rooms
                    WHERE order_id = :area_order_id
                ),

                total_price = (
                    SELECT COALESCE(SUM(total_price), 0)
                    FROM order_rooms
                    WHERE order_id = :price_order_id
                )

            WHERE id = :order_id
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'area_order_id' => $orderId,
            'price_order_id' => $orderId,
            'order_id' => $orderId
        ]);
    }

    public function findByRequestId(
        string $requestId,
        int $userId
    ): ?Order {

        $sql = '
        SELECT *
        FROM orders
        WHERE request_id = :request_id
        AND user_id = :user_id
        LIMIT 1
    ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'request_id' => $requestId,
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        return $data
            ? Order::fromArray($data)
            : null;
    }

    public function paginate(
        int $userId,
        ?OrderStatus $status = null,
        int $limit = 5,
        int $offset = 0
    ): array {

        $limit = max(1, min($limit, 20));
        $offset = max(0, $offset);

        $sql = '
        SELECT *
        FROM orders
        WHERE user_id = :user_id
    ';

        if ($status !== null) {
            $sql .= ' AND status = :status';
        }

        $sql .= '
        ORDER BY id DESC
        LIMIT :limit OFFSET :offset
    ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        if ($status !== null) {
            $stmt->bindValue(
                ':status',
                $status->value
            );
        }

        $stmt->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return array_map(
            static fn(array $data): Order =>
            Order::fromArray($data),

            $stmt->fetchAll()
        );
    }

    public function countByUser(
        int $userId,
        ?OrderStatus $status = null
    ): int {

        $sql = '
        SELECT COUNT(*)
        FROM orders
        WHERE user_id = :user_id
    ';

        $params = [
            'user_id' => $userId
        ];

        if ($status !== null) {

            $sql .= ' AND status = :status';

            $params['status'] = $status->value;
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function updateStatus(
        int $orderId,
        int $userId,
        OrderStatus $status
    ): void {

        $sql = '
        UPDATE orders
        SET
            status = :status,

            completed_at = CASE
                WHEN :completed = 1
                THEN COALESCE(
                    completed_at,
                    UTC_TIMESTAMP()
                )
                ELSE NULL
            END

        WHERE id = :id
        AND user_id = :user_id
    ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'status' => $status->value,

            'completed' =>
                $status === OrderStatus::Completed
                    ? 1 : 0,

            'id' => $orderId,

            'user_id' => $userId
        ]);
    }


}