<?php
session_start();
include '../koneksi.php';
/** @var mysqli $koneksi */

if (!isset($_SESSION['id_user']) || !isset($_POST['simpan_profil'])) {
    header("Location: dashboard_private_user.php");
    exit;
}

$id_user  = (int)$_SESSION['id_user'];
$username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
$nama     = mysqli_real_escape_string($koneksi, trim($_POST['nama']));
$no_hp    = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));
$alamat   = mysqli_real_escape_string($koneksi, trim($_POST['alamat'] ?? ''));
$email = mysqli_real_escape_string($koneksi, trim($_POST['email']));

$pass_lama = $_POST['password_lama'] ?? '';
$pass_baru = $_POST['password_baru'] ?? '';
$konf_pass = $_POST['konfirmasi_password'] ?? '';

// 1. Cek apakah username baru sudah dipakai akun lain
$cek_user = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$username' AND id_user != '$id_user'");
if (mysqli_num_rows($cek_user) > 0) {
    echo "<script>alert('Username sudah digunakan user lain, silakan pilih username berbeda.'); window.history.back();</script>";
    exit;
}

// Cek apakah email baru sudah dipakai akun lain
$cek_email = mysqli_query($koneksi, "SELECT id_user FROM user WHERE email = '$email' AND id_user != '$id_user'");
if (mysqli_num_rows($cek_email) > 0) {
    echo "<script>alert('Email sudah terdaftar di akun lain, silakan gunakan email lain.'); window.history.back();</script>";
    exit;
}

// 2. Proses ganti password jika kolom password baru diisi
if (!empty($pass_baru) || !empty($pass_lama)) {
    if (empty($pass_lama) || empty($pass_baru)) {
        echo "<script>alert('Harap isi Password Lama dan Password Baru untuk mengganti password!'); window.history.back();</script>";
        exit;
    }

    if ($pass_baru !== $konf_pass) {
        echo "<script>alert('Konfirmasi password baru tidak cocok!'); window.history.back();</script>";
        exit;
    }

    // Ambil password saat ini dari database
    $q_pass = mysqli_query($koneksi, "SELECT password FROM user WHERE id_user = '$id_user'");
    $db_pass = mysqli_fetch_assoc($q_pass)['password'] ?? '';

    // Verifikasi password lama (mendukung password_verify maupun teks biasa)
    $password_valid = password_verify($pass_lama, $db_pass) || ($pass_lama === $db_pass);

    if (!$password_valid) {
        echo "<script>alert('Password lama yang Anda masukkan salah!'); window.history.back();</script>";
        exit;
    }

    // Simpan password baru dengan enkripsi aman
    $pass_hash = password_hash($pass_baru, PASSWORD_DEFAULT);
    mysqli_query($koneksi, "UPDATE user SET username = '$username', email = '$email', password = '$pass_hash' WHERE id_user = '$id_user'");} else {
    // Jika tidak ganti password, update username saja
mysqli_query($koneksi, "UPDATE user SET username = '$username', email = '$email' WHERE id_user = '$id_user'");}

// 3. Update data di tabel customer (jika datanya sudah ada)
$cek_cust = mysqli_query($koneksi, "SELECT id_user FROM customer WHERE id_user = '$id_user'");
if (mysqli_num_rows($cek_cust) > 0) {
    mysqli_query($koneksi, "UPDATE customer SET nama = '$nama', no_hp = '$no_hp', alamat = '$alamat' WHERE id_user = '$id_user'");
}

// Update nama di session agar tampilan langsung berubah
$_SESSION['nama'] = $nama;

echo "<script>alert('Profil berhasil diperbarui!'); window.location='profil_user.php';</script>";
?>