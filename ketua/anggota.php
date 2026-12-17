<?php
/**
 * Direktori Anggota Kelompok Tani & Bantu Reset Sandi Anggota — Si-Tani.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'ketua_poktan');
$idKetua = (int)$activeUser['id_pengguna'];
$idKelompok = (int)($activeUser['id_kelompok'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('ketua/anggota.php');
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'reset_password_anggota') {
        $idPetani = (int)($_POST['id_petani'] ?? 0);
        $sandiSementara = trim((string)($_POST['password_sementara'] ?? ''));

        if (strlen($sandiSementara) < 6) {
            set_flash('error', 'Kata sandi sementara minimal 6 karakter.');
            redirect('ketua/anggota.php');
        }

        // Pastikan anggota berasal dari kelompok Ketua sendiri
        $stmtCek = $pdo->prepare("
            SELECT id_pengguna, nama_lengkap
            FROM pengguna
            WHERE id_pengguna = ? AND id_kelompok = ? AND peran = 'petani'
            LIMIT 1
        ");
        $stmtCek->execute([$idPetani, $idKelompok]);
        $anggota = $stmtCek->fetch();

        if (!$anggota) {
            set_flash('error', 'Anggota tidak ditemukan pada kelompok tani Anda.');
            redirect('ketua/anggota.php');
        }

        $hash = password_hash($sandiSementara, PASSWORD_DEFAULT);
        $stmtUpd = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ? AND id_kelompok = ?');
        $stmtUpd->execute([$hash, $idPetani, $idKelompok]);

        // Kirim notifikasi ke anggota
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori)
            VALUES (?, 'Kata Sandi Direset Ketua Poktan', ?, 'keamanan')
        ");
        $stmtNotif->execute([
            $idPetani,
            'Ketua Kelompok Tani telah membantu mengatur ulang kata sandi akun Anda. Silakan segera ubah kata sandi melalui menu Profil setelah masuk.',
        ]);

        catat_aktivitas(
            $pdo,
            $idKetua,
            (string)$activeUser['nama_lengkap'],
            'ketua_poktan',
            'Membantu Reset Kata Sandi',
            (string)$anggota['nama_lengkap'],
            'Membantu menyetel ulang kata sandi sementara untuk anggota ' . $anggota['nama_lengkap'] . '.'
        );

        set_flash('success', 'Kata sandi sementara untuk ' . $anggota['nama_lengkap'] . ' berhasil disimpan. Sampaikan kata sandi baru secara langsung kepada yang bersangkutan.');
        redirect('ketua/anggota.php');
    }
}

// Ambil seluruh anggota kelompok ini beserta ringkasan lahan & panen
$stmtAnggota = $pdo->prepare("
    SELECT
        u.id_pengguna,
        u.nama_lengkap,
        u.email,
        u.no_telepon,
        u.alamat_lengkap,
        u.status_verifikasi,
        u.tanggal_bergabung,
        u.tanggal_verifikasi,
        u.alasan_penolakan,
        (SELECT COUNT(*) FROM lahan l WHERE l.id_petani = u.id_pengguna) AS jumlah_lahan,
        (SELECT COALESCE(SUM(l.luas_lahan), 0) FROM lahan l WHERE l.id_petani = u.id_pengguna) AS total_luas_m2,
        (SELECT COALESCE(SUM(pn.hasil_panen), 0) FROM panen pn WHERE pn.id_petani = u.id_pengguna) AS total_panen_kg
    FROM pengguna u
    WHERE u.id_kelompok = ? AND u.peran = 'petani'
    ORDER BY FIELD(u.status_verifikasi, 'terverifikasi', 'menunggu_verifikasi', 'ditolak', 'belum_diajukan'), u.nama_lengkap ASC
");
$stmtAnggota->execute([$idKelompok]);
$daftarAnggota = $stmtAnggota->fetchAll();

// Ambil daftar lahan per petani di kelompok ini untuk Modal Rincian Anggota
$stmtLahanPoktan = $pdo->prepare("
    SELECT l.*
    FROM lahan l
    INNER JOIN pengguna u ON l.id_petani = u.id_pengguna
    WHERE u.id_kelompok = ? AND u.peran = 'petani'
    ORDER BY l.nama_lahan ASC
");
$stmtLahanPoktan->execute([$idKelompok]);
$semuaLahanPoktan = $stmtLahanPoktan->fetchAll();

$lahanByPetani = [];
foreach ($semuaLahanPoktan as $lh) {
    $pid = (int)$lh['id_petani'];
    $lahanByPetani[$pid][] = [
        'kode_lahan' => $lh['kode_lahan'],
        'nama_lahan' => $lh['nama_lahan'],
        'lokasi'     => $lh['lokasi'],
        'luas_text'  => format_luas($lh['luas_lahan']),
        'status'     => info_status_lahan((int)$lh['status_aktif'])['label'],
    ];
}

$detailAnggotaMap = [];
foreach ($daftarAnggota as $ag) {
    $pid = (int)$ag['id_pengguna'];
    $detailAnggotaMap[$pid] = [
        'id_pengguna'       => $pid,
        'nama_lengkap'      => $ag['nama_lengkap'],
        'email'             => $ag['email'],
        'no_telepon'        => $ag['no_telepon'],
        'alamat_lengkap'    => $ag['alamat_lengkap'],
        'status_label'      => info_status_verifikasi((string)$ag['status_verifikasi'])['label'],
        'tanggal_bergabung' => format_tanggal_id($ag['tanggal_bergabung']),
        'total_panen_text'  => format_angka_rapih($ag['total_panen_kg']) . ' kg',
        'total_luas_text'   => format_luas($ag['total_luas_m2']),
        'daftar_lahan'      => $lahanByPetani[$pid] ?? [],
    ];
}

$pageTitle = 'Anggota Kelompok — Si-Tani';
$headerTitle = 'Anggota Kelompok';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Direktori Anggota Kelompok Tani</h2>
    <p class="text-sm text-[#64748B] mt-0.5">Kelola daftar anggota, tinjau rincian lahan garapan, dan bantu pemulihan kata sandi anggota jika diperlukan.</p>
</div>

<!-- Pencarian & Filter Status Instan -->
<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-8">
            <label for="searchAnggotaInput" class="block text-xs font-semibold text-[#64748B] mb-1">Cari Anggota</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" id="searchAnggotaInput" oninput="filterAnggotaDOM()"
                       placeholder="Ketik nama petani, nomor telepon, atau alamat..."
                       class="w-full pl-10 pr-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>
        </div>
        <div class="sm:col-span-4">
            <label for="filterStatusAnggota" class="block text-xs font-semibold text-[#64748B] mb-1">Status Verifikasi</label>
            <select id="filterStatusAnggota" onchange="filterAnggotaDOM()"
                    class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                <option value="all">Semua Status</option>
                <option value="terverifikasi">Terverifikasi</option>
                <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                <option value="ditolak">Ditolak</option>
            </select>
        </div>
    </div>
</div>

<?php if (empty($daftarAnggota)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-gray-100 text-[#64748B] flex items-center justify-center mx-auto mb-3">
            <i data-lucide="users" class="w-6 h-6"></i>
        </div>
        <h3 class="font-heading font-bold text-lg text-[#1E293B]">Belum Ada Anggota Terdaftar</h3>
        <p class="text-sm text-[#64748B] mt-1">Petani yang mendaftar ke kelompok Anda akan tampil di sini.</p>
    </div>
<?php else: ?>
    <div id="anggotaGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($daftarAnggota as $ag): ?>
            <?php
                $badgeV = info_status_verifikasi((string)$ag['status_verifikasi']);
                $searchBlob = strtolower($ag['nama_lengkap'] . ' ' . $ag['no_telepon'] . ' ' . $ag['alamat_lengkap'] . ' ' . $ag['email']);
            ?>
            <div class="anggota-card bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-between gap-4"
                 data-search="<?= e($searchBlob) ?>"
                 data-status="<?= e($ag['status_verifikasi']) ?>">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-heading font-bold text-lg text-[#1E293B]"><?= e($ag['nama_lengkap']) ?></h3>
                            <p class="text-xs text-[#64748B]"><?= e($ag['no_telepon']) ?> • <?= e($ag['email']) ?></p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 <?= e($badgeV['class']) ?>">
                            <?= e($badgeV['label']) ?>
                        </span>
                    </div>

                    <p class="text-xs text-[#64748B]"><?= e($ag['alamat_lengkap']) ?></p>

                    <div class="grid grid-cols-3 gap-2 p-3 rounded-lg bg-[#F3F4F6] text-xs">
                        <div>
                            <div class="text-[#64748B]">Bidang Lahan</div>
                            <div class="font-bold text-[#1E293B] mt-0.5"><?= (int)$ag['jumlah_lahan'] ?> Lahan</div>
                        </div>
                        <div>
                            <div class="text-[#64748B]">Total Luas</div>
                            <div class="font-bold text-[#1E293B] mt-0.5"><?= e(format_angka(((float)$ag['total_luas_m2']) / 10000, 2)) ?> Ha</div>
                        </div>
                        <div>
                            <div class="text-[#64748B]">Produksi</div>
                            <div class="font-bold text-[#00A859] mt-0.5"><?= e(format_angka_rapih($ag['total_panen_kg'])) ?> kg</div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200 flex items-center justify-between gap-2">
                    <span class="text-xs text-[#64748B]">Daftar: <?= e(format_tanggal_id($ag['tanggal_bergabung'])) ?></span>
                    <button type="button"
                            onclick="openDetailAnggotaModal(<?= (int)$ag['id_pengguna'] ?>)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#ECFDF5] hover:bg-emerald-100 text-[#00A859] text-xs font-semibold btn-touch">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                        <span>Rincian Anggota</span>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="emptyFilterAnggota" class="hidden bg-white border border-gray-200 rounded-xl p-8 text-center text-sm text-[#64748B]">
        Tidak ada anggota yang cocok dengan pencarian atau filter Anda.
    </div>
<?php endif; ?>

<!-- Modal Rincian Anggota + Bantu Reset Sandi -->
<div id="modalDetailAnggota" class="hidden fixed inset-0 z-50 modal-backdrop flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judulDetailAnggota">
    <div class="bg-white w-full max-w-xl rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 id="judulDetailAnggota" class="font-heading font-bold text-lg text-[#1E293B]">Rincian Anggota</h3>
                <p id="subjudulDetailAnggota" class="text-xs text-[#64748B]"></p>
            </div>
            <button type="button" onclick="closeModal('modalDetailAnggota')" class="p-2 rounded-lg text-[#64748B] hover:bg-gray-100" aria-label="Tutup modal">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="p-5 overflow-y-auto space-y-5 bg-[#F3F4F6]/60">
            <div id="detailAnggotaContent" class="space-y-4"></div>

            <!-- Form Bantu Reset Kata Sandi Anggota -->
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <h4 class="font-heading font-bold text-sm text-[#1E293B] mb-1">Bantu Reset Kata Sandi Anggota</h4>
                <p class="text-xs text-[#64748B] mb-3">
                    Gunakan fitur ini hanya jika petani lupa kata sandi. Sampaikan kata sandi sementara secara langsung kepada petani bersangkutan.
                </p>
                <form method="POST" action="<?= e(base_url('ketua/anggota.php')) ?>" class="flex flex-col sm:flex-row gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_password_anggota">
                    <input type="hidden" id="resetPassIdPetani" name="id_petani" value="0">
                    <label for="resetPassSementara" class="sr-only">Kata sandi sementara baru</label>
                    <input type="text" id="resetPassSementara" name="password_sementara" required minlength="6"
                           placeholder="Masukkan sandi sementara (min. 6 karakter)"
                           class="flex-1 px-3 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-xs font-semibold btn-touch shrink-0">
                        <i data-lucide="key-round" class="w-4 h-4"></i>
                        <span>Simpan Sandi Baru</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="px-5 py-3 border-t border-gray-200 bg-white flex justify-end">
            <button type="button" onclick="closeModal('modalDetailAnggota')"
                    class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-medium text-[#1E293B] hover:bg-gray-50 btn-touch">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    const DETAIL_ANGGOTA_MAP = <?= json_encode($detailAnggotaMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function filterAnggotaDOM() {
        var keyword = (document.getElementById('searchAnggotaInput').value || '').toLowerCase().trim();
        var status = document.getElementById('filterStatusAnggota').value;
        var cards = document.querySelectorAll('.anggota-card');
        var visible = 0;

        cards.forEach(function (card) {
            var sText = card.getAttribute('data-search') || '';
            var sStatus = card.getAttribute('data-status') || '';
            var ok = (!keyword || sText.indexOf(keyword) !== -1) && (status === 'all' || sStatus === status);
            card.classList.toggle('hidden', !ok);
            if (ok) visible++;
        });

        var emptyBox = document.getElementById('emptyFilterAnggota');
        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visible > 0);
        }
    }

    function escapeHtmlAnggota(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function openDetailAnggotaModal(idPetani) {
        var ag = DETAIL_ANGGOTA_MAP[idPetani];
        if (!ag) return;

        document.getElementById('judulDetailAnggota').textContent = ag.nama_lengkap;
        document.getElementById('subjudulDetailAnggota').textContent = ag.status_label + ' • Bergabung ' + ag.tanggal_bergabung;
        document.getElementById('resetPassIdPetani').value = ag.id_pengguna;
        document.getElementById('resetPassSementara').value = '';

        var lahanHtml = ag.daftar_lahan.length
            ? '<ul class="space-y-2">' + ag.daftar_lahan.map(function (l) {
                return '<li class="text-xs p-2.5 rounded-lg bg-[#F3F4F6] flex justify-between items-center gap-2">' +
                    '<div><strong>' + escapeHtmlAnggota(l.nama_lahan) + '</strong> (' + escapeHtmlAnggota(l.kode_lahan) + ')<div class="text-[#64748B]">' + escapeHtmlAnggota(l.lokasi) + ' • ' + escapeHtmlAnggota(l.luas_text) + '</div></div>' +
                    '<span class="px-2 py-0.5 rounded-full bg-white border border-gray-200 font-semibold">' + escapeHtmlAnggota(l.status) + '</span>' +
                    '</li>';
            }).join('') + '</ul>'
            : '<p class="text-xs text-[#64748B]">Petani belum mencatat bidang lahan.</p>';

        document.getElementById('detailAnggotaContent').innerHTML =
            '<div class="bg-white border border-gray-200 rounded-xl p-4 space-y-2 text-xs">' +
                '<div><span class="text-[#64748B]">Email:</span> <strong>' + escapeHtmlAnggota(ag.email) + '</strong></div>' +
                '<div><span class="text-[#64748B]">No. Telepon:</span> <strong>' + escapeHtmlAnggota(ag.no_telepon) + '</strong></div>' +
                '<div><span class="text-[#64748B]">Alamat:</span> ' + escapeHtmlAnggota(ag.alamat_lengkap) + '</div>' +
                '<div class="pt-2 border-t border-gray-100 flex justify-between">' +
                    '<span>Total Luas Lahan: <strong>' + escapeHtmlAnggota(ag.total_luas_text) + '</strong></span>' +
                    '<span>Produksi Tercatat: <strong class="text-[#00A859]">' + escapeHtmlAnggota(ag.total_panen_text) + '</strong></span>' +
                '</div>' +
            '</div>' +
            '<div class="bg-white border border-gray-200 rounded-xl p-4">' +
                '<div class="text-xs font-bold uppercase tracking-wider text-[#1E293B] mb-2">Daftar Bidang Lahan</div>' +
                lahanHtml +
            '</div>';

        openModal('modalDetailAnggota');
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
