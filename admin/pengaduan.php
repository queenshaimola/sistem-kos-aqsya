<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
include_once '../includes/notifikasi.php';
/** @var mysqli $koneksi */

// Ambil filter status, samakan dengan huruf kecil sesuai database ENUM
$filter = isset($_GET['status']) ? strtolower($_GET['status']) : 'semua';

// FIX KUNCI 1: Query tunggal menggunakan INNER JOIN agar nama penghuni dari tabel customer bisa ditarik
$query = "SELECT p.*, c.nama AS nama_penghuni, k.nomor_kamar 
          FROM pengaduan p
          INNER JOIN customer c ON p.no_ktp = c.no_ktp
          LEFT JOIN kamar k ON p.id_kamar = k.id_kamar";

if ($filter != 'semua') {
    // Ubah filter 'baru' dari HTML menjadi 'menunggu' sesuai isi ENUM database lu
    $status_db = ($filter == 'baru') ? 'menunggu' : $filter;
    $query .= " WHERE p.status_pengaduan = '$status_db'";
}

$query .= " ORDER BY p.tgl_lapor DESC";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($koneksi));
}

// Proses update status jika admin mengubah status pengaduan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action_update'])) {
    $id     = (int)$_POST['id_pengaduan'];
    $status = mysqli_real_escape_string($koneksi, $_POST['status_baru']);

    $query_update = "UPDATE pengaduan SET status_pengaduan = '$status' WHERE id_pengaduan = '$id'";

    if (mysqli_query($koneksi, $query_update)) {
        $cek_adu = mysqli_query($koneksi, "SELECT id_kamar, subjek, no_ktp FROM pengaduan WHERE id_pengaduan = '$id'");
        $data_adu = mysqli_fetch_assoc($cek_adu);

        // Jika yang diselesaikan adalah Pengajuan Keluar Kamar, otomatis kosongkan kamar
        if ($status === 'selesai') {
            if ($data_adu && stripos($data_adu['subjek'], 'Pengajuan Keluar') !== false) {
                $id_kmr = (int)$data_adu['id_kamar'];
                mysqli_query($koneksi, "UPDATE pesanan SET status_pesanan = 'selesai' WHERE id_kamar = '$id_kmr' AND status_pesanan = 'lunas'");
                mysqli_query($koneksi, "UPDATE kamar SET status_kamar = 'kosong', no_ktp = NULL WHERE id_kamar = '$id_kmr'");
            }
        }

        if ($data_adu && !empty($data_adu['no_ktp'])) {
            $uid_target = get_user_id_by_ktp($koneksi, $data_adu['no_ktp']);
            if ($uid_target) {
                $status_teks = ucfirst($status);
                add_db_notif($koneksi, 'penghuni', $uid_target, 'Status Pengaduan Diperbarui', "Pengaduan #$id Anda kini berstatus: $status_teks.", ($status === 'selesai' ? 'success' : 'info'), 'user/dashboard_private_user.php');
            }
        }
        add_db_notif($koneksi, 'admin', null, 'Pengaduan Diperbarui', "Status pengaduan #$id diubah menjadi " . ucfirst($status) . ".", 'info', 'admin/pengaduan.php');
        set_flash_notif("Status pengaduan #$id berhasil diperbarui menjadi " . ucfirst($status) . ".", 'success');
        header("Location: pengaduan.php");
        exit;
    } else {
        set_flash_notif("Gagal memperbarui pengaduan: " . mysqli_error($koneksi), 'error');
        header("Location: pengaduan.php");
        exit;
    }
}

// FIX KUNCI 2: Hitung summary dengan value ENUM huruf kecil ('menunggu', 'proses', 'selesai')
$total_laporan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pengaduan"))['jml'];
$total_proses  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pengaduan WHERE status_pengaduan = 'proses'"))['jml'];
$total_selesai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pengaduan WHERE status_pengaduan = 'selesai' AND MONTH(tgl_lapor) = MONTH(CURRENT_DATE())"))['jml'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengaduan - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/pengaduan.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=5">
</head>

