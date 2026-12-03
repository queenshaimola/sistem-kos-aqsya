<?php
session_start();
include '../koneksi.php';
/** @var mysqli $koneksi */

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int)$_SESSION['id_user'];

$query = mysqli_query($koneksi, "SELECT u.username, u.email, c.nama, c.no_ktp, c.no_hp, c.alamat 
                                  FROM user u 
                                  LEFT JOIN customer c ON u.id_user = c.id_user 
                                  WHERE u.id_user = '$id_user'");
$profil = mysqli_fetch_assoc($query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil & Keamanan Akun - Kos Aqsya Residence</title>
    <link rel="stylesheet" href="../assets/css/dashboard_private_user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
        }

        .form-group input[readonly] {
            background: #F3F4F6;
            color: #6B7280;
            cursor: not-allowed;
        }

        .btn-save {
            background: #81A6C6;
            color: #fff;
            border: none;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-save:hover {
            background: #6c92b3;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/responsive.css">
</head>

<body>

    <header style="display: flex; align-items: center; padding: 16px 40px; border-bottom: 1px solid #E5E7EB; background: #fff;">
        <div style="background-color: #81A6C6; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
            <a href="../index.php" style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%;">
                <img src="../assets/img/key.png" alt="Logo" style="width: 18px; filter: brightness(0) invert(1);">
            </a>
        </div>
        <h1 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #81A6C6;">Kos Aqsya Residence</h1>
    </header>

    <div class="main-content" style="max-width: 650px;">
        <a href="dashboard_private_user.php" style="color: #6B7280; text-decoration: none; display: inline-flex; align-items: center; margin-bottom: 24px; font-size: 14px; font-weight: 500;">
            <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Kembali ke Dashboard Saya
        </a>

        <h2 class="dashboard-title">Edit Profil & Password</h2>
        <p class="dashboard-subtitle">Perbarui informasi kontak atau kata sandi akun Anda.</p>

        <form action="proses_profil.php" method="POST">
            <div class="card-box" style="margin-bottom: 24px;">
                <h4 style="margin: 0 0 16px 0; color: #111827; border-bottom: 1px solid #E5E7EB; padding-bottom: 10px;">
                    <i class="fas fa-user-edit" style="color: #81A6C6; margin-right: 6px;"></i> Data Diri
                </h4>

                <div class="form-group">
                    <label>No. KTP (Tidak dapat diubah)</label>
                    <input type="text" value="<?= htmlspecialchars($profil['no_ktp'] ?? 'Belum ada data KTP (akan terisi saat booking)'); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Username Login</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($profil['username'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Alamat Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($profil['email'] ?? ''); ?>" placeholder="contoh@email.com" required>
                </div>

                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($profil['nama'] ?? $_SESSION['nama'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Nomor Telepon / WhatsApp</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($profil['no_hp'] ?? ''); ?>" placeholder="Contoh: 08123456789" required>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Alamat Asal</label>
                    <textarea name="alamat" rows="3" placeholder="Masukkan alamat lengkap sesuai KTP"><?= htmlspecialchars($profil['alamat'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="card-box" style="margin-bottom: 24px;">
                <h4 style="margin: 0 0 8px 0; color: #111827;">
                    <i class="fas fa-lock" style="color: #81A6C6; margin-right: 6px;"></i> Ganti Password (Opsional)
                </h4>
                <p style="margin: 0 0 16px 0; font-size: 12px; color: #6B7280; border-bottom: 1px solid #E5E7EB; padding-bottom: 10px;">
                    Kosongkan bagian ini jika Anda tidak ingin mengganti password.
                </p>

                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" placeholder="Masukkan password saat ini">
                </div>

                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" placeholder="Minimal 6 karakter">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" placeholder="Ketik ulang password baru">
                </div>
            </div>

            <button type="submit" name="simpan_profil" class="btn-save">
                <i class="fas fa-save" style="margin-right: 6px;"></i> Simpan Perubahan
            </button>
        </form>
    </div>

</body>

</html>