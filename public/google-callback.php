<?php
session_start();

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\GoogleCalendar;

if (!isset($_SESSION['google_auth_user_id'])) {
    header('Location: /login.php');
    exit;
}

if (isset($_GET['code'])) {
    try {
        $googleCalendar = new GoogleCalendar();
        $accessToken = $googleCalendar->fetchAccessTokenWithAuthCode($_GET['code']);

        if (isset($accessToken['error'])) {
            throw new Exception('Error fetching access token: ' . $accessToken['error']);
        }

        $user_id = $_SESSION['google_auth_user_id'];
        unset($_SESSION['google_auth_user_id']);

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "UPDATE users SET google_access_token = :access_token, google_refresh_token = :refresh_token WHERE id = :id"
        );

        $stmt->execute([
            'access_token' => json_encode($accessToken),
            'refresh_token' => $accessToken['refresh_token'] ?? null,
            'id' => $user_id,
        ]);

        header('Location: /dashboard.php?message=google_auth_success');
        exit;

    } catch (Exception $e) {
        die('Could not complete Google authentication: ' . $e->getMessage());
    }
} else {
    header('Location: /dashboard.php?error=google_auth_failed');
    exit;
}
