<?php

declare(strict_types=1);

use App\Database\Connection;
use Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

$config = require dirname(__DIR__) . '/config/database.php';

$connection = new Connection($config);

$pdo = $connection->getPdo();

$result = $pdo->query('SELECT DATABASE()')->fetchColumn();

echo 'Подключение успешно!' . PHP_EOL;
echo 'База данных: ' . $result . PHP_EOL;

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

print_r($tables);