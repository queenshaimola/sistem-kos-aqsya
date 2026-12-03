<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
$search = $_GET['search'] ?? '';
/** @var mysqli $koneksi */

$query = "SELECT c.no_ktp, c.nama, c.no_hp, c.kontak_keluarga,
                 k.nomor_kamar,
                 k.id_kamar,
                 IFNULL(MAX(t.tgl_masuk), MAX(p.tgl_pesan)) AS tgl_masuk
          FROM kamar k
          JOIN customer c ON c.no_ktp = k.no_ktp
          LEFT JOIN pesanan p ON c.no_ktp = p.no_ktp AND p.id_kamar = k.id_kamar AND p.status_pesanan = 'lunas'
          LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan
          WHERE LOWER(k.status_kamar) = 'terisi' AND k.no_ktp IS NOT NULL AND k.no_ktp != ''";

if (!empty($search)) {
    $query .= " AND (c.nama LIKE '%$search%' OR k.nomor_kamar LIKE '%$search%' OR c.no_hp LIKE '%$search%' OR c.kontak_keluarga LIKE '%$search%')";
}

$query .= " GROUP BY c.no_ktp, c.nama, c.no_hp, c.kontak_keluarga, k.nomor_kamar, k.id_kamar ORDER BY tgl_masuk DESC";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($koneksi));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Manajemen Penghuni - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/penghuni.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
</head>

<body>
    <div class="dashboard-wrapper">

            <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header>
                <div class="header-title">
                    <h1>Manajemen Penghuni</h1>
                    <p>Kelola Data Penghuni Kos-kosan</p>
                </div>
            </header>

            <section class="data-section">
                <div class="action-bar">
                    <form method="GET" class="search-box" id="searchForm">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" id="searchInput" placeholder="Masukkan nama, kamar, atau telepon..." value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>">
                    </form>
                </div>

                <div class="table-container">
                    <table class="kamar-table">
                        <thead>
                            <tr>
                                <th>Nama Penghuni</th>
                                <th>Kamar</th>
                                <th>Kontak HP</th>
                                <th>Kontak Keluarga</th>
                                <th>Tanggal Masuk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($result) > 0) :
                                while ($row = mysqli_fetch_assoc($result)) :
                            ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <span class="user-name"><?= htmlspecialchars($row['nama']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo (!empty($row['nomor_kamar']) && $row['nomor_kamar'] != '') ? $row['nomor_kamar'] : '-'; ?></td>
                                        <td>
                                            <div class="contact-info">
                                                <div><i class="fas fa-phone-alt" style="margin-right: 8px; color: #81A6C6;"></i> <?= htmlspecialchars($row['no_hp']); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="contact-info">
                                                <div><i class="fas fa-user-friends" style="margin-right: 8px; color: #81A6C6;"></i> <?= !empty($row['kontak_keluarga']) ? htmlspecialchars($row['kontak_keluarga']) : '-'; ?></div>
                                            </div>
                                        </td>
                                        <td><?= (!empty($row['tgl_masuk']) && $row['tgl_masuk'] != '0000-00-00') ? date('d M Y', strtotime($row['tgl_masuk'])) : '-'; ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <a href="edit_penghuni.php?id=<?= $row['id_kamar']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                                <a href="hapus_penghuni.php?id=<?= $row['id_kamar']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus data penghuni?')"><i class="fas fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                endwhile;
                            else :
                                ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #888;">
                                        Belum ada penghuni aktif (Transaksi Lunas).
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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