<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */


// Ambil filter status dari URL (default 'Semua')
$filter = $_GET['status'] ?? 'Semua';
if (!in_array($filter, ['Semua', 'Lunas', 'Pending', 'Ditolak'], true)) {
    $filter = 'Semua';
}

// FIX KUNCI 1: Query JOIN yang benar agar nomor kamar ter-relasi dengan aman lewat customer/pesanan
$query = "SELECT t.*, c.nama, k.nomor_kamar 
          FROM transaksi t 
          INNER JOIN customer c ON t.no_ktp = c.no_ktp
          LEFT JOIN pesanan p ON t.id_pesanan = p.id_pesanan
          LEFT JOIN kamar k ON p.id_kamar = k.id_kamar";

// FIX KUNCI 2: Perbaiki logika penempelan WHERE statement agar tidak sintaks eror saat filter aktif
if ($filter != 'Semua') {
    $query .= " WHERE LOWER(t.status_transaksi) = LOWER('$filter')";
}

$query .= " ORDER BY t.tgl_transaksi DESC";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($koneksi));
}

// Hitung Ringkasan Income (Berdasarkan status di DB lu)
$total_lunas     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jml_bayar) as total FROM transaksi WHERE LOWER(status_transaksi) = 'lunas'"))['total'] ?? 0;
$total_pending   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jml_bayar) as total FROM transaksi WHERE LOWER(status_transaksi) = 'pending'"))['total'] ?? 0;
$total_ditolak = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jml_bayar) as total FROM transaksi WHERE LOWER(status_transaksi) = 'ditolak'"))['total'] ?? 0; ?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pembayaran - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/pembayaran.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=5">
</head>

