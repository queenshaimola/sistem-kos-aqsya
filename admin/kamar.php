<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
$search = $_GET['search'] ?? '';
/** @var mysqli $koneksi */

$search_esc = mysqli_real_escape_string($koneksi, $search);
$query_kamar = "SELECT kamar.*, tipe_kamar.nama_tipe, tipe_kamar.harga, tipe_kamar.fasilitas, customer.nama as nama_penghuni 
                FROM kamar 
                LEFT JOIN tipe_kamar ON kamar.id_tipe = tipe_kamar.id_tipe 
                LEFT JOIN customer ON kamar.no_ktp = customer.no_ktp 
                WHERE kamar.nomor_kamar LIKE '%$search_esc%' OR tipe_kamar.nama_tipe LIKE '%$search_esc%' OR customer.nama LIKE '%$search_esc%' OR kamar.status_kamar LIKE '%$search_esc%'
                ORDER BY tipe_kamar.id_tipe ASC, kamar.nomor_kamar ASC";

$result_kamar = mysqli_query($koneksi, $query_kamar);
$total_kamar = mysqli_num_rows($result_kamar);
$query_stats = mysqli_query($koneksi, "SELECT 
    SUM(CASE WHEN status_kamar = 'terisi' THEN 1 ELSE 0 END) as terisi,
    SUM(CASE WHEN status_kamar = 'kosong' THEN 1 ELSE 0 END) as tersedia 
    FROM kamar");
$stats = mysqli_fetch_assoc($query_stats);
$q_tipe_list = mysqli_query($koneksi, "SELECT id_tipe, nama_tipe, fasilitas FROM tipe_kamar ORDER BY id_tipe ASC");
$daftar_tipe_kamar = $q_tipe_list ? mysqli_fetch_all($q_tipe_list, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kamar - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/sidebar.css?v=4">
    <link rel="stylesheet" href="../assets/css/kamar_admin.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=5">
</head>

<body>
    <div class="dashboard-wrapper">

        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="header-title">
                    <h1>Manajemen Kamar</h1>
                    <p>Kelola Data Kamar Kos-kosan</p>
                </div>
                <?php render_notif_bell($koneksi, 'admin', null, '../'); ?>
            </header>

            <div class="kamar-summary-row" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 24px; margin-bottom: 24px;">
                <div style="background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 14px rgba(15,23,42,0.04);">
                    <div>
                        <span style="font-size: 13px; font-weight: 600; color: #6B7280; display: block; margin-bottom: 6px;">Total Kamar</span>
                        <h3 style="margin: 0; font-size: 26px; font-weight: 700; color: #111827;"><?= $total_kamar; ?></h3>
                    </div>
                    <div style="width: 46px; height: 46px; border-radius: 12px; background: #EFF6FF; color: #5B8FB9; display: flex; align-items: center; justify-content: center; font-size: 18px;"><i class="fas fa-door-open"></i></div>
                </div>
                <div style="background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 14px rgba(15,23,42,0.04);">
                    <div>
                        <span style="font-size: 13px; font-weight: 600; color: #15803D; display: block; margin-bottom: 6px;">Kamar Tersedia</span>
                        <h3 style="margin: 0; font-size: 26px; font-weight: 700; color: #111827;"><?= (int)($stats['tersedia'] ?? 0); ?></h3>
                    </div>
                    <div style="width: 46px; height: 46px; border-radius: 12px; background: #DCFCE7; color: #15803D; display: flex; align-items: center; justify-content: center; font-size: 18px;"><i class="fas fa-check-circle"></i></div>
                </div>
                <div style="background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 14px rgba(15,23,42,0.04);">
                    <div>
                        <span style="font-size: 13px; font-weight: 600; color: #B91C1C; display: block; margin-bottom: 6px;">Kamar Terisi</span>
                        <h3 style="margin: 0; font-size: 26px; font-weight: 700; color: #111827;"><?= (int)($stats['terisi'] ?? 0); ?></h3>
                    </div>
                    <div style="width: 46px; height: 46px; border-radius: 12px; background: #FEE2E2; color: #B91C1C; display: flex; align-items: center; justify-content: center; font-size: 18px;"><i class="fas fa-user-check"></i></div>
                </div>
            </div>

            <div class="action-bar" style="margin-top: 0;">
                <form method="GET" class="search-box" id="searchForm">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" id="searchInput" placeholder="Cari nomor kamar atau penghuni..." value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>">
                </form>
                <button type="button" class="btn-tambah" style="border: none; cursor: pointer;" onclick="openModalTambahKamar()">
                    <i class="fas fa-plus"></i> Tambah Kamar
                </button>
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
                                        <a href="javascript:void(0)" class="edit" title="Edit Kamar"
                                           onclick='openModalEditKamar(<?= (int)$row["id_kamar"]; ?>, <?= json_encode((string)$row["nomor_kamar"]); ?>, <?= (int)$row["id_tipe"]; ?>, <?= json_encode(strtolower((string)$row["status_kamar"])); ?>)'><i class="far fa-edit"></i></a>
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
        </div>
    </div>

    <!-- Modal Tambah Kamar -->
    <div class="admin-modal-overlay" id="modalTambahKamar">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <div>
                    <h2>Tambah Unit Kamar</h2>
                    <p>Tambahkan unit kamar baru sesuai tipe yang tersedia.</p>
                </div>
                <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalTambahKamar')">&times;</button>
            </div>
            <form action="proses_tambah_kamar.php" method="POST">
                <div class="admin-modal-group">
                    <label>Nomor Kamar</label>
                    <input type="text" name="nomor_kamar" placeholder="Contoh: A05 / B04" required>
                </div>
                <div class="admin-modal-group">
                    <label>Tipe Kamar</label>
                    <select name="id_tipe" id="tambahTipeSelect" required onchange="updateFasilitasPreview('tambahTipeSelect', 'tambahFasilitasPreview')">
                        <option value="">-- Pilih Tipe Kamar --</option>
                        <?php foreach ($daftar_tipe_kamar as $tp) : ?>
                            <option value="<?= (int)$tp['id_tipe']; ?>"><?= htmlspecialchars($tp['nama_tipe']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-modal-group">
                    <label>Fasilitas Tipe</label>
                    <textarea id="tambahFasilitasPreview" rows="2" readonly placeholder="Otomatis terisi sesuai tipe kamar"></textarea>
                </div>
                <input type="hidden" name="status_kamar" value="kosong">
                <div class="admin-modal-actions">
                    <button type="button" class="admin-btn-cancel" onclick="closeAdminModal('modalTambahKamar')">Batal</button>
                    <button type="submit" name="simpan" class="admin-btn-submit">Simpan Kamar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Kamar -->
    <div class="admin-modal-overlay" id="modalEditKamar">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <div>
                    <h2 id="editKamarTitle">Edit Kamar</h2>
                    <p>Ubah nomor unit, tipe, atau status kamar.</p>
                </div>
                <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalEditKamar')">&times;</button>
            </div>
            <form action="proses_edit_kamar.php" method="POST">
                <input type="hidden" name="id_kamar" id="editIdKamar">
                <div class="admin-modal-group">
                    <label>Nomor Unit Kamar</label>
                    <input type="text" name="nomor_kamar" id="editNomorKamar" required>
                </div>
                <div class="admin-modal-group">
                    <label>Pilih Tipe Kamar</label>
                    <select name="id_tipe" id="editTipeKamar" required onchange="updateFasilitasPreview('editTipeKamar', 'editFasilitasPreview')">
                        <?php foreach ($daftar_tipe_kamar as $tp) : ?>
                            <option value="<?= (int)$tp['id_tipe']; ?>"><?= htmlspecialchars($tp['nama_tipe']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-modal-group">
                    <label>Status Kamar</label>
                    <select name="status_kamar" id="editStatusKamar" required>
                        <option value="kosong">Tersedia (Kosong)</option>
                        <option value="booking">Dipesan (Booking)</option>
                        <option value="terisi">Terisi</option>
                    </select>
                </div>
                <div class="admin-modal-group">
                    <label>Fasilitas Saat Ini (Berdasarkan Tipe)</label>
                    <textarea id="editFasilitasPreview" rows="2" readonly></textarea>
                    <small>*Fasilitas dikelola melalui menu Tipe Kamar</small>
                </div>
                <div class="admin-modal-actions">
                    <button type="button" class="admin-btn-cancel" onclick="closeAdminModal('modalEditKamar')">Batal</button>
                    <button type="submit" name="update" class="admin-btn-submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const fasilitasByTipe = <?= json_encode(array_column($daftar_tipe_kamar, 'fasilitas', 'id_tipe')); ?>;

        function updateFasilitasPreview(selectId, textareaId) {
            const idTipe = document.getElementById(selectId).value;
            document.getElementById(textareaId).value = fasilitasByTipe[idTipe] || '';
        }

        function openAdminModal(id) {
            document.getElementById(id).classList.add('open');
        }

        function closeAdminModal(id) {
            document.getElementById(id).classList.remove('open');
        }

        function openModalTambahKamar() {
            document.getElementById('tambahTipeSelect').value = '';
            document.getElementById('tambahFasilitasPreview').value = '';
            openAdminModal('modalTambahKamar');
        }

        function openModalEditKamar(id, nomor, idTipe, status) {
            document.getElementById('editKamarTitle').textContent = 'Edit Kamar Unit: ' + nomor;
            document.getElementById('editIdKamar').value = id;
            document.getElementById('editNomorKamar').value = nomor;
            document.getElementById('editTipeKamar').value = String(idTipe);
            document.getElementById('editStatusKamar').value = status || 'kosong';
            updateFasilitasPreview('editTipeKamar', 'editFasilitasPreview');
            openAdminModal('modalEditKamar');
        }

        document.querySelectorAll('.admin-modal-overlay').forEach(function(overlay) {
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) overlay.classList.remove('open');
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