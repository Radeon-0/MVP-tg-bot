<?php

declare(strict_types=1);

use App\Bot;
use Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv::createImmutable(dirname(__DIR__));

$dotenv->load();

$dotenv->required([
    'TELEGRAM_BOT_TOKEN',
    'TELEGRAM_WEBHOOK_SECRET'
])->notEmpty();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$secret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';

if (!hash_equals($_ENV['TELEGRAM_WEBHOOK_SECRET'], $secret)) {
    http_response_code(403);
    exit;
}

$bot = new Bot(
    $_ENV['TELEGRAM_BOT_TOKEN'],
    $_ENV['TELEGRAM_WEBHOOK_SECRET']
);

$bot->run();