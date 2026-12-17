<?php
/**
 * Pemantauan Data Pertanian Kelompok (Siklus Tanam & Estimasi Panen) — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'ketua_poktan');
$idKelompok = (int)($activeUser['id_kelompok'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
        t.*,
        l.kode_lahan,
        l.nama_lahan,
        l.luas_lahan,
        u.nama_lengkap AS nama_petani,
        u.status_verifikasi,
        COALESCE((SELECT SUM(pn.hasil_panen) FROM panen pn WHERE pn.id_penanaman = t.id_penanaman), 0) AS total_panen_kg
    FROM penanaman t
    INNER JOIN pengguna u ON t.id_petani = u.id_pengguna
    INNER JOIN lahan l ON t.id_lahan = l.id_lahan
    WHERE u.id_kelompok = ? AND u.peran = 'petani'
    ORDER BY t.tanggal_tanam DESC, t.id_penanaman DESC
");
$stmt->execute([$idKelompok]);
$daftarSiklus = $stmt->fetchAll();

$daftarKomoditas = array_values(array_unique(array_map(fn($r) => (string)$r['komoditas'], $daftarSiklus)));
sort($daftarKomoditas);

$pageTitle = 'Pertanian Kelompok — Si-Tani';
$headerTitle = 'Data Pertanian Kelompok';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Pemantauan Siklus Tanam Anggota</h2>
    <p class="text-sm text-[#64748B] mt-0.5">
        Pantau sebaran komoditas dan perkiraan tanggal panen anggota kelompok Anda.
        Anggota yang belum terverifikasi ditandai khusus dan belum masuk ke laporan resmi kelompok.
    </p>
</div>

<!-- Filter Instan -->
<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label for="searchPertanianPetani" class="block text-xs font-semibold text-[#64748B] mb-1">Cari Nama Petani / Lahan</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" id="searchPertanianPetani" oninput="filterPertanianDOM()"
                       placeholder="Ketik nama petani atau lahan..."
                       class="w-full pl-10 pr-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>
        </div>
        <div class="sm:col-span-4">
            <label for="filterPertanianKomoditas" class="block text-xs font-semibold text-[#64748B] mb-1">Komoditas</label>
            <select id="filterPertanianKomoditas" onchange="filterPertanianDOM()"
                    class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="all">Semua Komoditas</option>
                <?php foreach ($daftarKomoditas as $kom): ?>
                    <option value="<?= e(strtolower($kom)) ?>"><?= e($kom) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sm:col-span-3">
            <label for="filterPertanianStatus" class="block text-xs font-semibold text-[#64748B] mb-1">Status Penanaman</label>
            <select id="filterPertanianStatus" onchange="filterPertanianDOM()"
                    class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="all">Semua Status</option>
                <option value="belum_dimulai">Belum Dimulai</option>
                <option value="sedang_berjalan">Sedang Berjalan</option>
                <option value="dipanen">Dipanen Bertahap</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
    </div>
</div>

<?php if (empty($daftarSiklus)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm text-sm text-[#64748B]">
        Belum ada anggota kelompok yang mencatat siklus penanaman.
    </div>
<?php else: ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F3F4F6] text-xs uppercase text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Petani</th>
                        <th class="px-5 py-3 font-semibold">Lahan</th>
                        <th class="px-5 py-3 font-semibold">Komoditas &amp; Varietas</th>
                        <th class="px-5 py-3 font-semibold">Jadwal Tanam &amp; Est. Panen</th>
                        <th class="px-5 py-3 font-semibold">Status Siklus</th>
                        <th class="px-5 py-3 font-semibold text-right">Panen Tercatat</th>
                    </tr>
                </thead>
                <tbody id="pertanianTableBody" class="divide-y divide-gray-200">
                    <?php foreach ($daftarSiklus as $row): ?>
                        <?php
                            $badgeP = info_status_penanaman((string)$row['status_penanaman']);
                            $badgeV = info_status_verifikasi((string)$row['status_verifikasi']);
                            $searchBlob = strtolower($row['nama_petani'] . ' ' . $row['nama_lahan'] . ' ' . $row['kode_lahan'] . ' ' . $row['varietas']);
                        ?>
                        <tr class="pertanian-row"
                            data-search="<?= e($searchBlob) ?>"
                            data-komoditas="<?= e(strtolower($row['komoditas'])) ?>"
                            data-status="<?= e($row['status_penanaman']) ?>">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#1E293B]"><?= e($row['nama_petani']) ?></div>
                                <?php if ($row['status_verifikasi'] !== 'terverifikasi'): ?>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold <?= e($badgeV['class']) ?>">
                                        <?= e($badgeV['label']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-[#1E293B] font-medium"><?= e($row['nama_lahan']) ?></div>
                                <div class="text-xs text-[#64748B]"><?= e($row['kode_lahan']) ?> • <?= e(format_angka_rapih($row['luas_lahan'])) ?> m²</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#1E293B]"><?= e($row['komoditas']) ?></div>
                                <div class="text-xs text-[#64748B]"><?= e($row['varietas']) ?></div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#64748B]">
                                <div>Tanam: <strong class="text-[#1E293B]"><?= e(format_tanggal_id($row['tanggal_tanam'])) ?></strong></div>
                                <div>Est. Panen: <strong class="text-[#1E293B]"><?= e(format_tanggal_id($row['estimasi_tanggal_panen'])) ?></strong></div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= e($badgeP['class']) ?>">
                                    <?= e($badgeP['label']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-[#00A859]">
                                <?= e(format_angka_rapih($row['total_panen_kg'])) ?> kg
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="emptyFilterPertanian" class="hidden p-8 text-center text-sm text-[#64748B]">
            Tidak ada data penanaman yang cocok dengan filter Anda.
        </div>
    </div>
<?php endif; ?>

<script>
    function filterPertanianDOM() {
        var keyword = (document.getElementById('searchPertanianPetani').value || '').toLowerCase().trim();
        var kom = document.getElementById('filterPertanianKomoditas').value;
        var status = document.getElementById('filterPertanianStatus').value;
        var rows = document.querySelectorAll('.pertanian-row');
        var visible = 0;

        rows.forEach(function (row) {
            var sText = row.getAttribute('data-search') || '';
            var sKom = row.getAttribute('data-komoditas') || '';
            var sStatus = row.getAttribute('data-status') || '';
            var ok = (!keyword || sText.indexOf(keyword) !== -1)
                && (kom === 'all' || sKom === kom)
                && (status === 'all' || sStatus === status);
            row.classList.toggle('hidden', !ok);
            if (ok) visible++;
        });

        var emptyBox = document.getElementById('emptyFilterPertanian');
        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visible > 0);
        }
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
