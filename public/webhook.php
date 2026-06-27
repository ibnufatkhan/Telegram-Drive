<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use TelegramDrive\Bot;
use TelegramDrive\Database;
use TelegramDrive\Telegram;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$token = $_ENV['BOT_TOKEN'] ?? '';
if (empty($token)) {
    http_response_code(500);
    exit('BOT_TOKEN tidak dikonfigurasi');
}

$update = json_decode(file_get_contents('php://input'), true);
if (!$update) {
    http_response_code(200);
    exit;
}

$telegram = new Telegram($token);
$db       = new Database(__DIR__ . '/../storage/drive.db');
$bot      = new Bot($telegram, $db);

try {
    $bot->handle($update);
} catch (\Throwable $e) {
    error_log('[TelegramDrive] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}

http_response_code(200);
