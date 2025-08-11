<?php

session_start();

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header('Location: /../../public/login.php?error=Preencha todos os campos.');
        exit;
    }

    try {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            header('Location: /../../public/login.php?error=Email ou senha inválidos.');
            exit;
        }

        if (!password_verify($password, $user['password'])) {
            header('Location: /../../public/login.php?error=Email ou senha inválidos.');
            exit;
        }

        if ($user['status'] !== 'approved') {
            header('Location: /../../public/login.php?error=Sua conta ainda não foi aprovada.');
            exit;
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        header('Location: /../../public/dashboard.php');
        exit;

    } catch (PDOException $e) {
        header('Location: /../../public/login.php?error=Ocorreu um erro no servidor.');
        exit;
    }

} else {
    header('Location: /../../public/login.php');
    exit;
}
