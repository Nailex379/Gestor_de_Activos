<?php
require_once 'BDcon.php';
require_once 'Auth.php';

$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$tabletId = $_POST['tabletId'] ?? null;
$newStatus = $_POST['newStatus'] ?? null;
$notes = $_POST['statusNotes'] ?? '';

if (!$tabletId || !$newStatus) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

try {
    // Actualizar el estado en la base de datos
    $stmt = $conn->prepare("UPDATE tabletas SET estado = ?, notas = ? WHERE id = ?");
    $stmt->bind_param("ssi", $newStatus, $notes, $tabletId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se realizaron cambios']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}