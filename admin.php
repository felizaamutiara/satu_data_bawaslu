
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

$query = mysqli_query($conn, "
    SELECT * FROM datasets
    ORDER BY tanggal_upload DESC
");

$total_dataset = mysqli_num_rows($query);

$google_terhubung = !empty($_SESSION['google_drive_connected']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Satu Data Bawaslu</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }

        header {
            background: #8b0000;
            color: white;
            padding: 20px 30px;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome, .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .angka {
            font-size: 32px;
            color: #8b0000;
            font-weight: bold;
        }

        .tombol {
            display: inline-block;
            padding: 12px 18px;
            background: #8b0000;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px 5px 5px 0;
        }

        .keluar {
            background: #444;
        }

        .status {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .terhubung {
            background: #e5f6e9;
            color: #167338;
        }

        .belum {
            background: #fff3cd;
            color: #856404;
        }

        .pesan {
            background: #e5f0ff;
            color: #174b85;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }
    </style>
</head>

<body>

<header>
    <h2>Dashboard Admin</h2>
    <p>Satu Data Bawaslu Provinsi Lampung</p>
</header>

<div class="container">

    <div class="welcome">
        <h2>Selamat Datang,
            <?= htmlspecialchars($_SESSION['admin_username']) ?>!
        </h2>
        <p>Kelola dataset dan informasi melalui halaman ini.</p>
    </div>

    <div class="card">
        <h3>Total Dataset</h3>
        <div class="angka"><?= $total_dataset ?></div>
        <p>Dataset yang telah tersimpan di sistem.</p>
    </div>

    <div class="card">
        <h3>Pengelolaan Dataset</h3>

        <a href="upload_dataset.php" class="tombol">
            + Tambah Dataset
        </a>

        <a href="daftar_dataset.php" class="tombol">
            Lihat Daftar Dataset
        </a>
    </div>

    <div class="card">
        <h3>Integrasi Google Drive</h3>

        <?php if ($google_terhubung) : ?>

            <div class="status terhubung">
                Google Drive berhasil terhubung.
            </div>

            <p>Akun Google telah memberikan izin akses kepada sistem.</p>

        <?php else : ?>

            <div class="status belum">
                Google Drive belum terhubung.
            </div>

            <p>
                Hubungkan akun Google untuk mengakses file Excel
                yang tersimpan di Google Drive.
            </p>

            <a href="google_login.php" class="tombol">
                Hubungkan Google Drive
            </a>

        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Akses Website</h3>

        <a href="index.php" target="_blank" class="tombol">
            Lihat Halaman Publik
        </a>

        <a href="logout.php" class="tombol keluar">
            Logout
        </a>
    </div>

</div>

<footer>
    Satu Data Bawaslu Provinsi Lampung
</footer>

</body>
</html>
