<?php
session_start();
include "koneksi.php";
include "includes/notifikasi.php";
/** @var mysqli $koneksi */

$id_pesanan = (int)($_GET['id_pesanan'] ?? $_POST['id_pesanan'] ?? 0);

// Default values
$nama            = $_POST['nama'] ?? 'Guest';
$no_ktp          = $_POST['no_ktp'] ?? '';
$no_hp           = $_POST['no_hp'] ?? '';
$alamat          = $_POST['alamat'] ?? '';
$jenis_kelamin   = $_POST['jenis_kelamin'] ?? '';
$kontak_keluarga = $_POST['kontak_keluarga'] ?? '';
$tgl_masuk       = $_POST['tgl_masuk'] ?? date('Y-m-d');
$periode         = max(1, (int)($_POST['periode'] ?? 1));
$harga_satuan    = (int)($_POST['harga_satuan'] ?? 0);
$id_tipe         = $_POST['id_tipe'] ?? '';
$id_kamar        = '';
$nama_kamar_lengkap = "Kamar Belum Tersedia";
$total_bayar     = $harga_satuan * $periode;
$back_url        = "booking.php";

if ($id_pesanan > 0) {
  $order = q_row(q(
    $koneksi,
    "SELECT p.id_pesanan, p.no_ktp, p.id_kamar, p.tgl_pesan, p.status_pesanan,
            c.id_user, c.nama, c.no_hp, c.alamat, c.jenis_kelamin, c.kontak_keluarga,
            k.nomor_kamar, k.id_tipe,
            tk.nama_tipe, tk.harga,
            t.tgl_masuk, t.periode, t.jml_bayar, t.bukti_transaksi, t.status_transaksi
     FROM pesanan p
     JOIN customer c ON p.no_ktp = c.no_ktp
     JOIN kamar k ON p.id_kamar = k.id_kamar
     JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
     LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan
     WHERE p.id_pesanan = ?
     LIMIT 1",
    'i',
    $id_pesanan
  ));

  if (!$order) {
    set_flash_notif('Data pesanan tidak ditemukan.', 'error');
    header("Location: user/dashboard_private_user.php");
    exit;
  }

  if (isset($_SESSION['id_user']) && ($_SESSION['akses'] ?? '') !== 'admin' && (int)$order['id_user'] !== (int)$_SESSION['id_user']) {
    set_flash_notif('Anda tidak memiliki akses ke pesanan ini.', 'error');
    header("Location: user/dashboard_private_user.php");
    exit;
  }

  $nama               = $order['nama'] ?? 'User';
  $no_ktp             = $order['no_ktp'] ?? '';
  $no_hp              = $order['no_hp'] ?? '';
  $alamat             = $order['alamat'] ?? '';
  $jenis_kelamin      = $order['jenis_kelamin'] ?? '';
  $kontak_keluarga    = $order['kontak_keluarga'] ?? '';
  $tgl_masuk          = (!empty($order['tgl_masuk']) && $order['tgl_masuk'] !== '0000-00-00') ? $order['tgl_masuk'] : ($order['tgl_pesan'] ?: date('Y-m-d'));
  $periode            = max(1, (int)($order['periode'] ?? 1));
  $harga_satuan       = (int)($order['harga'] ?? 0);
  $total_bayar        = ((int)($order['jml_bayar'] ?? 0) > 0) ? (int)$order['jml_bayar'] : ($harga_satuan * $periode);
  $id_kamar           = (string)$order['id_kamar'];
  $id_tipe            = (string)$order['id_tipe'];
  $nama_kamar_lengkap = $order['nama_tipe'] . " - " . $order['nomor_kamar'];
  $back_url           = "user/dashboard_private_user.php";
} else {
  $id_kamar_post = $_POST['id_kamar'] ?? '';
  if (!empty($id_kamar_post)) {
    $detail = q_row(q(
      $koneksi,
      "SELECT kamar.id_kamar, kamar.nomor_kamar, tipe_kamar.nama_tipe, tipe_kamar.harga
       FROM kamar
       JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe
       WHERE kamar.id_kamar = ?
       LIMIT 1",
      'i',
      (int)$id_kamar_post
    ));
  } elseif (!empty($id_tipe)) {
    $detail = q_row(q(
      $koneksi,
      "SELECT kamar.id_kamar, kamar.nomor_kamar, tipe_kamar.nama_tipe, tipe_kamar.harga
       FROM kamar
       JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe
       WHERE kamar.id_tipe = ? AND kamar.status_kamar = 'kosong'
       LIMIT 1",
      'i',
      (int)$id_tipe
    ));
  } else {
    $detail = null;
  }

  if ($detail) {
    $id_kamar = $detail['id_kamar'];
    if ($harga_satuan <= 0) {
      $harga_satuan = (int)$detail['harga'];
      $total_bayar = $harga_satuan * $periode;
    }
    $nama_kamar_lengkap = $detail['nama_tipe'] . " - " . $detail['nomor_kamar'];
  }
}

