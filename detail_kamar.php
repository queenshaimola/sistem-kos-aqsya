<?php
// 1. WAJIB NYALAKAN SESSION DI BARIS PALING ATAS!
session_start();

include "koneksi.php";
include "includes/notifikasi.php";
/** @var mysqli $koneksi */

// 2. TANGKAP ID TIPE SECARA DINAMIS DARI PARAMETER URL (?id_tipe=...)
$id_tipe = $_GET['id_tipe'] ?? null;
$id_kamar_req = (int)($_GET['id_kamar'] ?? 0);

if ($id_tipe) {
    $id_tipe = mysqli_real_escape_string($koneksi, $id_tipe);
    // Ambil data spesifik dari database sesuai tipe kamar yang diklik user
    $query = mysqli_query($koneksi, "SELECT * FROM tipe_kamar WHERE id_tipe = '$id_tipe'");
    $data = mysqli_fetch_array($query);
} else {
    $data = null;
}

// 3. JIKA DATA ADA, SET VARIABELNYA. JIKA KOSONG, TENDANG BALIK KE INDEX
if ($data) {
    $nama_tipe  = $data['nama_tipe'];
    $harga_tipe = $data['harga'];
    $id_tipe    = $data['id_tipe'];
} else {
    header("Location: index.php");
    exit;
}

// 4. HITUNG RATA-RATA RATING & AMBIL DAFTAR ULASAN PENGHUNI
$q_stat_rating = mysqli_query($koneksi, "SELECT AVG(rating) AS rata_rata, COUNT(*) AS total_ulasan FROM ulasan WHERE id_tipe = '$id_tipe'");
$stat_rating   = mysqli_fetch_assoc($q_stat_rating);

$total_ulasan  = (int)($stat_rating['total_ulasan'] ?? 0);
$rata_rating   = $total_ulasan > 0 ? number_format((float)$stat_rating['rata_rata'], 1) : 'Baru';

