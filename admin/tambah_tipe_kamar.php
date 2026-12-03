<?php
require __DIR__ . "/auth.php";
include '../koneksi.php';
/** @var mysqli $koneksi */
$query_tipe = mysqli_query($koneksi, "SELECT * FROM tipe_kamar");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Tambah Tipe Kamar - Aqsya Kos</title>
    <link rel="stylesheet" href="../assets/css/tambah_kamar.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
</head>
<body>
    <div class="main-wrapper"> <div class="form-container">
            <div class="form-header">
                <h2>Tambah Tipe Kamar</h2>
                <p>Silakan isi data tipe kamar dan fasilitas yang sesuai.</p>
            </div>

                <form action="proses_tambah_tipe.php" method="POST">
                <div class="input-group">
                    <label>Id Tipe</label>
                    <input type="text" name="id_tipe" placeholder="Contoh: T01" required>
                </div>

                <div class="input-group">
                    <label>Nama Tipe Kamar</label>
                    <input type="text" name="nama_tipe" placeholder="Contoh: Deluxe" required>
                </div>

                <div class="input-group">
                    <label>Harga Per Bulan</label>
                    <input type="number" name="harga" placeholder="Contoh: 1500000" required>
                </div>

                <div class="input-group">
                    <label>Fasilitas</label>
                    <textarea name="fasilitas" rows="5" placeholder="Contoh: AC, WiFi, Kamar Mandi Dalam" required></textarea>
                </div>

                <div class="form-actions" style="display: flex; gap: 15px; margin-top: 20px;">
                    <a href="tipe_kamar.php" class="btn-batal" style="text-decoration: none; padding: 10px 20px; background: #eee; border-radius: 8px; color: #333;">Batal</a>
                    <button type="submit" name="simpan" class="btn-simpan" style="padding: 10px 20px; background: #81A6C6; color: white; border: none; border-radius: 8px; cursor: pointer;">Simpan Tipe</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function fetchFasilitas() {
            const idTipe = document.getElementById('select-tipe').value;
            const textarea = document.getElementById('display-fasilitas');
            if (!idTipe) { textarea.value = ""; return; }

            fetch('get_fasilitas.php?id=' + idTipe)
                .then(res => res.text())
                .then(data => { textarea.value = data; });
        }
    </script>
</body>
</html>