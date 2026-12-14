
<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */

$filter = $_GET['status'] ?? 'Semua';
$search = $_GET['search'] ?? '';

$query = "SELECT p.*, c.nama AS nama_penghuni, 
                 k.id_kamar, k.nomor_kamar, t.bukti_transaksi, t.status_transaksi
          FROM pesanan p
          LEFT JOIN customer c ON p.no_ktp = c.no_ktp
          LEFT JOIN kamar k ON p.id_kamar = k.id_kamar
          LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan
          WHERE 1=1";

// Menyesuaikan filter kategori menu atas ke isi data ENUM database
if ($filter != 'Semua') {
    if ($filter == 'Disetujui') {
        $query .= " AND LOWER(p.status_pesanan) = 'lunas'";
    } elseif ($filter == 'Dibatalkan') {
        $query .= " AND (LOWER(p.status_pesanan) = 'batal' OR LOWER(t.status_transaksi) = 'ditolak')";
    } else {
        $query .= " AND LOWER(p.status_pesanan) = '" . strtolower($filter) . "' AND (t.status_transaksi IS NULL OR LOWER(t.status_transaksi) != 'ditolak')";
    }
}

if (!empty($search)) {
    $query .= " AND (
        p.id_pesanan LIKE '%$search%' OR
        c.nama LIKE '%$search%' OR
        k.nomor_kamar LIKE '%$search%' OR
        p.no_ktp LIKE '%$search%'
    )";
}

$query .= " ORDER BY p.tgl_pesan DESC";

$result_pesanan = mysqli_query($koneksi, $query);

if (!$result_pesanan) {
    die("Query Error: " . mysqli_error($koneksi));
}

// Hitung data ringkasan box bawah
$total_pesanan   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pesanan"))['jml'];
$total_disetujui = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pesanan WHERE LOWER(status_pesanan) = 'lunas'"))['jml'];
$total_pending   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pesanan p LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan WHERE LOWER(p.status_pesanan) = 'pending' AND (t.status_transaksi IS NULL OR LOWER(t.status_transaksi) != 'ditolak')"))['jml'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/pesanan.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=5">
</head>

