<?php
/**
 * Handler Ekspor Laporan Panen ke Format .CSV (UTF-8 BOM) — Si-Tani.
 * Mendukung cakupan pribadi (Petani) dan rekap resmi kelompok terverifikasi (Ketua Poktan).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_login($pdo);
$scope = (string)($_GET['scope'] ?? '');

$filterKomoditas = trim((string)($_GET['komoditas'] ?? ''));
$dariTanggal     = trim((string)($_GET['dari'] ?? ''));
$sampaiTanggal   = trim((string)($_GET['sampai'] ?? ''));

$whereClauses = [];
$params = [];

if ($activeUser['peran'] === 'ketua_poktan' && $scope === 'ketua') {
    $idKelompok = (int)($activeUser['id_kelompok'] ?? 0);
    $whereClauses[] = 'u.id_kelompok = ?';
    $whereClauses[] = "u.peran = 'petani'";
    $whereClauses[] = "u.status_verifikasi = 'terverifikasi'";
    $params[] = $idKelompok;
    $fileName = 'laporan-panen-kelompok-' . date('Ymd-His') . '.csv';
} else {
    $whereClauses[] = 'pn.id_petani = ?';
    $params[] = (int)$activeUser['id_pengguna'];
    $fileName = 'catatan-panen-pribadi-' . date('Ymd-His') . '.csv';
}

if ($filterKomoditas !== '') {
    $whereClauses[] = 't.komoditas = ?';
    $params[] = $filterKomoditas;
}
if ($dariTanggal !== '') {
    $whereClauses[] = 'pn.tanggal_panen >= ?';
    $params[] = $dariTanggal;
}
if ($sampaiTanggal !== '') {
    $whereClauses[] = 'pn.tanggal_panen <= ?';
    $params[] = $sampaiTanggal;
}

$stmt = $pdo->prepare('
    SELECT
        pn.tanggal_panen,
        u.nama_lengkap AS nama_petani,
        l.kode_lahan,
        l.nama_lahan,
        l.luas_lahan,
        t.komoditas,
        t.varietas,
        pn.hasil_panen,
        pn.kualitas_panen,
        pn.catatan_panen
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    INNER JOIN lahan l ON pn.id_lahan = l.id_lahan
    INNER JOIN pengguna u ON pn.id_petani = u.id_pengguna
    WHERE ' . implode(' AND ', $whereClauses) . '
    ORDER BY pn.tanggal_panen DESC, pn.id_panen DESC
');
$stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'wb');
if ($output !== false) {
    // Tulis UTF-8 BOM agar Microsoft Excel membaca huruf Indonesia dengan benar
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Tanggal Panen',
        'Nama Petani',
        'Kode Lahan',
        'Nama Lahan',
        'Luas Lahan (m2)',
        'Komoditas',
        'Varietas',
        'Hasil Panen (kg)',
        'Kualitas',
        'Catatan',
    ]);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['tanggal_panen'],
            $row['nama_petani'],
            $row['kode_lahan'],
            $row['nama_lahan'],
            $row['luas_lahan'],
            $row['komoditas'],
            $row['varietas'],
            $row['hasil_panen'],
            $row['kualitas_panen'],
            $row['catatan_panen'] ?? '',
        ]);
    }

    fclose($output);
}
exit;
