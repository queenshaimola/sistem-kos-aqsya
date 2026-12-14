<?php
session_start();
include "koneksi.php";
include "includes/notifikasi.php";
/** @var mysqli $koneksi */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_ktp          = mysqli_real_escape_string($koneksi, $_POST['no_ktp'] ?? '');
    $nama            = mysqli_real_escape_string($koneksi, $_POST['nama'] ?? '');
    $no_hp           = mysqli_real_escape_string($koneksi, $_POST['no_hp'] ?? '');
    $alamat          = mysqli_real_escape_string($koneksi, $_POST['alamat'] ?? '');
    $jenis_kelamin   = mysqli_real_escape_string($koneksi, $_POST['jenis_kelamin'] ?? '');
    $kontak_keluarga = mysqli_real_escape_string($koneksi, $_POST['kontak_keluarga'] ?? '');
    $id_user         = (int)($_SESSION['id_user'] ?? 0);
    $tgl_masuk       = mysqli_real_escape_string($koneksi, $_POST['tgl_masuk'] ?? date('Y-m-d'));
    $periode         = max(1, (int)($_POST['periode'] ?? 1));
    $harga_satuan    = (int)($_POST['harga_satuan'] ?? 0);
    $total_bayar     = $harga_satuan * $periode;
    $id_kamar        = (int)($_POST['id_kamar'] ?? 0);

    // 1. Simpan / perbarui data customer
    $query_cust = "INSERT INTO customer (no_ktp, id_user, nama, no_hp, alamat, jenis_kelamin, kontak_keluarga) 
                   VALUES ('$no_ktp', '$id_user', '$nama', '$no_hp', '$alamat', '$jenis_kelamin', '$kontak_keluarga')
                   ON DUPLICATE KEY UPDATE nama='$nama', no_hp='$no_hp', alamat='$alamat', jenis_kelamin='$jenis_kelamin', kontak_keluarga='$kontak_keluarga'";
    mysqli_query($koneksi, $query_cust);

    if ($id_kamar <= 0) {
        $q_kmr = mysqli_query($koneksi, "SELECT id_kamar FROM kamar WHERE status_kamar='kosong' LIMIT 1");
        $r_kmr = mysqli_fetch_assoc($q_kmr);
        $id_kamar = (int)($r_kmr['id_kamar'] ?? 0);
    }

    if ($id_kamar <= 0) {
        set_flash_notif('Maaf, kamar sedang penuh!', 'error');
        header("Location: index.php");
        exit;
    }

    $q_no_kmr = mysqli_query($koneksi, "SELECT k.nomor_kamar, tk.nama_tipe FROM kamar k JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe WHERE k.id_kamar = '$id_kamar'");
    $info_kmr = mysqli_fetch_assoc($q_no_kmr);
    $label_kmr = $info_kmr ? ($info_kmr['nama_tipe'] . ' ' . $info_kmr['nomor_kamar']) : ("Kamar #" . $id_kamar);

    $tgl_skrg = date('Y-m-d');

    // 2. Buat pesanan baru (status: pending)
    mysqli_query($koneksi, "INSERT INTO pesanan (no_ktp, id_kamar, tgl_pesan, status_pesanan) 
                            VALUES ('$no_ktp', '$id_kamar', '$tgl_skrg', 'pending')");
    $id_pesanan = mysqli_insert_id($koneksi);

    // 3. Buat tagihan transaksi awal (bukti_transaksi masih NULL = belum disetujui tahap 1)
    mysqli_query($koneksi, "INSERT INTO transaksi (id_pesanan, no_ktp, tgl_transaksi, tgl_masuk, periode, jml_bayar, bukti_transaksi, status_transaksi) 
                            VALUES ('$id_pesanan', '$no_ktp', '$tgl_skrg', '$tgl_masuk', '$periode', '$total_bayar', NULL, 'pending')");

    // 4. Kunci kamar sementara jadi 'booking'
    mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'booking' WHERE id_kamar = '$id_kamar'");

    // Notifikasi ke Admin & User
    add_db_notif($koneksi, 'admin', null, 'Pesanan Baru #' . $id_pesanan, "$nama mengajukan pemesanan $label_kmr ($periode bulan).", 'info', 'admin/pesanan.php');
    if ($id_user > 0) {
        add_db_notif($koneksi, 'penghuni', $id_user, 'Pesanan Dikirim #' . $id_pesanan, "Pengajuan $label_kmr ($periode bulan) menunggu persetujuan admin.", 'info', 'user/dashboard_private_user.php');
    }

    set_flash_notif('Pengajuan pesanan berhasil dikirim! Menunggu persetujuan admin sebelum lanjut ke pembayaran.', 'success');
    header("Location: user/dashboard_private_user.php");
    exit;
} else {
    header("Location: index.php");
}
?>