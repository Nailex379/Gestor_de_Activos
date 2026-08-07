<?php
// Configuración básica del sistema
define('SITE_NAME', 'Gestión de Activos Tecnológicos');
define('SITE_URL', 'http://localhost/PHP_Pract/Gestor_de_Activos');
define('DEFAULT_TIMEZONE', 'America/Mexico_City');

// Configuración de la sesión
session_start();

// Establecer zona horaria
date_default_timezone_set(DEFAULT_TIMEZONE);
?>