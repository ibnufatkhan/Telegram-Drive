<?php

declare(strict_types=1);

/**
 * Setup script — run once via CLI:
 *   php setup.php
 */

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

$token      = $_ENV['BOT_TOKEN']   ?? '';
$webhookUrl = $_ENV['WEBHOOK_URL'] ?? '';

if (!$token || !$webhookUrl) {
    echo "❌  Salin .env.example ke .env lalu isi BOT_TOKEN dan WEBHOOK_URL\n";
    exit(1);
}

// Buat direktori storage jika belum ada
$storageDir = __DIR__ . '/storage';
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0755, true);
    echo "✅  Direktori storage/ dibuat\n";
}

// Daftarkan webhook ke Telegram
$ch = curl_init("https://api.telegram.org/bot{$token}/setWebhook");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => ['url' => rtrim($webhookUrl, '/') . '/webhook.php'],
]);
$res = json_decode(curl_exec($ch), true);
curl_close($ch);

if ($res['ok'] ?? false) {
    echo "✅  Webhook diatur ke: {$webhookUrl}/webhook.php\n";
} else {
    echo "❌  Gagal mengatur webhook: " . ($res['description'] ?? 'error tidak diketahui') . "\n";
    exit(1);
}

// Cek info bot
$ch2 = curl_init("https://api.telegram.org/bot{$token}/getMe");
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
$me = json_decode(curl_exec($ch2), true);
curl_close($ch2);

$botName = $me['result']['username'] ?? '?';
echo "🤖  Bot aktif: @{$botName}\n";
echo "\n🚀  Telegram Drive siap digunakan!\n";
