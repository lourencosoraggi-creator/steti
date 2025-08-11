<?php
session_start();

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['esthetician', 'admin'])) {
    header('Location: /login.php');
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
use App\Core\GoogleCalendar;

try {
    $googleCalendar = new GoogleCalendar();

    $_SESSION['google_auth_user_id'] = $_SESSION['user_id'];

    $authUrl = $googleCalendar->getAuthUrl();
    header('Location: ' . $authUrl);
    exit;
} catch (Exception $e) {
    die('Could not start Google authentication: ' . $e->getMessage());
}
