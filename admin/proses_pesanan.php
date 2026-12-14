<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
include '../includes/notifikasi.php';
/** @var mysqli $koneksi */

if (isset($_GET['id']) && isset($_GET['aksi'])) {
    $id_pesanan = (int)$_GET['id'];
    $aksi       = $_GET['aksi'];

    $query_p = mysqli_query($koneksi, "SELECT p.no_ktp, p.id_kamar, k.nomor_kamar, c.nama FROM pesanan p LEFT JOIN kamar k ON p.id_kamar = k.id_kamar LEFT JOIN customer c ON p.no_ktp = c.no_ktp WHERE p.id_pesanan = '$id_pesanan'");
    $data_p  = mysqli_fetch_assoc($query_p);

    if (!$data_p) {
        set_flash_notif('Data pesanan tidak ditemukan!', 'error');
        header("Location: pesanan.php");
        exit;
    }

    $id_kamar  = (int)$data_p['id_kamar'];
    $no_ktp    = mysqli_real_escape_string($koneksi, $data_p['no_ktp']);
    $no_kmr    = $data_p['nomor_kamar'] ?? '-';
    $nama_cust = $data_p['nama'] ?? 'Penghuni';
    $uid_user  = get_user_id_by_ktp($koneksi, $data_p['no_ktp']);

    if ($aksi == 'setujui') {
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

        add_db_notif($koneksi, 'admin', null, 'Pesanan Disetujui', "Pesanan #$id_pesanan ($nama_cust - Kamar $no_kmr) telah disetujui.", 'success', 'admin/pesanan.php');
        if ($uid_user) {
            add_db_notif($koneksi, 'penghuni', $uid_user, 'Pengajuan Kamar Disetujui', "Pesanan #$id_pesanan (Kamar $no_kmr) disetujui! Silakan lakukan pembayaran.", 'success', 'pembayaran.php?id_pesanan=' . $id_pesanan);
        }
        set_flash_notif("Pengajuan pesanan #$id_pesanan disetujui! User sekarang dapat melanjutkan pembayaran.", 'success');
        header("Location: pesanan.php");
        exit;

    } elseif ($aksi == 'tolak') {
        mysqli_query($koneksi, "UPDATE pesanan SET status_pesanan = 'batal' WHERE id_pesanan = '$id_pesanan'");
        mysqli_query($koneksi, "UPDATE transaksi SET status_transaksi = 'ditolak' WHERE id_pesanan = '$id_pesanan'");
        mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'kosong', no_ktp = NULL WHERE id_kamar = '$id_kamar'");

        add_db_notif($koneksi, 'admin', null, 'Pesanan Ditolak', "Pesanan #$id_pesanan ($nama_cust - Kamar $no_kmr) ditolak.", 'warning', 'admin/pesanan.php');
        if ($uid_user) {
            add_db_notif($koneksi, 'penghuni', $uid_user, 'Pengajuan Kamar Ditolak', "Maaf, pesanan #$id_pesanan (Kamar $no_kmr) ditolak oleh admin.", 'error', 'user/dashboard_private_user.php');
        }
        set_flash_notif("Pesanan #$id_pesanan telah ditolak dan kamar kembali kosong.", 'warning');
        header("Location: pesanan.php");
        exit;
    }
} else {
    header("Location: pesanan.php");
    exit;
}
?>