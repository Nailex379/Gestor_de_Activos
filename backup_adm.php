<?php
session_start();
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';

$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Configuración
$backup_dir = "backups/";
$log_file = "backup_log.txt";

// Crear directorio de backups si no existe
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

// Función para leer el log de backups
function leerLogBackups($log_file) {
    $logs = [];
    if (file_exists($log_file)) {
        $lines = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $logs[] = $line;
        }
    }
    return array_reverse($logs); // Mostrar los más recientes primero
}

// Función para obtener información de los archivos de backup
function obtenerBackups($backup_dir) {
    $backups = [];
    if (is_dir($backup_dir)) {
        $files = scandir($backup_dir);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..' && (pathinfo($file, PATHINFO_EXTENSION) === 'sql' || pathinfo($file, PATHINFO_EXTENSION) === 'csv')) {
                $file_path = $backup_dir . $file;
                $file_info = pathinfo($file);
                $backups[] = [
                    'nombre' => $file,
                    'ruta' => $file_path,
                    'tipo' => $file_info['extension'],
                    'tamaño' => filesize($file_path),
                    'fecha' => date("Y-m-d H:i:s", filemtime($file_path))
                ];
            }
        }
    }
    // Ordenar por fecha (más reciente primero)
    usort($backups, function($a, $b) {
        return strtotime($b['fecha']) - strtotime($a['fecha']);
    });
    return $backups;
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
            case 'crear_backup':
                // Configurar tiempo y memoria
                set_time_limit(300); // 5 minutos
                ini_set('memory_limit', '256M');
                
                // Incluir y ejecutar el script de backup directamente
                require_once 'backup_script.php';
                
                // El script backup_script.php ya maneja todo
                // Si llegamos aquí, significa que el backup se completó
                $_SESSION['mensaje'] = "✅ Backup creado exitosamente";
                $_SESSION['tipo_mensaje'] = "success";
                
                // Redirigir para evitar reenvío del formulario
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'eliminar_backup':
                if (isset($_POST['archivo'])) {
                    $archivo = $_POST['archivo'];
                    // Validar que el archivo esté en el directorio de backups
                    if (strpos(realpath($archivo), realpath($backup_dir)) === 0 && file_exists($archivo)) {
                        if (unlink($archivo)) {
                            $_SESSION['mensaje'] = "✅ Backup eliminado exitosamente";
                            $_SESSION['tipo_mensaje'] = "success";
                        } else {
                            $_SESSION['mensaje'] = "❌ Error al eliminar el backup";
                            $_SESSION['tipo_mensaje'] = "error";
                        }
                    } else {
                        $_SESSION['mensaje'] = "❌ Archivo no válido o no encontrado";
                        $_SESSION['tipo_mensaje'] = "error";
                    }
                }
                break;
                
            case 'descargar_backup':
                if (isset($_POST['archivo'])) {
                    $archivo = $_POST['archivo'];
                    // Validar que el archivo esté en el directorio de backups
                    if (strpos(realpath($archivo), realpath($backup_dir)) === 0 && file_exists($archivo)) {
                        $extension = pathinfo($archivo, PATHINFO_EXTENSION);
                        
                        // Determinar el tipo de contenido
                        if ($extension === 'csv') {
                            $content_type = 'text/csv';
                        } else {
                            $content_type = 'application/octet-stream';
                        }
                        
                        header('Content-Description: File Transfer');
                        header('Content-Type: ' . $content_type);
                        header('Content-Disposition: attachment; filename="' . basename($archivo) . '"');
                        header('Expires: 0');
                        header('Cache-Control: must-revalidate');
                        header('Pragma: public');
                        header('Content-Length: ' . filesize($archivo));
                        
                        // Limpiar buffer de salida
                        if (ob_get_level()) {
                            ob_clean();
                        }
                        flush();
                        
                        readfile($archivo);
                        exit;
                    } else {
                        $_SESSION['mensaje'] = "❌ Archivo no válido o no encontrado";
                        $_SESSION['tipo_mensaje'] = "error";
                        header('Location: ' . $_SERVER['HTTP_REFERER']);
                        exit;
                    }
                }
                break;
        }
    }
}

