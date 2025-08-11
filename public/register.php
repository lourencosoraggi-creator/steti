<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Clínica de Estética</title>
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
                <li><a href="/login.php">Login</a></li>
                <li><a href="/schedule.php">Agendar</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <h1>Formulário de Registro</h1>
        <p>Preencha o formulário abaixo para se registrar. Sua conta precisará ser aprovada por um administrador.</p>

        <form action="../src/auth/handle_registration.php" method="POST">
            <label for="name">Nome Completo:</label>
            <input type="text" id="name" name="name" required>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Senha:</label>
            <input type="password" id="password" name="password" required>

            <label for="role">Função:</label>
            <select id="role" name="role" required>
                <option value="esthetician">Esteticista</option>
                <option value="secretary">Secretária</option>
            </select>

            <button type="submit">Registrar</button>
        </form>
    </main>

    <footer>
        <p>&copy; 2024 Clínica de Estética. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
