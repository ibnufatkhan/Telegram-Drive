<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;
use TelegramDrive\Database;
use Dotenv\Dotenv;

header('Content-Type: application/json');
$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$user = Auth::requireUser();
$id   = (int)($_GET['id'] ?? 0);

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'File ID diperlukan']);
    exit;
}

$db      = new Database(__DIR__ . '/../../storage/drive.db');
$deleted = $db->deleteFile($id, (int)$user['id']);

if (!$deleted) {
    http_response_code(404);
    echo json_encode(['error' => 'File tidak ditemukan']);
    exit;
}

echo json_encode(['ok' => true]);
