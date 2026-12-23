
<?php
session_start();

require_once 'config/google_config.php';

// Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Periksa respons OAuth
if (isset($_GET['error'])) {
    die('Akses Google Drive ditolak: ' . htmlspecialchars($_GET['error']));
}

// Periksa kode keamanan
if (
    !isset($_GET['state']) ||
    !isset($_SESSION['oauth_state']) ||
    !hash_equals($_SESSION['oauth_state'], $_GET['state'])
) {
    die('Permintaan tidak valid. Silakan coba hubungkan kembali.');
}

unset($_SESSION['oauth_state']);

if (!isset($_GET['code'])) {
    die('Kode autentikasi Google tidak ditemukan.');
}

try {
    // Tukar kode autentikasi dengan access token
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if (isset($token['error'])) {
        throw new Exception($token['error_description'] ?? $token['error']);
    }

    // Simpan token untuk pengujian
    $_SESSION['google_access_token'] = $token;

    // Hubungkan token ke Google Drive
    $client->setAccessToken($token);

    $drive = new Google\Service\Drive($client);

    // Tes membaca informasi Google Drive
    $hasil = $drive->files->listFiles([
        'pageSize' => 10,
        'fields' => 'files(id, name, mimeType)'
    ]);

    $_SESSION['google_drive_connected'] = true;

    header('Location: admin.php?google=success');
    exit;

} catch (Exception $e) {
    die('Gagal menghubungkan Google Drive: ' .
        htmlspecialchars($e->getMessage()));
}
