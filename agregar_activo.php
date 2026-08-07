
<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Procesar el formulario cuando se envía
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
    $desperfectos = isset($_POST['desperfectos']) ? $_POST['desperfectos'] : [];
    
    if (empty($asignado_a)) {
        $asignado_a = 'Sin Asignar';
    }
    $plan_cel = '';
    $num_cel = '';
    $cuenta_cel = '';

    if ($tipo === 'Celular') {
        $plan_cel = trim($_POST['plan_cel']);
        $num_cel = trim($_POST['num_cel']);
        $cuenta_cel = trim($_POST['cuenta_cel']);
    }

    $errors = [];
    if (empty($tipo)) $errors[] = "El tipo de activo es obligatorio";
    if (empty($name)) $errors[] = "El nombre del activo es obligatorio";
    if (empty($numero_serie)) $errors[] = "El número de serie es obligatorio";

    // Verificar duplicados solo si no hay otros errores
    if (empty($errors)) {
        $stmt_check = $conn->prepare("SELECT id FROM activos WHERE numero_serie = ?");
        $stmt_check->bind_param("s", $numero_serie);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $errors[] = "Ya existe un activo con el mismo número de serie. Por favor verifica.";
        }
        //$stmt_check->close();
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO activos (
            tipo, name, marca, modelo, numero_serie, fecha_compra, fecha_mantenimiento,costo_compra, 
            status, asignado_a, ubicacion, notas, cantidad,
            plan_cel, num_cel, cuenta_cel 
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "ssssssddssssisss", 
            $tipo, $name, $marca, $modelo, $numero_serie, $fecha_compra, $fecha_mantenimiento, 
            $costo_compra, $status, $asignado_a, $ubicacion, $notas, $cantidad,
            $plan_cel, $num_cel, $cuenta_cel
        );



        if ($stmt->execute()) {
            if (!empty($desperfectos)) {
                // Insertar cada desperfecto en la tabla intermedia
                foreach ($desperfectos as $desperfecto_id) {
                    $stmt_desp = $conn->prepare("INSERT INTO activos_desperfectos (id_activo, id_desper) VALUES (?, ?)");
                    $activo_id = $stmt->insert_id; // Obtener el ID del activo recién insertado
                    $stmt_desp->bind_param("ii", $activo_id, $desperfecto_id);
                    $stmt_desp->execute();
                    $stmt_desp->close();
                }
            }


            $success = "Activo agregado correctamente";
            $_POST = array();
            $activo_id = $stmt->insert_id;
            
            // Procesar archivos subidos
            if (!empty($_FILES['archivos']['name'][0])) {
                $uploadDir = 'assets/images/activos_img_pdf/'; 
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Lista de tipos MIME para PDF
                $allowedMimeTypes = [
                    'image/jpeg', 
                    'image/png', 
                    'application/pdf',
                    'application/x-pdf',
                    'application/acrobat',
                    'applications/vnd.pdf',
                    'text/pdf',
                    'text/x-pdf'
                ];
                
                // Extensiones permitidas como respaldo
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'gif'];
                
                $maxFiles = 3;
                $files = $_FILES['archivos'];
                $fileCount = count($files['name']);
                
                if ($fileCount > $maxFiles) {
                    $errors[] = "Solo puedes subir hasta $maxFiles archivos.";
                } else {
                    // Obtener fecha y hora actual UNA SOLA VEZ para todos los archivos
                    $fechaSubida = date('d-m-Y_H-i-s');
                    // Generar un identificador único para estos archivos
                    $uniqueId = uniqid();
                    
                    for ($i = 0; $i < $fileCount; $i++) {
                        // Verificar si el archivo fue subido correctamente
                        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                            $errors[] = "Error al subir el archivo: " . $files['name'][$i];
                            continue;
                        }
                        
                        $fileName = basename($files['name'][$i]);
                        $fileTmp = $files['tmp_name'][$i];
                        $fileType = mime_content_type($fileTmp);
                        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        
                        // Verificación doble: tipo MIME y extensión
                        $isValidMime = in_array($fileType, $allowedMimeTypes);
                        $isValidExtension = in_array($fileExtension, $allowedExtensions);
                        
                        if (!$isValidMime || !$isValidExtension) {
                            $errors[] = "El archivo {$fileName} (Tipo: {$fileType}, Extensión: .{$fileExtension}) tiene un formato no permitido.";
                            continue;
                        }
                        
                        // Generar nombre único para el archivo con timestamp + unique ID + índice
                        $fileCounter = $i + 1;
                        $newFileName = "Archivo_(ID-{$activo_id})_{$uniqueId}_{$fileCounter}_{$fechaSubida}.{$fileExtension}";
                        
                        // Ruta completa del archivo
                        $filePath = $uploadDir . $newFileName;
                        
                        // Mover el archivo al directorio de destino
                        if (move_uploaded_file($fileTmp, $filePath)) {
                            // Guardar información del archivo en la base de datos
                            $stmtFile = $conn->prepare("INSERT INTO activos_archivos (activo_id, nombre_archivo, ruta_archivo, tipo) VALUES (?, ?, ?, ?)");
                            $stmtFile->bind_param("isss", $activo_id, $fileName, $filePath, $fileType);
                            if (!$stmtFile->execute()) {
                                $errors[] = "Error al guardar información del archivo {$fileName} en la base de datos: " . $conn->error;
                            }
                            $stmtFile->close();
                        } else {
                            $errors[] = "No se pudo mover el archivo {$fileName} al directorio de destino.";
                        }
                    }
                } 
            }
