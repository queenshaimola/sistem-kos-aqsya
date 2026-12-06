<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
include '../includes/notifikasi.php';
/** @var mysqli $koneksi */

if (isset($_POST['update'])) {
    $id_tipe   = (int)$_POST['id_tipe'];
    $nama_tipe = mysqli_real_escape_string($koneksi, trim($_POST['nama_tipe']));
    $harga     = (int)$_POST['harga'];
    $fasilitas = mysqli_real_escape_string($koneksi, trim($_POST['fasilitas']));

    $sql = "UPDATE tipe_kamar SET 
            nama_tipe = '$nama_tipe', 
            harga = '$harga', 
            fasilitas = '$fasilitas' 
            WHERE id_tipe = '$id_tipe'";

    try {
        if (mysqli_query($koneksi, $sql)) {
            add_db_notif($koneksi, 'admin', null, 'Tipe Kamar Diperbarui', "Tipe kamar $nama_tipe berhasil diperbarui.", 'info', 'admin/tipe_kamar.php');
            set_flash_notif('Data Tipe Kamar Berhasil Diperbarui!', 'success');
            header("Location: tipe_kamar.php");
            exit;
        }
    } catch (mysqli_sql_exception $e) {
        set_flash_notif('Gagal memperbarui data: ' . $e->getMessage(), 'error');
        header("Location: tipe_kamar.php");
        exit;
    }
} else {
    header("Location: tipe_kamar.php");
    exit;
}
?>