<body>
    <div class="dashboard-wrapper">

        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="header-title">
                    <h1>Manajemen Pesanan</h1>
                    <p>Kelola Data Pesanan Kos-kosan</p>
                </div>
                <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
            </header>

            <div class="order-summary" style="margin-top: 24px; margin-bottom: 24px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                <div class="summary-card total">
                    <div class="card-content">
                        <span class="label">Total Pesanan</span>
                        <h3><?= $total_pesanan ?></h3>
                    </div>
                    <div class="card-icon blue"><i class="fas fa-shopping-cart"></i></div>
                </div>

                <div class="summary-card disetujui">
                    <div class="card-content">
                        <span class="label">Disetujui</span>
                        <h3><?= $total_disetujui ?></h3>
                    </div>
                    <div class="card-icon green"><i class="fas fa-check-double"></i></div>
                </div>

                <div class="summary-card waiting">
                    <div class="card-content">
                        <span class="label">Menunggu Persetujuan</span>
                        <h3><?= $total_pending ?></h3>
                    </div>
                    <div class="card-icon orange"><i class="fas fa-clock"></i></div>
                </div>
            </div>

            <div class="action-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Cari nomor kamar atau penghuni.." value="<?= htmlspecialchars($search); ?>" onchange="cariData(this.value)" onkeydown="if(event.key === 'Enter') cariData(this.value)">
                </div>
            </div>

            <div class="category-filter">
                <a href="?status=Semua" class="cat-item <?= $filter == 'Semua' ? 'active' : '' ?>">Semua</a>
                <a href="?status=Pending" class="cat-item <?= $filter == 'Pending' ? 'active' : '' ?>">Pending</a>
                <a href="?status=Disetujui" class="cat-item <?= $filter == 'Disetujui' ? 'active' : '' ?>">Disetujui</a>
                <a href="?status=Dibatalkan" class="cat-item <?= $filter == 'Dibatalkan' ? 'active' : '' ?>">Dibatalkan</a>
            </div>

            <div class="table-container">
                <table class="kamar-table">
                    <thead>
                        <tr>
                            <th>ID Pesanan</th>
                            <th>No. KTP</th>
                            <th>Nama Penghuni</th>
                            <th>Nomor Kamar</th>
                            <th>Tanggal Pesan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php if (mysqli_num_rows($result_pesanan) > 0) : ?>
                            <?php while ($row = mysqli_fetch_assoc($result_pesanan)) : ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars((string)$row['id_pesanan']); ?></strong></td>
                                    <td><?= htmlspecialchars((string)$row['no_ktp']); ?></td>
                                    <td><?= htmlspecialchars((string)$row['nama_penghuni']); ?></td>
                                    <td><span class="badge-kamar" style="background:#e5e7eb; padding:3px 8px; border-radius:4px; font-weight:600;">Kamar <?= htmlspecialchars((string)$row['nomor_kamar']); ?></span></td>
                                    <td><?= date('d M Y', strtotime($row['tgl_pesan'])); ?></td>

                                    <td>
                                        <?php
                                        $st_pesanan   = strtolower((string)$row['status_pesanan']);
                                        $st_transaksi = strtolower((string)($row['status_transaksi'] ?? ''));
                                        $bukti        = $row['bukti_transaksi'] ?? '';

                                        if ($st_pesanan == 'batal' || $st_transaksi == 'ditolak') {
                                            echo '<span class="badge-status batal" style="background:#FEE2E2; color:#DC2626;">Ditolak</span>';
                                        } elseif ($st_pesanan == 'pending' && $bukti == 'MENUNGGU_BAYAR') {
                                            echo '<span class="badge-status pending" style="background:#DBEAFE; color:#1D4ED8;">Menunggu Bayar</span>';
                                        } elseif ($st_pesanan == 'pending' && !empty($bukti)) {
                                            echo '<span class="badge-status pending" style="background:#FEF3C7; color:#B45309;">Verifikasi Bayar</span>';
                                        } else {
                                            echo '<span class="badge-status ' . $st_pesanan . '">' . ucfirst($st_pesanan) . '</span>';
                                        }
                                        ?>
                                    </td>

                                    <td class="action-icons">
                                        <?php if ($st_pesanan == 'batal' || $st_transaksi == 'ditolak') : ?>
                                            <span style="color: #EF4444; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-ban"></i> Ditolak
                                            </span>
                                        <?php elseif ($st_pesanan == 'pending' && empty($bukti)) : ?>
                                            <a href="proses_pesanan.php?id=<?= $row['id_pesanan']; ?>&aksi=setujui" class="edit" title="Setujui Pengajuan" onclick="return confirm('Setujui pengajuan kamar ini?')" style="color: #10B981; font-size: 18px; margin-right: 10px;"><i class="fas fa-check-circle"></i></a>
                                            <a href="proses_pesanan.php?id=<?= $row['id_pesanan']; ?>&aksi=tolak" class="delete" onclick="return confirm('Yakin ingin membatalkan pesanan ini?')" title="Batalkan" style="color: #EF4444; font-size: 18px;"><i class="fas fa-times-circle"></i></a>
                                        <?php elseif ($st_pesanan == 'pending' && $bukti == 'MENUNGGU_BAYAR') : ?>
                                            <span style="color: #2563EB; font-weight: 600; font-size: 12px;">
                                                <i class="fas fa-clock"></i> Menunggu User Bayar
                                            </span>
                                        <?php elseif ($st_pesanan == 'pending' && !empty($bukti)) : ?>
                                            <a href="pembayaran.php" style="color: #D97706; font-weight: 600; font-size: 12px; text-decoration: underline;">
                                                Cek Pembayaran →
                                            </a>
                                        <?php else : ?>
                                            <span style="color: #10B981; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-check"></i> Selesai
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 50px; color: #999;">
                                    <i class="fas fa-shopping-cart" style="font-size: 40px; display: block; margin-bottom: 10px; opacity: 0.3;"></i>
                                    Belum ada data pesanan masuk.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const btnMenu = document.getElementById('btn-menu');
        const sidebar = document.getElementById('sidebar');

        btnMenu.onclick = function() {
            sidebar.classList.toggle('expand');
        }

        function cariData(keyword) {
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

```