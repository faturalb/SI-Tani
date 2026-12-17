<?php
/**
 * Ringkasan Eksekutif Ketua Kelompok Tani — Si-Tani.
 * Seluruh angka KPI dan grafik wajib HANYA menghitung anggota berstatus 'terverifikasi'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'ketua_poktan');
$idKetua = (int)$activeUser['id_pengguna'];
$idKelompok = (int)($activeUser['id_kelompok'] ?? 0);

// 1. Jumlah Anggota Terverifikasi & Menunggu Verifikasi
$stmtAnggota = $pdo->prepare("
    SELECT
        SUM(CASE WHEN status_verifikasi = 'terverifikasi' THEN 1 ELSE 0 END) AS jml_terverifikasi,
        SUM(CASE WHEN status_verifikasi = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS jml_menunggu
    FROM pengguna
    WHERE id_kelompok = ? AND peran = 'petani'
");
$stmtAnggota->execute([$idKelompok]);
$statAnggota = $stmtAnggota->fetch() ?: ['jml_terverifikasi' => 0, 'jml_menunggu' => 0];

// 2. Total Luas Lahan Anggota Terverifikasi
$stmtLuas = $pdo->prepare("
    SELECT COALESCE(SUM(l.luas_lahan), 0)
    FROM lahan l
    INNER JOIN pengguna u ON l.id_petani = u.id_pengguna
    WHERE u.id_kelompok = ? AND u.peran = 'petani' AND u.status_verifikasi = 'terverifikasi'
");
$stmtLuas->execute([$idKelompok]);
$totalLuasM2 = (float)$stmtLuas->fetchColumn();
$totalLuasHa = $totalLuasM2 / 10000;

// 3. Penanaman Sedang Berjalan (Hanya anggota terverifikasi)
$stmtTanam = $pdo->prepare("
    SELECT COUNT(*)
    FROM penanaman t
    INNER JOIN pengguna u ON t.id_petani = u.id_pengguna
    WHERE u.id_kelompok = ?
      AND u.peran = 'petani'
      AND u.status_verifikasi = 'terverifikasi'
      AND t.status_penanaman IN ('sedang_berjalan', 'dipanen')
");
$stmtTanam->execute([$idKelompok]);
$tanamBerjalan = (int)$stmtTanam->fetchColumn();

// 4. Total Produksi Kelompok & Komoditas Unggulan (dari View v_rekap_panen_poktan yang hanya memuat terverifikasi)
$stmtRekap = $pdo->prepare('
    SELECT komoditas, total_hasil_kg, jumlah_panen, jumlah_petani
    FROM v_rekap_panen_poktan
    WHERE id_kelompok = ?
    ORDER BY total_hasil_kg DESC
');
$stmtRekap->execute([$idKelompok]);
$rekapKomoditas = $stmtRekap->fetchAll();

$totalProduksiKg = array_reduce($rekapKomoditas, fn($carry, $r) => $carry + (float)$r['total_hasil_kg'], 0.0);

// Antrean Permohonan Verifikasi Cepat
$stmtAntrean = $pdo->prepare("
    SELECT id_pengguna, nama_lengkap, email, no_telepon, alamat_lengkap, tanggal_bergabung
    FROM pengguna
    WHERE id_kelompok = ? AND peran = 'petani' AND status_verifikasi = 'menunggu_verifikasi'
    ORDER BY tanggal_bergabung ASC, id_pengguna ASC
");
$stmtAntrean->execute([$idKelompok]);
$antreanVerifikasi = $stmtAntrean->fetchAll();

$pageTitle = 'Ringkasan Poktan — Si-Tani';
$headerTitle = 'Ringkasan Kelompok Tani';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- Identitas Poktan & Lencana Ketua -->
<div class="mb-6 bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#ECFDF5] text-[#00A859] text-xs font-semibold border border-emerald-200 mb-2">
            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
            <span>Ketua Kelompok Tani</span>
        </div>
        <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">
            <?= e($activeUser['nama_kelompok'] ?? 'Kelompok Tani') ?>
        </h2>
        <p class="text-sm text-[#64748B] mt-0.5 flex items-start gap-1.5">
            <i data-lucide="map-pin" class="w-4 h-4 text-[#00A859] shrink-0 mt-0.5"></i>
            <span><?= e($activeUser['alamat_poktan'] ?? $activeUser['alamat_lengkap']) ?></span>
        </p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="<?= e(base_url('ketua/verifikasi.php')) ?>"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
            <i data-lucide="user-check" class="w-4 h-4"></i>
            <span>Kelola Verifikasi</span>
        </a>
        <a href="<?= e(base_url('ketua/laporan.php')) ?>"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-sm font-semibold btn-touch">
            <i data-lucide="printer" class="w-4 h-4 text-[#00A859]"></i>
            <span>Rekap &amp; Cetak</span>
        </a>
    </div>
</div>

<!-- 4 Kartu Statistik Eksekutif (Khusus Terverifikasi) -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Anggota Terverifikasi</span>
            <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                <i data-lucide="users" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= (int)$statAnggota['jml_terverifikasi'] ?> Petani</div>
        <div class="text-xs text-amber-700 font-medium mt-1">
            <?= (int)$statAnggota['jml_menunggu'] ?> permohonan menunggu
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Luas Lahan Resmi</span>
            <span class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="map" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= e(format_angka($totalLuasHa, 2)) ?> Ha</div>
        <div class="text-xs text-[#64748B] mt-1"><?= e(format_angka_rapih($totalLuasM2)) ?> m² (anggota terverifikasi)</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Penanaman Berjalan</span>
            <span class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="sprout" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= $tanamBerjalan ?> Siklus</div>
        <div class="text-xs text-[#64748B] mt-1">Milik anggota terverifikasi</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Total Produksi Resmi</span>
            <span class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                <i data-lucide="wheat" class="w-5 h-5"></i>
            </span>
        </div>
        <div class="font-heading font-bold text-2xl text-[#1E293B]"><?= e(format_angka_rapih($totalProduksiKg)) ?> kg</div>
        <div class="text-xs text-[#64748B] mt-1"><?= e(format_angka($totalProduksiKg / 1000, 2)) ?> ton (terverifikasi)</div>
    </div>
</div>

<!-- Antrean Verifikasi Cepat & Grafik Komoditas -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Kotak Antrean Verifikasi Cepat -->
    <div class="lg:col-span-7 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="font-heading font-bold text-base text-[#1E293B]">Antrean Verifikasi Anggota</h3>
                <p class="text-xs text-[#64748B]">Cocokkan identitas pemohon dengan arsip fisik ERDKK kelompok sebelum menyetujui</p>
            </div>
            <a href="<?= e(base_url('ketua/verifikasi.php')) ?>" class="text-xs font-semibold text-[#00A859] hover:text-[#008F4C]">
                Halaman Verifikasi
            </a>
        </div>

        <?php if (empty($antreanVerifikasi)): ?>
            <div class="p-8 text-center">
                <div class="w-12 h-12 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="check-circle-2" class="w-6 h-6"></i>
                </div>
                <h4 class="font-heading font-bold text-base text-[#1E293B]">Tidak Ada Permohonan Menunggu</h4>
                <p class="text-sm text-[#64748B] mt-1">Seluruh permohonan pendaftaran anggota telah selesai diproses.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($antreanVerifikasi as $pemohon): ?>
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="font-heading font-bold text-base text-[#1E293B]"><?= e($pemohon['nama_lengkap']) ?></div>
                            <div class="text-xs text-[#64748B]"><?= e($pemohon['no_telepon']) ?> • <?= e($pemohon['email']) ?></div>
                            <div class="text-xs text-[#64748B]"><?= e($pemohon['alamat_lengkap']) ?></div>
                            <div class="text-xs text-amber-700 font-medium">Mendaftar <?= e(format_tanggal_id($pemohon['tanggal_bergabung'])) ?></div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="<?= e(base_url('ketua/verifikasi.php')) ?>"
                                  onsubmit="return confirm('Setujui keanggotaan <?= e($pemohon['nama_lengkap']) ?> setelah dicocokkan dengan arsip ERDKK?');"
                                  class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="setujui">
                                <input type="hidden" name="id_petani" value="<?= (int)$pemohon['id_pengguna'] ?>">
                                <input type="hidden" name="redirect_to" value="dashboard">
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-xs font-semibold btn-touch">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    <span>Setujui</span>
                                </button>
                            </form>

                            <button type="button"
                                    onclick="openTolakModal(<?= (int)$pemohon['id_pengguna'] ?>, <?= json_encode($pemohon['nama_lengkap']) ?>, 'dashboard')"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold btn-touch">
                                <i data-lucide="x" class="w-4 h-4"></i>
                                <span>Tolak</span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Grafik Komoditas Unggulan Kelompok -->
    <div class="lg:col-span-5 bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-between">
        <div>
            <h3 class="font-heading font-bold text-base text-[#1E293B]">Komoditas Unggulan Kelompok</h3>
            <p class="text-xs text-[#64748B] mb-4">Produksi nyata dari anggota berstatus terverifikasi (kg)</p>

            <?php if (empty($rekapKomoditas)): ?>
                <div class="p-6 rounded-xl bg-[#F3F4F6] text-center text-sm text-[#64748B]">
                    Belum ada catatan panen dari anggota terverifikasi.
                </div>
            <?php else: ?>
                <div class="h-60">
                    <canvas id="chartKomoditasPoktan"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <a href="<?= e(base_url('ketua/laporan.php')) ?>"
           class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-sm font-semibold text-[#1E293B] btn-touch">
            <i data-lucide="bar-chart-3" class="w-4 h-4 text-[#00A859]"></i>
            <span>Buka Rekapitulasi Lengkap</span>
        </a>
    </div>
</div>

<!-- Modal Tolak Verifikasi (Wajib Alasan) -->
<div id="modalTolakAnggota" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judulModalTolak">
    <div class="bg-white w-full max-w-md rounded-xl border border-gray-200 shadow-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="judulModalTolak" class="font-heading font-bold text-lg text-[#1E293B]">Tolak Permohonan Anggota</h3>
            <button type="button" onclick="closeModal('modalTolakAnggota')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup modal">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form method="POST" action="<?= e(base_url('ketua/verifikasi.php')) ?>" class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="tolak">
            <input type="hidden" id="tolakIdPetani" name="id_petani" value="0">
            <input type="hidden" id="tolakRedirectTo" name="redirect_to" value="dashboard">

            <p class="text-sm text-[#64748B]">
                Tuliskan alasan penolakan untuk <strong id="tolakNamaPetani" class="text-[#1E293B]"></strong> agar petani dapat memperbaiki datanya.
            </p>

            <div>
                <div class="text-xs font-semibold text-[#64748B] mb-1.5">Pilihan Alasan Cepat:</div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="setAlasanCepat('Identitas dan lokasi garapan belum tercocokkan dengan arsip fisik ERDKK kelompok.')"
                            class="text-xs px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-[#1E293B]">
                        Belum cocok di arsip ERDKK
                    </button>
                    <button type="button" onclick="setAlasanCepat('Alamat domisili berada di luar wilayah kerja kelompok tani.')"
                            class="text-xs px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-[#1E293B]">
                        Di luar wilayah kerja
                    </button>
                </div>
            </div>

            <div>
                <label for="tolakAlasanText" class="block text-sm font-semibold text-[#1E293B] mb-1">Alasan Penolakan (Wajib)</label>
                <textarea id="tolakAlasanText" name="alasan_penolakan" rows="3" required
                          placeholder="Tuliskan alasan penolakan secara jelas dan sopan..."
                          class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-red-300 focus:border-red-500"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalTolakAnggota')"
                        class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold btn-touch">
                    Konfirmasi Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTolakModal(idPetani, namaPetani, redirectTo) {
        document.getElementById('tolakIdPetani').value = idPetani;
        document.getElementById('tolakNamaPetani').textContent = namaPetani;
        document.getElementById('tolakRedirectTo').value = redirectTo || 'verifikasi';
        document.getElementById('tolakAlasanText').value = '';
        openModal('modalTolakAnggota');
    }

    function setAlasanCepat(teks) {
        document.getElementById('tolakAlasanText').value = teks;
    }

    <?php if (!empty($rekapKomoditas)): ?>
    document.addEventListener('DOMContentLoaded', function () {
        var ctx = document.getElementById('chartKomoditasPoktan');
        if (ctx && window.Chart) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_map(fn($r) => $r['komoditas'], $rekapKomoditas)) ?>,
                    datasets: [{
                        label: 'Produksi Kelompok (kg)',
                        data: <?= json_encode(array_map(fn($r) => (float)$r['total_hasil_kg'], $rekapKomoditas)) ?>,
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
    <?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
