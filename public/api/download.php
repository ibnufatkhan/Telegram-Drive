<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;
use TelegramDrive\Database;
use TelegramDrive\Telegram;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$user = Auth::requireUser();
$id   = (int)($_GET['id'] ?? 0);

if (!$id) { http_response_code(400); echo 'File ID diperlukan'; exit; }

$db   = new Database(__DIR__ . '/../../storage/drive.db');
$file = $db->getFileById($id, (int)$user['id']);

if (!$file) { http_response_code(404); echo 'File tidak ditemukan'; exit; }

$telegram = new Telegram($_ENV['BOT_TOKEN'] ?? '');
$url      = $telegram->getDownloadUrl($file['file_id']);

if (!$url) {
    http_response_code(400);
    echo 'File tidak dapat diunduh via web (mungkin >20MB). Gunakan perintah /list di bot.';
    exit;
}

// Stream melalui server agar nama file terjaga
$fileName = $file['file_name'] ?? 'download';
$mimeType = $file['mime_type'] ?? 'application/octet-stream';

header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . addslashes($fileName) . '"');
header('X-Accel-Buffering: no');

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 120,
    CURLOPT_WRITEFUNCTION  => function($ch, $data) { echo $data; return strlen($data); },
]);
curl_exec($ch);
curl_close($ch);
