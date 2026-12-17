<?php
/**
 * Profil Petani, Status Verifikasi, Pengajuan Ulang & Riwayat Aktivitas Pribadi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'petani');
$idPetani = (int)$activeUser['id_pengguna'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('petani/profil.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profil' || $action === 'ajukan_ulang') {
        $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $noTelepon   = trim((string)($_POST['no_telepon'] ?? ''));
        $alamat      = trim((string)($_POST['alamat_lengkap'] ?? ''));

        if ($namaLengkap === '' || $noTelepon === '' || $alamat === '') {
            set_flash('error', 'Nama lengkap, nomor telepon, dan alamat wajib diisi.');
            redirect('petani/profil.php');
        }

        if ($action === 'ajukan_ulang' && $activeUser['status_verifikasi'] === 'ditolak') {
            $stmt = $pdo->prepare("
                UPDATE pengguna
                SET nama_lengkap = ?, no_telepon = ?, alamat_lengkap = ?,
                    status_verifikasi = 'menunggu_verifikasi', alasan_penolakan = NULL
                WHERE id_pengguna = ?
            ");
            $stmt->execute([$namaLengkap, $noTelepon, $alamat, $idPetani]);

            catat_aktivitas(
                $pdo,
                $idPetani,
                $namaLengkap,
                'petani',
                'Mengajukan Ulang Verifikasi',
                (string)($activeUser['nama_kelompok'] ?? 'Kelompok Tani'),
                'Memperbarui biodata dan mengajukan ulang verifikasi keanggotaan.'
            );

            set_flash('success', 'Data profil diperbarui dan permohonan verifikasi keanggotaan berhasil diajukan ulang.');
        } else {
            $stmt = $pdo->prepare('
                UPDATE pengguna
                SET nama_lengkap = ?, no_telepon = ?, alamat_lengkap = ?
                WHERE id_pengguna = ?
            ');
            $stmt->execute([$namaLengkap, $noTelepon, $alamat, $idPetani]);

            catat_aktivitas(
                $pdo,
                $idPetani,
                $namaLengkap,
                'petani',
                'Memperbarui Profil',
                $namaLengkap,
                'Memperbarui informasi biodata pribadi.'
            );

            set_flash('success', 'Biodata profil berhasil diperbarui.');
        }

        redirect('petani/profil.php');
    }

    if ($action === 'ubah_password') {
        $sandiLama  = (string)($_POST['password_lama'] ?? '');
        $sandiBaru  = (string)($_POST['password_baru'] ?? '');
        $konfirmasi = (string)($_POST['konfirmasi_password'] ?? '');

        if (!password_verify($sandiLama, (string)$activeUser['password'])) {
            set_flash('error', 'Kata sandi saat ini tidak sesuai.');
            redirect('petani/profil.php');
        }
        if (strlen($sandiBaru) < 6) {
            set_flash('error', 'Kata sandi baru minimal 6 karakter.');
            redirect('petani/profil.php');
        }
        if ($sandiBaru !== $konfirmasi) {
            set_flash('error', 'Konfirmasi kata sandi baru tidak cocok.');
            redirect('petani/profil.php');
        }

        $hashBaru = password_hash($sandiBaru, PASSWORD_DEFAULT);
        $stmtPwd = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ?');
        $stmtPwd->execute([$hashBaru, $idPetani]);

        catat_aktivitas(
            $pdo,
            $idPetani,
            (string)$activeUser['nama_lengkap'],
            'petani',
            'Mengubah Kata Sandi',
            (string)$activeUser['nama_lengkap'],
            'Mengubah kata sandi akun secara mandiri.'
        );

        set_flash('success', 'Kata sandi berhasil diperbarui.');
        redirect('petani/profil.php');
    }
}

// Ambil riwayat aktivitas pribadi petani
$stmtRiwayat = $pdo->prepare('
    SELECT * FROM riwayat_aktivitas
    WHERE id_pelaku = ?
    ORDER BY waktu_aktivitas DESC, id_riwayat DESC
    LIMIT 30
');
$stmtRiwayat->execute([$idPetani]);
$riwayatPribadi = $stmtRiwayat->fetchAll();

$statusBadge = info_status_verifikasi((string)$activeUser['status_verifikasi']);
$pageTitle = 'Profil & Riwayat — Si-Tani';
$headerTitle = 'Profil & Riwayat';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Profil Petani &amp; Status Keanggotaan</h2>
    <p class="text-sm text-[#64748B] mt-0.5">Kelola biodata pribadi, kata sandi, status verifikasi kelompok, dan riwayat aktivitas Anda.</p>
</div>

<!-- Kartu Status Keanggotaan -->
<div id="ajukan-ulang" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-200">
        <div>
            <div class="text-xs text-[#64748B]">Kelompok Tani</div>
            <div class="font-heading font-bold text-lg text-[#1E293B]"><?= e($activeUser['nama_kelompok'] ?? '-') ?></div>
            <div class="text-xs text-[#64748B] mt-0.5">Bergabung sejak <?= e(format_tanggal_id($activeUser['tanggal_bergabung'])) ?></div>
        </div>
        <span class="inline-flex items-center gap-2 self-start px-3 py-1.5 rounded-full text-xs font-semibold <?= e($statusBadge['class']) ?>">
            <span class="w-2 h-2 rounded-full <?= e($statusBadge['dot']) ?>"></span>
            <span><?= e($statusBadge['label']) ?></span>
        </span>
    </div>

    <?php if ($activeUser['status_verifikasi'] === 'ditolak'): ?>
        <div class="mt-4 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-900">
            <div class="font-heading font-bold">Permohonan Keanggotaan Ditolak</div>
            <p class="mt-1 text-red-800">
                <strong>Alasan:</strong> <?= e($activeUser['alasan_penolakan'] ?: '-') ?>
            </p>
            <p class="mt-2 text-xs text-red-700">
                Perbaiki biodata Anda pada formulir di bawah ini, lalu klik tombol <strong>Perbaiki Data &amp; Ajukan Ulang</strong>.
            </p>
        </div>
    <?php elseif ($activeUser['status_verifikasi'] === 'menunggu_verifikasi'): ?>
        <p class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">
            Ketua Poktan sedang memeriksa kecocokan data Anda dengan arsip fisik ERDKK kelompok.
        </p>
    <?php elseif ($activeUser['status_verifikasi'] === 'terverifikasi'): ?>
        <p class="mt-4 text-sm text-emerald-800 bg-[#ECFDF5] border border-emerald-200 rounded-lg p-3">
            Keanggotaan Anda telah disetujui pada <?= e(format_tanggal_id($activeUser['tanggal_verifikasi'] ?? null)) ?>. Seluruh catatan panen Anda otomatis terhitung dalam rekap kelompok.
        </p>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Form Edit Profil / Ajukan Ulang -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <h3 class="font-heading font-bold text-base text-[#1E293B] mb-4">Biodata Petani</h3>
        <form method="POST" action="<?= e(base_url('petani/profil.php')) ?>" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $activeUser['status_verifikasi'] === 'ditolak' ? 'ajukan_ulang' : 'update_profil' ?>">

            <div>
                <label for="profEmail" class="block text-sm font-semibold text-[#1E293B] mb-1">Email Akun</label>
                <input type="email" id="profEmail" value="<?= e($activeUser['email']) ?>" disabled
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-200 bg-gray-100 text-sm text-[#64748B]">
            </div>

            <div>
                <label for="profNama" class="block text-sm font-semibold text-[#1E293B] mb-1">Nama Lengkap</label>
                <input type="text" id="profNama" name="nama_lengkap" required value="<?= e($activeUser['nama_lengkap']) ?>"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div>
                <label for="profTelp" class="block text-sm font-semibold text-[#1E293B] mb-1">Nomor Telepon / WhatsApp</label>
                <input type="tel" id="profTelp" name="no_telepon" required value="<?= e($activeUser['no_telepon']) ?>"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div>
                <label for="profAlamat" class="block text-sm font-semibold text-[#1E293B] mb-1">Alamat Lengkap</label>
                <textarea id="profAlamat" name="alamat_lengkap" rows="2" required
                          class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]"><?= e($activeUser['alamat_lengkap']) ?></textarea>
            </div>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg <?= $activeUser['status_verifikasi'] === 'ditolak' ? 'bg-red-600 hover:bg-red-700' : 'bg-[#00A859] hover:bg-[#008F4C]' ?> text-white text-sm font-semibold btn-touch">
                <i data-lucide="<?= $activeUser['status_verifikasi'] === 'ditolak' ? 'refresh-cw' : 'save' ?>" class="w-4 h-4"></i>
                <span><?= $activeUser['status_verifikasi'] === 'ditolak' ? 'Perbaiki Data & Ajukan Ulang' : 'Simpan Perubahan Profil' ?></span>
            </button>
        </form>
    </div>

    <!-- Form Ubah Kata Sandi -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <h3 class="font-heading font-bold text-base text-[#1E293B] mb-4">Ubah Kata Sandi</h3>
        <form method="POST" action="<?= e(base_url('petani/profil.php')) ?>" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ubah_password">

            <div>
                <label for="pwdLama" class="block text-sm font-semibold text-[#1E293B] mb-1">Kata Sandi Saat Ini</label>
                <input type="password" id="pwdLama" name="password_lama" required
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div>
                <label for="pwdBaru" class="block text-sm font-semibold text-[#1E293B] mb-1">Kata Sandi Baru</label>
                <input type="password" id="pwdBaru" name="password_baru" required minlength="6"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div>
                <label for="pwdKonfirmasi" class="block text-sm font-semibold text-[#1E293B] mb-1">Konfirmasi Kata Sandi Baru</label>
                <input type="password" id="pwdKonfirmasi" name="konfirmasi_password" required minlength="6"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-[#1E293B] text-sm font-semibold btn-touch">
                <i data-lucide="key-round" class="w-4 h-4 text-[#00A859]"></i>
                <span>Perbarui Kata Sandi</span>
            </button>
        </form>
    </div>
</div>

<!-- Riwayat Aktivitas Pribadi -->
<div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-200">
        <h3 class="font-heading font-bold text-base text-[#1E293B]">Riwayat Aktivitas Pribadi</h3>
        <p class="text-xs text-[#64748B]">Catatan kronologis aktivitas pencatatan Anda di Si-Tani</p>
    </div>
    <?php if (empty($riwayatPribadi)): ?>
        <div class="p-6 text-center text-sm text-[#64748B]">Belum ada riwayat aktivitas tercatat.</div>
    <?php else: ?>
        <div class="divide-y divide-gray-200">
            <?php foreach ($riwayatPribadi as $riw): ?>
                <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold text-[#1E293B]">
                            <?= e($riw['aksi']) ?> — <span class="text-[#00A859]"><?= e($riw['target_aksi']) ?></span>
                        </div>
                        <div class="text-xs text-[#64748B] mt-0.5"><?= e($riw['detail_aktivitas']) ?></div>
                    </div>
                    <div class="text-xs text-[#64748B] shrink-0">
                        <?= e(format_tanggal_id($riw['waktu_aktivitas'], true)) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
