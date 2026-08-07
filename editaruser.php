<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Verifica si es admin1
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');

// --- OBTENER ID DEL USUARIO A EDITAR ---
$id_usuario = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_usuario === 0) {
    header("Location: general.php"); // Redirigir si no hay ID
    exit();
}

// --- OBTENER DATOS DEL USUARIO, SUS LICENCIAS, ACTIVOS Y CUENTAS ASOCIADAS ---
$usuario = null;
$licencias_usuario_actual = [];
$id_celular_actual = null;
$id_pc_actual = null;
$cuentas_asociadas = []; // Inicializar array para cuentas asociadas

// Obtener datos principales del usuario
$stmt_user = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt_user->bind_param("i", $id_usuario);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($result_user->num_rows > 0) {
    $usuario = $result_user->fetch_assoc();
} else {
    // Si el usuario no existe, redirigir
    header("Location: general.php?error=notfound");
    exit();
}
$stmt_user->close();

// Obtener cuentas asociadas del usuario
$stmt_cuentas = $conn->prepare("SELECT * FROM cuentas_asociadas WHERE usuario_id = ?");
$stmt_cuentas->bind_param("i", $id_usuario);
$stmt_cuentas->execute();
$result_cuentas = $stmt_cuentas->get_result();
while ($row = $result_cuentas->fetch_assoc()) {
    $cuentas_asociadas[] = $row;
}
$stmt_cuentas->close();

// Obtener licencias asignadas al usuario
$stmt_lics = $conn->prepare("SELECT id_licencia FROM usuario_licencias WHERE id_usuario = ?");
$stmt_lics->bind_param("i", $id_usuario);
$stmt_lics->execute();
$result_lics = $stmt_lics->get_result();
while ($row = $result_lics->fetch_assoc()) {
    $licencias_usuario_actual[] = $row['id_licencia'];
}
$stmt_lics->close();

// Obtener activos (celular y pc) asignados al usuario
$stmt_activos = $conn->prepare("SELECT id, tipo FROM activos WHERE asignado_a = ?");
$stmt_activos->bind_param("s", $usuario['nombre']);
$stmt_activos->execute();
$result_activos = $stmt_activos->get_result();
while($row = $result_activos->fetch_assoc()){
    if($row['tipo'] == 'Celular'){
        $id_celular_actual = $row['id'];
    }
    if(in_array($row['tipo'], ['Laptop', 'Desktop'])){
        $id_pc_actual = $row['id'];
    }
}
$stmt_activos->close();

// --- PROCESAR FORMULARIOS ---
// Procesar nueva licencia
if (isset($_POST['submit_licencia'])) {
    $nuevaLicencia = trim($_POST['nueva_licencia']);
    
    if (!empty($nuevaLicencia)) {
        // Verificar si la licencia ya existe
        $checkStmt = $conn->prepare("SELECT id_licencia FROM tipos_licencia WHERE tipo_licencia = ?");
        $checkStmt->bind_param("s", $nuevaLicencia);
        $checkStmt->execute();
        $checkStmt->store_result();
        
        if ($checkStmt->num_rows == 0) {
            // Insertar nueva licencia
            $insertStmt = $conn->prepare("INSERT INTO tipos_licencia (tipo_licencia) VALUES (?)");
            $insertStmt->bind_param("s", $nuevaLicencia);
            
            if ($insertStmt->execute()) {
                header("Location: editaruser.php?id=$id_usuario&license_added=1");
                exit();
            } else {
                $license_error = "Error al agregar la licencia";
            }
            $insertStmt->close();
        } else {
            $license_error = "Esta licencia ya existe";
        }
        $checkStmt->close();
    } else {
        $license_error = "Por favor ingrese un nombre para la licencia";
    }
}

