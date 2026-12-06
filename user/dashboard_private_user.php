<?php
session_start();
include '../koneksi.php';
include '../includes/notifikasi.php';
/** @var mysqli $koneksi */


if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int)$_SESSION['id_user'];
$akses   = $_SESSION['akses'];
$nama    = $_SESSION['nama'] ?? 'User';

if ($akses === 'penghuni') {
    $data = q_row(q($koneksi, "SELECT nama FROM customer WHERE id_user = ?", 'i', $id_user));
    if ($data) {
        $nama = $data['nama'];
    }
}


$query_cek_customer = mysqli_query($koneksi, "SELECT nama, no_ktp, no_hp FROM customer WHERE id_user = '$id_user'");
$data_customer = mysqli_fetch_assoc($query_cek_customer);

$no_ktp = $data_customer['no_ktp'] ?? null;
$no_telp = $data_customer['no_hp'] ?? '-'; // Perbaikan variabel biar gak typo no_telp/no_hp

$booking = null;
$keluhan = null;

$query_booking = mysqli_query($koneksi, "SELECT pesanan.*, kamar.id_tipe, kamar.nomor_kamar, tipe_kamar.nama_tipe, tipe_kamar.harga, transaksi.tgl_masuk, transaksi.periode, transaksi.jml_bayar, transaksi.bukti_transaksi, transaksi.status_transaksi
    FROM pesanan 
    JOIN kamar ON pesanan.id_kamar = kamar.id_kamar 
    JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe 
    LEFT JOIN transaksi ON pesanan.id_pesanan = transaksi.id_pesanan
    WHERE pesanan.no_ktp = '$no_ktp' 
      AND pesanan.status_pesanan IN ('lunas', 'pending', 'selesai', 'batal') 
    ORDER BY pesanan.id_pesanan DESC LIMIT 1");
$booking = mysqli_fetch_assoc($query_booking);

if (!empty($booking)) {
    $periode_bulan = (int)($booking['periode'] ?? 1);
    $tgl_masuk = $booking['tgl_masuk'];

    $tgl_masuk_dt = new DateTime($tgl_masuk);
    $tgl_selesai = clone $tgl_masuk_dt;
    $tgl_selesai->modify('+' . $periode_bulan . ' month');

    $today = new DateTime();
    $diff = $today->diff($tgl_selesai);
    $sisa_hari = (int)$diff->format('%r%a');
}



// Mengambil data semua keluhan milik customer yang login
$query_keluhan = mysqli_query($koneksi, "SELECT pengaduan.*, kamar.nomor_kamar, tipe_kamar.nama_tipe 
        FROM pengaduan 
        JOIN kamar ON pengaduan.id_kamar = kamar.id_kamar 
        JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe 
        WHERE pengaduan.no_ktp = '$no_ktp' 
        ORDER BY tgl_lapor DESC");

// Ambil riwayat rating milik user ini
$query_rating = mysqli_query($koneksi, "SELECT u.*, tk.nama_tipe, k.nomor_kamar 
    FROM ulasan u
    JOIN tipe_kamar tk ON u.id_tipe = tk.id_tipe
    JOIN pesanan p ON u.id_pesanan = p.id_pesanan
    JOIN kamar k ON p.id_kamar = k.id_kamar
    WHERE u.no_ktp = '$no_ktp'
    ORDER BY u.tgl_ulasan DESC");

// Cek apakah pesanan terakhir sudah pernah dirating
$rating_pesanan_ini = null;
if (!empty($booking)) {
    $id_p = (int)$booking['id_pesanan'];
    $q_cek_r = mysqli_query($koneksi, "SELECT * FROM ulasan WHERE id_pesanan = '$id_p'");
    $rating_pesanan_ini = mysqli_fetch_assoc($q_cek_r);
}

$sudah_ajukan_keluar = false;
if (!empty($booking) && $booking['status_pesanan'] == 'lunas') {
    $id_kmr = $booking['id_kamar'];
    $cek_keluar = mysqli_query($koneksi, "SELECT id_pengaduan FROM pengaduan 
        WHERE no_ktp = '$no_ktp' 
          AND id_kamar = '$id_kmr' 
          AND subjek LIKE '%Pengajuan Keluar%' 
          AND status_pengaduan IN ('menunggu', 'proses')");
    if ($cek_keluar && mysqli_num_rows($cek_keluar) > 0) {
        $sudah_ajukan_keluar = true;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Saya - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/dashboard_private_user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
</head>

<body>
    <?php render_flash_notif(); ?>

    <header style="display: flex; align-items: center; justify-content: space-between; padding: 16px 40px; border-bottom: 1px solid #E5E7EB; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center;">
            <div style="background-color: #81A6C6; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                <a href="../index.php" style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%;">
                    <img src="../assets/img/key.png" alt="Logo" style="width: 18px; filter: brightness(0) invert(1);">
                </a>
            </div>
            <h1 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #81A6C6; letter-spacing: -0.02em;">Kos Aqsya Residence</h1>
        </div>
        <div style="display: flex; align-items: center; gap: 12px;">
            <?php render_notif_bell($koneksi, 'penghuni', $id_user, '../'); ?>
        </div>
    </header>

    <div class="main-content">
        <a href="../index.php" style="color: #6B7280; text-decoration: none; display: inline-flex; align-items: center; margin-bottom: 24px; font-size: 14px; font-weight: 500;">
    <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Kembali ke Beranda
</a>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div>
                <h2 class="dashboard-title" style="margin-bottom: 4px;">Dashboard Saya</h2>
                <p class="dashboard-subtitle" style="margin-bottom: 0;">Pantau pesanan kamar dan sampaikan keluhan Anda di sini.</p>
            </div>
            <a href="profil_user.php" style="background: #fff; color: #374151; border: 1px solid #D1D5DB; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-user-cog" style="color: #81A6C6;"></i> Edit Profil & Password
            </a>
        </div>

        <h3>Pesanan Saya</h3>
        <?php if (!empty($no_ktp) && !empty($booking)) : ?>
            <?php
            $periode_bulan = max(1, (int)($booking['periode'] ?? 1));
            $tgl_masuk_val = (!empty($booking['tgl_masuk']) && $booking['tgl_masuk'] !== '0000-00-00') ? $booking['tgl_masuk'] : $booking['tgl_pesan'];
            $tgl_masuk_dt  = new DateTime($tgl_masuk_val);
            $tgl_selesai   = clone $tgl_masuk_dt;
            $tgl_selesai->modify('+' . $periode_bulan . ' month');
            $total_tagihan_pesanan = (!empty($booking['jml_bayar']) && (float)$booking['jml_bayar'] > 0)
                ? (float)$booking['jml_bayar']
                : ((float)($booking['harga'] ?? 0) * $periode_bulan);
            if (!empty($booking['tgl_masuk']) && $booking['tgl_masuk'] !== '0000-00-00') {
                $today     = new DateTime();
                $diff      = $today->diff($tgl_selesai);
                $sisa_hari = (int)$diff->format('%r%a');
            } else {
                $sisa_hari = null;
            }
            ?>
            <div class="card-box">
                <div class="card-top">
                    <div>
                        <div class="booking-id">Booking #<?= $booking['id_pesanan']; ?></div>
                        <div class="booking-date">
                            <i class="far fa-calendar"></i>
                            <span>
                                Check-in: <?= $tgl_masuk_dt->format('d M Y'); ?> &bull;
                                Check-out: <?= $tgl_selesai->format('d M Y'); ?> &bull;
                                Durasi: <?= $periode_bulan; ?> Bulan
                            </span>
                        </div>
                    </div>
                    <?php
                    $status = $booking['status_pesanan'];

                    // Logika badge dinamis
                    if ($status == 'lunas') {
                        if ($sisa_hari !== null && $sisa_hari <= 0) {
                            echo '<span class="badge-confirm" style="background:#EF4444; color:#fff;">Masa Habis / Jatuh Tempo</span>';
                        } else {
                            echo '<span class="badge-confirm" style="background:#10B981; color:#fff;">Terkonfirmasi</span>';
                        }
                    } elseif ($status == 'pending') {
                        $bukti_user = $booking['bukti_transaksi'] ?? '';
                        if ($bukti_user === 'MENUNGGU_BAYAR') {
                            echo '<span class="badge-confirm" style="background:#2563EB; color:#FFFFFF;">Disetujui - Silakan Bayar</span>';
                        } elseif (!empty($bukti_user)) {
                            echo '<span class="badge-confirm" style="background:#F59E0B; color:#FFFFFF;">Menunggu Verifikasi Bayar</span>';
                        } else {
                            echo '<span class="badge-confirm" style="background:#6B7280; color:#FFFFFF;">Menunggu Persetujuan Admin</span>';
                        }
                    } elseif ($status == 'selesai') {
                        echo '<span class="badge-confirm" style="background:#6B7280; color:#FFFFFF;">Kadaluwarsa</span>';
                    } elseif ($status == 'batal') {
                        echo '<span class="badge-confirm" style="background:#DC2626; color:#FFFFFF;">Ditolak</span>';
                    } else {
                        echo '<span class="badge-confirm" style="background:#6B7280; color:#FFFFFF;">Proses</span>';
                    }
                    ?>
                </div>

                <div class="grid-info" style="position: relative;">
                    <div>
                        <div class="info-label">Nama Penghuni</div>
                        <div class="info-value"><?= htmlspecialchars($data_customer['nama'] ?? 'User'); ?></div>
                    </div>
                    <div>
                        <div class="info-label">Nomor Telepon</div>
                        <div class="info-value"><?= htmlspecialchars($data_customer['no_hp'] ?? '-'); ?></div>
                    </div>
                    <div>
                        <div class="info-label">Kamar</div>
                        <div class="info-value"><?= htmlspecialchars($booking['nama_tipe'] . ' - ' . $booking['nomor_kamar']); ?></div>
                    </div>
                    <div>
                        <div class="info-label">Total Price (<?= $periode_bulan; ?> Bulan)</div>
                        <div class="info-value price-value">Rp <?= number_format($total_tagihan_pesanan, 0, ',', '.'); ?></div>
                        <?php if ($periode_bulan > 1) : ?>
                            <div style="font-size: 11px; color: #6B7280;">Rp <?= number_format((float)($booking['harga'] ?? 0), 0, ',', '.'); ?> / bln &times; <?= $periode_bulan; ?></div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top: 15px; margin-bottom: 10px; font-size: 12px; font-weight: 600; color: #6B7280; background: #F3F4F6; padding: 4px 8px; border-radius: 6px; width: fit-content;">
                        <?php if ($sisa_hari !== null && $booking['status_pesanan'] == 'lunas') : ?>
                            <div style="font-size: 12px; font-weight: 600; color: #6B7280; background: #F3F4F6; padding: 6px 12px; border-radius: 6px;">
                                <i class="far fa-clock"></i>
                                <?php
                                if ($sisa_hari < 0) echo "Telah Berakhir";
                                elseif ($sisa_hari == 0) echo "Habis Hari Ini";
                                else echo $sisa_hari . " Hari Lagi";
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($booking['status_pesanan'] == 'lunas') : ?>
                    <?php if ($sisa_hari !== null && $sisa_hari <= 0) : ?>
                        <div style="background: #FEF2F2; padding: 14px; border-radius: 8px; font-size: 13px; color: #991B1B; border: 1px solid #FECACA; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <i class="fas fa-exclamation-triangle"></i> <strong>Masa tinggal Anda telah habis!</strong> Silakan lakukan pembayaran perpanjangan sewa untuk melanjutkan hunian dan mengakses fitur keluhan.
                            </div>
                            <a href="../booking.php?id_tipe=<?= $booking['id_tipe']; ?>&perpanjang=1" style="background: #DC2626; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; white-space: nowrap;">
                                <i class="fas fa-credit-card"></i> Bayar / Perpanjang Sewa
                            </a>
                        </div>
                    <?php else : ?>
                        <a href="pengaduan.php?id_kamar=<?= $booking['id_kamar']; ?>" class="btn-complaint" style="text-decoration: none; display: inline-block; text-align: center;">
                            <i class="fas fa-exclamation-circle"></i> Tambahkan Pengaduan
                        </a>
                    <?php endif; ?>
                <?php elseif ($booking['status_pesanan'] == 'selesai') : ?>
                    <div style="background: #FEF2F2; padding: 14px; border-radius: 8px; font-size: 13px; color: #991B1B; border: 1px solid #FECACA; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <i class="fas fa-info-circle"></i> Masa sewa kamar ini sudah selesai. Ingin menyewa lagi?
                        </div>
                        <a href="../index.php" style="background: #81A6C6; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px;">
                            Pesan Kamar Baru
                        </a>
                    </div>
                <?php elseif ($booking['status_pesanan'] == 'batal' || ($booking['status_transaksi'] ?? '') == 'ditolak') : ?>
                    <div style="background: #FEF2F2; padding: 14px; border-radius: 8px; font-size: 13px; color: #991B1B; border: 1px solid #FECACA; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <i class="fas fa-times-circle"></i> <strong>Pengajuan / Pembayaran Anda ditolak oleh admin.</strong> Silakan lakukan pemesanan ulang untuk memilih kamar yang tersedia.
                        </div>
                        <a href="../index.php" style="background: #DC2626; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; white-space: nowrap;">
                            <i class="fas fa-redo"></i> Booking Ulang
                        </a>
                    </div>
                <?php else : ?>
                    <?php $bukti_user = $booking['bukti_transaksi'] ?? ''; ?>
                    <?php if ($bukti_user === 'MENUNGGU_BAYAR') : ?>
                        <div style="background: #EFF6FF; padding: 14px; border-radius: 8px; font-size: 13px; color: #1E40AF; border: 1px solid #BFDBFE; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <i class="fas fa-check-circle"></i> <strong>Pengajuan kamar disetujui!</strong> Silakan selesaikan pembayaran dan unggah bukti transfer Anda.
                            </div>
                            <a href="../pembayaran.php?id_pesanan=<?= $booking['id_pesanan']; ?>" style="background: #2563EB; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; white-space: nowrap;">
                                <i class="fas fa-credit-card"></i> Lanjut Pembayaran
                            </a>
                        </div>
                    <?php elseif (!empty($bukti_user)) : ?>
                        <div style="background: #FFFBEB; padding: 12px; border-radius: 8px; font-size: 13px; color: #92400E; border: 1px solid #FDE68A; margin-top: 10px;">
                            <i class="fas fa-clock"></i> Bukti pembayaran telah diunggah dan sedang diverifikasi oleh admin.
                        </div>
                    <?php else : ?>
                        <div style="background: #F3F4F6; padding: 12px; border-radius: 8px; font-size: 13px; color: #374151; border: 1px solid #D1D5DB; margin-top: 10px;">
                            <i class="fas fa-info-circle"></i> Pengajuan pesanan Anda sedang ditinjau oleh admin. Tombol pembayaran akan muncul setelah disetujui.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <p class="empty-text" style="margin-top: -10px; margin-bottom: 30px;">Anda belum melakukan riwayat pesanan</p>
        <?php endif; ?>

        <h3>Pengaduan Saya</h3>
        <?php if (!empty($booking)) : ?>
            <?php if ($query_keluhan && mysqli_num_rows($query_keluhan) > 0) : ?>
                <?php while ($row_keluhan = mysqli_fetch_assoc($query_keluhan)) : ?>
                    <div class="card-box" style="margin-bottom: 16px;">
                        <div class="card-top" style="margin-bottom: 12px;">
                            <div class="keluhan-title"><?= htmlspecialchars($row_keluhan['subjek'] ?: 'Keluhan Tanpa Subjek'); ?></div>
                            <?php
                            $status = strtolower($row_keluhan['status_pengaduan'] ?? 'menunggu');
                            if ($status == 'menunggu') {
                                echo '<div class="badge-menunggu">Menunggu</div>';
                            } elseif ($status == 'proses') {
                                echo '<div class="badge-proses">Sedang Diproses</div>';
                            } elseif ($status == 'selesai') {
                                echo '<div class="badge-selesai">Selesai</div>';
                            }
                            ?>
                        </div>

                        <div class="keluhan-room">
                            <i class="fas fa-door-open"></i> <?= htmlspecialchars($row_keluhan['nama_tipe'] . ' - Room ' . $row_keluhan['nomor_kamar']); ?>
                        </div>

                        <div class="keluhan-desc">
                            <?= htmlspecialchars($row_keluhan['deskripsi'] ?? ''); ?>
                        </div>

                        <div class="keluhan-date">
                            Dikirim pada <?= htmlspecialchars(date('d/m/Y', strtotime($row_keluhan['tgl_lapor']))); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="card-box empty-state" style="text-align: center; padding: 40px 20px; border: 1px dashed #D1D5DB; border-radius: 8px;">
                    <i class="fas fa-comment-slash" style="font-size: 36px; color: #D1D5DB; margin-bottom: 16px; display: block;"></i>
                    <p class="empty-text" style="margin: 0; color: #6B7280; font-size: 14px; font-weight: 500;">Belum ada keluhan yang diajukan.</p>
                    <p style="margin: 4px 0 0 0; color: #9CA3AF; font-size: 12px;">Jika Anda mengalami kendala di kamar Anda, silakan tambahkan pengaduan menggunakan tombol di atas.</p>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="card-box empty-state" style="text-align: center; padding: 40px 20px; border: 1px dashed #D1D5DB; border-radius: 8px;">
                <i class="fas fa-lock" style="font-size: 36px; color: #D1D5DB; margin-bottom: 16px; display: block;"></i>
                <p class="empty-text" style="margin: 0; color: #6B7280; font-size: 14px; font-weight: 500;">Fitur Keluhan Dikunci</p>
                <p style="margin: 4px 0 0 0; color: #9CA3AF; font-size: 12px;">Lakukan pemesanan kamar terlebih dahulu untuk bisa memberikan pengaduan.</p>
            </div>
        <?php endif; ?>

         <!-- SECTION RATING & ULASAN SAYA -->
        <h3>Rating & Ulasan Saya</h3>
        <?php if (!empty($booking) && in_array($booking['status_pesanan'], ['lunas', 'selesai'])) : ?>
            <div class="card-box" style="margin-bottom: 24px;">
                <h4 style="margin: 0 0 6px 0; font-size: 15px; color: #111827;">
                    <?= $rating_pesanan_ini ? 'Edit Rating Kamar Anda' : 'Beri Rating untuk ' . htmlspecialchars($booking['nama_tipe'] . ' - ' . $booking['nomor_kamar']); ?>
                </h4>
                <p style="margin: 0 0 14px 0; font-size: 12px; color: #6B7280;">Penilaian Anda membantu calon penghuni lain memilih kamar.</p>

                <form action="proses_rating.php" method="POST">
                    <input type="hidden" name="id_pesanan" value="<?= $booking['id_pesanan']; ?>">
                    <input type="hidden" name="id_tipe" value="<?= $booking['id_tipe']; ?>">
                    <input type="hidden" name="no_ktp" value="<?= htmlspecialchars($no_ktp); ?>">

                    <div style="margin-bottom: 12px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #374151;">Pilih Bintang</label>
                        <select name="rating" required style="padding: 9px 12px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 14px; width: 100%; max-width: 260px;">
                            <?php $r_val = $rating_pesanan_ini['rating'] ?? 5; ?>
                            <option value="5" <?= $r_val == 5 ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ (5 - Sangat Memuaskan)</option>
                            <option value="4" <?= $r_val == 4 ? 'selected' : ''; ?>>⭐⭐⭐⭐ (4 - Bagus)</option>
                            <option value="3" <?= $r_val == 3 ? 'selected' : ''; ?>>⭐⭐⭐ (3 - Cukup)</option>
                            <option value="2" <?= $r_val == 2 ? 'selected' : ''; ?>>⭐⭐ (2 - Kurang)</option>
                            <option value="1" <?= $r_val == 1 ? 'selected' : ''; ?>>⭐ (1 - Buruk)</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 14px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #374151;">Ulasan / Komentar</label>
                        <textarea name="komentar" rows="2" placeholder="Ceritakan pengalaman Anda tinggal di kamar ini..." style="width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 8px; font-family: inherit; box-sizing: border-box;"><?= htmlspecialchars($rating_pesanan_ini['komentar'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" name="kirim_rating" style="background: #F59E0B; color: #fff; border: none; padding: 9px 18px; border-radius: 8px; font-weight: 600; font-size: 13px; cursor: pointer;">
                        <i class="fas fa-star"></i> <?= $rating_pesanan_ini ? 'Perbarui Rating' : 'Kirim Rating'; ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <!-- RIWAYAT RATING YANG PERNAH DIKIRIM -->
        <?php if ($query_rating && mysqli_num_rows($query_rating) > 0) : ?>
            <?php while ($row_r = mysqli_fetch_assoc($query_rating)) : ?>
                <div class="card-box" style="margin-bottom: 14px; background: #FFFBEB; border: 1px solid #FDE68A;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <strong style="font-size: 14px; color: #111827;"><?= htmlspecialchars($row_r['nama_tipe'] . ' - ' . $row_r['nomor_kamar']); ?></strong>
                        <span style="color: #D97706; font-weight: 700; font-size: 14px;">
                            <?= str_repeat('★', (int)$row_r['rating']) . str_repeat('☆', 5 - (int)$row_r['rating']); ?> (<?= $row_r['rating']; ?>.0)
                        </span>
                    </div>
                    <?php if (!empty($row_r['komentar'])) : ?>
                        <p style="margin: 0 0 6px 0; font-size: 13px; color: #374151;">"<?= htmlspecialchars($row_r['komentar']); ?>"</p>
                    <?php endif; ?>
                    <div style="font-size: 11px; color: #6B7280;">Diulas pada <?= date('d/m/Y', strtotime($row_r['tgl_ulasan'])); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else : ?>
            <p class="empty-text" style="margin-top: -10px; margin-bottom: 30px;">Belum ada riwayat rating. Rating dapat diberikan setelah pesanan Anda dikonfirmasi (lunas).</p>
        <?php endif; ?>

        <?php if (!empty($booking) && $booking['status_pesanan'] == 'lunas') : ?>
            <div style="margin-top: 50px; padding-top: 25px; border-top: 1px solid #E5E7EB; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h4 style="margin: 0 0 4px 0; font-size: 14px; color: #4B5563;">Berhenti Menyewa / Pindah Kos?</h4>
                    <p style="margin: 0; font-size: 12px; color: #9CA3AF;">Pengajuan keluar kamar memerlukan konfirmasi dan pengecekan kamar oleh admin terlebih dahulu.</p>
                </div>

                <?php if ($sudah_ajukan_keluar) : ?>
                    <span style="background: #FEF3C7; color: #92400E; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; border: 1px solid #FDE68A;">
                        <i class="fas fa-clock"></i> Menunggu Persetujuan Keluar
                    </span>
                <?php else : ?>
                    <button type="button" onclick="document.getElementById('modalKeluar').style.display='flex'" style="background: #FFF; color: #DC2626; border: 1px solid #FCA5A5; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-door-open"></i> Ajukan Keluar Kamar
                    </button>
                <?php endif; ?>
            </div>


            <!-- Modal Form Pengajuan Keluar -->
            <div id="modalKeluar" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
                <div style="background: #fff; padding: 25px; border-radius: 16px; width: 100%; max-width: 420px; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                    <h3 style="margin: 0 0 8px 0; font-size: 18px; color: #111827;">Pengajuan Keluar Kamar</h3>
                    <p style="margin: 0 0 16px 0; font-size: 13px; color: #6B7280;">Admin akan meninjau pengajuan Anda sebelum kamar dikosongkan.</p>

                    <form action="proses_keluar_kamar.php" method="POST">
                        <input type="hidden" name="id_kamar" value="<?= $booking['id_kamar']; ?>">
                        <input type="hidden" name="no_ktp" value="<?= htmlspecialchars($no_ktp); ?>">

                        <div style="margin-bottom: 14px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Rencana Tanggal Keluar</label>
                            <input type="date" name="tgl_keluar" value="<?= date('Y-m-d'); ?>" required style="width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 8px; font-family: inherit;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Alasan / Catatan untuk Admin</label>
                            <textarea name="alasan" rows="3" placeholder="Contoh: Masa kuliah/kerja sudah selesai, rencana pindah tanggal..." required style="width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 8px; font-family: inherit;"></textarea>
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" onclick="document.getElementById('modalKeluar').style.display='none'" style="padding: 9px 16px; border: 1px solid #D1D5DB; background: #F9FAFB; color: #374151; border-radius: 8px; font-weight: 600; cursor: pointer;">Batal</button>
                            <button type="submit" style="padding: 9px 16px; border: none; background: #DC2626; color: #fff; border-radius: 8px; font-weight: 600; cursor: pointer;">Kirim Pengajuan</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

   <!-- FLOATING WHATSAPP ADMIN -->
    <?php
    $no_wa_admin = "6288227223031";
    $nama_wa     = isset($nama) ? $nama : 'Penghuni';
    $pesan_wa    = urlencode("Halo Admin Kos Aqsya Residence, saya " . $nama_wa . " ingin bertanya mengenai kos.");
    ?>
    <a href="https://wa.me/<?= $no_wa_admin; ?>?text=<?= $pesan_wa; ?>" 
       target="_blank" 
       title="Chat Admin via WhatsApp"
       style="position: fixed; bottom: 25px; right: 25px; width: 56px; height: 56px; background-color: #25D366; color: #ffffff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; box-shadow: 0 4px 14px rgba(37, 211, 102, 0.4); z-index: 9998; text-decoration: none; transition: transform 0.2s ease;"
       onmouseover="this.style.transform='scale(1.1)'" 
       onmouseout="this.style.transform='scale(1)'">
        <i class="fab fa-whatsapp"></i>
    </a>

</body>
</html>