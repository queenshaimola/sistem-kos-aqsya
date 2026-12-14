<?php
/**
 * Helper Notifikasi (Flash Toast & Persistent Notification Bell)
 * Untuk Admin dan Penghuni (User).
 */

if (!function_exists('ensure_notif_table')) {
    function ensure_notif_table(mysqli $koneksi): void {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        @mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS notifikasi (
            id_notif INT AUTO_INCREMENT PRIMARY KEY,
            target_role ENUM('admin', 'penghuni') NOT NULL,
            id_user INT NULL,
            judul VARCHAR(120) NOT NULL,
            pesan TEXT NOT NULL,
            tipe ENUM('success', 'info', 'warning', 'error') NOT NULL DEFAULT 'info',
            link VARCHAR(255) NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_target (target_role, id_user, is_read, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

if (!function_exists('set_flash_notif')) {
    function set_flash_notif(string $pesan, string $tipe = 'success', string $judul = ''): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($judul === '') {
            $judul_map = [
                'success' => 'Berhasil',
                'error'   => 'Gagal',
                'warning' => 'Peringatan',
                'info'    => 'Informasi',
            ];
            $judul = $judul_map[$tipe] ?? 'Notifikasi';
        }
        $_SESSION['flash_notif'][] = [
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe'  => $tipe,
        ];
    }
}

if (!function_exists('add_db_notif')) {
    function add_db_notif(
        mysqli $koneksi,
        string $target_role,
        ?int $id_user,
        string $judul,
        string $pesan,
        string $tipe = 'info',
        ?string $link = null
    ): void {
        ensure_notif_table($koneksi);
        $role = ($target_role === 'admin') ? 'admin' : 'penghuni';
        $valid_types = ['success', 'info', 'warning', 'error'];
        if (!in_array($tipe, $valid_types, true)) {
            $tipe = 'info';
        }

        if ($id_user === null) {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO notifikasi (target_role, id_user, judul, pesan, tipe, link) VALUES (?, NULL, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sssss', $role, $judul, $pesan, $tipe, $link);
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO notifikasi (target_role, id_user, judul, pesan, tipe, link) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sissss', $role, $id_user, $judul, $pesan, $tipe, $link);
        }
        @mysqli_stmt_execute($stmt);
    }
}

if (!function_exists('get_user_id_by_ktp')) {
    function get_user_id_by_ktp(mysqli $koneksi, string $no_ktp): ?int {
        if ($no_ktp === '') return null;
        $stmt = mysqli_prepare($koneksi, "SELECT id_user FROM customer WHERE no_ktp = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $no_ktp);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        return ($row && !empty($row['id_user'])) ? (int)$row['id_user'] : null;
    }
}

if (!function_exists('get_notifs')) {
    function get_notifs(mysqli $koneksi, string $role, ?int $id_user = null, int $limit = 15): array {
        ensure_notif_table($koneksi);
        $items = [];
        $unread = 0;

        if ($role === 'admin') {
            $q_unread = mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM notifikasi WHERE target_role = 'admin' AND is_read = 0");
            $unread = (int)(mysqli_fetch_assoc($q_unread)['c'] ?? 0);

            $stmt = mysqli_prepare($koneksi, "SELECT * FROM notifikasi WHERE target_role = 'admin' ORDER BY created_at DESC, id_notif DESC LIMIT ?");
            mysqli_stmt_bind_param($stmt, 'i', $limit);
        } else {
            $uid = (int)($id_user ?? 0);
            if ($uid <= 0) {
                return ['unread' => 0, 'items' => []];
            }
            $stmt_u = mysqli_prepare($koneksi, "SELECT COUNT(*) AS c FROM notifikasi WHERE target_role = 'penghuni' AND id_user = ? AND is_read = 0");
            mysqli_stmt_bind_param($stmt_u, 'i', $uid);
            mysqli_stmt_execute($stmt_u);
            $r_u = mysqli_stmt_get_result($stmt_u);
            $unread = (int)(mysqli_fetch_assoc($r_u)['c'] ?? 0);

            $stmt = mysqli_prepare($koneksi, "SELECT * FROM notifikasi WHERE target_role = 'penghuni' AND id_user = ? ORDER BY created_at DESC, id_notif DESC LIMIT ?");
            mysqli_stmt_bind_param($stmt, 'ii', $uid, $limit);
        }

        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $items[] = $row;
        }
        return ['unread' => $unread, 'items' => $items];
    }
}

if (!function_exists('notif_time_ago')) {
    function notif_time_ago(string $datetime): string {
        $ts = strtotime($datetime);
        if (!$ts) return '';
        $diff = time() - $ts;
        if ($diff < 60) return 'Baru saja';
        if ($diff < 3600) return floor($diff / 60) . ' mnt lalu';
        if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
        if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
        return date('d M Y H:i', $ts);
    }
}

if (!function_exists('render_flash_notif')) {
    function render_flash_notif(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $flashes = $_SESSION['flash_notif'] ?? [];
        unset($_SESSION['flash_notif']);
        ?>
        <style>
            .app-toast-container {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 99999;
                display: flex;
                flex-direction: column;
                gap: 10px;
                max-width: 380px;
                width: calc(100% - 32px);
                pointer-events: none;
            }
            .app-toast {
                pointer-events: auto;
                display: flex;
                align-items: flex-start;
                gap: 12px;
                background: #ffffff;
                border-radius: 12px;
                padding: 14px 16px;
                box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
                border-left: 4px solid #81A6C6;
                border-top: 1px solid #F1F5F9;
                border-right: 1px solid #F1F5F9;
                border-bottom: 1px solid #F1F5F9;
                font-family: 'Inter', sans-serif;
                animation: appToastIn 0.28s ease forwards;
                transition: opacity 0.25s ease, transform 0.25s ease;
            }
            .app-toast.toast-success { border-left-color: #10B981; }
            .app-toast.toast-error { border-left-color: #EF4444; }
            .app-toast.toast-warning { border-left-color: #F59E0B; }
            .app-toast.toast-info { border-left-color: #3B82F6; }
            .app-toast-icon {
                width: 28px;
                height: 28px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                font-size: 14px;
                font-weight: 700;
            }
            .toast-success .app-toast-icon { background: #ECFDF5; color: #10B981; }
            .toast-error .app-toast-icon { background: #FEF2F2; color: #EF4444; }
            .toast-warning .app-toast-icon { background: #FFFBEB; color: #F59E0B; }
            .toast-info .app-toast-icon { background: #EFF6FF; color: #3B82F6; }
            .app-toast-body { flex: 1; min-width: 0; }
            .app-toast-title { font-size: 13px; font-weight: 700; color: #111827; margin-bottom: 2px; }
            .app-toast-msg { font-size: 12.5px; color: #4B5563; line-height: 1.45; word-wrap: break-word; }
            .app-toast-close {
                background: none;
                border: none;
                color: #9CA3AF;
                font-size: 16px;
                cursor: pointer;
                padding: 0 2px;
                line-height: 1;
            }
            .app-toast-close:hover { color: #374151; }
            @keyframes appToastIn {
                from { opacity: 0; transform: translateX(24px); }
                to { opacity: 1; transform: translateX(0); }
            }
        </style>
        <div class="app-toast-container" id="appToastContainer"></div>
        <script>
            if (!window.showAppToast) {
                window.showAppToast = function(pesan, tipe = 'info', judul = '') {
                    const container = document.getElementById('appToastContainer');
                    if (!container) return;
                    const mapJudul = { success: 'Berhasil', error: 'Gagal', warning: 'Peringatan', info: 'Informasi' };
                    const mapIcon = { success: '✓', error: '✕', warning: '!', info: 'i' };
                    const t = ['success', 'error', 'warning', 'info'].includes(tipe) ? tipe : 'info';
                    const el = document.createElement('div');
                    el.className = 'app-toast toast-' + t;
                    el.innerHTML =
                        '<div class="app-toast-icon">' + mapIcon[t] + '</div>' +
                        '<div class="app-toast-body">' +
                            '<div class="app-toast-title"></div>' +
                            '<div class="app-toast-msg"></div>' +
                        '</div>' +
                        '<button type="button" class="app-toast-close" aria-label="Tutup">&times;</button>';
                    el.querySelector('.app-toast-title').textContent = judul || mapJudul[t];
                    el.querySelector('.app-toast-msg').textContent = pesan;
                    el.querySelector('.app-toast-close').onclick = function() { dismissAppToast(el); };
                    container.appendChild(el);
                    setTimeout(function() { dismissAppToast(el); }, 4800);
                };
                window.dismissAppToast = function(el) {
                    if (!el || !el.parentNode) return;
                    el.style.opacity = '0';
                    el.style.transform = 'translateX(24px)';
                    setTimeout(function() { if (el.parentNode) el.parentNode.removeChild(el); }, 250);
                };
            }
            <?php if (!empty($flashes)) : ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php foreach ($flashes as $f) : ?>
                window.showAppToast(<?= json_encode($f['pesan']) ?>, <?= json_encode($f['tipe']) ?>, <?= json_encode($f['judul']) ?>);
                <?php endforeach; ?>
            });
            <?php endif; ?>
        </script>
        <?php
    }
}

if (!function_exists('render_notif_bell')) {
    function render_notif_bell(mysqli $koneksi, string $role, ?int $id_user = null, string $base_path = ''): void {
        $data = get_notifs($koneksi, $role, $id_user, 15);
        $unread = $data['unread'];
        $items = $data['items'];
        $widget_id = 'notifWidget_' . $role;
        ?>
        <style>
            .notif-bell-wrap {
                position: relative;
                display: inline-flex;
                align-items: center;
            }
            .notif-bell-btn {
                position: relative;
                width: 38px;
                height: 38px;
                border-radius: 50%;
                border: 1px solid #E5E7EB;
                background: #FFFFFF;
                color: #4B5563;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.2s ease;
                font-size: 16px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            }
            .notif-bell-btn:hover {
                background: #F3F4F6;
                color: #81A6C6;
                border-color: #81A6C6;
            }
            .notif-bell-badge {
                position: absolute;
                top: -4px;
                right: -4px;
                min-width: 18px;
                height: 18px;
                padding: 0 5px;
                border-radius: 99px;
                background: #EF4444;
                color: #FFFFFF;
                font-size: 10px;
                font-weight: 700;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 2px solid #FFFFFF;
            }
            .notif-dropdown {
                display: none;
                position: absolute;
                top: 46px;
                right: 0;
                width: 340px;
                max-width: calc(100vw - 24px);
                background: #FFFFFF;
                border-radius: 14px;
                box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
                border: 1px solid #E5E7EB;
                z-index: 9999;
                overflow: hidden;
                text-align: left;
            }
            @media (max-width: 520px) {
                .notif-dropdown {
                    position: fixed;
                    top: 64px;
                    left: 12px;
                    right: 12px;
                    width: auto;
                    max-width: none;
                }
            }
            .notif-dropdown.open { display: block; }
            .notif-dropdown-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 12px 16px;
                border-bottom: 1px solid #F1F5F9;
                background: #F8FAFC;
            }
            .notif-dropdown-header strong {
                font-size: 13.5px;
                color: #111827;
            }
            .notif-mark-all {
                background: none;
                border: none;
                color: #81A6C6;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                padding: 2px 6px;
            }
            .notif-mark-all:hover { text-decoration: underline; }
            .notif-dropdown-list {
                max-height: 340px;
                overflow-y: auto;
            }
            .notif-item {
                display: flex;
                gap: 10px;
                padding: 12px 16px;
                border-bottom: 1px solid #F3F4F6;
                text-decoration: none;
                color: inherit;
                transition: background 0.15s ease;
                cursor: pointer;
            }
            .notif-item:hover { background: #F9FAFB; }
            .notif-item.unread { background: #F0F7FF; }
            .notif-item.unread:hover { background: #E5F1FF; }
            .notif-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                margin-top: 6px;
                flex-shrink: 0;
            }
            .notif-dot.success { background: #10B981; }
            .notif-dot.error { background: #EF4444; }
            .notif-dot.warning { background: #F59E0B; }
            .notif-dot.info { background: #3B82F6; }
            .notif-item-content { flex: 1; min-width: 0; }
            .notif-item-title {
                font-size: 12.5px;
                font-weight: 700;
                color: #111827;
                margin-bottom: 2px;
            }
            .notif-item-msg {
                font-size: 12px;
                color: #4B5563;
                line-height: 1.4;
                margin-bottom: 4px;
            }
            .notif-item-time {
                font-size: 10.5px;
                color: #9CA3AF;
            }
            .notif-empty {
                padding: 28px 16px;
                text-align: center;
                color: #9CA3AF;
                font-size: 12.5px;
            }
        </style>
        <div class="notif-bell-wrap" id="<?= $widget_id ?>">
            <button type="button" class="notif-bell-btn" title="Notifikasi" onclick="toggleNotifDropdown('<?= $widget_id ?>', event)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($unread > 0) : ?>
                    <span class="notif-bell-badge" id="<?= $widget_id ?>_badge"><?= $unread > 99 ? '99+' : $unread ?></span>
                <?php endif; ?>
            </button>
            <div class="notif-dropdown" id="<?= $widget_id ?>_dropdown">
                <div class="notif-dropdown-header">
                    <strong>Notifikasi <?= $unread > 0 ? "($unread baru)" : "" ?></strong>
                    <?php if ($unread > 0) : ?>
                        <button type="button" class="notif-mark-all" onclick="markAllNotifRead('<?= $widget_id ?>', '<?= htmlspecialchars($base_path) ?>')">Tandai dibaca</button>
                    <?php endif; ?>
                </div>
                <div class="notif-dropdown-list">
                    <?php if (!empty($items)) : ?>
                        <?php foreach ($items as $it) :
                            $href = '#';
                            if (!empty($it['link'])) {
                                $href = $base_path . ltrim($it['link'], '/');
                            }
                        ?>
                            <a href="<?= htmlspecialchars($href) ?>"
                               class="notif-item <?= ((int)$it['is_read'] === 0) ? 'unread' : '' ?>"
                               onclick="markSingleNotifRead(<?= (int)$it['id_notif'] ?>, '<?= htmlspecialchars($base_path) ?>')">
                                <span class="notif-dot <?= htmlspecialchars($it['tipe']) ?>"></span>
                                <div class="notif-item-content">
                                    <div class="notif-item-title"><?= htmlspecialchars($it['judul']) ?></div>
                                    <div class="notif-item-msg"><?= htmlspecialchars($it['pesan']) ?></div>
                                    <div class="notif-item-time"><?= htmlspecialchars(notif_time_ago($it['created_at'])) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div class="notif-empty">Belum ada notifikasi.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <script>
            if (!window.__notifScriptBound) {
                window.__notifScriptBound = true;
                window.toggleNotifDropdown = function(id, ev) {
                    if (ev) ev.stopPropagation();
                    const dd = document.getElementById(id + '_dropdown');
                    if (!dd) return;
                    document.querySelectorAll('.notif-dropdown.open').forEach(function(el) {
                        if (el !== dd) el.classList.remove('open');
                    });
                    dd.classList.toggle('open');
                };
                window.markAllNotifRead = function(id, basePath) {
                    fetch(basePath + 'notif_action.php?mark_all=1', { method: 'POST' })
                        .then(function() {
                            const badge = document.getElementById(id + '_badge');
                            if (badge) badge.remove();
                            const dd = document.getElementById(id + '_dropdown');
                            if (dd) {
                                dd.querySelectorAll('.notif-item.unread').forEach(function(item) {
                                    item.classList.remove('unread');
                                });
                                const btn = dd.querySelector('.notif-mark-all');
                                if (btn) btn.remove();
                                const title = dd.querySelector('.notif-dropdown-header strong');
                                if (title) title.textContent = 'Notifikasi';
                            }
                        });
                };
                window.markSingleNotifRead = function(idNotif, basePath) {
                    if (!idNotif) return;
                    if (navigator.sendBeacon) {
                        navigator.sendBeacon(basePath + 'notif_action.php?id=' + idNotif);
                    } else {
                        fetch(basePath + 'notif_action.php?id=' + idNotif, { method: 'POST', keepalive: true });
                    }
                };
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.notif-bell-wrap')) {
                        document.querySelectorAll('.notif-dropdown.open').forEach(function(el) {
                            el.classList.remove('open');
                        });
                    }
                });
            }
        </script>
        <?php
    }
}