$q_daftar_ulasan = mysqli_query($koneksi, "SELECT u.*, usr.username, c.nama 
    FROM ulasan u 
    LEFT JOIN customer c ON u.no_ktp COLLATE utf8mb4_general_ci = c.no_ktp COLLATE utf8mb4_general_ci
    LEFT JOIN `user` usr ON c.id_user = usr.id_user
    WHERE u.id_tipe = '$id_tipe' 
    ORDER BY u.tgl_ulasan DESC");

// 5. CEK APAKAH USER SUDAH MEMILIKI KAMAR / PESANAN AKTIF
$sudah_punya_kamar = false;
if (isset($_SESSION['id_user'])) {
    $id_u = (int)$_SESSION['id_user'];
    $q_cek = mysqli_query($koneksi, "SELECT p.id_pesanan 
        FROM pesanan p
        JOIN customer c ON p.no_ktp = c.no_ktp
        LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan
        WHERE c.id_user = '$id_u' 
          AND LOWER(p.status_pesanan) IN ('pending', 'lunas')
          AND (t.status_transaksi IS NULL OR LOWER(t.status_transaksi) != 'ditolak')");
    if ($q_cek && mysqli_num_rows($q_cek) > 0) {
        $sudah_punya_kamar = true;
    }
}

$q_tersedia_tipe = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM kamar WHERE id_tipe = '$id_tipe' AND status_kamar = 'kosong'");
$jml_tersedia_tipe = (int)(mysqli_fetch_assoc($q_tersedia_tipe)['jml'] ?? 0);

// 6. AMBIL DESKRIPSI, UKURAN & FASILITAS LANGSUNG DARI DATABASE
$txt_deskripsi = !empty($data['deskripsi'])
    ? $data['deskripsi']
    : "Kamar nyaman dan bersih dengan fasilitas memadai untuk menunjang kebutuhan harian Anda.";

// Atur ukuran ruangan otomatis (Deluxe lebih luas dari Standard)
if (!empty($data['ukuran'])) {
    $ukuran_ruangan = $data['ukuran'];
} elseif (stripos($nama_tipe, 'deluxe') !== false || $id_tipe == 1) {
    $ukuran_ruangan = "20 m²"; // Ukuran lebih besar untuk Deluxe
} else {
    $ukuran_ruangan = "12 m²"; // Ukuran untuk Standard / tipe lainnya
}

// Pecah string fasilitas dari database (dipisahkan koma) menjadi array otomatis
$fasilitas_raw = !empty($data['fasilitas']) ? explode(',', $data['fasilitas']) : ['WiFi', 'Kasur', 'Lemari'];

// Peta file gambar PNG di folder assets/img/ berdasarkan kata kunci fasilitas
$icon_map = [
    'wifi'   => 'wifi.png',
    'dapur'  => 'dapur.png',
    'parkir' => 'parkir.png',
    'mandi'  => 'kamarmandi.png',
    'ac'     => 'ac.png',
    'cctv'   => 'cctv.png',
    'tamu'   => 'tamu.png',
    'kunci'  => 'key.png'
];
$default_icon = 'star.png'; // Ikon default jika kata kunci tidak ada di daftar

$list_fasilitas = [];
foreach ($fasilitas_raw as $item) {
    $nama_fac = trim($item);
    if ($nama_fac === '') continue;

    $icon_terpilih = $default_icon;
    foreach ($icon_map as $keyword => $filename) {
        if (stripos($nama_fac, $keyword) !== false) {
            $icon_terpilih = $filename;
            break;
        }
    }
    $list_fasilitas[$nama_fac] = $icon_terpilih;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kamar - Kos Aqsya Residence</title>

    <link rel="stylesheet" href="assets/css/global.css" />
    <link rel="stylesheet" href="assets/css/detail.css" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" />
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>

<body>
    <?php render_flash_notif(); ?>
    <div class="dashboard-user1 detail-page">
        <header class="detail-header" style="display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php" class="logo-area" style="text-decoration: none; display: flex; align-items: center;">
                <div class="key">
                    <img src="assets/img/key.png" alt="Logo" class="icon" style="width: 24px; height: 24px; filter: brightness(0) invert(1);">
                </div>
                <h1 class="logo-text">Kos Aqsya Residence</h1>
            </a>
            <?php if (isset($_SESSION['id_user'])) : ?>
                <?php render_notif_bell($koneksi, $_SESSION['akses'] ?? 'penghuni', (int)$_SESSION['id_user'], ''); ?>
            <?php endif; ?>
        </header>

        <main class="detail-container">

            <a href="index.php" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="css-i6dzq1">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Kembali
            </a>

            <div class="detail-grid">
                <div class="left-col">
                    <?php
                    if (stripos($nama_tipe, 'deluxe') !== false || $id_tipe == 1) {
                        $default_foto_1 = 'bedroom_D1.jpg';
                        $default_foto_2 = 'bedroom_D2.png';
                    } else {
                        $default_foto_1 = 'bedroom_S1.jpeg';
                        $default_foto_2 = 'bedroom_S2.jpeg';
                    }

                    // Pakai foto dari database jika sudah diisi, kalau kosong pakai default di atas
                    $foto_utama = !empty($data['foto_1']) ? $data['foto_1'] : $default_foto_1;
                    $foto_kedua = !empty($data['foto_2']) ? $data['foto_2'] : $default_foto_2;
                    ?>

                    <section class="gallery-section">
                        <div class="main-image">
                            <img src="assets/img/<?= htmlspecialchars($foto_utama); ?>" alt="Main Room" />
                        </div>

                        <div class="thumbnail-list">
                            <div class="thumb active">
                                <img src="assets/img/<?= htmlspecialchars($foto_utama); ?>" alt="Thumb 1" />
                            </div>
                            <div class="thumb">
                                <img src="assets/img/<?= htmlspecialchars($foto_kedua); ?>" alt="Thumb 2" />
                            </div>
                        </div>
                    </section>

                    <section class="info-card">
                        <div class="room-title-area">
                            <div class="title-left">
                                <h2 class="room-name"><?php echo htmlspecialchars($nama_tipe); ?></h2>
                                <div class="location-detail">
                                    <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="css-i6dzq1">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <span>Kaliwungu</span>
                                </div>
                            </div>
                            <div class="rating-box">
                                <div class="rating-score">
                                    <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="#ffc107" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                    </svg>
                                    <span><?= $rata_rating; ?></span>
                                </div>
                                <div class="rating-count"><?= $total_ulasan; ?> Reviews</div>
                            </div>
                        </div>
                    </section>

                    <section class="info-card">
                        <h3 class="section-title">Informasi Kamar</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-icon">
                                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="css-i6dzq1">
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="9" cy="7" r="4"></circle>
                                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                    </svg>
                                </div>
                                <div class="info-text">
                                    <div class="info-label">Kapasitas</div>
                                    <div class="info-val">1 person</div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-icon">
                                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="css-i6dzq1">
                                        <polyline points="15 3 21 3 21 9"></polyline>
                                        <polyline points="9 21 3 21 3 15"></polyline>
                                        <line x1="21" y1="3" x2="14" y2="10"></line>
                                        <line x1="3" y1="21" x2="10" y2="14"></line>
                                    </svg>
                                </div>
                                <div class="info-text">
                                    <div class="info-label">Ukuran Ruangan</div>
                                    <div class="info-val"><?= htmlspecialchars($ukuran_ruangan); ?></div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-icon">
                                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="css-i6dzq1">
                                        <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                                    </svg>
                                </div>
                                <div class="info-text">
                                    <div class="info-label">Kamar Tipe</div>
                                    <div class="info-val">Single</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="info-card">
                        <h3 class="section-title">Deskripsi</h3>
                        <p class="description-text">
                            <?php echo htmlspecialchars($txt_deskripsi); ?>
                        </p>
                    </section>

                    <section class="info-card">
                        <h3 class="section-title">Fasilitas</h3>
                        <div class="facility-grid">
                            <?php foreach ($list_fasilitas as $nama_fac => $icon_file) : ?>
                                <div class="fac-item">
                                    <img src="assets/img/<?= htmlspecialchars($icon_file); ?>" alt="<?= htmlspecialchars($nama_fac); ?>" style="width: 32px !important; height: 32px !important; max-width: none !important; object-fit: contain;"> <span><?= htmlspecialchars($nama_fac); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>

                <div class="right-col">
                    <div class="booking-card">
                        <div class="price-header">
                            <h2>Rp <?php echo number_format($harga_tipe, 0, ',', '.'); ?></h2>
                            <span>per bulan</span>
                        </div>

                        <div class="booking-details">
                            <div class="detail-box">
                                <div class="box-label">Minimal Tinggal</div>
                                <div class="box-val">1 Month</div>
                            </div>
                            <div class="detail-box">
                                <div class="box-label">Deposit</div>
                                <div class="box-val">Rp 500.000</div>
                            </div>
                        </div>

                        <?php if (isset($_SESSION['id_user'])) : ?>
                            <?php if ($sudah_punya_kamar) : ?>
                                <button class="btn-pesan"
                                    style="background: #ef4444; color: white; cursor: not-allowed;"
                                    onclick="window.showAppToast && window.showAppToast('Anda tidak bisa memesan lagi! Akun Anda memiliki pesanan kos yang masih aktif.', 'warning')" disabled>
                                    Sudah Memiliki Kamar
                                </button>
                            <?php elseif ($jml_tersedia_tipe <= 0) : ?>
                                <button class="btn-pesan"
                                    style="background: #9CA3AF; color: white; cursor: not-allowed;" disabled>
                                    Kamar Tipe Ini Penuh
                                </button>
                            <?php else : ?>
                                <?php $booking_url = 'booking.php?id_tipe=' . urlencode((string)$id_tipe) . ($id_kamar_req > 0 ? '&id_kamar=' . $id_kamar_req : ''); ?>
                                <button class="btn-pesan"
                                    onclick="window.location.href='<?php echo $booking_url; ?>'"
                                    style="cursor: pointer;">
                                    Pesan Sekarang
                                </button>
                            <?php endif; ?>
                        <?php else : ?>
                            <button class="btn-pesan"
                                onclick="window.location.href='login.php?pesan=wajib_login'"
                                style="cursor: pointer; background: #6c757d;">
                                Login untuk Memesan
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- KARTU ULASAN PENGHUNI DI BAWAH PESAN SEKARANG -->
                    <div class="info-card" style="margin-top: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                            <h3 class="section-title" style="margin: 0;">Ulasan Penghuni</h3>
                            <span style="font-size: 13px; font-weight: 700; color: #D97706; background: #FEF3C7; padding: 4px 10px; border-radius: 20px;">
                                ★ <?= $rata_rating; ?> (<?= $total_ulasan; ?>)
                            </span>
                        </div>

                        <?php if ($q_daftar_ulasan && mysqli_num_rows($q_daftar_ulasan) > 0) : ?>
                            <div style="display: flex; flex-direction: column; gap: 12px; max-height: 360px; overflow-y: auto; padding-right: 4px;">
                                <?php while ($ul = mysqli_fetch_assoc($q_daftar_ulasan)) : ?>
                                    <div style="padding: 12px; background: #F9FAFB; border-radius: 10px; border: 1px solid #F3F4F6;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                            <strong style="font-size: 13px; color: #111827;"><?= htmlspecialchars($ul['username'] ?? $ul['nama'] ?? 'Penghuni'); ?></strong>
                                            <span style="color: #F59E0B; font-size: 12px; font-weight: 700;">
                                                <?= str_repeat('★', (int)$ul['rating']); ?>
                                            </span>
                                        </div>
                                        <p style="margin: 0 0 6px 0; font-size: 12.5px; color: #4B5563; line-height: 1.4;">
                                            <?= htmlspecialchars($ul['komentar'] ?: 'Kamar nyaman dan bersih.'); ?>
                                        </p>
                                        <small style="color: #9CA3AF; font-size: 11px;">
                                            <?= date('d M Y', strtotime($ul['tgl_ulasan'])); ?>
                                        </small>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else : ?>
                            <div style="text-align: center; padding: 20px 10px; color: #9CA3AF; font-size: 13px; background: #F9FAFB; border-radius: 10px;">
                                Belum ada ulasan untuk tipe kamar ini.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                </div>

            </div>
        </main>
    </div>

    <script>
        const allThumbnails = document.querySelectorAll('.thumb');
        const displayImage = document.querySelector('.main-image img');

        allThumbnails.forEach(item => {
            item.addEventListener('click', function() {
                allThumbnails.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const clickedImgSrc = this.querySelector('img').getAttribute('src');
                displayImage.src = clickedImgSrc;
            });
        });
    </script>
</body>

</html>