
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

$daftar_kategori = [
    'komisioner' => 'Data Komisioner Bawaslu',
    'sekretariat' => 'Data Sekretariat Bawaslu',
    'pengawasan' => 'Pengawasan',
    'parmas' => 'Partisipasi Masyarakat',
    'antar-lembaga' => 'Hubungan Antar Lembaga',
    'hukum' => 'Hukum',
    'humas' => 'Hubungan Masyarakat',
    'data-informasi' => 'Data dan Informasi',
    'pelanggaran' => 'Penanganan Pelanggaran',
    'sengketa' => 'Penyelesaian Sengketa'
];

$pesan = '';

if (isset($_POST['simpan'])) {
    $nama_dataset = trim($_POST['nama_dataset']);
    $kategori = $_POST['kategori'];
    $tahun = (int) $_POST['tahun'];

    $file = $_FILES['file_excel'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!isset($daftar_kategori[$kategori])) {
        $pesan = "Kategori tidak valid.";
    } elseif ($tahun < 2000 || $tahun > 2100) {
        $pesan = "Tahun tidak valid.";
    } elseif (!in_array($ekstensi, ['xlsx', 'xls', 'csv'])) {
        $pesan = "Format file harus XLSX, XLS, atau CSV.";
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $pesan = "File gagal diunggah.";
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $pesan = "Ukuran file maksimal 10 MB.";
    } else {
        $nama_file = uniqid() . '.' . $ekstensi;
        $tujuan = 'uploads/' . $nama_file;

        if (move_uploaded_file($file['tmp_name'], $tujuan)) {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO datasets
                (nama_dataset, kategori, tahun, nama_file)
                VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssis",
                $nama_dataset,
                $kategori,
                $tahun,
                $nama_file
            );

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Dataset berhasil disimpan!";
            } else {
                unlink($tujuan);
                $pesan = "Gagal menyimpan dataset ke database.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $pesan = "File gagal dipindahkan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Dataset</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 30px;
        }

        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            color: #8b0000;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 7px;
            box-sizing: border-box;
        }

        button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #8b0000;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        .pesan {
            margin: 15px 0;
            padding: 12px;
            background: #eee;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">
    <h2>Tambah Dataset</h2>
    <p>Masukkan informasi dataset yang akan ditambahkan.</p>

    <?php if ($pesan != ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Nama Dataset</label>
        <input type="text" name="nama_dataset"
               placeholder="Contoh: Data Pengawasan Pemilu" required>

        <label>Kategori</label>
        <select name="kategori" required>
            <option value="">Pilih Kategori</option>
            <?php foreach ($daftar_kategori as $kode => $nama): ?>
                <option value="<?= htmlspecialchars($kode) ?>">
                    <?= htmlspecialchars($nama) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Tahun</label>
        <input type="number" name="tahun"
               min="2000" max="2100" required>

        <label>File Excel</label>
        <input type="file" name="file_excel"
               accept=".xlsx,.xls,.csv" required>

        <button type="submit" name="simpan">
            Simpan Dataset
        </button>

    </form>

    <p>
        <a href="admin.php">Kembali ke Dashboard Admin</a>
    </p>
</div>

</body>
</html>
