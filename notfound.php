        
<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
// - - - - - - - - - - - - - - - - - -⬆️ LINEAS INBORRABLES PARA PRUEBAS ⬆️- - - - - - - - - - - - - - - - - - - 


?>
   
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagina no Encontrada</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>
<!-- pagina no encontrada 404 volver a index.php -->
    <div class="container-404">
        <h1 class="error-code">404</h1>
        <p class="error-message">Página no encontrada</p>
        <a href="index.php" class="back-link">Volver al Inicio</a>
    </div>
<style>
    body {
        font-family: 'Inter', sans-serif;
        background-color: #f4f4f4;
        margin: 0;
        padding: 0;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        text-align: center;
    }
    .container-404 {
        background-color: #fff;
        padding: 40px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .error-code {
        font-size: 72px;
        color: #e74c3c;
        margin: 0;
    }
    .error-message {
        font-size: 24px;
        color: #333;
        margin: 10px 0 20px;
    }
    .back-link {
        display: inline-block;
        padding: 10px 20px;
        background-color: #3498db;
        color: #fff;
        text-decoration: none;
        border-radius: 4px;
        transition: background-color 0.3s ease;
    }
    .back-link:hover {
        background-color: #2980b9;
    }
</style>
</body>
</html>
