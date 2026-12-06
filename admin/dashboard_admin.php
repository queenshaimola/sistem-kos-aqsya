<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */

if (!isset($_SESSION['akses']) || $_SESSION['akses'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$bulan_ini = date('m');
$tahun_ini = date('Y');

$query_all = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kamar");
$total_kamar = mysqli_fetch_assoc($query_all)['total'] ?? 0;

// 2. Hitung jumlah kamar yang statusnya memang sudah terisi/booked
// Note: Sesuaikan kata 'Terisi' dengan string status yang lu pakai di database (misal 'Penuh' atau 'Terisi')
$query_terisi = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kamar WHERE status_kamar = 'Terisi'");
$total_terisi = mysqli_fetch_assoc($query_terisi)['total'] ?? 0;

// 3. LOGIKA OTOMATIS: Kamar kosong adalah sisa dari total kamar dikurangi yang terisi
$total_kosong = $total_kamar - $total_terisi;

$query_user = mysqli_query($koneksi, "SELECT COUNT(DISTINCT no_ktp) as total FROM kamar WHERE no_ktp IS NOT NULL AND no_ktp != ''");
$total_user = mysqli_fetch_assoc($query_user)['total'] ?? 0;

$query_user_baru = mysqli_query($koneksi, "
    SELECT COUNT(DISTINCT no_ktp) as total FROM pesanan 
    WHERE MONTH(tgl_pesan) = '$bulan_ini' 
    AND YEAR(tgl_pesan) = '$tahun_ini'");
$user_baru = mysqli_fetch_assoc($query_user_baru)['total'] ?? 0;

$query_pendapatan = mysqli_query($koneksi, "
    SELECT SUM(IFNULL(t.jml_bayar, 1000000)) as total 
    FROM pesanan p 
    LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan 
    WHERE p.status_pesanan = 'lunas' OR t.status_transaksi = 'lunas'");
$total_pendapatan = mysqli_fetch_assoc($query_pendapatan)['total'] ?? 0;

// 1. Hitung statistik pembayaran lunas vs total tagihan
$query_stat_bayar = mysqli_query($koneksi, "
    SELECT 
        SUM(CASE WHEN p.status_pesanan = 'lunas' OR t.status_transaksi = 'lunas' THEN 1 ELSE 0 END) as lunas,
        COUNT(p.id_pesanan) as total_tagihan
    FROM pesanan p
    LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan");
$stat_bayar    = mysqli_fetch_assoc($query_stat_bayar);
$jml_lunas     = $stat_bayar['lunas'] ?? 0;
$total_tagihan = $stat_bayar['total_tagihan'] ?? 0;

// 2. Hitung total rupiah tunggakan (Pesanan pending + Kontrak aktif lewat jatuh tempo)
$query_tunggakan = mysqli_query($koneksi, "
    SELECT 
        (SELECT IFNULL(SUM(IFNULL(t.jml_bayar, tk.harga)), 0)
         FROM pesanan p 
         JOIN kamar k ON p.id_kamar = k.id_kamar
         JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
         LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan 
         WHERE LOWER(p.status_pesanan) = 'pending' AND (t.status_transaksi IS NULL OR LOWER(t.status_transaksi) = 'pending'))
        +
        (SELECT IFNULL(SUM(tk.harga), 0)
         FROM pesanan p
         JOIN kamar k ON p.id_kamar = k.id_kamar
         JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
         JOIN transaksi t ON p.id_pesanan = t.id_pesanan
         WHERE LOWER(p.status_pesanan) = 'lunas' 
         AND LOWER(k.status_kamar) = 'terisi'
         AND k.no_ktp = p.no_ktp
         AND DATEDIFF(DATE_ADD(IFNULL(t.tgl_masuk, p.tgl_pesan), INTERVAL t.periode MONTH), CURDATE()) < 0
         AND NOT EXISTS (
             SELECT 1 FROM pengaduan pg 
             WHERE pg.no_ktp = p.no_ktp 
             AND pg.id_kamar = p.id_kamar 
             AND pg.subjek LIKE '%Pengajuan Keluar%' 
             AND LOWER(pg.status_pengaduan) IN ('menunggu', 'proses', 'selesai')
         )) 
    as total
");
$total_tunggakan = mysqli_fetch_assoc($query_tunggakan)['total'] ?? 0;

$query_jml_tunggak = mysqli_query($koneksi, "
    SELECT COUNT(DISTINCT no_ktp) as total FROM (
        SELECT p.no_ktp 
        FROM pesanan p 
        LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan 
        WHERE LOWER(p.status_pesanan) = 'pending' AND (t.status_transaksi IS NULL OR LOWER(t.status_transaksi) = 'pending')
        UNION
        SELECT p.no_ktp 
        FROM pesanan p
        JOIN kamar k ON p.id_kamar = k.id_kamar
        JOIN transaksi t ON p.id_pesanan = t.id_pesanan
        WHERE LOWER(p.status_pesanan) = 'lunas' 
        AND LOWER(k.status_kamar) = 'terisi'
        AND k.no_ktp = p.no_ktp
        AND DATEDIFF(DATE_ADD(IFNULL(t.tgl_masuk, p.tgl_pesan), INTERVAL t.periode MONTH), CURDATE()) < 0
        AND NOT EXISTS (
            SELECT 1 FROM pengaduan pg 
            WHERE pg.no_ktp = p.no_ktp 
            AND pg.id_kamar = p.id_kamar 
            AND pg.subjek LIKE '%Pengajuan Keluar%' 
            AND LOWER(pg.status_pengaduan) IN ('menunggu', 'proses', 'selesai')
        )
    ) as daftar_penunggak
");
$jml_tunggak = mysqli_fetch_assoc($query_jml_tunggak)['total'] ?? 0;
$query_pesanan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pesanan WHERE LOWER(status_pesanan) = 'pending'");
$total_pesanan = mysqli_fetch_assoc($query_pesanan)['total'] ?? 0;

$query_pembayaran = "SELECT pesanan.*, customer.nama, tipe_kamar.nama_tipe, IFNULL(transaksi.jml_bayar, 1000000) as jml_bayar 
                     FROM pesanan 
                     JOIN customer ON pesanan.no_ktp = customer.no_ktp 
                     JOIN kamar ON pesanan.id_kamar = kamar.id_kamar 
                     JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe 
                     LEFT JOIN transaksi ON pesanan.id_pesanan = transaksi.id_pesanan
                     ORDER BY pesanan.tgl_pesan DESC LIMIT 5";

$result_pembayaran = mysqli_query($koneksi, $query_pembayaran);

$query_kontrak = "SELECT 
                    c.nama, 
                    tk.nama_tipe, 
                    IFNULL(t.tgl_masuk, p.tgl_pesan) as tgl_pesan, 
                    t.periode,
                    DATE_ADD(IFNULL(t.tgl_masuk, p.tgl_pesan), INTERVAL t.periode MONTH) as tgl_habis,
                    DATEDIFF(DATE_ADD(IFNULL(t.tgl_masuk, p.tgl_pesan), INTERVAL t.periode MONTH), CURDATE()) as sisa_hari
                  FROM pesanan p
                  JOIN customer c ON p.no_ktp = c.no_ktp
                  JOIN kamar k ON p.id_kamar = k.id_kamar 
                  JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
                  JOIN transaksi t ON p.id_pesanan = t.id_pesanan
                  WHERE p.status_pesanan = 'lunas'
                  AND LOWER(k.status_kamar) = 'terisi'
                  ORDER BY sisa_hari ASC LIMIT 5";

$result_kontrak = mysqli_query($koneksi, $query_kontrak);
$query_pengaduan = "SELECT pengaduan.*, customer.nama, tipe_kamar.nama_tipe 
                    FROM pengaduan 
                    JOIN kamar ON pengaduan.id_kamar = kamar.id_kamar 
                    JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe
                    JOIN customer ON kamar.no_ktp = customer.no_ktp
                    ORDER BY pengaduan.tgl_lapor DESC LIMIT 5";

$result_pengaduan = mysqli_query($koneksi, $query_pengaduan);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin </title>
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/dashboard_admin.css?v=4">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=4">
</head>

<body>

    <div class="dashboard-wrapper">

            <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="content-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h1>DASHBOARD</h1>
                    <p>Ringkasan Manajemen Kos Anda</p>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
                </div>
            </header>



            <section class="stats-row">
                <!-- Total Kamar -->
                <a href="kamar.php" class="card-stat" title="Lihat Manajemen Kamar">
                    <div class="stat-text">
                        <span>Total Kamar</span>
                        <h3><?php echo $total_kamar; ?></h3>
                        <small><?php echo $total_terisi; ?> Terisi, <?php echo $total_kosong; ?> Kosong</small>
                    </div>
                    <div class="stat-icon-box blue">
                        <img src="../assets/img/key.png" alt="" style="width: 25px;">
                    </div>
                </a>

                <!-- Total Penghuni -->
                <a href="penghuni.php" class="card-stat" title="Lihat Manajemen Penghuni">
                    <div class="stat-text">
                        <span>Total Penghuni</span>
                        <h3><?php echo $total_user; ?></h3>
                        <!-- Menampilkan jumlah user baru berdasarkan tgl_pesan bulan ini -->
                        <small><?php echo $user_baru; ?> baru bulan ini</small>
                    </div>
                    <div class="stat-icon-box blue">
                        <img src="../assets/img/tamu.png" alt="" style="width: 25px;">
                    </div>
                </a>

                <!-- Pendapatan -->
                <a href="pembayaran.php?status=Lunas" class="card-stat" title="Lihat Pembayaran Lunas">
                    <div class="stat-text">
                        <span>Pembayaran Bulan Ini</span>
                        <h3>Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h3>
                        <!-- Menampilkan ratio pembayaran lunas dari total tagihan bulan ini -->
                        <small><?php echo $jml_lunas; ?> dari <?php echo $total_tagihan; ?> lunas</small>
                    </div>
                    <div class="stat-icon-box beige">$</div>
                </a>

                <!-- Tunggakan -->
                <a href="pembayaran.php?status=Pending" class="card-stat" title="Lihat Pembayaran Pending / Tunggakan">
                    <div class="stat-text">
                        <span>Total Tunggakan</span>
                        <h3 style="color: #333;">Rp <?php echo number_format($total_tunggakan, 0, ',', '.'); ?></h3>
                        <!-- Menampilkan jumlah penghuni unik yang masih punya tunggakan -->
                        <small><?php echo $jml_tunggak; ?> Penghuni Belum Bayar</small>
                    </div>
                    <div class="stat-icon-box orange">!</div>
                </a>
            </section>

            <section class="data-grid">
                <div class="info-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h4 style="margin-bottom: 0;">Pembayaran Terbaru</h4>
                        <a href="pembayaran.php" style="font-size: 12px; color: #81A6C6; text-decoration: none; font-weight: 600;">Lihat Semua &rarr;</a>
                    </div>

                    <?php
                    if (mysqli_num_rows($result_pembayaran) > 0) {
                        while ($row = mysqli_fetch_assoc($result_pembayaran)) {

                            // SINKRONISASI ERD: Cek berdasarkan teks enum di database ('lunas' atau 'pending')
                            $is_lunas = ($row['status_pesanan'] == 'lunas' || ($row['status_transaksi'] ?? '') == 'lunas');

                            $status_class = $is_lunas ? 'success' : 'warning';
                            $status_label = $is_lunas ? 'Lunas' : 'Pending';

                            // Format Tanggal (Pastiin kolomnya sesuai, di database lu adanya tgl_pesan)
                            $tanggal = date('d M Y', strtotime($row['tgl_pesan']));
                    ?>
                            <div class="data-item" onclick="window.location.href='pembayaran.php'" style="cursor: pointer;">
                                <div class="item-info">
                                    <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                    <span><?php echo $row['nama_tipe']; ?> • <?php echo $tanggal; ?></span>
                                </div>
                                <div class="item-status">
                                    <strong>Rp. <?php echo number_format((float)($row['jml_bayar'] ?? 0), 0, ',', '.'); ?></strong>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo $status_label; ?>
                                    </span>
                                </div>
                            </div>
                    <?php
                        }
                    } else {
                        echo "<p style='padding: 15px; color: #888;'>Belum ada data pembayaran.</p>";
                    }
                    ?>

                </div>

                <div class="info-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h4 style="margin-bottom: 0;">Kontrak Akan Berakhir</h4>
                        <a href="laporan.php" style="font-size: 12px; color: #81A6C6; text-decoration: none; font-weight: 600;">Lihat Laporan &rarr;</a>
                    </div>

                    <?php
                    if (mysqli_num_rows($result_kontrak) > 0) {
                        while ($kontrak = mysqli_fetch_assoc($result_kontrak)) {
                            // Mengambil tanggal dari hasil perhitungan SQL
                            $tgl_berakhir = date('d F Y', strtotime($kontrak['tgl_habis']));
                            $sisa = (int)$kontrak['sisa_hari'];

                            $badge_color = ($sisa <= 7) ? 'danger' : 'info';
                    ?>
                            <div class="data-item" onclick="window.location.href='laporan.php'" style="cursor: pointer;">
                                <div class="item-info">
                                    <strong><?php echo htmlspecialchars($kontrak['nama']); ?></strong>
                                    <span><?php echo $kontrak['nama_tipe']; ?></span>
                                </div>
                                <div class="item-status">
                                    <span><?php echo $tgl_berakhir; ?></span>
                                    <span class="badge <?php echo $badge_color; ?>">
                                        <?php
                                        if ($sisa < 0) {
                                            echo 'Habis (' . abs($sisa) . ' Hari Lalu)';
                                        } elseif ($sisa == 0) {
                                            echo 'Berakhir Hari Ini';
                                        } else {
                                            echo $sisa . ' Hari Lagi';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                    <?php
                        }
                    } else {
                        echo "<p style='padding: 10px; color: #888; font-size: 13px;'>Tidak ada kontrak yang segera berakhir.</p>";
                    }
                    ?>
                </div>

                <div class="info-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h4 style="margin-bottom: 0;">Pengaduan Terbaru</h4>
                        <a href="pengaduan.php" style="font-size: 12px; color: #81A6C6; text-decoration: none; font-weight: 600;">Lihat Semua &rarr;</a>
                    </div>
                    <?php
                    while ($adu = mysqli_fetch_assoc($result_pengaduan)) {
                        // Logika penentuan warna badge
                        $status = $adu['status_pengaduan'];
                        if (strtolower($status) == 'selesai') {
                            $badge_class = 'success'; // Hijau
                        } elseif (strtolower($status) == 'proses' || strtolower($status) == 'diproses') {
                            $badge_class = 'info';    // Biru
                        } else {
                            $badge_class = 'warning'; // Kuning (Terbaru/Pending)
                        }
                    ?>
                        <div class="data-item" onclick="window.location.href='pengaduan.php'" style="cursor: pointer;">
                            <div class="item-info">
                                <strong><?php echo htmlspecialchars($adu['deskripsi']); ?></strong>
                                <span><?php echo $adu['nama_tipe'] . " - " . htmlspecialchars($adu['nama']); ?></span>
                            </div>
                            <div class="item-status">
                                <span><?php echo date('d M Y', strtotime($adu['tgl_lapor'])); ?></span>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </section>
        </main>
    </div>

    <script>
        const btnMenu = document.getElementById('btn-menu');
        const sidebar = document.getElementById('sidebar');

        btnMenu.onclick = function() {
            sidebar.classList.toggle('expand');
        }
    </script>

</body>

</html>