<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();


$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');

// Procesar eliminación si se recibió POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    if ($isAdmin) {
        $eliminarId = intval($_POST['eliminar_id']);

        // Eliminar relaciones (por ejemplo licencias del usuario)
        $stmtLic = $conn->prepare("DELETE FROM usuario_licencias WHERE id_usuario = ?");
        $stmtLic->bind_param("i", $eliminarId);
        $stmtLic->execute();

        // Eliminar usuario
        $stmtUser = $conn->prepare("DELETE FROM usuarios WHERE Id = ?");
        $stmtUser->bind_param("i", $eliminarId);
        $stmtUser->execute();
 
        // Redirigir
        header("Location: general.php?mensaje=eliminado");
        exit;
    }
}
// Verificar si se proporcionó un ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: general.php');
    exit;
}

$userId = intval($_GET['id']);

// - - - - - - - - - - - - - - - - - - - -Obtener USUARIOS tabla usuarios- - - - - - - - - - - - - - - - - - - - - - 
$userQuery = $conn->prepare("SELECT * FROM usuarios WHERE Id = ?");
$userQuery->bind_param("i", $userId);
$userQuery->execute();
$userResult = $userQuery->get_result();

if($userResult->num_rows === 0) {
    header('Location: general.php');
    exit;
}

$user = $userResult->fetch_assoc();


