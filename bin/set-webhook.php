<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use SergiX44\Nutgram\Nutgram;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

$bot = new Nutgram($_ENV['TELEGRAM_BOT_TOKEN']);

$result = $bot->setWebhook(
    url: 'https://bot.altay-dev.ru/webhook.php',
    max_connections: 5,
    secret_token: $_ENV['TELEGRAM_WEBHOOK_SECRET']
);

var_dump($result);