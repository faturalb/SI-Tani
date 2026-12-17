<?php
/**
 * Modul Verifikasi Keanggotaan Petani (Berbasis Pencocokan Manual ERDKK) — Si-Tani.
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
        redirect('ketua/verifikasi.php');
    }

    $action     = (string)($_POST['action'] ?? '');
    $idPetani   = (int)($_POST['id_petani'] ?? 0);
    $redirectTo = ($_POST['redirect_to'] ?? '') === 'dashboard' ? 'ketua/dashboard.php' : 'ketua/verifikasi.php';

    $stmtTarget = $pdo->prepare("
        SELECT id_pengguna, nama_lengkap, status_verifikasi
        FROM pengguna
        WHERE id_pengguna = ? AND id_kelompok = ? AND peran = 'petani'
        LIMIT 1
    ");
    $stmtTarget->execute([$idPetani, $idKelompok]);
    $targetPetani = $stmtTarget->fetch();

    if (!$targetPetani) {
        set_flash('error', 'Data pemohon tidak ditemukan di kelompok tani Anda.');
        redirect($redirectTo);
    }

    if ($action === 'setujui') {
        $stmtUpd = $pdo->prepare("
            UPDATE pengguna
            SET status_verifikasi = 'terverifikasi',
                tanggal_verifikasi = CURDATE(),
                diverifikasi_oleh = ?,
                alasan_penolakan = NULL
            WHERE id_pengguna = ? AND id_kelompok = ?
        ");
        $stmtUpd->execute([$idKetua, $idPetani, $idKelompok]);
        // Trigger trg_after_update_verifikasi otomatis mengirim notifikasi ke petani

        catat_aktivitas(
            $pdo,
            $idKetua,
            (string)$activeUser['nama_lengkap'],
            'ketua_poktan',
            'Menyetujui Anggota',
            (string)$targetPetani['nama_lengkap'],
            'Menyetujui keanggotaan ' . $targetPetani['nama_lengkap'] . ' setelah dicocokkan dengan arsip fisik ERDKK kelompok.'
        );

        set_flash('success', 'Keanggotaan ' . $targetPetani['nama_lengkap'] . ' berhasil disetujui.');
        redirect($redirectTo);
    }

    if ($action === 'tolak') {
        $alasan = trim((string)($_POST['alasan_penolakan'] ?? ''));
        if ($alasan === '') {
            set_flash('error', 'Alasan penolakan wajib diisi agar petani mengetahui bagian yang perlu diperbaiki.');
            redirect($redirectTo);
        }

        $stmtUpd = $pdo->prepare("
            UPDATE pengguna
            SET status_verifikasi = 'ditolak',
                tanggal_verifikasi = CURDATE(),
                diverifikasi_oleh = ?,
                alasan_penolakan = ?
            WHERE id_pengguna = ? AND id_kelompok = ?
        ");
        $stmtUpd->execute([$idKetua, $alasan, $idPetani, $idKelompok]);

        catat_aktivitas(
            $pdo,
            $idKetua,
            (string)$activeUser['nama_lengkap'],
            'ketua_poktan',
            'Menolak Anggota',
            (string)$targetPetani['nama_lengkap'],
            'Menolak permohonan ' . $targetPetani['nama_lengkap'] . '. Alasan: ' . $alasan
        );

        set_flash('warning', 'Permohonan ' . $targetPetani['nama_lengkap'] . ' ditolak dengan catatan alasan.');
        redirect($redirectTo);
    }
}

// Daftar Permohonan Menunggu Keputusan
$stmtMenunggu = $pdo->prepare("
    SELECT id_pengguna, nama_lengkap, email, no_telepon, alamat_lengkap, tanggal_bergabung
    FROM pengguna
    WHERE id_kelompok = ? AND peran = 'petani' AND status_verifikasi = 'menunggu_verifikasi'
    ORDER BY tanggal_bergabung ASC, id_pengguna ASC
");
$stmtMenunggu->execute([$idKelompok]);
$permohonanMenunggu = $stmtMenunggu->fetchAll();

// Riwayat Keputusan Verifikasi
$stmtRiwayat = $pdo->prepare("
    SELECT id_pengguna, nama_lengkap, no_telepon, alamat_lengkap, status_verifikasi, tanggal_verifikasi, alasan_penolakan
    FROM pengguna
    WHERE id_kelompok = ? AND peran = 'petani' AND status_verifikasi IN ('terverifikasi', 'ditolak')
    ORDER BY tanggal_verifikasi DESC, id_pengguna DESC
");
$stmtRiwayat->execute([$idKelompok]);
$riwayatKeputusan = $stmtRiwayat->fetchAll();

$pageTitle = 'Verifikasi Anggota — Si-Tani';
$headerTitle = 'Verifikasi Keanggotaan';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Verifikasi Anggota Kelompok Tani</h2>
    <p class="text-sm text-[#64748B] mt-0.5">Tinjau permohonan anggota baru sebelum data produksinya dimasukkan ke rekapitulasi resmi kelompok.</p>
</div>

<!-- Panduan Verifikasi Manual ERDKK -->
<div class="mb-6 bg-blue-50 border border-blue-200 rounded-xl p-4 sm:p-5 flex items-start gap-3.5">
    <div class="w-10 h-10 rounded-lg bg-white text-blue-600 border border-blue-200 flex items-center justify-center shrink-0">
        <i data-lucide="file-check-2" class="w-5 h-5"></i>
    </div>
    <div class="text-sm text-blue-950">
        <div class="font-heading font-bold text-base">Panduan Pencocokan Manual ERDKK</div>
        <p class="mt-1 leading-relaxed text-blue-900">
            Si-Tani tidak mengimpor atau menyimpan data ERDKK di dalam sistem. Ketua Kelompok wajib mencocokkan nama lengkap, nomor telepon, dan alamat pemohon secara manual dengan <strong>arsip fisik / dokumen resmi ERDKK</strong> di luar aplikasi sebelum menekan tombol <strong>Setujui</strong> atau <strong>Tolak</strong>.
        </p>
    </div>
</div>

<!-- Tabel Permohonan Menunggu Keputusan -->
<div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h3 class="font-heading font-bold text-base text-[#1E293B]">Permohonan Menunggu Keputusan</h3>
            <p class="text-xs text-[#64748B]">Terdapat <?= count($permohonanMenunggu) ?> permohonan yang menunggu tindakan Anda</p>
        </div>
    </div>

    <?php if (empty($permohonanMenunggu)): ?>
        <div class="p-8 text-center text-sm text-[#64748B]">
            Tidak ada permohonan verifikasi baru saat ini.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F3F4F6] text-xs uppercase text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama Pemohon</th>
                        <th class="px-5 py-3 font-semibold">Kontak</th>
                        <th class="px-5 py-3 font-semibold">Alamat Domisili</th>
                        <th class="px-5 py-3 font-semibold">Tanggal Daftar</th>
                        <th class="px-5 py-3 font-semibold text-right">Keputusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($permohonanMenunggu as $p): ?>
                        <tr>
                            <td class="px-5 py-4 font-semibold text-[#1E293B]"><?= e($p['nama_lengkap']) ?></td>
                            <td class="px-5 py-4 text-[#64748B]">
                                <div><?= e($p['no_telepon']) ?></div>
                                <div class="text-xs"><?= e($p['email']) ?></div>
                            </td>
                            <td class="px-5 py-4 text-[#64748B] max-w-xs"><?= e($p['alamat_lengkap']) ?></td>
                            <td class="px-5 py-4 text-[#64748B]"><?= e(format_tanggal_id($p['tanggal_bergabung'])) ?></td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <form method="POST" action="<?= e(base_url('ketua/verifikasi.php')) ?>"
                                          onsubmit="return confirm('Setujui keanggotaan <?= e($p['nama_lengkap']) ?>? Data produksinya akan mulai dihitung dalam rekap kelompok.');"
                                          class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="setujui">
                                        <input type="hidden" name="id_petani" value="<?= (int)$p['id_pengguna'] ?>">
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-xs font-semibold btn-touch">
                                            <i data-lucide="check" class="w-4 h-4"></i>
                                            <span>Setujui</span>
                                        </button>
                                    </form>
                                    <button type="button"
                                            onclick="openTolakModal(<?= (int)$p['id_pengguna'] ?>, <?= json_encode($p['nama_lengkap']) ?>)"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold btn-touch">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                        <span>Tolak</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Tabel Riwayat Keputusan Verifikasi -->
<div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-200">
        <h3 class="font-heading font-bold text-base text-[#1E293B]">Riwayat Keputusan Verifikasi</h3>
        <p class="text-xs text-[#64748B]">Daftar petani yang telah disetujui maupun ditolak pada kelompok ini</p>
    </div>

    <?php if (empty($riwayatKeputusan)): ?>
        <div class="p-8 text-center text-sm text-[#64748B]">Belum ada riwayat keputusan verifikasi.</div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F3F4F6] text-xs uppercase text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama Petani</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Tanggal Keputusan</th>
                        <th class="px-5 py-3 font-semibold">Keterangan / Alasan Penolakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($riwayatKeputusan as $rk): ?>
                        <?php $badgeV = info_status_verifikasi((string)$rk['status_verifikasi']); ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#1E293B]"><?= e($rk['nama_lengkap']) ?></div>
                                <div class="text-xs text-[#64748B]"><?= e($rk['no_telepon']) ?></div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= e($badgeV['class']) ?>">
                                    <?= e($badgeV['label']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-[#64748B]"><?= e(format_tanggal_id($rk['tanggal_verifikasi'])) ?></td>
                            <td class="px-5 py-3.5 text-xs text-[#64748B] max-w-md">
                                <?= $rk['status_verifikasi'] === 'ditolak' ? e($rk['alasan_penolakan'] ?: '-') : 'Terverifikasi sesuai arsip ERDKK kelompok.' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tolak Verifikasi -->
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

            <p class="text-sm text-[#64748B]">
                Tuliskan alasan penolakan untuk <strong id="tolakNamaPetani" class="text-[#1E293B]"></strong> agar petani dapat memperbaiki data dan mengajukan ulang.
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
                    <button type="button" onclick="setAlasanCepat('Nomor telepon tidak aktif saat dihubungi untuk konfirmasi berkas.')"
                            class="text-xs px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-[#1E293B]">
                        Nomor tidak aktif
                    </button>
                </div>
            </div>

            <div>
                <label for="tolakAlasanText" class="block text-sm font-semibold text-[#1E293B] mb-1">Alasan Penolakan (Wajib)</label>
                <textarea id="tolakAlasanText" name="alasan_penolakan" rows="3" required
                          placeholder="Tuliskan alasan penolakan secara jelas..."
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
    function openTolakModal(idPetani, namaPetani) {
        document.getElementById('tolakIdPetani').value = idPetani;
        document.getElementById('tolakNamaPetani').textContent = namaPetani;
        document.getElementById('tolakAlasanText').value = '';
        openModal('modalTolakAnggota');
    }
    function setAlasanCepat(teks) {
        document.getElementById('tolakAlasanText').value = teks;
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
