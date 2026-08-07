<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();


//verificar si es invitado
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
// Ruta del archivo donde se guardarán las notas
$notasArchivo = 'notas.txt';

// Si se envió el formulario, guardar las notas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nota'])) {
    file_put_contents($notasArchivo, $_POST['nota']);
}

// Leer el contenido actual (si existe)
$notaGuardada = file_exists($notasArchivo) ? file_get_contents($notasArchivo) : '';

// Manejo de la solicitud AJAX para guardar notas automáticamente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nota']) && isset($_POST['autosave'])) {
    file_put_contents('notas.txt', $_POST['nota']);
    exit('guardado'); // Respuesta para JS
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio del Gestor</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    
</head>
<body>
 <?php include 'includes/header.php'; ?>  


<div class="grid-container">
    <h1>Gestor de Activos</h1>
    <div class="grid-item blur-out">
        <h2><i class="fa-solid fas fa-boxes"></i>Activos</h2>
        <p>Activos del Area de Tenología.</p>
        <a href="activos.php" class="btn">Ver Activos</a>
    </div>
    <div class="grid-item">
        <h2><i class="fa-solid fa-tablet-alt"></i>Tablets</h2>
        <p>Datos de las tablets.</p>
        <a href="tablets.php" class="btn">Ver tablets</a>
    </div>
    <div class="grid-item">
        <h2><i class="fa-solid fas fa-book"></i>Cuentas y Equipos</h2>
        <p>Datos de Equipos y Correos </p>
        <a href="general.php" class="btn">Ver Datos Generales</a>
    </div>
    <?php if (!$isGuest): ?>
    <div class="grid-item">
        <h2><i class="fa-solid fas fa-id-badge"></i>Licencias</h2>
        <p>Licencias de Softwares.</p>
        <a href="licencias.php" class="btn">Ver Licencias</a>
    </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
    <div class="grid-item">
        <h2><i class="fa-solid fas fa-tachometer-alt"></i>Dashboard</h2>
        <p>Panel de control.</p>
        <a href="dashboard.php" class="btn">Ir al Dashboard</a>
    </div>
    <div class="grid-item">
        <h2><i class="fa-solid fa-file-csv"></i>información directa</h2>
        <p>Visualiza y exporta datos sin procesar.</p>
        <a href="datos_crudos.php" class="btn">Ver los datos</a>
    </div>
    <?php endif; ?>


</div>

      <?php if ($isAdmin): ?>
      <div class="nota-container">
          <h2><i class="fa-solid fa-clipboard"></i> Notas</h2>
          <form method="POST">
              <textarea name="nota" rows="10" placeholder="Escribe tus notas aquí..."><?= htmlspecialchars($notaGuardada) ?></textarea>
              <br>
              <button type="submit" class="btn">Guardar Nota</button>
          </form>
          <div id="guardado-msg" style="display:none; color:green;">Guardado ✔️</div>
      </div>
      



      <?php endif; ?>

<?php include 'includes/footer.php'; ?>


<script>
const textarea = document.querySelector('textarea[name="nota"]');
const form = document.querySelector('form');

// Guardar automáticamente al salir de la página o cambiar de pestaña
window.addEventListener('beforeunload', () => {
    if (textarea.value.trim() !== '') {
        navigator.sendBeacon('', new URLSearchParams({
            nota: textarea.value,
            autosave: '1'
        }));
    }
});

// Guardar sin recargar al presionar el botón
form.addEventListener('submit', function(e) {
    e.preventDefault(); // Evita recargar
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            nota: textarea.value,
            autosave: '1'
        })
    })
    .then(res => res.text())
    .then(data => {
    const msg = document.getElementById('guardado-msg');
    msg.style.display = 'block';
    setTimeout(() => msg.style.display = 'none', 3000);
    })
    
});



textarea.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        // Esperar al siguiente tick para insertar emoji
        setTimeout(() => {
            const pos = textarea.selectionStart;
            const val = textarea.value;
            const before = val.substring(0, pos);
            const after = val.substring(pos);

            // Si el usuario presionó Enter, insertar emoji en la nueva línea
            if (before.endsWith('\n')) {
                const nuevaNota = before + '💠 ' + after;
                textarea.value = nuevaNota;

                // Mover el cursor justo después del emoji
                const nuevaPos = pos + 3; // "💠 " son 3 caracteres
                textarea.setSelectionRange(nuevaPos, nuevaPos);
            }
        }, 0);
    }
});

</script>

</body>
</html>