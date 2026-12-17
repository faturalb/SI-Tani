<?php
/**
 * Endpoint JSON Notifikasi Sistem — Si-Tani.
 * GET  : Mengambil daftar notifikasi milik pengguna aktif + jumlah belum dibaca.
 * POST : Menandai satu atau seluruh notifikasi sebagai sudah dibaca.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json; charset=utf-8');

$activeUser = current_user($pdo);
if ($activeUser === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Sesi tidak valid. Silakan masuk kembali.']);
    exit;
}

$userId = (int)$activeUser['id_pengguna'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $jsonBody = json_decode($rawInput ?: '{}', true);
    if (!is_array($jsonBody)) {
        $jsonBody = [];
    }

    $action = (string)($_POST['action'] ?? $jsonBody['action'] ?? '');

    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifikasi SET status_dibaca = 1 WHERE id_pengguna = ? AND status_dibaca = 0');
        $stmt->execute([$userId]);
    } elseif ($action === 'mark_read') {
        $idNotif = (int)($_POST['id_notifikasi'] ?? $jsonBody['id_notifikasi'] ?? 0);
        if ($idNotif > 0) {
            $stmt = $pdo->prepare('UPDATE notifikasi SET status_dibaca = 1 WHERE id_notifikasi = ? AND id_pengguna = ?');
            $stmt->execute([$idNotif, $userId]);
        }
    }

    $unread = unread_notification_count($pdo, $userId);
    echo json_encode(['ok' => true, 'unread_count' => $unread]);
    exit;
}

$stmtList = $pdo->prepare('
    SELECT id_notifikasi, judul, pesan, kategori, status_dibaca, waktu_dibuat
    FROM notifikasi
    WHERE id_pengguna = ?
    ORDER BY waktu_dibuat DESC, id_notifikasi DESC
    LIMIT 30
');
$stmtList->execute([$userId]);
$rows = $stmtList->fetchAll();

$items = array_map(static function (array $row): array {
    return [
        'id_notifikasi' => (int)$row['id_notifikasi'],
        'judul'         => (string)$row['judul'],
        'pesan'         => (string)$row['pesan'],
        'kategori'      => (string)$row['kategori'],
        'status_dibaca' => (int)$row['status_dibaca'],
        'waktu_teks'    => format_tanggal_id((string)$row['waktu_dibuat'], true),
    ];
}, $rows);

echo json_encode([
    'ok'           => true,
    'unread_count' => unread_notification_count($pdo, $userId),
    'items'        => $items,
]);
