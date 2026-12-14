<?php
session_start();
include '../koneksi.php';
include '../includes/notifikasi.php';
/** @var mysqli $koneksi */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['id_user'])) {
    $id_user    = (int)$_SESSION['id_user'];
    $no_ktp     = mysqli_real_escape_string($koneksi, $_POST['no_ktp']);
    $id_kamar   = (int)$_POST['id_kamar'];
    $tgl_keluar = mysqli_real_escape_string($koneksi, $_POST['tgl_keluar']);
    $alasan     = mysqli_real_escape_string($koneksi, $_POST['alasan']);

    $subjek    = "Pengajuan Keluar Kamar";
    $deskripsi = "[Pengajuan Keluar - Rencana: " . date('d M Y', strtotime($tgl_keluar)) . "] " . $alasan;
    $tgl_lapor = date('Y-m-d');

    $query = "INSERT INTO pengaduan (no_ktp, id_kamar, subjek, deskripsi, tgl_lapor, status_pengaduan) 
              VALUES ('$no_ktp', '$id_kamar', '$subjek', '$deskripsi', '$tgl_lapor', 'menunggu')";

    if (mysqli_query($koneksi, $query)) {
        $q_info = mysqli_query($koneksi, "SELECT nomor_kamar FROM kamar WHERE id_kamar = '$id_kamar'");
        $no_kmr = mysqli_fetch_assoc($q_info)['nomor_kamar'] ?? '-';
        $nama_u = $_SESSION['nama'] ?? 'Penghuni';

        add_db_notif($koneksi, 'admin', null, 'Pengajuan Keluar Kamar', "$nama_u (Kamar $no_kmr) mengajukan keluar kamar pada " . date('d M Y', strtotime($tgl_keluar)) . ".", 'warning', 'admin/pengaduan.php');
        add_db_notif($koneksi, 'penghuni', $id_user, 'Pengajuan Keluar Terkirim', "Pengajuan keluar kamar $no_kmr sedang menunggu konfirmasi admin.", 'info', 'user/dashboard_private_user.php');
        set_flash_notif('Pengajuan keluar kamar berhasil dikirim! Menunggu konfirmasi admin.', 'success');
    } else {
        set_flash_notif('Gagal mengirim pengajuan: ' . mysqli_error($koneksi), 'error');
    }
    header("Location: dashboard_private_user.php");
    exit;
} else {
    header("Location: dashboard_private_user.php");
    exit;
}
?>