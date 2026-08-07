<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();
 
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
// Redirigir a la página de inicio si es invitado y no es administrador
if ($isGuest && !$isAdmin) {
    header('Location: index.php');
    exit;
}

// Procesar acciones (añadir, editar, eliminar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isAdmin) {
        // Añadir nueva licencia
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
        
        // Editar licencia
        if (isset($_POST['edit_license'])) {
            $id_licencia = $_POST['id_licencia'];
            $tipo_licencia = trim($_POST['tipo_licencia']);
            $fecha_renovacion = trim($_POST['fecha_renovacion']); 

            if (!empty($tipo_licencia) && !empty($fecha_renovacion)) {
                $stmt = $conn->prepare("UPDATE tipos_licencia SET tipo_licencia = ?, fecha_renovacion = ? WHERE id_licencia = ?");
               
                $stmt->bind_param("ssi", $tipo_licencia, $fecha_renovacion, $id_licencia);
                
                if ($stmt->execute()) {
                    $success_msg = "Licencia actualizada correctamente";
                } else {
                    $error_msg = "Error al actualizar la licencia: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $error_msg = "El nombre y la fecha de renovación no pueden estar vacíos";
            }
        }
    }
}

// Eliminar licencia (GET para simplificar)
if (isset($_GET['delete']) && $isAdmin) {
    $id_licencia = $_GET['delete'];
    
    $stmt = $conn->prepare("DELETE FROM tipos_licencia WHERE id_licencia = ?");
    $stmt->bind_param("i", $id_licencia);
    
    if ($stmt->execute()) {
        $success_msg = "Licencia eliminada correctamente";
    } else {
        $error_msg = "Error al eliminar la licencia: " . $stmt->error;
    }
    $stmt->close();
}

// Obtener todas las licencias, ordenadas por la fecha de renovación más cercana (ASC)
$licencias = $conn->query("SELECT * FROM tipos_licencia ORDER BY fecha_renovacion ASC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tipos de Licencia</title>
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
        
        /* controlar el ancho minimo solo de esta pagina */
        .main-container {
            max-width: 1000px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-container">
        <h2 class="section-title"><i class="fa-solid fas fa-id-badge"></i> Tipos de Licencia de Software</h2>
        
        <?php if (isset($success_msg)): ?>
            <div class="success-message"><?= $success_msg ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_msg)): ?>
            <div class="error-message"><?= $error_msg ?></div>
        <?php endif; ?>
        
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
        
        <div class="gen-table">
            <table>
                <thead>
                    <tr>
                        <th class='tdcenter'>ID</th>
                        <th>Tipo de Licencia</th>
                        <th>Fecha de Renovación</th> <?php if ($isAdmin): ?>
                        <th class="text-center">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($licencias && $licencias->num_rows > 0): ?>
                    <?php while ($licencia = $licencias->fetch_assoc()): ?>
                        <?php

                            // Obtener las fechas como objetos DateTime para poder compararlas
                            $hoy = new DateTime();
                            $hoy->setTime(0, 0, 0); // Ignorar la hora para una comparación precisa del día
                            $fechaRenovacion = new DateTime($licencia['fecha_renovacion']);

                            // Calcular la diferencia de días entre hoy y la fecha de renovación
                            $diferencia = $hoy->diff($fechaRenovacion);
                            $diasRestantes = (int)$diferencia->format('%r%a'); // %r da el signo (+ o -), %a da los días

                            // Qué clase CSS usar
                            $claseFila = ''; // Por defecto no hay clase especial
                            if ($diasRestantes < 0) {
                                // Si los días son negativos, la fecha ya pasó (Vencida)
                                $claseFila = 'pulse-red';
                            } elseif ($diasRestantes <= 14) {
                                // Si quedan 14 días o menos (incluyendo hoy), está por vencer
                                $claseFila = 'pulse-yellow';
                            }
                        ?>

                        <tr class='gen-row <?= $claseFila ?>'>
                            <td class='tdcenter'><?= $licencia['id_licencia'] ?></td>
                            <td><?= htmlspecialchars($licencia['tipo_licencia']) ?></td>
                            <td>
                                <?php
                                    echo date('d-m-Y', strtotime($licencia['fecha_renovacion']));
                                ?>
                            </td>
                            <?php if ($isAdmin): ?>
                            <td class="actions text-center">
                                <a onclick="openEditModal(<?= $licencia['id_licencia'] ?>, '<?= htmlspecialchars($licencia['tipo_licencia'], ENT_QUOTES) ?>', '<?= $licencia['fecha_renovacion'] ?>')"
                                    class="btn-edit">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                
                                <a onclick="openDeleteModal(<?= $licencia['id_licencia'] ?>,'<?= htmlspecialchars($licencia['tipo_licencia'], ENT_QUOTES) ?>')"
                                    class="btn-quitar">
                                    <i class="fas fa-trash-alt"></i> Eliminar
                                </a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $isAdmin ? '4' : '3' ?>" style="text-align: center;">No hay tipos de licencia registrados</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div id="editModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close-modal" onclick="closeEditModal()">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Tipo de Licencia</h2>
            <form method="POST" id="editLicenseForm">
                <input type="hidden" name="id_licencia" id="editLicenseId">
                <div class="form-group">
                    <label for="editLicenseName">Nombre del Tipo de Licencia:</label>
                    <input type="text" id="editLicenseName" name="tipo_licencia" required>
                </div>
                <div class="form-group">
                    <label for="editLicenseDate">Fecha de Renovación:</label>
                    <input type="date" id="editLicenseDate" name="fecha_renovacion" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancelar</button>
                    <button type="submit" name="edit_license" class="btn-submit">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <div id="deleteModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close-modal" onclick="closeDeleteModal()">&times;</span>
            <h2><i class="fas fa-trash-alt"></i> Eliminar Tipo de Licencia</h2>
            <p id="deleteMessage">¿Estás seguro de que quieres eliminar esta licencia?</p>
            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="closeDeleteModal()">Cancelar</button>
                <a id="confirmDeleteBtn" href="#" class="btn-borrar">Confirmar</a>
            </div>
        </div>
    </div>
    
    <script>
    // Función para mostrar/ocultar el formulario de añadir
    function toggleAddForm() {
        const container = document.getElementById('addLicenseContainer');
        if (container.style.display === 'none') {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    }

    // Funciones para el modal de edición (actualizada para recibir la fecha)
    function openEditModal(id, nombre, fecha) {
        document.getElementById('editLicenseId').value = id;
        document.getElementById('editLicenseName').value = nombre;
        document.getElementById('editLicenseDate').value = fecha; // Asignar la fecha al input de fecha
        document.getElementById('editModal').style.display = 'block';
    }
    
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    // Funciones para el modal de eliminación (sin cambios)
    function openDeleteModal(id, nombre) {
        document.getElementById('deleteMessage').textContent = `¿Estás seguro de que quieres eliminar la licencia "${nombre}"?`;
        document.getElementById('confirmDeleteBtn').href = `licencias.php?delete=${id}`;
        document.getElementById('deleteModal').style.display = 'block';
    }
    
    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
    }
    
    // Cerrar modales al hacer clic fuera del contenido
    window.onclick = function(event) {
        const editModal = document.getElementById('editModal');
        const deleteModal = document.getElementById('deleteModal');
        
        if (event.target == editModal) {
            closeEditModal();
        }
        
        if (event.target == deleteModal) {
            closeDeleteModal();
        }
    }
</script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>