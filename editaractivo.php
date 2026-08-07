<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: activos.php"); // Corregido a activos.php
    exit();
}

$currentDesperfectos = []; // Array para almacenar los desperfectos actuales del activo
$desperfectosQuery = $conn->prepare("SELECT id_desper FROM activos_desperfectos WHERE id_activo = ?");
$desperfectosQuery->bind_param("i", $_GET['id']);
$desperfectosQuery->execute();
$desperfectosResult = $desperfectosQuery->get_result();
while ($row = $desperfectosResult->fetch_assoc()) {
    $currentDesperfectos[] = $row['id_desper'];
}


$id_activo = $_GET['id'];

// Obtener activo actual
$stmt = $conn->prepare("SELECT * FROM activos WHERE id = ?");
$stmt->bind_param("i", $id_activo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: activos.php"); // Corregido a activos.php
    exit();
}

$activo = $result->fetch_assoc();
$stmt->close();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_activo'])) {
    $tipo = trim($_POST['tipo']);
    $name = trim($_POST['name']);
    $marca = trim($_POST['marca']);
    $modelo = trim($_POST['modelo']);
    $numero_serie = trim($_POST['numero_serie']);
    $fecha_compra = trim($_POST['fecha_compra']);
    $fecha_mantenimiento = trim($_POST['fecha_mantenimiento']);
    $costo_compra = trim($_POST['costo_compra']);
    $status = trim($_POST['status']);
    $asignado_a = trim($_POST['asignado_a']);
    $ubicacion = trim($_POST['ubicacion']);
    $notas = trim($_POST['notas']);
    $cantidad = trim($_POST['cantidad']);
   
    if (empty($asignado_a)) {
        $asignado_a = 'Sin Asignar';
    }
    $plan_cel = '';
    $num_cel = '';
    $cuenta_cel = '';
    $desperfectos = isset($_POST['desperfectos']) ? $_POST['desperfectos'] : [];

    if ($tipo === 'Celular') {
        $plan_cel = trim($_POST['plan_cel']);
        $num_cel = trim($_POST['num_cel']);
        $cuenta_cel = trim($_POST['cuenta_cel']);
    }

    $errors = [];
    if (empty($tipo)) $errors[] = "El tipo de activo es obligatorio";
    if (empty($name)) $errors[] = "El nombre del activo es obligatorio";
    if (empty($numero_serie)) $errors[] = "El número de serie es obligatorio";

    // Validar duplicidad de número de serie
    $check_stmt = $conn->prepare("SELECT id FROM activos WHERE numero_serie = ? AND id != ?");
    $check_stmt->bind_param("si", $numero_serie, $id_activo);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows > 0) {
        $errors[] = "El número de serie ya está registrado en otro activo.";
    }
    $check_stmt->close();

    if (empty($errors)) {
        $sql = "UPDATE activos SET 
                    tipo = ?, name = ?, marca = ?, modelo = ?, numero_serie = ?, 
                    fecha_compra = ?, fecha_mantenimiento = ?, costo_compra = ?, status = ?, asignado_a = ?, 
                    ubicacion = ?, notas = ?, cantidad = ?,
                    plan_cel = ?, num_cel = ?, cuenta_cel = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssddssssisssi", 
            $tipo, $name, $marca, $modelo, $numero_serie, 
            $fecha_compra, $fecha_mantenimiento, $costo_compra, $status, $asignado_a, 
            $ubicacion, $notas, $cantidad,
            $plan_cel, $num_cel, $cuenta_cel,
            $id_activo
        );

        if ($stmt->execute()) {
            $success = "Activo actualizado correctamente";
            // Volver a cargar los datos actualizados del activo
            $stmt_reload = $conn->prepare("SELECT * FROM activos WHERE id = ?");
            $stmt_reload->bind_param("i", $id_activo);
            $stmt_reload->execute();
            $activo = $stmt_reload->get_result()->fetch_assoc();
            $stmt_reload->close();

                            
            // Eliminar los desperfectos actuales
                $del_stmt = $conn->prepare("DELETE FROM activos_desperfectos WHERE id_activo = ?");
                $del_stmt->bind_param("i", $id_activo);
                $del_stmt->execute();
                $del_stmt->close();

            // Actualizar desperfectos
            if (!empty($desperfectos)) {
                // Insertar los nuevos desperfectos
                foreach ($desperfectos as $desperfecto_id) {
                    $ins_stmt = $conn->prepare("INSERT INTO activos_desperfectos (id_activo, id_desper) VALUES (?, ?)");
                    $ins_stmt->bind_param("ii", $id_activo, $desperfecto_id);
                    $ins_stmt->execute();
                    $ins_stmt->close();
                }
            }

        } else {
            $errors[] = "Error al actualizar activo: " . $conn->error;
        }
        



        // Borrar archivos seleccionados
        if (isset($_POST['delete_files'])) {
            foreach ($_POST['delete_files'] as $fileId) {
                $stmtDel = $conn->prepare("SELECT ruta_archivo FROM activos_archivos WHERE id = ? AND activo_id = ?");
                $stmtDel->bind_param("ii", $fileId, $id_activo);
                $stmtDel->execute();
                $res = $stmtDel->get_result();
                if ($res->num_rows > 0) {
                    $archivo = $res->fetch_assoc();
                    if (file_exists($archivo['ruta_archivo'])) {
                        unlink($archivo['ruta_archivo']);
                    }
                }
                $del = $conn->prepare("DELETE FROM activos_archivos WHERE id = ? AND activo_id = ?");
                $del->bind_param("ii", $fileId, $id_activo);
                $del->execute();
            }
        }

        // Procesar archivos subidos
    if (isset($_FILES['archivos']) && !empty($_FILES['archivos']['name'][0])) {
    $uploadDir = 'assets/images/activos_img_pdf/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedMimeTypes = [
        'image/jpeg', 'image/png', 'application/pdf',
        'application/x-pdf', 'application/acrobat',
        'applications/vnd.pdf', 'text/pdf', 'text/x-pdf'
    ];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'gif'];

    // Obtener archivos válidos del input
    $files = $_FILES['archivos'];
    $validUploadedFiles = [];

    for ($i = 0; $i < count($files['name']); $i++) {
        if (!empty($files['name'][$i]) && $files['error'][$i] === UPLOAD_ERR_OK) {
            $validUploadedFiles[] = [
                'name' => $files['name'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'type' => $files['type'][$i]
            ];
        }
    }

    // Ver cuántos archivos ya existen
    $query = $conn->prepare("SELECT COUNT(*) as total FROM activos_archivos WHERE activo_id = ?");
    $query->bind_param("i", $id_activo);
    $query->execute();
    $res = $query->get_result()->fetch_assoc();
    $archivosExistentes = (int) $res['total'];
    $query->close();

    // Archivos marcados para eliminar
    $archivosAEliminar = isset($_POST['delete_files']) ? count($_POST['delete_files']) : 0;

    $archivosRestantes = $archivosExistentes - $archivosAEliminar;
    $espacioDisponible = 3 - $archivosRestantes;

    if (count($validUploadedFiles) > $espacioDisponible) {
        $errors[] = "Solo puedes subir hasta $espacioDisponible archivo(s) adicionales.";
    } else {
        // Generar un ID único para esta subida
        $uniqueId = uniqid();
        
        foreach ($validUploadedFiles as $index => $file) {
            $fileName = basename($file['name']);
            $fileTmp = $file['tmp_name'];
            $fileType = mime_content_type($fileTmp);
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $isValidMime = in_array($fileType, $allowedMimeTypes);
            $isValidExtension = in_array($fileExtension, $allowedExtensions);

            if (!$isValidMime || !$isValidExtension) {
                $errors[] = "El archivo {$fileName} tiene un formato no permitido.";
                continue;
            }

            $fechaSubida = date('Y-m-d_H-i-s');
            // Agregar uniqueId y índice para hacer el nombre único
            $newFileName = "Archivo_(ID-{$id_activo})_{$uniqueId}_" . ($index + 1) . "_{$fechaSubida}.{$fileExtension}";
            $filePath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmp, $filePath)) {
                $stmtFile = $conn->prepare("INSERT INTO activos_archivos (activo_id, nombre_archivo, ruta_archivo, tipo) VALUES (?, ?, ?, ?)");
                $stmtFile->bind_param("isss", $id_activo, $fileName, $filePath, $fileType);
                $stmtFile->execute();
                $stmtFile->close();
            } else {
                $errors[] = "No se pudo guardar el archivo {$fileName}.";
            }
        }
    }
}

        $stmt->close();
    }
}

