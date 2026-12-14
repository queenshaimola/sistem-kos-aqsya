<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama     = mysqli_real_escape_string($koneksi, trim($_POST['nama']));
    $username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $email    = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $cek_email = mysqli_query($koneksi, "SELECT id_user FROM `user` WHERE email = '$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        echo "<script>alert('Email sudah digunakan, silakan gunakan email lain!'); window.history.back();</script>";
        exit;
    }

    $cek_username = mysqli_query($koneksi, "SELECT id_user FROM `user` WHERE username = '$username'");
    if (mysqli_num_rows($cek_username) > 0) {
        echo "<script>alert('Username sudah digunakan, silakan pilih username lain!'); window.history.back();</script>";
        exit;
    }

    $query_user = "INSERT INTO `user` (nama, username, email, password, akses) 
                   VALUES ('$nama', '$username', '$email', '$password', 'penghuni')";
    
    if (mysqli_query($koneksi, $query_user)) {
        echo "<script>alert('Pendaftaran berhasil! Silakan login.'); window.location.href='login.php';</script>";
    } else {
        die("Gagal daftar: " . mysqli_error($koneksi));
    }
}
?>