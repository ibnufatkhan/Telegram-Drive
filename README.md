# Telegram Drive

Gunakan Telegram sebagai cloud storage pribadi yang gratis dan unlimited.

## Fitur

- 📤 Upload semua tipe file (dokumen, foto, video, audio, voice, stiker)
- 📋 List file dengan navigasi halaman via inline button
- 🔍 Pencarian file berdasarkan nama
- ⬇️ Download file langsung dari daftar
- 🗑️ Hapus file via perintah atau tombol
- 📊 Statistik penyimpanan per tipe file
- 👤 Multi-user (setiap pengguna punya file tersendiri)

## Prasyarat

- PHP >= 8.0 + ekstensi `pdo_sqlite` dan `curl`
- Composer
- Domain dengan HTTPS (untuk webhook Telegram)
- Bot Token dari [@BotFather](https://t.me/BotFather)

## Instalasi

```bash
# 1. Clone repo
git clone https://github.com/ibnufatkhan/telegram-drive.git
cd telegram-drive

# 2. Install dependencies
composer install --no-dev

# 3. Konfigurasi environment
cp .env.example .env
# Edit .env: isi BOT_TOKEN dan WEBHOOK_URL

# 4. Jalankan setup (daftarkan webhook)
php setup.php
```

## Struktur Proyek

```
telegram-drive/
├── public/
│   └── webhook.php      # Entry point webhook Telegram
├── src/
│   ├── Bot.php          # Logic utama bot & command handler
│   ├── Database.php     # Operasi database SQLite
│   └── Telegram.php     # Klien Telegram Bot API
├── storage/
│   └── drive.db         # Database SQLite (auto-dibuat)
├── .env.example
├── composer.json
└── setup.php            # Script setup webhook
```

## Perintah Bot

| Perintah | Keterangan |
|----------|------------|
| `/start` | Salam pembuka & daftar perintah |
| `/list` | Lihat semua file (dengan paginasi) |
| `/search <nama>` | Cari file berdasarkan nama |
| `/delete <id>` | Hapus file berdasarkan ID |
| `/storage` | Statistik penyimpanan |
| `/help` | Tampilkan bantuan |

## Cara Kerja

File yang dikirim ke bot **tidak disimpan di server**. Bot hanya menyimpan `file_id` dan metadata di database SQLite lokal. Saat download, bot mem-forward ulang file langsung dari server Telegram menggunakan `file_id` tersebut.

## Konfigurasi Web Server

Arahkan document root ke direktori `public/`:

```nginx
server {
    root /var/www/telegram-drive/public;
    index webhook.php;
    location / {
        try_files $uri $uri/ /webhook.php?$query_string;
    }
}
```
