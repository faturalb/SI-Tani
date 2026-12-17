<?php
/**
 * Beranda Operasional Petani — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'petani');
$idPetani = (int)$activeUser['id_pengguna'];

// Statistik Lahan
$stmtLahan = $pdo->prepare('
    SELECT
        COUNT(*) AS total_lahan,
        COALESCE(SUM(luas_lahan), 0) AS total_luas_m2,
        COALESCE(SUM(CASE WHEN status_aktif = 1 THEN luas_lahan ELSE 0 END), 0) AS luas_aktif_m2
    FROM lahan
    WHERE id_petani = ?
');
$stmtLahan->execute([$idPetani]);
$statLahan = $stmtLahan->fetch() ?: ['total_lahan' => 0, 'total_luas_m2' => 0, 'luas_aktif_m2' => 0];

// Statistik Penanaman Aktif
$stmtTanamAktif = $pdo->prepare("
    SELECT COUNT(*) FROM penanaman
    WHERE id_petani = ? AND status_penanaman IN ('sedang_berjalan', 'dipanen')
");
$stmtTanamAktif->execute([$idPetani]);
$jumlahTanamAktif = (int)$stmtTanamAktif->fetchColumn();

// Statistik Hasil Panen Nyata
$stmtPanen = $pdo->prepare('
    SELECT COUNT(*) AS jumlah_panen, COALESCE(SUM(hasil_panen), 0) AS total_panen_kg
    FROM panen
    WHERE id_petani = ?
');
$stmtPanen->execute([$idPetani]);
$statPanen = $stmtPanen->fetch() ?: ['jumlah_panen' => 0, 'total_panen_kg' => 0];

$luasAktifHa = ((float)$statLahan['luas_aktif_m2']) / 10000;
$totalPanenKg = (float)$statPanen['total_panen_kg'];
$produktivitasRata = ($luasAktifHa > 0 && $totalPanenKg > 0)
    ? round($totalPanenKg / $luasAktifHa, 2)
    : 0.0;

// Daftar Penanaman Sedang Berjalan / Dipanen Bertahap
$stmtBerjalan = $pdo->prepare("
    SELECT
        t.*,
        l.nama_lahan,
        l.kode_lahan,
        l.luas_lahan,
        COALESCE(SUM(pn.hasil_panen), 0) AS total_panen_siklus
    FROM penanaman t
    INNER JOIN lahan l ON t.id_lahan = l.id_lahan
    LEFT JOIN panen pn ON t.id_penanaman = pn.id_penanaman
    WHERE t.id_petani = ? AND t.status_penanaman IN ('belum_dimulai', 'sedang_berjalan', 'dipanen')
    GROUP BY
        t.id_penanaman, t.id_lahan, t.id_petani, t.komoditas, t.varietas,
        t.tanggal_tanam, t.estimasi_tanggal_panen, t.status_penanaman,
        t.jumlah_benih_kg, t.catatan_penanaman, l.nama_lahan, l.kode_lahan, l.luas_lahan
    ORDER BY t.tanggal_tanam DESC, t.id_penanaman DESC
");
$stmtBerjalan->execute([$idPetani]);
$penanamanBerjalan = $stmtBerjalan->fetchAll();

// 2 Panen Terakhir untuk Evaluasi Singkat
$stmtLastPanen = $pdo->prepare('
    SELECT pn.hasil_panen, pn.tanggal_panen, t.komoditas
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    WHERE pn.id_petani = ?
    ORDER BY pn.tanggal_panen DESC, pn.id_panen DESC
    LIMIT 2
');
$stmtLastPanen->execute([$idPetani]);
$duaPanenTerakhir = $stmtLastPanen->fetchAll();

$statusBadge = info_status_verifikasi((string)$activeUser['status_verifikasi']);
$pageTitle = 'Beranda Petani — Si-Tani';
$headerTitle = 'Beranda Petani';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- Sapaan Personal -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">
            Selamat datang, <?= e($activeUser['nama_lengkap']) ?>
        </h2>
        <p class="text-sm text-[#64748B] mt-0.5">Pantau lahan garapan, siklus penanaman, dan catatan panen Anda.</p>
    </div>
    <span class="inline-flex items-center gap-2 self-start px-3 py-1.5 rounded-full text-xs font-semibold <?= e($statusBadge['class']) ?>">
        <span class="w-2 h-2 rounded-full <?= e($statusBadge['dot']) ?>"></span>
        <span>Status Keanggotaan: <?= e($statusBadge['label']) ?></span>
    </span>
</div>

<!-- Banner Status Verifikasi & Kebijakan ERDKK -->
<?php if ($activeUser['status_verifikasi'] === 'menunggu_verifikasi'): ?>
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 sm:p-5 flex items-start gap-3.5">
        <div class="w-10 h-10 rounded-lg bg-white text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
            <i data-lucide="clock" class="w-5 h-5"></i>
        </div>
        <div class="text-sm text-amber-900">
            <div class="font-heading font-bold text-base">Menunggu Verifikasi Ketua Kelompok Tani</div>
            <p class="mt-1 leading-relaxed text-amber-800">
                Pendaftaran Anda di <strong><?= e($activeUser['nama_kelompok'] ?? 'Kelompok Tani') ?></strong> sedang menunggu pencocokan manual berkas ERDKK oleh Ketua Poktan.
                Selama menunggu, seluruh fitur pencatatan lahan, penanaman, dan panen pribadi Anda <strong>sudah aktif digunakan</strong>.
            </p>
        </div>
    </div>
<?php elseif ($activeUser['status_verifikasi'] === 'ditolak'): ?>
    <div class="mb-6 bg-red-50 border border-red-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-white text-red-600 border border-red-200 flex items-center justify-center shrink-0">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
            </div>
            <div class="text-sm text-red-900">
                <div class="font-heading font-bold text-base">Permohonan Verifikasi Keanggotaan Ditolak</div>
                <p class="mt-1 text-red-800">
                    <strong>Alasan Ketua Poktan:</strong> <?= e($activeUser['alasan_penolakan'] ?: 'Tidak ada catatan alasan.') ?>
                </p>
            </div>
        </div>
        <a href="<?= e(base_url('petani/profil.php#ajukan-ulang')) ?>"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shrink-0 transition-colors btn-touch">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            <span>Perbaiki Data &amp; Ajukan Ulang</span>
        </a>
    </div>
<?php elseif ($activeUser['status_verifikasi'] === 'terverifikasi'): ?>
    <div class="mb-6 bg-[#ECFDF5] border border-emerald-200 rounded-xl px-4 py-3.5 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-white text-[#00A859] border border-emerald-200 flex items-center justify-center shrink-0">
            <i data-lucide="shield-check" class="w-5 h-5"></i>
        </div>
        <div class="text-sm text-emerald-900">
            Terdaftar sebagai anggota resmi <strong><?= e($activeUser['nama_kelompok'] ?? 'Kelompok Tani') ?></strong>
            (terverifikasi <?= e(format_tanggal_id($activeUser['tanggal_verifikasi'] ?? null)) ?>).
        </div>
    </div>
<?php endif; ?>

<!-- 3 Tombol Aksi Cepat -->
<div class="mb-6">
    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-3">Aksi Cepat Harian</h3>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <a href="<?= e(base_url('petani/lahan.php?tambah=1')) ?>"
           class="bg-white border border-gray-200 hover:border-[#00A859] rounded-xl p-4 shadow-sm flex items-center gap-3.5 transition-colors btn-touch">
            <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                <i data-lucide="plus-circle" class="w-5 h-5"></i>
            </span>
            <div>
                <div class="font-heading font-bold text-sm text-[#1E293B]">Tambah Lahan</div>
                <div class="text-xs text-[#64748B]">Daftarkan bidang lahan baru</div>
            </div>
        </a>
        <a href="<?= e(base_url('petani/penanaman.php?tambah=1')) ?>"
           class="bg-white border border-gray-200 hover:border-[#00A859] rounded-xl p-4 shadow-sm flex items-center gap-3.5 transition-colors btn-touch">
            <span class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="sprout" class="w-5 h-5"></i>
            </span>
            <div>
                <div class="font-heading font-bold text-sm text-[#1E293B]">Mulai Tanam</div>
                <div class="text-xs text-[#64748B]">Catat siklus tanam musim ini</div>
            </div>
        </a>
        <a href="<?= e(base_url('petani/panen.php?tambah=1')) ?>"
           class="bg-white border border-gray-200 hover:border-[#00A859] rounded-xl p-4 shadow-sm flex items-center gap-3.5 transition-colors btn-touch">
            <span class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i data-lucide="wheat" class="w-5 h-5"></i>
            </span>
            <div>
                <div class="font-heading font-bold text-sm text-[#1E293B]">Catat Panen</div>
                <div class="text-xs text-[#64748B]">Simpan hasil panen terbaru</div>
            </div>
        </a>
    </div>
</div>

<!-- 4 Kartu Statistik Nyata -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-[#64748B] uppercase tracking-wide">Total Lahan Saya</span>
            <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                <i data-lucide="map" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= (int)$statLahan['total_lahan'] ?> Bidang</div>
        <div class="text-xs text-[#64748B] mt-1"><?= e(format_luas($statLahan['total_luas_m2'])) ?></div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-[#64748B] uppercase tracking-wide">Penanaman Aktif</span>
            <span class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="sprout" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= $jumlahTanamAktif ?> Siklus</div>
        <div class="text-xs text-[#64748B] mt-1">Sedang berjalan / dipanen bertahap</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-[#64748B] uppercase tracking-wide">Total Hasil Panen</span>
            <span class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="wheat" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= e(format_angka_rapih($totalPanenKg)) ?> kg</div>
        <div class="text-xs text-[#64748B] mt-1">Dari <?= (int)$statPanen['jumlah_panen'] ?> catatan panen</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-[#64748B] uppercase tracking-wide">Produktivitas Rata-rata</span>
            <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                <i data-lucide="trending-up" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= e(format_angka_rapih($produktivitasRata)) ?> kg/Ha</div>
        <div class="text-xs text-[#64748B] mt-1">Berdasarkan luas lahan aktif</div>
    </div>
</div>

<!-- Konten Bawah: Penanaman Sedang Berjalan & Evaluasi Singkat -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Penanaman Sedang Berjalan -->
    <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
            <div>
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Penanaman Sedang Berjalan</h3>
                <p class="text-xs text-[#64748B]">Siklus budidaya aktif yang siap dipantau atau dicatat panennya</p>
            </div>
            <a href="<?= e(base_url('petani/penanaman.php')) ?>" class="text-xs font-semibold text-[#00A859] hover:text-[#008F4C]">
                Lihat Semua
            </a>
        </div>

        <?php if (empty($penanamanBerjalan)): ?>
            <div class="p-8 text-center">
                <div class="w-12 h-12 rounded-xl bg-gray-100 text-[#64748B] flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="sprout" class="w-6 h-6"></i>
                </div>
                <h4 class="font-heading font-bold text-base text-[#1E293B]">Belum Ada Penanaman Aktif</h4>
                <p class="text-sm text-[#64748B] mt-1 max-w-md mx-auto">
                    Mulai catat siklus penanaman pertama Anda agar jadwal estimasi panen dan riwayat budidaya tercatat rapi.
                </p>
                <a href="<?= e(base_url('petani/penanaman.php?tambah=1')) ?>"
                   class="mt-4 inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Mulai Siklus Tanam</span>
                </a>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($penanamanBerjalan as $row): ?>
                    <?php $badgeP = info_status_penanaman((string)$row['status_penanaman']); ?>
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-heading font-bold text-base text-[#1E293B]">
                                    <?= e($row['komoditas']) ?> (<?= e($row['varietas']) ?>)
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= e($badgeP['class']) ?>">
                                    <?= e($badgeP['label']) ?>
                                </span>
                            </div>
                            <div class="text-xs text-[#64748B] flex flex-wrap gap-x-4 gap-y-1">
                                <span>Lahan: <strong class="text-[#1E293B]"><?= e($row['nama_lahan']) ?></strong> (<?= e($row['kode_lahan']) ?>)</span>
                                <span>Tanam: <?= e(format_tanggal_id($row['tanggal_tanam'])) ?></span>
                                <span>Perkiraan Panen: <?= e(format_tanggal_id($row['estimasi_tanggal_panen'])) ?></span>
                            </div>
                            <?php if ((float)$row['total_panen_siklus'] > 0): ?>
                                <div class="text-xs font-medium text-blue-700">
                                    Panen sementara tercatat: <?= e(format_angka_rapih($row['total_panen_siklus'])) ?> kg
                                </div>
                            <?php endif; ?>
                        </div>
                        <a href="<?= e(base_url('petani/panen.php?tambah=1&id_penanaman=' . (int)$row['id_penanaman'])) ?>"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#ECFDF5] hover:bg-emerald-100 text-[#00A859] border border-emerald-200 text-sm font-semibold shrink-0 transition-colors btn-touch">
                            <i data-lucide="wheat" class="w-4 h-4"></i>
                            <span>Catat Panen</span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Evaluasi Singkat -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-heading font-bold text-base text-[#1E293B]">Evaluasi Singkat</h3>
                    <p class="text-xs text-[#64748B]">Perbandingan 2 panen terakhir</p>
                </div>
            </div>

            <?php if (count($duaPanenTerakhir) < 2): ?>
                <div class="p-4 rounded-xl bg-[#F3F4F6] border border-gray-200 text-sm text-[#64748B] leading-relaxed">
                    Data belum cukup untuk menghitung evaluasi perbandingan antarsiklus. Diperlukan minimal 2 catatan panen nyata.
                </div>
            <?php else: ?>
                <?php
                    $terbaru = $duaPanenTerakhir[0];
                    $sebelumnya = $duaPanenTerakhir[1];
                    $kgBaru = (float)$terbaru['hasil_panen'];
                    $kgLama = (float)$sebelumnya['hasil_panen'];
                    $selisih = $kgBaru - $kgLama;
                    $persen = $kgLama > 0 ? ($selisih / $kgLama) * 100 : 0;
                    $naik = $selisih >= 0;
                ?>
                <div class="space-y-3">
                    <div class="p-3.5 rounded-xl bg-[#F3F4F6] border border-gray-200">
                        <div class="text-xs text-[#64748B]">Panen Terbaru (<?= e($terbaru['komoditas']) ?>)</div>
                        <div class="font-heading font-bold text-lg text-[#1E293B]"><?= e(format_angka_rapih($kgBaru)) ?> kg</div>
                        <div class="text-xs text-[#64748B]"><?= e(format_tanggal_id($terbaru['tanggal_panen'])) ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-[#F3F4F6] border border-gray-200">
                        <div class="text-xs text-[#64748B]">Panen Sebelumnya (<?= e($sebelumnya['komoditas']) ?>)</div>
                        <div class="font-heading font-bold text-lg text-[#1E293B]"><?= e(format_angka_rapih($kgLama)) ?> kg</div>
                        <div class="text-xs text-[#64748B]"><?= e(format_tanggal_id($sebelumnya['tanggal_panen'])) ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl border <?= $naik ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?>">
                        <div class="text-xs font-medium">Selisih Hasil Panen</div>
                        <div class="font-heading font-bold text-base mt-0.5">
                            <?= ($selisih >= 0 ? '+' : '') . e(format_angka_rapih($selisih)) ?> kg
                            (<?= ($persen >= 0 ? '+' : '') . e(format_angka($persen, 1)) ?>%)
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <a href="<?= e(base_url('petani/evaluasi.php')) ?>"
           class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-sm font-semibold text-[#1E293B] transition-colors btn-touch">
            <i data-lucide="trending-up" class="w-4 h-4 text-[#00A859]"></i>
            <span>Lihat Evaluasi Lengkap</span>
        </a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
