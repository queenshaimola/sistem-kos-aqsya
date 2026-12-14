<?php
session_start();
include 'koneksi.php';
include 'includes/notifikasi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'] ?? '';

    $query = "SELECT * FROM user WHERE email='$email'";
    $result = mysqli_query($koneksi, $query);

    if (mysqli_num_rows($result) == 1) {

        $row = mysqli_fetch_assoc($result);

        // cek password (mendukung password_hash maupun plaintext lama)
        if (password_verify($password, $row['password']) || $password == $row['password']) {

            // SESSION
            $_SESSION['id_user'] = $row['id_user'];
            $_SESSION['akses'] = $row['akses'];
            $_SESSION['nama']    = $row['nama'];

            set_flash_notif('Selamat datang kembali, ' . $row['nama'] . '!', 'success', 'Login Berhasil');

            if ($row['akses'] == 'admin') {

                // ADMIN
                header("Location: admin/dashboard_admin.php");
            } else {
            
                // USER
                header("Location: index.php");
            }

            exit;
        } else {
            set_flash_notif('Password yang Anda masukkan salah!', 'error', 'Login Gagal');
            header("Location: login.php");
            exit;
        }
    } else {
        set_flash_notif('Email tidak terdaftar!', 'error', 'Login Gagal');
        header("Location: login.php");
        exit;
    }
}
