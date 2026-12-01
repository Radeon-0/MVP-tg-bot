<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Room;
use App\DTO\RoomData;
use App\DTO\CalculationResult;
use App\Enums\CalculationType;
use PDO;

final class RoomRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function create(
        int $orderId,
        RoomData $room,
        CalculationResult $result
    ): int {

        $sql = '
            INSERT INTO order_rooms (
                order_id,
                room_name,
                calculation_type,

                room_length,
                room_width,
                room_height,

                wall_area,
                windows_area,
                doors_area,
                working_area,

                price_per_meter,
                additional_price,
                total_price
            )
            VALUES (
                :order_id,
                :room_name,
                :calculation_type,

                :room_length,
                :room_width,
                :room_height,

                :wall_area,
                :windows_area,
                :doors_area,
                :working_area,

                :price_per_meter,
                :additional_price,
                :total_price
            )
        ';

        $stmt = $this->pdo->prepare($sql);

        $detailed = $room->calculationType
            === CalculationType::Detailed;

        $stmt->execute([
            'order_id' => $orderId,
            'room_name' => $room->roomName,

            'calculation_type' =>
                $room->calculationType->value,

            'room_length' => $detailed
                ? $room->length : null,

            'room_width' => $detailed
                ? $room->width : null,

            'room_height' => $detailed
                ? $room->height : null,

            'wall_area' => $result->wallArea,
            'windows_area' => $result->windowsArea,
            'doors_area' => $result->doorsArea,
            'working_area' => $result->workingArea,

            'price_per_meter' => $result->pricePerMeter,
            'additional_price' => $result->additionalPrice,
            'total_price' => $result->totalPrice
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByOrderId(
        int $orderId,
        int $userId
    ): array {

        $sql = '
            SELECT r.*
            FROM order_rooms AS r

            INNER JOIN orders AS o
                ON o.id = r.order_id

            WHERE r.order_id = :order_id
            AND o.user_id = :user_id

            ORDER BY r.id ASC
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'order_id' => $orderId,
            'user_id' => $userId
        ]);

        return array_map(
            static fn(array $data): Room =>
            Room::fromArray($data),
            $stmt->fetchAll()
        );
    }
}