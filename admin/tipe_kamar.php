<?php
require __DIR__ . "/auth.php";
include "../koneksi.php";
$search = $_GET['search'] ?? '';
/** @var mysqli $koneksi */

$query_tipe = mysqli_query($koneksi, "
SELECT * FROM tipe_kamar WHERE id_tipe LIKE '%$search%'OR nama_tipe LIKE '%$search%'OR fasilitas LIKE '%$search%'");

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tipe Kamar - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/tipe_kamar_admin.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=4">
</head>

<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <header class="header-title" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h1>Kelola Tipe Kamar</h1>
                    <p>Pengelolaan Tipe Kamar dan Tambah Tipe Kamar</p>
                </div>
                <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
            </header>

            <div class="action-bar">
                <form method="GET" class="search-box" id="searchForm">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" id="searchInput" placeholder="Cari tipe kamar..." value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>">
                </form>
                <button type="button" class="btn-tambah" id="btn-tambah-tipe" onclick="openModalTambahTipe()">
                    <i class="fas fa-plus"></i> Tambah Tipe Kamar
                </button>
            </div>

            <!-- Table Container -->
            <div class="table-container">
                <table class="tipe-table">
                    <thead>
                        <tr>
                            <th>Id Tipe</th>
                            <th>Nama Tipe</th>
                            <th>Fasilitas</th>
                            <th>Harga</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($query_tipe) > 0) {
                            while ($row = mysqli_fetch_assoc($query_tipe)) {
                        ?>
                                <tr>
                                    <td style="vertical-align: middle;"><strong>#<?= $row['id_tipe']; ?></strong></td>
                                    <td style="vertical-align: middle;"><?= $row['nama_tipe']; ?></td>
                                    <td style="vertical-align: middle;">
                                        <span style="font-size: 13px; color: #666; line-height: 1.5;">
                                            <?= nl2br($row['fasilitas'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td style="vertical-align: middle; font-weight: bold;">
                                        Rp <?= number_format($row['harga'], 0, ',', '.'); ?>
                                    </td>
                                    <td style="vertical-align: middle; text-align: center;">
                                        <div style="display: flex; gap: 15px; justify-content: center; align-items: center;">
                                            <a href="javascript:void(0)" style="color: #5B8FB9;" title="Edit Tipe"
                                               onclick='openModalEditTipe(<?= (int)$row["id_tipe"]; ?>, <?= json_encode((string)$row["nama_tipe"]); ?>, <?= (int)$row["harga"]; ?>, <?= json_encode((string)($row["fasilitas"] ?? "")); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="hapus_tipe.php?id=<?= $row['id_tipe']; ?>" style="color: #EF4444;" onclick="return confirm('Yakin mau hapus tipe ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                            echo '<tr><td colspan="5" style="text-align: center; color: #888; padding: 20px;">Belum ada data</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Tipe Kamar -->
    <div class="admin-modal-overlay" id="modalTambahTipe">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <div>
                    <h2>Tambah Tipe Kamar</h2>
                    <p>Tambahkan tipe kamar baru beserta harga dan fasilitas.</p>
                </div>
                <button type="button" class="admin-modal-close" onclick="closeModalTipe('modalTambahTipe')">&times;</button>
            </div>
            <form action="proses_tambah_tipe.php" method="POST">
                <div class="admin-modal-group">
                    <label>Nama Tipe Kamar</label>
                    <input type="text" name="nama_tipe" placeholder="Contoh: VIP / Deluxe" required>
                </div>
                <div class="admin-modal-group">
                    <label>Harga Per Bulan (Rp)</label>
                    <input type="number" name="harga" min="0" placeholder="Contoh: 1200000" required>
                </div>
                <div class="admin-modal-group">
                    <label>Fasilitas</label>
                    <textarea name="fasilitas" rows="3" placeholder="Contoh: AC, WiFi, Kamar Mandi Dalam" required></textarea>
                </div>
                <div class="admin-modal-actions">
                    <button type="button" class="admin-btn-cancel" onclick="closeModalTipe('modalTambahTipe')">Batal</button>
                    <button type="submit" name="simpan" class="admin-btn-submit">Simpan Tipe</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Tipe Kamar -->
    <div class="admin-modal-overlay" id="modalEditTipe">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <div>
                    <h2 id="editTipeTitle">Edit Tipe Kamar</h2>
                    <p>Perbarui nama tipe, tarif bulanan, dan fasilitas.</p>
                </div>
                <button type="button" class="admin-modal-close" onclick="closeModalTipe('modalEditTipe')">&times;</button>
            </div>
            <form action="proses_edit_tipe.php" method="POST">
                <input type="hidden" name="id_tipe" id="editIdTipe">
                <div class="admin-modal-group">
                    <label>Nama Tipe Kamar</label>
                    <input type="text" name="nama_tipe" id="editNamaTipe" required>
                </div>
                <div class="admin-modal-group">
                    <label>Harga Per Bulan (Rp)</label>
                    <input type="number" name="harga" id="editHargaTipe" min="0" required>
                </div>
                <div class="admin-modal-group">
                    <label>Fasilitas</label>
                    <textarea name="fasilitas" id="editFasilitasTipe" rows="3" required></textarea>
                </div>
                <div class="admin-modal-actions">
                    <button type="button" class="admin-btn-cancel" onclick="closeModalTipe('modalEditTipe')">Batal</button>
                    <button type="submit" name="update" class="admin-btn-submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModalTambahTipe() {
            document.getElementById('modalTambahTipe').classList.add('open');
        }
        function openModalEditTipe(id, nama, harga, fasilitas) {
            document.getElementById('editTipeTitle').textContent = 'Edit Tipe: ' + nama;
            document.getElementById('editIdTipe').value = id;
            document.getElementById('editNamaTipe').value = nama;
            document.getElementById('editHargaTipe').value = harga;
            document.getElementById('editFasilitasTipe').value = fasilitas;
            document.getElementById('modalEditTipe').classList.add('open');
        }
        function closeModalTipe(id) {
            document.getElementById(id).classList.remove('open');
        }
        document.querySelectorAll('.admin-modal-overlay').forEach(function(ov) {
            ov.addEventListener('click', function(e) {
                if (e.target === ov) ov.classList.remove('open');
            });
        });
    </script>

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