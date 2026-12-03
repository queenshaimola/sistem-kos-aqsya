<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */

$id = $_GET['id'] ?? '';

if ($id != '') {
    $id = mysqli_real_escape_string($koneksi, $id);
    
    // Cek status kamar dulu sebelum dihapus
    $cek = mysqli_query($koneksi, "SELECT status_kamar, nomor_kamar FROM kamar WHERE id_kamar = '$id'");
    $kamar = mysqli_fetch_assoc($cek);

    if ($kamar && strtolower($kamar['status_kamar']) !== 'kosong') {
        echo "<script>
                alert('Kamar {$kamar['nomor_kamar']} sedang terisi atau dipesan, tidak dapat dihapus!');
                window.location='kamar.php';
              </script>";
        exit;
    }

    $query = "DELETE FROM kamar WHERE id_kamar = '$id'";
    
    if (mysqli_query($koneksi, $query)) {
        echo "<script>
                alert('Data Kamar Berhasil Dihapus!');
                window.location='kamar.php';
              </script>";
    } else {
        echo "<script>
                alert('Gagal menghapus data kamar: " . mysqli_error($koneksi) . "');
                window.location='kamar.php';
              </script>";
    }
} else {
    header("Location: kamar.php");
    exit;
}
?>