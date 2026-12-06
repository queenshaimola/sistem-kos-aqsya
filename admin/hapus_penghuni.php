<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
include '../includes/notifikasi.php';
/** @var mysqli $koneksi */

$id_kamar = $_GET['id'] ?? '';

if (!empty($id_kamar)) {
    $id_kamar = (int)$id_kamar;
    $q_info = mysqli_query($koneksi, "SELECT k.nomor_kamar, k.no_ktp, c.nama FROM kamar k LEFT JOIN customer c ON k.no_ktp = c.no_ktp WHERE k.id_kamar = '$id_kamar'");
    $info = mysqli_fetch_assoc($q_info);
    $no_kmr = $info['nomor_kamar'] ?? $id_kamar;
    $nama_p = $info['nama'] ?? 'Penghuni';
    $uid_user = !empty($info['no_ktp']) ? get_user_id_by_ktp($koneksi, $info['no_ktp']) : null;
    
    $query_hapus = "UPDATE pesanan SET status_pesanan = 'selesai' WHERE id_kamar = '$id_kamar' AND status_pesanan = 'lunas'";
    $query_kamar = "UPDATE kamar SET status_kamar = 'kosong', no_ktp = NULL WHERE id_kamar = '$id_kamar'";

    if (mysqli_query($koneksi, $query_hapus) && mysqli_query($koneksi, $query_kamar)) {
        add_db_notif($koneksi, 'admin', null, 'Penghuni Dikeluarkan', "$nama_p telah dikeluarkan dari Kamar $no_kmr. Kamar kembali tersedia.", 'warning', 'admin/penghuni.php');
        if ($uid_user) {
            add_db_notif($koneksi, 'penghuni', $uid_user, 'Masa Sewa Selesai', "Admin telah menyelesaikan masa sewa Anda untuk Kamar $no_kmr.", 'info', 'user/dashboard_private_user.php');
        }
        set_flash_notif('Penghuni berhasil dikeluarkan dan kamar kembali tersedia!', 'success');
    } else {
        set_flash_notif('Gagal menghapus penghuni: ' . mysqli_error($koneksi), 'error');
    }
    header("Location: penghuni.php");
    exit;
} else {
    header("Location: penghuni.php");
    exit;
}
?>
