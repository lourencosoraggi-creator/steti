<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Clínica de Estética</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
</head>
<body>
    <header>
        <div class="logo">
            <a href="/">
                <img src="images/logo.png" alt="Logo da Clínica">
            </a>
        </div>
        <nav>
            <ul>
                <li><a href="/register.php">Registro</a></li>
                <li><a href="/schedule.php">Agendar</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <h1>Login</h1>

        <?php if (isset($_GET['message']) && $_GET['message'] === 'registration_successful'): ?>
            <p style="color: green;">Registro realizado com sucesso! Aguarde a aprovação do administrador.</p>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_GET['error']); ?></p>
        <?php endif; ?>

        <form action="../src/auth/handle_login.php" method="POST">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Senha:</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Entrar</button>
        </form>
    </main>

    <footer>
        <p>&copy; 2024 Clínica de Estética. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
