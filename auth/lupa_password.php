<?php
/**
 * Pemulihan Kata Sandi Mandiri Si-Tani.
 * Memverifikasi kecocokan Email dan Nomor Telepon terdaftar di tabel pengguna.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = current_user($pdo);
if ($activeUser !== null) {
    redirect($activeUser['peran'] === 'ketua_poktan' ? 'ketua/dashboard.php' : 'petani/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('auth/lupa_password.php');
    }

    $email       = strtolower(trim((string)($_POST['email'] ?? '')));
    $noTelepon   = trim((string)($_POST['no_telepon'] ?? ''));
    $sandiBaru   = (string)($_POST['password_baru'] ?? '');
    $konfirmasi  = (string)($_POST['konfirmasi_password'] ?? '');

    if ($email === '' || $noTelepon === '' || $sandiBaru === '') {
        set_flash('error', 'Seluruh kolom wajib diisi.');
        redirect('auth/lupa_password.php');
    }
    if (strlen($sandiBaru) < 6) {
        set_flash('error', 'Kata sandi baru minimal 6 karakter.');
        redirect('auth/lupa_password.php');
    }
    if ($sandiBaru !== $konfirmasi) {
        set_flash('error', 'Konfirmasi kata sandi baru tidak cocok.');
        redirect('auth/lupa_password.php');
    }

    // Normalisasi digit telepon untuk toleransi spasi atau tanda hubung
    $inputDigits = preg_replace('/\D+/', '', $noTelepon);
    $stmt = $pdo->prepare('SELECT id_pengguna, nama_lengkap, peran, no_telepon FROM pengguna WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $dbDigits = $user ? preg_replace('/\D+/', '', (string)$user['no_telepon']) : '';
    if (!$user || $inputDigits === '' || $inputDigits !== $dbDigits) {
        set_flash('error', 'Kombinasi Email dan Nomor Telepon tidak ditemukan atau tidak sesuai.');
        redirect('auth/lupa_password.php');
    }

    $hash = password_hash($sandiBaru, PASSWORD_DEFAULT);
    $stmtUpdate = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ?');
    $stmtUpdate->execute([$hash, (int)$user['id_pengguna']]);

    catat_aktivitas(
        $pdo,
        (int)$user['id_pengguna'],
        (string)$user['nama_lengkap'],
        (string)$user['peran'],
        'Memulihkan Kata Sandi',
        (string)$user['nama_lengkap'],
        'Melakukan pemulihan kata sandi mandiri melalui kecocokan email dan nomor telepon.'
    );

    set_flash('success', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    redirect('auth/login.php');
}

$pageTitle = 'Lupa Kata Sandi — Si-Tani';
$isAuthOrPublic = true;
$flash = get_flash();
include __DIR__ . '/../includes/header.php';
?>
<div class="min-h-screen flex flex-col justify-center py-8 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md mb-6">
        <a href="<?= e(base_url('index.php')) ?>" class="flex items-center justify-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center border border-emerald-200">
                <i data-lucide="sprout" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="font-heading font-bold text-xl text-[#1E293B]">Si-Tani</div>
                <div class="text-xs text-[#64748B]">Pemulihan Kata Sandi</div>
            </div>
        </a>
    </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="font-heading font-bold text-2xl text-[#1E293B]">Atur Ulang Kata Sandi</h1>
                <p class="text-sm text-[#64748B] mt-1">Masukkan Email dan Nomor Telepon yang terdaftar pada akun Anda untuk membuat kata sandi baru.</p>
            </div>

            <?php if ($flash !== null): ?>
                <div class="mb-5 p-3.5 rounded-lg border text-sm <?= $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(base_url('auth/lupa_password.php')) ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="resetEmail" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Alamat Email Terdaftar</label>
                    <input type="email" id="resetEmail" name="email" required
                           placeholder="contoh: petani@sitani.id"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>

                <div>
                    <label for="resetTelepon" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Nomor Telepon Terdaftar</label>
                    <input type="tel" id="resetTelepon" name="no_telepon" required
                           placeholder="contoh: 081234567802"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>

                <div>
                    <label for="resetSandiBaru" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Kata Sandi Baru</label>
                    <div class="relative">
                        <input type="password" id="resetSandiBaru" name="password_baru" required minlength="6"
                               placeholder="Minimal 6 karakter"
                               class="w-full pl-3.5 pr-12 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        <button type="button"
                                onclick="togglePasswordVisibility('resetSandiBaru', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B]"
                                aria-label="Lihat kata sandi baru">
                            <i data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="resetKonfirmasi" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="resetKonfirmasi" name="konfirmasi_password" required minlength="6"
                           placeholder="Ulangi kata sandi baru"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-base font-semibold transition-colors btn-touch">
                    <i data-lucide="key-round" class="w-5 h-5"></i>
                    <span>Simpan Kata Sandi Baru</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-200 flex items-center justify-between text-sm">
                <a href="<?= e(base_url('auth/login.php')) ?>" class="inline-flex items-center gap-1.5 font-semibold text-[#00A859] hover:text-[#008F4C]">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Halaman Masuk</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<script>
    if (window.lucide) {
        lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
    }
</script>
</body>
</html>