// Cargar archivos existentes (movido aquí para que se actualice después de un POST)
$archivosQuery = $conn->prepare("SELECT id, nombre_archivo, ruta_archivo FROM activos_archivos WHERE activo_id = ?");
$archivosQuery->bind_param("i", $id_activo);
$archivosQuery->execute();
$archivosResult = $archivosQuery->get_result();
$archivos = $archivosResult->fetch_all(MYSQLI_ASSOC);
$archivosQuery->close();

//obtener lista de desperfectos para el select
$lista_desperfectos = [];
$result = $conn->query("SELECT id_desp, tipo_desp FROM desperfectos ORDER BY id_desp asc");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $lista_desperfectos[] = $row;
    }
    $result->free();
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Activo - Inventario</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="form-container">
        <h1><i class="fas fa-edit"></i> Editar Activo</h1>
        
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
        
        <!-- Formulario principal para editar activo -->
        <form method="POST" action="editaractivo.php?id=<?php echo $id_activo; ?>" id="activo-form" enctype="multipart/form-data">
            <input type="hidden" name="submit_activo" value="1">
            
            <!-- Sección de Información Básica -->
            <div class="form-section">
                <h2><i class="fas fa-info-circle"></i> Información Básica</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="tipo" class="required-field">Tipo de Activo</label>
                        <select id="tipo" name="tipo" required>
                            <option value="">Seleccione un tipo</option>
                            <option value="Laptop" <?php echo ($activo['tipo'] === 'Laptop' ? 'selected' : ''); ?>>Laptop</option>
                            <option value="Desktop" <?php echo ($activo['tipo'] === 'Desktop' ? 'selected' : ''); ?>>Desktop</option>
                            <option value="Celular" <?php echo ($activo['tipo'] === 'Celular' ? 'selected' : ''); ?>>Celular</option>
                            <option value="Servidor" <?php echo ($activo['tipo'] === 'Servidor' ? 'selected' : ''); ?>>Servidor</option>
                            <option value="Impresora" <?php echo ($activo['tipo'] === 'Impresora' ? 'selected' : ''); ?>>Impresora</option>
                            <option value="Dispositivo de Red" <?php echo ($activo['tipo'] === 'Dispositivo de Red' ? 'selected' : ''); ?>>Dispositivo de Red</option>
                            <option value="Monitor" <?php echo ($activo['tipo'] === 'Monitor' ? 'selected' : ''); ?>>Monitor</option>
                            <option value="Periférico" <?php echo ($activo['tipo'] === 'Periférico' ? 'selected' : ''); ?>>Periférico</option>
                            <option value="Almacenamiento" <?php echo ($activo['tipo'] === 'Almacenamiento' ? 'selected' : ''); ?>>Almacenamiento</option>
                            <option value="Otro" <?php echo ($activo['tipo'] === 'Otro' ? 'selected' : ''); ?>>Otro</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="name" class="required-field">Nombre del Activo</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($activo['name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="numero_serie" class="required-field">Número de Serie</label>
                        <input type="text" id="numero_serie" name="numero_serie" required 
                               value="<?php echo htmlspecialchars($activo['numero_serie']); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Sección de Detalles del Activo -->
            <div class="form-section">
                <?php if ($activo['tipo'] === 'Celular') {echo"<h2><i class='fas fa-search'></i> Detalles del Celular</h2>";} 
                else {echo"<h2><i class='fas fa-search'></i> Detalles del Activo</h2>";} ?>
                
                <div class="form-grid">
                    <div class="form-group" style="position: relative;">
                        <label for="marca">Marca</label>
                        <input type="text" id="marca" name="marca" 
                               value="<?php echo htmlspecialchars($activo['marca']); ?>">
                               <div id="sugerencias-marca" class="autocomplete-box"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="modelo">Modelo</label>
                        <input type="text" id="modelo" name="modelo" 
                               value="<?php echo htmlspecialchars($activo['modelo']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_compra">Fecha de Compra</label>
                        <input type="date" id="fecha_compra" name="fecha_compra" 
                               value="<?php echo htmlspecialchars($activo['fecha_compra']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="costo_compra">Costo de Compra</label>
                        <input type="number" step="0.01" id="costo_compra" name="costo_compra" 
                               value="<?php echo htmlspecialchars($activo['costo_compra']); ?>">
                    </div>
                    <!-- agregar campo para cantidad -->
                    <div class="form-group">
                        <label for="cantidad">Cantidad</label>
                        <input type="number" id="cantidad" name="cantidad" min="1" 
                               value="<?php echo htmlspecialchars($activo['cantidad']); ?>">
                    </div>
                    <!-- Campos específicos para Celular -->
                    <?php if ($activo['tipo'] === 'Celular'): ?>
                        <div class="form-group">
                            <label for="num_cel">Número de Teléfono</label>
                            <input type="text" id="num_cel" name="num_cel" 
                                   value="<?php echo htmlspecialchars($activo['num_cel']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="plan_cel">Plan Contratado</label>
                            <input type="text" id="plan_cel" name="plan_cel" 
                                   value="<?php echo htmlspecialchars($activo['plan_cel']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="cuenta_cel">Cuenta Asociada</label>
                            <input type="text" id="cuenta_cel" name="cuenta_cel" 
                                   value="<?php echo htmlspecialchars($activo['cuenta_cel']); ?>">
                        </div>
                    <?php endif; ?>

            </div>
            
            <!-- Sección de Estado y Ubicación -->
            <div class="form-section">
                <h2><i class="fas fa-map-marker-alt"></i> Estado y Ubicación</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="status">Estado</label>
                        <select id="status" name="status">
                            <option value="Activo" <?php echo ($activo['status'] === 'Activo' ? 'selected' : ''); ?>>Activo</option>
                            <option value="En Mantenimiento" <?php echo ($activo['status'] === 'En Mantenimiento' ? 'selected' : ''); ?>>En Mantenimiento</option>
                            <option value="Retirado" <?php echo ($activo['status'] === 'Retirado' ? 'selected' : ''); ?>>Retirado</option>
                            <option value="Mtto Pendiente" <?php echo ($activo['status'] === 'Mtto Pendiente' ? 'selected' : ''); ?>>Mantenimiento Pendiente</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="asignado_a">Asignado a</label>
                        <input type="text" id="asignado_a" name="asignado_a" 
                               value="<?php echo htmlspecialchars($activo['asignado_a']); ?>">
                    </div>
                    
                    <div class="form-group" style="position: relative;">
                        <label for="ubicacion">Ubicación</label>
                        <input type="text" id="ubicacion" name="ubicacion" 
                               value="<?php echo htmlspecialchars($activo['ubicacion']); ?>">
                        <div id="sugerencias-ubicacion" class="autocomplete-box"></div>
                    </div>


                    <div class="form-group"id="mantenimiento-field1">
                        <label for="fecha_mantenimiento">fecha de mantenimiento</label>
                        <input type="text" id="fecha_mantenimiento" name="fecha_mantenimiento" 
                               value="<?php echo htmlspecialchars($activo['fecha_mantenimiento']); ?>">
                    </div>
                    <!-- id="mantenimiento-field2"  para los desperfectos que tenga-->                                     
                </div>
                 <!-- mostrar desperfectos solo si el tipo de activo es laptop o desktop-->
                <?php if (in_array($activo['tipo'], ['Laptop', 'Desktop'])): ?>                 
                <div class="form-section" id="mantenimiento-field2">
                        <h2><i class="fas fa-tools"></i> Desperfecto</h2>
                            <?php if (!empty($lista_desperfectos)): ?>
                                <div class="checkbox-columns-container" style="display: flex; flex-wrap: wrap; gap: 20px;">
                                    <?php 
                                    // Dividir el array en chunks de máximo 7 elementos
                                    $columnas = array_chunk($lista_desperfectos, 7);
                                    foreach ($columnas as $columna): ?>
                                        <div class="checkbox-column" style="flex: 1;min-width: 200px;">
                                            <?php foreach ($columna as $desperfecto): ?>
                                                <div class="checkbox-item">
                                                    <label>
                                                        <input type="checkbox" name="desperfectos[]" value="<?php echo $desperfecto['id_desp']; ?>"
                                                        <?php echo in_array($desperfecto['id_desp'], $currentDesperfectos) ? 'checked' : ''; ?>>
                                                        <?php echo htmlspecialchars($desperfecto['tipo_desp']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p>No hay desperfectos seleccionados tabla.</p> 
                            <?php endif; ?> 
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sección de Notas -->
            <div class="form-section">
                <h2><i class="fas fa-sticky-note"></i> Notas</h2>
                <div class="form-group">
                    <textarea id="notas" name="notas" rows="4"><?php echo htmlspecialchars($activo['notas']); ?></textarea>
                </div>
            </div>

        <!-- Archivos adjuntos -->
        <!-- Campo para subir archivos (máximo 3) -->
        <div class="form-section">
            <h2><i class="fas fa-file-upload"></i> Archivos Adjuntos (máximo 3)</h2>
            
            <!-- Archivos existentes -->
            <?php if (!empty($archivos)): ?>
                <div class="existing-files">
                    <h4><i class="fas fa-file-alt"></i> Archivos existentes:</h4>
                    <?php foreach ($archivos as $archivo): ?>
                        <div class="file-preview-item">
                            <?php
                                $ruta = htmlspecialchars($archivo['ruta_archivo']);
                                $nombre = htmlspecialchars($archivo['nombre_archivo']);
                                $ext = pathinfo($nombre, PATHINFO_EXTENSION);
                            ?>
                            
                            <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                <div class="file-thumbnail">
                                    <a href="<?php echo $ruta; ?>" target="_blank">
                                    <img src="<?php echo $ruta; ?>" alt="<?php echo $nombre; ?>">
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="file-thumbnail">
                                    <i class="fas fa-file-pdf"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="file-info">
                                <span><?php echo (strlen($nombre) > 15) ? substr($nombre, 0, 15).'...' : $nombre; ?></span>
                                <label class="remove-file">
                                    <input type="checkbox" name="delete_files[]" value="<?php echo $archivo['id']; ?>">
                                    <i class="fas fa-trash-alt"></i>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

     <!-- BOTON ELIMINAR ARCHIVO SELECCIONADO -->
     <div id="deleteSelectedContainer" style="display:none; margin: 15px 0;">
        <button type="button" id="btnDeleteSelected" class="btn-borrar">
             <i class="fas fa-trash-alt"></i> Eliminar seleccionados
        </button>
    </div>
    <!-- Nuevos archivos -->
    <div class="form-group" id="archivo-group">
        <input type="file" name="archivos[]" id="archivos" accept=".jpg,.jpeg,.png,.pdf,.gif" multiple>
        <p style="font-size: 0.9em;">Formatos aceptados: JPG, PNG, PDF<br>
        <span id="file-counter">Archivos permitidos: 3</span></p>
    </div>

    <div class="form-section no-border-bottom" id="archivos-subidos" style="margin-top: 10px;">
        <h4><i class="fas fa-file-alt"></i> Archivos seleccionados:</h4>
        <div id="archivos-preview"></div>
    </div>

        <!-- Botón para subir archivos inmediatamente -->
    <button type="button" id="btnSubirArchivos" class="btn-submit" style="display: none; margin-top: 10px;">
        <i class="fas fa-upload"></i> Subir Archivos
    </button>
    </div>



    <div id="deleteModal" class="modal" style="display:none;">
        <div class="modal-content">
            <h3><i class="fas fa-trash-alt"></i> Confirmar Eliminación</h3>
            <p>¿Estás seguro de que deseas eliminar los archivos seleccionados?</p>
            <div class="modal-buttons">
            <button type="button" id="cancelDelete" class="btn-cancel">Cancelar</button>
                    <input type="hidden" name="delete_files[]" value="">
                <button type="button" id="confirmDelete" class="btn-borrar">Sí, eliminar</button>
            </div>
        </div>
    </div>


            <!-- Botones de acción -->
            <div class="form-actions" >
                <a href="activos.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver a la lista</a>
                <a href="index.php?id=<?php echo $id_activo; ?>" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-submit">Guardar Cambios</button>
            </div>
        </form>
    </div>
    </div><!-- no cierra nada pero sin el el footer se va dentro del container 🤷🏽‍♂️-->
    <?php include 'includes/footer.php'; ?>


<script src="assets/js/autocomplete.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('archivos');
    const previewContainer = document.getElementById('archivos-preview');

    const statusSelect = document.getElementById('status');
    const mantenimientoFieldDiv1 = document.getElementById('mantenimiento-field1');
    const mantenimientoFieldDiv2 = document.getElementById('mantenimiento-field2');
    let currentFiles = [];

        function toggleMantenimientoField() {
        if (statusSelect.value === 'En Mantenimiento') {
            mantenimientoFieldDiv1.style.display = 'block'; // Muestra la sección
            mantenimientoFieldDiv2.style.display = 'block';
        } else {
            mantenimientoFieldDiv1.style.display = 'none'; // Oculta la sección
            mantenimientoFieldDiv2.style.display = 'none';
        }
    }
    statusSelect.addEventListener('change', toggleMantenimientoField);
    toggleMantenimientoField();

    setupAutocomplete({ inputId: 'ubicacion', tabla: 'activos', columna: 'ubicacion', contenedorId: 'sugerencias-ubicacion' });
    setupAutocomplete({ inputId: 'marca', tabla: 'activos', columna: 'marca', contenedorId: 'sugerencias-marca' });

    updateFileCounter();

    fileInput.addEventListener('change', function() {
        const existingFilesCount = document.querySelectorAll('.existing-files input[type="checkbox"]:not(:checked)').length;
        const newFiles = Array.from(fileInput.files);
        const remainingSlots = 3 - existingFilesCount;

        if (newFiles.length > remainingSlots) {
            alert(`Solo puedes subir ${remainingSlots} archivo(s) más. Límite: 3 archivos totales.`);
            fileInput.value = '';
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        const allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];

        const invalidFiles = newFiles.filter(file => {
            const extension = file.name.split('.').pop().toLowerCase();
            return !allowedTypes.includes(file.type) || !allowedExtensions.includes(extension);
        });

        if (invalidFiles.length > 0) {
            alert(`Archivos no válidos: ${invalidFiles.map(f => f.name).join(', ')}\nSolo se permiten imágenes JPG/PNG y PDF.`);
            fileInput.value = '';
            return;
        }

        currentFiles = [...currentFiles, ...newFiles];
        updateFilePreview();
        updateFileInput();
        updateFileCounter();
    });

    function updateFilePreview() {
        previewContainer.innerHTML = '';
        currentFiles.forEach((file, index) => {
            const fileElement = document.createElement('div');
            fileElement.className = 'file-preview-item';
            const fileName = file.name.length > 30 ? `${file.name.substring(0, 25)}...${file.name.split('.').pop()}` : file.name;

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    fileElement.innerHTML = `
                        <div class="file-thumbnail"><img src="${e.target.result}" alt="${file.name}"></div>
                        <div class="file-info">
                            <span>${fileName}</span>
                            <button type="button" class="remove-file" data-index="${index}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>`;
                    previewContainer.appendChild(fileElement);
                };
                reader.readAsDataURL(file);
            } else {
                fileElement.innerHTML = `
                    <div class="file-thumbnail"><i class="fas fa-file-pdf"></i></div>
                    <div class="file-info">
                        <span>${fileName}</span>
                        <button type="button" class="remove-file" data-index="${index}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>`;
                previewContainer.appendChild(fileElement);
            }
        });
    }

    previewContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-file')) {
            const index = e.target.closest('.remove-file').getAttribute('data-index');
            currentFiles.splice(index, 1);
            updateFilePreview();
            updateFileInput();
            updateFileCounter();
        }
    });

    function updateFileInput() {
        const dataTransfer = new DataTransfer();
        currentFiles.forEach(file => dataTransfer.items.add(file));
        fileInput.files = dataTransfer.files;
    }

    const checkboxes = document.querySelectorAll('input[name="delete_files[]"]');
    const deleteContainer = document.getElementById('deleteSelectedContainer');
    const deleteBtn = document.getElementById('btnDeleteSelected');
    const modal = document.getElementById('deleteModal');
    const confirmBtn = document.getElementById('confirmDelete');
    const cancelBtn = document.getElementById('cancelDelete');

    function toggleDeleteBtn() {
        const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
        deleteContainer.style.display = anyChecked ? 'block' : 'none';
        updateFileCounter();
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', toggleDeleteBtn);
        cb.addEventListener('change', function() {
            const item = this.closest('.file-preview-item');
            if (this.checked) item?.classList.add('selected-for-delete');
            else item?.classList.remove('selected-for-delete');
        });
    });

    deleteBtn.addEventListener('click', () => modal.style.display = 'block');
    cancelBtn.addEventListener('click', () => modal.style.display = 'none');
    confirmBtn.addEventListener('click', () => document.getElementById('activo-form').submit());

    function updateFileCounter() {
        const existingFilesCount = document.querySelectorAll('.existing-files input[type="checkbox"]:not(:checked)').length;
        const newFilesCount = currentFiles.length;
        const totalFiles = existingFilesCount + newFilesCount;
        const remainingSlots = Math.max(0, 3 - totalFiles);
        const counterElement = document.getElementById('file-counter');
        counterElement.textContent = `Archivos permitidos: ${remainingSlots} (${existingFilesCount} existentes + ${newFilesCount} nuevos)`;
        counterElement.style.color = remainingSlots > 0 ? 'green' : 'red';
        //fileInput.disabled = remainingSlots <= 0;

    }
});

</script>


<style>
    /* Estilos para vista previa */
    .file-preview-item {
        display: flex;
        align-items: center;
        padding: 8px;
        margin: 5px 0;
        border: 1px solid #ddd;
        border-radius: 4px;
        background: #f9f9f9;
    }
    
    .file-thumbnail {
        width: 50px;
        height: 50px;
        margin-right: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    
    .file-thumbnail img {
        max-width: 100%;
        max-height: 100%;
    }
    
    .file-info {
        flex-grow: 1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .remove-file {
        background: none;
        border: none;
        color: #ff6b6b;
        cursor: pointer;
        font-size: 16px;
    }
    
    /* Contador de archivos */
    #file-counter {
        font-weight: bold;
        padding: 3px 8px;
        border-radius: 4px;
        background: #f0f0f0;
        display: inline-block;
        margin-top: 5px;
    }
    
    /* Elementos seleccionados */
    .selected-for-delete {
        opacity: 0.7;
        border-color: #ff6b6b !important;
        background-color: #fff5f5;
    }
    
    /* Input deshabilitado */
    #archivos:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }
    .modal-buttons {
        text-align: right;
    }

</style>
</body>
</html>