// Hitung tanggal check-out otomatis (tambah bulan sesuai periode)
$date       = new DateTime($tgl_masuk);
$date->modify("+$periode month");
$tgl_keluar = $date->format('d-m-Y');
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pembayaran - Kos Aqsya Residence</title>
  <link rel="stylesheet" href="assets/css/global.css" />
  <link rel="stylesheet" href="assets/css/detail.css" />
  <link rel="stylesheet" href="assets/css/booking.css" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" />
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>

<body>
  <?php render_flash_notif(); ?>
  <div class="dashboard-user1">
    <header class="detail-header" style="display: flex; justify-content: space-between; align-items: center;">
      <a href="index.php" class="logo-area" style="text-decoration: none; display: flex; align-items: center;">
        <div class="key">
          <img src="assets/img/key.png" alt="Logo" style="width: 24px; height: 24px; filter: brightness(0) invert(1);">
        </div>
        <h1 class="logo-text">Kos Aqsya Residence</h1>
      </a>
      <?php if (isset($_SESSION['id_user'])) : ?>
        <?php render_notif_bell($koneksi, $_SESSION['akses'] ?? 'penghuni', (int)$_SESSION['id_user'], ''); ?>
      <?php endif; ?>
    </header>

    <main class="booking-container">
      <a href="<?php echo htmlspecialchars($back_url); ?>" class="back-link">
        <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        Kembali
      </a>

      <div class="payment-grid">

        <div class="booking-card" style="margin-top:0;">
          <h2 class="booking-card-title">Pembayaran</h2>
          <p class="booking-card-subtitle">Selesaikan pembayaran Anda untuk mengkonfirmasi pemesanan</p>

          <div class="section-heading" style="font-size: 16px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2" ry="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
            Pilih Metode Pembayaran
          </div>

          <div class="payment-method active" onclick="showPayment('bank')">
            <input type="radio" name="payment_type" id="radio-bank" checked>
            <div class="payment-method-info">
              <h4>Bank Transfer</h4>
              <p>BCA, Mandiri, BNI, BRI</p>
            </div>
          </div>

          <div class="payment-method" onclick="showPayment('wallet')">
            <input type="radio" name="payment_type" id="radio-wallet">
            <div class="payment-method-info">
              <h4>E-Wallet</h4>
              <p>GoPay, Dana, OVO, ShopeePay</p>
            </div>
          </div>

          <div id="detail-bank" class="bank-details-box">
            <h4>Detail Bank Account</h4>
            <div class="bank-grid">
              <div class="bank-item">
                <div class="bank-name">BCA - Queensha</div>
                <div class="bank-acc">1234567890</div>
              </div>
              <div class="bank-item">
                <div class="bank-name">BNI - Syifa</div>
                <div class="bank-acc">1234567890</div>
              </div>
            </div>
          </div>

          <div id="detail-wallet" class="bank-details-box" style="display: none;">
            <h4>Detail E-Wallet Account</h4>
            <div class="bank-grid">
              <div class="bank-item">
                <div class="bank-name">GoPay - Admin Kos</div>
                <div class="bank-acc">08123456789</div>
              </div>
              <div class="bank-item">
                <div class="bank-name">Dana - Aqsya Res</div>
                <div class="bank-acc">08123456789</div>
              </div>
            </div>
          </div>

          <div class="section-heading" style="font-size: 16px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="17 8 12 3 7 8"></polyline>
              <line x1="12" y1="3" x2="12" y2="15"></line>
            </svg>
            Upload Bukti Pembayaran
          </div>

          <form action="proses_konfirmasi.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_pesanan" value="<?php echo $id_pesanan; ?>">
            <input type="hidden" name="id_kamar" value="<?php echo $id_kamar; ?>">
            <input type="hidden" name="nama" value="<?php echo htmlspecialchars($nama); ?>">
            <input type="hidden" name="no_ktp" value="<?php echo htmlspecialchars($no_ktp); ?>">
            <input type="hidden" name="no_hp" value="<?php echo htmlspecialchars($no_hp); ?>">
            <input type="hidden" name="alamat" value="<?php echo htmlspecialchars($alamat); ?>">
            <input type="hidden" name="jenis_kelamin" value="<?php echo htmlspecialchars($jenis_kelamin); ?>">
            <input type="hidden" name="kontak_keluarga" value="<?php echo htmlspecialchars($kontak_keluarga); ?>">
            <input type="hidden" name="tgl_masuk" value="<?php echo $tgl_masuk; ?>">
            <input type="hidden" name="periode" value="<?php echo $periode; ?>">
            <input type="hidden" name="total_bayar" value="<?php echo $total_bayar; ?>">
            <input type="hidden" name="konfirmasi" value="1">

            <div class="upload-box" id="drop-zone">
              <input type="file" name="bukti_transfer" id="file-upload" accept="image/*" style="display:none;" onchange="previewImage()" required>
              <label for="file-upload" style="cursor:pointer; width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 150px;">
                <div id="pre-upload">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #6c757d; margin-bottom: 10px; display:block; margin: 0 auto 10px auto;">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                  </svg>
                  <p style="color: #495057; font-weight: 500; text-align: center; margin: 0;">Pilih file bukti transfer</p>
                </div>
                <div id="post-upload" style="display: none; width: 100%; max-height: 250px; overflow: hidden; border-radius: 8px;">
                  <img id="image-preview" src="#" alt="Preview" style="width: 100%; height: auto; max-height: 250px; object-fit: contain;">
                </div>
              </label>
            </div>

            <button type="submit" class="btn-primary" style="margin-top: 24px; width: 100%;">Konfirmasi Pembayaran</button>
          </form>
        </div>

        <div class="summary-card">
          <h3>Rincian Pesanan</h3>

          <div class="summary-item">
            <div class="label">Kamar</div>
            <div class="value"><?php echo htmlspecialchars($nama_kamar_lengkap); ?></div>
          </div>
          <div class="summary-item">
            <div class="label">Nama Penghuni</div>
            <div class="value"><?php echo htmlspecialchars($nama); ?></div>
          </div>
          <div class="summary-item">
            <div class="label">Check-in</div>
            <div class="value"><?php echo date('d-m-Y', strtotime($tgl_masuk)); ?></div>
          </div>
          <div class="summary-item">
            <div class="label">Check-out</div>
            <div class="value"><?php echo $tgl_keluar; ?></div>
          </div>
          <div class="summary-item">
            <div class="label">Durasi</div>
            <div class="value"><?php echo $periode; ?> Bulan</div>
          </div>

          <div class="summary-divider"></div>

          <div class="summary-row">
            <span>Tarif Bulanan</span>
            <span>Rp <?php echo number_format($harga_satuan, 0, ',', '.'); ?></span>
          </div>
          <div class="summary-row">
            <span>Durasi</span>
            <span>x <?php echo $periode; ?></span>
          </div>

          <div class="summary-divider"></div>

          <div class="summary-row total">
            <span>Total</span>
            <span class="val">Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?></span>
          </div>
        </div>

      </div>
    </main>
  </div>

  <script>
    function previewImage() {
      const input = document.getElementById('file-upload');
      const preUpload = document.getElementById('pre-upload');
      const postUpload = document.getElementById('post-upload');
      const imagePreview = document.getElementById('image-preview');

      if (input.files && input.files[0]) {
        const file = input.files[0];
        const fileSize = file.size / 1024 / 1024; // Convert ke MB

        // 1. Validasi Maksimal 2MB
        if (fileSize > 2) {
          if (window.showAppToast) {
            window.showAppToast("Ukuran file terlalu besar! Maksimal 2MB.", "error", "Upload Gagal");
          } else {
            alert("Ukuran file terlalu besar! Maksimal 2MB.");
          }
          input.value = ""; // Reset file input
          preUpload.style.display = 'block';
          postUpload.style.display = 'none';
          return;
        }

        // 2. Render Preview Gambar
        const reader = new FileReader();
        reader.onload = function(e) {
          imagePreview.src = e.target.result;
          preUpload.style.display = 'none';
          postUpload.style.display = 'block';
        }
        reader.readAsDataURL(file);
      }
    }

    function showPayment(type) {
      const bankBox = document.getElementById('detail-bank');
      const walletBox = document.getElementById('detail-wallet');
      const methods = document.querySelectorAll('.payment-method');

      methods.forEach(m => m.classList.remove('active'));

      if (type === 'bank') {
        bankBox.style.display = 'block';
        walletBox.style.display = 'none';
        methods[0].classList.add('active');
        document.getElementById('radio-bank').checked = true;
      } else {
        bankBox.style.display = 'none';
        walletBox.style.display = 'block';
        methods[1].classList.add('active');
        document.getElementById('radio-wallet').checked = true;
      }
    }
  </script>
</body>

</html>