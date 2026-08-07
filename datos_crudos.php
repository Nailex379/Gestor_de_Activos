<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Verificar si es invitado
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isNormalAdmin = (htmlspecialchars($auth->getUsername()) == 'admin');
// Redirigir a la página de inicio si es invitado y no es administrador
if (($isGuest || $isNormalAdmin) && !$isAdmin) {
    header('Location: index.php');
    exit;
}

// Obtener la tabla seleccionada (si existe)
$selectedTable = $_GET['table'] ?? 'activos';

// Consulta especial para la tabla usuarios con relaciones
if ($selectedTable == 'usuarios') {
    $query = "SELECT 
                u.Id,
                u.nombre,
                u.cedula,
                u.cargo,
                GROUP_CONCAT(DISTINCT ca.cuenta) AS cuentas_asociadas,
                GROUP_CONCAT(DISTINCT ca.contracorreo) AS contrasenas_correo,
                GROUP_CONCAT(DISTINCT ca.links_pc) AS links_pc,
                GROUP_CONCAT(DISTINCT tl.tipo_licencia) AS licencias,
                GROUP_CONCAT(DISTINCT ul.fecha_asignacion) AS fechas_asignacion_licencias,
                GROUP_CONCAT(DISTINCT CONCAT(a.tipo, ': ', a.name, ' (', a.numero_serie, ')') SEPARATOR '; ') AS activos_asignados,
                GROUP_CONCAT(DISTINCT a.status) AS estados_activos,
                GROUP_CONCAT(DISTINCT a.ubicacion) AS ubicaciones_activos,
                u.fecha_creacion,
                u.fecha_actualizacion
              FROM usuarios u
              LEFT JOIN cuentas_asociadas ca ON u.Id = ca.usuario_id
              LEFT JOIN usuario_licencias ul ON u.Id = ul.id_usuario
              LEFT JOIN tipos_licencia tl ON ul.id_licencia = tl.id_licencia
              LEFT JOIN activos a ON u.nombre = a.asignado_a
              GROUP BY u.Id
              ORDER BY u.Id";
    
    // Consulta para obtener el conteo de registros
    $countQuery = "SELECT COUNT(*) as total FROM usuarios";
    
    // Consulta para tamaño de tabla (solo tabla usuarios)
    $sizeQuery = "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                  FROM information_schema.tables 
                  WHERE table_schema = DATABASE() AND table_name = 'usuarios'";
} else {
    // Consultas normales para otras tablas
    $sizeQuery = "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                  FROM $selectedTable 
                  INNER JOIN information_schema.tables 
                  WHERE table_schema = DATABASE() AND table_name = '$selectedTable'";
    
    $query = "SELECT * FROM $selectedTable";
    $countQuery = "SELECT COUNT(*) as total FROM $selectedTable";
}

// Ejecutar consultas
$sizeResult = $conn->query($sizeQuery);
$sizeRow = $sizeResult->fetch_assoc();
$sizeMb = $sizeRow['size_mb'] ?? 0;

$result = $conn->query($query);
$countResult = $conn->query($countQuery);
$totalRecords = $countResult->fetch_assoc()['total'];

// Obtener nombres de todas las tablas disponibles
$tablesQuery = "SHOW TABLES";
$tablesResult = $conn->query($tablesQuery);
$tables = [];
while ($row = $tablesResult->fetch_array()) {
    $tables[] = $row[0];
}

// definir las tablas permitidas y sus nombres a mostrar en el selector
$tablasPermitidas = [
    'activos' => 'Activos',
    'usuarios' => 'Información de Correos',
    'tabletas' => 'Tabletas',
    'tipos_licencia' => 'Licencias'
];

