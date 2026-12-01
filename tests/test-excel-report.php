<?php

declare(strict_types=1);

use Dotenv\Dotenv;

use App\Database\Connection;

use App\Repositories\ReportRepository;
use App\Repositories\StatisticsRepository;

use App\Services\ReportService;
use App\Services\StatisticsService;

use App\Reports\ExcelReportGenerator;

use App\Enums\ReportPeriod;

use PhpOffice\PhpSpreadsheet\IOFactory;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->load();

$config = require dirname(__DIR__)
    . '/config/database.php';

$connection = new Connection($config);

$pdo = $connection->getPdo();

$timezone = $_ENV['APP_TIMEZONE'] ?? 'UTC';

// Репозитории.

$statisticsRepository = new StatisticsRepository(
    $pdo
);

$reportRepository = new ReportRepository(
    $pdo
);

// Сервисы.

$statisticsService = new StatisticsService(
    $statisticsRepository,
    $timezone
);

$reportService = new ReportService(
    $pdo,
    $reportRepository,
    $statisticsRepository,
    $statisticsService
);

// Генератор.

$generator = new ExcelReportGenerator(
    directory: dirname(__DIR__) . '/storage/reports',
    timezone: $timezone
);

// Внутренний ID пользователя.

$userId = 1;

$data = $reportService->getReport(
    userId: $userId,
    period: ReportPeriod::AllTime
);

echo 'Период: '
    . $data->statistics->range->label()
    . PHP_EOL;

echo 'Заказов: '
    . count($data->orders)
    . PHP_EOL;

echo 'Платежей: '
    . count($data->payments)
    . PHP_EOL;

echo 'Заказов с задолженностью: '
    . count($data->outstandingOrders)
    . PHP_EOL;

// Создаём Excel.

$path = $generator->generate($data);

echo PHP_EOL;

echo 'Файл создан:' . PHP_EOL;

echo $path . PHP_EOL;

echo 'Размер: ' . filesize($path) . ' байт';

echo PHP_EOL;

// Проверяем созданный файл.

$spreadsheet = IOFactory::load($path);

try {

    $expectedSheets = [
        'Сводка',
        'Заказы',
        'Платежи',
        'Задолженность'
    ];

    if ($spreadsheet->getSheetNames() !== $expectedSheets) {

        throw new RuntimeException(
            'Некорректная структура Excel'
        );
    }

    echo PHP_EOL;

    foreach ($spreadsheet->getSheetNames() as $name) {

        echo "OK: Лист «{$name}» существует";

        echo PHP_EOL;
    }

    echo 'Все проверки успешно пройдены!';

    echo PHP_EOL;

} finally {

    $spreadsheet->disconnectWorksheets();
}