// - - - - - - - - - - - - - - - - - - - -Obtener ACTIVOS (celular o pc)- - - - - - - - - - - - - - - - - - - - - - 
$activoquery = $conn->prepare("
    SELECT a.* 
    FROM activos a 
    WHERE a.asignado_a IN (SELECT cl.nombre FROM usuarios cl WHERE cl.Id = ?)
");
$activoquery->bind_param("i", $userId);
$activoquery->execute();
$activoresult = $activoquery->get_result();

// Separar los activos por tipo
$computador = null;
$celular = null;

while ($activo = $activoresult->fetch_assoc()) {
    if (in_array($activo['tipo'], ['Laptop', 'Desktop']) && $computador === null) {
        $computador = $activo;
    } elseif ($activo['tipo'] == 'Celular' && $celular === null) {
        $celular = $activo;
    }
}

// - - - - - - - - - - - - - - - - - - - -Obtener DESPERFECTOS de activo especifico- - - - - - - - - - - - - - - - - - - - - - 
$desperfectos = [];
if ($computador) {
    // USAR EL ID DE LA COMPUTADORA ENCONTRADA
    $activoId = $computador['id'];
    
    $desperfectosQuery = $conn->prepare("
        SELECT d.* 
        FROM desperfectos d 
        INNER JOIN activos_desperfectos ad ON d.id_desp = ad.id_desper
        WHERE ad.id_activo = ?
    ");
    $desperfectosQuery->bind_param("i", $activoId);
    $desperfectosQuery->execute();
    $desperfectosResult = $desperfectosQuery->get_result();

    // Obtener TODOS los desperfectos en un array
    while ($desperfecto = $desperfectosResult->fetch_assoc()) {
        $desperfectos[] = $desperfecto;
    }
}


// - - - - - - - - - - - - - - - - - - - -Obtener LICENCIAS del usuario- - - - - - - - - - - - - - - - - - - - - - 
$licensesQuery = $conn->prepare("SELECT tl.tipo_licencia 
    FROM usuario_licencias ul
    JOIN tipos_licencia tl ON ul.id_licencia = tl.id_licencia
    WHERE ul.id_usuario = ?");
$licensesQuery->bind_param("i", $userId);
$licensesQuery->execute();
$licensesResult = $licensesQuery->get_result();
$licenses = [];
while($row = $licensesResult->fetch_assoc()) {
    $licenses[] = $row['tipo_licencia'];
}

// - - - - - - - - - - - - - - - - - - - -Obtener CUENTAS ASOCIADAS- - - - - - - - - - - - - - - - - - - - - - 
$cuentasQuery = $conn->prepare("SELECT * FROM cuentas_asociadas WHERE usuario_id = ?");
$cuentasQuery->bind_param("i", $userId);
$cuentasQuery->execute();
$cuentasResult = $cuentasQuery->get_result();
$cuentasAsociadas = [];
while($row = $cuentasResult->fetch_assoc()) {
    $cuentasAsociadas[] = $row;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Usuario</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="main-container">
        <h2 class="section-title"><i class="fas fa-user"></i>Detalles del Usuario</h2>
        
        <div class="user-details-container">
            <!-- Sección de Información Básica -->
            <div class="detail-section">
                <h3><i class="fas fa-id-card"></i> Información Personal</h3>
                <div class="detail-group">
                    <label>Nombre Completo:</label>
                    <span><?php echo htmlspecialchars($user['nombre']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Cédula:</label>
                    <span><?php echo htmlspecialchars($user['cedula']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Cargo:</label>
                    <span><?php echo htmlspecialchars($user['cargo']); ?></span>
                </div>
                <?php if ($computador): ?>
                    <div class="detail-group">
                        <label>Ubicación de los Dispositivos:</label>
                        <span><?php echo htmlspecialchars($computador['ubicacion']); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sección de Cuentas -->
            <div class="detail-section">
                <h3><i class="fas fa-envelope"></i> Cuentas</h3>
                
                <!-- Mostrar cuentas asociadas -->
                <?php if (!empty($cuentasAsociadas)): ?>
                    <?php foreach($cuentasAsociadas as $cuenta): ?>
                        <div class="detail-group">
                            <label>Cuenta:</label>
                            <span><?php echo htmlspecialchars($cuenta['cuenta']); ?></span>
                        </div>
                        <div class="detail-group">
                            <label>Contraseña:</label>
                            <span>
                                <?php
                                if ($isAdmin) {
                                    echo htmlspecialchars($cuenta['contracorreo']);
                                } else {
                                    echo str_repeat('*', strlen($cuenta['contracorreo']));
                                }
                                ?>
                            </span>
                        </div>
                        <hr style="margin: 10px 0; border: none; border-top: 1px dashed #ccc;">
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="detail-group">
                        <label>Cuenta Rodsa:</label>
                        <span><?php echo htmlspecialchars($user['cuenta']); ?></span>
                    </div>
                    <div class="detail-group">
                        <label>Contraseña:</label>
                        <span>
                            <?php
                            if ($isAdmin) {
                                echo htmlspecialchars($user['contracorreo']);
                            } else {
                                echo str_repeat('*', strlen($user['contracorreo']));
                            }
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
                
                <?php if ($celular): ?>
                <div class="detail-group">
                    <label>Cuenta de Celular/Google:</label>
                    <span><?php echo htmlspecialchars($celular['cuenta_cel']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($computador): ?>
            <!-- Sección de equipo de computo -->
            <div class="detail-section">
                <h3><i class="fas fa-laptop"></i> Equipo de Computo</h3>
                <div class="detail-group">
                    <label>Dispositivo:</label>
                    <span><?php echo htmlspecialchars($computador['tipo']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Marca/Modelo:</label>
                    <span><?php echo htmlspecialchars($computador['marca'].' '. $computador['modelo']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Número de Serie:</label>
                    <span><?php echo htmlspecialchars($computador['numero_serie']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Costo:</label>
                    <span><?php echo htmlspecialchars($computador['costo_compra']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Estado:</label>
                    <span class="status-badge <?php echo strtolower(str_replace([' ', '_'], '-', $computador['status'])); ?>">
                        <?php echo str_replace(['_', '-'], ' ', $computador['status']); ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Sección de Celular📱 -->
            <?php if ($celular): ?>
            <div class="detail-section">
                <h3><i class="fas fa-mobile-alt"></i> Dispositivo Móvil</h3>                
                <div class="detail-group">
                    <label>Marca/Modelo:</label>
                    <span><?php echo htmlspecialchars($celular['marca'].' '.$celular['modelo']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Número de Celular:</label>
                    <span><?php echo htmlspecialchars($celular['num_cel']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Cuenta Celular:</label>
                    <span><?php echo htmlspecialchars($celular['cuenta_cel']); ?></span>
                </div>
                <div class="detail-group">
                    <label>Plan Telefonico:</label>
                    <span><?php echo htmlspecialchars($celular['plan_cel']); ?></span>
                </div>                
                <div class="detail-group">
                    <label>IMEI:</label>
                    <span><?php echo htmlspecialchars($celular['numero_serie']); ?></span>
                </div>

                <div class="detail-group">
                    <label>Estado:</label>
                    <span class="status-badge <?php echo strtolower(str_replace([' ', '_'], '-', $celular['status'])); ?>">
                        <?php echo str_replace('_', ' ', $celular['status']); ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Sección de Licencias Asignadas -->
            <div class="detail-section">
                <h3><i class="fas fa-key"></i> Licencias Asignadas</h3>
                <?php if(!empty($licenses)): ?>
                    <ul class="licenses-list">
                        <?php foreach($licenses as $license): ?>
                            <li><?php echo htmlspecialchars($license); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No hay licencias asignadas.</p>
                <?php endif; ?>
            </div>
            
            <!-- Sección de Mantenimiento ⚙️-->
            <div class="detail-section">
                <h3><i class="fas fa-tools"></i> Mantenimiento</h3>               
                <?php if (!empty($desperfectos)): ?>
                <div class="detail-group">
                    <label>Desperfectos Reportados:</label>
                    <div class="desperfectos-container">
                        <?php foreach ($desperfectos as $desperfecto): ?>
                        <span><?php echo htmlspecialchars($desperfecto['tipo_desp']); ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif;//else: ?>
                <!-- <div class="detail-group">
                    <label>Desperfectos Reportados:</label>
                    <span>Ninguno</span>
                </div>  -->
                <?php //endif; ?>

                <?php if ($computador): ?>
                <div class="detail-group">
                    <label>Última Fecha de Mantenimiento (PC):</label>
                    <span><?php echo $computador['fecha_mantenimiento'] ? htmlspecialchars($computador['fecha_mantenimiento']) : 'No registrado'; ?></span>
                </div>
                <?php endif; ?>                
                <?php if ($celular): ?>
                <div class="detail-group">
                    <label>Última Fecha de Mantenimiento (Celular):</label>
                    <span><?php echo $celular['fecha_mantenimiento'] ? htmlspecialchars($celular['fecha_mantenimiento']) : 'No registrado'; ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($cuentasAsociadas)): ?>
                    <?php foreach($cuentasAsociadas as $cuenta): ?>
                        <?php if (!empty($cuenta['links_pc']) && $cuenta['links_pc'] != 'N/A'): ?>
                            <hr style="margin: 10px 0; border: none; border-top: 1px dashed #ccc;"> 
                            <div class="detail-group">
                                <label>Link:</label>
                                <span>
                                    <a href="<?php echo "https://".htmlspecialchars($cuenta['links_pc']); ?>" target="_blank">Ver Link</a>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                    <?php endforeach; ?>
                <?php endif ?>

            </div>
            
        </div>
        
        <div class="detail-actions">
            <a href="general.php" class="btn btn-history">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
            <?php if($isAdmin): ?>
            <a href="editaruser.php?id=<?php echo $userId; ?>" class="btn btn-history">
                <i class="fas fa-edit"></i> Editar
            </a>
            <button class="btn btn-eliminar" onclick="confirmarEliminacion(<?php echo $userId; ?>)">
                <i class="fas fa-trash"></i> Eliminar
            </button>

            <?php endif; ?>
        </div>
    </div>

    <div id="modalEliminar" class="modal" style="display:none;">
    <div class="modal-content">
        <h3><i class="fas fa-trash-alt"></i> Confirmar Eliminación</h3>
        <p>¿Estás seguro que deseas eliminar todos los datos relacionados a este usuario? Esta acción no se puede deshacer.</p>
        <div class="modal-buttons text-center">
            <button onclick="cerrarModal()" class="btn">Cancelar</button>
                <form method="POST" action="" style="display:inline;">
                    <input type="hidden" name="eliminar_id" id="idEliminar">
                    <button type="submit" class="btn btn-eliminar">Eliminar</button>
                </form>
            </div>
        </div>
    </div>


    <?php include 'includes/footer.php'; ?>
    <script>
        function confirmarEliminacion(id) {
            document.getElementById('idEliminar').value = id;
            document.getElementById('modalEliminar').style.display = 'block';
        }

        function cerrarModal() {
            document.getElementById('modalEliminar').style.display = 'none';
        }

 



</script>

</body>
</html>