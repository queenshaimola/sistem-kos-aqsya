<?php
session_start();
include 'koneksi.php';
include 'includes/notifikasi.php';

$query_tipe_filter = mysqli_query($koneksi, "SELECT * FROM tipe_kamar ORDER BY id_tipe ASC");
$daftar_tipe = $query_tipe_filter ? mysqli_fetch_all($query_tipe_filter, MYSQLI_ASSOC) : [];

$query_kamar = mysqli_query($koneksi, "
    SELECT k.*, tk.nama_tipe, tk.harga, tk.fasilitas
    FROM kamar k
    JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
    ORDER BY tk.id_tipe ASC, k.nomor_kamar ASC
");

$filter_q      = trim($_GET['q'] ?? '');
$filter_tipe   = trim($_GET['tipe'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

$nama = "User";
if (isset($_SESSION['id_user'])) {
    $id_user = (int)$_SESSION['id_user'];
    $nama    = $_SESSION['nama'] ?? 'User';

    if (($_SESSION['akses'] ?? '') === 'penghuni') {
        $data = q_row(q($koneksi, "SELECT nama FROM customer WHERE id_user = ?", 'i', $id_user));
        if ($data) {
            $nama = $data['nama'];
        }
    }
}
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="initial-scale=1, width=device-width" />

  <link rel="stylesheet" href="assets/css/global.css" />
  <link rel="stylesheet" href="assets/css/index.css?v=3" />

  <link
    rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" />
  <link
    rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Roboto:wght@500&display=swap" />

    <style>
  /* Grid Kamar Otomatis Menyesuaikan Lebar Layar */
  .frame-parent4 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
    gap: 20px;
  }

  /* Responsif untuk Layar Tablet & HP (maksimal 768px) */
  @media (max-width: 768px) {
    .rectangle-parent {
      padding: 12px 20px !important;
      flex-wrap: wrap;
      gap: 10px;
    }
    .hero-section {
      height: 420px !important;
    }
    .hero-content {
      width: 92% !important;
      top: 58% !important;
    }
    .hero-content h1 {
      font-size: 28px !important;
    }
    .hero-content span {
      font-size: 14px !important;
    }
    .facility-icons {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 12px;
    }
    .footer-container {
      flex-direction: column;
      gap: 20px;
      padding: 30px 20px;
    }
  }
</style>
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>

<body>
  <?php render_flash_notif(); ?>
  <section class="dashboard-user1-inner" style="position: absolute; width: 100%; top: 0; left: 0; z-index: 100; background: rgba(255,255,255,0.9);">
    <header class="rectangle-parent" style="display: flex; justify-content: space-between; align-items: center; padding: 15px 50px; width: 100%; box-sizing: border-box;">

      <div class="frame-parent" style="display: flex; align-items: center; gap: 15px;">
        <div class="key">
          <a href="index.php">
            <img class="icon" src="assets/img/key.png" alt="Logo Kos" style="width: 25px; height: 25px; object-fit: contain;">
          </a>
        </div>
        <h3 class="kos-aqsya-residence" style="margin: 0; font-size: 1.2rem; font-weight: 700;">Kos Aqsya Residence</h3>
      </div>

      <nav class="frame-group" style="display: flex; align-items: center; gap: 20px;">

        <?php if (isset($_SESSION['id_user'])): ?>
          <?php if ($_SESSION['akses'] == 'admin'): ?>
            <h2 class="beranda" onclick="window.location.href='admin/dashboard_admin.php'" style="margin: 0; font-size: 1rem; cursor: pointer;">Dashboard Admin</h2>
          <?php else: ?>
            <h2 class="beranda" onclick="window.location.href='user/dashboard_private_user.php'" style="margin: 0; font-size: 1rem; cursor: pointer;">Dashboard Saya</h2>
          <?php endif; ?>

          <?php render_notif_bell($koneksi, $_SESSION['akses'] ?? 'penghuni', (int)$_SESSION['id_user'], ''); ?>

          <div style="display: flex; align-items: center; gap: 8px; border: 1px solid #81A6C6; padding: 6px 15px; border-radius: 20px; color: #81A6C6; font-weight: 500;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
              <path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0z" />
              <path fill-rule="evenodd" d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8zm8-7a7 7 0 0 0-5.468 11.37C3.242 11.226 4.805 10 8 10s4.757 1.225 5.468 2.37A7 7 0 0 0 8 1z" />
            </svg>
            <span><?php echo htmlspecialchars($nama); ?></span>
          </div>
          <a href="logout.php" class="logout-link" style="text-decoration: none; color: red; font-size: 0.9rem;">Keluar</a>
        <?php else: ?>
          <a href="login.php" class="button-masuk" style="text-decoration: none; border: 1px solid #81A6C6; color: #81A6C6; padding: 8px 20px; border-radius: 5px; font-weight: 500;">Masuk</a>
          <a href="daftar.php" class="button-daftar" style="text-decoration: none; background: #81A6C6; color: white; padding: 8px 20px; border-radius: 5px; font-weight: 500;">Daftar</a>
        <?php endif; ?>
      </nav>
    </header>
  </section>

  <div class="dashboard-user1">
    <div class="hero-section" style="position: relative; width: 100%; height: 500px; overflow: hidden; margin: 0;">
      <img src="assets/img/bedroom_D1.jpg" style="width: 100%; height: 100%; object-fit: cover;">

      <div class="overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5);"></div>

      <div class="hero-content" style="position: absolute; top: 55%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: white; width: 80%; z-index: 2;">
        <h1 style="font-size: 48px; margin: 0; font-weight: 700;">Kos Aqsya Residence</h1>

        <div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 15px;">
          <img src="assets/img/map.png" style="width: 20px; filter: brightness(0) invert(1);">
          <span style="font-size: 18px;">Jl. Pantura, Bonadem, Kumpul Rejo, Kec. Kaliwungu, Kabupaten Kendal, Jawa Tengah</span>
        </div>

        <div style="margin-top: 15px; font-size: 20px; font-weight: bold;">
          <span style="color: #FFD700;">★</span> 4.8 <span style="font-weight: normal; font-size: 16px;">(145 Ulasan)</span>
        </div>

        <p style="max-width: 700px; margin: 20px auto; font-size: 16px; line-height: 1.6; opacity: 0.9;">
          Kos putra dengan fasilitas lengkap di lokasi strategis Kaliwungu.
        </p>
      </div>
    </div>
  </div>
  <section class="frame-section">
    <div class="frame-parent3">
      <div class="fasilitas-kos-wrapper">
        <h2 class="fasilitas-kos">Fasilitas Kos</h2>
      </div>
      <div class="facility-icons">
        <div class="facility-rows">
          <div class="fasilitas1">
            <div class="fasilitas1-child"></div>
            <div class="icon-rows">
              <img class="wifi-icon" alt="wifi" src="assets/img/wifi.png" />
            </div>
            <div class="wifi-100mbps">WiFi<br />100Mbps</div>
          </div>
        </div>
        <div class="fasilitas-2">
          <div class="fasilitas1-child"></div>
          <div class="directions-car-wrapper">
            <img
              class="parkir-icon"
              alt="parkir"
              src="assets/img/parkir.png" />
          </div>
          <div class="parkir-motor">Parkir Motor & Mobil</div>
        </div>
        <div class="fasilitas-3">
          <div class="fasilitas1-child"></div>
          <div class="coffee-wrapper">
            <img class="dapur-icon" alt="dapur" src="assets/img/dapur.png" />
          </div>
          <div class="dapur-icon">Dapur<br />Bersama</div>
        </div>
        <div class="fasilitas-4">
          <div class="fasilitas1-child"></div>
          <div class="shield-wrapper">
            <div class="shield">
              <img class="icon2" alt="cctv" src="assets/img/cctv.png" />
            </div>
          </div>
          <h3 class="cctv">CCTV</h3>
        </div>
        <div class="fasilitas-5">
          <div class="fasilitas1-child"></div>
          <div class="message-circle-wrapper">
            <div class="shield">
              <img class="icon3" alt="tamu" src="assets/img/tamu.png" />
            </div>
          </div>
          <h3 class="cctv">Ruang Tamu</h3>
        </div>
        <div class="fasilitas-6">
          <div class="fasilitas1-child"></div>
          <div class="shield">
            <img class="icon4" alt="" src="assets/img/ac.png" />
          </div>
          <div class="ac-wrapper">
            <h3 class="ac">AC</h3>
          </div>
        </div>
        <div class="fasilitas-7-wrapper">
          <div class="fasilitas-7">
            <div class="fasilitas1-child"></div>
            <div class="users-wrapper">
              <div class="shield">
                <img class="icon5" alt="" src="assets/img/kamarmandi.png" />
              </div>
            </div>
            <div class="parkir-motor">Kamar Mandi<br />Dalam</div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <main class="select-fields-parent" id="daftar-kamar">
    <div class="room-catalog-wrap">
      <div class="room-filter-header">
        <h2 class="kamar-tersedia room-section-title">Daftar Kamar</h2>
        <p class="room-section-subtitle">Pilih tipe kamar dan cek ketersediaan unit kos yang masih kosong atau sudah terisi</p>
      </div>

      <div class="room-menu-bar">
        <div class="room-menu-group">
          <label for="filterTipe">Tipe Kamar</label>
          <select id="filterTipe">
            <option value="">Semua Tipe</option>
            <?php foreach ($daftar_tipe as $tp) : ?>
              <option value="<?= (int)$tp['id_tipe']; ?>" <?= ($filter_tipe === (string)$tp['id_tipe']) ? 'selected' : ''; ?>>
                <?= htmlspecialchars($tp['nama_tipe']); ?> (Rp <?= number_format((float)$tp['harga'], 0, ',', '.'); ?>/bln)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="room-menu-divider"></div>

        <div class="status-quick-pills">
          <button type="button" class="status-pill active" data-pill-status="" onclick="setStatusPill(this, '')">Semua Status</button>
          <button type="button" class="status-pill" data-pill-status="kosong" onclick="setStatusPill(this, 'kosong')">Tersedia</button>
          <button type="button" class="status-pill" data-pill-status="terisi" onclick="setStatusPill(this, 'terisi')">Terisi</button>
        </div>

        <div id="roomCountInfo" class="room-count-badge"></div>
      </div>

    <style>
      .room-catalog-wrap {
        max-width: 1180px;
        margin: 0 auto;
      }
      .room-filter-header {
        text-align: center;
        margin-bottom: 24px;
      }
      .room-section-title {
        font-size: 28px !important;
        font-weight: 700;
        color: #1F2937;
        margin: 0 0 8px 0 !important;
      }
      .room-section-subtitle {
        margin: 0;
        color: #6B7280;
        font-size: 14px;
      }
      .room-menu-bar {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        background: #ffffff;
        padding: 14px 22px;
        border-radius: 14px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
        border: 1px solid #E5E7EB;
        margin: 0 auto 30px;
        width: fit-content;
        max-width: 100%;
      }
      .room-menu-group {
        display: flex;
        align-items: center;
        gap: 10px;
      }
      .room-menu-group label {
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        white-space: nowrap;
      }
      .room-menu-group select {
        height: 38px;
        padding: 0 12px;
        border: 1px solid #D1D5DB;
        border-radius: 8px;
        background: #F9FAFB;
        font-size: 13.5px;
        color: #111827;
        outline: none;
        cursor: pointer;
      }
      .room-menu-divider {
        width: 1px;
        height: 24px;
        background: #E5E7EB;
      }
      .status-quick-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 0;
      }
      .status-pill {
        border: 1px solid #D1D5DB;
        background: #FFFFFF;
        color: #4B5563;
        padding: 7px 16px;
        border-radius: 99px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
      }
      .status-pill:hover {
        border-color: #81A6C6;
        color: #81A6C6;
      }
      .status-pill.active {
        background: #81A6C6;
        border-color: #81A6C6;
        color: #FFFFFF;
      }
      .room-count-badge {
        font-size: 12.5px;
        font-weight: 600;
        color: #0369A1;
        background: #E0F2FE;
        padding: 6px 14px;
        border-radius: 99px;
        white-space: nowrap;
      }
      .tipe-group-section {
        margin-bottom: 34px;
      }
      .tipe-group-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
      }
      .tipe-group-heading h3 {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 700;
        color: #1F2937;
        display: flex;
        align-items: center;
        gap: 10px;
      }
      .tipe-group-badge {
        font-size: 12px;
        font-weight: 600;
        background: #E0F2FE;
        color: #0369A1;
        padding: 3px 10px;
        border-radius: 99px;
      }
      .frame-parent4.room-grid-clean {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 20px !important;
      }
      .deluxe-content {
        display: flex;
        flex-direction: column;
        background: var(--white);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        border: 1px solid #eee;
        transition: transform 0.3s ease, box-shadow 0.3s ease !important;
        cursor: pointer;
      }
      .deluxe-content:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12) !important;
      }
      .deluxe-info {
        flex: 1;
        display: flex;
        flex-direction: column;
      }
      .price-container {
        margin-top: auto !important;
      }
      @media (max-width: 992px) {
        .frame-parent4.room-grid-clean {
          grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
      }
      @media (max-width: 640px) {
        .room-menu-divider {
          display: none;
        }
        .room-menu-bar {
          width: 100%;
          justify-content: center;
          padding: 14px;
        }
        .room-menu-group {
          width: 100%;
          flex-direction: column;
          align-items: stretch;
          gap: 6px;
        }
        .room-menu-group select {
          width: 100%;
        }
        .status-quick-pills {
          justify-content: center;
          width: 100%;
        }
        .frame-parent4.room-grid-clean {
          grid-template-columns: 1fr !important;
        }
      }
    </style>

    <?php
    $semua_kamar = $query_kamar ? mysqli_fetch_all($query_kamar, MYSQLI_ASSOC) : [];
    $kamar_per_tipe = [];
    foreach ($semua_kamar as $kmr) {
      $tid = (string)$kmr['id_tipe'];
      if (!isset($kamar_per_tipe[$tid])) {
        $kamar_per_tipe[$tid] = [
          'nama_tipe' => $kmr['nama_tipe'],
          'harga'     => $kmr['harga'],
          'items'     => [],
        ];
      }
      $kamar_per_tipe[$tid]['items'][] = $kmr;
    }
    ?>

    <?php if (!empty($kamar_per_tipe)) : ?>
      <?php foreach ($kamar_per_tipe as $tid => $grup) :
        $jml_tersedia_tipe = 0;
        foreach ($grup['items'] as $g_item) {
          if (strtolower($g_item['status_kamar']) === 'kosong') $jml_tersedia_tipe++;
        }
      ?>
        <div class="tipe-group-section" data-group-tipe="<?= htmlspecialchars($tid); ?>">
          <div class="tipe-group-heading">
            <h3>
              Tipe <?= htmlspecialchars($grup['nama_tipe']); ?>
              <span class="tipe-group-badge"><?= $jml_tersedia_tipe; ?> / <?= count($grup['items']); ?> Tersedia</span>
            </h3>
            <span style="font-size: 13.5px; font-weight: 600; color: #81A6C6;">
              Rp <?= number_format((float)$grup['harga'], 0, ',', '.'); ?> / bulan
            </span>
          </div>

          <div class="frame-parent4 room-grid-clean">
            <?php foreach ($grup['items'] as $kamar) :
              $status = strtolower($kamar['status_kamar']);
              if ($status === 'terisi') {
                $badge_text = 'Terisi';
                $badge_bg   = '#e74c3c';
                $status_filter_val = 'terisi';
              } elseif ($status === 'booking') {
                $badge_text = 'Dipesan';
                $badge_bg   = '#f59e0b';
                $status_filter_val = 'terisi';
              } else {
                $badge_text = 'Tersedia';
                $badge_bg   = '#8bc34a';
                $status_filter_val = 'kosong';
              }

              $is_deluxe  = (stripos($kamar['nama_tipe'], 'deluxe') !== false || $kamar['id_tipe'] == 1);
              $foto_card  = $is_deluxe ? 'bedroom_D1.jpg' : 'bedroom_S1.jpeg';
              $ukuran_kmr = !empty($kamar['ukuran']) ? $kamar['ukuran'] : ($is_deluxe ? '20m²' : '12m²');
              $search_blob = strtolower($kamar['nama_tipe'] . ' ' . $kamar['nomor_kamar'] . ' ' . ($kamar['fasilitas'] ?? '') . ' ' . $badge_text);
            ?>
              <section class="deluxe-content room-card-item"
                       onclick="window.location.href='detail_kamar.php?id_tipe=<?= $kamar['id_tipe']; ?>&id_kamar=<?= $kamar['id_kamar']; ?>'"
                       data-tipe="<?= (int)$kamar['id_tipe']; ?>"
                       data-status="<?= $status_filter_val; ?>"
                       data-raw-status="<?= htmlspecialchars($status); ?>"
                       data-search="<?= htmlspecialchars($search_blob); ?>">
                <div class="tempimagedb346c-1-parent" style="position: relative; height: 200px;">
                  <img class="tempimagedb346c-1-icon" src="assets/img/<?= $foto_card; ?>" alt="<?= htmlspecialchars($kamar['nama_tipe']); ?>" style="width: 100%; height: 100%; object-fit: cover;" />
                  <div class="status-containers-inner" style="position: absolute; top: 10px; right: 10px; background: <?= $badge_bg; ?>; color: white; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                    <h3 style="margin:0; font-size: 12px;"><?= $badge_text; ?></h3>
                  </div>
                </div>
                <div class="deluxe-info" style="padding: 20px;">
                  <h2 class="deluxe-room-a1" style="margin: 0 0 5px 0; font-size: 1.5rem;"><?= htmlspecialchars($kamar['nama_tipe']); ?> <?= htmlspecialchars($kamar['nomor_kamar']); ?></h2>
                  <div class="single-1">Single - 1 Orang - <?= htmlspecialchars($ukuran_kmr); ?></div>

                  <div class="amenity-items-parent" style="margin-top: 10px; display: flex; gap: 5px; flex-wrap: wrap;">
                    <?php
                    if (!empty($kamar['fasilitas'])) {
                      $list_fasilitas = explode(',', $kamar['fasilitas']);
                      foreach ($list_fasilitas as $fasilitas_item) {
                        echo '<span class="amenity-items" style="background: #f0f0f0; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-right: 5px;">' . htmlspecialchars(trim($fasilitas_item)) . '</span>';
                      }
                    } else {
                      echo '<span class="amenity-items">-</span>';
                    }
                    ?>
                  </div>

                  <div class="price-container" style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #eee;">
                    <div class="mulai-dari">Mulai Dari</div>
                    <div class="price-range" style="display: flex; justify-content: space-between; align-items: center;">
                      <h2 class="rp-1000000" style="margin:0;">Rp <?= number_format((float)$kamar['harga'], 0, ',', '.'); ?> <small>/bln</small></h2>
                      <a href="detail_kamar.php?id_tipe=<?= $kamar['id_tipe']; ?>&id_kamar=<?= $kamar['id_kamar']; ?>" class="button-daftar2" style="text-decoration:none; background-color: #81A6C6; color: white; padding: 6px 18px; border-radius: 4px; font-size: 14px;">Detail</a>
                    </div>
                  </div>
                </div>
              </section>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div id="emptyRoomState" style="display: none; text-align: center; padding: 48px 20px; background: #fff; border-radius: 14px; border: 1px dashed #D1D5DB; margin-top: 10px;">
      <p style="margin: 0 0 8px 0; font-size: 16px; font-weight: 700; color: #374151;">Tidak ada kamar yang sesuai dengan pencarian Anda</p>
      <p style="margin: 0 0 16px 0; font-size: 13.5px; color: #6B7280;">Coba ubah kata kunci, tipe kamar, atau status ketersediaan.</p>
      <button type="button" onclick="resetRoomFilter()" style="background: #81A6C6; color: #fff; border: none; padding: 9px 20px; border-radius: 8px; font-weight: 600; cursor: pointer;">Tampilkan Semua Kamar</button>
    </div>
    </div>
  </main>

  <script>
    (function() {
      const tipeSelect = document.getElementById('filterTipe');
      const countInfo = document.getElementById('roomCountInfo');
      const emptyState = document.getElementById('emptyRoomState');
      const pills = document.querySelectorAll('.status-pill');
      let currentStatus = <?= json_encode($filter_status); ?>;

      function syncPills(val) {
        pills.forEach(function(p) {
          p.classList.toggle('active', (p.getAttribute('data-pill-status') || '') === val);
        });
      }

      window.setStatusPill = function(btn, val) {
        currentStatus = val;
        syncPills(val);
        window.applyRoomFilter();
      };

      window.applyRoomFilter = function() {
        const tipe = tipeSelect ? tipeSelect.value : '';
        const status = currentStatus || '';
        syncPills(status);

        const cards = document.querySelectorAll('.room-card-item');
        const groups = document.querySelectorAll('.tipe-group-section');
        let visibleCount = 0;

        cards.forEach(function(card) {
          const cTipe = card.getAttribute('data-tipe') || '';
          const cStatus = card.getAttribute('data-status') || '';

          const matchTipe = !tipe || cTipe === tipe;
          const matchStatus = !status || cStatus === status;

          if (matchTipe && matchStatus) {
            card.style.display = 'flex';
            visibleCount++;
          } else {
            card.style.display = 'none';
          }
        });

        groups.forEach(function(grp) {
          const visibleInGroup = Array.from(grp.querySelectorAll('.room-card-item')).some(function(c) {
            return c.style.display !== 'none';
          });
          grp.style.display = visibleInGroup ? 'block' : 'none';
        });

        if (countInfo) {
          countInfo.textContent = visibleCount + ' Kamar';
        }
        if (emptyState) {
          emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        }
      };

      window.resetRoomFilter = function() {
        if (tipeSelect) tipeSelect.value = '';
        currentStatus = '';
        window.applyRoomFilter();
      };

      if (tipeSelect) tipeSelect.addEventListener('change', window.applyRoomFilter);
      window.applyRoomFilter();
    })();
  </script>

    </div>
    </div>
  <footer class="footer">
    <div class="footer-container">
      <div class="footer-col footer-col-info">
        <h2 class="footer-title">Kos Aqsya Residence</h2>
        <p class="footer-desc">
          Kos modern dan nyaman dengan fasilitas lengkap di lokasi
          strategis Kaliwungu. Dekat dengan pusat bisnis, kampus, dan
          transportasi umum. Lingkungan aman dan nyaman.
        </p>
      </div>
      <div class="footer-col footer-col-contact">
        <h2 class="footer-title">Kontak</h2>
        <p class="footer-text">
          Aqsya<br />081234456567<br />kosaqsya@gmail.com
        </p>
      </div>
      <div class="footer-col footer-col-address">
        <h2 class="footer-title">Alamat</h2>
        <p class="footer-text">
          Jl. Mangu Indah No.88, Kaliwungu, Kab. Kendal<br />Jawa Tengah, 51372
        </p>
      </div>
    </div>
    <div class="footer-copyright">
      <p>© 2026 Kos Aqsya Residence. All rights reserved.</p>
    </div>
  </footer>
  </div>
</body>

</html>