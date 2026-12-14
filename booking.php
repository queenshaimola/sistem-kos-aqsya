<?php
session_start();
include "koneksi.php";
include "includes/notifikasi.php";
/**** @var mysqli $koneksi ****/

$data_customer = [];
if (isset($_SESSION['id_user'])) {
  $id_user = $_SESSION['id_user'];
  $query_cust = mysqli_query($koneksi, "SELECT * FROM customer WHERE id_user = '$id_user'");
  if ($query_cust && mysqli_num_rows($query_cust) > 0) {
    $data_customer = mysqli_fetch_assoc($query_cust);
  }
}

$jenis_kelamin   = $_POST['jenis_kelamin'] ?? '';
$kontak_keluarga = $_POST['kontak_keluarga'] ?? '';

$id_tipe = $_GET['id_tipe'] ?? $_GET['id'] ?? '';
$id_kamar_req = (int)($_GET['id_kamar'] ?? 0);

// BENAR: Mengambil seluruh unit kamar dari database beserta relasi tipenya
$query_kamar = mysqli_query($koneksi, "SELECT kamar.*, tipe_kamar.nama_tipe, tipe_kamar.harga 
    FROM kamar 
    JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe 
    WHERE kamar.status_kamar = 'Tersedia'");

$query = mysqli_query($koneksi, "SELECT * FROM tipe_kamar WHERE id_tipe = '$id_tipe'");
$data_tipe = mysqli_fetch_array($query);

if ($data_tipe) {
  $tampil_tipe = $data_tipe['nama_tipe'];
  $tampil_harga = $data_tipe['harga'];
} else {
  // Perbaikan Hardcode fallback disesuaikan dengan database real lu:
  if ($id_tipe == 2) {
    $tampil_tipe = "Standard Room"; // Sesuai data A16
    $tampil_harga = 700000;
  } elseif ($id_tipe == 1) {
    $tampil_tipe = "Deluxe Room";   // Sesuai data A12, B12, C14
    $tampil_harga = 1000000;
  } else {
    $res = mysqli_query($koneksi, "SELECT * FROM tipe_kamar LIMIT 1");
    $d = mysqli_fetch_array($res);
    $tampil_tipe = $d['nama_tipe'] ?? "Database Kosong";
    $tampil_harga = $d['harga'] ?? 0;
    if ($d) {
      $id_tipe = $d['id_tipe'];
    }
  }
}

$is_perpanjang = isset($_GET['perpanjang']) && $_GET['perpanjang'] == '1';
$back_link = $is_perpanjang ? "user/dashboard_private_user.php" : ("detail_kamar.php?id_tipe=" . urlencode($id_tipe));

if ($is_perpanjang && !empty($data_customer['no_ktp'])) {
  $no_ktp_user = mysqli_real_escape_string($koneksi, $data_customer['no_ktp']);
  $q_kamar_lama = mysqli_query($koneksi, "SELECT id_kamar, nomor_kamar FROM kamar WHERE no_ktp = '$no_ktp_user' LIMIT 1");
  $data_kamar = mysqli_fetch_assoc($q_kamar_lama);
} else {
  $data_kamar = null;
  if ($id_kamar_req > 0) {
    $q_req = mysqli_query($koneksi, "SELECT * FROM kamar WHERE id_kamar = '$id_kamar_req' AND id_tipe = '$id_tipe' AND status_kamar = 'kosong' LIMIT 1");
    $data_kamar = mysqli_fetch_assoc($q_req);
  }
  if (!$data_kamar) {
    $query_kamar = mysqli_query($koneksi, "SELECT * FROM kamar WHERE id_tipe = '$id_tipe' AND status_kamar = 'kosong' ORDER BY nomor_kamar ASC LIMIT 1");
    $data_kamar = mysqli_fetch_assoc($query_kamar);
  }
}

$id_kamar = $data_kamar['id_kamar'] ?? '';
$nomor_kamar_pilihan = $data_kamar['nomor_kamar'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Form - Kos Aqsya Residence</title>
  <link rel="stylesheet" href="assets/css/global.css" />
  <link rel="stylesheet" href="assets/css/detail.css" />
  <link rel="stylesheet" href="assets/css/booking.css" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" />
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>

<body>
  <?php render_flash_notif(); ?>
  <div class="dashboard-user1">

    <header style="display: flex; align-items: center; justify-content: space-between; padding: 16px 40px; border-bottom: 1px solid #E5E7EB; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
      <div style="display: flex; align-items: center;">
        <div style="background-color: #81A6C6; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
          <a href="index.php" style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%;">
            <img src="assets/img/key.png" alt="Logo" style="width: 18px; filter: brightness(0) invert(1);">
          </a>
        </div>
        <h1 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #81A6C6; letter-spacing: -0.02em;">Kos Aqsya Residence</h1>
      </div>
      <?php if (isset($_SESSION['id_user'])) : ?>
        <?php render_notif_bell($koneksi, $_SESSION['akses'] ?? 'penghuni', (int)$_SESSION['id_user'], ''); ?>
      <?php endif; ?>
    </header>

    <main class="booking-container">
      <a href="<?php echo $back_link; ?>" class="back-link">
        <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        Kembali
      </a>

      <div class="booking-card">
        <h2 class="booking-card-title">Booking Form</h2>
        <p class="booking-card-subtitle">Isi Detail untuk melanjutkan proses</p>

        <div class="room-info-box">
          <div class="room-info-left">
            <h3><?php echo htmlspecialchars($tampil_tipe); ?><?= $nomor_kamar_pilihan ? ' - Kamar ' . htmlspecialchars($nomor_kamar_pilihan) : ''; ?></h3>
            <p>Kaliwungu</p>
          </div>
          <div class="room-info-right">
            <h3>Rp <?php echo number_format((float)$tampil_harga, 0, ',', '.'); ?></h3>
            <p>Per Bulan</p>
          </div>
        </div>

        <form action="proses_booking.php" method="POST">
          <input type="hidden" name="id_tipe" value="<?php echo $id_tipe; ?>">
          <input type="hidden" name="id_kamar" value="<?php echo $id_kamar; ?>">
          <input type="hidden" name="harga_satuan" value="<?php echo $tampil_harga; ?>">

          <div class="section-heading">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            Informasi Personal
          </div>

          <div class="form-grid">
            <div class="input-group">
              <label>Nama Lengkap *</label>
              <input type="text" name="nama" value="<?= htmlspecialchars($data_customer['nama'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
              <label>NIK (no_ktp) *</label>
              <input type="text" name="no_ktp" value="<?= htmlspecialchars($data_customer['no_ktp'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
              <label>Nomor Telepon (no_hp) *</label>
              <input type="text" name="no_hp" value="<?= htmlspecialchars($data_customer['no_hp'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
              <label>Alamat *</label>
              <input type="text" name="alamat" value="<?= htmlspecialchars($data_customer['alamat'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
              <label>Nomor Telepon Keluarga *</label>
              <input type="text" name="kontak_keluarga" value="<?= htmlspecialchars($data_customer['kontak_keluarga'] ?? ''); ?>" required>
            </div>
            <div class="input-group">
              <label>Jenis Kelamin *</label>
              <select name="jenis_kelamin" required>
                <?php $jk = $data_customer['jenis_kelamin'] ?? ''; ?>
                <option value="">Pilih...</option>
                <option value="Laki-laki" <?= $jk == 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option>
                <option value="Perempuan" <?= $jk == 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option>
              </select>
            </div>
          </div>

          <div class="section-heading">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            Periode Pemesanan
          </div>

          <div class="form-grid">
            <div class="input-group">
              <label>Tanggal Masuk *</label>
              <input type="date" name="tgl_masuk" value="<?= date('Y-m-d'); ?>" required>
            </div>
            <div class="input-group">
              <label>Durasi (Bulan) *</label>
              <select name="periode" id="periodeSelect" required onchange="updateBookingTotal()">
                <option value="1">1 Bulan</option>
                <option value="3">3 Bulan</option>
                <option value="6">6 Bulan</option>
              </select>
            </div>
          </div>

          <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center;">
            <span style="font-size: 13.5px; color: #475569; font-weight: 600;">Estimasi Total Pembayaran</span>
            <strong id="estimasiTotal" style="font-size: 16px; color: #81A6C6;">Rp <?php echo number_format((float)$tampil_harga, 0, ',', '.'); ?></strong>
          </div>

          <button type="submit" class="btn-primary">Ajukan Pemesanan</button>
        </form>
      </div>
    </main>
  </div>
  <script>
    function updateBookingTotal() {
      const harga = <?= (int)$tampil_harga; ?>;
      const periode = parseInt(document.getElementById('periodeSelect').value || '1', 10);
      const total = harga * periode;
      document.getElementById('estimasiTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
  </script>
</body>

</html>