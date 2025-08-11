<?php

namespace App\Core;

class WhatsAppService
{
    private $logFile;

    public function __construct()
    {
        // Define a log file path. Ensure the directory is writable.
        $this->logFile = __DIR__ . '/../../whatsapp_messages.log';
    }

    /**
     * Sends a WhatsApp message.
     * In this mock implementation, it logs the message to a file.
     *
     * @param string $to The recipient's WhatsApp number.
     * @param string $message The message content.
     * @return bool True on success, false on failure.
     */
    public function sendMessage($to, $message)
    {
        try {
            $timestamp = date('Y-m-d H:i:s');
            $logEntry = "[$timestamp] TO: $to | MESSAGE: $message" . PHP_EOL;

            // Append to the log file
            file_put_contents($this->logFile, $logEntry, FILE_APPEND);

            return true;
        } catch (\Exception $e) {
            // Log errors if something goes wrong with file writing
            error_log('WhatsAppService Error: ' . $e->getMessage());
            return false;
        }
    }
}
