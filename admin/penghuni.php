<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
$search = $_GET['search'] ?? '';
/** @var mysqli $koneksi */

$query = "SELECT c.no_ktp, c.nama, c.no_hp, c.kontak_keluarga,
                 k.nomor_kamar,
                 k.id_kamar,
                 MAX(t.id_transaksi) AS id_transaksi,
                 MAX(t.periode) AS periode,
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
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/penghuni.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=4">
</head>

<body>
    <div class="dashboard-wrapper">

            <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="header-title">
                    <h1>Manajemen Penghuni</h1>
                    <p>Kelola Data Penghuni Kos-kosan</p>
                </div>
                <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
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
                                                <a href="javascript:void(0)" class="btn-edit" title="Edit Penghuni"
                                                   onclick='openModalEditPenghuni(<?= json_encode((string)$row["no_ktp"]); ?>, <?= (int)($row["id_transaksi"] ?? 0); ?>, <?= json_encode((string)$row["nama"]); ?>, <?= json_encode((string)($row["nomor_kamar"] ?? "-")); ?>, <?= json_encode((string)($row["no_hp"] ?? "")); ?>, <?= json_encode((string)($row["kontak_keluarga"] ?? "")); ?>, <?= json_encode((string)(!empty($row["tgl_masuk"]) && $row["tgl_masuk"] !== "0000-00-00" ? $row["tgl_masuk"] : date("Y-m-d"))); ?>, <?= max(1, (int)($row["periode"] ?? 1)); ?>)'><i class="fas fa-edit"></i></a>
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

    <!-- Modal Edit Penghuni -->
    <div class="admin-modal-overlay" id="modalEditPenghuni">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <div>
                    <h2>Edit Data Penghuni</h2>
                    <p>Ubah kontak, tanggal masuk, atau periode sewa.</p>
                </div>
                <button type="button" class="admin-modal-close" onclick="closeModalPenghuni()">&times;</button>
            </div>
            <form action="proses_edit_penghuni.php" method="POST">
                <input type="hidden" name="no_ktp" id="epNoKtp">
                <input type="hidden" name="id_transaksi" id="epIdTransaksi">
                <div class="admin-modal-group">
                    <label>Nama Penghuni</label>
                    <input type="text" id="epNama" readonly>
                </div>
                <div class="admin-modal-group">
                    <label>Kamar Saat Ini</label>
                    <input type="text" id="epKamar" readonly>
                </div>
                <div class="modal-grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="admin-modal-group">
                        <label>Kontak HP</label>
                        <input type="text" name="no_hp" id="epNoHp" required>
                    </div>
                    <div class="admin-modal-group">
                        <label>Kontak Keluarga</label>
                        <input type="text" name="kontak_keluarga" id="epKontakKeluarga" required>
                    </div>
                </div>
                <div class="modal-grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="admin-modal-group">
                        <label>Tanggal Masuk Kos</label>
                        <input type="date" name="tgl_masuk" id="epTglMasuk" required>
                    </div>
                    <div class="admin-modal-group">
                        <label>Periode Sewa (Bulan)</label>
                        <input type="number" name="periode" id="epPeriode" min="1" required>
                    </div>
                </div>
                <div class="admin-modal-actions">
                    <button type="button" class="admin-btn-cancel" onclick="closeModalPenghuni()">Batal</button>
                    <button type="submit" name="update_penghuni" class="admin-btn-submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModalEditPenghuni(noKtp, idTransaksi, nama, nomorKamar, noHp, kontakKeluarga, tglMasuk, periode) {
            document.getElementById('epNoKtp').value = noKtp;
            document.getElementById('epIdTransaksi').value = idTransaksi || '';
            document.getElementById('epNama').value = nama;
            document.getElementById('epKamar').value = 'Kamar ' + nomorKamar;
            document.getElementById('epNoHp').value = noHp;
            document.getElementById('epKontakKeluarga').value = kontakKeluarga;
            document.getElementById('epTglMasuk').value = tglMasuk;
            document.getElementById('epPeriode').value = periode;
            document.getElementById('modalEditPenghuni').classList.add('open');
        }
        function closeModalPenghuni() {
            document.getElementById('modalEditPenghuni').classList.remove('open');
        }
        document.getElementById('modalEditPenghuni').addEventListener('click', function(e) {
            if (e.target === this) closeModalPenghuni();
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