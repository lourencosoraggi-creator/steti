<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;
use App\Core\GoogleCalendar;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

$db = Database::getInstance()->getConnection();

$serviceId = $_POST['service'] ?? '';
$estheticianId = $_POST['esthetician'] ?? '';
$date = $_POST['date'] ?? '';
$time = $_POST['time'] ?? '';
$clientName = $_POST['clientName'] ?? '';
$clientWhatsapp = $_POST['clientWhatsapp'] ?? '';

try {
    $startTime = new DateTime("$date $time");
    $endTime = (clone $startTime)->modify('+60 minutes');

    $stmt = $db->prepare("SELECT google_access_token, google_refresh_token FROM users WHERE id = :id");
    $stmt->execute(['id' => $estheticianId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || empty($user['google_access_token'])) {
        throw new Exception("This esthetician cannot be booked at the moment.");
    }

    $googleCalendar = new GoogleCalendar();
    $googleCalendar->setAccessToken($user['google_access_token']);

    $eventData = [
        'summary' => "Agendamento: $clientName",
        'description' => "Cliente: $clientName \nWhatsApp: $clientWhatsapp",
        'start' => ['dateTime' => $startTime->format(DateTime::RFC3339)],
        'end' => ['dateTime' => $endTime->format(DateTime::RFC3339)],
    ];

    $createdEvent = $googleCalendar->createEvent('primary', $eventData);

    echo json_encode(['success' => true, 'message' => 'Appointment booked successfully!']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
