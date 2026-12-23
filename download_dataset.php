
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

// Memeriksa ID dataset
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("Dataset tidak ditemukan.");
}

// Mengambil informasi file dari database
$stmt = mysqli_prepare(
    $conn,
    "SELECT nama_dataset, nama_file FROM datasets WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($stmt);

if (!$data || empty($data['nama_file'])) {
    die("File dataset tidak ditemukan.");
}

// Menentukan lokasi file
$lokasi_file = __DIR__ . '/uploads/' . basename($data['nama_file']);

if (!is_file($lokasi_file)) {
    die("File tidak tersedia di folder penyimpanan.");
}

// Menyiapkan nama file unduhan
$nama_download = basename($data['nama_file']);

$ekstensi = strtolower(pathinfo($nama_download, PATHINFO_EXTENSION));

$jenis_file = [
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'xls'  => 'application/vnd.ms-excel',
    'csv'  => 'text/csv'
];

$content_type = $jenis_file[$ekstensi] ?? 'application/octet-stream';

// Mengirim file untuk diunduh
header("Content-Type: " . $content_type);
header("Content-Disposition: attachment; filename=\"" . $nama_download . "\"");
header("Content-Length: " . filesize($lokasi_file));
header("Cache-Control: no-store");

readfile($lokasi_file);
exit;
?>
