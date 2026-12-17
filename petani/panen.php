<?php
/**
 * Catatan Hasil Panen Petani — Si-Tani.
 * Mendukung konversi satuan (kg, kuintal, ton), Panen Bertahap vs Panen Selesai,
 * filter komoditas & tanggal, dan Ekspor CSV pribadi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'petani');
$idPetani = (int)$activeUser['id_pengguna'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('petani/panen.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'tambah' || $action === 'edit') {
        $idPanen     = (int)($_POST['id_panen'] ?? 0);
        $idPenanaman = (int)($_POST['id_penanaman'] ?? 0);
        $tglPanen    = trim((string)($_POST['tanggal_panen'] ?? ''));
        $jumlahInput = (float)str_replace(',', '.', (string)($_POST['jumlah_input'] ?? '0'));
        $satuanBerat = (string)($_POST['satuan_berat'] ?? 'kg');
        $kualitas    = trim((string)($_POST['kualitas_panen'] ?? 'Grade A (Super)'));
        $modePanen   = (string)($_POST['mode_panen'] ?? 'selesai');
        $catatan     = trim((string)($_POST['catatan_panen'] ?? ''));

        $allowedQuality = ['Grade A (Super)', 'Grade B (Baik)', 'Standar Pasar'];
        if (!in_array($kualitas, $allowedQuality, true)) {
            $kualitas = 'Grade A (Super)';
        }

        $hasilKg = konversi_ke_kg($jumlahInput, $satuanBerat);

        if ($idPenanaman <= 0 || $tglPanen === '' || $hasilKg <= 0) {
            set_flash('error', 'Siklus penanaman, tanggal panen, dan jumlah hasil panen yang valid wajib diisi.');
            redirect('petani/panen.php');
        }

        $stmtTanam = $pdo->prepare('
            SELECT id_penanaman, id_lahan, komoditas, tanggal_tanam
            FROM penanaman
            WHERE id_penanaman = ? AND id_petani = ?
            LIMIT 1
        ');
        $stmtTanam->execute([$idPenanaman, $idPetani]);
        $tanamRow = $stmtTanam->fetch();

        if (!$tanamRow) {
            set_flash('error', 'Siklus penanaman tidak ditemukan atau bukan milik Anda.');
            redirect('petani/panen.php');
        }

        if (strtotime($tglPanen) < strtotime((string)$tanamRow['tanggal_tanam'])) {
            set_flash('error', 'Tanggal panen tidak boleh lebih awal dari tanggal tanam (' . format_tanggal_id($tanamRow['tanggal_tanam']) . ').');
            redirect('petani/panen.php');
        }

        $statusSiklusBaru = ($modePanen === 'bertahap') ? 'dipanen' : 'selesai';

        try {
            $pdo->beginTransaction();

            if ($action === 'tambah') {
                $stmtIns = $pdo->prepare('
                    INSERT INTO panen (id_penanaman, id_lahan, id_petani, tanggal_panen, hasil_panen, kualitas_panen, catatan_panen)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $stmtIns->execute([
                    $idPenanaman,
                    (int)$tanamRow['id_lahan'],
                    $idPetani,
                    $tglPanen,
                    $hasilKg,
                    $kualitas,
                    $catatan !== '' ? $catatan : null,
                ]);
                // Trigger trg_after_insert_panen otomatis mencatat log ke riwayat_aktivitas
                $pesanFlash = 'Catatan panen ' . $tanamRow['komoditas'] . ' sebesar ' . format_angka_rapih($hasilKg) . ' kg berhasil disimpan.';
            } else {
                $stmtUpd = $pdo->prepare('
                    UPDATE panen
                    SET id_penanaman = ?, id_lahan = ?, tanggal_panen = ?, hasil_panen = ?, kualitas_panen = ?, catatan_panen = ?
                    WHERE id_panen = ? AND id_petani = ?
                ');
                $stmtUpd->execute([
                    $idPenanaman,
                    (int)$tanamRow['id_lahan'],
                    $tglPanen,
                    $hasilKg,
                    $kualitas,
                    $catatan !== '' ? $catatan : null,
                    $idPanen,
                    $idPetani,
                ]);

                catat_aktivitas(
                    $pdo,
                    $idPetani,
                    (string)$activeUser['nama_lengkap'],
                    'petani',
                    'Memperbarui Catatan Panen',
                    (string)$tanamRow['komoditas'],
                    'Memperbarui catatan panen ' . $tanamRow['komoditas'] . ' menjadi ' . format_angka_rapih($hasilKg) . ' kg.'
                );
                $pesanFlash = 'Catatan panen berhasil diperbarui.';
            }

            $stmtUpdStatus = $pdo->prepare('UPDATE penanaman SET status_penanaman = ? WHERE id_penanaman = ? AND id_petani = ?');
            $stmtUpdStatus->execute([$statusSiklusBaru, $idPenanaman, $idPetani]);

            $pdo->commit();
            set_flash('success', $pesanFlash);
        } catch (Throwable $th) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Gagal menyimpan catatan panen. Silakan coba lagi.');
        }

        redirect('petani/panen.php');
    }

    if ($action === 'hapus') {
        $idPanen = (int)($_POST['id_panen'] ?? 0);
        $stmtCek = $pdo->prepare('
            SELECT pn.id_panen, pn.hasil_panen, t.komoditas
            FROM panen pn
            INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
            WHERE pn.id_panen = ? AND pn.id_petani = ?
            LIMIT 1
        ');
        $stmtCek->execute([$idPanen, $idPetani]);
        $row = $stmtCek->fetch();

        if (!$row) {
            set_flash('error', 'Catatan panen tidak ditemukan.');
            redirect('petani/panen.php');
        }

        $stmtDel = $pdo->prepare('DELETE FROM panen WHERE id_panen = ? AND id_petani = ?');
        $stmtDel->execute([$idPanen, $idPetani]);

        catat_aktivitas(
            $pdo,
            $idPetani,
            (string)$activeUser['nama_lengkap'],
            'petani',
            'Menghapus Catatan Panen',
            (string)$row['komoditas'],
            'Menghapus catatan panen ' . $row['komoditas'] . ' sebesar ' . format_angka_rapih($row['hasil_panen']) . ' kg.'
        );

        set_flash('success', 'Catatan panen berhasil dihapus.');
        redirect('petani/panen.php');
    }
}

// Ambil seluruh siklus penanaman petani untuk pilihan form & filter komoditas
$stmtSiklus = $pdo->prepare('
    SELECT t.id_penanaman, t.komoditas, t.varietas, t.tanggal_tanam, t.status_penanaman, l.nama_lahan, l.kode_lahan
    FROM penanaman t
    INNER JOIN lahan l ON t.id_lahan = l.id_lahan
    WHERE t.id_petani = ?
    ORDER BY FIELD(t.status_penanaman, "sedang_berjalan", "dipanen", "belum_dimulai", "selesai"), t.tanggal_tanam DESC
');
$stmtSiklus->execute([$idPetani]);
$daftarSiklus = $stmtSiklus->fetchAll();

$daftarKomoditas = array_values(array_unique(array_map(fn($s) => (string)$s['komoditas'], $daftarSiklus)));
sort($daftarKomoditas);

// Filter GET (untuk riwayat panen & ekspor CSV konsisten)
$filterKomoditas = trim((string)($_GET['komoditas'] ?? ''));
$dariTanggal     = trim((string)($_GET['dari'] ?? ''));
$sampaiTanggal   = trim((string)($_GET['sampai'] ?? ''));

$whereClauses = ['pn.id_petani = ?'];
$params = [$idPetani];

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

$sqlPanen = '
    SELECT
        pn.*,
        t.komoditas,
        t.varietas,
        t.status_penanaman,
        l.kode_lahan,
        l.nama_lahan
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    INNER JOIN lahan l ON pn.id_lahan = l.id_lahan
    WHERE ' . implode(' AND ', $whereClauses) . '
    ORDER BY pn.tanggal_panen DESC, pn.id_panen DESC
';
$stmtPanen = $pdo->prepare($sqlPanen);
$stmtPanen->execute($params);
$daftarPanen = $stmtPanen->fetchAll();

$totalTerfilterKg = array_reduce($daftarPanen, fn($carry, $item) => $carry + (float)$item['hasil_panen'], 0.0);

$autoOpenTambah = isset($_GET['tambah']) && $_GET['tambah'] === '1';
$presetPenanamanId = (int)($_GET['id_penanaman'] ?? 0);

$exportQuery = http_build_query(array_filter([
    'scope'     => 'petani',
    'komoditas' => $filterKomoditas,
    'dari'      => $dariTanggal,
    'sampai'    => $sampaiTanggal,
]));

$pageTitle = 'Catatan Panen — Si-Tani';
$headerTitle = 'Catatan Panen';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Catatan Hasil Panen</h2>
        <p class="text-sm text-[#64748B] mt-0.5">Rekam hasil panen dalam kg, kuintal, atau ton — mendukung panen bertahap maupun panen selesai.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="<?= e(base_url('api/export_csv.php?' . $exportQuery)) ?>"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-sm font-semibold btn-touch">
            <i data-lucide="download" class="w-4 h-4 text-[#00A859]"></i>
            <span>Ekspor CSV</span>
        </a>
        <button type="button"
                onclick="openTambahPanenModal(<?= $presetPenanamanId ?>)"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Catat Panen Baru</span>
        </button>
    </div>
</div>

<!-- Filter Komoditas & Rentang Tanggal + Ringkasan Total -->
<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-6 space-y-4">
    <form method="GET" action="<?= e(base_url('petani/panen.php')) ?>" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-4">
            <label for="filterPanenKomoditas" class="block text-xs font-semibold text-[#64748B] mb-1">Komoditas</label>
            <select id="filterPanenKomoditas" name="komoditas"
                    class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="">Semua Komoditas</option>
                <?php foreach ($daftarKomoditas as $kom): ?>
                    <option value="<?= e($kom) ?>" <?= $filterKomoditas === $kom ? 'selected' : '' ?>><?= e($kom) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sm:col-span-3">
            <label for="filterPanenDari" class="block text-xs font-semibold text-[#64748B] mb-1">Dari Tanggal</label>
            <input type="date" id="filterPanenDari" name="dari" value="<?= e($dariTanggal) ?>"
                   class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
        </div>
        <div class="sm:col-span-3">
            <label for="filterPanenSampai" class="block text-xs font-semibold text-[#64748B] mb-1">Sampai Tanggal</label>
            <input type="date" id="filterPanenSampai" name="sampai" value="<?= e($sampaiTanggal) ?>"
                   class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
        </div>
        <div class="sm:col-span-2 flex gap-2">
            <button type="submit"
                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                <i data-lucide="filter" class="w-4 h-4"></i>
                <span>Terapkan</span>
            </button>
            <?php if ($filterKomoditas !== '' || $dariTanggal !== '' || $sampaiTanggal !== ''): ?>
                <a href="<?= e(base_url('petani/panen.php')) ?>"
                   class="inline-flex items-center justify-center px-3 py-2 rounded-lg border border-gray-200 text-sm font-medium text-[#64748B] hover:bg-gray-50 btn-touch"
                   title="Reset filter">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="pt-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm text-[#64748B]">
            Menampilkan <strong class="text-[#1E293B]"><?= count($daftarPanen) ?></strong> catatan panen
        </div>
        <div class="text-sm font-semibold text-[#1E293B]">
            Total Panen Terfilter:
            <span class="text-[#00A859] font-heading text-base ml-1"><?= e(format_angka_rapih($totalTerfilterKg)) ?> kg</span>
            <span class="text-xs text-[#64748B] font-normal">(<?= e(format_angka($totalTerfilterKg / 1000, 2)) ?> ton)</span>
        </div>
    </div>
</div>

<?php if (empty($daftarPanen)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="wheat" class="w-6 h-6"></i>
        </div>
        <h3 class="font-heading font-bold text-lg text-[#1E293B]">Belum Ada Catatan Panen</h3>
        <p class="text-sm text-[#64748B] mt-1 max-w-md mx-auto">
            <?= empty($daftarSiklus) ? 'Buat siklus penanaman terlebih dahulu sebelum mencatat hasil panen.' : 'Catat hasil panen pertama Anda dari siklus penanaman yang sedang berjalan.' ?>
        </p>
        <?php if (!empty($daftarSiklus)): ?>
            <button type="button" onclick="openTambahPanenModal(0)"
                    class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Catat Panen Pertama</span>
            </button>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="space-y-3">
        <?php foreach ($daftarPanen as $pn): ?>
            <?php $badgeS = info_status_penanaman((string)$pn['status_penanaman']); ?>
            <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-heading font-bold text-lg text-[#00A859]"><?= e(format_angka_rapih($pn['hasil_panen'])) ?> kg</span>
                        <span class="text-sm font-semibold text-[#1E293B]">
                            • <?= e($pn['komoditas']) ?> (<?= e($pn['varietas']) ?>)
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                            <?= e($pn['kualitas_panen']) ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= e($badgeS['class']) ?>">
                            Siklus: <?= e($badgeS['label']) ?>
                        </span>
                    </div>
                    <div class="text-xs text-[#64748B] flex flex-wrap gap-x-5 gap-y-1">
                        <span>Tanggal Panen: <strong class="text-[#1E293B]"><?= e(format_tanggal_id($pn['tanggal_panen'])) ?></strong></span>
                        <span>Lahan: <strong class="text-[#1E293B]"><?= e($pn['nama_lahan']) ?> (<?= e($pn['kode_lahan']) ?>)</strong></span>
                    </div>
                    <?php if (!empty($pn['catatan_panen'])): ?>
                        <p class="text-xs text-[#64748B] bg-[#F3F4F6] px-3 py-1.5 rounded-lg"><?= e($pn['catatan_panen']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            onclick='openEditPanenModal(<?= json_encode([
                                "id_panen" => (int)$pn["id_panen"],
                                "id_penanaman" => (int)$pn["id_penanaman"],
                                "tanggal_panen" => $pn["tanggal_panen"],
                                "hasil_panen" => (float)$pn["hasil_panen"],
                                "kualitas_panen" => $pn["kualitas_panen"],
                                "status_penanaman" => $pn["status_penanaman"],
                                "catatan_panen" => $pn["catatan_panen"] ?? "",
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-xs font-semibold btn-touch">
                        <i data-lucide="pencil" class="w-4 h-4 text-[#64748B]"></i>
                        <span>Edit</span>
                    </button>

                    <form method="POST" action="<?= e(base_url('petani/panen.php')) ?>"
                          onsubmit="return confirm('Hapus catatan panen ini?');"
                          class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id_panen" value="<?= (int)$pn['id_panen'] ?>">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold btn-touch">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Tambah / Edit Panen -->
<div id="modalFormPanen" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judulModalPanen">
    <div class="bg-white w-full max-w-lg rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="judulModalPanen" class="font-heading font-bold text-lg text-[#1E293B]">Catat Hasil Panen</h3>
            <button type="button" onclick="closeModal('modalFormPanen')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup modal">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="<?= e(base_url('petani/panen.php')) ?>" class="p-5 overflow-y-auto space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" id="panenAction" name="action" value="tambah">
            <input type="hidden" id="panenId" name="id_panen" value="0">

            <div>
                <label for="panenSiklus" class="block text-sm font-semibold text-[#1E293B] mb-1">Pilih Siklus Penanaman</label>
                <select id="panenSiklus" name="id_penanaman" required
                        class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    <option value="">-- Pilih Siklus Penanaman --</option>
                    <?php foreach ($daftarSiklus as $sk): ?>
                        <option value="<?= (int)$sk['id_penanaman'] ?>">
                            <?= e($sk['komoditas'] . ' (' . $sk['varietas'] . ') — ' . $sk['nama_lahan'] . ' [' . info_status_penanaman($sk['status_penanaman'])['label'] . ']') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="panenTanggal" class="block text-sm font-semibold text-[#1E293B] mb-1">Tanggal Panen</label>
                <input type="date" id="panenTanggal" name="tanggal_panen" required value="<?= date('Y-m-d') ?>"
                       class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="panenJumlahInput" class="block text-sm font-semibold text-[#1E293B] mb-1">Jumlah Hasil Panen</label>
                    <input type="number" step="0.01" min="0.01" id="panenJumlahInput" name="jumlah_input" required
                           oninput="updateBeratHint()"
                           placeholder="Contoh: 2500 atau 2.5"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div>
                    <label for="panenSatuan" class="block text-sm font-semibold text-[#1E293B] mb-1">Satuan Input</label>
                    <select id="panenSatuan" name="satuan_berat" onchange="updateBeratHint()"
                            class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        <option value="kg">Kilogram (kg)</option>
                        <option value="kuintal">Kuintal (100 kg)</option>
                        <option value="ton">Ton (1.000 kg)</option>
                    </select>
                </div>
            </div>
            <p id="beratConversionHint" class="text-xs text-[#00A859] font-medium"></p>

            <div>
                <label for="panenKualitas" class="block text-sm font-semibold text-[#1E293B] mb-1">Mutu / Kualitas Hasil</label>
                <select id="panenKualitas" name="kualitas_panen"
                        class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    <option value="Grade A (Super)">Grade A (Super)</option>
                    <option value="Grade B (Baik)">Grade B (Baik)</option>
                    <option value="Standar Pasar">Standar Pasar</option>
                </select>
            </div>

            <!-- Pilihan Panen Bertahap vs Panen Selesai -->
            <div class="space-y-2">
                <span class="block text-sm font-semibold text-[#1E293B]">Status Penyelesaian Siklus Tanam</span>
                <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer">
                    <input type="radio" id="modePanenBertahap" name="mode_panen" value="bertahap" class="mt-1 text-[#00A859]">
                    <div class="text-xs">
                        <div class="font-semibold text-[#1E293B]">Panen Bertahap / Parsial</div>
                        <div class="text-[#64748B]">Mencatat hasil panen tanpa menutup siklus tanam (status menjadi Dipanen Bertahap).</div>
                    </div>
                </label>
                <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer">
                    <input type="radio" id="modePanenSelesai" name="mode_panen" value="selesai" checked class="mt-1 text-[#00A859]">
                    <div class="text-xs">
                        <div class="font-semibold text-[#1E293B]">Panen Selesai / Panen Raya</div>
                        <div class="text-[#64748B]">Mencatat hasil panen sekaligus menutup siklus penanaman (status menjadi Selesai).</div>
                    </div>
                </label>
            </div>

            <div>
                <label for="panenCatatan" class="block text-sm font-semibold text-[#1E293B] mb-1">Catatan Panen (Opsional)</label>
                <textarea id="panenCatatan" name="catatan_panen" rows="2"
                          placeholder="Kadar air, kondisi hasil, atau catatan penjualan"
                          class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalFormPanen')"
                        class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                    Simpan Catatan Panen
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function updateBeratHint() {
        var val = parseFloat(document.getElementById('panenJumlahInput').value || '0');
        var unit = document.getElementById('panenSatuan').value;
        var hint = document.getElementById('beratConversionHint');
        if (!val || val <= 0) {
            hint.textContent = '';
            return;
        }
        var kg = val;
        if (unit === 'kuintal') kg = val * 100;
        if (unit === 'ton') kg = val * 1000;
        hint.textContent = 'Akan disimpan sebagai ' + kg.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' kg di basis data.';
    }

    function openTambahPanenModal(presetPenanamanId) {
        document.getElementById('judulModalPanen').textContent = 'Catat Hasil Panen Baru';
        document.getElementById('panenAction').value = 'tambah';
        document.getElementById('panenId').value = '0';
        document.getElementById('panenSiklus').value = presetPenanamanId > 0 ? String(presetPenanamanId) : '';
        document.getElementById('panenTanggal').value = new Date().toISOString().slice(0, 10);
        document.getElementById('panenJumlahInput').value = '';
        document.getElementById('panenSatuan').value = 'kg';
        document.getElementById('panenKualitas').value = 'Grade A (Super)';
        document.getElementById('modePanenSelesai').checked = true;
        document.getElementById('panenCatatan').value = '';
        updateBeratHint();
        openModal('modalFormPanen');
    }

    function openEditPanenModal(data) {
        document.getElementById('judulModalPanen').textContent = 'Edit Catatan Panen';
        document.getElementById('panenAction').value = 'edit';
        document.getElementById('panenId').value = data.id_panen;
        document.getElementById('panenSiklus').value = data.id_penanaman;
        document.getElementById('panenTanggal').value = data.tanggal_panen;
        document.getElementById('panenJumlahInput').value = data.hasil_panen;
        document.getElementById('panenSatuan').value = 'kg';
        document.getElementById('panenKualitas').value = data.kualitas_panen;
        if (data.status_penanaman === 'dipanen') {
            document.getElementById('modePanenBertahap').checked = true;
        } else {
            document.getElementById('modePanenSelesai').checked = true;
        }
        document.getElementById('panenCatatan').value = data.catatan_panen || '';
        updateBeratHint();
        openModal('modalFormPanen');
    }

    <?php if ($autoOpenTambah): ?>
    document.addEventListener('DOMContentLoaded', function () {
        openTambahPanenModal(<?= $presetPenanamanId ?>);
    });
    <?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
