<?php
/**
 * Jejak Audit & Riwayat Aktivitas Kelompok Tani — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'ketua_poktan');
$idKelompok = (int)($activeUser['id_kelompok'] ?? 0);

$stmt = $pdo->prepare('
    SELECT r.*
    FROM riwayat_aktivitas r
    INNER JOIN pengguna u ON r.id_pelaku = u.id_pengguna
    WHERE u.id_kelompok = ?
    ORDER BY r.waktu_aktivitas DESC, r.id_riwayat DESC
    LIMIT 60
');
$stmt->execute([$idKelompok]);
$daftarAktivitas = $stmt->fetchAll();

$pageTitle = 'Riwayat Aktivitas — Si-Tani';
$headerTitle = 'Riwayat Aktivitas Kelompok';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Jejak Audit &amp; Aktivitas Kelompok</h2>
    <p class="text-sm text-[#64748B] mt-0.5">Linimasa kronologis aktivitas pencatatan penanaman, panen, dan verifikasi anggota kelompok.</p>
</div>

<?php if (empty($daftarAktivitas)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm text-sm text-[#64748B]">
        Belum ada aktivitas tercatat di kelompok tani ini.
    </div>
<?php else: ?>
    <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 shadow-sm">
        <div class="relative pl-6 border-l-2 border-gray-200 space-y-6">
            <?php foreach ($daftarAktivitas as $item): ?>
                <?php
                    $isKetuaAksi = ($item['peran_pelaku'] === 'ketua_poktan');
                    $dotColor = $isKetuaAksi ? 'bg-[#00A859]' : 'bg-blue-500';
                    $roleBadge = $isKetuaAksi ? 'Ketua Poktan' : 'Petani';
                ?>
                <div class="relative">
                    <span class="w-3.5 h-3.5 rounded-full <?= $dotColor ?> ring-4 ring-white absolute -left-[31px] top-1.5"></span>
                    <div class="p-4 rounded-xl bg-[#F3F4F6]/60 border border-gray-200">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-heading font-bold text-sm text-[#1E293B]"><?= e($item['nama_pelaku']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $isKetuaAksi ? 'bg-[#ECFDF5] text-[#00A859]' : 'bg-blue-50 text-blue-700' ?>">
                                    <?= e($roleBadge) ?>
                                </span>
                                <span class="text-xs font-semibold text-[#1E293B]">• <?= e($item['aksi']) ?></span>
                            </div>
                            <span class="text-xs text-[#64748B] shrink-0">
                                <?= e(format_tanggal_id($item['waktu_aktivitas'], true)) ?>
                            </span>
                        </div>
                        <div class="text-xs font-semibold text-[#00A859] mb-1">Target: <?= e($item['target_aksi']) ?></div>
                        <p class="text-sm text-[#64748B]"><?= e($item['detail_aktivitas']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
