<?php
require_once 'BDcon.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subir_inmediato']) && isset($_POST['activo_id'])) {
    $id_activo = intval($_POST['activo_id']);
    $uploadDir = "../assets/images/activos_img_pdf/";

    foreach ($_FILES['nuevos_archivos']['tmp_name'] as $index => $tmpPath) {
        $originalName = $_FILES['nuevos_archivos']['name'][$index];
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $newName = "archivo_" . uniqid() . "." . $ext;
        $destPath = $uploadDir . $newName;

        if (move_uploaded_file($tmpPath, $destPath)) {
            $insert = $conn->prepare("INSERT INTO activos_archivos (activo_id, nombre_archivo, ruta_archivo) VALUES (?, ?, ?)");
            $insert->bind_param("iss", $id_activo, $originalName, $destPath);
            $insert->execute();
        }
    }

    echo "ok";
}
