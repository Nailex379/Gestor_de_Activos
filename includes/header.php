<?php
require_once 'BDcon.php';
require_once 'Auth.php';

$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
$isNormalAdmin = (htmlspecialchars($auth->getUsername()) == 'admin');


$alertas_criticas = [];
$alertas_normales = [];

if (!$isGuest) {
    $hoy = new DateTime('today');
    $resultado = $conn->query("SELECT tipo_licencia, fecha_renovacion FROM tipos_licencia");

    if ($resultado && $resultado->num_rows > 0) {
        while ($licencia = $resultado->fetch_assoc()) {
            $fecha_vencimiento = new DateTime($licencia['fecha_renovacion']);
            $diferencia = $hoy->diff($fecha_vencimiento);
            $dias_faltantes = $diferencia->days;
            $ha_vencido = $diferencia->invert;
            $nombre_licencia = htmlspecialchars($licencia['tipo_licencia']);

            if ($ha_vencido || ($dias_faltantes == 0 && !$ha_vencido)) {
                $alertas_criticas[] = "¡Urgente! La licencia '{$nombre_licencia}' ha vencido.";
            }
            else if ($dias_faltantes < 14) {
                $alertas_normales[] = "Aviso: La licencia '{$nombre_licencia}' vence en {$dias_faltantes} día(s).";
            } 
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- <link rel="stylesheet" href="/styles.css"> -->
    <link rel="stylesheet" href="<?php echo $_SERVER['DOCUMENT_ROOT']; ?>/styles.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- estilos movidos a styles.css --> 

</head>
<body>
    <header class="main-header">
        <div class="header-content">
            <div class="logo-title">
                <img src="./assets/images/CRSA.jpeg" alt="Logo" class="logo">
                <h1 class="site-title">Gestor de Activos</h1>
            </div>
            <nav>
                <ul class="nav-list">
                    <?php
                    $current_page = basename($_SERVER['PHP_SELF']);
                    if ($current_page != 'index.php') { echo '<li><a href="index.php"><i class="fas fa-home"></i>Inicio</a></li>'; }
                    if (in_array($current_page, ['activos.php', 'tablets.php', 'licencias.php','general.php', 'mostrardatos.php', 'dashboard.php', 'datos_crudos.php'])) {
                        $main_pages = ['activos.php', 'tablets.php', 'licencias.php', 'general.php', 'mostrardatos.php', 'dashboard.php', 'datos_crudos.php'];
                        if ($isGuest) { $main_pages = array_diff($main_pages, ['licencias.php', 'datos_crudos.php', 'dashboard.php', 'mostrardatos.php']); }
                        if ($isNormalAdmin) { $main_pages = array_diff($main_pages, ['datos_crudos.php', 'dashboard.php',]); }
                        $other_pages = array_diff($main_pages, [$current_page, 'mostrardatos.php']);
                        foreach ($other_pages as $page) {
                            if ($page == 'general.php') {
                                $page_name = 'CuentasEquipos';
                            } elseif ($page == 'datos_crudos.php') {
                                $page_name = 'Centro de Datos'; 
                            } else {
                                $page_name = ucfirst(str_replace(['.php', '_'], ['', ' '], $page));
                            }
                            
                            $icon_map = ['activos.php' => 'fa-boxes', 'tablets.php' => 'fa-tablet-alt', 'licencias.php' => 'fa-id-badge', 'general.php' => 'fa-book', 'dashboard.php' => 'fa-tachometer-alt', 'datos_crudos.php' => 'fa-database'];
                            $icon = $icon_map[$page] ?? 'fa-file';
                            echo "<li><a href='$page'><i class='fas $icon'></i>$page_name</a></li>";
                        }
                    }
                    echo '<li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i>Logout</a></li>';
                    ?>
                </ul>
            </nav>
        </div>
        
        <div id="alert-container">
            <a id="alert-content-link" href="licencias.php" class="alert-content">
                <i id="alert-icon" class="fas"></i>
                <span id="alert-text"></span>
            </a>
        </div>
    </header>

   <script>
    document.addEventListener('DOMContentLoaded', function() {
        const criticalAlerts = <?php echo json_encode($alertas_criticas); ?>;
        const warningAlerts = <?php echo json_encode($alertas_normales); ?>;

        const container = document.getElementById('alert-container');
        const contentLink = document.getElementById('alert-content-link');
        const iconEl = document.getElementById('alert-icon');
        const textEl = document.getElementById('alert-text');
        
        // Función unificada para mostrar el carrusel de alertas
        const showAlertCarousel = (messages, type) => {
            if (messages.length === 0) return;

            let currentIndex = 0;
            const alertClass = type === 'critical' ? 'critical' : 'warning';
            const iconClass = type === 'critical' ? 'fa-exclamation-triangle' : 'fa-bell';

            const displayAlert = (index) => {
                contentLink.classList.add('fade-out');
                setTimeout(() => {
                    textEl.textContent = messages[index];
                    iconEl.className = `fas ${iconClass}`;
                    contentLink.className = `alert-content ${alertClass}`;
                    contentLink.classList.remove('fade-out');
                }, 400);
            };

            displayAlert(currentIndex);
            container.classList.add('show');

            // Carrusel si hay más de una alerta
            if (messages.length > 1) {
                const carouselInterval = setInterval(() => {
                    currentIndex++;
                    if (currentIndex >= messages.length) {
                        clearInterval(carouselInterval);
                        container.classList.remove('show');
                    } else {
                        displayAlert(currentIndex);
                    }
                }, 4000); // 4 segundos por alerta
            } else {
                // Ocultar después de 4 segundos si solo hay una
                setTimeout(() => {
                    container.classList.remove('show');
                }, 4000);
            }
        };

        // LÓGICA DE GESTIÓN DE TIEMPO
        const manageAlertCycle = (alerts, type, interval, storageKey) => {
            if (alerts.length === 0) return;

            const runCycle = () => {
                showAlertCarousel(alerts, type);
                // Guardar la hora actual en localStorage al ejecutar el ciclo
                localStorage.setItem(storageKey, Date.now());
                
                // Programar la siguiente ejecución recursivamente
                setTimeout(runCycle, interval);
            };

            // Leer la última vez que se ejecutó desde localStorage
            const lastRunTime = localStorage.getItem(storageKey);
            const now = Date.now();

            if (lastRunTime) {
                const elapsedTime = now - parseInt(lastRunTime, 10);
                
                if (elapsedTime >= interval) {
                    // Si ya pasó el tiempo, ejecutar ahora
                    runCycle();
                } else {
                    // Si no, programar para cuando se cumpla el tiempo restante
                    const remainingTime = interval - elapsedTime;
                    setTimeout(runCycle, remainingTime);
                }
            } else {
                // Si no se ha ejecutado, programarlo para la primera vez (con un pequeño delay)
                setTimeout(runCycle, 4500); // Pequeña espera inicial
            }
        };

        // Definimos las claves para localStorage
        const CRITICAL_STORAGE_KEY = 'lastCriticalAlertTime';
        const WARNING_STORAGE_KEY = 'lastWarningAlertTime';

        // Se inicica la gestión de ciclos de alertas
        // Primero las críticas, que tienen prioridad
        if (criticalAlerts.length > 0) {
            manageAlertCycle(criticalAlerts, 'critical', 50000, CRITICAL_STORAGE_KEY); // 50 segundos
        }
        
        // Luego las de advertencia
        if (warningAlerts.length > 0) {
            manageAlertCycle(warningAlerts, 'warning', 90000, WARNING_STORAGE_KEY); // 90 segundos
        }
    });
    </script>
<!-- </body>
</html> -->