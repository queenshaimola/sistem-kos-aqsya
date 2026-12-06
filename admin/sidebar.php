<?php
include_once __DIR__ . '/../includes/notifikasi.php';
$halaman_aktif = basename($_SERVER['PHP_SELF']);

$jml_pesanan_baru = 0;
$jml_pembayaran_baru = 0;
$jml_pengaduan_baru = 0;
if (isset($koneksi)) {
    $q_notif_pesanan = mysqli_query($koneksi, "SELECT COUNT(*) as total 
        FROM pesanan p 
        LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan 
        WHERE LOWER(p.status_pesanan) = 'pending' 
          AND (t.bukti_transaksi IS NULL OR t.bukti_transaksi = '')
          AND (t.status_transaksi IS NULL OR LOWER(t.status_transaksi) != 'ditolak')");
    if ($q_notif_pesanan) {
        $jml_pesanan_baru = (int)(mysqli_fetch_assoc($q_notif_pesanan)['total'] ?? 0);
    }

    $q_notif_bayar = mysqli_query($koneksi, "SELECT COUNT(*) as total 
        FROM transaksi 
        WHERE LOWER(status_transaksi) = 'pending' 
          AND bukti_transaksi IS NOT NULL 
          AND bukti_transaksi != '' 
          AND bukti_transaksi != 'MENUNGGU_BAYAR'");
    if ($q_notif_bayar) {
        $jml_pembayaran_baru = (int)(mysqli_fetch_assoc($q_notif_bayar)['total'] ?? 0);
    }

    $q_notif_adu = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengaduan WHERE LOWER(status_pengaduan) = 'menunggu'");
    if ($q_notif_adu) {
        $jml_pengaduan_baru = (int)(mysqli_fetch_assoc($q_notif_adu)['total'] ?? 0);
    }
}
render_flash_notif();
?>
<aside class="sidebar-admin" id="sidebar">
    <div class="sidebar-logo" style="display: flex; align-items: center; justify-content: space-between; padding: 18px 20px; border-bottom: 1px solid #F1F5F9; margin-bottom: 10px;">
        <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
            <div class="sidebar-brand-icon" onclick="document.getElementById('btn-menu').click()" title="Buka/Tutup Menu">
                <img src="../assets/img/key.png" alt="Logo" style="width: 18px; height: 18px; object-fit: contain; filter: brightness(0) invert(1);">
            </div>
            <span class="logo-text" style="font-weight: 700; color: #5B8FB9; font-size: 16px; letter-spacing: -0.02em;">Kos Aqsya</span>
        </div>
        <i class="fas fa-bars" id="btn-menu" style="cursor: pointer; font-size: 18px; color: #64748B; transition: 0.2s; padding: 6px;"></i>
    </div>

    <nav class="nav-icons">
        <a href="dashboard_admin.php" class="nav-link <?= ($halaman_aktif == 'dashboard_admin.php') ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="kamar.php" class="nav-link <?= in_array($halaman_aktif, ['kamar.php', 'tambah_kamar.php', 'edit_kamar.php']) ? 'active' : '' ?>">
            <i class="fas fa-key"></i>
            <span class="menu-text">Kamar</span>
        </a>

        <a href="penghuni.php" class="nav-link <?= in_array($halaman_aktif, ['penghuni.php', 'edit_penghuni.php']) ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span class="menu-text">Penghuni</span>
        </a>

        <a href="pembayaran.php" class="nav-link <?= ($halaman_aktif == 'pembayaran.php') ? 'active' : '' ?>" style="position: relative;">
            <i class="fas fa-credit-card"></i>
            <span class="menu-text">Pembayaran</span>
            <?php if ($jml_pembayaran_baru > 0) : ?>
                <span style="background: #F59E0B; color: #fff; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 99px; margin-left: auto;">
                    <?= $jml_pembayaran_baru; ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="pesanan.php" class="nav-link <?= ($halaman_aktif == 'pesanan.php') ? 'active' : '' ?>" style="position: relative;">
            <i class="fas fa-shopping-cart"></i>
            <span class="menu-text">Pesanan</span>
            <?php if ($jml_pesanan_baru > 0) : ?>
                <span style="background: #EF4444; color: #fff; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 99px; margin-left: auto;">
                    <?= $jml_pesanan_baru; ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="pengaduan.php" class="nav-link <?= ($halaman_aktif == 'pengaduan.php') ? 'active' : '' ?>" style="position: relative;">
            <i class="fas fa-exclamation-circle"></i>
            <span class="menu-text">Pengaduan</span>
            <?php if ($jml_pengaduan_baru > 0) : ?>
                <span style="background: #3B82F6; color: #fff; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 99px; margin-left: auto;">
                    <?= $jml_pengaduan_baru; ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="laporan.php" class="nav-link <?= ($halaman_aktif == 'laporan.php') ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i>
            <span class="menu-text">Laporan</span>
        </a>

        <a href="tipe_kamar.php" class="nav-link <?= ($halaman_aktif == 'tipe_kamar.php') ? 'active' : '' ?>">
            <i class="fas fa-tags"></i>
            <span class="menu-text">Tipe Kamar</span>
        </a>

        <a href="logout.php" class="nav-link" onclick="return confirm('Yakin mau keluar?')">
            <i class="fas fa-sign-out-alt"></i>
            <span class="menu-text">Logout</span>
        </a>
    </nav>
</aside>