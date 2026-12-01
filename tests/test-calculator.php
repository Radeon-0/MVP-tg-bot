<?php

declare(strict_types=1);

use App\Calculators\WallpaperCalculator;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$calculator = new WallpaperCalculator();

echo "=== Подробный расчёт ===" . PHP_EOL;

$result = $calculator->calculateDetailed(
    length: 5,
    width: 4,
    height: 2.7,
    pricePerMeter: 350,
    windowsArea: 2.4,
    doorsArea: 1.8
);

print_r($result->toArray());

echo "=== Быстрый расчёт ===" . PHP_EOL;

$result = $calculator->calculateQuick(
    area: 40,
    pricePerMeter: 350
);

print_r($result->toArray());

echo "=== Расчёт без окон и дверей ===" . PHP_EOL;

$result = $calculator->calculateDetailed(
    length: 5,
    width: 4,
    height: 2.7,
    pricePerMeter: 350
);

print_r($result->toArray());

echo "=== Проверка неправильных данных ===" . PHP_EOL;

try {
    $calculator->calculateQuick(
        area: -40,
        pricePerMeter: 350
    );

    throw new RuntimeException(
        'Ошибка: отрицательная площадь была принята'
    );

} catch (InvalidArgumentException $exception) {

    echo $exception->getMessage() . PHP_EOL;
}