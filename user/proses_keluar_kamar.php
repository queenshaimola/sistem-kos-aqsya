<?php
session_start();
include '../koneksi.php';
/** @var mysqli $koneksi */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['id_user'])) {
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
        echo "<script>
                alert('Pengajuan keluar kamar berhasil dikirim! Menunggu konfirmasi admin.');
                window.location='dashboard_private_user.php';
              </script>";
    } else {
        echo "<script>
                alert('Gagal mengirim pengajuan: " . mysqli_error($koneksi) . "');
                window.location='dashboard_private_user.php';
              </script>";
    }
} else {
    header("Location: dashboard_private_user.php");
}
?>