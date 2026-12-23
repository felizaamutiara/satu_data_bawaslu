
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/google_config.php';

// Pastikan Google Drive sudah terhubung
if (empty($_SESSION['google_drive_connected']) ||
    empty($_SESSION['google_access_token'])) {
    header('Location: admin.php');
    exit;
}

// Gunakan token dari sesi
$client->setAccessToken($_SESSION['google_access_token']);

$drive = new Google\Service\Drive($client);

// Ambil daftar folder dan file
try {
    $hasil = $drive->files->listFiles([
        'pageSize' => 100,
        'orderBy' => 'folder,name',
        'fields' => 'files(id,name,mimeType,webViewLink,modifiedTime)',
        'q' => 'trashed = false'
    ]);

    $files = $hasil->getFiles();

} catch (Exception $e) {
    die('Gagal mengambil data Google Drive: ' .
        htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Drive - Satu Data Bawaslu</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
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
            margin-top: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #f1f3f5;
        }

        .folder {
            color: #d69e00;
            font-weight: bold;
        }

        .file {
            color: #2471a3;
        }

        a {
            color: #2471a3;
            text-decoration: none;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            background: #343a40;
            color: white;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="admin.php" class="back">Kembali ke Admin</a>

    <h2>Google Drive</h2>

    <p>Daftar folder dan file dari akun Google Drive yang terhubung.</p>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama</th>
                <th>Jenis</th>
                <th>Terakhir Diubah</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if (empty($files)): ?>

            <tr>
                <td colspan="5">Belum ada file atau folder.</td>
            </tr>

        <?php else: ?>

            <?php foreach ($files as $index => $file): ?>

                <tr>
                    <td><?= $index + 1 ?></td>

                    <td>
                        <?= htmlspecialchars($file->getName()) ?>
                    </td>

                    <td>
                        <?php if ($file->getMimeType() === 'application/vnd.google-apps.folder'): ?>
                            <span class="folder">Folder</span>
                        <?php else: ?>
                            <span class="file">File</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $file->getModifiedTime() ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?php if ($file->getWebViewLink()): ?>
                            <a href="<?= htmlspecialchars($file->getWebViewLink()) ?>"
                               target="_blank" rel="noopener noreferrer">
                                Buka
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php endif; ?>

        </tbody>
    </table>

</div>

</body>
</html>