// Obtener datos
$backups = obtenerBackups($backup_dir);
$logs = leerLogBackups($log_file);
?>
<!DOCTYPE html>
<html lang="es">
<head> 
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Backups - Gestor de Activos</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <style>
        .backup-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #3498db;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .mintextsize {
            font-size: 1.8rem;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .backup-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .btn-backup {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .backup-file {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: white;
            margin-bottom: 10px;
            border-radius: 6px;
            box-shadow: 0 1px 5px rgba(0,0,0,0.1);
        }
        
        .backup-info {
            flex: 1;
        }
        
        .backup-actions-small {
            display: flex;
            gap: 10px;
        }
        
        .log-entry {
            padding: 10px 15px;
            margin-bottom: 5px;
            background: white;
            border-left: 4px solid #3498db;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        
        .log-error {
            border-left-color: #e74c3c;
            background: #fdf2f2;
            color: #c0392b;
        }
        
        .log-success {
            border-left-color: #27ae60;
            background: #f2fdf2;
            color: #27ae60;
        }
        
        .log-warning {
            border-left-color: #f39c12;
            background: #fef9e7;
            color: #d35400;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #bdc3c7;
        }
        
        .file-size {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .section-container {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .btn-editar, .btn-eliminar {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }
        
        .btn-editar {
            background-color: #3498db;
            color: white;
        }
        
        .btn-editar:hover {
            background-color: #2980b9;
        }
        
        .btn-eliminar {
            background-color: #e74c3c;
            color: white;
        }
        
        .btn-eliminar:hover {
            background-color: #c0392b;
        }
        
        .file-type-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-right: 8px;
        }
        
        .badge-sql {
            background-color: #e8f4fc;
            color: #1a73e8;
            border: 1px solid #1a73e8;
        }
        
        .badge-excel {
            background-color: #e8f6ea;
            color: #0d652d;
            border: 1px solid #0d652d;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-container">
        <h2 class="section-title">
            <i class="fas fa-database"></i>Administración de Backups
        </h2>

        <!-- Mostrar mensajes -->
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje']); unset($_SESSION['tipo_mensaje']); ?>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="backup-stats">
            <div class="stat-card">
                <i class="fas fa-database"></i>
                <div class="stat-number"><?php echo count(array_filter($backups, function($b) { return $b['tipo'] === 'sql'; })); ?></div>
                <div class="stat-label">Backups SQL</div>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-file-excel"></i>
                <div class="stat-number"><?php echo count(array_filter($backups, function($b) { return $b['tipo'] === 'csv'; })); ?></div>
                <div class="stat-label">Backups Excel(CSV)</div>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-hdd"></i>
                <div class="stat-number">
                    <?php 
                    $total_size = 0;
                    foreach ($backups as $backup) {
                        $total_size += $backup['tamaño'];
                    }
                    echo number_format($total_size / (1024 * 1024), 2) . ' MB';
                    ?>
                </div>
                <div class="stat-label">Espacio Utilizado</div>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-history"></i>
                <div class="stat-number"><?php echo count($logs); ?></div>
                <div class="stat-label">Registros en Log</div>
            </div>
        </div>

        <!-- Acciones principales -->
        <div class="backup-actions">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="accion" value="crear_backup">
                <button type="submit" class="btn-backup btn-primary" onclick="this.disabled=true;this.innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> Creando Backup...';this.form.submit();">
                    <i class="fas fa-plus-circle"></i>Crear Backup Ahora
                </button>
            </form>
            <!--
            <a href="programar_tarea.php" class="btn-backup btn-success">
                <i class="fas fa-clock"></i>Programar Tarea Windows
            </a>
            -->
        </div>

        <!-- Lista de Backups -->
        <div class="section-container">
            <h3 style="color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px;">
                <i class="fas fa-file-archive"></i> Archivos de Backup
            </h3>
            <div style="max-height: 600px; overflow-y: auto;">
                <?php if (empty($backups)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No hay backups disponibles</h3>
                        <p>Crea tu primer backup usando el botón superior</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($backups as $backup): ?>
                        <div class="backup-file">
                            <div class="backup-info">
                                <div style="display: flex; align-items: center; margin-bottom: 5px;">
                                    <span class="file-type-badge <?php echo $backup['tipo'] === 'sql' ? 'badge-sql' : 'badge-excel'; ?>">
                                        <?php echo strtoupper($backup['tipo']); ?>
                                    </span>
                                    <strong><?php echo htmlspecialchars($backup['nombre']); ?></strong>
                                </div>
                                <div class="file-size">
                                    <?php echo date('d/m/Y H:i', strtotime($backup['fecha'])); ?> • 
                                    <?php echo number_format($backup['tamaño'] / 1024, 2); ?> KB
                                </div>
                            </div>
                            <div class="backup-actions-small">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="accion" value="descargar_backup">
                                    <input type="hidden" name="archivo" value="<?php echo $backup['ruta']; ?>">
                                    <button type="submit" class="btn-editar">
                                        <i class="fas fa-download"></i> Descargar
                                    </button>
                                </form>
                                
                                <form method="POST" style="display: inline;" 
                                    onsubmit="return confirm('¿Estás seguro de que quieres eliminar este backup?');">
                                    <input type="hidden" name="accion" value="eliminar_backup">
                                    <input type="hidden" name="archivo" value="<?php echo $backup['ruta']; ?>">
                                    <button type="submit" class="btn-eliminar">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Log de Backups -->
        <div class="section-container">
            <h3 style="color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px;">
                <i class="fas fa-clipboard-list"></i> Registro de Actividad
            </h3>
            
            <?php if (empty($logs)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard"></i>
                    <h3>No hay registros de actividad</h3>
                    <p>Los logs aparecerán aquí después de crear backups</p>
                </div>
            <?php else: ?>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php foreach ($logs as $log): ?>
                        <div class="log-entry <?php 
                            echo (strpos($log, 'ERROR') !== false) ? 'log-error' : 
                                 ((strpos($log, 'EXITOSO') !== false || strpos($log, 'completado') !== false) ? 'log-success' : 
                                 ((strpos($log, 'ADVERTENCIA') !== false || strpos($log, 'WARNING') !== false) ? 'log-warning' : '')); 
                        ?>">
                            <?php echo htmlspecialchars($log); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script>
        // Auto-ocultar mensajes después de 5 segundos
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Deshabilitar botón de backup después de hacer clic para evitar múltiples clics
        document.addEventListener('DOMContentLoaded', function() {
            const backupForm = document.querySelector('form[action*="crear_backup"]');
            if (backupForm) {
                backupForm.addEventListener('submit', function() {
                    const button = this.querySelector('button[type="submit"]');
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando Backup...';
                });
            }
        });
    </script>
</body>
</html>