<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */

if (isset($_GET['id']) && isset($_GET['aksi'])) {
    $id_transaksi = (int)$_GET['id'];
    $aksi         = $_GET['aksi'];

    // Ambil id_pesanan, no_ktp, dan id_kamar terkait
    $q_data = mysqli_query($koneksi, "SELECT t.id_pesanan, t.no_ktp, p.id_kamar 
                                      FROM transaksi t 
                                      JOIN pesanan p ON t.id_pesanan = p.id_pesanan 
                                      WHERE t.id_transaksi = '$id_transaksi'");
    $data = mysqli_fetch_assoc($q_data);

    if (!$data) {
        echo "<script>alert('Data transaksi tidak ditemukan!'); window.location='pembayaran.php';</script>";
        exit;
    }

    $id_pesanan = (int)$data['id_pesanan'];
    $no_ktp     = mysqli_real_escape_string($koneksi, $data['no_ktp']);
    $id_kamar   = (int)$data['id_kamar'];

    if ($aksi === 'setujui') {
        // 1. Transaksi & Pesanan resmi LUNAS
        mysqli_query($koneksi, "UPDATE transaksi SET status_transaksi = 'lunas' WHERE id_transaksi = '$id_transaksi'");
        mysqli_query($koneksi, "UPDATE pesanan SET status_pesanan = 'lunas' WHERE id_pesanan = '$id_pesanan'");

        // 2. Kamar resmi TERISI dan nama penghuni masuk ke data kamar
        mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'terisi', no_ktp = '$no_ktp' WHERE id_kamar = '$id_kamar'");

        echo "<script>alert('Pembayaran diverifikasi! Status lunas dan penghuni resmi masuk ke data kamar.'); window.location='pembayaran.php';</script>";
   } elseif ($aksi === 'tolak') {
        mysqli_query($koneksi, "UPDATE transaksi SET status_transaksi = 'ditolak' WHERE id_transaksi = '$id_transaksi'");
        mysqli_query($koneksi, "UPDATE pesanan SET status_pesanan = 'batal' WHERE id_pesanan = '$id_pesanan'");
        mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'kosong', no_ktp = NULL WHERE id_kamar = '$id_kamar'");

        echo "<script>alert('Pembayaran ditolak! Pesanan dibatalkan dan kamar kembali kosong.'); window.location='pembayaran.php';</script>";
    }
} else {
    header("Location: pembayaran.php");
    exit;
}
