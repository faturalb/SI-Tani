<?php
/**
 * Manajemen Siklus Penanaman Petani — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'petani');
$idPetani = (int)$activeUser['id_pengguna'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('petani/penanaman.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'tambah' || $action === 'edit') {
        $idPenanaman = (int)($_POST['id_penanaman'] ?? 0);
        $idLahan     = (int)($_POST['id_lahan'] ?? 0);
        $komoditas   = trim((string)($_POST['komoditas'] ?? ''));
        $varietas    = trim((string)($_POST['varietas'] ?? ''));
        $tglTanam    = trim((string)($_POST['tanggal_tanam'] ?? ''));
        $tglEstimasi = trim((string)($_POST['estimasi_tanggal_panen'] ?? ''));
        $jumlahBenih = (float)str_replace(',', '.', (string)($_POST['jumlah_benih_kg'] ?? '0'));
        $status      = (string)($_POST['status_penanaman'] ?? 'sedang_berjalan');
        $catatan     = trim((string)($_POST['catatan_penanaman'] ?? ''));

        $allowedStatus = ['belum_dimulai', 'sedang_berjalan', 'dipanen', 'selesai'];
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'sedang_berjalan';
        }

        if ($idLahan <= 0 || $komoditas === '' || $varietas === '' || $tglTanam === '') {
            set_flash('error', 'Lahan, komoditas, varietas, dan tanggal tanam wajib diisi.');
            redirect('petani/penanaman.php');
        }

        if ($tglEstimasi !== '' && strtotime($tglEstimasi) < strtotime($tglTanam)) {
            set_flash('error', 'Estimasi tanggal panen tidak boleh lebih awal dari tanggal tanam.');
            redirect('petani/penanaman.php');
        }

        // Validasi kepemilikan lahan (dan status aktif saat tambah)
        $stmtLahan = $pdo->prepare('SELECT id_lahan, status_aktif FROM lahan WHERE id_lahan = ? AND id_petani = ? LIMIT 1');
        $stmtLahan->execute([$idLahan, $idPetani]);
        $lahanRow = $stmtLahan->fetch();

        if (!$lahanRow) {
            set_flash('error', 'Lahan tidak ditemukan atau bukan milik Anda.');
            redirect('petani/penanaman.php');
        }
        if ($action === 'tambah' && (int)$lahanRow['status_aktif'] !== 1) {
            set_flash('error', 'Penanaman baru hanya dapat dimulai pada lahan yang berstatus Aktif Digarap.');
            redirect('petani/penanaman.php');
        }

        if ($action === 'tambah') {
            $stmtIns = $pdo->prepare('
                INSERT INTO penanaman (
                    id_lahan, id_petani, komoditas, varietas, tanggal_tanam,
                    estimasi_tanggal_panen, status_penanaman, jumlah_benih_kg, catatan_penanaman
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmtIns->execute([
                $idLahan,
                $idPetani,
                $komoditas,
                $varietas,
                $tglTanam,
                $tglEstimasi !== '' ? $tglEstimasi : null,
                $status,
                max(0, $jumlahBenih),
                $catatan !== '' ? $catatan : null,
            ]);
            // Trigger trg_after_insert_penanaman otomatis mencatat log ke riwayat_aktivitas
            set_flash('success', 'Siklus penanaman "' . $komoditas . '" berhasil ditambahkan.');
        } else {
            $stmtUpd = $pdo->prepare('
                UPDATE penanaman
                SET id_lahan = ?, komoditas = ?, varietas = ?, tanggal_tanam = ?,
                    estimasi_tanggal_panen = ?, status_penanaman = ?, jumlah_benih_kg = ?, catatan_penanaman = ?
                WHERE id_penanaman = ? AND id_petani = ?
            ');
            $stmtUpd->execute([
                $idLahan,
                $komoditas,
                $varietas,
                $tglTanam,
                $tglEstimasi !== '' ? $tglEstimasi : null,
                $status,
                max(0, $jumlahBenih),
                $catatan !== '' ? $catatan : null,
                $idPenanaman,
                $idPetani,
            ]);

            catat_aktivitas(
                $pdo,
                $idPetani,
                (string)$activeUser['nama_lengkap'],
                'petani',
                'Memperbarui Penanaman',
                $komoditas . ' (' . $varietas . ')',
                'Memperbarui siklus penanaman ' . $komoditas . ' dengan status ' . info_status_penanaman($status)['label'] . '.'
            );

            set_flash('success', 'Siklus penanaman "' . $komoditas . '" berhasil diperbarui.');
        }
        redirect('petani/penanaman.php');
    }

    if ($action === 'hapus') {
        $idPenanaman = (int)($_POST['id_penanaman'] ?? 0);
        $stmtCek = $pdo->prepare('SELECT id_penanaman, komoditas FROM penanaman WHERE id_penanaman = ? AND id_petani = ? LIMIT 1');
        $stmtCek->execute([$idPenanaman, $idPetani]);
        $row = $stmtCek->fetch();

        if (!$row) {
            set_flash('error', 'Siklus penanaman tidak ditemukan.');
            redirect('petani/penanaman.php');
        }

        $stmtPanenCek = $pdo->prepare('SELECT COUNT(*) FROM panen WHERE id_penanaman = ?');
        $stmtPanenCek->execute([$idPenanaman]);
        if ((int)$stmtPanenCek->fetchColumn() > 0) {
            set_flash('warning', 'Siklus penanaman yang sudah memiliki catatan panen tidak dapat dihapus.');
            redirect('petani/penanaman.php');
        }

        $stmtDel = $pdo->prepare('DELETE FROM penanaman WHERE id_penanaman = ? AND id_petani = ?');
        $stmtDel->execute([$idPenanaman, $idPetani]);

        catat_aktivitas(
            $pdo,
            $idPetani,
            (string)$activeUser['nama_lengkap'],
            'petani',
            'Menghapus Penanaman',
            (string)$row['komoditas'],
            'Menghapus siklus penanaman ' . $row['komoditas'] . ' yang belum memiliki catatan panen.'
        );

        set_flash('success', 'Siklus penanaman "' . $row['komoditas'] . '" berhasil dihapus.');
        redirect('petani/penanaman.php');
    }
}

// Ambil semua lahan milik petani (aktif & seluruhnya)
$stmtLahanAll = $pdo->prepare('SELECT id_lahan, kode_lahan, nama_lahan, status_aktif FROM lahan WHERE id_petani = ? ORDER BY status_aktif DESC, nama_lahan ASC');
$stmtLahanAll->execute([$idPetani]);
$semuaLahan = $stmtLahanAll->fetchAll();
$lahanAktif = array_values(array_filter($semuaLahan, fn($l) => (int)$l['status_aktif'] === 1));

// Ambil daftar siklus penanaman
$stmtTanam = $pdo->prepare('
    SELECT
        t.*,
        l.kode_lahan,
        l.nama_lahan,
        COUNT(pn.id_panen) AS jumlah_panen,
        COALESCE(SUM(pn.hasil_panen), 0) AS total_panen_kg
    FROM penanaman t
    INNER JOIN lahan l ON t.id_lahan = l.id_lahan
    LEFT JOIN panen pn ON t.id_penanaman = pn.id_penanaman
    WHERE t.id_petani = ?
    GROUP BY
        t.id_penanaman, t.id_lahan, t.id_petani, t.komoditas, t.varietas,
        t.tanggal_tanam, t.estimasi_tanggal_panen, t.status_penanaman,
        t.jumlah_benih_kg, t.catatan_penanaman, l.kode_lahan, l.nama_lahan
    ORDER BY t.tanggal_tanam DESC, t.id_penanaman DESC
');
$stmtTanam->execute([$idPetani]);
$daftarPenanaman = $stmtTanam->fetchAll();

// Daftar komoditas unik untuk dropdown filter
$daftarKomoditas = array_values(array_unique(array_map(fn($r) => (string)$r['komoditas'], $daftarPenanaman)));
sort($daftarKomoditas);

$autoOpenTambah = isset($_GET['tambah']) && $_GET['tambah'] === '1';

$pageTitle = 'Siklus Penanaman — Si-Tani';
$headerTitle = 'Siklus Penanaman';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Siklus Budidaya &amp; Penanaman</h2>
        <p class="text-sm text-[#64748B] mt-0.5">Catat setiap musim tanam secara terpisah agar riwayat lahan tetap utuh lintas musim.</p>
    </div>
    <button type="button"
            onclick="openTambahTanamModal()"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold transition-colors btn-touch shrink-0">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Mulai Siklus Tanam</span>
    </button>
</div>

<!-- Filter Instan -->
<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label for="searchTanamInput" class="block text-xs font-semibold text-[#64748B] mb-1">Cari Siklus Tanam</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" id="searchTanamInput" oninput="filterTanamDOM()"
                       placeholder="Komoditas, varietas, atau nama lahan..."
                       class="w-full pl-10 pr-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>
        </div>
        <div class="sm:col-span-4">
            <label for="filterStatusTanam" class="block text-xs font-semibold text-[#64748B] mb-1">Status Penanaman</label>
            <select id="filterStatusTanam" onchange="filterTanamDOM()"
                    class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="all">Semua Status</option>
                <option value="belum_dimulai">Belum Dimulai</option>
                <option value="sedang_berjalan">Sedang Berjalan</option>
                <option value="dipanen">Dipanen Bertahap</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
        <div class="sm:col-span-3">
            <label for="filterKomoditasTanam" class="block text-xs font-semibold text-[#64748B] mb-1">Komoditas</label>
            <select id="filterKomoditasTanam" onchange="filterTanamDOM()"
                    class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="all">Semua Komoditas</option>
                <?php foreach ($daftarKomoditas as $kom): ?>
                    <option value="<?= e(strtolower($kom)) ?>"><?= e($kom) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<?php if (empty($daftarPenanaman)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="sprout" class="w-6 h-6"></i>
        </div>
        <h3 class="font-heading font-bold text-lg text-[#1E293B]">Belum Ada Siklus Penanaman</h3>
        <p class="text-sm text-[#64748B] mt-1 max-w-md mx-auto">
            <?= empty($lahanAktif) ? 'Tambahkan lahan aktif terlebih dahulu sebelum memulai siklus penanaman.' : 'Catat komoditas dan tanggal tanam pada lahan aktif Anda.' ?>
        </p>
        <?php if (empty($lahanAktif)): ?>
            <a href="<?= e(base_url('petani/lahan.php?tambah=1')) ?>"
               class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                <i data-lucide="map" class="w-4 h-4"></i>
                <span>Tambah Lahan Aktif</span>
            </a>
        <?php else: ?>
            <button type="button" onclick="openTambahTanamModal()"
                    class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Mulai Siklus Tanam</span>
            </button>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div id="tanamListContainer" class="space-y-4">
        <?php foreach ($daftarPenanaman as $row): ?>
            <?php
                $badge = info_status_penanaman((string)$row['status_penanaman']);
                $searchText = strtolower($row['komoditas'] . ' ' . $row['varietas'] . ' ' . $row['nama_lahan'] . ' ' . $row['kode_lahan']);
                $bisaCatatPanen = ($row['status_penanaman'] !== 'selesai');
                $bisaHapus = ((int)$row['jumlah_panen'] === 0);
            ?>
            <div class="tanam-card bg-white border border-gray-200 rounded-xl p-5 shadow-sm"
                 data-search="<?= e($searchText) ?>"
                 data-status="<?= e($row['status_penanaman']) ?>"
                 data-komoditas="<?= e(strtolower($row['komoditas'])) ?>">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-heading font-bold text-lg text-[#1E293B]">
                                <?= e($row['komoditas']) ?> — <?= e($row['varietas']) ?>
                            </h3>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= e($badge['class']) ?>">
                                <?= e($badge['label']) ?>
                            </span>
                        </div>

                        <div class="text-xs text-[#64748B] flex flex-wrap gap-x-5 gap-y-1">
                            <span>Lahan: <strong class="text-[#1E293B]"><?= e($row['nama_lahan']) ?> (<?= e($row['kode_lahan']) ?>)</strong></span>
                            <span>Tanggal Tanam: <strong class="text-[#1E293B]"><?= e(format_tanggal_id($row['tanggal_tanam'])) ?></strong></span>
                            <span>Estimasi Panen: <strong class="text-[#1E293B]"><?= e(format_tanggal_id($row['estimasi_tanggal_panen'])) ?></strong></span>
                            <span>Benih: <strong class="text-[#1E293B]"><?= e(format_angka_rapih($row['jumlah_benih_kg'])) ?> kg</strong></span>
                            <?php if ((float)$row['total_panen_kg'] > 0): ?>
                                <span>Total Panen: <strong class="text-[#00A859]"><?= e(format_angka_rapih($row['total_panen_kg'])) ?> kg (<?= (int)$row['jumlah_panen'] ?>x)</strong></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($row['catatan_penanaman'])): ?>
                            <p class="text-xs text-[#64748B] bg-[#F3F4F6] px-3 py-2 rounded-lg">
                                <?= e($row['catatan_penanaman']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <?php if ($bisaCatatPanen): ?>
                            <a href="<?= e(base_url('petani/panen.php?tambah=1&id_penanaman=' . (int)$row['id_penanaman'])) ?>"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#ECFDF5] hover:bg-emerald-100 text-[#00A859] border border-emerald-200 text-xs font-semibold btn-touch">
                                <i data-lucide="wheat" class="w-4 h-4"></i>
                                <span>Catat Panen</span>
                            </a>
                        <?php endif; ?>

                        <button type="button"
                                onclick='openEditTanamModal(<?= json_encode([
                                    "id_penanaman" => (int)$row["id_penanaman"],
                                    "id_lahan" => (int)$row["id_lahan"],
                                    "komoditas" => $row["komoditas"],
                                    "varietas" => $row["varietas"],
                                    "tanggal_tanam" => $row["tanggal_tanam"],
                                    "estimasi_tanggal_panen" => $row["estimasi_tanggal_panen"] ?? "",
                                    "jumlah_benih_kg" => (float)$row["jumlah_benih_kg"],
                                    "status_penanaman" => $row["status_penanaman"],
                                    "catatan_penanaman" => $row["catatan_penanaman"] ?? "",
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-xs font-semibold btn-touch">
                            <i data-lucide="pencil" class="w-4 h-4 text-[#64748B]"></i>
                            <span>Edit / Ubah Status</span>
                        </button>

                        <?php if ($bisaHapus): ?>
                            <form method="POST" action="<?= e(base_url('petani/penanaman.php')) ?>"
                                  onsubmit="return confirm('Hapus siklus penanaman <?= e($row['komoditas']) ?>?');"
                                  class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id_penanaman" value="<?= (int)$row['id_penanaman'] ?>">
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold btn-touch">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="emptyFilterTanam" class="hidden bg-white border border-gray-200 rounded-xl p-8 text-center text-sm text-[#64748B]">
        Tidak ada siklus penanaman yang sesuai dengan filter Anda.
    </div>
<?php endif; ?>

<!-- Modal Tambah / Edit Siklus Penanaman -->
<div id="modalFormTanam" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judulModalTanam">
    <div class="bg-white w-full max-w-lg rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="judulModalTanam" class="font-heading font-bold text-lg text-[#1E293B]">Mulai Siklus Penanaman</h3>
            <button type="button" onclick="closeModal('modalFormTanam')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup modal">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="<?= e(base_url('petani/penanaman.php')) ?>" onsubmit="return validateTanamDates()" class="p-5 overflow-y-auto space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" id="tanamAction" name="action" value="tambah">
            <input type="hidden" id="tanamId" name="id_penanaman" value="0">

            <div>
                <label for="tanamLahan" class="block text-sm font-semibold text-[#1E293B] mb-1">Pilih Lahan</label>
                <select id="tanamLahan" name="id_lahan" required
                        class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    <option value="">-- Pilih Bidang Lahan --</option>
                    <?php foreach ($semuaLahan as $lh): ?>
                        <option value="<?= (int)$lh['id_lahan'] ?>" data-aktif="<?= (int)$lh['status_aktif'] ?>">
                            <?= e($lh['kode_lahan'] . ' - ' . $lh['nama_lahan'] . ((int)$lh['status_aktif'] === 0 ? ' (Nonaktif)' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tanamKomoditas" class="block text-sm font-semibold text-[#1E293B] mb-1">Komoditas</label>
                    <input type="text" id="tanamKomoditas" name="komoditas" required
                           placeholder="Contoh: Padi Sawah, Jagung Manis"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div>
                    <label for="tanamVarietas" class="block text-sm font-semibold text-[#1E293B] mb-1">Varietas</label>
                    <input type="text" id="tanamVarietas" name="varietas" required
                           placeholder="Contoh: IR64, Ciherang, Bonanza F1"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tanamTanggal" class="block text-sm font-semibold text-[#1E293B] mb-1">Tanggal Tanam</label>
                    <input type="date" id="tanamTanggal" name="tanggal_tanam" required value="<?= date('Y-m-d') ?>"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div>
                    <label for="tanamEstimasi" class="block text-sm font-semibold text-[#1E293B] mb-1">Estimasi Tanggal Panen</label>
                    <input type="date" id="tanamEstimasi" name="estimasi_tanggal_panen"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tanamBenih" class="block text-sm font-semibold text-[#1E293B] mb-1">Jumlah Benih (kg)</label>
                    <input type="number" step="0.01" min="0" id="tanamBenih" name="jumlah_benih_kg" value="0"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div>
                    <label for="tanamStatus" class="block text-sm font-semibold text-[#1E293B] mb-1">Status Penanaman</label>
                    <select id="tanamStatus" name="status_penanaman"
                            class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        <option value="belum_dimulai">Belum Dimulai</option>
                        <option value="sedang_berjalan" selected>Sedang Berjalan</option>
                        <option value="dipanen">Dipanen Bertahap</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="tanamCatatan" class="block text-sm font-semibold text-[#1E293B] mb-1">Catatan Penanaman (Opsional)</label>
                <textarea id="tanamCatatan" name="catatan_penanaman" rows="2"
                          placeholder="Rencana pemupukan, jarak tanam, atau catatan lapangan"
                          class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalFormTanam')"
                        class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                    Simpan Siklus Tanam
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function filterTanamDOM() {
        var keyword = (document.getElementById('searchTanamInput').value || '').toLowerCase().trim();
        var status = document.getElementById('filterStatusTanam').value;
        var komoditas = document.getElementById('filterKomoditasTanam').value;
        var cards = document.querySelectorAll('.tanam-card');
        var visible = 0;

        cards.forEach(function (card) {
            var sText = card.getAttribute('data-search') || '';
            var sStatus = card.getAttribute('data-status') || '';
            var sKom = card.getAttribute('data-komoditas') || '';
            var ok = (!keyword || sText.indexOf(keyword) !== -1)
                && (status === 'all' || sStatus === status)
                && (komoditas === 'all' || sKom === komoditas);

            card.classList.toggle('hidden', !ok);
            if (ok) visible++;
        });

        var emptyBox = document.getElementById('emptyFilterTanam');
        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visible > 0);
        }
    }

    function setLahanOptionsMode(isTambah, currentLahanId) {
        var select = document.getElementById('tanamLahan');
        Array.from(select.options).forEach(function (opt) {
            if (!opt.value) return;
            var isAktif = opt.getAttribute('data-aktif') === '1';
            if (isTambah) {
                opt.hidden = !isAktif;
                opt.disabled = !isAktif;
            } else {
                var isCurrent = String(opt.value) === String(currentLahanId);
                opt.hidden = !isAktif && !isCurrent;
                opt.disabled = !isAktif && !isCurrent;
            }
        });
    }

    function openTambahTanamModal() {
        document.getElementById('judulModalTanam').textContent = 'Mulai Siklus Penanaman Baru';
        document.getElementById('tanamAction').value = 'tambah';
        document.getElementById('tanamId').value = '0';
        setLahanOptionsMode(true, 0);
        document.getElementById('tanamLahan').value = '';
        document.getElementById('tanamKomoditas').value = '';
        document.getElementById('tanamVarietas').value = '';
        document.getElementById('tanamTanggal').value = new Date().toISOString().slice(0, 10);
        document.getElementById('tanamEstimasi').value = '';
        document.getElementById('tanamBenih').value = '0';
        document.getElementById('tanamStatus').value = 'sedang_berjalan';
        document.getElementById('tanamCatatan').value = '';
        openModal('modalFormTanam');
    }

    function openEditTanamModal(data) {
        document.getElementById('judulModalTanam').textContent = 'Edit Siklus Penanaman';
        document.getElementById('tanamAction').value = 'edit';
        document.getElementById('tanamId').value = data.id_penanaman;
        setLahanOptionsMode(false, data.id_lahan);
        document.getElementById('tanamLahan').value = data.id_lahan;
        document.getElementById('tanamKomoditas').value = data.komoditas;
        document.getElementById('tanamVarietas').value = data.varietas;
        document.getElementById('tanamTanggal').value = data.tanggal_tanam;
        document.getElementById('tanamEstimasi').value = data.estimasi_tanggal_panen || '';
        document.getElementById('tanamBenih').value = data.jumlah_benih_kg;
        document.getElementById('tanamStatus').value = data.status_penanaman;
        document.getElementById('tanamCatatan').value = data.catatan_penanaman || '';
        openModal('modalFormTanam');
    }

    function validateTanamDates() {
        var tglTanam = document.getElementById('tanamTanggal').value;
        var tglEst = document.getElementById('tanamEstimasi').value;
        if (tglEst && tglTanam && tglEst < tglTanam) {
            showToast('error', 'Estimasi tanggal panen tidak boleh lebih awal dari tanggal tanam.');
            return false;
        }
        return true;
    }

    <?php if ($autoOpenTambah): ?>
    document.addEventListener('DOMContentLoaded', function () {
        openTambahTanamModal();
    });
    <?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
