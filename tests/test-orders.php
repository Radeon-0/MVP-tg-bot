<?php

declare(strict_types=1);

use Dotenv\Dotenv;

use App\Database\Connection;
use App\Repositories\OrderRepository;
use App\Repositories\RoomRepository;
use App\Services\OrderService;
use App\Calculators\WallpaperCalculator;

use App\DTO\RoomData;
use App\Enums\CalculationType;

require_once dirname(__DIR__)
    . '/vendor/autoload.php';

$dotenv = Dotenv::createImmutable(
    dirname(__DIR__)
);

$dotenv->load();

$config = require dirname(__DIR__)
    . '/config/database.php';

$connection = new Connection($config);

$pdo = $connection->getPdo();

$orderRepository = new OrderRepository($pdo);

$roomRepository = new RoomRepository($pdo);

$calculator = new WallpaperCalculator();

$orderService = new OrderService(
    $pdo,
    $orderRepository,
    $roomRepository,
    $calculator
);

// Укажи внутренний ID своего пользователя
// из таблицы users, а не Telegram ID.

$userId = 1;

$rooms = [

    new RoomData(
        roomName: 'Кухня',
        calculationType: CalculationType::Quick,
        pricePerMeter: 350,
        area: 25
    ),

    new RoomData(
        roomName: 'Спальня',
        calculationType: CalculationType::Quick,
        pricePerMeter: 350,
        area: 40
    ),

    new RoomData(
        roomName: 'Гостиная',
        calculationType: CalculationType::Quick,
        pricePerMeter: 400,
        area: 50
    ),

    new RoomData(
        roomName: 'Коридор',
        calculationType: CalculationType::Quick,
        pricePerMeter: 350,
        area: 15
    )
];

$order = $orderService->createOrder(
    userId: $userId,
    objectName: '[TEST] Квартира №15',
    rooms: $rooms,
    clientName: 'Тестовый клиент',
    notes: 'Проверка создания заказа'
);

echo "Заказ успешно создан!" . PHP_EOL;

echo "ID заказа: {$order->id}" . PHP_EOL;

echo "Объект: {$order->objectName}" . PHP_EOL;

echo "Статус: {$order->status->label()}" . PHP_EOL;

echo "Площадь: {$order->totalArea} м²" . PHP_EOL;

echo "Стоимость: {$order->totalPrice} руб." . PHP_EOL;

echo PHP_EOL . "=== КОМНАТЫ ===" . PHP_EOL;

foreach (
    $orderService->getRooms($order->id, $userId)
    as $room
) {
    echo "{$room->roomName}: ";

    echo "{$room->workingArea} м² — ";

    echo "{$room->totalPrice} руб." . PHP_EOL;
}

$newRoom = new RoomData(
    roomName: 'Детская',
    calculationType: CalculationType::Quick,
    pricePerMeter: 350,
    area: 30
);

$updatedOrder = $orderService->addRoom(
    orderId: $order->id,
    userId: $userId,
    room: $newRoom
);

echo PHP_EOL . "=== ОБНОВЛЁННЫЙ ЗАКАЗ ===";

echo PHP_EOL;

echo "Площадь: {$updatedOrder->totalArea} м²";

echo PHP_EOL;

echo "Стоимость: {$updatedOrder->totalPrice} руб.";

echo PHP_EOL;

$countBefore = (int) $pdo
    ->query('SELECT COUNT(*) FROM orders')
    ->fetchColumn();

try {

    $orderService->createOrder(
        userId: $userId,
        objectName: '[TEST] Проверка транзакции',
        rooms: [

            new RoomData(
                roomName: 'Кухня',
                calculationType: CalculationType::Quick,
                pricePerMeter: 350,
                area: 25
            ),

            new RoomData(
                roomName: 'Спальня',
                calculationType: CalculationType::Quick,
                pricePerMeter: 350,
                area: -40
            )
        ]
    );

    throw new RuntimeException(
        'Проверка не пройдена: заказ был создан'
    );

} catch (InvalidArgumentException $exception) {

    echo $exception->getMessage() . PHP_EOL;
}

$countAfter = (int) $pdo
    ->query('SELECT COUNT(*) FROM orders')
    ->fetchColumn();

if ($countBefore !== $countAfter) {
    throw new RuntimeException(
        'Ошибка: транзакция не была отменена'
    );
}

echo 'ROLLBACK работает!' . PHP_EOL;