if (isset($_POST['add_license'])) {
    $tipo_licencia = trim($_POST['tipo_licencia']);
    $fecha_renovacion = trim($_POST['fecha_renovacion']); 
    
    if (!empty($tipo_licencia) && !empty($fecha_renovacion)) {
        $stmt = $conn->prepare("INSERT INTO tipos_licencia (tipo_licencia, fecha_renovacion) VALUES (?, ?)");
        $stmt->bind_param("ss", $tipo_licencia, $fecha_renovacion);
        
        if ($stmt->execute()) {
            $success_msg = "Licencia añadida correctamente";
        } else {
            $error_msg = "Error al añadir la licencia: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_msg = "El nombre y la fecha de renovación no pueden estar vacíos";
    }
}

// --- LÓGICA DE ACTUALIZACIÓN CUANDO SE ENVÍA EL FORMULARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_user'])) {
    // Recoger y sanitizar los datos del formulario
    $nombre = trim($_POST['nombre']);
    $cedula = trim($_POST['cedula']);
    $cargo = trim($_POST['cargo']);
    $licencias_nuevas = isset($_POST['licencias']) ? $_POST['licencias'] : [];
    
    // Recoger IDs de los activos seleccionados
    $id_activo_cel_nuevo = !empty($_POST['id_activo_cel']) ? trim($_POST['id_activo_cel']) : null;
    $id_activo_pc_nuevo = !empty($_POST['id_activo_pc']) ? trim($_POST['id_activo_pc']) : null;

    // Recoger cuentas asociadas
    $cuentas_nuevas = [];
    if (isset($_POST['cuentas_asociadas']) && is_array($_POST['cuentas_asociadas'])) {
        foreach ($_POST['cuentas_asociadas'] as $cuenta_data) {
            if (!empty($cuenta_data['cuenta']) && !empty($cuenta_data['contracorreo'])) {
                $cuentas_nuevas[] = [
                    'id' => isset($cuenta_data['id']) ? $cuenta_data['id'] : null,
                    'cuenta' => trim($cuenta_data['cuenta']),
                    'contracorreo' => trim($cuenta_data['contracorreo']),
                    'links_pc' => !empty($cuenta_data['links_pc']) ? trim($cuenta_data['links_pc']) : 'N/A'
                ];
            }
        }
    }

    // Validar campos obligatorios
    $errors = [];
    if (empty($nombre)) $errors[] = "El nombre es obligatorio";
    if (empty($cedula)) $errors[] = "La cédula es obligatoria";
    if (empty($cargo)) $errors[] = "El cargo es obligatorio";
    if (empty($cuentas_nuevas)) $errors[] = "Debe agregar al menos una cuenta";

    // Verificar duplicados (excluyendo al propio usuario)
    if (empty($errors)) {
        $stmt_check = $conn->prepare("SELECT nombre FROM usuarios WHERE cedula = ? AND id != ?");
        $stmt_check->bind_param("si", $cedula, $id_usuario);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $errors[] = "La cédula ya está en uso por otro usuario.";
        }
        $stmt_check->close();
        
        // Verificar si las cuentas ya existen (excluyendo las del propio usuario)
        foreach ($cuentas_nuevas as $cuenta) {
            $stmt_check_cuenta = $conn->prepare("SELECT cuenta FROM cuentas_asociadas WHERE cuenta = ? AND usuario_id != ?");
            $stmt_check_cuenta->bind_param("si", $cuenta['cuenta'], $id_usuario);
            $stmt_check_cuenta->execute();
            $stmt_check_cuenta->store_result();
            
            if ($stmt_check_cuenta->num_rows > 0) {
                $stmt_check_cuenta->bind_result($cuenta_existente);
                $stmt_check_cuenta->fetch();
                $errors[] = "La cuenta " . htmlspecialchars($cuenta_existente) . " ya existe en el sistema.";
            }
            $stmt_check_cuenta->close();
        }
    }

    if (empty($errors)) {
        // Iniciar transacción para garantizar la integridad de los datos
        $conn->begin_transaction();

        try {
            // Actualizar datos del usuario en la tabla usuarios
            $stmt_update = $conn->prepare("UPDATE usuarios SET nombre = ?, cedula = ?, cargo = ? WHERE id = ?");
            $stmt_update->bind_param("sssi", $nombre, $cedula, $cargo, $id_usuario);
            $stmt_update->execute();
            $stmt_update->close();

            // Actualizar cuentas asociadas
            // obtener IDs de cuentas actuales para comparar
            $cuentas_actuales_ids = [];
            foreach ($cuentas_asociadas as $cuenta) {
                $cuentas_actuales_ids[] = $cuenta['Id'];
            }
            
            // IDs de cuentas que se mantienen
            $cuentas_mantener_ids = [];
            foreach ($cuentas_nuevas as $cuenta) {
                if (!empty($cuenta['id'])) {
                    $cuentas_mantener_ids[] = $cuenta['id'];
                }
            }
            
            // Eliminar cuentas que ya no están
            $cuentas_eliminar_ids = array_diff($cuentas_actuales_ids, $cuentas_mantener_ids);
            if (!empty($cuentas_eliminar_ids)) {
                $placeholders = implode(',', array_fill(0, count($cuentas_eliminar_ids), '?'));
                $stmt_delete_cuentas = $conn->prepare("DELETE FROM cuentas_asociadas WHERE Id IN ($placeholders)");
                $types = str_repeat('i', count($cuentas_eliminar_ids));
                $stmt_delete_cuentas->bind_param($types, ...$cuentas_eliminar_ids);
                $stmt_delete_cuentas->execute();
                $stmt_delete_cuentas->close();
            }
            
            // Actualizar/insertar cuentas
            foreach ($cuentas_nuevas as $cuenta) {
                if (!empty($cuenta['id'])) {
                    // Actualizar cuenta existente
                    $stmt_update_cuenta = $conn->prepare("UPDATE cuentas_asociadas SET cuenta = ?, contracorreo = ?, links_pc = ? WHERE Id = ?");
                    $stmt_update_cuenta->bind_param("sssi", $cuenta['cuenta'], $cuenta['contracorreo'], $cuenta['links_pc'], $cuenta['id']);
                    $stmt_update_cuenta->execute();
                    $stmt_update_cuenta->close();
                } else {
                    // Insertar nueva cuenta
                    $stmt_insert_cuenta = $conn->prepare("INSERT INTO cuentas_asociadas (usuario_id, cuenta, contracorreo, links_pc) VALUES (?, ?, ?, ?)");
                    $stmt_insert_cuenta->bind_param("isss", $id_usuario, $cuenta['cuenta'], $cuenta['contracorreo'], $cuenta['links_pc']);
                    $stmt_insert_cuenta->execute();
                    $stmt_insert_cuenta->close();
                }
            }

            // Actualizar licencias: borrar las antiguas e insertar las nuevas
            $stmt_delete_lics = $conn->prepare("DELETE FROM usuario_licencias WHERE id_usuario = ?");
            $stmt_delete_lics->bind_param("i", $id_usuario);
            $stmt_delete_lics->execute();
            $stmt_delete_lics->close();

            if (!empty($licencias_nuevas)) {
                $stmt_insert_lic = $conn->prepare("INSERT INTO usuario_licencias (id_usuario, id_licencia) VALUES (?, ?)");
                foreach ($licencias_nuevas as $id_licencia) {
                    $stmt_insert_lic->bind_param("ii", $id_usuario, $id_licencia);
                    $stmt_insert_lic->execute();
                }
                $stmt_insert_lic->close();
            }

            // Gestionar asignación de celular
            // Si el celular ha cambiado, liberar el antiguo
            if ($id_celular_actual && $id_celular_actual != $id_activo_cel_nuevo) {
                $stmt_free_cel = $conn->prepare("UPDATE activos SET asignado_a = 'Sin Asignar' WHERE id = ?");
                $stmt_free_cel->bind_param("i", $id_celular_actual);
                $stmt_free_cel->execute();
                $stmt_free_cel->close();
            }
            // Asignar el nuevo celular (si se seleccionó uno)
            if ($id_activo_cel_nuevo) {
                $stmt_assign_cel = $conn->prepare("UPDATE activos SET asignado_a = ? WHERE id = ?");
                $stmt_assign_cel->bind_param("si", $nombre, $id_activo_cel_nuevo);
                $stmt_assign_cel->execute();
                $stmt_assign_cel->close();
            }
            
            // Gestionar asignación de PC
            // Si la PC ha cambiado, liberar la antigua
            if ($id_pc_actual && $id_pc_actual != $id_activo_pc_nuevo) {
                $stmt_free_pc = $conn->prepare("UPDATE activos SET asignado_a = 'Sin Asignar' WHERE id = ?");
                $stmt_free_pc->bind_param("i", $id_pc_actual);
                $stmt_free_pc->execute();
                $stmt_free_pc->close();
            }
            // Asignar la nueva PC (si se seleccionó una)
            if ($id_activo_pc_nuevo) {
                $stmt_assign_pc = $conn->prepare("UPDATE activos SET asignado_a = ? WHERE id = ?");
                $stmt_assign_pc->bind_param("si", $nombre, $id_activo_pc_nuevo);
                $stmt_assign_pc->execute();
                $stmt_assign_pc->close();
            }

            // Si todo fue bien, confirmar la transacción
            $conn->commit();
            
            // Recargar los datos para que el formulario muestre la información actualizada
            header("Location: editaruser.php?id=$id_usuario&update_success=1");
            exit();

        } catch (Exception $e) {
            // Si algo falla, revertir la transacción
            $conn->rollback();
            $errors[] = "Error al actualizar el usuario: " . $e->getMessage();
        }
    }
} // fin del POST

