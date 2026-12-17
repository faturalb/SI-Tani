<?php
/**
 * Halaman Cetak Laporan Resmi Kelompok Tani (Print-to-PDF) — Si-Tani.
 * Hanya menyertakan catatan panen dari anggota berstatus 'terverifikasi'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$activeUser = require_role($pdo, 'ketua_poktan');
$idKelompok = (int)($activeUser['id_kelompok'] ?? 0);

$filterKomoditas = trim((string)($_GET['komoditas'] ?? ''));
$dariTanggal     = trim((string)($_GET['dari'] ?? ''));
$sampaiTanggal   = trim((string)($_GET['sampai'] ?? ''));

$whereClauses = ["u.id_kelompok = ?", "u.peran = 'petani'", "u.status_verifikasi = 'terverifikasi'"];
$params = [$idKelompok];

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

$stmt = $pdo->prepare("
    SELECT
        pn.tanggal_panen,
        pn.hasil_panen,
        pn.kualitas_panen,
        u.nama_lengkap AS nama_petani,
        l.kode_lahan,
        l.nama_lahan,
        t.komoditas,
        t.varietas
    FROM panen pn
    INNER JOIN penanaman t ON pn.id_penanaman = t.id_penanaman
    INNER JOIN lahan l ON pn.id_lahan = l.id_lahan
    INNER JOIN pengguna u ON pn.id_petani = u.id_pengguna
    WHERE " . implode(' AND ', $whereClauses) . "
    ORDER BY pn.tanggal_panen ASC, u.nama_lengkap ASC
");
$stmt->execute($params);
$rincianPanen = $stmt->fetchAll();

$totalKeseluruhanKg = array_reduce($rincianPanen, fn($c, $r) => $c + (float)$r['hasil_panen'], 0.0);

$periodeTeks = ($dariTanggal !== '' || $sampaiTanggal !== '')
    ? format_tanggal_id($dariTanggal ?: null) . ' s.d. ' . format_tanggal_id($sampaiTanggal ?: null)
    : 'Seluruh Periode Tercatat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Resmi — <?= e($activeUser['nama_kelompok'] ?? 'Kelompok Tani') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            color: #1E293B;
            background: #F3F4F6;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #FFFFFF !important;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="p-4 sm:p-8">

<!-- Bar Kontrol Cetak -->
<div class="max-w-4xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 no-print">
    <a href="<?= e(base_url('ketua/laporan.php')) ?>"
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm font-semibold text-[#1E293B]">
        &larr; Kembali ke Rekap Laporan
    </a>
    <button type="button" onclick="window.print()"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A859] hover:bg-[#008F4C] text-white text-sm font-semibold">
        Cetak / Simpan sebagai PDF
    </button>
</div>

<!-- Lembar Dokumen Resmi -->
<div class="print-sheet max-w-4xl mx-auto bg-white border border-gray-200 rounded-xl shadow-sm p-6 sm:p-10">
    <!-- Kop Resmi Kelompok Tani -->
    <div class="border-b-2 border-slate-800 pb-4 mb-6 text-center">
        <div class="text-xs font-semibold uppercase tracking-widest text-[#00A859]">Sistem Informasi Pertanian Terpadu (Si-Tani)</div>
        <h1 class="text-2xl font-extrabold text-slate-900 uppercase mt-1" style="font-family: 'Plus Jakarta Sans', sans-serif;">
            <?= e($activeUser['nama_kelompok'] ?? 'Kelompok Tani') ?>
        </h1>
        <p class="text-sm text-slate-600 mt-1">
            Sekretariat: <?= e($activeUser['alamat_poktan'] ?? '-') ?>
        </p>
        <p class="text-xs text-slate-600 mt-0.5">
            Telepon: <?= e($activeUser['telp_poktan'] ?? '-') ?> | Tahun Berdiri: <?= e($activeUser['tahun_berdiri_poktan'] ?? '-') ?>
        </p>
    </div>

    <!-- Judul Laporan & Metadata -->
    <div class="text-center mb-6">
        <h2 class="text-lg font-bold uppercase tracking-wide text-slate-900">Laporan Rekapitulasi Hasil Panen Anggota Terverifikasi</h2>
        <div class="text-xs text-slate-600 mt-1 space-x-3">
            <span>Periode: <strong><?= e($periodeTeks) ?></strong></span>
            <span>|</span>
            <span>Komoditas: <strong><?= e($filterKomoditas !== '' ? $filterKomoditas : 'Semua Komoditas') ?></strong></span>
        </div>
    </div>

    <!-- Tabel Rincian Panen -->
    <table class="w-full text-xs sm:text-sm border-collapse border border-slate-300 mb-6">
        <thead>
            <tr class="bg-slate-100 text-slate-800">
                <th class="border border-slate-300 px-3 py-2 text-center w-10">No</th>
                <th class="border border-slate-300 px-3 py-2 text-left">Tanggal Panen</th>
                <th class="border border-slate-300 px-3 py-2 text-left">Nama Petani</th>
                <th class="border border-slate-300 px-3 py-2 text-left">Lahan</th>
                <th class="border border-slate-300 px-3 py-2 text-left">Komoditas &amp; Varietas</th>
                <th class="border border-slate-300 px-3 py-2 text-left">Mutu</th>
                <th class="border border-slate-300 px-3 py-2 text-right">Hasil (kg)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rincianPanen)): ?>
                <tr>
                    <td colspan="7" class="border border-slate-300 px-4 py-6 text-center text-slate-500">
                        Tidak ada catatan panen anggota terverifikasi pada filter yang dipilih.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rincianPanen as $idx => $row): ?>
                    <tr>
                        <td class="border border-slate-300 px-3 py-2 text-center"><?= $idx + 1 ?></td>
                        <td class="border border-slate-300 px-3 py-2"><?= e(format_tanggal_id($row['tanggal_panen'])) ?></td>
                        <td class="border border-slate-300 px-3 py-2 font-medium"><?= e($row['nama_petani']) ?></td>
                        <td class="border border-slate-300 px-3 py-2"><?= e($row['nama_lahan']) ?> (<?= e($row['kode_lahan']) ?>)</td>
                        <td class="border border-slate-300 px-3 py-2"><?= e($row['komoditas']) ?> — <?= e($row['varietas']) ?></td>
                        <td class="border border-slate-300 px-3 py-2"><?= e($row['kualitas_panen']) ?></td>
                        <td class="border border-slate-300 px-3 py-2 text-right font-semibold"><?= e(format_angka_rapih($row['hasil_panen'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 font-bold text-slate-900">
                <td colspan="6" class="border border-slate-300 px-3 py-2.5 text-right">TOTAL KESELURUHAN PRODUKSI</td>
                <td class="border border-slate-300 px-3 py-2.5 text-right">
                    <?= e(format_angka_rapih($totalKeseluruhanKg)) ?> kg
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Catatan & Tanda Tangan Ketua -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-6 pt-4">
        <div class="text-xs text-slate-600 max-w-sm">
            Catatan: Dokumen ini dicetak langsung dari sistem Si-Tani dan hanya mencantumkan hasil panen anggota kelompok yang status keanggotaannya telah diverifikasi oleh Ketua Kelompok Tani.
        </div>
        <div class="text-center min-w-[220px] self-end">
            <div class="text-xs text-slate-700">Dicetak pada <?= e(format_tanggal_id(date('Y-m-d'))) ?></div>
            <div class="text-xs font-semibold text-slate-800 mt-1">Ketua Kelompok Tani,</div>
            <div class="h-16"></div>
            <div class="text-sm font-bold text-slate-900 underline"><?= e($activeUser['nama_lengkap']) ?></div>
        </div>
    </div>
</div>

</body>
</html>
