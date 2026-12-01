<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use App\Database\Connection;
use App\Repositories\SessionRepository;
use App\Services\SessionService;
use App\Enums\ConversationStep;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->load();

$config = require dirname(__DIR__)
    . '/config/database.php';

$connection = new Connection($config);

$pdo = $connection->getPdo();

$repository = new SessionRepository($pdo);

$service = new SessionService($repository);

// Укажи ID тестового пользователя.
// У него не должно быть активного диалога.

$userId = 1;

if ($service->get($userId) !== null) {
    throw new RuntimeException(
        'У пользователя уже есть активный диалог'
    );
}

try {
    $service->start($userId);

    $session = $service->get($userId);

    print_r($session);

    $payload = $session->payload;

    $payload['object_name'] = 'Тестовая квартира';

    $service->next(
        $userId,
        ConversationStep::RoomName,
        $payload
    );

    print_r($service->get($userId));

} finally {
    $service->clear($userId);
}

echo 'Сессия удалена' . PHP_EOL;