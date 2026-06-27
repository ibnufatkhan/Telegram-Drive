<?php

namespace TelegramDrive;

class Telegram
{
    private string $token;
    private string $apiUrl;

    public function __construct(string $token)
    {
        $this->token  = $token;
        $this->apiUrl = "https://api.telegram.org/bot{$token}/";
    }

    public function getFile(string $fileId): array
    {
        return $this->request('getFile', ['file_id' => $fileId]);
    }

    public function getDownloadUrl(string $fileId): ?string
    {
        $res = $this->getFile($fileId);
        if (!($res['ok'] ?? false)) return null;
        $path = $res['result']['file_path'] ?? '';
        return "https://api.telegram.org/file/bot{$this->token}/{$path}";
    }

    public function request(string $method, array $params = []): array
    {
        $ch = curl_init($this->apiUrl . $method);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result ?: '{}', true) ?? [];
    }

    public function sendMessage(int|string $chatId, string $text, array $extra = []): array
    {
        return $this->request('sendMessage', array_merge([
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public function copyMessage(int|string $chatId, int|string $fromChatId, int $messageId): array
    {
        return $this->request('copyMessage', [
            'chat_id'      => $chatId,
            'from_chat_id' => $fromChatId,
            'message_id'   => $messageId,
        ]);
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text = ''): array
    {
        return $this->request('answerCallbackQuery', [
            'callback_query_id' => $callbackQueryId,
            'text'              => $text,
        ]);
    }

    public function editMessageText(int|string $chatId, int $messageId, string $text, array $extra = []): array
    {
        return $this->request('editMessageText', array_merge([
            'chat_id'    => $chatId,
            'message_id' => $messageId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public function setWebhook(string $url): array
    {
        return $this->request('setWebhook', ['url' => $url]);
    }

    public function deleteWebhook(): array
    {
        return $this->request('deleteWebhook');
    }

    public function getMe(): array
    {
        return $this->request('getMe');
    }
}
