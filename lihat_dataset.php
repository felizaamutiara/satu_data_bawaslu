
<?php
include 'koneksi.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Ambil ID dataset
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("ID dataset tidak valid.");
}

// Ambil informasi dataset
$stmt = mysqli_prepare($conn, "
    SELECT * FROM datasets WHERE id = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$dataset = mysqli_fetch_assoc($result);

if (!$dataset) {
    die("Dataset tidak ditemukan.");
}

// Amankan lokasi file
$nama_file = basename($dataset['nama_file']);
$lokasi_file = __DIR__ . '/uploads/' . $nama_file;

if (!is_file($lokasi_file)) {
    die("File dataset tidak ditemukan.");
}

$ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

// Proses download jika diminta
if (isset($_GET['download'])) {

    $mime = [
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'xls'  => 'application/vnd.ms-excel',
        'csv'  => 'text/csv'
    ];

    if (!isset($mime[$ekstensi])) {
        die("Format file tidak didukung.");
    }

    header('Content-Type: ' . $mime[$ekstensi]);
    header('Content-Disposition: attachment; filename="' .
        basename($dataset['nama_dataset']) . '.' . $ekstensi . '"');
    header('Content-Length: ' . filesize($lokasi_file));

    readfile($lokasi_file);
    exit;
}

// Periksa format file
if (!in_array($ekstensi, ['xlsx', 'xls', 'csv'])) {
    die("Format file tidak didukung.");
}

try {
    $reader = IOFactory::createReaderForFile($lokasi_file);

    // Atur pemisah kolom untuk CSV
    if ($ekstensi === 'csv') {
        $baris_pertama = file_get_contents($lokasi_file, false, null, 0, 4096);

        $jumlah_titik_koma = substr_count($baris_pertama, ';');
        $jumlah_koma = substr_count($baris_pertama, ',');

        $reader->setDelimiter(
            $jumlah_titik_koma > $jumlah_koma ? ';' : ','
        );
    }

    $spreadsheet = $reader->load($lokasi_file);
    $sheet = $spreadsheet->getActiveSheet();

    $semua_data = $sheet->toArray(null, false, true, false);
    
} catch (Throwable $e) {
    die("Terjadi kesalahan: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($dataset['nama_dataset']); ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header {
            background: #8b0000;
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .header h2 {
            margin-top: 0;
        }

        .info {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .tombol {
            display: inline-block;
            padding: 10px 16px;
            background: #198754;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 8px;
        }

        .kembali {
            background: #555;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        th, td {
            padding: 11px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #8b0000;
            color: white;
        }

        tr:nth-child(even) {
            background: #f8f8f8;
        }

        .kosong {
            padding: 20px;
            color: #777;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2><?= htmlspecialchars($dataset['nama_dataset']); ?></h2>
        <p>Data Bawaslu Provinsi Lampung</p>
    </div>

    <div class="info">

        <p>
            <strong>Kategori:</strong>
            <?= htmlspecialchars($dataset['kategori']); ?>
        </p>

        <p>
            <strong>Tahun:</strong>
            <?= htmlspecialchars($dataset['tahun']); ?>
        </p>

        <a href="index.php" class="tombol kembali">
            Kembali
        </a>

        <a href="lihat_dataset.php?id=<?= $id ?>&download=1"
           class="tombol">
            Unduh Excel
        </a>

    </div>

    <div class="table-box">

        <h3>Isi Dataset</h3>

        <?php if (empty($semua_data)) : ?>

            <p class="kosong">Dataset tidak memiliki isi.</p>

        <?php else : ?>

            <table>

                <?php foreach ($semua_data as $nomor => $baris) : ?>

                    <?php if ($nomor === 0) : ?>

                        <thead>
                            <tr>
                                <?php foreach ($baris as $kolom) : ?>
                                    <th>
                                        <?= htmlspecialchars((string) $kolom); ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>

                    <?php else : ?>

                        <tr>
                            <?php foreach ($baris as $nilai) : ?>
                                <td>
                                    <?= htmlspecialchars((string) $nilai); ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                    <?php endif; ?>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
