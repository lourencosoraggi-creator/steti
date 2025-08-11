<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
use App\Core\Database;

try {
    $db = Database::getInstance()->getConnection();

    $services_stmt = $db->prepare("SELECT id, name FROM services");
    $services_stmt->execute();
    $services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

    $estheticians = [];
    if (in_array($_SESSION['user_role'], ['admin', 'secretary'])) {
        $estheticians_stmt = $db->prepare("SELECT id, name FROM users WHERE role = 'esthetician' AND status = 'approved'");
        $estheticians_stmt->execute();
        $estheticians = $estheticians_stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    die("Error fetching data for form: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Clínica de Estética</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.css' rel='stylesheet' />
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
                <li><a href="../src/auth/logout.php">Sair</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <h1>Bem-vindo(a), <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
        <p>Este é o seu painel. Sua função é: <strong><?php echo htmlspecialchars($_SESSION['user_role']); ?></strong>.</p>

        <?php if (isset($_GET['message']) && $_GET['message'] === 'google_auth_success'): ?>
            <p style="color: green;">Seu Google Calendar foi conectado com sucesso!</p>
        <?php endif; ?>

        <?php
        if ($_SESSION['user_role'] === 'admin') {
            echo '<p><a href="admin.php">Gerenciar Usuários</a></p>';
            echo '<p><a href="google-auth.php" class="button">Conectar Google Calendar (Admin)</a></p>';
        } elseif ($_SESSION['user_role'] === 'esthetician') {
            echo '<p>Aqui você pode ver e gerenciar sua agenda.</p>';
            echo '<p><a href="google-auth.php" class="button">Conectar seu Google Calendar</a></p>';
        } elseif ($_SESSION['user_role'] === 'secretary') {
            echo '<p>Aqui você pode ver e gerenciar a agenda de todos os esteticistas.</p>';
        }
        ?>

        <div id='calendar'></div>
    </main>

    <div id="appointmentModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2 id="modalTitle">Novo Agendamento</h2>
            <form id="appointmentForm">
                <input type="hidden" id="appointmentId" name="appointmentId">
                <label for="clientName">Nome do Cliente:</label>
                <input type="text" id="clientName" name="clientName" required>
                <label for="clientWhatsapp">WhatsApp do Cliente:</label>
                <input type="text" id="clientWhatsapp" name="clientWhatsapp" required>
                <label for="service">Serviço:</label>
                <select id="service" name="service" required>
                    <?php foreach ($services as $service): ?>
                        <option value="<?php echo $service['id']; ?>"><?php echo htmlspecialchars($service['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (in_array($_SESSION['user_role'], ['admin', 'secretary'])): ?>
                    <label for="esthetician">Esteticista:</label>
                    <select id="esthetician" name="esthetician" required>
                        <?php foreach ($estheticians as $esthetician): ?>
                            <option value="<?php echo $esthetician['id']; ?>"><?php echo htmlspecialchars($esthetician['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="hidden" id="esthetician" name="esthetician" value="<?php echo $_SESSION['user_id']; ?>">
                <?php endif; ?>
                <label for="startTime">Início:</label>
                <input type="datetime-local" id="startTime" name="startTime" required>
                <label for="endTime">Fim:</label>
                <input type="datetime-local" id="endTime" name="endTime" required>
                <button type="submit">Salvar</button>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Clínica de Estética. Todos os direitos reservados.</p>
    </footer>

    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.js'></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        var modal = document.getElementById('appointmentModal');
        var closeButton = document.querySelector('.close-button');
        var appointmentForm = document.getElementById('appointmentForm');

        closeButton.onclick = function() { modal.style.display = 'none'; }
        window.onclick = function(event) { if (event.target == modal) { modal.style.display = 'none'; } }

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: '/api/get_events.php',
            editable: true,
            selectable: true,
            dateClick: function(info) {
                appointmentForm.reset();
                document.getElementById('modalTitle').innerText = 'Novo Agendamento';
                document.getElementById('startTime').value = info.dateStr + 'T09:00';
                document.getElementById('endTime').value = info.dateStr + 'T10:00';
                modal.style.display = 'block';
            },
            eventClick: function(info) {
                document.getElementById('modalTitle').innerText = 'Editar Agendamento';
                document.getElementById('appointmentId').value = info.event.id;
                document.getElementById('clientName').value = info.event.title;
                document.getElementById('startTime').value = new Date(info.event.start).toISOString().slice(0, 16);
                document.getElementById('endTime').value = new Date(info.event.end).toISOString().slice(0, 16);
                modal.style.display = 'block';
            }
        });
        calendar.render();

        appointmentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            fetch('/api/save_event.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    modal.style.display = 'none';
                    calendar.refetchEvents();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while saving the appointment.');
            });
        });
    });
    </script>
</body>
</html>
