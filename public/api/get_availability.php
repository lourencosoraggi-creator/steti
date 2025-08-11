<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;
use App\Core\GoogleCalendar;

$estheticianId = $_GET['esthetician_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$estheticianId || !$serviceId || !$date) {
    echo json_encode(['error' => 'Missing required parameters.']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();

    $stmt = $db->prepare("SELECT default_duration FROM services WHERE id = :id");
    $stmt->execute(['id' => $serviceId]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    $duration = $service ? (int)$service['default_duration'] : 60;

    $stmt = $db->prepare("SELECT google_access_token, google_refresh_token FROM users WHERE id = :id");
    $stmt->execute(['id' => $estheticianId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || empty($user['google_access_token'])) {
        throw new Exception("This esthetician has not linked their Google Calendar.");
    }

    // This is a simplified availability checker. A real-world app would be more complex.
    $workingHours = ['start' => '09:00', 'end' => '18:00'];
    $slotInterval = 15; // check every 15 minutes

    $dayStart = new DateTime($date . ' ' . $workingHours['start']);
    $dayEnd = new DateTime($date . ' ' . $workingHours['end']);

    // In a real app, you would fetch Google Calendar events for the day here
    // and factor them into the availability calculation.

    $availableSlots = [];
    $currentSlot = $dayStart;

    while ($currentSlot < $dayEnd) {
        $availableSlots[] = $currentSlot->format('H:i');
        $currentSlot->modify("+$slotInterval minutes");
    }

    echo json_encode($availableSlots);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server Error: ' . $e->getMessage()]);
}
