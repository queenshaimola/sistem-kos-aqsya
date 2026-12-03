<?php
session_start();
include '../koneksi.php';
/** @var mysqli $koneksi */

if (!isset($_SESSION['id_user']) || !isset($_POST['kirim_rating'])) {
    header("Location: dashboard_private_user.php");
    exit;
}

$id_pesanan = (int)$_POST['id_pesanan'];
$id_tipe    = (int)$_POST['id_tipe'];
$no_ktp     = mysqli_real_escape_string($koneksi, $_POST['no_ktp']);
$rating     = (int)$_POST['rating'];
$komentar   = mysqli_real_escape_string($koneksi, trim($_POST['komentar'] ?? ''));

if ($rating < 1 || $rating > 5) {
    echo "<script>alert('Pilih rating bintang 1 sampai 5!'); window.history.back();</script>";
    exit;
}

// Cek apakah pesanan ini sudah pernah dirating sebelumnya
$cek = mysqli_query($koneksi, "SELECT id_ulasan FROM ulasan WHERE id_pesanan = '$id_pesanan'");
if (mysqli_num_rows($cek) > 0) {
    mysqli_query($koneksi, "UPDATE ulasan SET rating = '$rating', komentar = '$komentar', tgl_ulasan = NOW() WHERE id_pesanan = '$id_pesanan'");
    $pesan = "Rating dan ulasan Anda berhasil diperbarui!";
} else {
    mysqli_query($koneksi, "INSERT INTO ulasan (id_pesanan, id_tipe, no_ktp, rating, komentar) VALUES ('$id_pesanan', '$id_tipe', '$no_ktp', '$rating', '$komentar')");
    $pesan = "Terima kasih! Rating Anda berhasil dikirim.";
}

echo "<script>alert('$pesan'); window.location='dashboard_private_user.php';</script>";
?>