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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

$db = Database::getInstance()->getConnection();

$clientName = $_POST['clientName'] ?? '';
$clientWhatsapp = $_POST['clientWhatsapp'] ?? '';
$serviceId = $_POST['service'] ?? '';
$estheticianId = $_POST['esthetician'] ?? '';
$startTime = $_POST['startTime'] ?? '';
$endTime = $_POST['endTime'] ?? '';
$appointmentId = $_POST['appointmentId'] ?? null;

try {
    if ($appointmentId) {
        echo json_encode(['success' => false, 'message' => 'Update not yet implemented.']);
        exit;
    }

    $stmt = $db->prepare("SELECT google_access_token, google_refresh_token FROM users WHERE id = :id");
    $stmt->execute(['id' => $estheticianId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || empty($user['google_access_token'])) {
        throw new Exception("This esthetician has not linked their Google Calendar.");
    }

    $googleCalendar = new GoogleCalendar();
    $googleCalendar->setAccessToken($user['google_access_token']);

    $eventData = [
        'summary' => "Agendamento: $clientName",
        'description' => "Cliente: $clientName \nWhatsApp: $clientWhatsapp",
        'start' => [
            'dateTime' => (new DateTime($startTime))->format(DateTime::RFC3339),
            'timeZone' => 'America/Sao_Paulo',
        ],
        'end' => [
            'dateTime' => (new DateTime($endTime))->format(DateTime::RFC3339),
            'timeZone' => 'America/Sao_Paulo',
        ],
    ];

    $createdEvent = $googleCalendar->createEvent('primary', $eventData);

    echo json_encode(['success' => true, 'message' => 'Appointment created successfully!', 'event' => $createdEvent]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
