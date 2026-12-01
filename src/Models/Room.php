<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CalculationType;

final readonly class Room
{
    public function __construct(
        public int $id,
        public int $orderId,
        public string $roomName,
        public CalculationType $calculationType,

        public ?string $roomLength,
        public ?string $roomWidth,
        public ?string $roomHeight,

        public string $wallArea,
        public string $windowsArea,
        public string $doorsArea,
        public string $workingArea,

        public string $pricePerMeter,
        public string $additionalPrice,
        public string $totalPrice,

        public string $createdAt
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            orderId: (int) $data['order_id'],
            roomName: $data['room_name'],

            calculationType: CalculationType::from(
                $data['calculation_type']
            ),

            roomLength: $data['room_length'],
            roomWidth: $data['room_width'],
            roomHeight: $data['room_height'],

            wallArea: (string) $data['wall_area'],
            windowsArea: (string) $data['windows_area'],
            doorsArea: (string) $data['doors_area'],
            workingArea: (string) $data['working_area'],

            pricePerMeter: (string) $data['price_per_meter'],
            additionalPrice: (string) $data['additional_price'],
            totalPrice: (string) $data['total_price'],

            createdAt: $data['created_at']
        );
    }
}