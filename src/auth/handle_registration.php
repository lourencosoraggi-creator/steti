<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        die('Por favor, preencha todos os campos.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die('Email inválido.');
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            die('Este email já está registrado.');
        }

        $stmt = $db->prepare(
            "INSERT INTO users (name, email, password, role, status)
             VALUES (:name, :email, :password, :role, 'pending')"
        );

        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'role' => $role,
        ]);

        header('Location: /../../public/login.php?message=registration_successful');
        exit;

    } catch (PDOException $e) {
        die("Erro ao registrar: " . $e->getMessage());
    }

} else {
    header('Location: /../../public/register.php');
    exit;
}
