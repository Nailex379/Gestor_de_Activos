<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Consulta inicial para obtener los activos con sus desperfectos
$sql = "SELECT a.id, a.tipo, a.name, a.marca, a.modelo, a.status, a.asignado_a, 
               GROUP_CONCAT(ad.id_desper) AS desperfectos_ids
        FROM activos a
        LEFT JOIN activos_desperfectos ad ON a.id = ad.id_activo
        GROUP BY a.id";
$result = $conn->query($sql); 

// Obtener valores para los filtros
$tiposQuery = "SELECT DISTINCT tipo FROM activos WHERE tipo IS NOT NULL ORDER BY tipo";
$tiposResult = $conn->query($tiposQuery);
$tipos = [];
while($tipo = $tiposResult->fetch_assoc()) {
    $tipos[] = $tipo['tipo'];
}

$marcasQuery = "SELECT DISTINCT marca FROM activos WHERE marca IS NOT NULL ORDER BY marca";
$marcasResult = $conn->query($marcasQuery);
$marcas = [];
while($marca = $marcasResult->fetch_assoc()) {
    $marcas[] = $marca['marca'];
}

$estadosQuery = "SELECT DISTINCT status FROM activos WHERE status IS NOT NULL ORDER BY status";
$estadosResult = $conn->query($estadosQuery);
$estados = [];
while($estado = $estadosResult->fetch_assoc()) {
    $estados[] = $estado['status'];
}
$estados[] = "Sin Asignar";

