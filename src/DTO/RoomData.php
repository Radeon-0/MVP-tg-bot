<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\CalculationType;

final readonly class RoomData
{
    public function __construct(
        public string $roomName,
        public CalculationType $calculationType,
        public float $pricePerMeter,

        public ?float $area = null,

        public ?float $length = null,
        public ?float $width = null,
        public ?float $height = null,

        public float $windowsArea = 0,
        public float $doorsArea = 0,
        public float $additionalPrice = 0
    ) {
    }
}