// --- OBTENER DATOS PARA LOS SELECTS Y CHECKBOXES ---

// Obtener todos los tipos de licencia
$licencias_disponibles = [];
$result = $conn->query("SELECT id_licencia, tipo_licencia FROM tipos_licencia ORDER BY tipo_licencia");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $licencias_disponibles[] = $row;
    }
    $result->free();
}

// Obtener celulares: los no asignados O el que ya tiene este usuario
$celulares_disponibles = [];
$sql_cel = $conn->prepare("SELECT id, name, marca, modelo, numero_serie, ubicacion, plan_cel, num_cel, cuenta_cel, costo_compra 
                           FROM activos 
                           WHERE tipo = 'Celular' AND (asignado_a = 'Sin Asignar' OR id = ?)
                           ORDER BY name");
$sql_cel->bind_param("i", $id_celular_actual);
$sql_cel->execute();
$result_cel = $sql_cel->get_result();
if ($result_cel) {
    while ($row = $result_cel->fetch_assoc()) {
        $celulares_disponibles[] = $row;
    }
    $result_cel->free();
}
$sql_cel->close();

// Obtener PCs: las no asignadas O la que ya tiene este usuario
$pcs_disponibles = [];
$sql_pc = $conn->prepare("SELECT id, name, marca, modelo, numero_serie, costo_compra 
                           FROM activos 
                           WHERE tipo IN ('Laptop', 'Desktop') AND (asignado_a = 'Sin Asignar' OR id = ?)
                           ORDER BY name");
$sql_pc->bind_param("i", $id_pc_actual);
$sql_pc->execute();
$result_pc = $sql_pc->get_result();
if ($result_pc) {
    while ($row = $result_pc->fetch_assoc()) {
        $pcs_disponibles[] = $row;
    }
    $result_pc->free();
}
$sql_pc->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - <?php echo htmlspecialchars($usuario['nombre']); ?></title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <style>
        .cuenta-container {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #f9f9f9;
            position: relative;
        }
        .remove-cuenta {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ff4757;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 14px;
        }
        .remove-cuenta:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        .add-cuenta-btn {
            background: #2ed573;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .add-cuenta-btn:hover {
            background: #27ae60;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="form-container">
        <h1><i class="fas fa-user-edit"></i> Editar Usuario: <?php echo htmlspecialchars($usuario['nombre']); ?></h1>
        
        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <strong>Errores encontrados:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['update_success'])): ?>
            <div class="success-message">Usuario actualizado correctamente.</div>
        <?php endif; ?>

        <?php if (isset($_GET['license_added'])): ?>
            <div class="success-message">Licencia agregada con éxito!</div>
        <?php endif; ?>

        <form method="POST" action="editaruser.php?id=<?php echo $id_usuario; ?>" id="user-form">
            <input type="hidden" name="submit_user" value="1">
            
            <div class="form-section">
                <h2><i class="fas fa-id-card"></i> Información Básica</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre" class="required-field">Nombre Completo</label>
                        <input type="text" id="nombre" name="nombre" required 
                               value="<?php echo htmlspecialchars($usuario['nombre']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="cedula" class="required-field">Cédula</label>
                        <input type="text" id="cedula" name="cedula" required 
                               value="<?php echo htmlspecialchars($usuario['cedula']); ?>">
                    </div>
                    <div class="form-group" style="position: relative;">
                        <label for="cargo" class="required-field">Cargo</label>
                        <input type="text" id="cargo" name="cargo" required 
                               value="<?php echo htmlspecialchars($usuario['cargo']); ?>">
                        <div id="sugerencias-cargo" class="autocomplete-box"></div>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Cuentas Asociadas -->
            <div class="form-section">
                <h2><i class="fas fa-envelope"></i> Cuentas Asociadas</h2>
                
                <button type="button" class="add-cuenta-btn" id="add-cuenta-btn">
                    <i class="fas fa-plus"></i> Agregar otra cuenta
                </button>
                
                <div id="cuentas-container">
                    <?php foreach ($cuentas_asociadas as $index => $cuenta): ?>
                        <div class="cuenta-container">
                            <input type="hidden" name="cuentas_asociadas[<?php echo $index; ?>][id]" value="<?php echo $cuenta['Id']; ?>">
                            <button type="button" class="remove-cuenta" onclick="removeCuenta(this)" <?php echo count($cuentas_asociadas) <= 1 ? 'disabled' : ''; ?>>
                                <i class="fas fa-times"></i>
                            </button>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="required-field">Cuenta de Correo</label>
                                    <input type="text" name="cuentas_asociadas[<?php echo $index; ?>][cuenta]" required 
                                           value="<?php echo htmlspecialchars($cuenta['cuenta']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label class="required-field">Contraseña del Correo</label>
                                    <input type="text" name="cuentas_asociadas[<?php echo $index; ?>][contracorreo]" required 
                                           value="<?php echo htmlspecialchars($cuenta['contracorreo']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Links de la PC (AnyDesk, etc.)</label>
                                    <input type="text" name="cuentas_asociadas[<?php echo $index; ?>][links_pc]" 
                                           value="<?php echo htmlspecialchars($cuenta['links_pc']); ?>">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Si no hay cuentas, mostrar una por defecto -->
                    <?php if (empty($cuentas_asociadas)): ?>
                        <div class="cuenta-container">
                            <button type="button" class="remove-cuenta" onclick="removeCuenta(this)" disabled>
                                <i class="fas fa-times"></i>
                            </button>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="required-field">Cuenta de Correo</label>
                                    <input type="text" name="cuentas_asociadas[0][cuenta]" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="required-field">Contraseña del Correo</label>
                                    <input type="text" name="cuentas_asociadas[0][contracorreo]" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Links de la PC (AnyDesk, etc.)</label>
                                    <input type="text" name="cuentas_asociadas[0][links_pc]">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-section">
                <h2><i class="fas fa-mobile-alt"></i> Dispositivo Móvil</h2>
                <div class="toggle-section">
                    <input type="checkbox" id="tiene-celular" class="toggle-checkbox" 
                           <?php echo $id_celular_actual ? 'checked' : ''; ?>>
                    <label for="tiene-celular" class="toggle-label"></label>
                    <span class="toggle-text">Asignar dispositivo móvil</span>
                </div>
                
                <div id="celular-section" style="<?php echo $id_celular_actual ? '' : 'display: none;'; ?>">
                    <div class="form-group">
                        <label for="id_activo_cel">Seleccionar Celular</label>
                        <select id="id_activo_cel" name="id_activo_cel">
                            <option value="">-- No asignar celular --</option>
                            <?php foreach ($celulares_disponibles as $cel): ?>
                                <option value="<?php echo $cel['id']; ?>" 
                                    <?php echo ($cel['id'] == $id_celular_actual) ? 'selected' : ''; ?>
                                    data-ubicacion="<?php echo htmlspecialchars($cel['ubicacion']); ?>"
                                    data-plan="<?php echo htmlspecialchars($cel['plan_cel']); ?>"
                                    data-num="<?php echo htmlspecialchars($cel['num_cel']); ?>"
                                    data-cuenta="<?php echo htmlspecialchars($cel['cuenta_cel']); ?>"
                                    data-costo="<?php echo htmlspecialchars($cel['costo_compra']); ?>"
                                >
                                    <?php echo htmlspecialchars($cel['name'] . ' (' . $cel['marca'] . ' ' . $cel['modelo'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid info-display-grid">
                        <div class="form-group"><label>Ubicación</label><input type="text" id="cel-ubicacion" readonly></div>
                        <div class="form-group"><label>Número</label><input type="text" id="cel-num" readonly></div>
                        <div class="form-group"><label>Plan</label><input type="text" id="cel-plan" readonly></div>
                        <div class="form-group"><label>Cuenta</label><input type="text" id="cel-cuenta" readonly></div>
                        <div class="form-group"><label>Costo</label><input type="text" id="cel-costo" readonly></div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2><i class="fas fa-laptop"></i> Computadora</h2>
                <div class="toggle-section">
                    <input type="checkbox" id="tiene-pc" class="toggle-checkbox" 
                           <?php echo $id_pc_actual ? 'checked' : ''; ?>>
                    <label for="tiene-pc" class="toggle-label"></label>
                    <span class="toggle-text">Asignar computadora</span>
                </div>
                
                <div id="pc-section" style="<?php echo $id_pc_actual ? '' : 'display: none;'; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="id_activo_pc">Seleccionar Computadora</label>
                            <select id="id_activo_pc" name="id_activo_pc">
                                <option value="">-- No asignar computadora --</option>
                                <?php foreach ($pcs_disponibles as $pc): ?>
                                    <option value="<?php echo $pc['id']; ?>"
                                        <?php echo ($pc['id'] == $id_pc_actual) ? 'selected' : ''; ?>
                                        data-marca="<?php echo htmlspecialchars($pc['marca']); ?>"
                                        data-modelo="<?php echo htmlspecialchars($pc['modelo']); ?>"
                                        data-serial="<?php echo htmlspecialchars($pc['numero_serie']); ?>"
                                        data-costo="<?php echo htmlspecialchars($pc['costo_compra']); ?>"
                                    >
                                        <?php echo htmlspecialchars($pc['name'] . ' (S/N: ' . $pc['numero_serie'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid info-display-grid">
                         <div class="form-group"><label>Marca</label><input type="text" id="pc-marca" readonly></div>
                        <div class="form-group"><label>Modelo</label><input type="text" id="pc-modelo" readonly></div>
                        <div class="form-group"><label>Serial</label><input type="text" id="pc-serial" readonly></div>
                        <div class="form-group"><label>Costo</label><input type="text" id="pc-costo" readonly></div>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2><i class="fas fa-key"></i> Licencias</h2>
                <div class="checkbox-columns-container" style="display: flex; flex-wrap: wrap; gap: 20px;">
                    <?php 
                    $columnas = array_chunk($licencias_disponibles, 8);
                    foreach ($columnas as $columna): ?>
                        <div class="checkbox-column" style="flex: 1; min-width: 200px;">
                            <?php foreach ($columna as $licencia): ?>
                                <div class="checkbox-item">
                                    <label>
                                        <input type="checkbox" name="licencias[]" value="<?php echo $licencia['id_licencia']; ?>"
                                            <?php echo in_array($licencia['id_licencia'], $licencias_usuario_actual) ? 'checked' : ''; ?>>
                                        <?php echo htmlspecialchars($licencia['tipo_licencia']); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="general.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver a la lista</a>
                <button type="submit" class="btn-submit">Guardar Cambios</button>
            </div>
        </form>
        
        <?php if ($isAdmin): ?>
        <div class="add-license-section">
            <button onclick="toggleAddForm()" class="btn btn-submit">
                <i class="fas fa-plus-circle"></i> Añadir Nuevo Tipo de Licencia
            </button>
            <div id="addLicenseContainer" style="display:none;">
                <form method="POST" class="add-license-form">
                    <div class="new-license-input">
                        <input type="text" name="tipo_licencia" placeholder="Nombre del tipo de licencia" required>
                        <input type="date" name="fecha_renovacion" required>
                        <button type="submit" name="add_license" class="btn-add-license">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/autocomplete.js"></script>
    <script>
        // Configurar autocompletar para cargos
        setupAutocomplete({
            inputId: 'cargo',
            tabla: 'usuarios',
            columna: 'cargo',
            contenedorId: 'sugerencias-cargo'
        });

        // Función para actualizar los campos de información del celular
        document.getElementById('id_activo_cel').addEventListener('change', function() {
            const select = this;
            const selectedOption = select.options[select.selectedIndex];
            
            if (select.value === "") {
                document.getElementById('cel-ubicacion').value = '';
                document.getElementById('cel-num').value = '';
                document.getElementById('cel-plan').value = '';
                document.getElementById('cel-cuenta').value = '';
                document.getElementById('cel-costo').value = '';
            } else {
                document.getElementById('cel-ubicacion').value = selectedOption.getAttribute('data-ubicacion');
                document.getElementById('cel-num').value = selectedOption.getAttribute('data-num');
                document.getElementById('cel-plan').value = selectedOption.getAttribute('data-plan');
                document.getElementById('cel-cuenta').value = selectedOption.getAttribute('data-cuenta');
                document.getElementById('cel-costo').value = selectedOption.getAttribute('data-costo');
            }
        });

        // Función para actualizar los campos de información de la PC
        document.getElementById('id_activo_pc').addEventListener('change', function() {
            const select = this;
            const selectedOption = select.options[select.selectedIndex];

            if (select.value === "") {
                document.getElementById('pc-marca').value = '';
                document.getElementById('pc-modelo').value = '';
                document.getElementById('pc-serial').value = '';
                document.getElementById('pc-costo').value = '';
            } else {
                document.getElementById('pc-marca').value = selectedOption.getAttribute('data-marca');
                document.getElementById('pc-modelo').value = selectedOption.getAttribute('data-modelo');
                document.getElementById('pc-serial').value = selectedOption.getAttribute('data-serial');
                document.getElementById('pc-costo').value = selectedOption.getAttribute('data-costo');
            }
        });

        // Toggle para mostrar/ocultar sección de celular
        document.getElementById('tiene-celular').addEventListener('change', function() {
            const celularSection = document.getElementById('celular-section');
            celularSection.style.display = this.checked ? 'block' : 'none';
            if (!this.checked) {
                const selectCelular = document.getElementById('id_activo_cel');
                selectCelular.value = ''; 
                selectCelular.dispatchEvent(new Event('change'));
            }
        });

        // Toggle para mostrar/ocultar sección de PC
        document.getElementById('tiene-pc').addEventListener('change', function() {
            const pcSection = document.getElementById('pc-section');
            pcSection.style.display = this.checked ? 'block' : 'none';
            if (!this.checked) {
                const selectPc = document.getElementById('id_activo_pc');
                selectPc.value = '';
                selectPc.dispatchEvent(new Event('change'));
            }
        });

        // Gestión de cuentas dinámicas
        let cuentaCounter = <?php echo count($cuentas_asociadas) > 0 ? count($cuentas_asociadas) : 1; ?>;
        
        document.getElementById('add-cuenta-btn').addEventListener('click', function() {
            const container = document.getElementById('cuentas-container');
            const newCuenta = document.createElement('div');
            newCuenta.className = 'cuenta-container';
            newCuenta.innerHTML = `
                <button type="button" class="remove-cuenta" onclick="removeCuenta(this)">
                    <i class="fas fa-times"></i>
                </button>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label class="required-field">Cuenta de Correo</label>
                        <input type="text" name="cuentas_asociadas[${cuentaCounter}][cuenta]" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="required-field">Contraseña del Correo</label>
                        <input type="text" name="cuentas_asociadas[${cuentaCounter}][contracorreo]" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Links de la PC (AnyDesk, etc.)</label>
                        <input type="text" name="cuentas_asociadas[${cuentaCounter}][links_pc]">
                    </div>
                </div>
            `;
            container.appendChild(newCuenta);
            cuentaCounter++;
            
            updateRemoveButtons();
        });

        function removeCuenta(button) {
            const container = document.getElementById('cuentas-container');
            if (container.children.length > 1) {
                button.parentElement.remove();
                updateRemoveButtons();
            }
        }

        function updateRemoveButtons() {
            const containers = document.querySelectorAll('.cuenta-container');
            const removeButtons = document.querySelectorAll('.remove-cuenta');
            
            removeButtons.forEach(button => {
                button.disabled = containers.length <= 1;
            });
        }

        function toggleAddForm() {
            const container = document.getElementById('addLicenseContainer');
            container.style.display = container.style.display === 'none' ? 'block' : 'none';
        }

        // Disparar el evento 'change' al cargar la página para rellenar los datos de los activos seleccionados
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('id_activo_cel').dispatchEvent(new Event('change'));
            document.getElementById('id_activo_pc').dispatchEvent(new Event('change'));
            updateRemoveButtons();
        });
    </script>
</body>
</html>