<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */

if (isset($_GET['id']) && isset($_GET['aksi'])) {
    $id_pesanan = (int)$_GET['id'];
    $aksi       = $_GET['aksi'];

    $query_p = mysqli_query($koneksi, "SELECT no_ktp, id_kamar FROM pesanan WHERE id_pesanan = '$id_pesanan'");
    $data_p  = mysqli_fetch_assoc($query_p);

    if (!$data_p) {
        echo "<script>alert('Data pesanan tidak ditemukan!'); window.location='pesanan.php';</script>";
        exit;
    }

    $id_kamar = (int)$data_p['id_kamar'];

    if ($aksi == 'setujui') {
        $no_ktp = mysqli_real_escape_string($koneksi, $data_p['no_ktp']);

        // Cek apakah baris transaksi untuk pesanan ini sudah ada
        $cek_t = mysqli_query($koneksi, "SELECT id_transaksi FROM transaksi WHERE id_pesanan = '$id_pesanan'");
        if (mysqli_num_rows($cek_t) > 0) {
            mysqli_query($koneksi, "UPDATE transaksi SET bukti_transaksi = 'MENUNGGU_BAYAR' WHERE id_pesanan = '$id_pesanan'");
        } else {
            // Ambil harga kamar jika transaksi belum dibuat
            $q_hrg = mysqli_query($koneksi, "SELECT tk.harga FROM kamar k JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe WHERE k.id_kamar = '$id_kamar'");
            $harga = mysqli_fetch_assoc($q_hrg)['harga'] ?? 0;
            $tgl   = date('Y-m-d');
            mysqli_query($koneksi, "INSERT INTO transaksi (id_pesanan, no_ktp, tgl_transaksi, tgl_masuk, periode, jml_bayar, bukti_transaksi, status_transaksi) 
                                    VALUES ('$id_pesanan', '$no_ktp', '$tgl', '$tgl', 1, '$harga', 'MENUNGGU_BAYAR', 'pending')");
        }

        mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'booking' WHERE id_kamar = '$id_kamar'");

        echo "<script>alert('Pengajuan pesanan disetujui! User sekarang dapat melanjutkan pembayaran.'); window.location='pesanan.php';</script>";

    } elseif ($aksi == 'tolak') {
        mysqli_query($koneksi, "UPDATE pesanan SET status_pesanan = 'batal' WHERE id_pesanan = '$id_pesanan'");
        mysqli_query($koneksi, "UPDATE transaksi SET status_transaksi = 'ditolak' WHERE id_pesanan = '$id_pesanan'");
        mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'kosong', no_ktp = NULL WHERE id_kamar = '$id_kamar'");

        echo "<script>alert('Pesanan telah ditolak dan kamar kembali kosong.'); window.location='pesanan.php';</script>";
    }
} else {
    header("Location: pesanan.php");
    exit;
}
?>