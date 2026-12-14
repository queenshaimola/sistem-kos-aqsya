<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (($_SESSION['akses'] ?? '') !== 'admin') {
    header('Location: ../login.php?pesan=wajib_login');
    exit;
}