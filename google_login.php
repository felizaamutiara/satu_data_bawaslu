
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/google_config.php';

$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$client->setState($state);

$auth_url = $client->createAuthUrl();

header('Location: ' . $auth_url);
exit;
