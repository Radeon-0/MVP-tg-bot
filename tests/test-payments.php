<?php

declare(strict_types=1);

use Dotenv\Dotenv;

use App\Database\Connection;

use App\Repositories\OrderRepository;
use App\Repositories\RoomRepository;
use App\Repositories\PaymentRepository;

use App\Services\OrderService;
use App\Services\PaymentService;

use App\Calculators\WallpaperCalculator;

use App\DTO\RoomData;

use App\Enums\CalculationType;
use App\Enums\PaymentType;
use App\Enums\OrderStatus;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->load();

$config = require dirname(__DIR__)
    . '/config/database.php';

$connection = new Connection($config);

$pdo = $connection->getPdo();

// Репозитории.

$orderRepository = new OrderRepository($pdo);

$roomRepository = new RoomRepository($pdo);

$paymentRepository = new PaymentRepository($pdo);

// Сервисы.

$orderService = new OrderService(
    $pdo,
    $orderRepository,
    $roomRepository,
    new WallpaperCalculator()
);

$paymentService = new PaymentService(
    $pdo,
    $orderRepository,
    $paymentRepository
);

// Внутренний ID пользователя из таблицы users.

$userId = 1;

// Создаём тестовый заказ.

$order = $orderService->createOrder(
    userId: $userId,

    objectName: '[TEST] Проверка платежей',

    rooms: [
        new RoomData(
            roomName: 'Гостиная',
            calculationType: CalculationType::Quick,
            pricePerMeter: 400,
            area: 120
        )
    ]
);

$orderId = $order->id;

echo "Создан заказ №{$orderId}" . PHP_EOL;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $message
        );
    }

    echo 'OK: ' . $message . PHP_EOL;
}

function showSummary(
    PaymentService $service,
    int $orderId,
    int $userId
): void {

    $summary = $service->getSummary(
        $orderId,
        $userId
    );

    echo PHP_EOL;
    echo 'Стоимость: ' . $summary->formattedTotal() . PHP_EOL;

    echo 'Получено: ' . $summary->formattedPaid() . PHP_EOL;

    echo 'Остаток: ' . $summary->formattedRemaining() . PHP_EOL;

    echo 'Платежей: ' . $summary->paymentCount . PHP_EOL;

    echo PHP_EOL;
}

// 1. Проверяем заказ без оплат.

$summary = $paymentService->getSummary(
    $orderId,
    $userId
);

check(
    $summary->paidKopecks === 0,
    'Новый заказ не оплачен'
);

// 2. Добавляем аванс.

$requestId = bin2hex(random_bytes(16));

$payment = $paymentService->addPayment(
    orderId: $orderId,

    userId: $userId,

    amount: '10000',

    paymentType: PaymentType::Cash,

    requestId: $requestId,

    notes: 'Аванс'
);

echo 'Добавлен платёж: ';

echo $payment->formattedAmount() . PHP_EOL;

showSummary(
    $paymentService,
    $orderId,
    $userId
);

// 3. Проверяем дублирование платежа.

$duplicate = $paymentService->addPayment(
    orderId: $orderId,

    userId: $userId,

    amount: '10000',

    paymentType: PaymentType::Cash,

    requestId: $requestId,

    notes: 'Аванс'
);

check(
    $duplicate->id === $payment->id,
    'Повторный платёж не создан'
);

check(
    $paymentService
        ->getSummary($orderId, $userId)
        ->paymentCount === 1,
    'В базе только один платёж'
);

// 4. Добавляем вторую оплату.

$paymentService->addPayment(
    orderId: $orderId,

    userId: $userId,

    amount: '15000',

    paymentType: PaymentType::Transfer,

    requestId: bin2hex(random_bytes(16)),

    notes: 'Промежуточная оплата'
);

check(
    $paymentService
        ->getSummary($orderId, $userId)
        ->paidKopecks === 2500000,
    'Частичная оплата работает'
);

showSummary(
    $paymentService,
    $orderId,
    $userId
);

// 5. Проверяем переплату.

try {

    $paymentService->addPayment(
        orderId: $orderId,

        userId: $userId,

        amount: '50000',

        paymentType: PaymentType::Cash,

        requestId: bin2hex(random_bytes(16))
    );

    throw new RuntimeException(
        'Переплата была разрешена'
    );

} catch (DomainException $exception) {

    echo 'OK: Переплата отклонена' . PHP_EOL;

    echo $exception->getMessage() . PHP_EOL;
}

// 6. Проверяем отмену оплаченного заказа.

try {

    $orderService->changeStatus(
        orderId: $orderId,
        userId: $userId,
        newStatus: OrderStatus::Cancelled
    );

    throw new RuntimeException(
        'Оплаченный заказ удалось отменить'
    );

} catch (DomainException $exception) {

    echo 'OK: Отмена оплаченного заказа запрещена'
        . PHP_EOL;
}

// 7. Оплачиваем оставшуюся сумму.

$summary = $paymentService->getSummary(
    $orderId,
    $userId
);

$paymentService->addPayment(
    orderId: $orderId,

    userId: $userId,

    amount: App\Support\Money::toDecimal(
        $summary->remainingKopecks()
    ),

    paymentType: PaymentType::Transfer,

    requestId: bin2hex(random_bytes(16)),

    notes: 'Окончательный расчёт'
);

// 8. Проверяем полную оплату.

$summary = $paymentService->getSummary(
    $orderId,
    $userId
);

check(
    $summary->isFullyPaid(),
    'Заказ полностью оплачен'
);

check(
    $summary->remainingKopecks() === 0,
    'Задолженность равна нулю'
);

check(
    $summary->paymentCount === 3,
    'Сохранены ровно три платежа'
);

// 9. Завершаем заказ.

$orderService->changeStatus(
    orderId: $orderId,
    userId: $userId,
    newStatus: OrderStatus::Completed
);

// 10. Выводим историю платежей.

echo PHP_EOL . '=== ИСТОРИЯ ПЛАТЕЖЕЙ ===' . PHP_EOL;

foreach (
    $paymentService->getPayments($orderId, $userId)
    as $payment
) {

    echo $payment->paymentType->icon() . ' ';

    echo $payment->formattedAmount() . ' — ';

    echo $payment->paymentType->label() . ' — ';

    echo $payment->notes . PHP_EOL;
}

showSummary(
    $paymentService,
    $orderId,
    $userId
);

echo 'Все проверки успешно пройдены!' . PHP_EOL;