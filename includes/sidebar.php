<?php
/**
 * Navigasi samping (Sidebar) desktop untuk Petani dan Ketua Kelompok Tani.
 */

declare(strict_types=1);

$currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$userRole = $activeUser['peran'] ?? 'petani';

if ($userRole === 'ketua_poktan') {
    $pendingCountSidebar = 0;
    if (!empty($activeUser['id_kelompok'])) {
        $stmtPendingSidebar = $pdo->prepare("
            SELECT COUNT(*) FROM pengguna
            WHERE id_kelompok = ? AND peran = 'petani' AND status_verifikasi = 'menunggu_verifikasi'
        ");
        $stmtPendingSidebar->execute([(int)$activeUser['id_kelompok']]);
        $pendingCountSidebar = (int)$stmtPendingSidebar->fetchColumn();
    }

    $navItems = [
        ['href' => 'ketua/dashboard.php',     'file' => 'dashboard.php',     'icon' => 'layout-dashboard', 'label' => 'Ringkasan Poktan'],
        ['href' => 'ketua/verifikasi.php',    'file' => 'verifikasi.php',    'icon' => 'user-check',       'label' => 'Verifikasi Anggota', 'badge' => $pendingCountSidebar],
        ['href' => 'ketua/anggota.php',       'file' => 'anggota.php',       'icon' => 'users',            'label' => 'Anggota Kelompok'],
        ['href' => 'ketua/pertanian.php',     'file' => 'pertanian.php',     'icon' => 'sprout',           'label' => 'Pertanian Kelompok'],
        ['href' => 'ketua/laporan.php',       'file' => 'laporan.php',       'icon' => 'bar-chart-3',      'label' => 'Rekap & Laporan'],
        ['href' => 'ketua/profil_poktan.php', 'file' => 'profil_poktan.php', 'icon' => 'building-2',       'label' => 'Profil Kelompok'],
        ['href' => 'ketua/aktivitas.php',     'file' => 'aktivitas.php',     'icon' => 'history',          'label' => 'Riwayat Aktivitas'],
    ];
    $roleLabel = 'Ketua Kelompok Tani';
} else {
    $navItems = [
        ['href' => 'petani/dashboard.php', 'file' => 'dashboard.php', 'icon' => 'home',            'label' => 'Beranda'],
        ['href' => 'petani/lahan.php',     'file' => 'lahan.php',     'icon' => 'map',             'label' => 'Lahan Saya'],
        ['href' => 'petani/penanaman.php', 'file' => 'penanaman.php', 'icon' => 'sprout',          'label' => 'Siklus Penanaman'],
        ['href' => 'petani/panen.php',     'file' => 'panen.php',     'icon' => 'wheat',           'label' => 'Catatan Panen'],
        ['href' => 'petani/evaluasi.php',  'file' => 'evaluasi.php',  'icon' => 'trending-up',     'label' => 'Evaluasi Usaha'],
        ['href' => 'petani/profil.php',    'file' => 'profil.php',    'icon' => 'user-cog',        'label' => 'Profil & Riwayat'],
    ];
    $roleLabel = 'Akun Petani';
}
?>
<aside class="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-white border-r border-gray-200 z-30 no-print">
    <!-- Brand -->
    <div class="px-5 py-5 border-b border-gray-200 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
            <i data-lucide="sprout" class="w-6 h-6"></i>
        </div>
        <div class="min-w-0">
            <div class="font-heading font-bold text-lg text-[#1E293B] leading-tight">Si-Tani</div>
            <div class="text-xs text-[#64748B] truncate">Sistem Pertanian Terpadu</div>
        </div>
    </div>

    <!-- Menu Utama -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" aria-label="Navigasi utama">
        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wider text-[#64748B]">Menu Utama</p>
        <?php foreach ($navItems as $item): ?>
            <?php
                $isActive = ($currentScript === $item['file'])
                    || ($currentScript === 'cetak_laporan.php' && $item['file'] === 'laporan.php');
                $linkClass = $isActive
                    ? 'bg-[#ECFDF5] text-[#00A859] font-semibold'
                    : 'text-[#1E293B] hover:bg-gray-50 font-medium';
                $iconBoxClass = $isActive
                    ? 'bg-white text-[#00A859] shadow-sm'
                    : 'bg-gray-100 text-[#64748B] group-hover:text-[#1E293B]';
            ?>
            <a href="<?= e(base_url($item['href'])) ?>"
               class="group flex items-center justify-between px-3 py-2.5 rounded-lg text-sm transition-colors touch-target <?= $linkClass ?>">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors <?= $iconBoxClass ?>">
                        <i data-lucide="<?= e($item['icon']) ?>" class="w-5 h-5"></i>
                    </span>
                    <span class="truncate"><?= e($item['label']) ?></span>
                </span>
                <?php if (!empty($item['badge']) && (int)$item['badge'] > 0): ?>
                    <span class="ml-2 inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                        <?= (int)$item['badge'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Kartu Profil Singkat -->
    <div class="p-4 border-t border-gray-200 bg-gray-50/70">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center font-heading font-bold text-sm shrink-0">
                <?= e(mb_strtoupper(mb_substr((string)($activeUser['nama_lengkap'] ?? 'U'), 0, 2))) ?>
            </div>
            <div class="min-w-0">
                <div class="text-sm font-semibold text-[#1E293B] truncate"><?= e($activeUser['nama_lengkap'] ?? '') ?></div>
                <div class="text-xs text-[#64748B] truncate"><?= e($roleLabel) ?></div>
            </div>
        </div>
        <a href="<?= e(base_url('auth/logout.php')) ?>"
           class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-red-600 hover:bg-red-50 hover:border-red-200 transition-colors btn-touch">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span>Keluar Akun</span>
        </a>
    </div>
</aside>

<div class="flex-1 lg:pl-64 flex flex-col min-w-0">
