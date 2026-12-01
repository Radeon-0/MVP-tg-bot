<?php

declare(strict_types=1);

namespace App\Calculators;

use App\DTO\CalculationResult;
use InvalidArgumentException;

final class WallpaperCalculator
{
    public function calculateDetailed(
        float $length,
        float $width,
        float $height,
        float $pricePerMeter,
        float $windowsArea = 0,
        float $doorsArea = 0,
        float $additionalPrice = 0
    ): CalculationResult {

        $this->validatePositive($length, 'Длина');
        $this->validatePositive($width, 'Ширина');
        $this->validatePositive($height, 'Высота');

        $wallArea = 2 * ($length + $width) * $height;

        return $this->calculate(
            wallArea: $wallArea,
            pricePerMeter: $pricePerMeter,
            windowsArea: $windowsArea,
            doorsArea: $doorsArea,
            additionalPrice: $additionalPrice
        );
    }

    public function calculateQuick(
        float $area,
        float $pricePerMeter,
        float $additionalPrice = 0
    ): CalculationResult {

        return $this->calculate(
            wallArea: $area,
            pricePerMeter: $pricePerMeter,
            additionalPrice: $additionalPrice
        );
    }

    private function calculate(
        float $wallArea,
        float $pricePerMeter,
        float $windowsArea = 0,
        float $doorsArea = 0,
        float $additionalPrice = 0
    ): CalculationResult {

        $this->validatePositive(
            $wallArea,
            'Площадь стен'
        );

        $this->validateNonNegative(
            $pricePerMeter,
            'Цена за м²'
        );

        $this->validateNonNegative(
            $windowsArea,
            'Площадь окон'
        );

        $this->validateNonNegative(
            $doorsArea,
            'Площадь дверей'
        );

        $this->validateNonNegative(
            $additionalPrice,
            'Дополнительные работы'
        );

        if ($windowsArea + $doorsArea > $wallArea) {
            throw new InvalidArgumentException(
                'Площадь окон и дверей превышает площадь стен'
            );
        }

        $wallArea = round($wallArea, 2);
        $windowsArea = round($windowsArea, 2);
        $doorsArea = round($doorsArea, 2);
        $pricePerMeter = round($pricePerMeter, 2);
        $additionalPrice = round($additionalPrice, 2);

        $workingArea = round(
            $wallArea - $windowsArea - $doorsArea,
            2
        );

        $this->validatePositive(
            $workingArea,
            'Площадь поклейки'
        );

        $workPrice = round(
            $workingArea * $pricePerMeter,
            2
        );

        $totalPrice = round(
            $workPrice + $additionalPrice,
            2
        );

        return new CalculationResult(
            wallArea: $wallArea,
            windowsArea: $windowsArea,
            doorsArea: $doorsArea,
            workingArea: $workingArea,
            pricePerMeter: $pricePerMeter,
            additionalPrice: $additionalPrice,
            workPrice: $workPrice,
            totalPrice: $totalPrice
        );
    }

    private function validatePositive(
        float $value,
        string $field
    ): void {

        if (!is_finite($value) || $value <= 0) {
            throw new InvalidArgumentException(
                "$field должно быть больше нуля"
            );
        }
    }

    private function validateNonNegative(
        float $value,
        string $field
    ): void {

        if (!is_finite($value) || $value < 0) {
            throw new InvalidArgumentException(
                "$field не может быть отрицательным"
            );
        }
    }
}