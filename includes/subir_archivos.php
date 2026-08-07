<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

$response = ['status' => 'error', 'message' => 'No se subieron archivos.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_activo']) && isset($_FILES['archivos'])) {
    $id_activo = intval($_POST['id_activo']);
    $uploadDir = 'assets/images/activos_img_pdf/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedMimeTypes = [
        'image/jpeg', 'image/png', 'application/pdf',
        'application/x-pdf', 'application/acrobat',
        'applications/vnd.pdf', 'text/pdf', 'text/x-pdf'
    ];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'gif'];

    // Contar cuántos archivos hay actualmente
    $q = $conn->prepare("SELECT COUNT(*) AS total FROM activos_archivos WHERE activo_id = ?");
    $q->bind_param("i", $id_activo);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    $existentes = (int) $r['total'];
    $q->close();

    $archivos = $_FILES['archivos'];
    $subidos = 0;

    for ($i = 0; $i < count($archivos['name']); $i++) {
        if ($existentes + $subidos >= 3) {
            break;
        }

        if ($archivos['error'][$i] === UPLOAD_ERR_OK) {
            $fileName = basename($archivos['name'][$i]);
            $fileTmp = $archivos['tmp_name'][$i];
            $fileType = mime_content_type($fileTmp);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (in_array($fileType, $allowedMimeTypes) && in_array($ext, $allowedExtensions)) {
                $fechaSubida = date('Y-m-d_H-i-s');
                $newFileName = "Archivo_(ID-{$id_activo})_{$fechaSubida}.{$ext}";
                $destino = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmp, $destino)) {
                    $stmt = $conn->prepare("INSERT INTO activos_archivos (activo_id, nombre_archivo, ruta_archivo, tipo) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("isss", $id_activo, $fileName, $destino, $fileType);
                    $stmt->execute();
                    $stmt->close();
                    $subidos++;
                }
            }
        }
    }

    if ($subidos > 0) {
        $response = ['status' => 'success', 'message' => "Se subieron $subidos archivo(s)."];
    } else {
        $response['message'] = "No se subió ningún archivo válido o ya alcanzaste el límite.";
    }
}

header('Content-Type: application/json');
echo json_encode($response);
