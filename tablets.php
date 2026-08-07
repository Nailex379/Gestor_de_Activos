<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Verificar si es admin1
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tabletas</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <style>
        body {
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto; /* Cambio clave aquí */
            min-height: 100vh;
            margin: 0;
        }
        
        main {
            min-height: 0; /* Importante para evitar que crezca demasiado */
            max-width: 1000px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-container">
        <h2 class="section-title"><i class="fa-solid fas fa-tablet-alt"></i> Gestión de Tabletas</h2>
        
        <!-- Filtros -->
        <div class="filters-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label for="marca">Marca:</label>
                    <select name="marca" id="marca">
                        <option value="">Todas</option>
                        <?php
                        $marcaQuery = "SELECT DISTINCT marca FROM tabletas WHERE marca IS NOT NULL";
                        $marcaResult = $conn->query($marcaQuery);
                        while($marca = $marcaResult->fetch_assoc()) {
                            $selected = (isset($_GET['marca']) && $_GET['marca'] == $marca['marca']) ? 'selected' : '';
                            echo "<option value='{$marca['marca']}' $selected>{$marca['marca']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <!-- filtro de estado -->
                <div class="filter-group">
                    <label for="estado">Estado:</label>
                    <select name="estado" id="estado">
                        <option value="">Todos</option>
                        <option value="Activa" <?= (isset($_GET['estado']) && $_GET['estado'] == 'Activa') ? 'selected' : '' ?>>Activa</option>
                        <option value="En Reparacion" <?= (isset($_GET['estado']) && $_GET['estado'] == 'En Reparacion') ? 'selected' : '' ?>>En Reparación</option>
                        <option value="Extraviada" <?= (isset($_GET['estado']) && $_GET['estado'] == 'Extraviada') ? 'selected' : '' ?>>Extraviada</option>
                        <option value="Fuera de Servicio" <?= (isset($_GET['estado']) && $_GET['estado'] == 'Fuera de Servicio') ? 'selected' : '' ?>>Fuera de Servicio</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="search">Buscar:</label>
                    <input type="text" name="search" id="search" placeholder="Modelo o número" 
                           value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                </div>
                
                <button type="submit" class="btn-filter"><i class="fas fa-search"></i>Filtrar</button>
                <a href="tablets.php" class="btn-reset"><i class="fas fa-undo"></i>Limpiar</a>
                
                <?php if($isAdmin): ?>
                    <a href="agregar_tablet.php" class="btn-add">
                        <i class="fas fa-plus"></i> Nueva Tableta
                    </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Tabla de tabletas -->
        <div class="gen-table">
            <table>
                <thead>
                    <tr>
                        <?php if($isAdmin): ?>
                            <th>IMEI</th>
                        <?php endif; ?>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Ubicación</th>
                        <th>Número de Teléfono</th>
                        <th>Estado</th>
                        <th>Notas</th>
                        <?php if($isAdmin): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Construir consulta con filtros
                    $where = [];
                    $params = [];
                    
                    if(isset($_GET['marca']) && !empty($_GET['marca'])) {
                        $where[] = "marca = ?";
                        $params[] = $_GET['marca'];
                    }
                    
                    if(isset($_GET['estado']) && !empty($_GET['estado'])) {
                        $where[] = "estado = ?";
                        $params[] = $_GET['estado'];
                    }
                    
                    if(isset($_GET['search']) && !empty($_GET['search'])) {
                        $where[] = "(modelo LIKE ? OR numero_telefono LIKE ? OR marca LIKE ?)";
                        $searchTerm = '%' . $_GET['search'] . '%';
                        $params[] = $searchTerm;
                        $params[] = $searchTerm;
                        $params[] = $searchTerm;
                    }
                    
                    $sql = "SELECT * FROM tabletas";
                    if(!empty($where)) {
                        $sql .= " WHERE " . implode(" AND ", $where);
                    }
                    $sql .= " ORDER BY marca, modelo ASC";
                    
                    $stmt = $conn->prepare($sql);
                    if(!empty($params)) {
                        $types = str_repeat('s', count($params));
                        $stmt->bind_param($types, ...$params);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<tr class='gen-row' >";
                            
                            if($isAdmin) {
                                echo "<td>" . htmlspecialchars($row['IMEI']) . "</td>";
                            }
                            
                            echo "<td>" . htmlspecialchars($row['marca']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['modelo']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['ubicacion']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['numero_telefono']) . "</td>";
                            //echo "<td><span class='status-badge {$row['estado']}'>{$row['estado']}</span></td>";
                            $estadoClase = strtolower(str_replace(' ', '-', $row['estado']));
                            echo "<td><span class='status-badge {$estadoClase}'>{$row['estado']}</span></td>";
                            echo "<td>" . htmlspecialchars($row['notas']) . "</td>";
                            
                            if($isAdmin) {
                                echo "<td class='actions'>";
                                echo "<a href='editar_tablet.php?id={$row['id']}' class='btn-edit'><i class='fas fa-edit'></i></a>";
                                echo "<a href='#' class='btn-status' data-id='{$row['id']}'><i class='fas fa-exchange-alt'></i></a>";
                                echo "</td>";                   
                            }
                            
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='" . ($isAdmin ? 8 : 6) . "'>No se encontraron tabletas</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal para cambiar estado -->

    <div id="statusModal" class="status-modal"> 
        <div class="status-modal-content"> 
            <span class="close-status-modal">&times;</span>
            <h2><i class="fas fa-exchange-alt"></i> Cambiar Estado</h2>
            <form id="statusForm" method="POST">
                <input type="hidden" id="tabletId" name="tabletId">
                <div class="form-group">
                    <label for="newStatus">Nuevo estado:</label>
                    <select name="newStatus" id="newStatus" class="status-form-control" required>
                        <option value="Activa">Activa</option>
                        <option value="En Reparacion">En Reparación</option>
                        <option value="Extraviada">Extraviada</option>
                        <option value="Fuera de Servicio">Fuera de Servicio</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="statusNotes">Notas (opcional):</label>
                    <textarea name="statusNotes" id="statusNotes" rows="3" class="status-form-control"></textarea> 
                </div>
                <div class="status-modal-actions"> 
                    <button type="button" class="btn-status-cancel">Cancelar</button> 
                    <button type="submit" class="btn-status-submit">Guardar Cambios</button> 
                </div>
            </form>
        </div>
    </div>

    <script>
    // Actualiza el JavaScript para usar las nuevas clases
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('statusModal');
        const closeModal = document.querySelector('.close-status-modal');
        const btnCancel = document.querySelector('.btn-status-cancel');
        const statusLinks = document.querySelectorAll('.btn-status');
        
        statusLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tabletId = this.getAttribute('data-id');
                document.getElementById('tabletId').value = tabletId;
                modal.style.display = 'block';
            });
        });
        
        function closeModalFunc() {
            modal.style.display = 'none';
        }
        
        closeModal.addEventListener('click', closeModalFunc);
        btnCancel.addEventListener('click', closeModalFunc);
        
        window.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModalFunc();
            }
        });
        
        document.getElementById('statusForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('includes/change_tablet_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Estado actualizado correctamente');
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Ocurrió un error al actualizar el estado');
            });
        });
    });




    </script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>