<?php
require_once 'BDcon.php';

if (isset($_GET['tabla']) && isset($_GET['columna']) && isset($_GET['q'])) {
    $tabla = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['tabla']); // Sanitiza
    $columna = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['columna']); // Sanitiza
    $q = $conn->real_escape_string($_GET['q']);

    // Solo permite algunas tablas y columnas específicas por seguridad
    $permitidas = [
        'tabletas' => ['marca', 'ubicacion'],
        'activos' => ['ubicacion', 'marca'],
        'usuarios' => ['cargo', 'marca_modelo_cel', 'marca_modelo_pc', 'dispositivoPc'],
        // aqui agrego los que hagan falta
    ];
    

    if (!isset($permitidas[$tabla]) || !in_array($columna, $permitidas[$tabla])) {
        http_response_code(403);
        echo json_encode(["error" => "Parámetros no permitidos."]);
        exit;
    }

    $sql = "SELECT DISTINCT $columna FROM $tabla WHERE $columna LIKE '%$q%' LIMIT 5";
    $result = $conn->query($sql);

    $sugerencias = [];
    while ($row = $result->fetch_assoc()) {
        $sugerencias[] = $row[$columna];
    }

    header('Content-Type: application/json');
    echo json_encode($sugerencias);
}
?>
