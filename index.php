
<?php
include 'koneksi.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Daftar kategori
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

// Filter kategori dan tahun
$kategori_aktif = $_GET['kategori'] ?? 'data-informasi';

if (!array_key_exists($kategori_aktif, $daftar_kategori)) {
    $kategori_aktif = 'data-informasi';
}

$tahun = $_GET['tahun'] ?? '';

if ($tahun !== '' && !preg_match('/^\d{4}$/', $tahun)) {
    $tahun = '';
}

// Ambil daftar tahun berdasarkan kategori
$stmt_tahun = mysqli_prepare($conn, "
    SELECT DISTINCT tahun
    FROM datasets
    WHERE kategori = ?
    ORDER BY tahun DESC
");

mysqli_stmt_bind_param($stmt_tahun, "s", $kategori_aktif);
mysqli_stmt_execute($stmt_tahun);
$result_tahun = mysqli_stmt_get_result($stmt_tahun);

$daftar_tahun = [];

while ($row = mysqli_fetch_assoc($result_tahun)) {
    $daftar_tahun[] = $row['tahun'];
}

// Ambil dataset berdasarkan kategori dan tahun
$sql = "SELECT * FROM datasets WHERE kategori = ?";
$tipe = "s";
$parameter = [$kategori_aktif];

if ($tahun !== '') {
    $sql .= " AND tahun = ?";
    $tipe .= "i";
    $parameter[] = (int) $tahun;
}

$sql .= " ORDER BY tahun DESC, tanggal_upload DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $tipe, ...$parameter);
mysqli_stmt_execute($stmt);

$result_dataset = mysqli_stmt_get_result($stmt);

$daftar_dataset = [];

while ($row = mysqli_fetch_assoc($result_dataset)) {
    $daftar_dataset[] = $row;
}

// Membaca isi seluruh file Excel
$data_excel = [];

foreach ($daftar_dataset as $dataset) {
    $nama_file = basename($dataset['nama_file']);
    $lokasi_file = __DIR__ . '/uploads/' . $nama_file;

    $data_excel[$dataset['id']] = [
        'data' => [],
        'error' => ''
    ];

    if (!is_file($lokasi_file)) {
        $data_excel[$dataset['id']]['error'] = 'File tidak ditemukan.';
        continue;
    }

    $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    try {
        if (!in_array($ekstensi, ['xlsx', 'xls', 'csv'])) {
            throw new Exception('Format file tidak didukung.');
        }

        $reader = IOFactory::createReaderForFile($lokasi_file);

        if ($ekstensi === 'csv') {
            $isi_awal = file_get_contents($lokasi_file, false, null, 0, 4096);

            $delimiter = substr_count($isi_awal, ';') >
                         substr_count($isi_awal, ',') ? ';' : ',';

            $reader->setDelimiter($delimiter);
        }

        $spreadsheet = $reader->load($lokasi_file);
        $sheet = $spreadsheet->getActiveSheet();

        $data_excel[$dataset['id']]['data'] =
            $sheet->toArray(null, false, true, false);

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

    } catch (Throwable $e) {
        $data_excel[$dataset['id']]['error'] =
            'Gagal membaca file: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Satu Data Bawaslu Lampung</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        header {
            background: #8b0000;
            color: white;
            padding: 18px 25px;
        }

        header h2 {
            margin: 0;
        }

        .layout {
            display: flex;
            min-height: calc(100vh - 85px);
        }

        .sidebar {
            width: 260px;
            background: white;
            padding: 20px 12px;
            box-shadow: 2px 0 8px #ddd;
            flex-shrink: 0;
        }

        .sidebar h3 {
            font-size: 14px;
            color: #777;
            padding: 0 12px;
            margin-bottom: 18px;
        }

        .menu {
            display: block;
            padding: 13px 12px;
            margin-bottom: 5px;
            text-decoration: none;
            color: #444;
            font-size: 14px;
            border-radius: 6px;
        }

        .menu:hover {
            background: #f8eeee;
            color: #8b0000;
        }

        .menu.active {
            background: #8b0000;
            color: white;
        }

        .content {
            flex: 1;
            padding: 30px;
            min-width: 0;
        }

        .cards {
            display: flex;
            gap: 20px;
            margin: 25px 0;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            flex: 1;
            box-shadow: 0 2px 8px #ddd;
        }

        .card h3 {
            color: #666;
            font-size: 15px;
        }

        .card h2 {
            color: #8b0000;
            font-size: 26px;
        }

        .table-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #ddd;
            margin-bottom: 25px;
        }

        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #f4eeee;
        }

        select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-top: 8px;
        }

        .empty-state {
            background: white;
            padding: 30px;
            border-radius: 10px;
            color: #666;
        }

        .download {
            display: inline-block;
            padding: 9px 14px;
            background: #8b0000;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
        }

        .download:hover {
            background: #650000;
        }

        .info {
            color: #666;
            font-size: 13px;
            margin-bottom: 15px;
        }

        @media (max-width: 800px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .cards {
                flex-direction: column;
            }

            .content {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>SATU DATA BAWASLU</h2>
    <p>Badan Pengawas Pemilihan Umum Provinsi Lampung</p>
</header>

<div class="layout">

    <aside class="sidebar">
        <h3>MENU DATA</h3>

        <?php foreach ($daftar_kategori as $slug => $nama) : ?>
            <a
                class="menu <?= ($kategori_aktif === $slug) ? 'active' : ''; ?>"
                href="?kategori=<?= urlencode($slug); ?>"
            >
                <?= htmlspecialchars($nama); ?>
            </a>
        <?php endforeach; ?>
    </aside>

    <main class="content">

        <h2><?= htmlspecialchars($daftar_kategori[$kategori_aktif]); ?></h2>

        <p>
            Data yang tersedia berdasarkan kategori
            <?= htmlspecialchars($daftar_kategori[$kategori_aktif]); ?>.
        </p>

        <form method="GET">
            <input
                type="hidden"
                name="kategori"
                value="<?= htmlspecialchars($kategori_aktif); ?>"
            >

            <label>Pilih Tahun:</label><br>

            <select name="tahun" onchange="this.form.submit()">
                <option value="">Semua Tahun</option>

                <?php foreach ($daftar_tahun as $t) : ?>
                    <option
                        value="<?= htmlspecialchars($t); ?>"
                        <?= ($tahun == $t) ? 'selected' : ''; ?>
                    >
                        <?= htmlspecialchars($t); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="cards">
            <div class="card">
                <h3>Total Dataset</h3>
                <h2><?= count($daftar_dataset); ?></h2>
            </div>

            <div class="card">
                <h3>Kategori</h3>
                <h2 style="font-size:18px;">
                    <?= htmlspecialchars($daftar_kategori[$kategori_aktif]); ?>
                </h2>
            </div>

            <div class="card">
                <h3>Filter Tahun</h3>
                <h2>
                    <?= $tahun !== '' ? htmlspecialchars($tahun) : 'Semua'; ?>
                </h2>
            </div>
        </div>

        <?php if (count($daftar_dataset) > 0) : ?>

            <?php foreach ($daftar_dataset as $dataset) : ?>
                <?php
$parameter_cari = 'cari_' . $dataset['id'];

$kata_kunci = isset($_GET[$parameter_cari])
    ? trim($_GET[$parameter_cari])
    : '';
?>

                <div class="table-box">

                    <h3>
                        <?= htmlspecialchars($dataset['nama_dataset']); ?>
                    </h3>

                    <p class="info">
                        Tahun: <?= htmlspecialchars($dataset['tahun']); ?>
                        |
                        Diunggah:
                        <?= htmlspecialchars($dataset['tanggal_upload']); ?>
                    </p>

                    <p>
                        <a
                            class="download"
                            href="lihat_dataset.php?id=<?= (int) $dataset['id']; ?>&download=1"
                        >
                            Unduh Excel
                        </a>
                    </p>

                    <form method="GET" style="margin:20px 0;">
    <input type="hidden" name="kategori"
        value="<?= htmlspecialchars($kategori_aktif); ?>">

    <input type="hidden" name="tahun"
        value="<?= htmlspecialchars($tahun); ?>">

    <input
        type="text"
        name="<?= htmlspecialchars($parameter_cari); ?>"
        value="<?= htmlspecialchars($kata_kunci); ?>"
        placeholder="Cari data dalam tabel..."
        style="padding:10px; width:280px; max-width:100%; border:1px solid #ccc; border-radius:5px;"
    >

    <button type="submit" class="download" style="border:none; cursor:pointer;">
        Cari
    </button>

    <?php if ($kata_kunci !== '') : ?>
        <a class="download"
           href="?kategori=<?= urlencode($kategori_aktif); ?>&tahun=<?= urlencode($tahun); ?>"
           style="background:#666;">
            Reset
        </a>
    <?php endif; ?>
</form>

                    <?php
                    $isi = $data_excel[$dataset['id']]['data'];
$error = $data_excel[$dataset['id']]['error'];

$header = [];

if (count($isi) > 0) {
    $header = array_shift($isi);
}

// Pencarian isi dataset
$parameter_cari = 'cari_' . $dataset['id'];

$kata_kunci = isset($_GET[$parameter_cari])
    ? trim($_GET[$parameter_cari])
    : '';

if ($kata_kunci !== '') {
    $isi = array_values(array_filter($isi, function ($baris) use ($kata_kunci) {
        foreach ($baris as $nilai) {
            if (stripos((string) $nilai, $kata_kunci) !== false) {
                return true;
            }
        }

        return false;
    }));
}

$per_halaman = 50;
$total_baris = count($isi);
$total_halaman = max(1, ceil($total_baris / $per_halaman));

$parameter_halaman = 'halaman_' . $dataset['id'];
$halaman = isset($_GET[$parameter_halaman])
    ? max(1, (int) $_GET[$parameter_halaman])
    : 1;

$halaman = min($halaman, $total_halaman);

$baris_tampil = array_slice(
    $isi,
    ($halaman - 1) * $per_halaman,
    $per_halaman
);
                    ?>

                    <?php if ($error !== '') : ?>

                        <p><?= htmlspecialchars($error); ?></p>

                    <?php elseif (count($isi) > 0) : ?>

                        <div class="table-responsive">
                            <table>

                                <thead>
                                    <tr>
                                        <?php foreach ($header as $kolom) : ?>
                                            <th>
                                                <?= htmlspecialchars((string) $kolom); ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($baris_tampil as $baris) : ?>

                                        <?php
                                        if (count(array_filter(
                                            $baris,
                                            function ($nilai) {
                                                return $nilai !== null && $nilai !== '';
                                            }
                                        )) === 0) {
                                            continue;
                                        }
                                        ?>

                                        <tr>
                                            <?php foreach ($baris as $nilai) : ?>
                                                <td>
                                                    <?= htmlspecialchars((string) ($nilai ?? '')); ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($total_halaman > 1) : ?>

    <?php
    $parameter_url = $_GET;

    $parameter_url[$parameter_halaman] = max(1, $halaman - 1);
    $url_sebelumnya = '?' . http_build_query($parameter_url);

    $parameter_url[$parameter_halaman] = min($total_halaman, $halaman + 1);
    $url_berikutnya = '?' . http_build_query($parameter_url);
    ?>

    <div style="margin-top:20px; display:flex; align-items:center; gap:15px; flex-wrap:wrap;">

        <?php if ($halaman > 1) : ?>
            <a class="download" href="<?= htmlspecialchars($url_sebelumnya); ?>">
                Sebelumnya
            </a>
        <?php endif; ?>

        <span>
            Halaman <?= $halaman; ?> dari <?= $total_halaman; ?>
            (<?= number_format($total_baris); ?> baris data)
        </span>

        <?php if ($halaman < $total_halaman) : ?>
            <a class="download" href="<?= htmlspecialchars($url_berikutnya); ?>">
                Berikutnya
            </a>
        <?php endif; ?>

    </div>

<?php endif; ?>

                    <?php else : ?>

                        <p>Dataset tidak memiliki isi.</p>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else : ?>

            <div class="empty-state">
                <h3>Belum Ada Dataset</h3>
                <p>
                    Belum ada dataset yang diunggah untuk kategori ini.
                    Silakan periksa kembali kategori atau tahun yang dipilih.
                </p>
            </div>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
