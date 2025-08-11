<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;
use App\Core\GoogleCalendar;

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$credentialsPath = __DIR__ . '/../../credentials.json';
if (!file_exists($credentialsPath)) {
    echo json_encode([]); // Return empty array if not configured
    exit;
}

$all_events = [];
$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

try {
    $db = Database::getInstance()->getConnection();

    $users_to_fetch = [];
    if (in_array($user_role, ['admin', 'secretary'])) {
        $stmt = $db->prepare("SELECT id, name, google_access_token, google_refresh_token FROM users WHERE role = 'esthetician' AND google_access_token IS NOT NULL");
        $stmt->execute();
        $users_to_fetch = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($user_role === 'esthetician') {
        $stmt = $db->prepare("SELECT id, name, google_access_token, google_refresh_token FROM users WHERE id = :id AND google_access_token IS NOT NULL");
        $stmt->execute(['id' => $user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user_data) {
            $users_to_fetch[] = $user_data;
        }
    }

    $colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
    $color_index = 0;

    foreach ($users_to_fetch as $user) {
        if (empty($user['google_access_token'])) continue;

        $googleCalendar = new GoogleCalendar();
        $accessToken = json_decode($user['google_access_token'], true);
        $googleCalendar->setAccessToken($accessToken);

        if ($googleCalendar->isAccessTokenExpired()) {
            if (!empty($user['google_refresh_token'])) {
                $newAccessToken = $googleCalendar->refreshAccessToken($user['google_refresh_token']);
                $newAccessToken['refresh_token'] = $user['google_refresh_token'];
                $googleCalendar->setAccessToken($newAccessToken);
                $update_stmt = $db->prepare("UPDATE users SET google_access_token = :token WHERE id = :id");
                $update_stmt->execute(['token' => json_encode($newAccessToken), 'id' => $user['id']]);
            } else {
                continue;
            }
        }

        $events = $googleCalendar->listEvents();
        $user_color = $colors[$color_index % count($colors)];

        foreach ($events as $event) {
            $all_events[] = [
                'title' => $event->getSummary(),
                'start' => $event->start->dateTime ?? $event->start->date,
                'end' => $event->end->dateTime ?? $event->end->date,
                'color' => in_array($user_role, ['admin', 'secretary']) ? $user_color : null,
                'extendedProps' => [ 'esthetician' => $user['name'] ]
            ];
        }
        $color_index++;
    }

    echo json_encode($all_events);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server Error: ' . $e->getMessage()]);
}
