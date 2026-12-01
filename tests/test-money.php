<?php

declare(strict_types=1);

use App\Support\Money;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$tests = [
    ['0', 0],
    ['0.01', 1],
    ['10.50', 1050],
    ['350', 35000],
    ['15 540,75', 1554075],
    ['48000.00', 4800000],
    ['9999999999.99', Money::MAX_KOPECKS],
];

foreach ($tests as [$input, $expected]) {

    $result = Money::toKopecks($input);

    if ($result !== $expected) {
        throw new RuntimeException(
            "Ошибка преобразования: {$input}"
        );
    }

    echo "{$input} => {$result}: OK" . PHP_EOL;
}

$invalidValues = [
    '-100',
    'abc',
    '1.999',
    '1e5',
    '',
    '10000000000'
];

foreach ($invalidValues as $input) {

    try {
        Money::toKopecks($input);

        throw new RuntimeException(
            "Недопустимое значение принято: {$input}"
        );

    } catch (InvalidArgumentException $exception) {

        echo "Отклонено: {$input} — OK" . PHP_EOL;
    }
}

echo PHP_EOL;

echo Money::format(1554075) . PHP_EOL;

echo 'Все тесты пройдены!' . PHP_EOL;