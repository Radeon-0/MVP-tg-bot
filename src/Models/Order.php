<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;

final readonly class Order
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $objectName,
        public ?string $clientName,
        public ?string $clientPhone,
        public string $totalArea,
        public string $totalPrice,
        public OrderStatus $status,
        public ?string $notes,
        public string $createdAt,
        public string $updatedAt,
        public ?string $completedAt
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            userId: (int) $data['user_id'],
            objectName: $data['object_name'],
            clientName: $data['client_name'],
            clientPhone: $data['client_phone'],
            totalArea: (string) $data['total_area'],
            totalPrice: (string) $data['total_price'],
            status: OrderStatus::from($data['status']),
            notes: $data['notes'],
            createdAt: $data['created_at'],
            updatedAt: $data['updated_at'],
            completedAt: $data['completed_at']
        );
    }
}