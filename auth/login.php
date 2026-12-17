<?php
/**
 * Halaman Masuk Akun (Login) Si-Tani.
 * Mendukung autentikasi berbasis PDO + password_verify(), PRG, serta panel uji coba lokal.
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
        set_flash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
        redirect('auth/login.php');
    }

    $action = (string)($_POST['action'] ?? 'login');

    // Reset sandi seluruh akun uji coba ke 'password123'
    if ($action === 'reset_demo_passwords') {
        $demoEmails = ['ketua@sitani.id', 'petani@sitani.id', 'siti@sitani.id', 'dedi@sitani.id'];
        $newHash = password_hash('password123', PASSWORD_DEFAULT);
        $placeholders = implode(',', array_fill(0, count($demoEmails), '?'));
        $stmtReset = $pdo->prepare("UPDATE pengguna SET password = ? WHERE email IN ({$placeholders})");
        $stmtReset->execute(array_merge([$newHash], $demoEmails));

        set_flash('success', 'Kata sandi seluruh akun uji coba berhasil disetel ulang menjadi password123.');
        redirect('auth/login.php');
    }

    // Proses Login Standar
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        set_flash('error', 'Email dan kata sandi wajib diisi.');
        redirect('auth/login.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password'])) {
        set_flash('error', 'Email atau kata sandi tidak sesuai. Silakan periksa kembali.');
        redirect('auth/login.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id_pengguna'];
    $_SESSION['peran']   = (string)$user['peran'];

    set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '.');
    redirect($user['peran'] === 'ketua_poktan' ? 'ketua/dashboard.php' : 'petani/dashboard.php');
}

$pageTitle = 'Masuk Akun — Si-Tani';
$isAuthOrPublic = true;
$flash = get_flash();

include __DIR__ . '/../includes/header.php';
?>
<?php if ($flash !== null): ?>
    <div id="serverFlashData"
         data-type="<?= e($flash['type']) ?>"
         data-message="<?= e($flash['message']) ?>"
         class="hidden"></div>
<?php endif; ?>

<div class="min-h-screen flex flex-col justify-center py-8 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md mb-6">
        <a href="<?= e(base_url('index.php')) ?>" class="flex items-center justify-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center border border-emerald-200">
                <i data-lucide="sprout" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="font-heading font-bold text-xl text-[#1E293B]">Si-Tani</div>
                <div class="text-xs text-[#64748B]">Sistem Informasi Pertanian Terpadu</div>
            </div>
        </a>
    </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md space-y-5">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="font-heading font-bold text-2xl text-[#1E293B]">Masuk ke Akun</h1>
                <p class="text-sm text-[#64748B] mt-1">Gunakan email dan kata sandi yang sudah terdaftar.</p>
            </div>

            <?php if ($flash !== null): ?>
                <?php
                    $alertClass = match ($flash['type']) {
                        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
                        default   => 'bg-red-50 border-red-200 text-red-800',
                    };
                ?>
                <div class="mb-5 p-3.5 rounded-lg border text-sm <?= $alertClass ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(base_url('auth/login.php')) ?>" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">

                <div>
                    <label for="loginEmail" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Alamat Email</label>
                    <input type="email"
                           id="loginEmail"
                           name="email"
                           required
                           autocomplete="email"
                           placeholder="contoh: petani@sitani.id"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="loginPassword" class="block text-sm font-semibold text-[#1E293B]">Kata Sandi</label>
                        <a href="<?= e(base_url('auth/lupa_password.php')) ?>" class="text-xs font-semibold text-[#00A859] hover:text-[#008F4C]">
                            Lupa kata sandi?
                        </a>
                    </div>
                    <div class="relative">
                        <input type="password"
                               id="loginPassword"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="w-full pl-3.5 pr-12 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        <button type="button"
                                onclick="togglePasswordVisibility('loginPassword', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B] hover:text-[#1E293B]"
                                aria-label="Tampilkan atau sembunyikan kata sandi">
                            <i data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-base font-semibold transition-colors btn-touch">
                    <i data-lucide="log-in" class="w-5 h-5"></i>
                    <span>Masuk Sekarang</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-200 text-center text-sm text-[#64748B]">
                Belum memiliki akun?
                <a href="<?= e(base_url('auth/register.php')) ?>" class="font-semibold text-[#00A859] hover:text-[#008F4C]">
                    Daftar Akun Baru
                </a>
            </div>
        </div>

        <!-- Panel Akun Uji Coba Lokal -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
            <div class="flex items-center gap-2.5 mb-2">
                <div class="w-9 h-9 rounded-lg bg-[#ECFDF5] text-[#00A859] flex items-center justify-center shrink-0">
                    <i data-lucide="key-round" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="font-heading font-bold text-sm text-[#1E293B]">Akun Uji Coba Lokal</h2>
                    <p class="text-xs text-[#64748B]">Klik tombol untuk mengisi email dan sandi (<code class="bg-gray-100 px-1 rounded">password123</code>), lalu tekan Masuk.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-3">
                <button type="button"
                        onclick="fillDemoLogin('ketua@sitani.id', 'password123')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-[#ECFDF5] hover:border-[#00A859]/40 text-left text-xs font-semibold text-[#1E293B] transition-colors btn-touch">
                    <i data-lucide="shield" class="w-4 h-4 text-[#00A859] shrink-0"></i>
                    <span>Ketua Poktan (Joko)</span>
                </button>
                <button type="button"
                        onclick="fillDemoLogin('petani@sitani.id', 'password123')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-[#ECFDF5] hover:border-[#00A859]/40 text-left text-xs font-semibold text-[#1E293B] transition-colors btn-touch">
                    <i data-lucide="user-check" class="w-4 h-4 text-[#00A859] shrink-0"></i>
                    <span>Petani Terverifikasi (Suparman)</span>
                </button>
                <button type="button"
                        onclick="fillDemoLogin('siti@sitani.id', 'password123')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-amber-50 hover:border-amber-300 text-left text-xs font-semibold text-[#1E293B] transition-colors btn-touch">
                    <i data-lucide="clock" class="w-4 h-4 text-amber-600 shrink-0"></i>
                    <span>Petani Menunggu (Siti)</span>
                </button>
                <button type="button"
                        onclick="fillDemoLogin('dedi@sitani.id', 'password123')"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-red-50 hover:border-red-300 text-left text-xs font-semibold text-[#1E293B] transition-colors btn-touch">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-red-600 shrink-0"></i>
                    <span>Petani Ditolak (Dedi)</span>
                </button>
            </div>

            <form method="POST" action="<?= e(base_url('auth/login.php')) ?>" class="mt-3 pt-3 border-t border-gray-200">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_demo_passwords">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-xs font-semibold text-[#64748B] hover:text-[#1E293B] transition-colors btn-touch">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Reset Sandi Demo ke password123</span>
                </button>
            </form>
        </div>

        <div class="text-center">
            <a href="<?= e(base_url('index.php')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748B] hover:text-[#1E293B]">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Halaman Depan</span>
            </a>
        </div>
    </div>
</div>

<div id="toastContainer" class="fixed top-4 right-4 z-[60] space-y-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<script>
    function fillDemoLogin(email, pass) {
        var emailEl = document.getElementById('loginEmail');
        var passEl = document.getElementById('loginPassword');
        if (emailEl && passEl) {
            emailEl.value = email;
            passEl.value = pass;
            emailEl.focus();
            showToast('info', 'Kredensial ' + email + ' telah diisikan. Silakan tekan Masuk Sekarang.');
        }
    }
    if (window.lucide) {
        lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
    }
</script>
</body>
</html>
