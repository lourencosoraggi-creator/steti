<?php

// This script is intended to be run from the command line via a cron job.
// Example cron job to run every hour:
// 0 * * * * /usr/bin/php /path/to/your/project/scripts/send_reminders.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\WhatsAppService;

echo "Starting reminder script...\n";

try {
    $db = Database::getInstance()->getConnection();
    $whatsapp = new WhatsAppService();

    // --- Define time windows for reminders ---
    // 24-hour reminder: between 24 and 25 hours from now
    $time_24h_start = (new DateTime())->modify('+24 hours')->format('Y-m-d H:i:s');
    $time_24h_end = (new DateTime())->modify('+25 hours')->format('Y-m-d H:i:s');

    // 2-hour reminder: between 2 and 3 hours from now
    $time_2h_start = (new DateTime())->modify('+2 hours')->format('Y-m-d H:i:s');
    $time_2h_end = (new DateTime())->modify('+3 hours')->format('Y-m-d H:i:s');

    // --- Fetch appointments needing a 24-hour reminder ---
    $query_24h = "
        SELECT a.id, c.name as client_name, c.whatsapp, s.name as service_name, u.name as esthetician_name, a.start_time
        FROM appointments a
        JOIN clients c ON a.client_id = c.id
        JOIN services s ON a.service_id = s.id
        JOIN users u ON a.user_id = u.id
        WHERE a.start_time BETWEEN :start_time AND :end_time AND a.reminder_24h_sent = 0
    ";
    $stmt_24h = $db->prepare($query_24h);
    $stmt_24h->execute(['start_time' => $time_24h_start, 'end_time' => $time_24h_end]);
    $appointments_24h = $stmt_24h->fetchAll(PDO::FETCH_ASSOC);

    foreach ($appointments_24h as $appt) {
        $startTimeFormatted = (new DateTime($appt['start_time']))->format('d/m/Y \à\s H:i');
        $message = "Olá {$appt['client_name']}, este é um lembrete do seu agendamento de {$appt['service_name']} com {$appt['esthetician_name']} amanhã, dia {$startTimeFormatted}.";

        if ($whatsapp->sendMessage($appt['whatsapp'], $message)) {
            $update_stmt = $db->prepare("UPDATE appointments SET reminder_24h_sent = 1 WHERE id = :id");
            $update_stmt->execute(['id' => $appt['id']]);
            echo "Sent 24h reminder for appointment ID: {$appt['id']}\n";
        }
    }

    // --- Fetch appointments needing a 2-hour reminder ---
    $query_2h = "
        SELECT a.id, c.name as client_name, c.whatsapp, s.name as service_name, u.name as esthetician_name, a.start_time
        FROM appointments a
        JOIN clients c ON a.client_id = c.id
        JOIN services s ON a.service_id = s.id
        JOIN users u ON a.user_id = u.id
        WHERE a.start_time BETWEEN :start_time AND :end_time AND a.reminder_2h_sent = 0
    ";
    $stmt_2h = $db->prepare($query_2h);
    $stmt_2h->execute(['start_time' => $time_2h_start, 'end_time' => $time_2h_end]);
    $appointments_2h = $stmt_2h->fetchAll(PDO::FETCH_ASSOC);

    foreach ($appointments_2h as $appt) {
        $startTimeFormatted = (new DateTime($appt['start_time']))->format('H:i');
        $message = "Olá {$appt['client_name']}, seu agendamento de {$appt['service_name']} com {$appt['esthetician_name']} é hoje às {$startTimeFormatted}. Estamos te esperando!";

        if ($whatsapp->sendMessage($appt['whatsapp'], $message)) {
            $update_stmt = $db->prepare("UPDATE appointments SET reminder_2h_sent = 1 WHERE id = :id");
            $update_stmt->execute(['id' => $appt['id']]);
            echo "Sent 2h reminder for appointment ID: {$appt['id']}\n";
        }
    }

    echo "Reminder script finished.\n";

} catch (Exception $e) {
    echo "Error running reminder script: " . $e->getMessage() . "\n";
}
