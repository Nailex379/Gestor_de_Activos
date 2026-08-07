<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Verifica si es admin1
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
// Redirigir a la página de inicio si es invitado y no es administrador

$sql = "
    SELECT 
        cl.Id, 
        cl.nombre, 
        cl.cedula,
        (EXISTS (SELECT 1 FROM activos a WHERE a.asignado_a = cl.nombre AND a.tipo IN ('Laptop', 'Desktop'))) AS tiene_pc,
        (EXISTS (SELECT 1 FROM activos a WHERE a.asignado_a = cl.nombre AND a.tipo = 'Celular')) AS tiene_celular
    FROM 
        usuarios cl
"; 

// FILTRO DE BÚSQUEDA (SI EXISTE)
// Esta lógica ahora se ejecuta ANTES de la consulta principal.
$where = [];
$params = [];
$types = '';

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchTerm = '%' . $_GET['search'] . '%';
    // Se busca en el nombre o la cédula de la tabla `usuarios` (cl).
    $where[] = "(cl.nombre LIKE ? OR cl.cedula LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss'; 
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

// ORDENAMIENTO
$sql .= " ORDER BY cl.nombre ASC";

// PREPAR Y EJECUTAr LA CONSULTA UNA SOLA VEZ
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuentas y Licencias</title>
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
            min-width: 1000px;
        }
    </style>
</head>
<body>
    <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'eliminado'): ?>
    <div class="alert alert-success text-center" id="mensaje-exito">
        ✅ Usuario eliminado correctamente.
    </div>
    <?php endif; ?>

    <?php include 'includes/header.php'; ?>

    <div class="main-container">
        <h2 class="section-title"><i class="fa-solid fas fa-book"></i> Lista de Usuarios</h2>
        
        <div class="filters-section">
            <form class="filter-form" method="GET" action="">
                <div class="filter-group">
                    <label for="search">Buscar Usuario:</label>
                    <input type="text" id="search" name="search" placeholder="Nombre o Cédula"
                           value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                </div>
                <button type="submit" class="btn-filter">
                    <i class="fas fa-search"></i> Buscar
                </button>
                <a href="general.php" class="btn-reset"><i class="fas fa-undo"></i> Limpiar</a>
                <?php if($isAdmin): ?>
                <a href="agregaruser.php" class="btn-add">
                    <i class="fas fa-plus"></i> Agregar Usuario
                </a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="gen-table">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Cédula</th>
                        <th class="text-center">PC Asignada</th>
                        <th class="text-center">Celular Asignado</th>
                        <?php if(!$isGuest): ?>
                        <th class="text-center">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // MOSTRAR LOS RESULTADOS DE LA CONSULTA YA EJECUTADA
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()): ?>
                            <tr class='gen-row' >
                                <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($row['cedula']); ?></td>
                                <td class="text-center">
                                    <?php // Ahora verificamos la columna virtual `tiene_pc` que devuelve 1 (true) o 0 (false) ?>
                                    <?php if($row['tiene_pc']): ?>
                                        <i class="fas fa-check" style="color: green;"></i>
                                    <?php else: ?>
                                        <i class="fas fa-times" style="color: red;"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php // Hacemos lo mismo para la columna `tiene_celular` ?>
                                    <?php if($row['tiene_celular']): ?>
                                        <i class="fas fa-check" style="color: green;"></i>
                                    <?php else: ?>
                                        <i class="fas fa-times" style="color: red;"></i>
                                    <?php endif; ?>
                                </td>
                                <?php if(!$isGuest): ?>
                                <td class="actions alinear-centro">
                                    <a href="mostrardatos.php?id=<?php echo $row['Id']; ?>" class="btn-details">
                                        <i class="fas fa-eye"></i> Ver Detalles
                                    </a>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile;
                    } else {
                        // Si no hay filas, se muestra el mensaje de "no encontrados".
                        // Se ajusta el `colspan` a 5 si el usuario no es invitado, o 4 si lo es.
                        $colspan = $isGuest ? 4 : 5;
                        echo "<tr><td colspan='{$colspan}'>No se encontraron registros</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script>
        setTimeout(function() {
            var mensaje = document.getElementById('mensaje-exito');
            if (mensaje) {
                mensaje.style.transition = 'opacity 0.5s ease';
                mensaje.style.opacity = '0';
                setTimeout(() => mensaje.remove(), 500); // Elimina el elemento después del desvanecido
            }
        }, 3000); // 3000 milisegundos = 3 segundos
    </script>
</body>
</html>