<?php
/**
 * Manajemen Lahan & Hub Detail Lahan Petani — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'petani');
$idPetani = (int)$activeUser['id_pengguna'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('petani/lahan.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'tambah' || $action === 'edit') {
        $idLahan     = (int)($_POST['id_lahan'] ?? 0);
        $kodeLahan   = strtoupper(trim((string)($_POST['kode_lahan'] ?? '')));
        $namaLahan   = trim((string)($_POST['nama_lahan'] ?? ''));
        $lokasi      = trim((string)($_POST['lokasi'] ?? ''));
        $luasInput   = (float)str_replace(',', '.', (string)($_POST['luas_input'] ?? '0'));
        $satuanLuas  = (string)($_POST['satuan_luas'] ?? 'm2');
        $kepemilikan = (string)($_POST['status_kepemilikan'] ?? 'Milik Sendiri');
        $catatan     = trim((string)($_POST['catatan_lahan'] ?? ''));

        $allowedOwnership = ['Milik Sendiri', 'Sewa', 'Bagi Hasil'];
        if (!in_array($kepemilikan, $allowedOwnership, true)) {
            $kepemilikan = 'Milik Sendiri';
        }

        $luasM2 = konversi_ke_m2($luasInput, $satuanLuas);

        if ($kodeLahan === '' || $namaLahan === '' || $lokasi === '' || $luasM2 <= 0) {
            set_flash('error', 'Kode lahan, nama lahan, lokasi, dan luas lahan yang valid wajib diisi.');
            redirect('petani/lahan.php');
        }

        if ($action === 'tambah') {
            $stmt = $pdo->prepare('
                INSERT INTO lahan (id_petani, kode_lahan, nama_lahan, lokasi, luas_lahan, status_kepemilikan, status_aktif, catatan_lahan)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?)
            ');
            $stmt->execute([$idPetani, $kodeLahan, $namaLahan, $lokasi, $luasM2, $kepemilikan, $catatan ?: null]);

            catat_aktivitas(
                $pdo,
                $idPetani,
                (string)$activeUser['nama_lengkap'],
                'petani',
                'Menambah Lahan',
                $namaLahan . ' (' . $kodeLahan . ')',
                'Menambahkan lahan baru seluas ' . format_angka_rapih($luasM2) . ' m² di ' . $lokasi . '.'
            );

            set_flash('success', 'Data lahan "' . $namaLahan . '" berhasil ditambahkan.');
        } else {
            $stmt = $pdo->prepare('
                UPDATE lahan
                SET kode_lahan = ?, nama_lahan = ?, lokasi = ?, luas_lahan = ?, status_kepemilikan = ?, catatan_lahan = ?
                WHERE id_lahan = ? AND id_petani = ?
            ');
            $stmt->execute([$kodeLahan, $namaLahan, $lokasi, $luasM2, $kepemilikan, $catatan ?: null, $idLahan, $idPetani]);

            catat_aktivitas(
                $pdo,
                $idPetani,
                (string)$activeUser['nama_lengkap'],
                'petani',
                'Memperbarui Lahan',
                $namaLahan . ' (' . $kodeLahan . ')',
                'Memperbarui informasi lahan ' . $namaLahan . ' (luas ' . format_angka_rapih($luasM2) . ' m²).'
            );

            set_flash('success', 'Data lahan "' . $namaLahan . '" berhasil diperbarui.');
        }
        redirect('petani/lahan.php');
    }

    if ($action === 'toggle_status') {
        $idLahan = (int)($_POST['id_lahan'] ?? 0);
        $stmtCek = $pdo->prepare('SELECT id_lahan, nama_lahan, status_aktif FROM lahan WHERE id_lahan = ? AND id_petani = ? LIMIT 1');
        $stmtCek->execute([$idLahan, $idPetani]);
        $lahanRow = $stmtCek->fetch();

        if (!$lahanRow) {
            set_flash('error', 'Lahan tidak ditemukan.');
            redirect('petani/lahan.php');
        }

        $statusBaru = ((int)$lahanRow['status_aktif'] === 1) ? 0 : 1;
        $stmtUpd = $pdo->prepare('UPDATE lahan SET status_aktif = ? WHERE id_lahan = ? AND id_petani = ?');
        $stmtUpd->execute([$statusBaru, $idLahan, $idPetani]);

        $labelStatus = $statusBaru === 1 ? 'diaktifkan kembali' : 'dinonaktifkan (bera)';
        catat_aktivitas(
            $pdo,
            $idPetani,
            (string)$activeUser['nama_lengkap'],
            'petani',
            'Mengubah Status Lahan',
            (string)$lahanRow['nama_lahan'],
            'Lahan ' . $lahanRow['nama_lahan'] . ' ' . $labelStatus . '.'
        );

        set_flash('success', 'Lahan "' . $lahanRow['nama_lahan'] . '" berhasil ' . $labelStatus . '.');
        redirect('petani/lahan.php');
    }

    if ($action === 'hapus') {
        $idLahan = (int)($_POST['id_lahan'] ?? 0);
        $stmtCek = $pdo->prepare('SELECT id_lahan, nama_lahan FROM lahan WHERE id_lahan = ? AND id_petani = ? LIMIT 1');
        $stmtCek->execute([$idLahan, $idPetani]);
        $lahanRow = $stmtCek->fetch();

        if (!$lahanRow) {
            set_flash('error', 'Lahan tidak ditemukan.');
            redirect('petani/lahan.php');
        }

        // Proteksi Hapus Cerdas: cek apakah lahan sudah pernah ditanami
        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM penanaman WHERE id_lahan = ?');
        $stmtCount->execute([$idLahan]);
        $jumlahRiwayatTanam = (int)$stmtCount->fetchColumn();

        if ($jumlahRiwayatTanam > 0) {
            set_flash('warning', 'Lahan yang sudah memiliki riwayat penanaman tidak dapat dihapus permanen. Gunakan tombol Nonaktifkan Lahan.');
            redirect('petani/lahan.php');
        }

        $stmtDel = $pdo->prepare('DELETE FROM lahan WHERE id_lahan = ? AND id_petani = ?');
        $stmtDel->execute([$idLahan, $idPetani]);

        catat_aktivitas(
            $pdo,
            $idPetani,
            (string)$activeUser['nama_lengkap'],
            'petani',
            'Menghapus Lahan',
            (string)$lahanRow['nama_lahan'],
            'Menghapus permanen lahan ' . $lahanRow['nama_lahan'] . ' karena belum memiliki riwayat tanam.'
        );

        set_flash('success', 'Lahan "' . $lahanRow['nama_lahan'] . '" berhasil dihapus permanen.');
        redirect('petani/lahan.php');
    }
}

// Ambil seluruh lahan beserta ringkasan tanaman aktif, jumlah riwayat tanam, dan total panen
$stmtList = $pdo->prepare("
    SELECT
        l.*,
        (SELECT COUNT(*) FROM penanaman t WHERE t.id_lahan = l.id_lahan) AS jumlah_siklus,
        (
            SELECT CONCAT(t.komoditas, ' (', t.varietas, ')')
            FROM penanaman t
            WHERE t.id_lahan = l.id_lahan AND t.status_penanaman IN ('sedang_berjalan', 'dipanen')
            ORDER BY t.tanggal_tanam DESC, t.id_penanaman DESC
            LIMIT 1
        ) AS tanaman_aktif,
        COALESCE(vp.total_panen_kg, 0) AS total_panen_kg,
        COALESCE(vp.produktivitas_kg_per_ha, 0) AS produktivitas_kg_per_ha
    FROM lahan l
    LEFT JOIN v_produktivitas_lahan vp ON vp.id_lahan = l.id_lahan
    WHERE l.id_petani = ?
    ORDER BY l.status_aktif DESC, l.id_lahan DESC
");
$stmtList->execute([$idPetani]);
$daftarLahan = $stmtList->fetchAll();

// Ambil seluruh penanaman dan panen milik petani untuk data Hub Detail Lahan (Modal)
$stmtHubTanam = $pdo->prepare('
    SELECT * FROM penanaman
    WHERE id_petani = ?
    ORDER BY tanggal_tanam DESC, id_penanaman DESC
');
$stmtHubTanam->execute([$idPetani]);
$semuaTanam = $stmtHubTanam->fetchAll();

$stmtHubPanen = $pdo->prepare('
    SELECT pn.*, t.komoditas, t.varietas
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    WHERE pn.id_petani = ?
    ORDER BY pn.tanggal_panen DESC, pn.id_panen DESC
');
$stmtHubPanen->execute([$idPetani]);
$semuaPanen = $stmtHubPanen->fetchAll();

$hubDataMap = [];
foreach ($daftarLahan as $lh) {
    $idL = (int)$lh['id_lahan'];
    $tanamLahan = array_values(array_filter($semuaTanam, fn($t) => (int)$t['id_lahan'] === $idL));
    $panenLahan = array_values(array_filter($semuaPanen, fn($p) => (int)$p['id_lahan'] === $idL));
    $tanamAktif = array_values(array_filter($tanamLahan, fn($t) => in_array($t['status_penanaman'], ['sedang_berjalan', 'dipanen'], true)));

    $hubDataMap[$idL] = [
        'lahan' => [
            'id_lahan'               => $idL,
            'kode_lahan'             => $lh['kode_lahan'],
            'nama_lahan'             => $lh['nama_lahan'],
            'lokasi'                 => $lh['lokasi'],
            'luas_m2'                => (float)$lh['luas_lahan'],
            'luas_text'              => format_luas($lh['luas_lahan']),
            'status_kepemilikan'     => $lh['status_kepemilikan'],
            'status_aktif'           => (int)$lh['status_aktif'],
            'catatan_lahan'          => $lh['catatan_lahan'] ?: '-',
            'total_panen_kg'         => (float)$lh['total_panen_kg'],
            'produktivitas_kg_per_ha'=> (float)$lh['produktivitas_kg_per_ha'],
        ],
        'tanaman_aktif' => array_map(fn($t) => [
            'id_penanaman' => (int)$t['id_penanaman'],
            'komoditas'    => $t['komoditas'],
            'varietas'     => $t['varietas'],
            'tanggal_tanam'=> format_tanggal_id($t['tanggal_tanam']),
            'estimasi'     => format_tanggal_id($t['estimasi_tanggal_panen']),
            'status_label' => info_status_penanaman($t['status_penanaman'])['label'],
        ], $tanamAktif),
        'riwayat_tanam' => array_map(fn($t) => [
            'komoditas'    => $t['komoditas'],
            'varietas'     => $t['varietas'],
            'tanggal_tanam'=> format_tanggal_id($t['tanggal_tanam']),
            'status_label' => info_status_penanaman($t['status_penanaman'])['label'],
        ], $tanamLahan),
        'riwayat_panen' => array_map(fn($p) => [
            'tanggal_panen' => format_tanggal_id($p['tanggal_panen']),
            'komoditas'     => $p['komoditas'],
            'hasil_kg'      => format_angka_rapih($p['hasil_panen']),
            'kualitas'      => $p['kualitas_panen'],
        ], $panenLahan),
    ];
}

// Saran kode lahan berikutnya
$nextKodeLahan = 'LHN-' . str_pad((string)(count($daftarLahan) + 1), 3, '0', STR_PAD_LEFT);
$autoOpenTambah = isset($_GET['tambah']) && $_GET['tambah'] === '1';

$pageTitle = 'Lahan Saya — Si-Tani';
$headerTitle = 'Lahan Saya';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- Header Halaman -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Daftar Bidang Lahan</h2>
        <p class="text-sm text-[#64748B] mt-0.5">Kelola luas lahan, status garapan, dan buka Hub Lahan untuk melihat riwayat lengkap per bidang.</p>
    </div>
    <button type="button"
            onclick="openTambahLahanModal()"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold transition-colors btn-touch shrink-0">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Lahan Baru</span>
    </button>
</div>

<!-- Bar Pencarian & Filter Instan (Tidak pernah dirender ulang agar fokus kursor terjaga) -->
<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-8">
            <label for="searchLahanInput" class="block text-xs font-semibold text-[#64748B] mb-1">Cari Lahan</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       id="searchLahanInput"
                       oninput="filterLahanDOM()"
                       placeholder="Ketik kode, nama lahan, atau lokasi..."
                       class="w-full pl-10 pr-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>
        </div>
        <div class="sm:col-span-4">
            <label for="filterStatusLahan" class="block text-xs font-semibold text-[#64748B] mb-1">Status Lahan</label>
            <select id="filterStatusLahan"
                    onchange="filterLahanDOM()"
                    class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="all">Semua Status</option>
                <option value="1">Aktif Digarap</option>
                <option value="0">Nonaktif / Bera</option>
            </select>
        </div>
    </div>
</div>

<?php if (empty($daftarLahan)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center mx-auto mb-3">
            <i data-lucide="map" class="w-6 h-6"></i>
        </div>
        <h3 class="font-heading font-bold text-lg text-[#1E293B]">Belum Ada Lahan Terdaftar</h3>
        <p class="text-sm text-[#64748B] mt-1 max-w-md mx-auto">
            Tambahkan bidang lahan pertama Anda lengkap dengan luas dalam meter persegi (m²) atau Hektar (Ha).
        </p>
        <button type="button"
                onclick="openTambahLahanModal()"
                class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Lahan Pertama</span>
        </button>
    </div>
<?php else: ?>
    <!-- Kartu Lahan (Mobile & Desktop Grid yang Bersih) -->
    <div id="lahanGridContainer" class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($daftarLahan as $lh): ?>
            <?php
                $badgeL = info_status_lahan((int)$lh['status_aktif']);
                $searchBlob = strtolower($lh['kode_lahan'] . ' ' . $lh['nama_lahan'] . ' ' . $lh['lokasi'] . ' ' . $lh['status_kepemilikan']);
                $bisaHapusPermanen = ((int)$lh['jumlah_siklus'] === 0);
            ?>
            <div class="lahan-card bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-between gap-4"
                 data-search="<?= e($searchBlob) ?>"
                 data-status="<?= (int)$lh['status_aktif'] ?>">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold text-[#00A859]"><?= e($lh['kode_lahan']) ?></div>
                            <h3 class="font-heading font-bold text-lg text-[#1E293B]"><?= e($lh['nama_lahan']) ?></h3>
                            <p class="text-xs text-[#64748B] flex items-center gap-1 mt-0.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0"></i>
                                <span><?= e($lh['lokasi']) ?></span>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 <?= e($badgeL['class']) ?>">
                            <?= e($badgeL['label']) ?>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3 rounded-lg bg-[#F3F4F6] text-xs">
                        <div>
                            <div class="text-[#64748B]">Luas Lahan</div>
                            <div class="font-semibold text-[#1E293B] mt-0.5"><?= e(format_luas($lh['luas_lahan'])) ?></div>
                        </div>
                        <div>
                            <div class="text-[#64748B]">Status Kepemilikan</div>
                            <div class="font-semibold text-[#1E293B] mt-0.5"><?= e($lh['status_kepemilikan']) ?></div>
                        </div>
                        <div>
                            <div class="text-[#64748B]">Tanaman Aktif</div>
                            <div class="font-semibold text-[#1E293B] mt-0.5"><?= e($lh['tanaman_aktif'] ?: 'Belum ada tanam aktif') ?></div>
                        </div>
                        <div>
                            <div class="text-[#64748B]">Total Panen Tercatat</div>
                            <div class="font-semibold text-[#00A859] mt-0.5"><?= e(format_angka_rapih($lh['total_panen_kg'])) ?> kg</div>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-3 border-t border-gray-200 flex flex-wrap items-center gap-2">
                    <button type="button"
                            onclick="openHubLahan(<?= (int)$lh['id_lahan'] ?>)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#ECFDF5] hover:bg-emerald-100 text-[#00A859] text-xs font-semibold transition-colors btn-touch">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                        <span>Hub Lahan</span>
                    </button>

                    <button type="button"
                            onclick='openEditLahanModal(<?= json_encode([
                                "id_lahan" => (int)$lh["id_lahan"],
                                "kode_lahan" => $lh["kode_lahan"],
                                "nama_lahan" => $lh["nama_lahan"],
                                "lokasi" => $lh["lokasi"],
                                "luas_lahan" => (float)$lh["luas_lahan"],
                                "status_kepemilikan" => $lh["status_kepemilikan"],
                                "catatan_lahan" => $lh["catatan_lahan"] ?? "",
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-[#1E293B] text-xs font-semibold transition-colors btn-touch">
                        <i data-lucide="pencil" class="w-4 h-4 text-[#64748B]"></i>
                        <span>Edit</span>
                    </button>

                    <?php if ($bisaHapusPermanen): ?>
                        <form method="POST" action="<?= e(base_url('petani/lahan.php')) ?>"
                              onsubmit="return confirm('Hapus permanen lahan <?= e($lh['nama_lahan']) ?>? Tindakan ini tidak dapat dibatalkan.');"
                              class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id_lahan" value="<?= (int)$lh['id_lahan'] ?>">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition-colors btn-touch">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                <span>Hapus Permanen</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="<?= e(base_url('petani/lahan.php')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="id_lahan" value="<?= (int)$lh['id_lahan'] ?>">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition-colors btn-touch">
                                <i data-lucide="<?= (int)$lh['status_aktif'] === 1 ? 'pause-circle' : 'play-circle' ?>" class="w-4 h-4"></i>
                                <span><?= (int)$lh['status_aktif'] === 1 ? 'Nonaktifkan Lahan' : 'Aktifkan Lahan' ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="emptyFilterLahan" class="hidden bg-white border border-gray-200 rounded-xl p-8 text-center text-sm text-[#64748B]">
        Tidak ada lahan yang cocok dengan pencarian atau filter status Anda.
    </div>
<?php endif; ?>

<!-- Modal Tambah / Edit Lahan -->
<div id="modalFormLahan" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judulModalLahan">
    <div class="bg-white w-full max-w-lg rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="judulModalLahan" class="font-heading font-bold text-lg text-[#1E293B]">Tambah Lahan Baru</h3>
            <button type="button" onclick="closeModal('modalFormLahan')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup modal">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form method="POST" action="<?= e(base_url('petani/lahan.php')) ?>" class="p-5 overflow-y-auto space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" id="lahanAction" name="action" value="tambah">
            <input type="hidden" id="lahanId" name="id_lahan" value="0">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="lahanKode" class="block text-sm font-semibold text-[#1E293B] mb-1">Kode Lahan</label>
                    <input type="text" id="lahanKode" name="kode_lahan" required value="<?= e($nextKodeLahan) ?>"
                           placeholder="LHN-001"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div class="sm:col-span-2">
                    <label for="lahanNama" class="block text-sm font-semibold text-[#1E293B] mb-1">Nama Lahan</label>
                    <input type="text" id="lahanNama" name="nama_lahan" required
                           placeholder="Contoh: Sawah Blok Timur"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
            </div>

            <div>
                <label for="lahanLokasi" class="block text-sm font-semibold text-[#1E293B] mb-1">Lokasi / Blok</label>
                <input type="text" id="lahanLokasi" name="lokasi" required
                       placeholder="Contoh: Blok Timur, Desa Sukamaju"
                       class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="lahanLuasInput" class="block text-sm font-semibold text-[#1E293B] mb-1">Luas Lahan</label>
                    <input type="number" step="0.01" min="0.01" id="lahanLuasInput" name="luas_input" required
                           oninput="updateLuasHint()"
                           placeholder="Contoh: 5000 atau 0.5"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div>
                    <label for="lahanSatuan" class="block text-sm font-semibold text-[#1E293B] mb-1">Satuan Input</label>
                    <select id="lahanSatuan" name="satuan_luas" onchange="updateLuasHint()"
                            class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        <option value="m2">Meter Persegi (m²)</option>
                        <option value="ha">Hektar (Ha)</option>
                    </select>
                </div>
            </div>
            <p id="luasConversionHint" class="text-xs text-[#00A859] font-medium"></p>

            <div>
                <label for="lahanKepemilikan" class="block text-sm font-semibold text-[#1E293B] mb-1">Status Kepemilikan</label>
                <select id="lahanKepemilikan" name="status_kepemilikan"
                        class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    <option value="Milik Sendiri">Milik Sendiri</option>
                    <option value="Sewa">Sewa</option>
                    <option value="Bagi Hasil">Bagi Hasil</option>
                </select>
            </div>

            <div>
                <label for="lahanCatatan" class="block text-sm font-semibold text-[#1E293B] mb-1">Catatan Lahan (Opsional)</label>
                <textarea id="lahanCatatan" name="catatan_lahan" rows="2"
                          placeholder="Kondisi irigasi, jenis tanah, atau catatan lain"
                          class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalFormLahan')"
                        class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                    Simpan Data Lahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hub Detail Lahan -->
<div id="modalHubLahan" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judulHubLahan">
    <div class="bg-white w-full max-w-2xl rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center">
                    <i data-lucide="layers" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 id="judulHubLahan" class="font-heading font-bold text-lg text-[#1E293B]">Hub Detail Lahan</h3>
                    <p id="subjudulHubLahan" class="text-xs text-[#64748B]"></p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalHubLahan')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup Hub Lahan">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div id="hubLahanBody" class="p-5 overflow-y-auto space-y-5 bg-[#F3F4F6]/60"></div>

        <div class="px-5 py-3 border-t border-gray-200 bg-white flex justify-end">
            <button type="button" onclick="closeModal('modalHubLahan')"
                    class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    const HUB_LAHAN_DATA = <?= json_encode($hubDataMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const DEFAULT_KODE_LAHAN = <?= json_encode($nextKodeLahan) ?>;

    function filterLahanDOM() {
        var keyword = (document.getElementById('searchLahanInput').value || '').toLowerCase().trim();
        var status = document.getElementById('filterStatusLahan').value;
        var cards = document.querySelectorAll('.lahan-card');
        var visibleCount = 0;

        cards.forEach(function (card) {
            var text = card.getAttribute('data-search') || '';
            var cardStatus = card.getAttribute('data-status') || '';
            var matchText = !keyword || text.indexOf(keyword) !== -1;
            var matchStatus = (status === 'all') || (cardStatus === status);

            if (matchText && matchStatus) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        var emptyBox = document.getElementById('emptyFilterLahan');
        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visibleCount > 0);
        }
    }

    function updateLuasHint() {
        var val = parseFloat(document.getElementById('lahanLuasInput').value || '0');
        var unit = document.getElementById('lahanSatuan').value;
        var hint = document.getElementById('luasConversionHint');
        if (!val || val <= 0) {
            hint.textContent = '';
            return;
        }
        if (unit === 'ha') {
            var m2 = (val * 10000).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            hint.textContent = 'Akan disimpan sebagai ' + m2 + ' m² di basis data.';
        } else {
            var ha = (val / 10000).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
            hint.textContent = 'Setara dengan ' + ha + ' Hektar (Ha).';
        }
    }

    function openTambahLahanModal() {
        document.getElementById('judulModalLahan').textContent = 'Tambah Lahan Baru';
        document.getElementById('lahanAction').value = 'tambah';
        document.getElementById('lahanId').value = '0';
        document.getElementById('lahanKode').value = DEFAULT_KODE_LAHAN;
        document.getElementById('lahanNama').value = '';
        document.getElementById('lahanLokasi').value = '';
        document.getElementById('lahanLuasInput').value = '';
        document.getElementById('lahanSatuan').value = 'm2';
        document.getElementById('lahanKepemilikan').value = 'Milik Sendiri';
        document.getElementById('lahanCatatan').value = '';
        updateLuasHint();
        openModal('modalFormLahan');
    }

    function openEditLahanModal(data) {
        document.getElementById('judulModalLahan').textContent = 'Edit Data Lahan';
        document.getElementById('lahanAction').value = 'edit';
        document.getElementById('lahanId').value = data.id_lahan;
        document.getElementById('lahanKode').value = data.kode_lahan;
        document.getElementById('lahanNama').value = data.nama_lahan;
        document.getElementById('lahanLokasi').value = data.lokasi;
        document.getElementById('lahanLuasInput').value = data.luas_lahan;
        document.getElementById('lahanSatuan').value = 'm2';
        document.getElementById('lahanKepemilikan').value = data.status_kepemilikan;
        document.getElementById('lahanCatatan').value = data.catatan_lahan || '';
        updateLuasHint();
        openModal('modalFormLahan');
    }

    function escapeHtmlLahan(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function openHubLahan(idLahan) {
        var item = HUB_LAHAN_DATA[idLahan];
        if (!item) return;

        var lh = item.lahan;
        document.getElementById('judulHubLahan').textContent = lh.nama_lahan + ' (' + lh.kode_lahan + ')';
        document.getElementById('subjudulHubLahan').textContent = lh.lokasi + ' • ' + lh.luas_text;

        var aktifHtml = item.tanaman_aktif.length
            ? item.tanaman_aktif.map(function (t) {
                return '<div class="p-3 rounded-lg bg-[#ECFDF5] border border-emerald-200 text-xs flex justify-between items-center gap-2">' +
                    '<div><strong class="text-[#1E293B]">' + escapeHtmlLahan(t.komoditas) + ' (' + escapeHtmlLahan(t.varietas) + ')</strong><div class="text-[#64748B]">Tanam: ' + escapeHtmlLahan(t.tanggal_tanam) + ' • Est. Panen: ' + escapeHtmlLahan(t.estimasi) + '</div></div>' +
                    '<span class="px-2 py-0.5 rounded-full bg-white text-[#00A859] font-semibold">' + escapeHtmlLahan(t.status_label) + '</span>' +
                    '</div>';
            }).join('')
            : '<p class="text-xs text-[#64748B]">Tidak ada siklus tanam aktif saat ini.</p>';

        var riwayatTanamHtml = item.riwayat_tanam.length
            ? '<ul class="space-y-2">' + item.riwayat_tanam.map(function (t) {
                return '<li class="text-xs flex justify-between border-b border-gray-100 pb-1.5"><span><strong>' + escapeHtmlLahan(t.komoditas) + '</strong> (' + escapeHtmlLahan(t.varietas) + ') — ' + escapeHtmlLahan(t.tanggal_tanam) + '</span><span class="font-semibold text-[#64748B]">' + escapeHtmlLahan(t.status_label) + '</span></li>';
            }).join('') + '</ul>'
            : '<p class="text-xs text-[#64748B]">Belum pernah ditanami.</p>';

        var riwayatPanenHtml = item.riwayat_panen.length
            ? '<ul class="space-y-2">' + item.riwayat_panen.map(function (p) {
                return '<li class="text-xs flex justify-between border-b border-gray-100 pb-1.5"><span>' + escapeHtmlLahan(p.tanggal_panen) + ' — <strong>' + escapeHtmlLahan(p.komoditas) + '</strong> (' + escapeHtmlLahan(p.kualitas) + ')</span><span class="font-bold text-[#00A859]">' + escapeHtmlLahan(p.hasil_kg) + ' kg</span></li>';
            }).join('') + '</ul>'
            : '<p class="text-xs text-[#64748B]">Belum ada catatan panen pada lahan ini.</p>';

        var prodFormatted = Number(lh.produktivitas_kg_per_ha || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        var totalPanenFormatted = Number(lh.total_panen_kg || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

        document.getElementById('hubLahanBody').innerHTML =
            '<div class="bg-white border border-gray-200 rounded-xl p-4 space-y-2">' +
                '<div class="text-xs font-bold uppercase tracking-wider text-[#00A859]">1. Informasi Lahan</div>' +
                '<div class="grid grid-cols-2 gap-2 text-xs">' +
                    '<div><span class="text-[#64748B]">Kepemilikan:</span> <strong>' + escapeHtmlLahan(lh.status_kepemilikan) + '</strong></div>' +
                    '<div><span class="text-[#64748B]">Status:</span> <strong>' + (lh.status_aktif === 1 ? 'Aktif Digarap' : 'Nonaktif / Bera') + '</strong></div>' +
                    '<div class="col-span-2"><span class="text-[#64748B]">Catatan:</span> ' + escapeHtmlLahan(lh.catatan_lahan) + '</div>' +
                '</div>' +
            '</div>' +
            '<div class="bg-white border border-gray-200 rounded-xl p-4 space-y-2">' +
                '<div class="text-xs font-bold uppercase tracking-wider text-amber-700">2. Penanaman Aktif</div>' +
                aktifHtml +
            '</div>' +
            '<div class="bg-white border border-gray-200 rounded-xl p-4 space-y-2">' +
                '<div class="text-xs font-bold uppercase tracking-wider text-[#1E293B]">3. Riwayat Penanaman</div>' +
                riwayatTanamHtml +
            '</div>' +
            '<div class="bg-white border border-gray-200 rounded-xl p-4 space-y-2">' +
                '<div class="text-xs font-bold uppercase tracking-wider text-blue-700">4. Riwayat Panen</div>' +
                riwayatPanenHtml +
            '</div>' +
            '<div class="bg-[#ECFDF5] border border-emerald-200 rounded-xl p-4 flex items-center justify-between">' +
                '<div><div class="text-xs font-bold uppercase tracking-wider text-[#00A859]">5. Produktivitas Lahan</div><div class="text-xs text-emerald-800">Total Panen: ' + totalPanenFormatted + ' kg</div></div>' +
                '<div class="font-heading font-bold text-xl text-[#00A859]">' + prodFormatted + ' kg/Ha</div>' +
            '</div>';

        openModal('modalHubLahan');
    }

    <?php if ($autoOpenTambah): ?>
    document.addEventListener('DOMContentLoaded', function () {
        openTambahLahanModal();
    });
    <?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