<body>
    <div class="dashboard-wrapper">

            <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="header-title">
                    <h1>Manajemen Pengaduan</h1>
                    <p>Kelola Data Pengaduan Kos-kosan</p>
                </div>
                <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
            </header>

            <section class="data-section">
                <div class="summary-container">
                    <div class="summary-card">
                        <div class="card-info">
                            <span class="card-label">Total Pengaduan</span>
                            <h3 class="card-value"><?= $total_laporan ?></h3>
                        </div>
                        <div class="card-icon blue"><i class="far fa-comment-alt"></i></div>
                    </div>

                    <div class="summary-card">
                        <div class="card-info">
                            <span class="card-label">Dalam Proses</span>
                            <h3 class="card-value"><?= $total_proses ?></h3>
                        </div>
                        <div class="card-icon light-blue"><i class="far fa-clock"></i></div>
                    </div>

                    <div class="summary-card">
                        <div class="card-info">
                            <span class="card-label">Selesai Bulan Ini</span>
                            <h3 class="card-value"><?= $total_selesai ?></h3>
                        </div>
                        <div class="card-icon orange-light"><i class="far fa-check-circle"></i></div>
                    </div>
                </div>

                <div class="action-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Cari nomor kamar atau penghuni..">
                    </div>
                </div>

                <div class="category-filter">
                    <a href="?status=Semua" class="cat-item <?= $filter == 'semua' ? 'active' : '' ?>">Semua</a>
                    <a href="?status=Baru" class="cat-item <?= $filter == 'baru' ? 'active' : '' ?>">Baru</a>
                    <a href="?status=Proses" class="cat-item <?= $filter == 'proses' ? 'active' : '' ?>">Proses</a>
                    <a href="?status=Selesai" class="cat-item <?= $filter == 'selesai' ? 'active' : '' ?>">Selesai</a>
                </div>

                <div class="table-container">
                    <table class="kamar-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Penghuni</th>
                                <th>Tanggal</th>
                                <th>Isi Laporan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0) : ?>
                                <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                                    <tr>
                                        <td>#<?= htmlspecialchars((string)$row['id_pengaduan']) ?></td>

                                        <td>
                                            <strong><?= htmlspecialchars((string)$row['nama_penghuni']) ?></strong>
                                            <br>
                                            <span class="badge-kamar" style="font-size: 11px; background: #e5e7eb; padding: 2px 6px; border-radius: 4px;">
                                                Kamar <?= !empty($row['nomor_kamar']) ? htmlspecialchars((string)$row['nomor_kamar']) : '-' ?>
                                            </span>
                                        </td>

                                        <td><?= date('d M Y', strtotime($row['tgl_lapor'])) ?></td>

                                        <td style="max-width: 300px; word-wrap: break-word; white-space: normal;">
                                            <?= htmlspecialchars((string)$row['deskripsi']) ?>
                                        </td>

                                        <td>
                                            <span class="badge-status <?= strtolower((string)$row['status_pengaduan']) ?>">
                                                <?= ucfirst((string)$row['status_pengaduan']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <form action="pengaduan.php" method="POST" style="display: inline-flex; gap: 5px; align-items: center;">
                                                <input type="hidden" name="id_pengaduan" value="<?= $row['id_pengaduan'] ?>">
                                                <input type="hidden" name="action_update" value="1">
                                                <select name="status_baru" style="padding: 4px 8px; border-radius: 4px; border: 1px solid #ccc; font-size: 13px;">
                                                    <option value="menunggu" <?= $row['status_pengaduan'] == 'menunggu' ? 'selected' : '' ?>>Baru (Menunggu)</option>
                                                    <option value="proses" <?= $row['status_pengaduan'] == 'proses' ? 'selected' : '' ?>>Proses</option>
                                                    <option value="selesai" <?= $row['status_pengaduan'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                                </select>
                                                <button type="submit" title="Simpan Perubahan" style="background: #81A6C6; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer;">
                                                    <i class="fas fa-save"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 50px; color: #999;">
                                        <i class="fas fa-exclamation-triangle" style="font-size: 40px; display: block; margin-bottom: 10px; opacity: 0.3;"></i>
                                        Belum ada data pengaduan untuk kategori <strong><?= ucfirst($filter) ?></strong>.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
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