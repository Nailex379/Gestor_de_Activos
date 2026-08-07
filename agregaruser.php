<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();
 
// Verifica si es admin1
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');

$cuentas_asociadas = [];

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
                header("Location: agregaruser.php?license_added=1");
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

// Procesar el formulario de usuario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_user'])) {
    // Recoger y sanitizar los datos del formulario
    $nombre = trim($_POST['nombre']);
    $cedula = trim($_POST['cedula']);
    $cargo = trim($_POST['cargo']);
    $licencias = isset($_POST['licencias']) ? $_POST['licencias'] : [];
    
    $id_activo_cel = isset($_POST['id_activo_cel']) ? trim($_POST['id_activo_cel']) : null;
    $id_activo_pc = isset($_POST['id_activo_pc']) ? trim($_POST['id_activo_pc']) : null;

    // Procesar cuentas asociadas
    $cuentas_asociadas = [];
    if (isset($_POST['cuentas_asociadas']) && is_array($_POST['cuentas_asociadas'])) {
        foreach ($_POST['cuentas_asociadas'] as $cuenta_data) {
            if (!empty($cuenta_data['cuenta']) && !empty($cuenta_data['contracorreo'])) {
                $links_pc = !empty($cuenta_data['links_pc']) ? trim($cuenta_data['links_pc']) : null;
                // Si links_pc está vacío, establecerlo como NULL en lugar de 'N/A'
                if ($links_pc === '' || $links_pc === 'N/A') {
                    $links_pc = null;
                }
                
                $cuentas_asociadas[] = [
                    'cuenta' => trim($cuenta_data['cuenta']),
                    'contracorreo' => trim($cuenta_data['contracorreo']),
                    'links_pc' => $links_pc
                ];
            }
        }
    }
    // Validar campos obligatorios
    $errors = [];
    if (empty($nombre)) $errors[] = "El nombre es obligatorio";
    if (empty($cedula)) $errors[] = "La cédula es obligatoria";
    if (empty($cargo)) $errors[] = "El cargo es obligatorio";
    if (empty($cuentas_asociadas)) $errors[] = "Debe agregar al menos una cuenta";

    // Verificar duplicados solo si no hay otros errores
    if (empty($errors)) {
        // Verificar si ya existe un usuario con la misma cédula
        $stmt_check = $conn->prepare("SELECT nombre, cedula FROM usuarios WHERE cedula = ?");
        $stmt_check->bind_param("s", $cedula);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            // Obtener detalles del usuario existente
            $stmt_check->bind_result($nombre_existente, $cedula_existente);
            $stmt_check->fetch();
            
            $errors[] = "Ya existe un usuario con la misma cédula ($cedula): " . 
                        htmlspecialchars($nombre_existente) . ". Por favor verifica.";
        }
        $stmt_check->close();
        
        // Verificar si las cuentas ya existen (excepto para valores 'N/A')
        foreach ($cuentas_asociadas as $cuenta) {
            if ($cuenta['cuenta'] !== 'N/A') {
                $stmt_check_cuenta = $conn->prepare("SELECT cuenta FROM cuentas_asociadas WHERE cuenta = ?");
                $stmt_check_cuenta->bind_param("s", $cuenta['cuenta']);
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
    }

    if (empty($errors)) {
        // Insertar solo los datos del usuario en la tabla usuarios
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, cedula, cargo) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nombre, $cedula, $cargo);

        if ($stmt->execute()) {
            $id_usuario = $stmt->insert_id;
            
            // Insertar cuentas asociadas
            foreach ($cuentas_asociadas as $cuenta) {
                $stmt_cuenta = $conn->prepare("INSERT INTO cuentas_asociadas (usuario_id, cuenta, contracorreo, links_pc) VALUES (?, ?, ?, ?)");
                
                // Si links_pc es null, usar una cadena vacía o 'N/A'
                $links_pc_value = ($cuenta['links_pc'] === null) ? 'N/A' : $cuenta['links_pc'];
                
                $stmt_cuenta->bind_param("isss", $id_usuario, $cuenta['cuenta'], $cuenta['contracorreo'], $links_pc_value);
                $stmt_cuenta->execute();
                $stmt_cuenta->close();
            }
            
            // Insertar licencias si hay alguna seleccionada
            if (!empty($licencias)) {
                foreach ($licencias as $id_licencia) {
                    $stmt_lic = $conn->prepare("INSERT INTO usuario_licencias (id_usuario, id_licencia) VALUES (?, ?)");
                    $stmt_lic->bind_param("ii", $id_usuario, $id_licencia);
                    $stmt_lic->execute();
                    $stmt_lic->close();
                }
            }
             
            // Actualizar el activo (celular) si se seleccionó uno
            if (!empty($id_activo_cel)) {
                $stmt_update_activo = $conn->prepare("UPDATE activos SET asignado_a = ? WHERE id = ?");
                $stmt_update_activo->bind_param("si", $nombre, $id_activo_cel);
                $stmt_update_activo->execute();
                $stmt_update_activo->close();
            }

            // Actualizar el activo (PC) si se seleccionó una
            if (!empty($id_activo_pc)) {
                $stmt_update_activo_pc = $conn->prepare("UPDATE activos SET asignado_a = ? WHERE id = ?");
                $stmt_update_activo_pc->bind_param("si", $nombre, $id_activo_pc);
                $stmt_update_activo_pc->execute();
                $stmt_update_activo_pc->close();
            }
            
            $success = "Usuario agregado y activos asignados correctamente.";
            
        } else {
            $errors[] = "Error al agregar usuario: " . $conn->error;
        }
        $stmt->close();
    }

}// fin del POST

