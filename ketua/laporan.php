<?php
/**
 * Rekapitulasi Produksi Resmi Kelompok Tani — Si-Tani.
 * HANYA menghitung data panen dari anggota berstatus 'terverifikasi'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'ketua_poktan');
$idKelompok = (int)($activeUser['id_kelompok'] ?? 0);

// Filter periode & komoditas
$filterKomoditas = trim((string)($_GET['komoditas'] ?? ''));
$dariTanggal     = trim((string)($_GET['dari'] ?? ''));
$sampaiTanggal   = trim((string)($_GET['sampai'] ?? ''));

// Daftar komoditas terverifikasi di poktan ini
$stmtKomList = $pdo->prepare("
    SELECT DISTINCT t.komoditas
    FROM penanaman t
    INNER JOIN pengguna u ON t.id_petani = u.id_pengguna
    WHERE u.id_kelompok = ? AND u.peran = 'petani' AND u.status_verifikasi = 'terverifikasi'
    ORDER BY t.komoditas ASC
");
$stmtKomList->execute([$idKelompok]);
$daftarKomoditas = $stmtKomList->fetchAll(PDO::FETCH_COLUMN);

$whereClauses = ["u.id_kelompok = ?", "u.peran = 'petani'", "u.status_verifikasi = 'terverifikasi'"];
$params = [$idKelompok];

if ($filterKomoditas !== '') {
    $whereClauses[] = 't.komoditas = ?';
    $params[] = $filterKomoditas;
}
if ($dariTanggal !== '') {
    $whereClauses[] = 'pn.tanggal_panen >= ?';
    $params[] = $dariTanggal;
}
if ($sampaiTanggal !== '') {
    $whereClauses[] = 'pn.tanggal_panen <= ?';
    $params[] = $sampaiTanggal;
}
$whereSql = implode(' AND ', $whereClauses);

// Rekap per Komoditas
$stmtRekapKom = $pdo->prepare("
    SELECT
        t.komoditas,
        COUNT(DISTINCT u.id_pengguna) AS jumlah_petani,
        COUNT(pn.id_panen) AS jumlah_panen,
        COALESCE(SUM(pn.hasil_panen), 0) AS total_kg
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    INNER JOIN pengguna u ON pn.id_petani = u.id_pengguna
    WHERE {$whereSql}
    GROUP BY t.komoditas
    ORDER BY total_kg DESC
");
$stmtRekapKom->execute($params);
$rekapKomoditas = $stmtRekapKom->fetchAll();

// Rekap per Petani Terverifikasi
$stmtRekapPetani = $pdo->prepare("
    SELECT
        u.id_pengguna,
        u.nama_lengkap,
        u.no_telepon,
        COUNT(pn.id_panen) AS jumlah_panen,
        COALESCE(SUM(pn.hasil_panen), 0) AS total_kg
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    INNER JOIN pengguna u ON pn.id_petani = u.id_pengguna
    WHERE {$whereSql}
    GROUP BY u.id_pengguna, u.nama_lengkap, u.no_telepon
    ORDER BY total_kg DESC, u.nama_lengkap ASC
");
$stmtRekapPetani->execute($params);
$rekapPetani = $stmtRekapPetani->fetchAll();

$grandTotalKg = array_reduce($rekapKomoditas, fn($c, $r) => $c + (float)$r['total_kg'], 0.0);

$queryParams = array_filter([
    'komoditas' => $filterKomoditas,
    'dari'      => $dariTanggal,
    'sampai'    => $sampaiTanggal,
]);
$csvUrl = base_url('api/export_csv.php?' . http_build_query(array_merge(['scope' => 'ketua'], $queryParams)));
$cetakUrl = base_url('ketua/cetak_laporan.php' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : ''));

$pageTitle = 'Rekap & Laporan — Si-Tani';
$headerTitle = 'Rekapitulasi & Laporan';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
        <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Rekapitulasi Produksi Kelompok</h2>
        <p class="text-sm text-[#64748B] mt-0.5">Laporan resmi hanya menghitung hasil panen dari anggota berstatus <strong>Terverifikasi</strong>.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="<?= e($csvUrl) ?>"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-sm font-semibold btn-touch">
            <i data-lucide="download" class="w-4 h-4 text-[#00A859]"></i>
            <span>Unduh CSV</span>
        </a>
        <a href="<?= e($cetakUrl) ?>" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Buka Halaman Cetak Resmi (PDF)</span>
        </a>
    </div>
</div>

<!-- Filter Periode & Komoditas -->
<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-6">
    <form method="GET" action="<?= e(base_url('ketua/laporan.php')) ?>" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-4">
            <label for="lapKomoditas" class="block text-xs font-semibold text-[#64748B] mb-1">Komoditas</label>
            <select id="lapKomoditas" name="komoditas"
                    class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="">Semua Komoditas</option>
                <?php foreach ($daftarKomoditas as $kom): ?>
                    <option value="<?= e($kom) ?>" <?= $filterKomoditas === $kom ? 'selected' : '' ?>><?= e($kom) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sm:col-span-3">
            <label for="lapDari" class="block text-xs font-semibold text-[#64748B] mb-1">Dari Tanggal</label>
            <input type="date" id="lapDari" name="dari" value="<?= e($dariTanggal) ?>"
                   class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B]">
        </div>
        <div class="sm:col-span-3">
            <label for="lapSampai" class="block text-xs font-semibold text-[#64748B] mb-1">Sampai Tanggal</label>
            <input type="date" id="lapSampai" name="sampai" value="<?= e($sampaiTanggal) ?>"
                   class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B]">
        </div>
        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                Tampilkan
            </button>
            <?php if ($filterKomoditas !== '' || $dariTanggal !== '' || $sampaiTanggal !== ''): ?>
                <a href="<?= e(base_url('ketua/laporan.php')) ?>" class="px-3 py-2 rounded-lg border border-gray-200 text-sm text-[#64748B] hover:bg-gray-50 flex items-center justify-center btn-touch" title="Reset">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Total Produksi Terfilter -->
<div class="bg-[#ECFDF5] border border-emerald-200 rounded-xl p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="text-xs font-bold uppercase tracking-wider text-[#00A859]">Total Produksi Resmi Kelompok (Terverifikasi)</div>
        <div class="text-xs text-emerald-900 mt-0.5">
            <?= $filterKomoditas !== '' ? 'Komoditas: ' . e($filterKomoditas) . ' • ' : 'Semua Komoditas • ' ?>
            <?= ($dariTanggal !== '' || $sampaiTanggal !== '') ? 'Periode: ' . e($dariTanggal ?: 'Awal') . ' s.d. ' . e($sampaiTanggal ?: 'Sekarang') : 'Seluruh Periode' ?>
        </div>
    </div>
    <div class="font-heading font-extrabold text-2xl text-[#00A859]">
        <?= e(format_angka_rapih($grandTotalKg)) ?> kg
        <span class="text-sm font-semibold text-emerald-800">(<?= e(format_angka($grandTotalKg / 1000, 2)) ?> ton)</span>
    </div>
</div>

<?php if (empty($rekapKomoditas)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm text-sm text-[#64748B]">
        Belum ada data hasil panen dari anggota terverifikasi pada periode atau komoditas yang dipilih.
    </div>
<?php else: ?>
    <!-- Grafik Chart.js -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm mb-6">
        <h3 class="font-heading font-bold text-base text-[#1E293B] mb-1">Grafik Produksi Kelompok per Komoditas (kg)</h3>
        <p class="text-xs text-[#64748B] mb-4">Berdasarkan catatan panen anggota berstatus terverifikasi</p>
        <div class="h-64">
            <canvas id="chartLaporanPoktan"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Rekap per Komoditas -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200">
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Rekap per Komoditas</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F3F4F6] text-xs uppercase text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Komoditas</th>
                            <th class="px-5 py-3 font-semibold text-center">Petani</th>
                            <th class="px-5 py-3 font-semibold text-center">Frekuensi</th>
                            <th class="px-5 py-3 font-semibold text-right">Total (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($rekapKomoditas as $rk): ?>
                            <tr>
                                <td class="px-5 py-3 font-semibold text-[#1E293B]"><?= e($rk['komoditas']) ?></td>
                                <td class="px-5 py-3 text-center text-[#64748B]"><?= (int)$rk['jumlah_petani'] ?></td>
                                <td class="px-5 py-3 text-center text-[#64748B]"><?= (int)$rk['jumlah_panen'] ?>x</td>
                                <td class="px-5 py-3 text-right font-bold text-[#00A859]"><?= e(format_angka_rapih($rk['total_kg'])) ?> kg</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rekap per Petani Terverifikasi -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200">
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Rekap per Petani Terverifikasi</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F3F4F6] text-xs uppercase text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nama Petani</th>
                            <th class="px-5 py-3 font-semibold text-center">Catatan Panen</th>
                            <th class="px-5 py-3 font-semibold text-right">Total (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($rekapPetani as $rp): ?>
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-[#1E293B]"><?= e($rp['nama_lengkap']) ?></div>
                                    <div class="text-xs text-[#64748B]"><?= e($rp['no_telepon']) ?></div>
                                </td>
                                <td class="px-5 py-3 text-center text-[#64748B]"><?= (int)$rp['jumlah_panen'] ?>x</td>
                                <td class="px-5 py-3 text-right font-bold text-[#00A859]"><?= e(format_angka_rapih($rp['total_kg'])) ?> kg</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var ctx = document.getElementById('chartLaporanPoktan');
            if (ctx && window.Chart) {
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_map(fn($r) => $r['komoditas'], $rekapKomoditas)) ?>,
                        datasets: [{
                            label: 'Total Produksi (kg)',
                            data: <?= json_encode(array_map(fn($r) => (float)$r['total_kg'], $rekapKomoditas)) ?>,
                            backgroundColor: '#00A859',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });
            }
        });
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
