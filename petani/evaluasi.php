<?php
/**
 * Evaluasi Usaha Tani Obyektif Berbasis Data Nyata — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'petani');
$idPetani = (int)$activeUser['id_pengguna'];

// 1. Total hasil panen kumulatif (kg)
$stmtTotal = $pdo->prepare('
    SELECT COUNT(*) AS jumlah_panen, COALESCE(SUM(hasil_panen), 0) AS total_panen_kg
    FROM panen
    WHERE id_petani = ?
');
$stmtTotal->execute([$idPetani]);
$statPanen = $stmtTotal->fetch() ?: ['jumlah_panen' => 0, 'total_panen_kg' => 0];
$jumlahPanen = (int)$statPanen['jumlah_panen'];
$totalPanenKg = (float)$statPanen['total_panen_kg'];

// 2. Luas lahan aktif (m² -> Ha) & Rata-rata produktivitas (kg/Ha)
$stmtLuas = $pdo->prepare('SELECT COALESCE(SUM(luas_lahan), 0) FROM lahan WHERE id_petani = ? AND status_aktif = 1');
$stmtLuas->execute([$idPetani]);
$luasAktifM2 = (float)$stmtLuas->fetchColumn();
$luasAktifHa = $luasAktifM2 / 10000;
$produktivitasRata = ($luasAktifHa > 0 && $totalPanenKg > 0) ? round($totalPanenKg / $luasAktifHa, 2) : 0.0;

// 3. Perbandingan antarsiklus (2 panen terakhir)
$stmtCompare = $pdo->prepare('
    SELECT pn.id_panen, pn.tanggal_panen, pn.hasil_panen, t.komoditas, t.varietas, l.nama_lahan
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    INNER JOIN lahan l ON pn.id_lahan = l.id_lahan
    WHERE pn.id_petani = ?
    ORDER BY pn.tanggal_panen DESC, pn.id_panen DESC
    LIMIT 2
');
$stmtCompare->execute([$idPetani]);
$duaPanen = $stmtCompare->fetchAll();

// 4. Total Produksi per Komoditas (Chart.js)
$stmtByKomoditas = $pdo->prepare('
    SELECT t.komoditas, COALESCE(SUM(pn.hasil_panen), 0) AS total_kg, COUNT(pn.id_panen) AS frekuensi
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    WHERE pn.id_petani = ?
    GROUP BY t.komoditas
    ORDER BY total_kg DESC
');
$stmtByKomoditas->execute([$idPetani]);
$byKomoditas = $stmtByKomoditas->fetchAll();

// 5. Total Hasil per Bidang Lahan (dari View v_produktivitas_lahan)
$stmtByLahan = $pdo->prepare('
    SELECT id_lahan, kode_lahan, nama_lahan, luas_lahan, total_panen_kg, produktivitas_kg_per_ha
    FROM v_produktivitas_lahan
    WHERE id_petani = ?
    ORDER BY total_panen_kg DESC, nama_lahan ASC
');
$stmtByLahan->execute([$idPetani]);
$byLahan = $stmtByLahan->fetchAll();

$pageTitle = 'Evaluasi Usaha Tani — Si-Tani';
$headerTitle = 'Evaluasi Usaha Tani';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Evaluasi Usaha Tani</h2>
    <p class="text-sm text-[#64748B] mt-0.5">Seluruh metrik dan grafik dihitung langsung dari catatan lahan dan panen nyata Anda.</p>
</div>

<?php if ($jumlahPanen === 0): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-gray-100 text-[#64748B] flex items-center justify-center mx-auto mb-3">
            <i data-lucide="trending-up" class="w-6 h-6"></i>
        </div>
        <h3 class="font-heading font-bold text-lg text-[#1E293B]">Data belum cukup untuk menghitung evaluasi.</h3>
        <p class="text-sm text-[#64748B] mt-1 max-w-md mx-auto">
            Anda belum memiliki catatan hasil panen. Catat hasil panen terlebih dahulu agar produktivitas dan grafik usaha tani dapat ditampilkan secara obyektif.
        </p>
        <a href="<?= e(base_url('petani/panen.php?tambah=1')) ?>"
           class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Catat Panen Pertama</span>
        </a>
    </div>
<?php else: ?>
    <!-- Ringkasan Metrik Utama -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Hasil Panen Kumulatif</span>
                <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                    <i data-lucide="wheat" class="w-5 h-5"></i>
                </span>
            </div>
            <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= e(format_angka_rapih($totalPanenKg)) ?> kg</div>
            <div class="text-xs text-[#64748B] mt-1">Tercatat dari <?= $jumlahPanen ?> kali panen (<?= e(format_angka($totalPanenKg / 1000, 2)) ?> ton)</div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Produktivitas Rata-rata</span>
                <span class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="gauge" class="w-5 h-5"></i>
                </span>
            </div>
            <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= e(format_angka_rapih($produktivitasRata)) ?> kg/Ha</div>
            <div class="text-xs text-[#64748B] mt-1">Luas lahan aktif: <?= e(format_luas($luasAktifM2)) ?></div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Perbandingan Antarsiklus</span>
                <span class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="git-compare" class="w-5 h-5"></i>
                </span>
            </div>
            <?php if (count($duaPanen) < 2): ?>
                <div class="text-sm font-medium text-[#64748B] mt-2">
                    Data belum cukup untuk menghitung evaluasi. (Minimal 2 catatan panen).
                </div>
            <?php else: ?>
                <?php
                    $baru = (float)$duaPanen[0]['hasil_panen'];
                    $lama = (float)$duaPanen[1]['hasil_panen'];
                    $selisih = $baru - $lama;
                    $persen = $lama > 0 ? ($selisih / $lama) * 100 : 0;
                ?>
                <div class="font-heading font-bold text-2xl <?= $selisih >= 0 ? 'text-[#00A859]' : 'text-amber-700' ?>">
                    <?= ($selisih >= 0 ? '+' : '') . e(format_angka_rapih($selisih)) ?> kg
                    (<?= ($persen >= 0 ? '+' : '') . e(format_angka($persen, 1)) ?>%)
                </div>
                <div class="text-xs text-[#64748B] mt-1">
                    Sebelumnya <?= e(format_angka_rapih($lama)) ?> kg &rarr; Terbaru <?= e(format_angka_rapih($baru)) ?> kg
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detail Perbandingan Antarsiklus jika >= 2 -->
    <?php if (count($duaPanen) >= 2): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm mb-6">
            <h3 class="font-heading font-bold text-base text-[#1E293B] mb-3">Rincian Dua Catatan Panen Terakhir</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-[#F3F4F6] border border-gray-200">
                    <div class="text-xs font-semibold text-[#64748B]">Panen Sebelumnya</div>
                    <div class="font-heading font-bold text-lg text-[#1E293B] mt-0.5"><?= e(format_angka_rapih($duaPanen[1]['hasil_panen'])) ?> kg</div>
                    <div class="text-xs text-[#64748B] mt-1">
                        <?= e($duaPanen[1]['komoditas']) ?> (<?= e($duaPanen[1]['varietas']) ?>) • <?= e($duaPanen[1]['nama_lahan']) ?> • <?= e(format_tanggal_id($duaPanen[1]['tanggal_panen'])) ?>
                    </div>
                </div>
                <div class="p-4 rounded-xl bg-[#ECFDF5] border border-emerald-200">
                    <div class="text-xs font-semibold text-[#00A859]">Panen Terbaru</div>
                    <div class="font-heading font-bold text-lg text-[#1E293B] mt-0.5"><?= e(format_angka_rapih($duaPanen[0]['hasil_panen'])) ?> kg</div>
                    <div class="text-xs text-emerald-900 mt-1">
                        <?= e($duaPanen[0]['komoditas']) ?> (<?= e($duaPanen[0]['varietas']) ?>) • <?= e($duaPanen[0]['nama_lahan']) ?> • <?= e(format_tanggal_id($duaPanen[0]['tanggal_panen'])) ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Grafik Chart.js -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <h3 class="font-heading font-bold text-base text-[#1E293B] mb-1">Total Produksi per Komoditas (kg)</h3>
            <p class="text-xs text-[#64748B] mb-4">Akumulasi hasil panen berdasarkan komoditas yang ditanam</p>
            <div class="h-64">
                <canvas id="chartKomoditasPetani"></canvas>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <h3 class="font-heading font-bold text-base text-[#1E293B] mb-1">Total Hasil per Bidang Lahan (kg)</h3>
            <p class="text-xs text-[#64748B] mb-4">Perbandingan hasil panen nyata antarbidang lahan milik Anda</p>
            <div class="h-64">
                <canvas id="chartLahanPetani"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Produktivitas per Bidang Lahan -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200">
            <h3 class="font-heading font-bold text-base text-[#1E293B]">Tabel Produktivitas per Bidang Lahan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F3F4F6] text-xs uppercase text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Lahan</th>
                        <th class="px-5 py-3 font-semibold">Luas</th>
                        <th class="px-5 py-3 font-semibold">Total Panen</th>
                        <th class="px-5 py-3 font-semibold">Produktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($byLahan as $bl): ?>
                        <tr>
                            <td class="px-5 py-3 font-medium text-[#1E293B]">
                                <?= e($bl['nama_lahan']) ?>
                                <span class="text-xs text-[#64748B]">(<?= e($bl['kode_lahan']) ?>)</span>
                            </td>
                            <td class="px-5 py-3 text-[#64748B]"><?= e(format_luas($bl['luas_lahan'])) ?></td>
                            <td class="px-5 py-3 font-semibold text-[#1E293B]"><?= e(format_angka_rapih($bl['total_panen_kg'])) ?> kg</td>
                            <td class="px-5 py-3 font-bold text-[#00A859]"><?= e(format_angka_rapih($bl['produktivitas_kg_per_ha'])) ?> kg/Ha</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var komLabels = <?= json_encode(array_map(fn($r) => $r['komoditas'], $byKomoditas)) ?>;
            var komData   = <?= json_encode(array_map(fn($r) => (float)$r['total_kg'], $byKomoditas)) ?>;

            var lahanLabels = <?= json_encode(array_map(fn($r) => $r['nama_lahan'], $byLahan)) ?>;
            var lahanData   = <?= json_encode(array_map(fn($r) => (float)$r['total_panen_kg'], $byLahan)) ?>;

            var ctxKom = document.getElementById('chartKomoditasPetani');
            if (ctxKom && window.Chart) {
                new Chart(ctxKom, {
                    type: 'bar',
                    data: {
                        labels: komLabels,
                        datasets: [{
                            label: 'Hasil Panen (kg)',
                            data: komData,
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

            var ctxLahan = document.getElementById('chartLahanPetani');
            if (ctxLahan && window.Chart) {
                new Chart(ctxLahan, {
                    type: 'bar',
                    data: {
                        labels: lahanLabels,
                        datasets: [{
                            label: 'Total Panen (kg)',
                            data: lahanData,
                            backgroundColor: '#3B82F6',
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
