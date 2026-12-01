<?php

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'success' => true,
    'message' => 'Telegram server is working!',
    'php_version' => PHP_VERSION
], JSON_PRETTY_PRINT);
