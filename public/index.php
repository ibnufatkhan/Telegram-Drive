<?php

require_once __DIR__ . '/../vendor/autoload.php';

use TelegramDrive\Auth;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

Auth::start();
$user          = Auth::getUser();
$botUsername   = $_ENV['BOT_USERNAME']   ?? '';
$appUrl        = rtrim($_ENV['WEBHOOK_URL'] ?? '', '/');
$hasStorage    = !empty($_ENV['STORAGE_CHAT_ID'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Telegram Drive</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
  <style>
    [x-cloak]  { display: none !important; }
    .file-card:hover .file-actions { opacity: 1; transform: translateY(0); }
    .file-actions { opacity: 0; transform: translateY(4px); transition: opacity .15s, transform .15s; }
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 99px; }
  </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">

<?php if (!$user): ?>
<!-- ══════════════════ LOGIN ══════════════════ -->
<div class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-sky-50 to-blue-100">
  <div class="bg-white rounded-3xl shadow-xl p-10 text-center max-w-sm w-full">
    <div class="w-20 h-20 bg-blue-500 rounded-2xl flex items-center justify-center text-4xl mx-auto mb-6 shadow-lg shadow-blue-200">☁️</div>
    <h1 class="text-2xl font-bold text-slate-800 mb-1">Telegram Drive</h1>
    <p class="text-slate-400 text-sm mb-8">Cloud storage pribadi berbasis Telegram</p>

    <?php if ($botUsername): ?>
      <div class="flex justify-center mb-5">
        <script async src="https://telegram.org/js/telegram-widget.js?22"
          data-telegram-login="<?= htmlspecialchars($botUsername) ?>"
          data-size="large" data-radius="10"
          data-auth-url="<?= htmlspecialchars($appUrl) ?>/auth/callback.php"
          data-request-access="write">
        </script>
      </div>
      <p class="text-xs text-slate-400">
        Atau chat bot →
        <a href="https://t.me/<?= htmlspecialchars($botUsername) ?>" target="_blank"
           class="text-blue-500 hover:underline">@<?= htmlspecialchars($botUsername) ?></a>
      </p>
    <?php else: ?>
      <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-700">
        <p class="font-medium">Konfigurasi belum lengkap</p>
        <p class="text-xs mt-1">Isi <code class="bg-amber-100 px-1 rounded">BOT_USERNAME</code> di file <code class="bg-amber-100 px-1 rounded">.env</code></p>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
      <div class="mt-4 bg-red-50 text-red-600 rounded-xl p-3 text-sm">Login gagal. Silakan coba lagi.</div>
    <?php endif; ?>
  </div>
</div>

<?php else: ?>
<!-- ══════════════════ MAIN APP ══════════════════ -->
<div
  x-data="driveApp()"
  x-init="init()"
  @dragover.window.prevent="onDragOver()"
  @dragleave.window="onDragLeave($event)"
  @drop.window.prevent="onWindowDrop($event)"
  class="flex h-screen overflow-hidden"
>

  <!-- ─── SIDEBAR ──────────────────────────────────── -->
  <aside class="w-60 bg-white border-r border-slate-200 flex flex-col flex-shrink-0">

    <!-- Logo -->
    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
      <div class="w-9 h-9 bg-blue-500 rounded-xl flex items-center justify-center text-xl shadow-sm shadow-blue-200 flex-shrink-0">☁️</div>
      <span class="font-bold text-slate-800">Telegram Drive</span>
    </div>

    <!-- Upload -->
    <div class="p-4">
      <button @click="showUploadModal = true"
        class="w-full flex items-center justify-center gap-2 bg-blue-500 hover:bg-blue-600 active:bg-blue-700 text-white text-sm font-medium rounded-xl py-2.5 transition shadow-sm shadow-blue-200">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
        Upload File
      </button>
    </div>

    <!-- Nav -->
    <nav class="px-3 flex-1 overflow-y-auto">
      <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest px-2 mb-2">Filter</p>
      <template x-for="item in navItems" :key="item.type">
        <button
          @click="setFilter(item.type)"
          :class="activeFilter === item.type
            ? 'bg-blue-50 text-blue-600 font-semibold'
            : 'text-slate-600 hover:bg-slate-50'"
          class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm transition mb-0.5">
          <span x-text="item.icon" class="text-base w-5 text-center"></span>
          <span class="flex-1 text-left" x-text="item.label"></span>
          <span x-show="item.count > 0" x-text="item.count"
            :class="activeFilter === item.type ? 'bg-blue-100 text-blue-600' : 'bg-slate-100 text-slate-500'"
            class="text-xs rounded-full px-1.5 py-0.5 min-w-[20px] text-center"></span>
        </button>
      </template>
    </nav>

    <!-- Storage Bar -->
    <div class="px-5 py-3 border-t border-slate-100">
      <div class="flex justify-between text-xs text-slate-500 mb-1">
        <span>Penyimpanan</span>
        <span x-text="stats ? stats.total_files + ' file' : '…'"></span>
      </div>
      <p class="text-xs text-slate-400" x-text="stats ? formatSize(stats.total_size) : ''"></p>
    </div>

    <!-- User -->
    <div class="px-4 py-3 border-t border-slate-100 flex items-center gap-3">
      <?php if ($user['photo_url']): ?>
        <img src="<?= htmlspecialchars($user['photo_url']) ?>" class="w-8 h-8 rounded-full flex-shrink-0 object-cover" alt="avatar">
      <?php else: ?>
        <div class="w-8 h-8 rounded-full bg-blue-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
          <?= htmlspecialchars(mb_strtoupper(mb_substr($user['first_name'], 0, 1))) ?>
        </div>
      <?php endif; ?>
      <div class="flex-1 min-w-0">
        <p class="text-sm font-medium text-slate-800 truncate">
          <?= htmlspecialchars(trim($user['first_name'] . ' ' . ($user['last_name'] ?? ''))) ?>
        </p>
        <?php if ($user['username']): ?>
          <p class="text-xs text-slate-400">@<?= htmlspecialchars($user['username']) ?></p>
        <?php endif; ?>
      </div>
      <a href="/auth/logout.php" title="Keluar"
         class="text-slate-300 hover:text-red-400 transition flex-shrink-0 p-1 rounded-lg hover:bg-red-50">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
        </svg>
      </a>
    </div>

  </aside>
  <!-- ─── END SIDEBAR ──────────────────────────────── -->

  <!-- ─── MAIN ─────────────────────────────────────── -->
  <main class="flex-1 flex flex-col overflow-hidden">

    <!-- Topbar -->
    <div class="bg-white border-b border-slate-200 px-6 py-3 flex items-center gap-4 flex-shrink-0">
      <h2 class="font-semibold text-slate-700 text-sm w-32 flex-shrink-0" x-text="activeLabel"></h2>

      <!-- Search -->
      <div class="flex-1 max-w-md relative">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" placeholder="Cari file…" x-model="search" @input="onSearch()"
          class="w-full pl-9 pr-9 py-1.5 bg-slate-100 rounded-lg text-sm outline-none focus:ring-2 focus:ring-blue-300 transition placeholder-slate-400">
        <button x-show="search" @click="search=''; onSearch()"
          class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- View Toggle -->
      <div class="flex bg-slate-100 rounded-lg p-1 gap-0.5 flex-shrink-0">
        <button @click="viewMode='grid'"
          :class="viewMode==='grid' ? 'bg-white shadow text-blue-600' : 'text-slate-400 hover:text-slate-600'"
          class="p-1.5 rounded transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
        </button>
        <button @click="viewMode='list'"
          :class="viewMode==='list' ? 'bg-white shadow text-blue-600' : 'text-slate-400 hover:text-slate-600'"
          class="p-1.5 rounded transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
        </button>
      </div>

      <span class="text-xs text-slate-400 flex-shrink-0" x-text="total > 0 ? total + ' file' : ''"></span>
    </div>

    <!-- Content -->
    <div class="flex-1 overflow-y-auto p-6">

      <!-- Loading -->
      <div x-show="loading" x-cloak class="flex items-center justify-center h-48">
        <div class="w-8 h-8 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <!-- Empty -->
      <div x-show="!loading && files.length === 0" x-cloak
           class="flex flex-col items-center justify-center h-64 text-center select-none">
        <div class="text-6xl mb-4 opacity-80" x-text="search ? '🔍' : '📂'"></div>
        <p class="font-medium text-slate-600"
           x-text="search ? 'Tidak ada hasil untuk &quot;' + search + '&quot;' : 'Drive Anda masih kosong'"></p>
        <p class="text-sm text-slate-400 mt-1" x-show="!search">Klik Upload atau kirim file ke bot Telegram</p>
      </div>

      <!-- GRID VIEW -->
      <div x-show="!loading && files.length > 0 && viewMode === 'grid'" x-cloak
           class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
        <template x-for="file in files" :key="file.id">
          <div class="file-card bg-white rounded-2xl p-4 shadow-sm hover:shadow-md transition cursor-pointer relative group border border-slate-100"
               @click="downloadFile(file)">
            <!-- Big icon -->
            <div class="text-4xl text-center mb-3 mt-1" x-text="typeIcon(file.file_type)"></div>
            <!-- Name -->
            <p class="text-xs font-semibold text-slate-700 truncate text-center mb-1"
               x-text="file.file_name || file.file_type" :title="file.file_name"></p>
            <!-- Size -->
            <p class="text-xs text-slate-400 text-center" x-text="formatSize(file.file_size)"></p>
            <!-- Action buttons -->
            <div class="file-actions absolute top-2 right-2 flex gap-1">
              <button @click.stop="downloadFile(file)" title="Download"
                class="w-6 h-6 bg-blue-500 hover:bg-blue-600 text-white rounded-lg flex items-center justify-center shadow transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
              </button>
              <button @click.stop="confirmDeleteFile = file" title="Hapus"
                class="w-6 h-6 bg-red-400 hover:bg-red-500 text-white rounded-lg flex items-center justify-center shadow transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
              </button>
            </div>
          </div>
        </template>
      </div>

      <!-- LIST VIEW -->
      <div x-show="!loading && files.length > 0 && viewMode === 'list'" x-cloak
           class="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-100">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Nama</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide hidden md:table-cell">Tipe</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide hidden sm:table-cell">Ukuran</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide hidden lg:table-cell">Tanggal</th>
              <th class="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <template x-for="file in files" :key="file.id">
              <tr class="hover:bg-slate-50 transition cursor-pointer" @click="downloadFile(file)">
                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <span class="text-xl flex-shrink-0" x-text="typeIcon(file.file_type)"></span>
                    <span class="font-medium text-slate-700 truncate max-w-xs"
                          x-text="file.file_name || file.file_type"></span>
                  </div>
                </td>
                <td class="px-4 py-3 text-slate-400 capitalize text-xs hidden md:table-cell" x-text="file.file_type"></td>
                <td class="px-4 py-3 text-slate-400 text-xs hidden sm:table-cell" x-text="formatSize(file.file_size)"></td>
                <td class="px-4 py-3 text-slate-400 text-xs hidden lg:table-cell" x-text="formatDate(file.created_at)"></td>
                <td class="px-4 py-3">
                  <div class="flex gap-1 justify-end">
                    <button @click.stop="downloadFile(file)"
                      class="p-1.5 text-blue-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </button>
                    <button @click.stop="confirmDeleteFile = file"
                      class="p-1.5 text-red-300 hover:text-red-500 hover:bg-red-50 rounded-lg transition">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div x-show="totalPages > 1" x-cloak class="flex items-center justify-center gap-2 mt-6">
        <button @click="goPage(page-1)" :disabled="page<=1"
          :class="page<=1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-white hover:shadow-sm'"
          class="px-4 py-2 rounded-xl text-sm text-slate-600 font-medium transition">← Prev</button>
        <template x-for="p in pageRange" :key="p">
          <button @click="goPage(p)"
            :class="p===page ? 'bg-blue-500 text-white shadow-sm shadow-blue-200' : 'bg-white text-slate-600 hover:shadow-sm'"
            class="w-9 h-9 rounded-xl text-sm font-semibold transition" x-text="p"></button>
        </template>
        <button @click="goPage(page+1)" :disabled="page>=totalPages"
          :class="page>=totalPages ? 'opacity-30 cursor-not-allowed' : 'hover:bg-white hover:shadow-sm'"
          class="px-4 py-2 rounded-xl text-sm text-slate-600 font-medium transition">Next →</button>
      </div>

    </div>
    <!-- End Content -->
  </main>
  <!-- ─── END MAIN ──────────────────────────────────── -->

  <!-- ══ DRAG OVERLAY ════════════════════════════════ -->
  <div x-show="isDragging" x-cloak
       x-transition:enter="transition duration-100"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       class="fixed inset-0 bg-blue-500/20 backdrop-blur-sm z-50 flex items-center justify-center pointer-events-none">
    <div class="bg-white rounded-3xl shadow-2xl px-16 py-12 text-center">
      <div class="text-6xl mb-4">📤</div>
      <p class="text-xl font-bold text-slate-800">Lepas untuk Upload</p>
      <p class="text-slate-400 text-sm mt-1">File akan ditambahkan ke antrian upload</p>
    </div>
  </div>

  <!-- ══ UPLOAD MODAL ═════════════════════════════════ -->
  <div x-show="showUploadModal" x-cloak
       x-transition:enter="transition duration-200"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       x-transition:leave="transition duration-150"
       x-transition:leave-start="opacity-100"
       x-transition:leave-end="opacity-0"
       class="fixed inset-0 bg-black/40 z-50 flex items-end sm:items-center justify-center p-4"
       @click.self="closeUploadModal()">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg"
         x-transition:enter="transition duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-4"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0">

      <!-- Header -->
      <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
        <h3 class="font-bold text-slate-800">Upload File</h3>
        <button @click="closeUploadModal()"
          class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <div class="p-6">
        <?php if (!$hasStorage): ?>
        <!-- No STORAGE_CHAT_ID -->
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-center mb-4">
          <div class="text-3xl mb-2">⚠️</div>
          <p class="font-semibold text-amber-800 text-sm">Upload via web belum aktif</p>
          <p class="text-xs text-amber-600 mt-1">Isi <code class="bg-amber-100 px-1 rounded">STORAGE_CHAT_ID</code> di <code class="bg-amber-100 px-1 rounded">.env</code></p>
          <p class="text-xs text-amber-600 mt-2">Untuk sementara, kirim file langsung ke bot Telegram.</p>
        </div>
        <?php else: ?>
        <!-- Drop Zone -->
        <div class="border-2 border-dashed border-slate-200 rounded-2xl p-10 text-center transition cursor-pointer mb-4"
             :class="modalDragging ? 'border-blue-400 bg-blue-50' : 'hover:border-blue-300 hover:bg-blue-50/50'"
             @dragover.prevent="modalDragging = true"
             @dragleave="modalDragging = false"
             @drop.prevent="onModalDrop($event)"
             @click="$refs.fileInput.click()">
          <div class="text-4xl mb-3">📂</div>
          <p class="font-semibold text-slate-700 mb-1">Drag & drop di sini</p>
          <p class="text-sm text-slate-400">atau <span class="text-blue-500 underline cursor-pointer">pilih file</span></p>
          <p class="text-xs text-slate-300 mt-2">Semua tipe · Maks. 50MB per file</p>
        </div>
        <input type="file" x-ref="fileInput" multiple class="hidden" @change="addToQueue($event.target.files)">
        <?php endif; ?>

        <!-- Upload Queue -->
        <div x-show="uploadQueue.length > 0" class="space-y-2 max-h-48 overflow-y-auto mb-4">
          <template x-for="(item, i) in uploadQueue" :key="i">
            <div class="flex items-center gap-3 bg-slate-50 rounded-xl px-3 py-2.5">
              <span class="text-xl flex-shrink-0" x-text="mimeIcon(item.file.type)"></span>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-slate-700 truncate" x-text="item.file.name"></p>
                <p class="text-xs text-slate-400" x-text="formatSize(item.file.size)"></p>
                <div x-show="item.status === 'uploading'" class="mt-1 h-1 bg-slate-200 rounded-full overflow-hidden">
                  <div class="h-1 bg-blue-500 rounded-full animate-pulse w-full"></div>
                </div>
              </div>
              <div class="flex-shrink-0 text-xs">
                <span x-show="item.status==='pending'" class="text-slate-400">Antri</span>
                <span x-show="item.status==='uploading'" class="text-blue-500">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                  </svg>
                </span>
                <span x-show="item.status==='done'" class="text-green-500 font-semibold">✓</span>
                <span x-show="item.status==='error'" class="text-red-400 font-semibold" :title="item.error">✗</span>
              </div>
              <button x-show="item.status==='pending'" @click="uploadQueue.splice(i,1)"
                class="text-slate-300 hover:text-red-400 transition flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
            </div>
          </template>
        </div>

        <!-- Submit -->
        <div x-show="uploadQueue.filter(i=>i.status==='pending').length > 0" class="flex gap-2">
          <button x-show="!uploading" @click="startUpload()"
            class="flex-1 bg-blue-500 hover:bg-blue-600 text-white rounded-xl py-3 font-semibold text-sm transition">
            Upload <span x-text="uploadQueue.filter(i=>i.status==='pending').length"></span> File
          </button>
          <button x-show="uploading" disabled
            class="flex-1 bg-blue-300 text-white rounded-xl py-3 font-semibold text-sm cursor-not-allowed flex items-center justify-center gap-2">
            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Mengupload…
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ══ DELETE CONFIRM ═══════════════════════════════ -->
  <div x-show="confirmDeleteFile" x-cloak
       x-transition:enter="transition duration-150"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
       @click.self="confirmDeleteFile = null">
    <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full p-8 text-center"
         x-transition:enter="transition duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100">
      <div class="w-16 h-16 bg-red-100 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">🗑️</div>
      <h3 class="font-bold text-slate-800 text-lg mb-2">Hapus file ini?</h3>
      <p class="text-slate-500 text-sm mb-6 line-clamp-2"
         x-text="(confirmDeleteFile?.file_name || confirmDeleteFile?.file_type || '') + ' akan dihapus dari drive.'"></p>
      <div class="flex gap-3">
        <button @click="confirmDeleteFile = null"
          class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl py-2.5 font-semibold text-sm transition">
          Batal
        </button>
        <button @click="deleteFile(confirmDeleteFile.id)"
          class="flex-1 bg-red-500 hover:bg-red-600 text-white rounded-xl py-2.5 font-semibold text-sm transition">
          Hapus
        </button>
      </div>
    </div>
  </div>

  <!-- ══ TOAST ════════════════════════════════════════ -->
  <div x-show="toast" x-cloak
       x-transition:enter="transition duration-200"
       x-transition:enter-start="opacity-0 translate-y-2"
       x-transition:enter-end="opacity-100 translate-y-0"
       x-transition:leave="transition duration-150"
       x-transition:leave-start="opacity-100"
       x-transition:leave-end="opacity-0"
       class="fixed bottom-6 right-6 z-50 pointer-events-none">
    <div class="flex items-center gap-3 px-5 py-3 rounded-2xl shadow-lg text-sm font-semibold"
         :class="{
           'bg-emerald-500 text-white': toast?.type === 'success',
           'bg-red-500 text-white':     toast?.type === 'error',
           'bg-slate-800 text-white':   toast?.type === 'info',
         }">
      <span x-text="toast?.type === 'success' ? '✓' : toast?.type === 'error' ? '✕' : 'ℹ'"></span>
      <span x-text="toast?.msg"></span>
    </div>
  </div>

