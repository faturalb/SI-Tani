<?php
/**
 * Fungsi inti, deteksi BASE_URL dinamis, helper keamanan, format lokal Indonesia,
 * flash message PRG, dan middleware otorisasi peran Si-Tani.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

date_default_timezone_set('Asia/Jakarta');

/**
 * Menghitung BASE_URL secara dinamis agar seluruh tautan & aset aman dari 404
 * baik diakses dari root maupun subfolder (auth/, petani/, ketua/, api/).
 */
if (!defined('BASE_URL')) {
    $detectedBase = '';
    $rootDir = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath((string)$_SERVER['DOCUMENT_ROOT']) ?: (string)$_SERVER['DOCUMENT_ROOT']) : '';

    if ($docRoot !== '' && strpos($rootDir, $docRoot) === 0) {
        $detectedBase = rtrim(substr($rootDir, strlen($docRoot)), '/');
    } else {
        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = rtrim(dirname($scriptName), '/');
        foreach (['/auth', '/petani', '/ketua', '/api'] as $sub) {
            if ($scriptDir !== '' && substr($scriptDir, -strlen($sub)) === $sub) {
                $scriptDir = substr($scriptDir, 0, -strlen($sub));
                break;
            }
        }
        $detectedBase = ($scriptDir === '/' || $scriptDir === '.') ? '' : $scriptDir;
    }

    define('BASE_URL', $detectedBase);
}

/**
 * Menghasilkan URL lengkap berdasarkan BASE_URL dinamis.
 */
function base_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $clean;
}

/**
 * Redirect aman menggunakan BASE_URL lalu menghentikan eksekusi skrip.
 */
function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

/**
 * Sanitasi output HTML untuk mencegah XSS.
 */
function e(mixed $str): string
{
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Menyimpan pesan flash untuk pola Post-Redirect-Get (PRG).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil sekaligus menghapus pesan flash dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Token CSRF sederhana berbasis session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = (string)($_POST['csrf_token'] ?? '');
    return isset($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $token);
}

/**
 * Format tanggal Indonesia (misal: 22 April 2026).
 */
