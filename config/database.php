<?php
/**
 * Konfigurasi koneksi basis data PDO MySQL untuk Si-Tani.
 * Prioritas konfigurasi:
 * 1. Berkas `config/database.local.php` (opsional, diabaikan oleh Git untuk hosting/shared hosting)
 * 2. Environment variables (`DB_*` atau `MYSQL*` untuk deploy cloud/Docker)
 * 3. Nilai bawaan server lokal XAMPP/Laragon (`127.0.0.1`, database `si-tani`, user `root`, pass `''`)
 */

declare(strict_types=1);

$localConfigFile = __DIR__ . '/database.local.php';
if (is_file($localConfigFile)) {
    require_once $localConfigFile;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', (string)(getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: '127.0.0.1'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', (string)(getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: '3306'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', (string)(getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: 'si-tani'));
}
if (!defined('DB_USER')) {
    define('DB_USER', (string)(getenv('DB_USER') ?: getenv('MYSQLUSER') ?: 'root'));
}
if (!defined('DB_PASS')) {
    $envPass = getenv('DB_PASS');
    if ($envPass === false) {
        $envPass = getenv('MYSQLPASSWORD');
    }
    define('DB_PASS', $envPass !== false ? (string)$envPass : '');
}
if (!defined('APP_ENV')) {
    define('APP_ENV', (string)(getenv('APP_ENV') ?: 'local'));
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    $pesanError = APP_ENV === 'production'
        ? 'Silakan periksa konfigurasi koneksi basis data pada server.'
        : htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    $dbLabel = htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gangguan Koneksi Basis Data - Si-Tani</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #F3F4F6; color: #1E293B; margin: 0; padding: 24px; }
        .box { max-width: 560px; margin: 48px auto; background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 24px; }
        h1 { font-size: 20px; margin: 0 0 12px; color: #B91C1C; }
        p { font-size: 15px; line-height: 1.6; color: #475569; margin: 0 0 12px; }
        code { background: #F1F5F9; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Koneksi Basis Data Gagal</h1>
        <p>Sistem Si-Tani belum dapat terhubung ke server MySQL pada database <code>{$dbLabel}</code>.</p>
        <p>Pastikan layanan MySQL/MariaDB sedang berjalan dan berkas <code>database/si_tani.sql</code> telah diimpor.</p>
        <p><small>Detail teknis: {$pesanError}</small></p>
    </div>
</body>
</html>
HTML;
    exit;
}
