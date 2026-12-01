<?php

declare(strict_types=1);

use Dotenv\Dotenv;

use App\Database\Connection;

use App\Enums\ReportPeriod;

use App\DTO\IncomeStatistics;

use App\Repositories\StatisticsRepository;

use App\Services\StatisticsService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->load();

$config = require dirname(__DIR__)
    . '/config/database.php';

$connection = new Connection($config);

$pdo = $connection->getPdo();

$repository = new StatisticsRepository($pdo);

$service = new StatisticsService(
    $repository,
    $_ENV['APP_TIMEZONE'] ?? 'UTC'
);

// Внутренний ID пользователя.
$userId = 1;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $message
        );
    }

    echo "OK: {$message}" . PHP_EOL;
}

function showStatistics(
    IncomeStatistics $statistics
): void {

    echo PHP_EOL;

    echo '================================' . PHP_EOL;

    echo $statistics->range->label() . PHP_EOL;

    echo '================================' . PHP_EOL;

    echo 'Получено: '
        . $statistics->formattedReceived()
        . PHP_EOL;

    echo 'Наличными: '
        . IncomeStatistics::formatMoney(
            $statistics->cashAmount
        )
        . PHP_EOL;

    echo 'Переводами: '
        . IncomeStatistics::formatMoney(
            $statistics->transferAmount
        )
        . PHP_EOL;

    echo 'Другие способы: '
        . IncomeStatistics::formatMoney(
            $statistics->otherAmount
        )
        . PHP_EOL;

    echo 'Количество платежей: '
        . $statistics->paymentCount
        . PHP_EOL;

    echo 'Завершено заказов: '
        . $statistics->completedOrderCount
        . PHP_EOL;

    echo 'Выполнено работ: '
        . $statistics->completedArea
        . ' м²'
        . PHP_EOL;

    echo 'Стоимость выполненных работ: '
        . $statistics->formattedCompleted()
        . PHP_EOL;

    echo 'Общая текущая задолженность: '
        . $statistics->formattedOutstanding()
        . PHP_EOL;
}

// 1. Проверяем готовые периоды.

$periods = [
    ReportPeriod::Today,
    ReportPeriod::Yesterday,
    ReportPeriod::Week,
    ReportPeriod::Month,
    ReportPeriod::PreviousMonth,
    ReportPeriod::AllTime
];

foreach ($periods as $period) {

    echo PHP_EOL . $period->label() . PHP_EOL;

    $statistics = $service->getStatistics(
        $userId,
        $period
    );

    showStatistics($statistics);
}

// 2. Проверяем произвольный период.

$statistics = $service->getCustomStatistics(
    userId: $userId,
    startDate: '01.11.2026',
    endDate: '30.11.2026'
);

showStatistics($statistics);

// 3. Проверяем преобразование времени в UTC.

$testService = new StatisticsService(
    $repository,
    'Asia/Barnaul'
);

$range = $testService->getCustomRange(
    '01.11.2026',
    '30.11.2026'
);

check(
    $range->startUtc() === '2026-10-31 17:00:00',
    'Начало периода корректно переведено в UTC'
);

check(
    $range->endUtc() === '2026-11-30 17:00:00',
    'Конец периода корректно переведён в UTC'
);

// 4. Проверяем неправильные даты.

$invalidRanges = [
    ['31.02.2026', '01.03.2026'],
    ['30.11.2026', '01.11.2026'],
    ['abc', '30.11.2026'],
    ['01.13.2026', '30.11.2026']
];

foreach ($invalidRanges as [$start, $end]) {

    try {

        $service->getCustomRange($start, $end);

        throw new RuntimeException(
            'Некорректный период был принят'
        );

    } catch (InvalidArgumentException $exception) {

        echo "OK: Отклонён период {$start} — {$end}"
            . PHP_EOL;
    }
}

// 5. Проверяем границы месяца и недели.

$now = new DateTimeImmutable(
    '2026-11-18 15:30:00',
    new DateTimeZone('Asia/Barnaul')
);

$week = $testService->getRange(
    ReportPeriod::Week,
    $now
);

check(
    $week->label() === '16.11.2026 — 18.11.2026',
    'Границы текущей недели корректны'
);

$month = $testService->getRange(
    ReportPeriod::Month,
    $now
);

check(
    $month->label() === '01.11.2026 — 18.11.2026',
    'Границы текущего месяца корректны'
);

$previousMonth = $testService->getRange(
    ReportPeriod::PreviousMonth,
    $now
);

check(
    $previousMonth->label()
    === '01.10.2026 — 31.10.2026',
    'Границы предыдущего месяца корректны'
);

// 6. Проверяем форматирование больших сумм.

check(
    IncomeStatistics::formatMoney('10000000000.25')
    === '10 000 000 000,25 ₽',
    'Большие суммы форматируются без float'
);

echo PHP_EOL;

echo 'Все проверки успешно пройдены!' . PHP_EOL;