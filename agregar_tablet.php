<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tablet'])) {
    $imei = trim($_POST['imei']);
    $marca = trim($_POST['marca']);
    $modelo = trim($_POST['modelo']);
    $ubicacion = trim($_POST['ubicacion']);
    $numero_telefono = trim($_POST['numero_telefono']);
    $estado = $_POST['estado'];
    $notas = trim($_POST['notas']);
    // Validacion de campos obligatorios
    $errors = [];
    if (empty($imei)) $errors[] = "El IMEI es obligatorio";
    if (empty($marca)) $errors[] = "La marca es obligatoria";
    if (empty($modelo)) $errors[] = "El modelo es obligatorio";
    
    // Validar formato de IMEI a (15 dígitos)
    if (!empty($imei) && (strlen($imei) != 15 || !ctype_digit($imei))) {
        $errors[] = "El IMEI debe tener exactamente 15 dígitos numéricos";
    }
        // Verificar duplicados solo si no hay otros errores
    if (empty($errors)) {
        // Verificar si ya existe una tablet con el mismo IMEI
        $stmt_check = $conn->prepare("SELECT IMEI, marca, modelo FROM tabletas WHERE IMEI = ?");
        $stmt_check->bind_param("s", $imei);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            // Obtener detalles de la tablet existente
            $stmt_check->bind_result($imei_existente, $marca_existente, $modelo_existente);
            $stmt_check->fetch();
            
            $errors[] = "Ya existe una tablet con el mismo IMEI: " . 
                        htmlspecialchars($marca_existente) . " " . 
                        htmlspecialchars($modelo_existente) . 
                        ". Por favor verifica.";
        }
        //$stmt_check->close();
    }

    // Si no hay errores, insertar en la base de datos
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO tabletas (
            IMEI, marca, modelo, ubicacion, numero_telefono, estado, notas
        ) VALUES (?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "sssssss", 
            $imei, 
            $marca, 
            $modelo, 
            $ubicacion, 
            $numero_telefono, 
            $estado, 
            $notas
        );

        if ($stmt->execute()) {
            $success = "Tablet agregada correctamente";
            // Limpiar los campos del formulario después de un éxito
            $_POST = [];
        } else {
            if ($conn->errno == 1062) { // Error de duplicado
                $errors[] = "El IMEI ingresado ya existe en el sistema";
            } else {
                $errors[] = "Error al agregar tablet: " . $conn->error;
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
    <title>Agregar Tablet - Inventario</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="form-container">
        <h1><i class="fas fa-tablet-alt"></i> Agregar Nueva Tablet</h1>
        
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
        <form method="POST" action="agregar_tablet.php" id="tablet-form">
            <input type="hidden" name="submit_tablet" value="1">
            
            <!-- Sección de Información Básica -->
            <div class="form-section">
                <h2><i class="fas fa-info-circle"></i> Información Básica</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="imei" class="required-field">IMEI (15 dígitos)</label>
                        <input type="text" id="imei" name="imei" required maxlength="15"
                               value="<?php echo isset($_POST['imei']) ? htmlspecialchars($_POST['imei']) : ''; ?>">
                    </div>
                    
                    <div class="form-group" style="position: relative;">
                        <label for="marca" class="required-field">Marca</label>
                        <input type="text" id="marca" name="marca" required
                               value="<?php echo isset($_POST['marca']) ? htmlspecialchars($_POST['marca']) : ''; ?>">
                               <div id="sugerencias-marca" class="autocomplete-box"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="modelo" class="required-field">Modelo</label>
                        <input type="text" id="modelo" name="modelo" required
                               value="<?php echo isset($_POST['modelo']) ? htmlspecialchars($_POST['modelo']) : ''; ?>">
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
                               value="<?php echo isset($_POST['ubicacion']) ? htmlspecialchars($_POST['ubicacion']) : ''; ?>">
                        <div id="sugerencias-ubicacion" class="autocomplete-box"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="numero_telefono">Número de Teléfono</label>
                        <input type="text" id="numero_telefono" name="numero_telefono"
                               value="<?php echo isset($_POST['numero_telefono']) ? htmlspecialchars($_POST['numero_telefono']) : ''; ?>">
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
                            <option value="Activa" <?php echo (isset($_POST['estado']) && $_POST['estado'] === 'Activa' ? 'selected' : 'selected'); ?>>Activa</option>
                            <option value="En Reparacion" <?php echo (isset($_POST['estado']) && $_POST['estado'] === 'En Reparacion' ? 'selected' : ''); ?>>En Reparación</option>
                            <option value="Extraviada" <?php echo (isset($_POST['estado']) && $_POST['estado'] === 'Extraviada' ? 'selected' : ''); ?>>Extraviada</option>
                            <option value="Fuera de Servicio" <?php echo (isset($_POST['estado']) && $_POST['estado'] === 'Fuera de Servicio' ? 'selected' : ''); ?>>Fuera de Servicio</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="notas">Notas</label>
                        <textarea id="notas" name="notas" rows="3" cols="50"><?php echo isset($_POST['notas']) ? htmlspecialchars($_POST['notas']) : ''; ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Botones de acción -->
            <div class="form-actions">
                <a href="tablets.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver a la lista</a>
                <a href="index.php" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-submit">Guardar Tablet</button>
            </div>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>


    <!-- Autocompletar con sugerencias de las tablas -->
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
    </script>

    <script>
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

</script>
</body>
</html>