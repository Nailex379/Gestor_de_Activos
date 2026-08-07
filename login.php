<?php
include 'includes/BDcon.php';
include 'includes/Auth.php';

$auth = new Auth($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar si es un login normal o como invitado
    if (isset($_POST['guest_login'])) {
        $username = 'invitado';
        $password = 'u2345';
    } else {
        $username = $conn->real_escape_string($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
    }
    
    if ($auth->login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = "Credenciales incorrectas";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">

    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #2980b9;
            --light-color: #ecf0f1;
            --error-color: #e74c3c;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }
        
        body {
            background-color: #b7c7ca;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .login-container {
            width: 100%;
            max-width: 400px;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--secondary-color);
        }
        
        .logo {
            width: 80px;
            margin-bottom: 20px;
        }
        
        h1 {
            color: var(--primary-color);
            margin-bottom: 30px;
            font-size: 1.8rem;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-color);
            font-weight: 600;
        }
        
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s;
            background-color:rgb(162, 168, 168);
        }
        
        input:focus {
            border-color: var(--secondary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        
        .btn:hover {
            background: var(--accent-color);
        }
        
        .btn-guest {
            background: #7f8c8d;
            margin-top: 15px;
        }
        
        .btn-guest:hover {
            background: #616a6b;
        }
        
        .error-message {
            color: var(--error-color);
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .footer-text {
            margin-top: 20px;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .footer-text a {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 600;
        }
        canvas {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 9999;
            pointer-events: none;
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
                margin: 0 15px;
            }
        }

 
    </style>

</head>
<body>
    <!-- Fondo de partículas -->
    <canvas id="trail"></canvas>

    <div class="login-container">
        <img src="./assets/images/CRSA.jpeg" alt="Logo" class="logo">
        <h1>Iniciar Sesión</h1>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        
        <form method="POST">
            <div class="form-group">
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn">Ingresar</button>
        </form>
        
        <form method="POST">
            <input type="hidden" name="guest_login" value="1">
            <button type="submit" class="btn btn-guest">Ingresar como invitado</button>
        </form>
        
        <p class="footer-text">¿Problemas para ingresar? <a href="mailto:ajeo.projects507@gmail.com?subject=Problemas%20de%20acceso%20Gestor%20de%20Activos&body=Hola,%20tengo%20problemas%20para%20ingresar%20al%20sistema">
        Contactar soporte
    </a>
</p>
    </div>

<!-- Script para el fondo de partículas -->
<script>
  const canvas = document.getElementById('trail');
  const ctx = canvas.getContext('2d');

  let width = canvas.width = window.innerWidth;
  let height = canvas.height = window.innerHeight;

  window.addEventListener('resize', () => {
    width = canvas.width = window.innerWidth;
    height = canvas.height = window.innerHeight;
  });

  const particles = [];
  let hue = 0; // Para cambiar el color dinámicamente

  document.addEventListener('mousemove', e => {
    for (let i = 0; i < 3; i++) {
      particles.push({
        x: e.clientX,
        y: e.clientY,
        radius: Math.random() * 3 + 1,
        opacity: 1,
        vx: (Math.random() - 0.5) * 1,
        vy: (Math.random() - 0.5) * 1,
        color: `hsl(${hue}, 100%, 70%)`
      });
    }
  });

  function draw() {
    ctx.clearRect(0, 0, width, height);
    hue += 1; // Cambia el tono en cada frame

    for (let i = 0; i < particles.length; i++) {
      const p = particles[i];
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
      ctx.fillStyle = `hsla(${hue}, 100%, 70%, ${p.opacity})`;
      ctx.fill();

      p.x += p.vx;
      p.y += p.vy;
      p.opacity -= 0.02;

      if (p.opacity <= 0) {
        particles.splice(i, 1);
        i--;
      }
    }

    requestAnimationFrame(draw);
  }

  draw();
</script>
</body>
</html>