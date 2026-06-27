<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;
use TelegramDrive\Database;
use Dotenv\Dotenv;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$user          = Auth::requireUser();
$token         = $_ENV['BOT_TOKEN']       ?? '';
$storageChatId = $_ENV['STORAGE_CHAT_ID'] ?? '';

if (!$storageChatId) {
    http_response_code(503);
    echo json_encode(['error' => 'STORAGE_CHAT_ID belum dikonfigurasi di .env']);
    exit;
}

$uploaded = $_FILES['file'] ?? null;
if (!$uploaded || $uploaded['error'] !== UPLOAD_ERR_OK) {
    $errMap = [1=>'File terlalu besar (php.ini)',2=>'File terlalu besar (form)',3=>'Upload tidak lengkap',4=>'Tidak ada file'];
    http_response_code(400);
    echo json_encode(['error' => $errMap[$uploaded['error'] ?? 0] ?? 'Upload gagal']);
    exit;
}

if ($uploaded['size'] > 50 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error' => 'File melebihi batas 50MB']);
    exit;
}

$tmpPath  = $uploaded['tmp_name'];
$fileName = $uploaded['name'];
$mimeType = $uploaded['type'] ?: (mime_content_type($tmpPath) ?: 'application/octet-stream');

$ch = curl_init("https://api.telegram.org/bot{$token}/sendDocument");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_TIMEOUT        => 120,
    CURLOPT_POSTFIELDS     => [
        'chat_id'  => $storageChatId,
        'document' => new \CURLFile($tmpPath, $mimeType, $fileName),
        'caption'  => "Upload via Web — User #{$user['id']}",
    ],
]);
$res = json_decode(curl_exec($ch), true) ?? [];
curl_close($ch);

if (!($res['ok'] ?? false)) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal kirim ke Telegram: ' . ($res['description'] ?? 'unknown')]);
    exit;
}

$msg = $res['result'];
$doc = $msg['document'] ?? null;

if (!$doc) {
    http_response_code(500);
    echo json_encode(['error' => 'Respon Telegram tidak mengandung data file']);
    exit;
}

$db = new Database(__DIR__ . '/../../storage/drive.db');
$db->addFile([
    ':user_id'        => (int)$user['id'],
    ':chat_id'        => (int)$msg['chat']['id'],
    ':message_id'     => (int)$msg['message_id'],
    ':file_id'        => $doc['file_id'],
    ':file_unique_id' => $doc['file_unique_id'],
    ':file_name'      => $doc['file_name'] ?? $fileName,
    ':file_size'      => $doc['file_size'] ?? $uploaded['size'],
    ':file_type'      => 'document',
    ':mime_type'      => $doc['mime_type'] ?? $mimeType,
    ':caption'        => null,
]);

echo json_encode(['ok' => true, 'message' => 'File berhasil diupload']);
