<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$data  = $_GET;
$token = $_ENV['BOT_TOKEN'] ?? '';

if (!$token || !Auth::verify($data, $token) || Auth::isExpired($data)) {
    header('Location: /?error=auth');
    exit;
}

Auth::setUser([
    'id'         => (int)($data['id'] ?? 0),
    'first_name' => $data['first_name'] ?? '',
    'last_name'  => $data['last_name']  ?? '',
    'username'   => $data['username']   ?? '',
    'photo_url'  => $data['photo_url']  ?? '',
]);

header('Location: /');
exit;
