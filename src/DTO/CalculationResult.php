<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class CalculationResult
{
    public function __construct(
        public float $wallArea,
        public float $windowsArea,
        public float $doorsArea,
        public float $workingArea,
        public float $pricePerMeter,
        public float $additionalPrice,
        public float $workPrice,
        public float $totalPrice
    ) {
    }

    public function toArray(): array
    {
        return [
            'wall_area' => $this->wallArea,
            'windows_area' => $this->windowsArea,
            'doors_area' => $this->doorsArea,
            'working_area' => $this->workingArea,
            'price_per_meter' => $this->pricePerMeter,
            'additional_price' => $this->additionalPrice,
            'work_price' => $this->workPrice,
            'total_price' => $this->totalPrice,
        ];
    }
}