// Obtener tipos de licencia para el select
$licencias_disponibles = [];
$result = $conn->query("SELECT id_licencia, tipo_licencia FROM tipos_licencia ORDER BY tipo_licencia");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $licencias_disponibles[] = $row;
    }
    $result->free();
}

// Obtener celulares no asignados con todos sus detalles
$celulares_disponibles = [];
$sql_cel = "SELECT id, name, marca, modelo, numero_serie, ubicacion, plan_cel, num_cel, cuenta_cel, costo_compra 
            FROM activos 
            WHERE tipo = 'Celular' AND asignado_a = 'Sin Asignar' 
            ORDER BY name";
$result_cel = $conn->query($sql_cel);
if ($result_cel) {
    while ($row = $result_cel->fetch_assoc()) {
        $celulares_disponibles[] = $row;
    }
    $result_cel->free();
}

// Obtener PCs no asignadas con todos sus detalles
$pcs_disponibles = [];
$sql_pc = "SELECT id, name, marca, modelo, numero_serie, costo_compra 
           FROM activos 
           WHERE tipo IN ('Laptop', 'Desktop') AND asignado_a = 'Sin Asignar' 
           ORDER BY name";
$result_pc = $conn->query($sql_pc);
if ($result_pc) {
    while ($row = $result_pc->fetch_assoc()) {
        $pcs_disponibles[] = $row;
    }
    $result_pc->free();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Usuario - Cuentas y Licencias</title>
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
            align-content: center;
            background: #ff4757;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 14px;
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
        <h1><i class="fas fa-user-plus"></i> Agregar Nuevo Usuario</h1>
        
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
            <div class="success-message">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['license_added'])): ?>
            <div class="success-message">
                Licencia agregada con éxito!
            </div>
        <?php endif; ?>
        
        <!-- Formulario principal para usuarios -->
        <form method="POST" action="agregaruser.php" id="user-form">
            <input type="hidden" name="submit_user" value="1">
            
            <!-- Sección de Información Básica -->
            <div class="form-section">
                <h2><i class="fas fa-id-card"></i> Información Básica</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre" class="required-field">Nombre Completo</label>
                        <input type="text" id="nombre" name="nombre" required 
                               value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="cedula" class="required-field">Cédula</label>
                        <input type="text" id="cedula" name="cedula" required 
                               value="<?php echo isset($_POST['cedula']) ? htmlspecialchars($_POST['cedula']) : ''; ?>">
                    </div>
                    
                    <div class="form-group" style="position: relative;">
                        <label for="cargo" class="required-field">Cargo</label>
                        <input type="text" id="cargo" name="cargo" required 
                               value="<?php echo isset($_POST['cargo']) ? htmlspecialchars($_POST['cargo']) : ''; ?>">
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
                    <!-- Cuenta inicial -->
                    <div class="cuenta-container">
                        <button type="button" class="remove-cuenta" onclick="removeCuenta(this)" <?php echo (is_countable($cuentas_asociadas) && count($cuentas_asociadas) <= 1) ? 'disabled' : ''; ?>>    
                            <i class="fas fa-times"></i>
                        </button>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="required-field">Cuenta de Correo</label>
                                <input type="text" name="cuentas_asociadas[0][cuenta]" required 
                                       value="<?php echo isset($_POST['cuentas_asociadas'][0]['cuenta']) ? htmlspecialchars($_POST['cuentas_asociadas'][0]['cuenta']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="required-field">Contraseña del Correo</label>
                                <input type="text" name="cuentas_asociadas[0][contracorreo]" required 
                                       value="<?php echo isset($_POST['cuentas_asociadas'][0]['contracorreo']) ? htmlspecialchars($_POST['cuentas_asociadas'][0]['contracorreo']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>Links de la PC (Opcional)</label>
                                <input type="text" name="cuentas_asociadas[0][links_pc]" 
                                       value="<?php echo isset($_POST['cuentas_asociadas'][0]['links_pc']) ? htmlspecialchars($_POST['cuentas_asociadas'][0]['links_pc']) : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cuentas adicionales si hay error en el formulario -->
                    <?php if (isset($_POST['cuentas_asociadas']) && count($_POST['cuentas_asociadas']) > 1): ?>
                        <?php for ($i = 1; $i < count($_POST['cuentas_asociadas']); $i++): ?>
                            <?php if (!empty($_POST['cuentas_asociadas'][$i]['cuenta']) || !empty($_POST['cuentas_asociadas'][$i]['contracorreo'])): ?>
                                <div class="cuenta-container">
                                    <button type="button" class="remove-cuenta" onclick="removeCuenta(this)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label class="required-field">Cuenta de Correo</label>
                                            <input type="text" name="cuentas_asociadas[<?php echo $i; ?>][cuenta]" required 
                                                   value="<?php echo htmlspecialchars($_POST['cuentas_asociadas'][$i]['cuenta']); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="required-field">Contraseña del Correo</label>
                                            <input type="text" name="cuentas_asociadas[<?php echo $i; ?>][contracorreo]" required 
                                                   value="<?php echo htmlspecialchars($_POST['cuentas_asociadas'][$i]['contracorreo']); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Links de la PC (Opcional)</label>
                                            <input type="text" name="cuentas_asociadas[<?php echo $i; ?>][links_pc]" 
                                                   value="<?php echo htmlspecialchars($_POST['cuentas_asociadas'][$i]['links_pc']); ?>">
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endfor; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- seccion dispositivos moviles -->
            <div class="form-section">
                <h2><i class="fas fa-mobile-alt"></i> Dispositivo Móvil</h2>
                
                <div class="toggle-section">
                    <input type="checkbox" id="tiene-celular" class="toggle-checkbox" 
                           <?php echo (isset($_POST['id_activo_cel']) && !empty($_POST['id_activo_cel']) ? 'checked' : ''); ?>>
                    <label for="tiene-celular" class="toggle-label"></label>
                    <span class="toggle-text">Asignar dispositivo móvil</span>
                </div>
                
                <div id="celular-section" style="<?php echo (isset($_POST['id_activo_cel']) && !empty($_POST['id_activo_cel']) ? '' : 'display: none;'); ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="id_activo_cel">Seleccionar Celular</label>
                            <select id="id_activo_cel" name="id_activo_cel">
                                <option value="">-- No asignar celular --</option>
                                <?php foreach ($celulares_disponibles as $cel): ?>
                                    <option value="<?php echo $cel['id']; ?>" 
                                        <?php echo (isset($_POST['id_activo_cel']) && $_POST['id_activo_cel'] == $cel['id'] ? 'selected' : ''); ?>
                                        data-ubicacion="<?php echo htmlspecialchars($cel['ubicacion']); ?>"
                                        data-plan="<?php echo htmlspecialchars($cel['plan_cel']); ?>"
                                        data-num="<?php echo htmlspecialchars($cel['num_cel']); ?>"
                                        data-cuenta="<?php echo htmlspecialchars($cel['cuenta_cel']); ?>"
                                        data-costo="<?php echo htmlspecialchars($cel['costo_compra']); ?>"
                                    >
                                        <?php echo htmlspecialchars($cel['name'] . ' (' . $cel['marca'] . ' ' . $cel['modelo'] . ' - ' . $cel['numero_serie'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid info-display-grid">
                         <div class="form-group">
                            <label>Ubicación</label>
                            <input type="text" id="cel-ubicacion" readonly>
                        </div>
                        <div class="form-group">
                            <label>Número de Celular</label>
                            <input type="text" id="cel-num" readonly>
                        </div>
                         <div class="form-group">
                            <label>Plan</label>
                            <input type="text" id="cel-plan" readonly>
                        </div>
                        <div class="form-group">
                            <label>Cuenta Asociada</label>
                            <input type="text" id="cel-cuenta" readonly>
                        </div>
                        <div class="form-group">
                            <label>Costo de Compra</label>
                            <input type="text" id="cel-costo" readonly>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Computadora -->
            <div class="form-section">
                <h2><i class="fas fa-laptop"></i> Computadora</h2>
                
                <div class="toggle-section">
                    <input type="checkbox" id="tiene-pc" class="toggle-checkbox" 
                           <?php echo (isset($_POST['id_activo_pc']) && !empty($_POST['id_activo_pc']) ? 'checked' : ''); ?>>
                    <label for="tiene-pc" class="toggle-label"></label>
                    <span class="toggle-text">Asignar computadora</span>
                </div>
                
                <div id="pc-section" style="<?php echo (isset($_POST['id_activo_pc']) && !empty($_POST['id_activo_pc']) ? '' : 'display: none;'); ?>">
                    <div class="form-grid">
                         <div class="form-group">
                            <label for="id_activo_pc">Seleccionar Computadora</label>
                            <select id="id_activo_pc" name="id_activo_pc">
                                <option value="">-- No asignar computadora --</option>
                                <?php foreach ($pcs_disponibles as $pc): ?>
                                    <option value="<?php echo $pc['id']; ?>"
                                        <?php echo (isset($_POST['id_activo_pc']) && $_POST['id_activo_pc'] == $pc['id'] ? 'selected' : ''); ?>
                                        data-marca="<?php echo htmlspecialchars($pc['marca']); ?>"
                                        data-modelo="<?php echo htmlspecialchars($pc['modelo']); ?>"
                                        data-serial="<?php echo htmlspecialchars($pc['numero_serie']); ?>"
                                        data-costo="<?php echo htmlspecialchars($pc['costo_compra']); ?>">
                                        <?php echo htmlspecialchars($pc['name'] . ' (' . $pc['marca'] . ' ' . $pc['modelo'] . ' - S/N: ' . $pc['numero_serie'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                     <div class="form-grid info-display-grid">
                        <div class="form-group">
                            <label>Marca</label>
                            <input type="text" id="pc-marca" readonly>
                        </div>
                        <div class="form-group">
                            <label>Modelo</label>
                            <input type="text" id="pc-modelo" readonly>
                        </div>
                        <div class="form-group">
                            <label>Número de Serie</label>
                            <input type="text" id="pc-serial" readonly>
                        </div>
                        <div class="form-group">
                            <label>Costo de Compra</label>
                            <input type="text" id="pc-costo" readonly>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Licencias -->
            <div class="form-section">
                <h2><i class="fas fa-key"></i> Licencias</h2>
                <?php if (!empty($licencias_disponibles)): ?>
                    <div class="checkbox-columns-container" style="display: flex; flex-wrap: wrap; gap: 20px;">
                        <?php 
                        // Dividir el array en chunks de máximo 8 elementos
                        $columnas = array_chunk($licencias_disponibles, 8);
                        foreach ($columnas as $columna): ?>
                            <div class="checkbox-column" style="flex: 1; min-width: 200px;">
                                <?php foreach ($columna as $licencia): ?>
                                    <div class="checkbox-item">
                                        <label>
                                            <input type="checkbox" name="licencias[]" value="<?php echo $licencia['id_licencia']; ?>"
                                                <?php echo (isset($_POST['licencias']) && in_array($licencia['id_licencia'], $_POST['licencias']) ? 'checked' : ''); ?>>
                                                <?php echo htmlspecialchars($licencia['tipo_licencia']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No hay licencias disponibles</p>
                <?php endif; ?>
            </div>
            
            <!-- Botones de acción -->
            <div class="form-actions">
                <a href="general.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver a la lista</a>
                <a href="index.php" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-submit">Guardar Usuario</button>
            </div>
        </form>
        
        <!-- Formulario separado solo para licencias -->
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

        // Disparar el evento 'change' al cargar la página si ya hay algo seleccionado
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('id_activo_cel').dispatchEvent(new Event('change'));
            document.getElementById('id_activo_pc').dispatchEvent(new Event('change'));
            // Actualizar botones de eliminar cuenta
            updateRemoveButtons();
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

        // Función para mostrar/ocultar el formulario de añadir licencia
        function toggleAddForm() {
            const container = document.getElementById('addLicenseContainer');
            container.style.display = container.style.display === 'none' ? 'block' : 'none';
        }

        let cuentaCounter = <?php echo isset($_POST['cuentas_asociadas']) ? count($_POST['cuentas_asociadas']) : 1; ?>;
        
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
    </script>
</body>
</html>