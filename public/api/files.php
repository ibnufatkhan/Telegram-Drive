<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;
use TelegramDrive\Database;
use Dotenv\Dotenv;

header('Content-Type: application/json');
$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$user    = Auth::requireUser();
$db      = new Database(__DIR__ . '/../../storage/drive.db');
$userId  = (int)$user['id'];

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$search  = trim($_GET['q'] ?? '');
$type    = trim($_GET['type'] ?? '') ?: null;

if ($search !== '') {
    $files = $db->searchFiles($userId, $search, $page, $perPage);
    $total = $db->countSearch($userId, $search);
} else {
    $files = $db->getFiles($userId, $page, $perPage, $type);
    $total = $db->countFiles($userId, $type);
}

echo json_encode([
    'ok'    => true,
    'data'  => $files,
    'total' => $total,
    'page'  => $page,
    'pages' => (int)ceil($total / $perPage),
]);
