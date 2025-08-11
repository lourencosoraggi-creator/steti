<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    die('Acesso não autorizado.');
}

require_once __DIR__ . '/../../vendor/autoload.php';
use App\Core\Database;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $action = $_POST['action'];

    if (empty($user_id) || empty($action)) {
        header('Location: /../../public/admin.php?error=Invalid request');
        exit;
    }

    try {
        $db = Database::getInstance()->getConnection();

        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE users SET status = 'approved' WHERE id = :id");
            $stmt->execute(['id' => $user_id]);
            $message = 'Usuário aprovado com sucesso!';
        } elseif ($action === 'deny') {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute(['id' => $user_id]);
            $message = 'Usuário negado e removido com sucesso!';
        } else {
            $message = 'Ação inválida.';
        }

        header('Location: /../../public/admin.php?message=' . urlencode($message));
        exit;

    } catch (PDOException $e) {
        header('Location: /../../public/admin.php?error=' . urlencode('Database error: ' . $e->getMessage()));
        exit;
    }

} else {
    header('Location: /../../public/admin.php');
    exit;
}
