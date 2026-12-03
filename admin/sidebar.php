<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);

$jml_pesanan_baru = 0;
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
}
?>
<aside class="sidebar-admin" id="sidebar">
    <div class="sidebar-logo" style="display: flex; align-items: center; padding: 20px 25px;">
        <i class="fas fa-bars" id="btn-menu" style="cursor: pointer; font-size: 24px; color: #81A6C6; transition: 0.3s;"></i>
        <span class="logo-text" style="font-weight: bold; margin-left: 15px; color: #81A6C6; font-size: 18px;">Kos Aqsya </span>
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

        <a href="pembayaran.php" class="nav-link <?= ($halaman_aktif == 'pembayaran.php') ? 'active' : '' ?>">
            <i class="fas fa-credit-card"></i>
            <span class="menu-text">Pembayaran</span>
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

        <a href="pengaduan.php" class="nav-link <?= ($halaman_aktif == 'pengaduan.php') ? 'active' : '' ?>">
            <i class="fas fa-exclamation-circle"></i>
            <span class="menu-text">Pengaduan</span>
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