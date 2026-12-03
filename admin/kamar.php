<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
$search = $_GET['search'] ?? '';
/** @var mysqli $koneksi */

$query_kamar = "SELECT kamar.*, tipe_kamar.nama_tipe, tipe_kamar.harga, tipe_kamar.fasilitas, customer.nama as nama_penghuni 
                FROM kamar LEFT JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe LEFT JOIN customer ON kamar.no_ktp = customer.no_ktp WHERE kamar.nomor_kamar LIKE '%$search%' OR tipe_kamar.nama_tipe LIKE '%$search%' OR customer.nama LIKE '%$search%' OR kamar.status_kamar LIKE '%$search%'";

$result_kamar = mysqli_query($koneksi, $query_kamar);
$total_kamar = mysqli_num_rows($result_kamar);
$query_stats = mysqli_query($koneksi, "SELECT 
    SUM(CASE WHEN status_kamar = 'terisi' THEN 1 ELSE 0 END) as terisi,
    SUM(CASE WHEN status_kamar = 'kosong' THEN 1 ELSE 0 END) as tersedia 
    FROM kamar");
$stats = mysqli_fetch_assoc($query_stats);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kamar - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/kamar_admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
</head>

<body>
    <div class="dashboard-wrapper">

        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div class="header-title">
                    <h1>Manajemen Kamar</h1>
                    <p>Kelola Data Kamar Kos-kosan</p>
                </div>
            </header>

            <div class="action-bar">
                <form method="GET" class="search-box" id="searchForm">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" id="searchInput" placeholder="Cari nomor kamar atau penghuni..." value="<?= $_GET['search'] ?? ''; ?>">
                </form>
                <a href="tambah_kamar.php" class="btn-tambah">
                    <i class="fas fa-plus"></i> Tambah Kamar
                </a>
            </div>

            <!-- Table Container -->
            <div class="table-container">
                <table class="kamar-table">
                    <thead>
                        <tr>
                            <th>ID Kamar</th>
                            <th>ID Tipe</th>
                            <th>Harga</th>
                            <th>Fasilitas</th>
                            <th>Status</th>
                            <th>Penghuni</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result_kamar) > 0) : ?>
                            <?php while ($row = mysqli_fetch_assoc($result_kamar)) : ?>
                                <tr>
                                    <td><strong><?php echo $row['nomor_kamar'] ?? $row['id_kamar']; ?></strong></td>

                                    <td><?php echo $row['nama_tipe']; ?></td>
                                    <td>Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></td>
                                    <td>
                                        <div class="facility-tags">
                                            <?php
                                            if (!empty($row['fasilitas'])) {
                                                $fasilitas_list = explode(',', $row['fasilitas']);
                                                foreach ($fasilitas_list as $fas) {
                                                    $fas_clean = trim($fas);
                                                    if ($fas_clean !== '') {
                                                        echo '<span class="tag">' . htmlspecialchars($fas_clean) . '</span>';
                                                    }
                                                }
                                            } else {
                                                echo '<span style="color: #999; font-size: 12px;">-</span>';
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $st = strtolower($row['status_kamar']);
                                        $label_status = ['kosong' => 'Tersedia', 'booking' => 'Dipesan', 'terisi' => 'Terisi'][$st] ?? 'Tersedia';
                                        $class_status = ($st === 'kosong') ? 'tersedia' : $st;
                                        ?>
                                        <span class="badge-status <?= $class_status; ?>"><?= $label_status; ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        if ($row['status_kamar'] == 'kosong' || empty($row['no_ktp'])) {
                                            echo '-';
                                        } else {
                                            echo htmlspecialchars($row['nama_penghuni'] ?? '-');
                                        }
                                        ?>
                                    </td>
                                    <td class="action-icons">
                                        <a href="edit_kamar.php?id=<?php echo $row['id_kamar']; ?>" class="edit"><i class="far fa-edit"></i></a>
                                        <?php if (strtolower($row['status_kamar']) === 'kosong') : ?>
                                            <a href="hapus_kamar.php?id=<?php echo $row['id_kamar']; ?>" class="delete" onclick="return confirm('Yakin ingin menghapus kamar nomor <?php echo $row['nomor_kamar']; ?>?')"><i class="far fa-trash-alt"></i></a>
                                        <?php else : ?>
                                            <span class="delete" style="opacity: 0.3; cursor: not-allowed;" title="Kamar sedang terisi/dipesan, tidak bisa dihapus"><i class="far fa-trash-alt"></i></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 20px;">Data kamar belum tersedia.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer Statistik -->
            <div class="table-footer">
                <p>Total: <?php echo $total_kamar; ?> Kamar - Terisi: <?php echo $stats['terisi'] ?? 0; ?> Kamar - Tersedia: <?php echo $stats['tersedia'] ?? 0; ?> Kamar</p>
            </div>
        </div>
    </div>


    <script>
        const btnMenu = document.getElementById('btn-menu');
        const sidebar = document.getElementById('sidebar');

        btnMenu.onclick = function() {
            sidebar.classList.toggle('expand');
        }
    </script>

    <script>
        let timeout = null;

        document.getElementById('searchInput').addEventListener('keyup', function() {

            clearTimeout(timeout);

            timeout = setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 500);

        });
    </script>
</body>

</html>