<?php
/**
 * Topbar aplikasi Si-Tani.
 * Menampilkan nama halaman, informasi kelompok tani, tombol notifikasi, dan tombol keluar.
 */

declare(strict_types=1);

$unreadNotifCount = unread_notification_count($pdo, (int)$activeUser['id_pengguna']);
$flashMessage = get_flash();
$namaPoktanTopbar = !empty($activeUser['nama_kelompok'])
    ? $activeUser['nama_kelompok']
    : 'Belum Terhubung ke Kelompok Tani';
?>
<?php if ($flashMessage !== null): ?>
    <div id="serverFlashData"
         data-type="<?= e($flashMessage['type']) ?>"
         data-message="<?= e($flashMessage['message']) ?>"
         class="hidden"></div>
<?php endif; ?>

<header class="bg-white border-b border-gray-200 sticky top-0 z-20 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <!-- Kiri: Brand mobile & judul halaman -->
        <div class="flex items-center gap-3 min-w-0">
            <a href="<?= e(base_url($activeUser['peran'] === 'ketua_poktan' ? 'ketua/dashboard.php' : 'petani/dashboard.php')) ?>"
               class="lg:hidden w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                <i data-lucide="sprout" class="w-5 h-5"></i>
            </a>
            <div class="min-w-0">
                <h1 class="font-heading font-bold text-base sm:text-lg text-[#1E293B] truncate">
                    <?= e($headerTitle ?? $pageTitle ?? 'Si-Tani') ?>
                </h1>
                <p class="text-xs text-[#64748B] truncate flex items-center gap-1.5">
                    <i data-lucide="users" class="w-3.5 h-3.5 text-[#00A859] shrink-0"></i>
                    <span class="truncate"><?= e($namaPoktanTopbar) ?></span>
                </p>
            </div>
        </div>

        <!-- Kanan: Tombol Notifikasi & Keluar -->
        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    id="btnOpenNotif"
                    onclick="openNotifModal()"
                    class="relative inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-[#1E293B] hover:bg-gray-50 transition-colors btn-touch"
                    aria-label="Buka notifikasi">
                <span class="relative flex items-center justify-center">
                    <i data-lucide="bell" class="w-5 h-5 text-[#64748B]"></i>
                    <span id="notifBadge"
                          class="<?= $unreadNotifCount > 0 ? '' : 'hidden' ?> -top-1.5 -right-1.5 absolute min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[11px] font-bold flex items-center justify-center">
                        <?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?>
                    </span>
                </span>
                <span class="hidden sm:inline">Notifikasi</span>
            </button>

            <a href="<?= e(base_url('auth/logout.php')) ?>"
               class="lg:hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-red-600 hover:bg-red-50 transition-colors btn-touch"
               title="Keluar Akun">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Keluar</span>
            </a>
        </div>
    </div>
</header>

<main class="flex-1 pb-24 lg:pb-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