</div><!-- End app -->

<script>
function driveApp() {
  return {
    files: [], stats: null, loading: false, uploading: false,
    search: '', activeFilter: 'all', page: 1, totalPages: 1, total: 0,
    viewMode: 'grid',
    showUploadModal: false,
    isDragging: false, modalDragging: false, _dragCounter: 0,
    toast: null, _toastTimer: null,
    confirmDeleteFile: null,
    uploadQueue: [],
    _searchTimer: null,

    get navItems() {
      const by = {};
      (this.stats?.by_type || []).forEach(t => by[t.file_type] = +t.count);
      return [
        {type:'all',      icon:'📁', label:'Semua File', count: this.stats?.total_files || 0},
        {type:'document', icon:'📄', label:'Dokumen',    count: by['document']   || 0},
        {type:'photo',    icon:'🖼️', label:'Foto',       count: by['photo']      || 0},
        {type:'video',    icon:'🎬', label:'Video',      count: by['video']      || 0},
        {type:'audio',    icon:'🎵', label:'Audio',      count: by['audio']      || 0},
        {type:'voice',    icon:'🎙️', label:'Voice',      count: by['voice']      || 0},
      ].filter(item => item.type==='all' || item.count>0 || item.type===this.activeFilter);
    },

    get activeLabel() {
      const m = {all:'Semua File',document:'Dokumen',photo:'Foto',video:'Video',audio:'Audio',voice:'Voice'};
      return m[this.activeFilter] || 'Semua File';
    },

    get pageRange() {
      const r=[], s=Math.max(1,this.page-2), e=Math.min(this.totalPages,this.page+2);
      for(let i=s;i<=e;i++) r.push(i);
      return r;
    },

    async init() {
      await Promise.all([this.loadStats(), this.loadFiles()]);
    },

    async loadFiles() {
      this.loading = true;
      try {
        const p = new URLSearchParams({
          page: this.page,
          q: this.search,
          type: this.activeFilter==='all' ? '' : this.activeFilter,
        });
        const res  = await fetch('/api/files.php?' + p);
        const data = await res.json();
        if (data.ok) {
          this.files = data.data;
          this.total = data.total;
          this.totalPages = data.pages;
        }
      } catch { this.showToast('Gagal memuat file', 'error'); }
      finally { this.loading = false; }
    },

    async loadStats() {
      try {
        const res = await fetch('/api/stats.php');
        const data = await res.json();
        if (data.ok) this.stats = data.data;
      } catch {}
    },

    setFilter(type) { this.activeFilter = type; this.page = 1; this.loadFiles(); },

    onSearch() {
      clearTimeout(this._searchTimer);
      this._searchTimer = setTimeout(() => { this.page = 1; this.loadFiles(); }, 350);
    },

    async goPage(p) {
      if (p<1 || p>this.totalPages || p===this.page) return;
      this.page = p; await this.loadFiles(); window.scrollTo(0,0);
    },

    downloadFile(file) { window.open('/api/download.php?id='+file.id, '_blank'); },

    async deleteFile(id) {
      this.confirmDeleteFile = null;
      try {
        const res  = await fetch('/api/delete.php?id='+id);
        const data = await res.json();
        if (data.ok) {
          this.files = this.files.filter(f => f.id != id);
          this.total = Math.max(0, this.total - 1);
          this.showToast('File berhasil dihapus', 'success');
          this.loadStats();
        } else {
          this.showToast(data.error || 'Gagal menghapus', 'error');
        }
      } catch { this.showToast('Gagal menghapus', 'error'); }
    },

    addToQueue(fileList) {
      Array.from(fileList).forEach(file => {
        this.uploadQueue.push({file, status:'pending', error:null});
      });
    },

    onModalDrop(e) {
      this.modalDragging = false;
      this.addToQueue(e.dataTransfer?.files || []);
    },

    closeUploadModal() {
      if (this.uploading) return;
      this.showUploadModal = false;
      this.uploadQueue = [];
    },

    async startUpload() {
      this.uploading = true;
      const pending = this.uploadQueue.filter(i => i.status==='pending');
      for (const item of pending) {
        item.status = 'uploading';
        try {
          const fd = new FormData();
          fd.append('file', item.file);
          const res  = await fetch('/api/upload.php', {method:'POST', body:fd});
          const data = await res.json();
          item.status = data.ok ? 'done' : 'error';
          if (!data.ok) item.error = data.error || 'Upload gagal';
        } catch { item.status='error'; item.error='Network error'; }
      }
      this.uploading = false;
      const done  = pending.filter(i=>i.status==='done').length;
      const error = pending.filter(i=>i.status==='error').length;
      if (done)  this.showToast(done + ' file berhasil diupload', 'success');
      if (error) this.showToast(error + ' file gagal diupload', 'error');
      if (done)  { await this.loadFiles(); await this.loadStats(); }
      if (!this.uploadQueue.some(i=>i.status==='pending'||i.status==='uploading')) {
        setTimeout(() => { this.showUploadModal = false; this.uploadQueue = []; }, 1500);
      }
    },

    // Global drag
    onDragOver() { this._dragCounter++; this.isDragging = true; },
    onDragLeave(e) {
      this._dragCounter--;
      if (this._dragCounter <= 0) { this._dragCounter = 0; this.isDragging = false; }
    },
    onWindowDrop(e) {
      this._dragCounter = 0; this.isDragging = false;
      const files = Array.from(e.dataTransfer?.files || []);
      if (files.length) { this.addToQueue(files); this.showUploadModal = true; }
    },

    // Helpers
    formatSize(bytes) {
      if (!bytes) return '—';
      const u=['B','KB','MB','GB']; let i=0, b=+bytes;
      while(b>=1024&&i<3){b/=1024;i++;}
      return (Math.round(b*10)/10)+' '+u[i];
    },
    formatDate(s) {
      if(!s) return '';
      return new Date(s).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'});
    },
    typeIcon(t) {
      return {document:'📄',photo:'🖼️',video:'🎬',audio:'🎵',voice:'🎙️',video_note:'📹',sticker:'🎭'}[t]||'📎';
    },
    mimeIcon(m) {
      if(!m) return '📄';
      if(m.startsWith('image/')) return '🖼️';
      if(m.startsWith('video/')) return '🎬';
      if(m.startsWith('audio/')) return '🎵';
      if(m==='application/pdf') return '📕';
      if(m.includes('zip')||m.includes('rar')) return '🗜️';
      return '📄';
    },

    showToast(msg, type='info') {
      clearTimeout(this._toastTimer);
      this.toast = {msg, type};
      this._toastTimer = setTimeout(() => this.toast = null, 3500);
    },
  };
}
</script>
<?php endif; ?>
</body>
</html>
