<?php
/**
 * Footer global aplikasi Si-Tani.
 * Menyediakan navigasi bawah mobile, modal notifikasi, modal konfirmasi global,
 * container toast notification, dan inisialisasi skrip JS.
 */

declare(strict_types=1);

$currentScriptFooter = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$userRoleFooter = $activeUser['peran'] ?? 'petani';

if ($userRoleFooter === 'ketua_poktan') {
    $mobileMainNav = [
        ['href' => 'ketua/dashboard.php',  'file' => 'dashboard.php',  'icon' => 'layout-dashboard', 'label' => 'Ringkasan'],
        ['href' => 'ketua/verifikasi.php', 'file' => 'verifikasi.php', 'icon' => 'user-check',       'label' => 'Verifikasi'],
        ['href' => 'ketua/anggota.php',    'file' => 'anggota.php',    'icon' => 'users',            'label' => 'Anggota'],
        ['href' => 'ketua/laporan.php',    'file' => 'laporan.php',    'icon' => 'bar-chart-3',      'label' => 'Laporan'],
    ];
    $mobileExtraNav = [
        ['href' => 'ketua/pertanian.php',     'file' => 'pertanian.php',     'icon' => 'sprout',     'label' => 'Pertanian Kelompok'],
        ['href' => 'ketua/profil_poktan.php', 'file' => 'profil_poktan.php', 'icon' => 'building-2', 'label' => 'Profil Kelompok'],
        ['href' => 'ketua/aktivitas.php',     'file' => 'aktivitas.php',     'icon' => 'history',    'label' => 'Riwayat Aktivitas'],
    ];
} else {
    $mobileMainNav = [
        ['href' => 'petani/dashboard.php', 'file' => 'dashboard.php', 'icon' => 'home',   'label' => 'Beranda'],
        ['href' => 'petani/lahan.php',     'file' => 'lahan.php',     'icon' => 'map',    'label' => 'Lahan'],
        ['href' => 'petani/penanaman.php', 'file' => 'penanaman.php', 'icon' => 'sprout', 'label' => 'Tanam'],
        ['href' => 'petani/panen.php',     'file' => 'panen.php',     'icon' => 'wheat',  'label' => 'Panen'],
    ];
    $mobileExtraNav = [
        ['href' => 'petani/evaluasi.php', 'file' => 'evaluasi.php', 'icon' => 'trending-up', 'label' => 'Evaluasi Usaha Tani'],
        ['href' => 'petani/profil.php',   'file' => 'profil.php',   'icon' => 'user-cog',    'label' => 'Profil & Riwayat'],
    ];
}
?>
    </div>
</main>

<footer class="hidden lg:block border-t border-gray-200 bg-white py-4 px-8 text-xs text-[#64748B] no-print">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
        <span>Si-Tani — Sistem Informasi Pertanian Terpadu</span>
        <span>Pencatatan Teratur untuk Petani &amp; Kelompok Tani</span>
    </div>
</footer>
</div><!-- /.flex-1 -->
</div><!-- /.min-h-screen -->

<!-- Navigasi Bawah Mobile (Smartphone & Tablet Kecil) -->
<nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 z-30 no-print" aria-label="Navigasi seluler">
    <div class="grid grid-cols-5 h-16">
        <?php foreach ($mobileMainNav as $mItem): ?>
            <?php $isMobActive = ($currentScriptFooter === $mItem['file']); ?>
            <a href="<?= e(base_url($mItem['href'])) ?>"
               class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium <?= $isMobActive ? 'text-[#00A859] bg-[#ECFDF5]/60' : 'text-[#64748B]' ?>">
                <i data-lucide="<?= e($mItem['icon']) ?>" class="w-5 h-5"></i>
                <span class="truncate max-w-full px-1"><?= e($mItem['label']) ?></span>
            </a>
        <?php endforeach; ?>
        <button type="button"
                onclick="openModal('modalMenuMobile')"
                class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium text-[#64748B] hover:text-[#1E293B]">
            <i data-lucide="menu" class="w-5 h-5"></i>
            <span>Lainnya</span>
        </button>
    </div>
</nav>

<!-- Modal Menu Tambahan Mobile -->
<div id="modalMenuMobile" class="hidden fixed inset-0 z-50 modal-backdrop flex items-end sm:items-center justify-center p-0 sm:p-4 no-print" role="dialog" aria-modal="true" aria-labelledby="judulMenuMobile">
    <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-xl border border-gray-200 shadow-lg p-5">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 mb-3">
            <h2 id="judulMenuMobile" class="font-heading font-bold text-base text-[#1E293B]">Menu Lainnya</h2>
            <button type="button" onclick="closeModal('modalMenuMobile')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup menu">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="space-y-2">
            <?php foreach ($mobileExtraNav as $exItem): ?>
                <a href="<?= e(base_url($exItem['href'])) ?>"
                   class="flex items-center gap-3 px-3 py-3 rounded-lg border border-gray-200 hover:bg-[#ECFDF5] hover:border-[#00A859]/30 text-sm font-medium text-[#1E293B]">
                    <span class="w-9 h-9 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                        <i data-lucide="<?= e($exItem['icon']) ?>" class="w-5 h-5"></i>
                    </span>
                    <span><?= e($exItem['label']) ?></span>
                </a>
            <?php endforeach; ?>
            <a href="<?= e(base_url('auth/logout.php')) ?>"
               class="flex items-center gap-3 px-3 py-3 rounded-lg border border-red-200 bg-red-50 text-sm font-semibold text-red-700">
                <span class="w-9 h-9 rounded-lg bg-white text-red-600 flex items-center justify-center shrink-0">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                </span>
                <span>Keluar dari Akun</span>
            </a>
        </div>
    </div>
</div>

<!-- Modal Notifikasi -->
<div id="modalNotifikasi" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4 no-print" role="dialog" aria-modal="true" aria-labelledby="judulModalNotif">
    <div class="bg-white w-full max-w-lg rounded-xl border border-gray-200 shadow-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 id="judulModalNotif" class="font-heading font-bold text-base text-[#1E293B]">Notifikasi Sistem</h2>
                    <p class="text-xs text-[#64748B]">Pemberitahuan keanggotaan dan aktivitas</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalNotifikasi')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div id="notifListContainer" class="p-4 max-h-[60vh] overflow-y-auto space-y-3 bg-[#F3F4F6]/60">
            <div class="text-center py-8 text-sm text-[#64748B]">Memuat notifikasi...</div>
        </div>

        <div class="px-5 py-3 border-t border-gray-200 bg-white flex items-center justify-between gap-2">
            <button type="button"
                    id="btnMarkAllNotif"
                    onclick="markAllNotificationsRead()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#ECFDF5] text-[#00A859] hover:bg-emerald-100 text-sm font-semibold transition-colors btn-touch">
                <i data-lucide="check-check" class="w-4 h-4"></i>
                <span>Tandai Semua Sudah Dibaca</span>
            </button>
            <button type="button"
                    onclick="closeModal('modalNotifikasi')"
                    class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Container Toast Notification -->
<div id="toastContainer" class="fixed top-4 right-4 z-[60] space-y-2 max-w-sm w-full pointer-events-none px-4 sm:px-0 no-print"></div>

<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<script>
    if (window.lucide) {
        lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
    }
</script>
</body>
</html>