<body>
    <div class="dashboard-wrapper">

            <?php include 'sidebar.php'; ?>    

        <div class="main-content" style="flex: 1; min-height: 100vh; padding: 40px; box-sizing: border-box;">
            <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="header-title">
                    <h1>Manajemen Pembayaran</h1>
                    <p>Kelola Data Pembayaran Kos-kosan</p>
                </div>
                <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
            </header>

            <section class="data-section">
                <div class="income-summary">
                    <div class="income-card lunas">
                        <span class="label">Total Lunas</span>
                        <h3>Rp <?= number_format($total_lunas, 0, ',', '.') ?></h3>
                    </div>
                    <div class="income-card pending">
                        <span class="label">Total Pending</span>
                        <h3>Rp <?= number_format($total_pending, 0, ',', '.') ?></h3>
                    </div>
                    <div class="income-card ditolak">
                        <span class="label">Total Ditolak</span>
                        <h3>Rp <?= number_format($total_ditolak, 0, ',', '.') ?></h3>
                    </div>
                </div>

                <div class="action-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="pencarian-pembayaran" placeholder="Masukkan nama, atau nomor kamar.." onchange="cariPembayaran(this.value)">
                    </div>
                </div>

                <div class="category-filter">
                    <a href="?status=Semua" class="cat-item <?= $filter == 'Semua' ? 'active' : '' ?>">Semua</a>
                    <a href="?status=Lunas" class="cat-item <?= $filter == 'Lunas' ? 'active' : '' ?>">Lunas</a>
                    <a href="?status=Pending" class="cat-item <?= $filter == 'Pending' ? 'active' : '' ?>">Pending</a>
                    <a href="?status=Ditolak" class="cat-item <?= $filter == 'Ditolak' ? 'active' : '' ?>">Ditolak</a>
                </div>

                <div class="table-container">
                    <table class="pembayaran-table">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Kamar</th>
                                <th>Periode</th>
                                <th>Jumlah</th>
                                <th>Tanggal Bayar</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0) : ?>
                                <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                                        <td><span class="badge-kamar" style="background:#e5e7eb; padding:3px 8px; border-radius:4px; font-weight:600;">Kamar <?= !empty($row['nomor_kamar']) ? htmlspecialchars($row['nomor_kamar']) : '-' ?></span></td>
                                        <td><?= !empty($row['periode']) ? htmlspecialchars($row['periode']) . ' Bulan' : '1 Bulan' ?></td>
                                        <td>Rp <?= number_format($row['jml_bayar'], 0, ',', '.') ?></td>
                                        <td><?= ($row['tgl_transaksi'] && $row['tgl_transaksi'] != '0000-00-00') ? date('d M Y', strtotime($row['tgl_transaksi'])) : '-' ?></td>
                                        <td>
                                            <?php if (!empty($row['bukti_transaksi']) && $row['bukti_transaksi'] !== 'MENUNGGU_BAYAR') : ?>
                                                <a href="javascript:void(0)" onclick='openStrukModal(<?= json_encode("../assets/uploads/" . $row["bukti_transaksi"]); ?>, <?= json_encode($row["nama"]); ?>)' style="color: #5B8FB9; text-decoration: none; font-size: 13px; font-weight: 600;">
                                                    <i class="fas fa-image"></i> Lihat Struk
                                                </a>
                                            <?php elseif ($row['bukti_transaksi'] === 'MENUNGGU_BAYAR') : ?>
                                                <span style="color: #9CA3AF; font-size: 12px;">Belum Upload</span>
                                            <?php else : ?>
                                                <span style="color: #999;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-status <?= strtolower($row['status_transaksi']) ?>">
                                                <?= htmlspecialchars($row['status_transaksi']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (strtolower($row['status_transaksi']) == 'pending') : ?>
                                                <div class="action-icons" style="display: flex; gap: 10px; align-items: center;">
                                                    <a href="proses_pembayaran.php?id=<?= $row['id_transaksi'] ?>&aksi=setujui" class="edit" title="Setujui Pembayaran" onclick="return confirm('Yakin ingin menyetujui pembayaran ini?')">
                                                        <i class="fas fa-check-circle" style="color: #2ecc71; font-size: 20px;"></i>
                                                    </a>
                                                    <a href="proses_pembayaran.php?id=<?= $row['id_transaksi'] ?>&aksi=tolak" class="delete" title="Tolak Pembayaran" onclick="return confirm('Yakin ingin menolak pembayaran ini?')">
                                                        <i class="fas fa-times-circle" style="color: #e74c3c; font-size: 20px;"></i>
                                                    </a>
                                                </div>
                                            <?php elseif (strtolower($row['status_transaksi']) == 'lunas') : ?>
                                                <a href="cetak_bukti.php?id=<?= $row['id_transaksi'] ?>" target="_blank" style="color: #81A6C6; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;">
                                                    <i class="fas fa-print"></i> Cetak Struk
                                                </a>
                                            <?php else : ?>
                                                <span style="color: #999; font-size: 13px;">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 50px; color: #999;">
                                        <i class="fas fa-receipt" style="font-size: 40px; display: block; margin-bottom: 10px; opacity: 0.3;"></i>
                                        Belum ada data pembayaran untuk kategori <strong><?= htmlspecialchars($filter) ?></strong>.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal Preview Struk -->
    <div class="admin-modal-overlay" id="modalStruk">
        <div class="admin-modal-box" style="max-width: 480px;">
            <div class="admin-modal-header">
                <div>
                    <h2 id="strukModalTitle">Bukti Transfer</h2>
                    <p>Preview bukti pembayaran yang diunggah penghuni.</p>
                </div>
                <button type="button" class="admin-modal-close" onclick="closeStrukModal()">&times;</button>
            </div>
            <div style="text-align: center; background: #F8FAFC; border: 1px solid #E5E7EB; border-radius: 12px; padding: 12px;">
                <img id="strukModalImg" src="" alt="Bukti Transfer" style="max-width: 100%; max-height: 380px; border-radius: 8px; object-fit: contain; margin: 0 auto;">
            </div>
            <div class="admin-modal-actions">
                <a id="strukModalNewTab" href="#" target="_blank" class="admin-btn-cancel" style="text-decoration: none;">Buka Tab Baru</a>
                <button type="button" class="admin-btn-submit" onclick="closeStrukModal()">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        function openStrukModal(imgSrc, nama) {
            document.getElementById('strukModalTitle').textContent = 'Bukti Transfer - ' + nama;
            document.getElementById('strukModalImg').src = imgSrc;
            document.getElementById('strukModalNewTab').href = imgSrc;
            document.getElementById('modalStruk').classList.add('open');
        }
        function closeStrukModal() {
            document.getElementById('modalStruk').classList.remove('open');
        }
        document.getElementById('modalStruk').addEventListener('click', function(e) {
            if (e.target === this) closeStrukModal();
        });
    </script>

    <script>
        const btnMenu = document.getElementById('btn-menu');
        const sidebar = document.getElementById('sidebar');

        btnMenu.onclick = function() {
            sidebar.classList.toggle('expand');
        }

        function cariPembayaran(keyword) {
            const url = new URL(window.location.href);
            if (keyword.trim() !== '') {
                url.searchParams.set('search', keyword);
            } else {
                url.searchParams.delete('search');
            }
            window.location.href = url.toString();
        }
    </script>
</body>

</html>