<?php
session_start();
include __DIR__ . '/koneksi.php';
include __DIR__ . '/includes/notifikasi.php';
/** @var mysqli $koneksi */

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

ensure_notif_table($koneksi);

$akses = $_SESSION['akses'] ?? 'penghuni';
$id_user = (int)$_SESSION['id_user'];

if (isset($_GET['mark_all'])) {
    if ($akses === 'admin') {
        mysqli_query($koneksi, "UPDATE notifikasi SET is_read = 1 WHERE target_role = 'admin'");
    } else {
        q($koneksi, "UPDATE notifikasi SET is_read = 1 WHERE target_role = 'penghuni' AND id_user = ?", 'i', $id_user);
    }
    echo json_encode(['ok' => true]);
    exit;
}

$id_notif = (int)($_GET['id'] ?? 0);
if ($id_notif > 0) {
    if ($akses === 'admin') {
        q($koneksi, "UPDATE notifikasi SET is_read = 1 WHERE id_notif = ? AND target_role = 'admin'", 'i', $id_notif);
    } else {
        q($koneksi, "UPDATE notifikasi SET is_read = 1 WHERE id_notif = ? AND target_role = 'penghuni' AND id_user = ?", 'ii', $id_notif, $id_user);
    }
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false]);
