<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */

$id_kamar = $_GET['id'] ?? '';

if (!empty($id_kamar)) {
    $id_kamar = mysqli_real_escape_string($koneksi, $id_kamar);
    
    $query_hapus = "UPDATE pesanan SET status_pesanan = 'selesai' WHERE id_kamar = '$id_kamar' AND status_pesanan = 'lunas'";
    $query_kamar = "UPDATE kamar SET status_kamar = 'kosong', no_ktp = NULL WHERE id_kamar = '$id_kamar'";

    if (mysqli_query($koneksi, $query_hapus) && mysqli_query($koneksi, $query_kamar)) {
        echo "<script>
                alert('Penghuni berhasil dikeluarkan dan kamar kembali tersedia!'); 
                window.location.href='penghuni.php';
              </script>";
        exit;
    } else {
        echo "<script>
                alert('Gagal menghapus penghuni: " . mysqli_error($koneksi) . "'); 
                window.location.href='penghuni.php';
              </script>";
        exit;
    }
} else {
    header("Location: penghuni.php");
    exit;
}
?>
