<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Kos Aqsya Residence</title>
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body>

    <div class="login-card">
        <h2>Reset Password</h2>
        <p>Masukkan email, username, dan password baru Anda</p>

        <form action="proses_lupa_password.php" method="POST">
            <label class="form-label">Email Terdaftar *</label>
            <input type="email" name="email" class="form-control" placeholder="Masukkan Email. . ." required><br><br>

            <label class="form-label">Username Terdaftar *</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan Username. . ." required><br><br>

            <label class="form-label">Password Baru *</label>
            <input type="password" name="password_baru" class="form-control" placeholder="Masukkan Password Baru. . ." required><br><br>

            <button type="submit" class="btn-login">Simpan Password Baru</button>
        </form>

        <div class="divider"></div>

        <div class="footer-text a">
            Ingat password Anda? <a href="login.php">Kembali Masuk</a>
        </div>
    </div>

</body>
</html>