function format_tanggal_id(?string $date, bool $withTime = false): string
{
    if ($date === null || trim($date) === '' || $date === '0000-00-00') {
        return '-';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return e($date);
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $hari = (int)date('j', $timestamp);
    $idxBulan = (int)date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    $hasil = $hari . ' ' . ($bulan[$idxBulan] ?? '') . ' ' . $tahun;

    if ($withTime) {
        $hasil .= ', ' . date('H:i', $timestamp) . ' WIB';
    }

    return $hasil;
}

/**
 * Format angka standar Indonesia.
 */
function format_angka(float|int|string|null $angka, int $desimal = 0): string
{
    $nilai = (float)($angka ?? 0);
    return number_format($nilai, $desimal, ',', '.');
}

/**
 * Format angka cerdas: menghilangkan ,00 jika bilangan bulat, menampilkan desimal jika ada pecahan.
 */
function format_angka_rapih(float|int|string|null $angka, int $maxDesimal = 2): string
{
    $nilai = round((float)($angka ?? 0), $maxDesimal);
    if (abs($nilai - round($nilai)) < 0.00001) {
        return number_format($nilai, 0, ',', '.');
    }
    $formatted = number_format($nilai, $maxDesimal, ',', '.');
    return rtrim(rtrim($formatted, '0'), ',');
}

/**
 * Format luas lahan dari m² sekaligus menampilkan ekuivalen Hektar (Ha).
 */
function format_luas(float|int|string|null $luasM2): string
{
    $m2 = (float)($luasM2 ?? 0);
    $ha = $m2 / 10000;
    return format_angka_rapih($m2) . ' m² (' . format_angka($ha, 2) . ' Ha)';
}

/**
 * Konversi input luas (m2 atau ha) menjadi meter persegi (m²).
 */
function konversi_ke_m2(float $nilai, string $satuan): float
{
    return strtolower(trim($satuan)) === 'ha' ? round($nilai * 10000, 2) : round($nilai, 2);
}

/**
 * Konversi input berat hasil panen (kg, kuintal, ton) menjadi kilogram (kg).
 */
function konversi_ke_kg(float $nilai, string $satuan): float
{
    return match (strtolower(trim($satuan))) {
        'kuintal' => round($nilai * 100, 2),
        'ton'     => round($nilai * 1000, 2),
        default   => round($nilai, 2),
    };
}

/**
 * Konfigurasi badge Status Verifikasi Keanggotaan.
 */
function info_status_verifikasi(string $status): array
{
    return match ($status) {
        'terverifikasi' => [
            'label' => 'Terverifikasi',
            'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
            'dot'   => 'bg-emerald-500',
        ],
        'menunggu_verifikasi' => [
            'label' => 'Menunggu Verifikasi',
            'class' => 'bg-amber-50 text-amber-800 border border-amber-200',
            'dot'   => 'bg-amber-500',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'class' => 'bg-red-50 text-red-700 border border-red-200',
            'dot'   => 'bg-red-500',
        ],
        default => [
            'label' => 'Belum Diajukan',
            'class' => 'bg-slate-100 text-slate-700 border border-slate-200',
            'dot'   => 'bg-slate-400',
        ],
    };
}

/**
 * Konfigurasi badge Status Siklus Penanaman.
 */
function info_status_penanaman(string $status): array
{
    return match ($status) {
        'sedang_berjalan' => [
            'label' => 'Sedang Berjalan',
            'class' => 'bg-amber-50 text-amber-800 border border-amber-200',
        ],
        'dipanen' => [
            'label' => 'Dipanen Bertahap',
            'class' => 'bg-blue-50 text-blue-700 border border-blue-200',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        ],
        default => [
            'label' => 'Belum Dimulai',
            'class' => 'bg-slate-100 text-slate-700 border border-slate-200',
        ],
    };
}

/**
 * Konfigurasi badge Status Operasional Lahan.
 */
function info_status_lahan(int|bool $statusAktif): array
{
    if ((int)$statusAktif === 1) {
        return [
            'label' => 'Aktif Digarap',
            'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        ];
    }
    return [
        'label' => 'Nonaktif / Bera',
        'class' => 'bg-slate-100 text-slate-600 border border-slate-200',
    ];
}

/**
 * Mengambil data pengguna aktif terbaru dari basis data beserta informasi kelompok tani.
 */
function current_user(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cachedUser = null;
    static $cachedId = null;

    $uid = (int)$_SESSION['user_id'];
    if ($cachedUser !== null && $cachedId === $uid) {
        return $cachedUser;
    }

    $stmt = $pdo->prepare('
        SELECT
            u.*,
            k.nama_kelompok,
            k.no_telepon_kontak AS telp_poktan,
            k.tahun_berdiri AS tahun_berdiri_poktan,
            k.alamat_lengkap AS alamat_poktan,
            k.id_ketua AS id_ketua_poktan
        FROM pengguna u
        LEFT JOIN kelompok_tani k ON u.id_kelompok = k.id_kelompok
        WHERE u.id_pengguna = ?
        LIMIT 1
    ');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['peran']);
        return null;
    }

    $cachedUser = $user;
    $cachedId = $uid;
    return $user;
}

/**
 * Middleware: memastikan pengguna sudah masuk.
 */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        set_flash('warning', 'Silakan masuk ke akun Anda terlebih dahulu.');
        redirect('auth/login.php');
    }
    return $user;
}

/**
 * Middleware: memastikan pengguna masuk dan memiliki peran yang sesuai.
 */
function require_role(PDO $pdo, string $expectedRole): array
{
    $user = require_login($pdo);
    if ($user['peran'] !== $expectedRole) {
        set_flash('error', 'Anda tidak memiliki hak akses untuk halaman tersebut.');
        if ($user['peran'] === 'ketua_poktan') {
            redirect('ketua/dashboard.php');
        }
        redirect('petani/dashboard.php');
    }
    return $user;
}

/**
 * Menghitung jumlah notifikasi yang belum dibaca oleh pengguna.
 */
function unread_notification_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifikasi WHERE id_pengguna = ? AND status_dibaca = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Mencatat log aktivitas ke tabel riwayat_aktivitas secara eksplisit.
 */
function catat_aktivitas(
    PDO $pdo,
    int $idPelaku,
    string $namaPelaku,
    string $peranPelaku,
    string $aksi,
    string $targetAksi,
    string $detailAktivitas
): void {
    $stmt = $pdo->prepare('
        INSERT INTO riwayat_aktivitas (
            id_pelaku, nama_pelaku, peran_pelaku, aksi, target_aksi, detail_aktivitas
        ) VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $idPelaku,
        $namaPelaku,
        $peranPelaku,
        $aksi,
        $targetAksi,
        $detailAktivitas,
    ]);
}
