<?php
session_start();
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';

$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Programar Tarea - Backups</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <style>
        .instructions {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .code-block {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 15px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            margin: 15px 0;
            overflow-x: auto;
        }
        
        .step {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .step-number {
            background: #3498db;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-weight: bold;
        }
        
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
        }
    </style>
</head>
<body>


    <div class="main-container">
        <h2 class="section-title">
            <i class="fas fa-clock"></i>Programar Tarea Automática en Windows
        </h2>

        <div class="warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Importante:</strong> Asegúrate de que el usuario que ejecuta la tarea tenga permisos para escribir en el directorio de backups.
        </div>

        <div class="instructions">
            <div class="step">
                <h3><span class="step-number">1</span> Crear script de backup</h3>
                <p>Guarda el siguiente código como <strong>backup_automatico.bat</strong> en la carpeta de tu proyecto:</p>
                <div class="code-block">
                    @echo off<br>
                    echo Iniciando backup automatico...<br>
                    cd /d "C:\xampp\htdocs\tu_proyecto"<br>
                    C:\xampp\php\php.exe backup_script.php<br>
                    echo Backup completado en %date% %time%<br>
                    pause
                </div>
                <p><small>* Ajusta "C:\xampp\htdocs\tu_proyecto" según la ubicación de tu proyecto</small></p>
            </div>

            <div class="step">
                <h3><span class="step-number">2</span> Crear tarea programada</h3>
                <p>Abre el Programador de tareas de Windows y crea una nueva tarea:</p>
                <div class="code-block">
                    1. Presiona Win + R y escribe "taskschd.msc"<br>
                    2. Click en "Crear tarea básica"<br>
                    3. Nombre: "Backup BD Gestor Activos"<br>
                    4. Programar: Diariamente (recomendado durante la noche)<br>
                    5. Hora: 02:00 AM (cuando hay poco uso)<br>
                    6. Acción: "Iniciar un programa"<br>
                    7. Programa: Ruta completa a backup_automatico.bat<br>
                    8. Finalizar
                </div>
            </div>

            <div class="step">
                <h3><span class="step-number">3</span> Verificar configuración (opcional)</h3>
                <p>En las propiedades de la tarea, puedes configurar:</p>
                <div class="code-block">
                    - Ejecutar con privilegios elevados ✓<br>
                    - Ejecutar aunque el usuario no haya iniciado sesión ✓<br>
                    - Configurar para Windows 10 ✓<br>
                    - Ocultar la ventana al ejecutar ✓<br>
                    - Ejecutar la tarea inmediatamente si se pierde... ✓
                </div>
            </div>

            <div class="step">
                <h3><span class="step-number">4</span> Probar la tarea</h3>
                <p>Después de crear la tarea:</p>
                <div class="code-block">
                    1. En el Programador de tareas, busca tu tarea<br>
                    2. Click derecho → Ejecutar<br>
                    3. Verifica que se creó el archivo .sql en la carpeta backups/<br>
                    4. Revisa el archivo backup_log.txt para ver los logs
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="backup_adm.php" class="btn-filter">
                <i class="fas fa-arrow-left"></i> Volver al Panel de Backups
            </a>
        </div>
    </div>
</body>
</html>