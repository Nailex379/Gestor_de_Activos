<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Procesar eliminación si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_eliminar'])) {
    // Verificar que el usuario sea admin1 antes de eliminar
    if ($auth->getUsername() !== 'admin1') {
        header("Location: activos.php?error=No tienes permisos para esta acción");
        exit();
    }

    $assetId = $conn->real_escape_string($_POST['asset_id']);
    
    // Iniciar transacción para asegurar la integridad de los datos
    $conn->begin_transaction();
    
    try {
        // Eliminar archivos físicos y registros de la base de datos
        $sqlArchivos = "SELECT ruta_archivo FROM activos_archivos WHERE activo_id = $assetId";
        $resultArchivos = $conn->query($sqlArchivos);
        
        if ($resultArchivos->num_rows > 0) {
            while ($archivo = $resultArchivos->fetch_assoc()) {
                $rutaArchivo = $archivo['ruta_archivo'];
                if (file_exists($rutaArchivo)) {
                    unlink($rutaArchivo); 
                }
            }
            
            // Eliminar registros de archivos en la base de datos
            $deleteArchivos = $conn->query("DELETE FROM activos_archivos WHERE activo_id = $assetId");
            if (!$deleteArchivos) {
                throw new Exception("Error al eliminar archivos: " . $conn->error);
            }
        }
        
        // Eliminar el activo principal
        $deleteActivo = $conn->query("DELETE FROM activos WHERE id = $assetId");
        if (!$deleteActivo) {
            throw new Exception("Error al eliminar activo: " . $conn->error);
        }
        
        // Confirmar transacción
        $conn->commit();
        
            // Si es una solicitud AJAX, solo responder con texto
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                echo "Eliminado";
                exit;
            }

            // Redirigir con mensaje de éxito
            header("Location: activos.php?success=Activo eliminado correctamente");
            exit();
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conn->rollback();
        header("Location: activos.php?error=Error al eliminar el activo: " . $e->getMessage());
        exit();
    }
}

if (isset($_GET['id'])) {
    $assetId = $conn->real_escape_string($_GET['id']);
    $sql = "SELECT * FROM activos WHERE id = $assetId";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $asset = $result->fetch_assoc();

        if ($asset['tipo'] === 'Celular') {
            echo "<div class='asset-details-container'>";
            echo "<div class='detail-group'><label>Número de Serie / IMEI:</label><span>{$asset['numero_serie']} </span></div>";
            echo "<div class='detail-group'><label>Número de Teléfono:</label><span>{$asset['num_cel']} </span></div>";
            echo "<div class='detail-group'><label>Plan Contratado:</label><span>{$asset['plan_cel']} </span></div>";
            echo "<div class='detail-group'><label>Cuenta Asociada:</label><span>{$asset['cuenta_cel']}</span></div>";
            echo "<div class='detail-group'><label>Asignado a:</label><span>{$asset['asignado_a']}</span></div>";
            echo "</div>";
        }
        echo "<div class='asset-details-container'>";
        echo "<div class='detail-group'><label>Número de Serie:</label><span>{$asset['numero_serie']}</span></div>";
        echo "<div class='detail-group'><label>Fecha de Compra:</label><span>{$asset['fecha_compra']}</span></div>";
        echo "<div class='detail-group'><label>Costo de Compra:</label><span>\${$asset['costo_compra']}</span></div>";
        echo "<div class='detail-group'><label>Ubicación:</label><span>{$asset['ubicacion']}</span></div>";
        echo "<div class='detail-group'><label>Notas:</label><span>{$asset['notas']}</span></div>";
        echo "<div class='detail-group'><label>Cantidad:</label><span>{$asset['cantidad']}</span></div>";
        if($asset['status'] === 'En Mantenimiento'){
            echo "<div class='detail-group'><label>Fecha de Mantenimiento:</label><span>{$asset['fecha_mantenimiento']}</span></div>";
  
            $sqlDesperfectos = "
                SELECT d.tipo_desp 
                FROM activos_desperfectos ad
                JOIN desperfectos d ON ad.id_desper = d.id_desp
                WHERE ad.id_activo = $assetId";
                
            $resultDesperfectos = $conn->query($sqlDesperfectos);
            if ($resultDesperfectos->num_rows > 0) {
                echo "<div class='detail-group'><label>Desperfectos Reportados:</label><span>";
                echo "<ul class='desperfectos-list'>";
                while ($desperfecto = $resultDesperfectos->fetch_assoc()) {
                    echo "<li>" . htmlspecialchars($desperfecto['tipo_desp']) . "</li>";
                }
                echo "</ul></span></div>";
            }
        } 
        
        // Mostrar archivos relacionados (PDFs o imágenes)
        $archivosQuery = "SELECT nombre_archivo, ruta_archivo, tipo FROM activos_archivos WHERE activo_id = $assetId";
        $archivosResult = $conn->query($archivosQuery);

        if ($archivosResult->num_rows > 0) {
            echo "<div class='detail-group'><label>Archivos Adjuntos:</label><div class='archivo-container'>";
            
            while ($archivo = $archivosResult->fetch_assoc()) {
                $ruta = htmlspecialchars($archivo['ruta_archivo']);
                $tipo = $archivo['tipo'];
 
                if (strpos($tipo, 'image') === 0) {
                    echo "<div class='archivo-item'>";
                    echo "<a href='./$ruta' target='_blank'><img src='./$ruta' alt='Imagen' class='archivo-img-thumb'></a>";
                    echo "</div>";
                } elseif ($tipo === 'application/pdf') {
                    echo "<div class='archivo-item'>";
                    echo "<a href='$ruta' target='_blank'>";
                    echo "<i class='fas fa-file-pdf'></i><br>";
                    echo htmlspecialchars($archivo['nombre_archivo']);
                    echo "</a>";
                    echo "</div>";
                }
            }

            echo "</div></div>";
        }

        // Botones de acción
        echo "<div class='detail-actions'>";
        if (htmlspecialchars($auth->getUsername()) === 'admin1') {
            echo "<a href='editaractivo.php?id={$assetId}' class='btn-editar'>Editar</a>";
            echo "<button type='button' class='btn-eliminar' data-asset-id='{$assetId}'>Eliminar</button>";
        }
        echo "</div>";
        echo "</div>";
        

echo '
<script>
</script>';

    } else {
        echo "<p>No se encontró el activo solicitado</p>";
    }
}
?>