<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;
use TelegramDrive\Database;
use Dotenv\Dotenv;

header('Content-Type: application/json');
$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$user  = Auth::requireUser();
$db    = new Database(__DIR__ . '/../../storage/drive.db');
$stats = $db->getStats((int)$user['id']);

echo json_encode(['ok' => true, 'data' => $stats]);
