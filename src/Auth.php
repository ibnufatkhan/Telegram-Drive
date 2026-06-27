<?php

namespace TelegramDrive;

class Auth
{
    public static function verify(array $data, string $botToken): bool
    {
        $hash = $data['hash'] ?? '';
        unset($data['hash']);
        ksort($data);
        $checkStr  = implode("\n", array_map(fn($k, $v) => "{$k}={$v}", array_keys($data), $data));
        $secretKey = hash('sha256', $botToken, true);
        return hash_equals(hash_hmac('sha256', $checkStr, $secretKey), $hash);
    }

    public static function isExpired(array $data, int $maxAge = 86400): bool
    {
        return (time() - (int)($data['auth_date'] ?? 0)) > $maxAge;
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
    }

    public static function getUser(): ?array
    {
        self::start();
        return $_SESSION['tg_user'] ?? null;
    }

    public static function setUser(array $user): void
    {
        self::start();
        $_SESSION['tg_user'] = $user;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_destroy();
    }

    public static function requireUser(): array
    {
        $user = self::getUser();
        if (!$user) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        return $user;
    }
}
