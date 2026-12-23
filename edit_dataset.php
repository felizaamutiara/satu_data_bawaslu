
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: daftar_dataset.php");
    exit;
}

// Ambil dataset
$stmt = mysqli_prepare($conn, "SELECT * FROM datasets WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$dataset = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($stmt);

if (!$dataset) {
    header("Location: daftar_dataset.php");
    exit;
}

$pesan = "";

$kategori_list = [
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

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_dataset = trim($_POST['nama_dataset'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $tahun = (int) ($_POST['tahun'] ?? 0);

    $nama_file_lama = basename($dataset['nama_file']);
    $nama_file_baru = $nama_file_lama;
    $lokasi_file_baru = '';

    if (
        $nama_dataset === '' ||
        !array_key_exists($kategori, $kategori_list) ||
        $tahun < 1901 ||
        $tahun > 2155
    ) {
        $pesan = "Data tidak valid. Periksa kembali isian.";

    } else {

        // Jika admin memilih file baru
        if (
            isset($_FILES['file_excel']) &&
            $_FILES['file_excel']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['file_excel'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $pesan = "Upload file gagal. Periksa kembali file.";

            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $pesan = "Ukuran file maksimal 10 MB.";

            } else {

                $ekstensi = strtolower(
                    pathinfo($file['name'], PATHINFO_EXTENSION)
                );

                if (!in_array($ekstensi, ['xlsx', 'xls', 'csv'], true)) {
                    $pesan = "Format file harus XLSX, XLS, atau CSV.";

                } else {

                    // Pastikan file benar-benar dapat dibaca
                    require_once __DIR__ . '/vendor/autoload.php';

                    try {
                        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile(
                            $file['tmp_name']
                        );

                        $spreadsheet = $reader->load($file['tmp_name']);
                        $spreadsheet->disconnectWorksheets();
                        unset($spreadsheet);

                        $folder_upload = __DIR__ . '/uploads/';

                        if (!is_dir($folder_upload)) {
                            throw new Exception("Folder uploads tidak ditemukan.");
                        }

                        $nama_file_baru = uniqid() . '.' . $ekstensi;
                        $lokasi_file_baru = $folder_upload . $nama_file_baru;

                        if (!move_uploaded_file(
                            $file['tmp_name'],
                            $lokasi_file_baru
                        )) {
                            throw new Exception("Gagal menyimpan file baru.");
                        }

                    } catch (Throwable $e) {
                        if ($lokasi_file_baru !== '' && is_file($lokasi_file_baru)) {
                            unlink($lokasi_file_baru);
                        }

                        $nama_file_baru = $nama_file_lama;
                        $lokasi_file_baru = '';

                        $pesan = "File baru gagal diproses: " . $e->getMessage();
                    }
                }
            }
        }

        // Simpan perubahan jika tidak ada kesalahan
        if ($pesan === '') {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE datasets
                 SET nama_dataset = ?, kategori = ?, tahun = ?, nama_file = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssisi",
                $nama_dataset,
                $kategori,
                $tahun,
                $nama_file_baru,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // Hapus file lama setelah database berhasil diperbarui
                if ($lokasi_file_baru !== '' && $nama_file_lama !== '') {
                    $lokasi_file_lama = __DIR__ . '/uploads/' . $nama_file_lama;

                    if (is_file($lokasi_file_lama)) {
                        unlink($lokasi_file_lama);
                    }
                }

                header("Location: daftar_dataset.php");
                exit;

            } else {

                if ($lokasi_file_baru !== '' && is_file($lokasi_file_baru)) {
                    unlink($lokasi_file_baru);
                }

                $pesan = "Gagal memperbarui dataset.";
                mysqli_stmt_close($stmt);
            }
        }
    }

    $dataset['nama_dataset'] = $nama_dataset;
    $dataset['kategori'] = $kategori;
    $dataset['tahun'] = $tahun;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Dataset</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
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
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 7px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            box-sizing: border-box;
        }

        button, .kembali {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }

        button {
            background: #198754;
            color: white;
        }

        .kembali {
            background: #6c757d;
            color: white;
        }

        .pesan {
            color: red;
        }

        .file-lama {
            background: #f4f6f9;
            padding: 12px;
            border-radius: 5px;
            font-size: 14px;
            overflow-wrap: anywhere;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Dataset</h2>

    <?php if ($pesan !== '') : ?>
        <p class="pesan">
            <?= htmlspecialchars($pesan); ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Nama Dataset</label>
        <input
            type="text"
            name="nama_dataset"
            value="<?= htmlspecialchars($dataset['nama_dataset']); ?>"
            required
        >

        <label>Kategori</label>
        <select name="kategori" required>
            <?php foreach ($kategori_list as $nilai => $label) : ?>
                <option
                    value="<?= htmlspecialchars($nilai); ?>"
                    <?= $dataset['kategori'] === $nilai ? 'selected' : ''; ?>
                >
                    <?= htmlspecialchars($label); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Tahun</label>
        <input
            type="number"
            name="tahun"
            min="1901"
            max="2155"
            value="<?= htmlspecialchars((string) $dataset['tahun']); ?>"
            required
        >

        <label>File Excel Saat Ini</label>
        <div class="file-lama">
            <?= htmlspecialchars($dataset['nama_file']); ?>
        </div>

        <label>Ganti File Excel (Opsional)</label>
        <input
            type="file"
            name="file_excel"
            accept=".xlsx,.xls,.csv"
        >

        <small>
            Kosongkan jika tidak ingin mengganti file.
            Format: XLSX, XLS, CSV. Maksimal 10 MB.
        </small>

        <br>

        <button type="submit">Simpan Perubahan</button>

        <a href="daftar_dataset.php" class="kembali">
            Kembali
        </a>

    </form>

</div>

</body>
</html>