// Verifica si es admin1
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor de Activos - Listado</title>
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
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 20px;
            padding: 20px;
        }


        
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?> 
    <div class="main-container">
        <!-- Sidebar de filtros -->
        <div class="filters-sidebar">
            <h3><i class="fas fa-filter"></i> Filtros</h3>

            <div class="filter-group">
                <h4>Tipo de Activo</h4>
                <div class="filter-options-tipo" id="filter-tipo">
                    <?php foreach($tipos as $tipo): ?>
                    <div class="filter-option">
                        <input type="checkbox" id="tipo-<?= urlencode($tipo) ?>" name="tipo[]" value="<?= htmlspecialchars($tipo) ?>">
                        <label for="tipo-<?= urlencode($tipo) ?>"><?= htmlspecialchars($tipo) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="filter-group">
                <h4>Marcas</h4>
                <div class="filter-options" id="filter-marca">
                    <?php foreach($marcas as $marca): ?>
                    <div class="filter-option">
                        <input type="checkbox" id="marca-<?= urlencode($marca) ?>" name="marca[]" value="<?= htmlspecialchars($marca) ?>">
                        <label for="marca-<?= urlencode($marca) ?>"><?= htmlspecialchars($marca) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="filter-group">
                <h4>Estado</h4>
                <div class="filter-options" id="filter-status">
                    <?php foreach($estados as $estado): ?>
                    <div class="filter-option">
                        <input type="checkbox" id="status-<?= urlencode($estado) ?>" name="status[]" value="<?= htmlspecialchars($estado) ?>">
                        <label for="status-<?= urlencode($estado) ?>"><?= htmlspecialchars($estado) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
   
            <div class="filter-group" id="desperfectos-filter" style="display: none;">
                <h4>Desperfectos</h4>
                <div class="filter-options" id="filter-desperfectos">
                    <?php
                    // Consulta para obtener los desperfectos
                    $desperfectosQuery = "SELECT id_desp, tipo_desp FROM desperfectos ORDER BY tipo_desp";
                    $desperfectosResult = $conn->query($desperfectosQuery);
                    while($desperfecto = $desperfectosResult->fetch_assoc()): ?>
                    <div class="filter-option">
                        <input type="checkbox" id="desp-<?= $desperfecto['id_desp'] ?>" name="desperfectos[]" value="<?= $desperfecto['id_desp'] ?>">
                        <label for="desp-<?= $desperfecto['id_desp'] ?>"><?= htmlspecialchars($desperfecto['tipo_desp']) ?></label>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            
            <button type="button" id="apply-filters" class="btn-filter-filtros"><i class="fas fa-check"></i> Aplicar Filtros</button>
            <button type="button" id="reset-filters" class="btn-reset-filtros"><i class="fas fa-times"></i> Limpiar</button>
        </div>
        
        <!-- Área de contenido principal -->
        <div class="content-area">
            <h2 class="section-title"><i class="fa-solid fas fa-boxes"></i> Inventario de Activos</h2>
            
            <!-- Búsqueda y acciones -->
            <div class="search-box">
                <input type="text" id="global-search" placeholder="Buscar por nombre, marca o modelo...">
                <button id="search-button"><i class="fas fa-search"></i></button>
                
                <div class="filter-actions espacio-izquierda">
                <?php if($isAdmin): ?>
                <a href="agregar_activo.php" class="btn-add"><i class="fas fa-plus"></i> Nuevo Activo</a>
                <?php endif; ?>
            </div>

            </div>
            

            <div class="filter-count" id="result-count">
                Mostrando <?= $result->num_rows ?> activos
            </div>
            
            <!-- Tabla de activos -->
            <div class="gen-table">
                <table>
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Nombre</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Estado</th>
                            <th>Asignado a</th>
                            <?php if(!$isGuest): ?>
                            <th>Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="assets-table-body">
                        <?php
                        // Mostrar resultados iniciales
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                $desperfectosIds = $row['desperfectos_ids'] ? $row['desperfectos_ids'] : '';
                                echo "<tr class='gen-row' data-id='{$row['id']}' data-tipo='{$row['tipo']}' data-marca='{$row['marca']}' data-status='{$row['status']}' data-desperfectos='{$desperfectosIds}'>";
                                echo "<td>{$row['tipo']}</td>";
                                echo "<td>{$row['name']}</td>";
                                echo "<td>{$row['marca']}</td>";
                                echo "<td>{$row['modelo']}</td>";
                                $estadoClase = strtolower(str_replace(' ', '-', $row['status']));
                                echo "<td><span class='status-badge {$estadoClase}'>{$row['status']}</span></td>";
                                echo "<td>{$row['asignado_a']}</td>";
                                if (!$isGuest):
                                echo "<td><button class='btn-details'>Ver detalles</button></td>";
                                endif;
                                echo "</tr>";
                                echo "<tr class='asset-details' id='details-{$row['id']}'>";
                                echo "<td colspan='7'>";
                                echo "<div class='details-content'></div>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No se encontraron activos</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de eliminación -->
    <div id="modal-eliminar" class="modal" style="display:none;">
        <div class="modal-contenido">
            <span class="cerrar-modal">&times;</span>
            <h3><i class="fas fa-trash-alt"></i> Confirmar Eliminación</h3>
            <p>¿Estás seguro que deseas eliminar este activo y todos sus archivos asociados? Esta acción no se puede deshacer.</p>
            <form id="form-eliminar-activo">
                <input type="hidden" name="asset_id" id="modal-asset-id" value="">
                <div class="modal-botones">
                    <button type="button" class="btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn-confirmar">Eliminar</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-contenido {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .modal-contenido h3 i {
            color: #dc3545;
        }
        
        .cerrar-modal {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .cerrar-modal:hover {
            color: black;
        }

        .modal-botones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-confirmar {
            background-color: #dc3545;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-confirmar:hover {
            background-color: #c82333;
        }

        .btn-cancelar {
            background-color: #6c757d;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-cancelar:hover {
            background-color: #5a6268;
        }

        .btn-eliminar {
            background-color: #dc3545;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }

        .btn-eliminar:hover {
            background-color: #c82333;
        }
        
        .hidden-row {
            display: none;
        }
    </style>

    <?php include 'includes/footer.php'; ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Referencias a elementos DOM
        const applyFiltersBtn = document.getElementById('apply-filters');
        const resetFiltersBtn = document.getElementById('reset-filters');
        const searchInput = document.getElementById('global-search');
        const searchButton = document.getElementById('search-button');
        const assetsTableBody = document.getElementById('assets-table-body');
        const resultCount = document.getElementById('result-count');
        const desperfectosFilter = document.getElementById('desperfectos-filter');
        // Almacenar todas las filas de activos
        const allAssetRows = Array.from(document.querySelectorAll('.gen-row'));
        
        // Mostrar/ocultar filtro de desperfectos según estado seleccionado
        function toggleDesperfectosFilter() {
            const selectedStatus = Array.from(document.querySelectorAll('input[name="status[]"]:checked')).map(cb => cb.value);
            if (selectedStatus.includes('En Mantenimiento')) {
                desperfectosFilter.style.display = 'block';
            } else {
                desperfectosFilter.style.display = 'none';
                // Desmarcar todos los checkboxes de desperfectos si no está en mantenimiento
                document.querySelectorAll('input[name="desperfectos[]"]').forEach(cb => cb.checked = false);
            }
        }
        
        // Event listener para cambios en los checkboxes de estado
        document.querySelectorAll('input[name="status[]"]').forEach(checkbox => {
            checkbox.addEventListener('change', toggleDesperfectosFilter);
        });
        
        // Función para aplicar filtros
        function applyFilters() {
            // Obtener valores seleccionados de los filtros
            const selectedTipos = Array.from(document.querySelectorAll('input[name="tipo[]"]:checked')).map(cb => cb.value);
            const selectedMarcas = Array.from(document.querySelectorAll('input[name="marca[]"]:checked')).map(cb => cb.value);
            const selectedStatus = Array.from(document.querySelectorAll('input[name="status[]"]:checked')).map(cb => cb.value);
            
            // Verificar si está seleccionado "Sin Asignar"
            const sinAsignarSelected = selectedStatus.includes('Sin Asignar');
            
            // Obtener desperfectos seleccionados (solo si está en mantenimiento)
            const selectedDesperfectos = selectedStatus.includes('En Mantenimiento') ? 
                Array.from(document.querySelectorAll('input[name="desperfectos[]"]:checked')).map(cb => cb.value) : [];
            
            // Obtener término de búsqueda
            const searchTerm = searchInput.value.toLowerCase();
            
            // Contador de resultados visibles
            let visibleCount = 0;
            
            // Aplicar filtros a cada fila
            allAssetRows.forEach(row => {
                const tipo = row.getAttribute('data-tipo');
                const marca = row.getAttribute('data-marca');
                const status = row.getAttribute('data-status');
                const desperfectos = row.getAttribute('data-desperfectos') || '';
                const name = row.cells[1].textContent.toLowerCase();
                const model = row.cells[3].textContent.toLowerCase();
                const asignadoA = row.cells[5].textContent; // Columna "Asignado a"
                
                // Verificar filtros de checkbox
                const tipoMatch = selectedTipos.length === 0 || selectedTipos.includes(tipo);
                const marcaMatch = selectedMarcas.length === 0 || selectedMarcas.includes(marca);
                
                // Verificar filtro de estado (excluyendo "Sin Asignar" que se maneja por separado)
                const estadosFiltrados = selectedStatus.filter(s => s !== 'Sin Asignar');
                const statusMatch = estadosFiltrados.length === 0 || estadosFiltrados.includes(status);
                
                // Verificar filtro de desperfectos (solo si está en mantenimiento y hay desperfectos seleccionados)
                let desperfectoMatch = true;
                if (status === 'En Mantenimiento' && selectedDesperfectos.length > 0) {
                    const desperfectosArray = desperfectos.split(',');
                    desperfectoMatch = selectedDesperfectos.some(desp => desperfectosArray.includes(desp));
                }
                
                // Verificacion filtro "Sin Asignar"
                const sinAsignarMatch = !sinAsignarSelected || (sinAsignarSelected && asignadoA.trim() === 'Sin Asignar');
                
                // Verificacion de búsqueda
                const searchMatch = searchTerm === '' || 
                                   name.includes(searchTerm) || 
                                   marca.toLowerCase().includes(searchTerm) || 
                                   model.includes(searchTerm);
                // Mostrar u ocultar fila según los filtros
                if (tipoMatch && marcaMatch && statusMatch && searchMatch && desperfectoMatch && sinAsignarMatch) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
                
                // Ocultar también la fila de detalles si existe
                const detailsRow = document.getElementById(`details-${row.getAttribute('data-id')}`);
                if (detailsRow) {
                    if (tipoMatch && marcaMatch && statusMatch && searchMatch && desperfectoMatch && sinAsignarMatch) {
                        detailsRow.style.display = 'none'; // Se mostrará solo al hacer clic
                    } else {
                        detailsRow.style.display = 'none';
                    }
                }
            });
            
            // Actualizar contador de resultados
            resultCount.textContent = `Mostrando ${visibleCount} de ${allAssetRows.length} activos`;
        }
        
        // Event Listeners
        applyFiltersBtn.addEventListener('click', applyFilters);
        
        resetFiltersBtn.addEventListener('click', function() {
            // Desmarcar todos los checkboxes
            document.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
            
            // Limpiar búsqueda
            searchInput.value = '';
            
            // Ocultar filtro de desperfectos
            desperfectosFilter.style.display = 'none';
            
            // Aplicar filtros (que mostrará todos)
            applyFilters();
        });
        
        searchButton.addEventListener('click', applyFilters);
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });
        
        // Mostrar/ocultar detalles al hacer clic
        document.querySelectorAll('.btn-details').forEach(button => {
            button.addEventListener('click', function() {
                const row = this.closest('.gen-row');
                const assetId = row.getAttribute('data-id');
                const detailsRow = document.getElementById(`details-${assetId}`);
                const detailsContent = detailsRow.querySelector('.details-content');
                
                // Si ya está cargado, solo alternar visibilidad
                if (detailsRow.style.display === 'table-row') {
                    detailsRow.style.display = 'none';
                    this.textContent = 'Ver detalles';
                    return;
                }
                
                // Si no está cargado, hacer petición AJAX
                if (detailsContent.innerHTML === '') {
                    fetch(`get_activo_detail.php?id=${assetId}`)
                        .then(response => response.text())
                        .then(data => {
                            detailsContent.innerHTML = data;
                            detailsRow.style.display = 'table-row';
                            this.textContent = 'Ocultar detalles';
                        });
                } else {
                    detailsRow.style.display = 'table-row';
                    this.textContent = 'Ocultar detalles';
                }
            });
        });
        
        // Código para el modal de eliminación
        const modal = document.getElementById("modal-eliminar");
        const form = document.getElementById("form-eliminar-activo");
        const modalAssetId = document.getElementById("modal-asset-id");

        // Abrir modal al hacer clic en cualquier botón eliminar
        document.addEventListener("click", function (e) {
            if (e.target && e.target.classList.contains("btn-eliminar")) {
                const assetId = e.target.getAttribute("data-asset-id");
                modalAssetId.value = assetId;
                modal.style.display = "block";
            }
        });

        // Cancelar modal
        document.querySelector(".btn-cancelar").addEventListener("click", function () {
            modal.style.display = "none";
        });

        // Cerrar modal con la X
        document.querySelector(".cerrar-modal").addEventListener("click", function () {
            modal.style.display = "none";
        });

        // Cerrar modal al hacer clic fuera
        window.addEventListener("click", function (e) {
            if (e.target === modal) {
                modal.style.display = "none";
            }
        });

        // Envío por AJAX
        form.addEventListener("submit", function (e) {
            e.preventDefault(); // Evita recargar

            const assetId = modalAssetId.value;

            fetch("get_activo_detail.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: `confirmar_eliminar=1&asset_id=${encodeURIComponent(assetId)}`
            })
            .then(response => response.text())
            .then(data => {
                // Eliminar la fila del DOM
                const row = document.querySelector(`tr[data-id='${assetId}']`);
                const detailRow = document.getElementById(`details-${assetId}`);
                if (row) row.remove();
                if (detailRow) detailRow.remove();
                
                // Actualizar la lista de filas
                const index = allAssetRows.findIndex(r => r.getAttribute('data-id') === assetId);
                if (index !== -1) {
                    allAssetRows.splice(index, 1);
                }

                // Actualizar contador
                resultCount.textContent = `Mostrando ${allAssetRows.length} activos`;

                // Cerrar el modal
                modal.style.display = "none";

                // Mostrar notificación
                alert("Activo eliminado correctamente");
            })
            .catch(error => {
                console.error("Error al eliminar:", error);
                alert("Hubo un error al intentar eliminar el activo.");
            });
        });
        toggleDesperfectosFilter(); 
        
    });
</script>
</body>
</html>