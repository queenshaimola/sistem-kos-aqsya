<?php
session_start();
include "koneksi.php";
/** @var mysqli $koneksi */

if (isset($_POST['konfirmasi'])) {
    $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);

    if ($id_pesanan <= 0) {
        echo "<script>alert('Error: ID Pesanan tidak valid. Silakan ulangi dari Dashboard Saya.'); window.location='user/dashboard_private_user.php';</script>";
        exit;
    }

    $nama_file = $_FILES['bukti_transfer']['name'] ?? '';
    $tmp_file  = $_FILES['bukti_transfer']['tmp_name'] ?? '';
    $ekstensi  = pathinfo($nama_file, PATHINFO_EXTENSION);
    $nama_baru = "STRUK_" . time() . "_" . uniqid() . "." . $ekstensi;

    $folder_tujuan = "assets/uploads/";
    if (!is_dir($folder_tujuan)) {
        mkdir($folder_tujuan, 0777, true);
    }

    $tujuan = $folder_tujuan . $nama_baru;

    if (move_uploaded_file($tmp_file, $tujuan)) {
        $tgl_skrg = date('Y-m-d');

        $q_trans = "UPDATE transaksi 
                    SET tgl_transaksi = '$tgl_skrg', bukti_transaksi = '$nama_baru', status_transaksi = 'pending' 
                    WHERE id_pesanan = '$id_pesanan'";

        if (mysqli_query($koneksi, $q_trans)) {
            echo "<script>alert('Bukti pembayaran berhasil dikirim! Menunggu verifikasi admin.'); window.location='user/dashboard_private_user.php';</script>";
        } else {
            echo "Error SQL Transaksi: " . mysqli_error($koneksi);
        }
    } else {
        echo "<script>alert('Gagal mengupload bukti transfer! Periksa direktori target.'); window.history.back();</script>";
    }
}
?>