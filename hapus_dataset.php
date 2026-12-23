
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: daftar_dataset.php");
    exit;
}

$id = (int) $_POST['id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT nama_file FROM datasets WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($stmt);

if ($data) {
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM datasets WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $lokasi_file = __DIR__ . '/uploads/' . basename($data['nama_file']);

        if (is_file($lokasi_file)) {
            unlink($lokasi_file);
        }
    }

    mysqli_stmt_close($stmt);
}

header("Location: daftar_dataset.php");
exit;
?>