// Filtrar solo las tablas que están en nuestro array permitido
$tablasAMostrar = array_intersect_key($tablasPermitidas, array_flip($tables));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Datos Crudos - Gestor de Activos</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <style>
        body {
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto; 
            min-height: 100vh;
            margin: 0;
        }
        
        main {
            min-height: 0; 
        }
         
        .main-container {
            min-width: 1000px;
        }
        
        .table-info {
            background: #e8f4ff;
            border-left: 4px solid #4472C4;
            padding: 10px 15px;
            margin: 10px 0;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .asset-badge {
            display: inline-block;
            background: #e3f2fd;
            border: 1px solid #90caf9;
            border-radius: 12px;
            padding: 2px 8px;
            margin: 2px;
            font-size: 11px;
            color: #1565c0;
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="main-container">
    <h2 class="section-title"><i class="fas fa-database"></i>Centro de Datos</h2>
    <div class="raw-data-container">
        <div class="raw-data-header">

            <select class="table-selector" id="tableSelector" onchange="changeTable()">
                <?php foreach ($tablasAMostrar as $nombreReal => $nombreMostrar): ?>
                    <option value="<?= $nombreReal ?>" <?= $nombreReal == $selectedTable ? 'selected' : '' ?>>
                        <?= $nombreMostrar ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <div class="export-buttons">
                <a href="includes/export.php?table=<?= $selectedTable ?>&format=excel" class="btn-export">
                    <i class="fas fa-file-excel"></i> Exportar a Excel
                </a>
            </div>
        </div>
        
        <?php if ($selectedTable == 'usuarios'): ?>
        <div class="table-info">
            <i class="fas fa-info-circle"></i> 
            <strong>Información mostrada:</strong> Datos de usuarios incluyendo cuentas asociadas, contraseñas de correo, links PC, licencias asignadas y activos relacionados (PC, laptops, celulares).
        </div>
        <?php endif; ?>
        
        <div class="stats-container">
            <div class="stat-card">
                <h3>Tabla Actual</h3>
                <div class="stat-value"><?= $tablasPermitidas[$selectedTable] ?? ucfirst($selectedTable) ?></div>
            </div>
            <div class="stat-card">
                <h3>Registros Totales</h3>
                <div class="stat-value"><?= number_format($totalRecords) ?></div>
            </div>
            <div class="stat-card">
                <h3>Tamaño de la Tabla</h3>
                <div class="stat-value"><?= number_format($sizeMb, 2) ?> MB</div>
            </div>
        </div>
         
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="gen-table">
                <table>
                    <thead>
                        <tr>
                            <?php 
                            // Obtener nombres de columnas
                            $fields = $result->fetch_fields();
                            foreach ($fields as $field): ?>
                                <th><?= ucfirst(str_replace('_', ' ', $field->name)) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Volver a ejecutar la consulta para obtener los datos
                        $result = $conn->query($query);
                        while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <?php foreach ($row as $field => $value): ?>
                                    <td>
                                        <?php 
                                        // Mostrar "N/A" si el valor es nulo
                                        if ($value === null|| $value === '') {
                                            echo '<span style="color: #999;">N/A</span>';
                                        } 
                                        // Formatear fechas
                                        elseif (strtotime($value) !== false && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
                                            echo date('d/m/Y', strtotime($value));
                                        } 
                                        // Para campo de activos asignados - mostrar con badges
                                        // badges en azul claro uno sobre otro contorno azul oscuro
                                        elseif ($field == 'activos_asignados' && $value) {
                                            $activos = explode('; ', $value);
                                            foreach ($activos as $activo) {
                                                if (!empty(trim($activo))) {
                                                    echo '<span class="asset-badge">' . htmlspecialchars($activo) . '</span><br>';
                                                }
                                            }
                                        }
                                        // Mostrar solo los primeros 50 caracteres con tooltip Para campos de texto largos
                                        elseif (strlen($value) > 50) {
                                            echo '<span class="long-text" title="'.htmlspecialchars($value).'">'.htmlspecialchars(substr($value, 0, 50)).'...</span>';
                                        } 
                                        // Para valores normales
                                        else {
                                            echo htmlspecialchars($value);
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-data-message">
                <i class="fas fa-info-circle" style="font-size: 24px; margin-bottom: 10px;"></i>
                <p>No se encontraron datos en la tabla <?= $selectedTable ?>.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function changeTable() {
    const table = document.getElementById('tableSelector').value;
    window.location.href = `datos_crudos.php?table=${table}`;
}
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>