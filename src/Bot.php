<?php

namespace TelegramDrive;

class Bot
{
    private const PER_PAGE = 5;

    public function __construct(
        private Telegram $telegram,
        private Database $db,
    ) {}

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);
            return;
        }

        $message = $update['message'] ?? $update['channel_post'] ?? null;
        if (!$message) return;

        if (isset($message['document'])) {
            $this->saveFile($message, $message['document'], 'document');
        } elseif (isset($message['photo'])) {
            $this->saveFile($message, end($message['photo']), 'photo');
        } elseif (isset($message['video'])) {
            $this->saveFile($message, $message['video'], 'video');
        } elseif (isset($message['audio'])) {
            $this->saveFile($message, $message['audio'], 'audio');
        } elseif (isset($message['voice'])) {
            $this->saveFile($message, $message['voice'], 'voice');
        } elseif (isset($message['video_note'])) {
            $this->saveFile($message, $message['video_note'], 'video_note');
        } elseif (isset($message['sticker'])) {
            $this->saveFile($message, $message['sticker'], 'sticker');
        } elseif (isset($message['text'])) {
            $this->dispatchCommand($message);
        }
    }

    // ─── Commands ────────────────────────────────────────────────────────────

    private function dispatchCommand(array $message): void
    {
        $text = $message['text'];
        if (!str_starts_with($text, '/')) return;

        [$cmd, $args] = array_pad(explode(' ', $text, 2), 2, '');
        $cmd = strtolower(explode('@', $cmd)[0]);

        match ($cmd) {
            '/start'   => $this->cmdStart($message),
            '/help'    => $this->cmdHelp($message),
            '/list'    => $this->cmdList($message, 1),
            '/search'  => $this->cmdSearch($message, trim($args)),
            '/delete'  => $this->cmdDelete($message, trim($args)),
            '/storage' => $this->cmdStorage($message),
            default    => null,
        };
    }

    private function cmdStart(array $message): void
    {
        $name = htmlspecialchars($message['from']['first_name'] ?? 'there');
        $this->telegram->sendMessage($message['chat']['id'],
            "👋 Halo, <b>{$name}</b>!\n\n" .
            "Selamat datang di <b>Telegram Drive</b> — cloud storage pribadi yang ditenagai Telegram.\n\n" .
            "📤 <b>Upload:</b> Kirim file, foto, video, atau audio langsung ke chat ini\n" .
            "📋 <b>Daftar file:</b> /list\n" .
            "🔍 <b>Cari file:</b> /search &lt;nama&gt;\n" .
            "🗑️ <b>Hapus file:</b> /delete &lt;id&gt;\n" .
            "📊 <b>Statistik:</b> /storage\n" .
            "❓ <b>Bantuan:</b> /help"
        );
    }

    private function cmdHelp(array $message): void
    {
        $this->telegram->sendMessage($message['chat']['id'],
            "📖 <b>Telegram Drive — Bantuan</b>\n\n" .
            "<b>📤 Upload File</b>\n" .
            "Kirim file apa saja langsung ke bot ini.\n" .
            "Didukung: Dokumen, Foto, Video, Audio, Voice, Stiker\n\n" .
            "<b>📋 Perintah</b>\n" .
            "/list — Lihat semua file Anda\n" .
            "/search &lt;query&gt; — Cari file berdasarkan nama\n" .
            "/delete &lt;id&gt; — Hapus file berdasarkan ID\n" .
            "/storage — Lihat statistik penyimpanan\n" .
            "/help — Tampilkan pesan bantuan ini\n\n" .
            "<b>💡 Tips</b>\n" .
            "• Gunakan /list untuk menelusuri dan mengunduh file via tombol\n" .
            "• ID file ditampilkan di /list dan /search"
        );
    }

    private function cmdList(array $message, int $page, ?int $editMsgId = null): void
    {
        $userId = $message['from']['id'];
        $chatId = $message['chat']['id'];
        $total  = $this->db->countFiles($userId);

        if ($total === 0) {
            $this->telegram->sendMessage($chatId,
                "📂 Drive Anda kosong.\nKirim file apa saja untuk memulai!"
            );
            return;
        }

        $files      = $this->db->getFiles($userId, $page, self::PER_PAGE);
        $totalPages = (int) ceil($total / self::PER_PAGE);

        $text    = "📂 <b>File Anda</b> — Halaman {$page}/{$totalPages} ({$total} file)\n\n";
        $buttons = [];

        foreach ($files as $file) {
            $name = htmlspecialchars($file['file_name'] ?? ucfirst($file['file_type']));
            $size = $this->formatSize($file['file_size'] ?? 0);
            $icon = $this->typeIcon($file['file_type']);
            $date = date('d/m/Y', strtotime($file['created_at']));

            $text .= "{$icon} <b>{$name}</b>\n";
            $text .= "   ID: <code>{$file['id']}</code> · {$size} · {$date}\n\n";
            $buttons[] = [
                ['text' => "⬇️ {$name}", 'callback_data' => "dl:{$file['id']}"],
                ['text' => '🗑️ Hapus',   'callback_data' => "del:{$file['id']}"],
            ];
        }

        $nav = [];
        if ($page > 1)          $nav[] = ['text' => '◀️ Prev', 'callback_data' => "list:" . ($page - 1)];
        if ($page < $totalPages) $nav[] = ['text' => 'Next ▶️', 'callback_data' => "list:" . ($page + 1)];
        if ($nav) $buttons[] = $nav;

        $markup = json_encode(['inline_keyboard' => $buttons]);

        if ($editMsgId) {
            $this->telegram->editMessageText($chatId, $editMsgId, $text, ['reply_markup' => $markup]);
        } else {
            $this->telegram->sendMessage($chatId, $text, ['reply_markup' => $markup]);
        }
    }

    private function cmdSearch(array $message, string $query): void
    {
        $userId = $message['from']['id'];
        $chatId = $message['chat']['id'];

        if ($query === '') {
            $this->telegram->sendMessage($chatId, "🔍 Penggunaan: /search &lt;nama file&gt;");
            return;
        }

        $files   = $this->db->searchFiles($userId, $query);
        $total   = $this->db->countSearch($userId, $query);
        $qEsc    = htmlspecialchars($query);

        if (empty($files)) {
            $this->telegram->sendMessage($chatId, "🔍 Tidak ada file ditemukan untuk \"<b>{$qEsc}</b>\".");
            return;
        }

        $text    = "🔍 <b>Hasil pencarian: \"{$qEsc}\"</b> — {$total} ditemukan\n\n";
        $buttons = [];

        foreach ($files as $file) {
            $name = htmlspecialchars($file['file_name'] ?? ucfirst($file['file_type']));
            $size = $this->formatSize($file['file_size'] ?? 0);
            $icon = $this->typeIcon($file['file_type']);
            $text .= "{$icon} <b>{$name}</b> — ID: <code>{$file['id']}</code> · {$size}\n";
            $buttons[] = [
                ['text' => "⬇️ {$name}", 'callback_data' => "dl:{$file['id']}"],
                ['text' => '🗑️ Hapus',   'callback_data' => "del:{$file['id']}"],
            ];
        }

        $this->telegram->sendMessage($chatId, $text, [
            'reply_markup' => json_encode(['inline_keyboard' => $buttons]),
        ]);
    }

    private function cmdDelete(array $message, string $args): void
    {
        $userId = $message['from']['id'];
        $chatId = $message['chat']['id'];
        $id     = (int) $args;

        if (!$id) {
            $this->telegram->sendMessage($chatId, "🗑️ Penggunaan: /delete &lt;file_id&gt;");
            return;
        }

        $file = $this->db->getFileById($id, $userId);
        if (!$file) {
            $this->telegram->sendMessage($chatId, "❌ File tidak ditemukan atau Anda tidak memiliki akses.");
            return;
        }

        $this->db->deleteFile($id, $userId);
        $name = htmlspecialchars($file['file_name'] ?? ucfirst($file['file_type']));
        $this->telegram->sendMessage($chatId, "✅ Dihapus: <b>{$name}</b>");
    }

    private function cmdStorage(array $message): void
    {
        $userId = $message['from']['id'];
        $stats  = $this->db->getStats($userId);

        $text = "📊 <b>Statistik Penyimpanan</b>\n\n";
        $text .= "📁 Total File : <b>{$stats['total_files']}</b>\n";
        $text .= "💾 Total Ukuran: <b>" . $this->formatSize($stats['total_size']) . "</b>\n";

        if (!empty($stats['by_type'])) {
            $text .= "\n<b>Berdasarkan Tipe:</b>\n";
            foreach ($stats['by_type'] as $row) {
                $icon  = $this->typeIcon($row['file_type']);
                $label = ucfirst($row['file_type']);
                $size  = $this->formatSize((int) $row['size']);
                $text .= "{$icon} {$label}: {$row['count']} file · {$size}\n";
            }
        }

        $this->telegram->sendMessage($message['chat']['id'], $text);
    }

    // ─── File handling ────────────────────────────────────────────────────────

    private function saveFile(array $message, array $fileData, string $type): void
    {
        $userId   = $message['from']['id'];
        $chatId   = $message['chat']['id'];
        $fileName = $fileData['file_name'] ?? null;

        if (!$fileName) {
            $ext      = $this->mimeToExt($fileData['mime_type'] ?? '');
            $fileName = match ($type) {
                'photo'      => 'photo_' . date('Ymd_His') . '.jpg',
                'voice'      => 'voice_' . date('Ymd_His') . '.ogg',
                'video_note' => 'vidnote_' . date('Ymd_His') . '.mp4',
                'sticker'    => 'sticker_' . date('Ymd_His') . '.webp',
                default      => $type . '_' . date('Ymd_His') . ($ext ? ".{$ext}" : ''),
            };
        }

        $this->db->addFile([
            ':user_id'        => $userId,
            ':chat_id'        => $chatId,
            ':message_id'     => $message['message_id'],
            ':file_id'        => $fileData['file_id'],
            ':file_unique_id' => $fileData['file_unique_id'],
            ':file_name'      => $fileName,
            ':file_size'      => $fileData['file_size'] ?? null,
            ':file_type'      => $type,
            ':mime_type'      => $fileData['mime_type'] ?? null,
            ':caption'        => $message['caption'] ?? null,
        ]);

        $icon = $this->typeIcon($type);
        $size = $this->formatSize($fileData['file_size'] ?? 0);
        $name = htmlspecialchars($fileName);

        $this->telegram->sendMessage($chatId,
            "✅ {$icon} <b>{$name}</b> tersimpan!\n" .
            "📦 Ukuran: {$size}\n" .
            "📋 Gunakan /list untuk melihat semua file."
        );
    }

    // ─── Callback handler ─────────────────────────────────────────────────────

    private function handleCallback(array $cb): void
    {
        $data   = $cb['data'];
        $msg    = $cb['message'];
        $userId = $cb['from']['id'];
        $chatId = $msg['chat']['id'];
        $msgId  = $msg['message_id'];

        $this->telegram->answerCallbackQuery($cb['id']);

        if (str_starts_with($data, 'dl:')) {
            $id   = (int) substr($data, 3);
            $file = $this->db->getFileById($id, $userId);
            if ($file) {
                $this->telegram->copyMessage($chatId, $file['chat_id'], $file['message_id']);
            } else {
                $this->telegram->sendMessage($chatId, "❌ File tidak ditemukan.");
            }

        } elseif (str_starts_with($data, 'del:')) {
            $id   = (int) substr($data, 4);
            $file = $this->db->getFileById($id, $userId);
            if ($file) {
                $this->db->deleteFile($id, $userId);
                $name = htmlspecialchars($file['file_name'] ?? ucfirst($file['file_type']));
                $this->telegram->sendMessage($chatId, "✅ Dihapus: <b>{$name}</b>");
            } else {
                $this->telegram->sendMessage($chatId, "❌ File tidak ditemukan.");
            }

        } elseif (str_starts_with($data, 'list:')) {
            $page    = (int) substr($data, 5);
            $fakeMsg = ['from' => ['id' => $userId], 'chat' => ['id' => $chatId]];
            $this->cmdList($fakeMsg, $page, $msgId);
        }
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function formatSize(int $bytes): string
    {
        if ($bytes === 0) return '—';
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < 3) { $bytes /= 1024; $i++; }
        return round($bytes, 1) . ' ' . $units[$i];
    }

    private function typeIcon(string $type): string
    {
        return match ($type) {
            'document'   => '📄',
            'photo'      => '🖼️',
            'video'      => '🎬',
            'audio'      => '🎵',
            'voice'      => '🎙️',
            'video_note' => '📹',
            'sticker'    => '🎭',
            default      => '📎',
        };
    }

    private function mimeToExt(string $mime): string
    {
        return match ($mime) {
            'image/jpeg'       => 'jpg',
            'image/png'        => 'png',
            'image/gif'        => 'gif',
            'image/webp'       => 'webp',
            'video/mp4'        => 'mp4',
            'audio/mpeg'       => 'mp3',
            'audio/ogg'        => 'ogg',
            'application/pdf'  => 'pdf',
            'application/zip'  => 'zip',
            default            => '',
        };
    }
}
