
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

// Mengambil input pencarian dan filter
$kata_kunci = trim($_GET['cari'] ?? '');
$kategori = $_GET['kategori'] ?? '';
$tahun = $_GET['tahun'] ?? '';

// Menyiapkan kondisi pencarian
$where = [];
$params = [];
$types = '';

if ($kata_kunci !== '') {
    $where[] = "nama_dataset LIKE ?";
    $params[] = "%" . $kata_kunci . "%";
    $types .= 's';
}

if ($kategori !== '') {
    $where[] = "kategori = ?";
    $params[] = $kategori;
    $types .= 's';
}

if ($tahun !== '') {
    $where[] = "tahun = ?";
    $params[] = $tahun;
    $types .= 's';
}

// Membuat query dataset
$sql = "SELECT * FROM datasets";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY tanggal_upload DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

// Mengambil daftar kategori
$daftar_kategori = mysqli_query($conn, "
    SELECT DISTINCT kategori
    FROM datasets
    ORDER BY kategori ASC
");

// Mengambil daftar tahun
$daftar_tahun = mysqli_query($conn, "
    SELECT DISTINCT tahun
    FROM datasets
    ORDER BY tahun DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Dataset</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            color: #8b0000;
        }

        .tombol {
            display: inline-block;
            padding: 10px 15px;
            background: #8b0000;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 0 5px 20px 0;
        }

        .kembali {
            background: #555;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            align-items: center;
        }

        .filter-form input,
        .filter-form select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        .filter-form input {
            flex: 1;
            min-width: 180px;
        }

        .filter-form button {
            padding: 10px 15px;
            background: #8b0000;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .reset {
            padding: 10px 15px;
            background: #777;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .aksi {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }

        .download {
            display: inline-block;
            background: #198754;
            padding: 8px 12px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .edit {
            display: inline-block;
            background: #0d6efd;
            padding: 8px 12px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .hapus {
            background: #dc2626;
            border: none;
            padding: 8px 12px;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #8b0000;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .hasil {
            margin-bottom: 15px;
            color: #555;
        }
    </style>
</head>

<body>

<div class="container">
    <h2>Daftar Dataset</h2>

    <a href="admin.php" class="tombol kembali">
        Kembali ke Dashboard
    </a>

    <a href="upload_dataset.php" class="tombol">
        + Tambah Dataset
    </a>

    <!-- Form Pencarian dan Filter -->
    <form method="GET" class="filter-form">

        <input
            type="text"
            name="cari"
            placeholder="Cari nama dataset..."
            value="<?= htmlspecialchars($kata_kunci) ?>"
        >

        <select name="kategori">
            <option value="">Semua Kategori</option>

            <?php while ($kat = mysqli_fetch_assoc($daftar_kategori)): ?>
                <option
                    value="<?= htmlspecialchars($kat['kategori']) ?>"
                    <?= $kategori === $kat['kategori'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($kat['kategori']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="tahun">
            <option value="">Semua Tahun</option>

            <?php while ($thn = mysqli_fetch_assoc($daftar_tahun)): ?>
                <option
                    value="<?= htmlspecialchars((string) $thn['tahun']) ?>"
                    <?= $tahun === (string) $thn['tahun'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars((string) $thn['tahun']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Cari / Filter</button>

        <a href="daftar_dataset.php" class="reset">
            Reset
        </a>

    </form>

    <p class="hasil">
        Hasil pencarian: <?= mysqli_num_rows($query) ?> dataset
    </p>

    <table>
        <tr>
            <th>No</th>
            <th>Nama Dataset</th>
            <th>Kategori</th>
            <th>Tahun</th>
            <th>Nama File</th>
            <th>Tanggal Upload</th>
            <th>Aksi</th>
        </tr>

        <?php
        $no = 1;

        while ($data = mysqli_fetch_assoc($query)):
        ?>

        <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($data['nama_dataset']) ?></td>
            <td><?= htmlspecialchars($data['kategori']) ?></td>
            <td><?= htmlspecialchars($data['tahun']) ?></td>
            <td><?= htmlspecialchars($data['nama_file']) ?></td>
            <td><?= htmlspecialchars($data['tanggal_upload']) ?></td>

            <td>
                <div class="aksi">

                    <a href="download_dataset.php?id=<?= (int) $data['id'] ?>"
                       class="download">
                        Download
                    </a>

                    <a href="edit_dataset.php?id=<?= (int) $data['id'] ?>"
                       class="edit">
                        Edit
                    </a>

                    <form action="hapus_dataset.php" method="POST"
                          onsubmit="return confirm('Yakin ingin menghapus dataset ini?')">

                        <input type="hidden" name="id"
                               value="<?= (int) $data['id'] ?>">

                        <button type="submit" class="hapus">
                            Hapus
                        </button>
                    </form>

                </div>
            </td>
        </tr>

        <?php endwhile; ?>

        <?php if (mysqli_num_rows($query) == 0): ?>
        <tr>
            <td colspan="7">Dataset tidak ditemukan.</td>
        </tr>
        <?php endif; ?>

    </table>
</div>

</body>
</html>
