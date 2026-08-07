<?php
/**
 * Script de backup 100% PHP - Versión simplificada
 */

// Configuración
$db_host = 'localhost';
$db_user = 'root';  
$db_pass = '';      
$db_name = 'gestor_activosdb';
$backup_dir = "backups/";
$log_file = "backup_log.txt";

// Crear directorio si no existe
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

// Función simple de log
function logBackup($message) {
    global $log_file;
    $timestamp = date('d-m-Y H:i:s');
    $log = "[$timestamp] $message\n";
    file_put_contents($log_file, $log, FILE_APPEND);
    return true;
}

try {
    // Iniciar log
    logBackup("=== INICIANDO BACKUP ===");
    
    // Conectar a la base de datos
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_error) {
        logBackup("ERROR: No se pudo conectar a la BD");
        return false;
    }
    
    $conn->set_charset("utf8");
    $timestamp = date('d-m-Y_H-i-s');
    $success = true;
    
    // ============================================
    // 1. CREAR BACKUP SQL
    // ============================================
    $sql_file = $backup_dir . "backup_{$db_name}_{$timestamp}.sql";
    $sql_content = "-- Backup SQL generado automáticamente\n";
    $sql_content .= "-- Base de datos: $db_name\n";
    $sql_content .= "-- Fecha: " . date('d/m/Y H:i:s') . "\n\n";
    
    // Obtener todas las tablas excepto 'admins'
    $tables_result = $conn->query("SHOW TABLES");
    $tables = [];
    
    while ($row = $tables_result->fetch_array()) {
        $table_name = $row[0];
        if ($table_name !== 'admins') {
            $tables[] = $table_name;
        }
    }
    
    logBackup("Encontradas " . count($tables) . " tablas para exportar");
    
    foreach ($tables as $table) {
        // Estructura de la tabla
        $create_result = $conn->query("SHOW CREATE TABLE `$table`");
        if ($create_row = $create_result->fetch_assoc()) {
            $sql_content .= $create_row['Create Table'] . ";\n\n";
        }
        
        // Datos de la tabla
        $data_result = $conn->query("SELECT * FROM `$table`");
        if ($data_result->num_rows > 0) {
            while ($row = $data_result->fetch_assoc()) {
                $values = [];
                foreach ($row as $value) {
                    if (is_null($value)) {
                        $values[] = 'NULL';
                    } else {
                        $value = $conn->real_escape_string($value);
                        $values[] = "'" . $value . "'";
                    }
                }
                $sql_content .= "INSERT INTO `$table` VALUES (" . implode(", ", $values) . ");\n";
            }
            $sql_content .= "\n";
            logBackup("Tabla '$table' exportada (" . $data_result->num_rows . " registros)");
        } else {
            logBackup("Tabla '$table' (vacía)");
        }
    }
    
    // Guardar archivo SQL
    if (file_put_contents($sql_file, $sql_content)) {
        $size_kb = round(filesize($sql_file) / 1024, 2);
        logBackup("✓ SQL creado: " . basename($sql_file) . " ($size_kb KB)");
    } else {
        logBackup("✗ Error al crear SQL");
        $success = false;
    }
    
    // ============================================
    // 2. CREAR BACKUP CSV
    // ============================================
    $csv_file = $backup_dir . "backup_{$db_name}_{$timestamp}.csv";
    $csv_content = "BACKUP: $db_name\n";
    $csv_content .= "Fecha: " . date('d/m/Y H:i:s') . "\n";
    $csv_content .= "Tablas: " . count($tables) . "\n\n";
    
    foreach ($tables as $table) {
        $csv_content .= "=== $table ===\n";
        
        $data_result = $conn->query("SELECT * FROM `$table`");
        
        if ($data_result->num_rows > 0) {
            // Encabezados
            $fields = $data_result->fetch_fields();
            $headers = [];
            foreach ($fields as $field) {
                $headers[] = $field->name;
            }
            $csv_content .= implode(",", $headers) . "\n";
            
            // Restaurar puntero
            $data_result->data_seek(0);
            
            // Datos
            while ($row = $data_result->fetch_assoc()) {
                $csv_row = [];
                foreach ($row as $cell) {
                    if (is_null($cell)) {
                        $csv_row[] = '';
                    } else {
                        $cell = str_replace('"', '""', $cell);
                        if (strpos($cell, ',') !== false || strpos($cell, '"') !== false) {
                            $cell = '"' . $cell . '"';
                        }
                        $csv_row[] = $cell;
                    }
                }
                $csv_content .= implode(",", $csv_row) . "\n";
            }
            
            logBackup("Tabla '$table' exportada a CSV");
        } else {
            $csv_content .= "(vacía)\n";
        }
        
        $csv_content .= "\n";
    }
    
    // Guardar archivo CSV
    if (file_put_contents($csv_file, $csv_content)) {
        $size_kb = round(filesize($csv_file) / 1024, 2);
        logBackup("✓ CSV creado: " . basename($csv_file) . " ($size_kb KB)");
    } else {
        logBackup("✗ Error al crear CSV");
        $success = false;
    }
    
    $conn->close();
    
    // Resultado final
    if ($success) {
        logBackup("✅ BACKUP COMPLETADO EXITOSAMENTE");
        logBackup("================================\n");
        return true;
    } else {
        logBackup("❌ BACKUP CON ERRORES");
        logBackup("================================\n");
        return false;
    }
    
} catch (Exception $e) {
    logBackup("❌ ERROR CRÍTICO: " . $e->getMessage());
    logBackup("================================\n");
    return false;
}
?>