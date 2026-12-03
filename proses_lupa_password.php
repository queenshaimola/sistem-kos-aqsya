<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email         = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $username      = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $password_baru = password_hash($_POST['password_baru'], PASSWORD_DEFAULT);

    // 1. Cek apakah Email DAN Username cocok di database
    $cek_akun = mysqli_query($koneksi, "SELECT id_user FROM `user` WHERE email = '$email' AND username = '$username'");

    if (mysqli_num_rows($cek_akun) > 0) {
        // 2. Jika cocok, update password baru
        $update = mysqli_query($koneksi, "UPDATE `user` SET password = '$password_baru' WHERE email = '$email' AND username = '$username'");

        if ($update) {
            echo "<script>alert('Password berhasil diubah! Silakan login dengan password baru.'); window.location.href='login.php';</script>";
        } else {
            echo "<script>alert('Terjadi kesalahan sistem, gagal mengubah password.'); window.history.back();</script>";
        }
    } else {
        // 3. Jika email atau username tidak cocok
        echo "<script>alert('Email atau Username tidak cocok / tidak ditemukan!'); window.history.back();</script>";
    }
}
?>