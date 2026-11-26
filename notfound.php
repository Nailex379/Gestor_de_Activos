        
<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página no encontrada - 404</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
</head>
<body>

    <main class="container-404">
        <div class="icon-box">
            <i class="fa-regular fa-compass"></i>
        </div>
        <h1 class="error-code">404</h1>
        <h2 class="error-title">¡Ups! Parece que te has perdido</h2>
        <p class="error-message">
            La página que buscas no existe, ha sido movida o la dirección es incorrecta.
        </p>
        <a href="index.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Volver al Inicio
        </a>
    </main>

<style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'Inter', sans-serif;
        background-color: #f8fafc;
        color: #1e293b;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
    }

    .container-404 {
        background-color: #ffffff;
        padding: 48px 36px;
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.02);
        border: 1px solid #e2e8f0;
        max-width: 440px;
        width: 100%;
        text-align: center;
    }

    .icon-box {
        width: 64px;
        height: 64px;
        background-color: #eff6ff;
        color: #3b82f6;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 28px;
        margin: 0 auto 20px;
    }

    .error-code {
        font-size: 80px;
        font-weight: 800;
        line-height: 1;
        letter-spacing: -2px;
        color: #0f172a;
        margin-bottom: 12px;
    }

    .error-title {
        font-size: 20px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 10px;
    }

    .error-message {
        font-size: 15px;
        color: #64748b;
        line-height: 1.6;
        margin-bottom: 32px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 24px;
        background-color: #2563eb;
        color: #ffffff;
        font-size: 15px;
        font-weight: 600;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .back-link:hover {
        background-color: #1d4ed8;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
    }

    .back-link:active {
        transform: translateY(0);
    }
</style>

</body>
</html>