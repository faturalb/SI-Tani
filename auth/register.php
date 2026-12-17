<?php
/**
 * Halaman Pendaftaran Akun Baru (Petani dan Ketua Kelompok Tani).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = current_user($pdo);
if ($activeUser !== null) {
    redirect($activeUser['peran'] === 'ketua_poktan' ? 'ketua/dashboard.php' : 'petani/dashboard.php');
}

// Ambil daftar kelompok tani untuk dropdown Petani
$daftarPoktan = $pdo->query('SELECT id_kelompok, nama_kelompok, alamat_lengkap FROM kelompok_tani ORDER BY nama_kelompok ASC')->fetchAll();

$selectedTab = ($_GET['peran'] ?? 'petani') === 'ketua_poktan' ? 'ketua_poktan' : 'petani';
$formErrors = [];
$oldInput = $_POST ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('auth/register.php');
    }

    $peran = ($_POST['peran_daftar'] ?? 'petani') === 'ketua_poktan' ? 'ketua_poktan' : 'petani';
    $selectedTab = $peran;

    $namaLengkap  = trim((string)($_POST['nama_lengkap'] ?? ''));
    $email        = strtolower(trim((string)($_POST['email'] ?? '')));
    $noTelepon    = trim((string)($_POST['no_telepon'] ?? ''));
    $alamat       = trim((string)($_POST['alamat_lengkap'] ?? ''));
    $password     = (string)($_POST['password'] ?? '');
    $konfirmasi   = (string)($_POST['konfirmasi_password'] ?? '');

    if ($namaLengkap === '') {
        $formErrors[] = 'Nama lengkap wajib diisi.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formErrors[] = 'Alamat email tidak valid.';
    }
    if ($noTelepon === '' || strlen(preg_replace('/\D+/', '', $noTelepon)) < 9) {
        $formErrors[] = 'Nomor telepon atau WhatsApp minimal 9 digit.';
    }
    if ($alamat === '') {
        $formErrors[] = 'Alamat lengkap wajib diisi.';
    }
    if (strlen($password) < 6) {
        $formErrors[] = 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $formErrors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    // Cek duplikasi email
    if (empty($formErrors)) {
        $stmtEmail = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1');
        $stmtEmail->execute([$email]);
        if ($stmtEmail->fetch()) {
            $formErrors[] = 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.';
        }
    }

    if ($peran === 'petani') {
        $idKelompok = (int)($_POST['id_kelompok'] ?? 0);
        if ($idKelompok <= 0) {
            $formErrors[] = 'Silakan pilih Kelompok Tani tujuan.';
        } else {
            $stmtCekPoktan = $pdo->prepare('SELECT id_kelompok FROM kelompok_tani WHERE id_kelompok = ? LIMIT 1');
            $stmtCekPoktan->execute([$idKelompok]);
            if (!$stmtCekPoktan->fetch()) {
                $formErrors[] = 'Kelompok tani yang dipilih tidak ditemukan.';
            }
        }

        if (empty($formErrors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmtInsert = $pdo->prepare("
                INSERT INTO pengguna (
                    nama_lengkap, email, password, no_telepon, peran,
                    id_kelompok, alamat_lengkap, status_verifikasi, tanggal_bergabung
                ) VALUES (?, ?, ?, ?, 'petani', ?, ?, 'menunggu_verifikasi', CURDATE())
            ");
            $stmtInsert->execute([
                $namaLengkap,
                $email,
                $hash,
                $noTelepon,
                $idKelompok,
                $alamat,
            ]);

            set_flash('success', 'Pendaftaran akun petani berhasil! Silakan masuk untuk mulai mencatat lahan dan usaha tani Anda.');
            redirect('auth/login.php');
        }
    } else {
        // Pendaftaran Ketua Kelompok Tani + Kelompok Tani Baru (Wajib Transaksi)
        $namaKelompok   = trim((string)($_POST['nama_kelompok'] ?? ''));
        $tahunBerdiri   = (int)($_POST['tahun_berdiri'] ?? 0);
        $telpSekretariat = trim((string)($_POST['no_telepon_kontak'] ?? ''));

        if ($namaKelompok === '') {
            $formErrors[] = 'Nama kelompok tani wajib diisi.';
        }
        $currentYear = (int)date('Y');
        if ($tahunBerdiri < 1945 || $tahunBerdiri > $currentYear) {
            $formErrors[] = 'Tahun berdiri kelompok tani tidak valid (1945–' . $currentYear . ').';
        }
        if ($telpSekretariat === '') {
            $formErrors[] = 'Nomor telepon kontak sekretariat wajib diisi.';
        }

        if (empty($formErrors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $pdo->beginTransaction();

                // 1. Simpan akun Ketua Poktan dengan id_kelompok = NULL sementara
                $stmtKetua = $pdo->prepare("
                    INSERT INTO pengguna (
                        nama_lengkap, email, password, no_telepon, peran,
                        id_kelompok, alamat_lengkap, status_verifikasi, tanggal_verifikasi, tanggal_bergabung
                    ) VALUES (?, ?, ?, ?, 'ketua_poktan', NULL, ?, 'terverifikasi', CURDATE(), CURDATE())
                ");
                $stmtKetua->execute([
                    $namaLengkap,
                    $email,
                    $hash,
                    $noTelepon,
                    $alamat,
                ]);
                $idKetuaBaru = (int)$pdo->lastInsertId();

                // 2. Simpan Kelompok Tani baru dengan id_ketua = lastInsertId()
                $stmtPoktan = $pdo->prepare('
                    INSERT INTO kelompok_tani (
                        nama_kelompok, id_ketua, no_telepon_kontak, tahun_berdiri, alamat_lengkap
                    ) VALUES (?, ?, ?, ?, ?)
                ');
                $stmtPoktan->execute([
                    $namaKelompok,
                    $idKetuaBaru,
                    $telpSekretariat,
                    $tahunBerdiri,
                    $alamat,
                ]);
                $idPoktanBaru = (int)$pdo->lastInsertId();

                // 3. Hubungkan id_kelompok ke akun Ketua
                $stmtLink = $pdo->prepare('UPDATE pengguna SET id_kelompok = ? WHERE id_pengguna = ?');
                $stmtLink->execute([$idPoktanBaru, $idKetuaBaru]);

                catat_aktivitas(
                    $pdo,
                    $idKetuaBaru,
                    $namaLengkap,
                    'ketua_poktan',
                    'Mendaftarkan Kelompok Tani',
                    $namaKelompok,
                    'Mendaftarkan kelompok tani baru ' . $namaKelompok . ' (berdiri ' . $tahunBerdiri . ').'
                );

                $pdo->commit();

                set_flash('success', 'Pendaftaran Ketua & Kelompok Tani berhasil! Silakan masuk untuk mengelola kelompok Anda.');
                redirect('auth/login.php');
            } catch (Throwable $th) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $formErrors[] = 'Terjadi kesalahan saat menyimpan data pendaftaran. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Daftar Akun Baru — Si-Tani';
$isAuthOrPublic = true;
include __DIR__ . '/../includes/header.php';
?>
<div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl mx-auto">
        <div class="mb-6 text-center">
            <a href="<?= e(base_url('index.php')) ?>" class="inline-flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#ECFDF5] text-[#00A859] flex items-center justify-center border border-emerald-200">
                    <i data-lucide="sprout" class="w-6 h-6"></i>
                </div>
                <div class="text-left">
                    <div class="font-heading font-bold text-xl text-[#1E293B]">Si-Tani</div>
                    <div class="text-xs text-[#64748B]">Pendaftaran Akun Baru</div>
                </div>
            </a>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="font-heading font-bold text-2xl text-[#1E293B]">Buat Akun Si-Tani</h1>
                <p class="text-sm text-[#64748B] mt-1">Pilih jenis akun sesuai peran Anda di kelompok tani.</p>
            </div>

            <!-- Pemilih Peran (Tab) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6" role="tablist" aria-label="Pilihan peran pendaftaran">
                <button type="button"
                        id="tabPetani"
                        onclick="switchRegisterRole('petani')"
                        class="flex items-center gap-3 p-3.5 rounded-xl border text-left transition-colors btn-touch <?= $selectedTab === 'petani' ? 'bg-[#ECFDF5] border-[#00A859] text-[#00A859]' : 'bg-white border-gray-200 text-[#1E293B] hover:bg-gray-50' ?>">
                    <span class="w-10 h-10 rounded-lg bg-white border border-gray-200 flex items-center justify-center shrink-0">
                        <i data-lucide="user" class="w-5 h-5 text-[#00A859]"></i>
                    </span>
                    <div>
                        <div class="font-heading font-bold text-sm">Daftar sebagai Petani</div>
                        <div class="text-xs text-[#64748B]">Gabung ke kelompok tani terdaftar</div>
                    </div>
                </button>

                <button type="button"
                        id="tabKetua"
                        onclick="switchRegisterRole('ketua_poktan')"
                        class="flex items-center gap-3 p-3.5 rounded-xl border text-left transition-colors btn-touch <?= $selectedTab === 'ketua_poktan' ? 'bg-[#ECFDF5] border-[#00A859] text-[#00A859]' : 'bg-white border-gray-200 text-[#1E293B] hover:bg-gray-50' ?>">
                    <span class="w-10 h-10 rounded-lg bg-white border border-gray-200 flex items-center justify-center shrink-0">
                        <i data-lucide="users" class="w-5 h-5 text-[#00A859]"></i>
                    </span>
                    <div>
                        <div class="font-heading font-bold text-sm">Daftar sebagai Ketua Poktan</div>
                        <div class="text-xs text-[#64748B]">Buat profil kelompok tani baru</div>
                    </div>
                </button>
            </div>

            <?php if (!empty($formErrors)): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
                    <div class="font-semibold mb-1">Mohon periksa kembali isian berikut:</div>
                    <ul class="list-disc pl-5 space-y-1">
                        <?php foreach ($formErrors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(base_url('auth/register.php')) ?>" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" id="peranDaftarInput" name="peran_daftar" value="<?= e($selectedTab) ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="regNama" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Nama Lengkap</label>
                        <input type="text" id="regNama" name="nama_lengkap" required
                               value="<?= e($oldInput['nama_lengkap'] ?? '') ?>"
                               placeholder="Contoh: Budi Santoso"
                               class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    </div>
                    <div>
                        <label for="regTelepon" class="block text-sm font-semibold text-[#1E293B] mb-1.5">No. Telepon / WhatsApp</label>
                        <input type="tel" id="regTelepon" name="no_telepon" required
                               value="<?= e($oldInput['no_telepon'] ?? '') ?>"
                               placeholder="Contoh: 081234567890"
                               class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    </div>
                </div>

                <div>
                    <label for="regEmail" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Alamat Email</label>
                    <input type="email" id="regEmail" name="email" required
                           value="<?= e($oldInput['email'] ?? '') ?>"
                           placeholder="contoh: budi@gmail.com"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                </div>

                <!-- Field Khusus Petani -->
                <div id="petaniFields" class="<?= $selectedTab === 'petani' ? '' : 'hidden' ?> space-y-4">
                    <div>
                        <label for="regIdKelompok" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Pilih Kelompok Tani Tujuan</label>
                        <select id="regIdKelompok" name="id_kelompok"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                            <option value="">-- Pilih Kelompok Tani --</option>
                            <?php foreach ($daftarPoktan as $pk): ?>
                                <option value="<?= (int)$pk['id_kelompok'] ?>"
                                    <?= ((int)($oldInput['id_kelompok'] ?? 0) === (int)$pk['id_kelompok']) ? 'selected' : '' ?>>
                                    <?= e($pk['nama_kelompok']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-[#64748B] mt-1">Ketua Poktan akan mencocokkan pendaftaran Anda dengan berkas ERDKK kelompok.</p>
                    </div>
                </div>

                <!-- Field Khusus Ketua Kelompok Tani -->
                <div id="ketuaFields" class="<?= $selectedTab === 'ketua_poktan' ? '' : 'hidden' ?> space-y-4 p-4 rounded-xl bg-[#F3F4F6] border border-gray-200">
                    <div class="text-sm font-heading font-bold text-[#1E293B]">Informasi Kelompok Tani yang Dipimpin</div>
                    <div>
                        <label for="regNamaKelompok" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Nama Kelompok Tani</label>
                        <input type="text" id="regNamaKelompok" name="nama_kelompok"
                               value="<?= e($oldInput['nama_kelompok'] ?? '') ?>"
                               placeholder="Contoh: Poktan Tani Subur Mandiri"
                               class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 bg-white text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="regTahunBerdiri" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Tahun Berdiri</label>
                            <input type="number" id="regTahunBerdiri" name="tahun_berdiri" min="1945" max="<?= date('Y') ?>"
                                   value="<?= e($oldInput['tahun_berdiri'] ?? date('Y')) ?>"
                                   class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 bg-white text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        </div>
                        <div>
                            <label for="regTelpSekretariat" class="block text-sm font-semibold text-[#1E293B] mb-1.5">No. Telepon Sekretariat</label>
                            <input type="tel" id="regTelpSekretariat" name="no_telepon_kontak"
                                   value="<?= e($oldInput['no_telepon_kontak'] ?? '') ?>"
                                   placeholder="Contoh: 081234560000"
                                   class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 bg-white text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="regAlamat" class="block text-sm font-semibold text-[#1E293B] mb-1.5">
                        <span id="labelAlamat"><?= $selectedTab === 'ketua_poktan' ? 'Alamat Sekretariat / Wilayah Kerja Kelompok' : 'Alamat Lengkap (Desa / Kecamatan / Kabupaten)' ?></span>
                    </label>
                    <textarea id="regAlamat" name="alamat_lengkap" rows="2" required
                              placeholder="Contoh: Kp. Sukamaju RT 02/RW 01, Desa Sukamaju, Kec. Megamendung, Kab. Bogor"
                              class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]"><?= e($oldInput['alamat_lengkap'] ?? '') ?></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="regPassword" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <input type="password" id="regPassword" name="password" required minlength="6"
                                   placeholder="Minimal 6 karakter"
                                   class="w-full pl-3.5 pr-12 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                            <button type="button"
                                    onclick="togglePasswordVisibility('regPassword', this)"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B]"
                                    aria-label="Lihat sandi">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label for="regKonfirmasi" class="block text-sm font-semibold text-[#1E293B] mb-1.5">Konfirmasi Kata Sandi</label>
                        <div class="relative">
                            <input type="password" id="regKonfirmasi" name="konfirmasi_password" required minlength="6"
                                   placeholder="Ulangi kata sandi"
                                   class="w-full pl-3.5 pr-12 py-2.5 rounded-lg border border-gray-300 text-base text-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#00A859]/30 focus:border-[#00A859]">
                            <button type="button"
                                    onclick="togglePasswordVisibility('regKonfirmasi', this)"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B]"
                                    aria-label="Lihat konfirmasi sandi">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-base font-semibold transition-colors btn-touch">
                    <i data-lucide="user-plus" class="w-5 h-5"></i>
                    <span>Daftarkan Akun</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-200 text-center text-sm text-[#64748B]">
                Sudah punya akun Si-Tani?
                <a href="<?= e(base_url('auth/login.php')) ?>" class="font-semibold text-[#00A859] hover:text-[#008F4C]">
                    Masuk di sini
                </a>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<script>
    function switchRegisterRole(role) {
        var inputRole = document.getElementById('peranDaftarInput');
        var petaniFields = document.getElementById('petaniFields');
        var ketuaFields = document.getElementById('ketuaFields');
        var tabPetani = document.getElementById('tabPetani');
        var tabKetua = document.getElementById('tabKetua');
        var labelAlamat = document.getElementById('labelAlamat');

        var regIdKelompok = document.getElementById('regIdKelompok');
        var regNamaKelompok = document.getElementById('regNamaKelompok');
        var regTahunBerdiri = document.getElementById('regTahunBerdiri');
        var regTelpSekretariat = document.getElementById('regTelpSekretariat');

        inputRole.value = role;

        if (role === 'ketua_poktan') {
            petaniFields.classList.add('hidden');
            ketuaFields.classList.remove('hidden');
            tabKetua.className = 'flex items-center gap-3 p-3.5 rounded-xl border text-left transition-colors btn-touch bg-[#ECFDF5] border-[#00A859] text-[#00A859]';
            tabPetani.className = 'flex items-center gap-3 p-3.5 rounded-xl border text-left transition-colors btn-touch bg-white border-gray-200 text-[#1E293B] hover:bg-gray-50';
            labelAlamat.textContent = 'Alamat Sekretariat / Wilayah Kerja Kelompok';
            if (regIdKelompok) regIdKelompok.required = false;
            if (regNamaKelompok) regNamaKelompok.required = true;
            if (regTahunBerdiri) regTahunBerdiri.required = true;
            if (regTelpSekretariat) regTelpSekretariat.required = true;
        } else {
            ketuaFields.classList.add('hidden');
            petaniFields.classList.remove('hidden');
            tabPetani.className = 'flex items-center gap-3 p-3.5 rounded-xl border text-left transition-colors btn-touch bg-[#ECFDF5] border-[#00A859] text-[#00A859]';
            tabKetua.className = 'flex items-center gap-3 p-3.5 rounded-xl border text-left transition-colors btn-touch bg-white border-gray-200 text-[#1E293B] hover:bg-gray-50';
            labelAlamat.textContent = 'Alamat Lengkap (Desa / Kecamatan / Kabupaten)';
            if (regIdKelompok) regIdKelompok.required = true;
            if (regNamaKelompok) regNamaKelompok.required = false;
            if (regTahunBerdiri) regTahunBerdiri.required = false;
            if (regTelpSekretariat) regTelpSekretariat.required = false;
        }
    }

    switchRegisterRole(<?= json_encode($selectedTab) ?>);

    if (window.lucide) {
        lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
    }
</script>
</body>
</html>
