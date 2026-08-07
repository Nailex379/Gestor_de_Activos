<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Inicializar variables
$errors = [];
$tablet = null;

// Obtener el ID de la tablet a editar
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Cargar los datos de la tablet
if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM tabletas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $tablet = $result->fetch_assoc();
    $stmt->close();
    
    if (!$tablet) {
        header("Location: tablets.php");
        exit();
    }
}

// Eliminar la tablet si se solicita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_tablet']) && isset($_POST['id'])) {
    $idEliminar = intval($_POST['id']);

    $stmt = $conn->prepare("DELETE FROM tabletas WHERE id = ?");
    $stmt->bind_param("i", $idEliminar);

    if ($stmt->execute()) {
        header("Location: tablets.php?deleted=1");
        exit();
    } else {
        $errors[] = "Error al eliminar la tablet: " . $conn->error;
    }
}

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tablet'])) {
    // Recoger y sanitizar los datos del formulario
    $imei = trim($_POST['imei']);
    $marca = trim($_POST['marca']);
    $modelo = trim($_POST['modelo']);
    $ubicacion = trim($_POST['ubicacion']);
    $numero_telefono = trim($_POST['numero_telefono']);
    $estado = $_POST['estado'];
    $notas = trim($_POST['notas']);

    // Validar campos obligatorios
    if (empty($imei)) $errors[] = "El IMEI es obligatorio";
    if (empty($marca)) $errors[] = "La marca es obligatoria";
    if (empty($modelo)) $errors[] = "El modelo es obligatorio";
    
    // Validar formato de IMEI (15 dígitos)
    if (!empty($imei) && (strlen($imei) != 15 || !ctype_digit($imei))) {
        $errors[] = "El IMEI debe tener exactamente 15 dígitos numéricos";
    }

    if (empty($errors)) {
        // Verificar si ya existe OTRA tablet con el mismo IMEI
        $stmt_check = $conn->prepare("SELECT id FROM tabletas WHERE IMEI = ? AND id != ?");
        $stmt_check->bind_param("si", $imei, $id);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $errors[] = "Ya existe otra tablet registrada con este IMEI. Por favor, verifica.";
        }
        $stmt_check->close();
    }

    // Si no hay errores, actualizar en la base de datos
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE tabletas SET 
            IMEI = ?, 
            marca = ?, 
            modelo = ?, 
            ubicacion = ?, 
            numero_telefono = ?, 
            estado = ?, 
            notas = ? 
            WHERE id = ?");

        $stmt->bind_param(
            "sssssssi", 
            $imei, 
            $marca, 
            $modelo, 
            $ubicacion, 
            $numero_telefono, 
            $estado, 
            $notas,
            $id
        );

        if ($stmt->execute()) {
            $success = "Tablet actualizada correctamente";
            // Recargar los datos actualizados
            $stmt_reload = $conn->prepare("SELECT * FROM tabletas WHERE id = ?");
            $stmt_reload->bind_param("i", $id);
            $stmt_reload->execute();
            $result = $stmt_reload->get_result();
            $tablet = $result->fetch_assoc();
            $stmt_reload->close();
        } else {
            if ($conn->errno == 1062) { // Error de duplicado
                $errors[] = "El IMEI ingresado ya existe en el sistema";
            } else {
                $errors[] = "Error al actualizar tablet: " . $conn->error;
            }
        }
        $stmt->close();
    }
} 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id > 0 ? 'Editar' : 'Agregar'; ?> Tablet - Inventario</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="form-container">
        <h1><i class="fas fa-tablet-alt"></i> <?php echo $id > 0 ? 'Editar Tablet' : 'Agregar Nueva Tablet'; ?></h1>
        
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
        
        <!-- Formulario principal para tablets -->
        <form method="POST" action="editar_tablet.php?id=<?php echo $id; ?>" id="tablet-form">
            <input type="hidden" name="submit_tablet" value="1">
            
            <!-- Sección de Información Básica -->
            <div class="form-section">
                <h2><i class="fas fa-info-circle"></i> Información Básica</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="imei" class="required-field">IMEI (15 dígitos)</label>
                        <input type="text" id="imei" name="imei" required maxlength="15"
                               value="<?php echo isset($_POST['imei']) ? htmlspecialchars($_POST['imei']) : ($tablet ? htmlspecialchars($tablet['IMEI']) : ''); ?>">
                    </div>
                    
                    <div class="form-group" style="position: relative;" >
                        <label for="marca" class="required-field">Marca</label>
                        <input type="text" id="marca" name="marca" required
                               value="<?php echo isset($_POST['marca']) ? htmlspecialchars($_POST['marca']) : ($tablet ? htmlspecialchars($tablet['marca']) : ''); ?>">
                        <div id="sugerencias-marca" class="autocomplete-box"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="modelo" class="required-field">Modelo</label>
                        <input type="text" id="modelo" name="modelo" required
                               value="<?php echo isset($_POST['modelo']) ? htmlspecialchars($_POST['modelo']) : ($tablet ? htmlspecialchars($tablet['modelo']) : ''); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Sección de Ubicación y Contacto -->
            <div class="form-section">
                <h2><i class="fas fa-map-marker-alt"></i> Ubicación y Contacto</h2>
                <div class="form-grid">
                    <div class="form-group" style="position: relative;">
                        <label for="ubicacion">Ubicación</label>
                        <input type="text" id="ubicacion" name="ubicacion"
                               value="<?php echo isset($_POST['ubicacion']) ? htmlspecialchars($_POST['ubicacion']) : ($tablet ? htmlspecialchars($tablet['ubicacion']) : ''); ?>">
                               <div id="sugerencias-ubicacion" class="autocomplete-box"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="numero_telefono">Número de Teléfono</label>
                        <input type="text" id="numero_telefono" name="numero_telefono"
                               value="<?php echo isset($_POST['numero_telefono']) ? htmlspecialchars($_POST['numero_telefono']) : ($tablet ? htmlspecialchars($tablet['numero_telefono']) : ''); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Sección de Estado y Notas -->
            <div class="form-section">
                <h2><i class="fas fa-clipboard-check"></i> Estado y Notas</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="estado">Estado</label>
                        <select id="estado" name="estado">
                            <option value="Activa" <?php echo ((isset($_POST['estado']) && $_POST['estado'] === 'Activa') || ($tablet && $tablet['estado'] === 'Activa') ? 'selected' : ''); ?>>Activa</option>
                            <option value="En Reparacion" <?php echo ((isset($_POST['estado']) && $_POST['estado'] === 'En Reparacion') || ($tablet && $tablet['estado'] === 'En Reparacion') ? 'selected' : ''); ?>>En Reparación</option>
                            <option value="Extraviada" <?php echo ((isset($_POST['estado']) && $_POST['estado'] === 'Extraviada') || ($tablet && $tablet['estado'] === 'Extraviada') ? 'selected' : ''); ?>>Extraviada</option>
                            <option value="Fuera de Servicio" <?php echo ((isset($_POST['estado']) && $_POST['estado'] === 'Fuera de Servicio') || ($tablet && $tablet['estado'] === 'Fuera de Servicio') ? 'selected' : ''); ?>>Fuera de Servicio</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="notas">Notas</label>
                        <textarea id="notas" name="notas" rows="3"><?php echo isset($_POST['notas']) ? htmlspecialchars($_POST['notas']) : ($tablet ? htmlspecialchars($tablet['notas']) : ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Botones de acción -->
            <div class="form-actions">
                <a href="tablets.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver a la lista</a>
                <a href="index.php" class="btn-cancel">Cancelar</a>
                <button type="button" class="btn-borrar" onclick="mostrarModalEliminar()">
                    <i class="fas fa-trash-alt"></i> Eliminar Tablet
                </button>

                <button type="submit" class="btn-submit">Guardar Cambios</button>
            </div>
        </form>
    </div>


    <!-- Modal de Confirmación de Eliminación -->
    <div id="modalEliminar" class="modal" style="display:none;">
        <div class="modal-content">
            <h3><i class="fas fa-trash-alt"></i> ¿Eliminar Tablet?</h3>
            <p>Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
                <button onclick="cerrarModalEliminar()" class="btn-cancel">Cancelar</button>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="eliminar_tablet" value="1">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <button type="submit" class="btn-borrar">Sí, eliminar</button>
                </form>
            </div>
        </div>
    </div>


    
    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/autocomplete.js"></script>
    <script>
        setupAutocomplete({
            inputId: 'marca',
            tabla: 'tabletas',
            columna: 'marca',
            contenedorId: 'sugerencias-marca'
        });
        setupAutocomplete({
            inputId: 'ubicacion',
            tabla: 'tabletas',
            columna: 'ubicacion',
            contenedorId: 'sugerencias-ubicacion'
        });
        // Validación del IMEI en tiempo real
        document.getElementById('imei').addEventListener('input', function(e) {
            // Solo permitir números
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Limitar a 15 caracteres
            if (this.value.length > 15) {
                this.value = this.value.slice(0, 15);
            }
        });

        // Validación del número de teléfono en tiempo real
        document.getElementById('numero_telefono').addEventListener('input', function(e) {
            // Solo permitir números, espacios, guiones y el signo +
            this.value = this.value.replace(/[^0-9\s\-+]/g, '');
        });

        
        function mostrarModalEliminar() {
            document.getElementById('modalEliminar').style.display = 'block';
        }
        function cerrarModalEliminar() {
            document.getElementById('modalEliminar').style.display = 'none';
        }


    </script>
</body>
</html>