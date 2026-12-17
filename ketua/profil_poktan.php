<?php
/**
 * Pengaturan Informasi Sekretariat Kelompok Tani — Si-Tani.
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
        redirect('ketua/profil_poktan.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_poktan') {
        $namaPoktan  = trim((string)($_POST['nama_kelompok'] ?? ''));
        $tahun       = (int)($_POST['tahun_berdiri'] ?? 0);
        $telpKontak  = trim((string)($_POST['no_telepon_kontak'] ?? ''));
        $alamat      = trim((string)($_POST['alamat_lengkap'] ?? ''));

        $tahunMaks = (int)date('Y');
        if ($namaPoktan === '' || $telpKontak === '' || $alamat === '' || $tahun < 1945 || $tahun > $tahunMaks) {
            set_flash('error', 'Seluruh data kelompok tani wajib diisi dengan tahun berdiri yang valid.');
            redirect('ketua/profil_poktan.php');
        }

        $stmt = $pdo->prepare('
            UPDATE kelompok_tani
            SET nama_kelompok = ?, tahun_berdiri = ?, no_telepon_kontak = ?, alamat_lengkap = ?
            WHERE id_kelompok = ?
        ');
        $stmt->execute([$namaPoktan, $tahun, $telpKontak, $alamat, $idKelompok]);

        catat_aktivitas(
            $pdo,
            $idKetua,
            (string)$activeUser['nama_lengkap'],
            'ketua_poktan',
            'Memperbarui Profil Poktan',
            $namaPoktan,
            'Memperbarui informasi sekretariat kelompok tani ' . $namaPoktan . '.'
        );

        set_flash('success', 'Informasi sekretariat kelompok tani berhasil diperbarui.');
        redirect('ketua/profil_poktan.php');
    }

    if ($action === 'ubah_password_ketua') {
        $sandiLama  = (string)($_POST['password_lama'] ?? '');
        $sandiBaru  = (string)($_POST['password_baru'] ?? '');
        $konfirmasi = (string)($_POST['konfirmasi_password'] ?? '');

        if (!password_verify($sandiLama, (string)$activeUser['password'])) {
            set_flash('error', 'Kata sandi saat ini tidak sesuai.');
            redirect('ketua/profil_poktan.php');
        }
        if (strlen($sandiBaru) < 6 || $sandiBaru !== $konfirmasi) {
            set_flash('error', 'Kata sandi baru minimal 6 karakter dan harus cocok dengan konfirmasi.');
            redirect('ketua/profil_poktan.php');
        }

        $hash = password_hash($sandiBaru, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ?')->execute([$hash, $idKetua]);

        set_flash('success', 'Kata sandi akun Ketua berhasil diperbarui.');
        redirect('ketua/profil_poktan.php');
    }
}

$pageTitle = 'Profil Kelompok — Si-Tani';
$headerTitle = 'Profil Kelompok Tani';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="mb-6">
    <h2 class="font-heading font-bold text-xl sm:text-2xl text-[#1E293B]">Pengaturan Sekretariat Kelompok Tani</h2>
    <p class="text-sm text-[#64748B] mt-0.5">Informasi ini ditampilkan pada kop dokumen Cetak Laporan Resmi kelompok tani.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Form Informasi Poktan -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 shadow-sm">
        <h3 class="font-heading font-bold text-base text-[#1E293B] mb-4">Identitas &amp; Sekretariat Kelompok</h3>
        <form method="POST" action="<?= e(base_url('ketua/profil_poktan.php')) ?>" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_poktan">

            <div>
                <label for="poktanNama" class="block text-sm font-semibold text-[#1E293B] mb-1">Nama Kelompok Tani</label>
                <input type="text" id="poktanNama" name="nama_kelompok" required
                       value="<?= e($activeUser['nama_kelompok'] ?? '') ?>"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="poktanTahun" class="block text-sm font-semibold text-[#1E293B] mb-1">Tahun Berdiri</label>
                    <input type="number" id="poktanTahun" name="tahun_berdiri" min="1945" max="<?= date('Y') ?>" required
                           value="<?= e($activeUser['tahun_berdiri_poktan'] ?? date('Y')) ?>"
                           class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
                <div>
                    <label for="poktanTelp" class="block text-sm font-semibold text-[#1E293B] mb-1">Nomor Telepon Sekretariat</label>
                    <input type="tel" id="poktanTelp" name="no_telepon_kontak" required
                           value="<?= e($activeUser['telp_poktan'] ?? '') ?>"
                           class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>
            </div>

            <div>
                <label for="poktanAlamat" class="block text-sm font-semibold text-[#1E293B] mb-1">Alamat Lengkap Sekretariat</label>
                <textarea id="poktanAlamat" name="alamat_lengkap" rows="3" required
                          class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]"><?= e($activeUser['alamat_poktan'] ?? '') ?></textarea>
            </div>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold btn-touch">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Profil Kelompok</span>
            </button>
        </form>
    </div>

    <!-- Informasi Akun Ketua & Ubah Sandi -->
    <div class="space-y-6">
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <h3 class="font-heading font-bold text-base text-[#1E293B] mb-3">Akun Ketua Pengelola</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between py-1.5 border-b border-gray-100">
                    <span class="text-[#64748B]">Nama Ketua</span>
                    <strong class="text-[#1E293B]"><?= e($activeUser['nama_lengkap']) ?></strong>
                </div>
                <div class="flex justify-between py-1.5 border-b border-gray-100">
                    <span class="text-[#64748B]">Email</span>
                    <strong class="text-[#1E293B]"><?= e($activeUser['email']) ?></strong>
                </div>
                <div class="flex justify-between py-1.5">
                    <span class="text-[#64748B]">No. Telepon</span>
                    <strong class="text-[#1E293B]"><?= e($activeUser['no_telepon']) ?></strong>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <h3 class="font-heading font-bold text-base text-[#1E293B] mb-4">Ubah Kata Sandi Ketua</h3>
            <form method="POST" action="<?= e(base_url('ketua/profil_poktan.php')) ?>" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="ubah_password_ketua">

                <div>
                    <label for="ketuaPwdLama" class="block text-xs font-semibold text-[#1E293B] mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" id="ketuaPwdLama" name="password_lama" required
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm">
                </div>
                <div>
                    <label for="ketuaPwdBaru" class="block text-xs font-semibold text-[#1E293B] mb-1">Kata Sandi Baru</label>
                    <input type="password" id="ketuaPwdBaru" name="password_baru" required minlength="6"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm">
                </div>
                <div>
                    <label for="ketuaPwdKonf" class="block text-xs font-semibold text-[#1E293B] mb-1">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="ketuaPwdKonf" name="konfirmasi_password" required minlength="6"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm">
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm font-semibold text-[#1E293B] btn-touch">
                    <i data-lucide="key-round" class="w-4 h-4 text-[#00A859]"></i>
                    <span>Perbarui Kata Sandi</span>
                </button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