//El else final que mostraba el error de conexión fue removido porque
// no pertenece a esta sección de procesamiento de archivos
        } else{
            $errors[] = "Error al agregar activo: " . $conn->error;
        }
        
        $stmt->close();
        
        if (!empty($errors) && isset($activo_id)) {
            $success .= ". Hubo problemas con algunos archivos adjuntos.";
        }
    }
}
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
    <title>Agregar Activo - Inventario</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="form-container">
        <h1><i class="fas fa-boxes"></i> Agregar Nuevo Activo</h1>
        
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
        
        <form method="POST" action="agregar_activo.php" id="activo-form" enctype="multipart/form-data">
            <input type="hidden" name="submit_activo" value="1">
            
            <div class="form-section">
                <h2><i class="fas fa-info-circle"></i> Información Básica</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="tipo" class="required-field">Tipo de Activo</label>
                        <select id="tipo" name="tipo" required>
                            <option value="Laptop" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Laptop' ? 'selected' : ''); ?>>Laptop</option>
                            <option value="Desktop" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Desktop' ? 'selected' : ''); ?>>Desktop</option>
                            <option value="Celular" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Celular' ? 'selected' : ''); ?>>Celular</option>
                            <option value="Servidor" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Servidor' ? 'selected' : ''); ?>>Servidor</option>
                            <option value="Impresora" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Impresora' ? 'selected' : ''); ?>>Impresora</option>
                            <option value="Dispositivo de Red" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Dispositivo de Red' ? 'selected' : ''); ?>>Dispositivo de Red</option>
                            <option value="Monitor" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Monitor' ? 'selected' : ''); ?>>Monitor</option>
                            <option value="Periférico" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Periférico' ? 'selected' : ''); ?>>Periférico</option>
                            <option value="Almacenamiento" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Almacenamiento' ? 'selected' : ''); ?>>Almacenamiento</option>
                            <option value="Otro" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'Otro' ? 'selected' : ''); ?>>Otro</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="name" class="required-field">Nombre del Activo</label>
                        <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="numero_serie" class="required-field">Número de Serie / IMEI</label>
                        <input type="text" id="numero_serie" name="numero_serie" required value="<?php echo isset($_POST['numero_serie']) ? htmlspecialchars($_POST['numero_serie']) : ''; ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-section" id="celular-fields" style="display: none;">
                <h2><i class="fas fa-mobile-alt"></i> Detalles del Celular</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="plan_cel">Plan del Celular</label>
                        <input type="text" id="plan_cel" name="plan_cel" value="<?php echo isset($_POST['plan_cel']) ? htmlspecialchars($_POST['plan_cel']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="num_cel">Número de Teléfono</label>
                        <input type="text" id="num_cel" name="num_cel" value="<?php echo isset($_POST['num_cel']) ? htmlspecialchars($_POST['num_cel']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="cuenta_cel">Cuenta Asociada</label>
                        <input type="text" id="cuenta_cel" name="cuenta_cel" value="<?php echo isset($_POST['cuenta_cel']) ? htmlspecialchars($_POST['cuenta_cel']) : ''; ?>">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2><i class="fas fa-search"></i> Detalles del Activo</h2>
                <div class="form-grid">
                    <div class="form-group" style="position: relative;">
                        <label for="marca">Marca</label>
                        <input type="text" id="marca" name="marca" value="<?php echo isset($_POST['marca']) ? htmlspecialchars($_POST['marca']) : ''; ?>">
                        <div id="sugerencias-marca" class="autocomplete-box"></div>
                    </div>
                    <div class="form-group">
                        <label for="modelo">Modelo</label>
                        <input type="text" id="modelo" name="modelo" value="<?php echo isset($_POST['modelo']) ? htmlspecialchars($_POST['modelo']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="fecha_compra">Fecha de Compra</label>
                        <input type="date" id="fecha_compra" name="fecha_compra" value="<?php echo isset($_POST['fecha_compra']) ? htmlspecialchars($_POST['fecha_compra']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="costo_compra">Costo de Compra</label>
                        <input type="number" step="0.01" id="costo_compra" name="costo_compra" value="<?php echo isset($_POST['costo_compra']) ? htmlspecialchars($_POST['costo_compra']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="cantidad">Cantidad</label>
                        <input type="number" id="cantidad" name="cantidad" min="1" value="<?php echo isset($_POST['cantidad']) ? htmlspecialchars($_POST['cantidad']) : '1'; ?>">
                    </div>
            </div>
            
            <div class="form-section">
                <h2><i class="fas fa-map-marker-alt"></i> Estado y Ubicación</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="status">Estado</label>
                        <select id="status" name="status">
                            <option value="Activo" <?php echo (isset($_POST['status']) && $_POST['status'] === 'Activo' ? 'selected' : ''); ?>>Activo</option>
                            <option value="En Mantenimiento" <?php echo (isset($_POST['status']) && $_POST['status'] === 'En Mantenimiento' ? 'selected' : ''); ?>>En Mantenimiento</option>
                            <option value="Retirado" <?php echo (isset($_POST['status']) && $_POST['status'] === 'Retirado' ? 'selected' : ''); ?>>Retirado</option>
                            <option value="Mtto Pendiente" <?php echo (isset($_POST['status']) && $_POST['status'] === 'Mtto Pendiente' ? 'selected' : ''); ?>>Mantenimiento Pendiente</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="asignado_a">Asignado a</label>
                        <input type="text" id="asignado_a" name="asignado_a" value="<?php echo isset($_POST['asignado_a']) ? htmlspecialchars($_POST['asignado_a']) : ''; ?>" placeholder="Sin Asignar" defaultvalue="Sin Asignar">
                    </div>
                    <div class="form-group" style="position: relative;">
                        <label for="ubicacion">Ubicación</label>
                        <input type="text" id="ubicacion" name="ubicacion" value="<?php echo isset($_POST['ubicacion']) ? htmlspecialchars($_POST['ubicacion']) : ''; ?>">
                        <div id="sugerencias-ubicacion" class="autocomplete-box"></div>
                    </div>
                    
                    <!-- mostrar si el estado es igual a 'en mantenimiento'-->
                    
                        <div class="form-group" id="mantenimiento-field1">
                            <label for="fecha_mantenimiento">Fecha de Mantenimiento</label>
                            <input type="date" id="fecha_mantenimiento" name="fecha_mantenimiento" value="<?php echo isset($_POST['fecha_mantenimiento']) ? htmlspecialchars($_POST['fecha_mantenimiento']) : ''; ?>">
                        </div>
                                          


                </div>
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
                                                        <?php echo (isset($_POST['desperfectos']) && in_array($desperfecto['id_desp'], $_POST['desperfectos'])) ? 'checked' : ''; ?>>
                                                        <?php echo htmlspecialchars($desperfecto['tipo_desp']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p>No hay desperfectos en tabla.</p> 
                            <?php endif; ?>
                </div>
            </div>
            
            <div class="form-section">
                <h2><i class="fas fa-file-upload"></i> Archivos Adjuntos (máximo 3)</h2>
                <div class="form-group" id="archivo-group">
                    <input type="file" name="archivos[]" id="archivos" accept=".jpg,.jpeg,.png,.pdf,.gif" multiple>
                    <p style="font-size: 0.9em;">Formatos aceptados: JPG, PNG, PDF (Máximo 3 archivos)</p>
                </div>
                <div class="form-section no-border-bottom" id="archivos-subidos" style="margin-top: 10px;">
                    <h4><i class="fas fa-file-alt"></i> Archivos seleccionados:</h4>
                    <div id="archivos-preview"></div>
                </div>
            </div>
            
            <div class="form-section">
                <h2><i class="fas fa-sticky-note"></i> Notas</h2>
                <div class="form-group">
                    <textarea id="notas" name="notas" rows="4" cols="50"><?php echo isset($_POST['notas']) ? htmlspecialchars($_POST['notas']) : ''; ?></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="activos.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver a la lista</a>
                <a href="index.php" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-submit">Guardar Activo</button>
            </div>
        </form>
    </div>
    </div><!-- CIERRE DE DIV DEL CONTAINER PRINCIPAL -->

    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/autocomplete.js"></script>
    <script>

    document.addEventListener('DOMContentLoaded', function() {
    
    // ==================================================================
    // Lógica para mostrar/ocultar campos
    // ==================================================================
    const tipoActivoSelect = document.getElementById('tipo');
    const celularFieldsDiv = document.getElementById('celular-fields');
    const statusSelect = document.getElementById('status');
    const mantenimientoFieldDiv1 = document.getElementById('mantenimiento-field1');
    const mantenimientoFieldDiv2 = document.getElementById('mantenimiento-field2');

    function toggleCelularFields() {
        if (tipoActivoSelect.value === 'Celular') {
            celularFieldsDiv.style.display = 'block'; // Muestra la sección
        } else {
            celularFieldsDiv.style.display = 'none'; // Oculta la sección
        }
    }
    function toggleMantenimientoField() {
        if (statusSelect.value === 'En Mantenimiento') {
            mantenimientoFieldDiv1.style.display = 'block'; // Muestra la sección
            mantenimientoFieldDiv2.style.display = 'block';
        } else {
            mantenimientoFieldDiv1.style.display = 'none'; // Oculta la sección
            mantenimientoFieldDiv2.style.display = 'none';
        }
    }
    // Añadir el listener para el evento 'change' del estado
    statusSelect.addEventListener('change', toggleMantenimientoField);
    tipoActivoSelect.addEventListener('change', toggleCelularFields);

    // Ejecutar la función una vez al cargar la página para establecer el estado inicial
    toggleMantenimientoField();
    toggleCelularFields();

    setupAutocomplete({
        inputId: 'ubicacion',
        tabla: 'activos',
        columna: 'ubicacion',
        contenedorId: 'sugerencias-ubicacion'
    });
    
    setupAutocomplete({
        inputId: 'marca',
        tabla: 'activos',
        columna: 'marca',
        contenedorId: 'sugerencias-marca'
    });

    const fileInput = document.getElementById('archivos');
    const previewContainer = document.getElementById('archivos-preview');
    let currentFiles = [];

    fileInput.addEventListener('change', function() {
        // ... (Tu código de manejo de archivos no necesita cambios)
        const newFiles = Array.from(fileInput.files);
        if (newFiles.length + currentFiles.length > 3) {
            alert('Solo puedes subir un máximo de 3 archivos.');
            fileInput.value = '';
            return;
        }

        const allowedTypes = [ 'image/jpeg', 'image/png', 'application/pdf', 'application/x-pdf', 'text/pdf' ];
        const allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
        
        const invalidFiles = newFiles.filter(file => {
            const extension = file.name.split('.').pop().toLowerCase();
            return !allowedTypes.includes(file.type) || !allowedExtensions.includes(extension);
        });

        if (invalidFiles.length > 0) {
            alert(`Los siguientes archivos no son válidos: ${invalidFiles.map(f => f.name).join(', ')}`);
            fileInput.value = '';
            return;
        }
        
        currentFiles = [...currentFiles, ...newFiles];
        updateFilePreview();
        updateFileInput();
    });

    function updateFilePreview() {
        previewContainer.innerHTML = '';
        currentFiles.forEach((file, index) => {
            const fileElement = document.createElement('div');
            fileElement.className = 'file-preview-item';
            
            const fileName = file.name.length > 30 ? file.name.substring(0, 25) + '...' + file.name.split('.').pop() : file.name;
            
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    fileElement.innerHTML = `<div class="file-thumbnail"><img src="${e.target.result}" alt="${file.name}"></div><div class="file-info"><span>${fileName}</span><button type="button" class="remove-file" data-index="${index}"><i class="fas fa-times"></i></button></div>`;
                    previewContainer.appendChild(fileElement);
                };
                reader.readAsDataURL(file);
            } else {
                fileElement.innerHTML = `<div class="file-thumbnail"><i class="fas fa-file-pdf"></i></div><div class="file-info"><span>${fileName}</span><button type="button" class="remove-file" data-index="${index}"><i class="fas fa-times"></i></button></div>`;
                previewContainer.appendChild(fileElement);
            }
        });
    }

    previewContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-file')) {
            const index = parseInt(e.target.closest('.remove-file').getAttribute('data-index'));
            currentFiles.splice(index, 1);
            updateFilePreview();
            updateFileInput();
        }
    });

    function updateFileInput() {
        const dataTransfer = new DataTransfer();
        currentFiles.forEach(file => dataTransfer.items.add(file));
        fileInput.files = dataTransfer.files;
    }

    document.getElementById('activo-form').addEventListener('submit', function(e) {
        if (currentFiles.length > 3) {
            e.preventDefault();
            alert('Máximo 3 archivos permitidos.');
        }
        updateFileInput();
    });
});
    </script>
</body>
</html>