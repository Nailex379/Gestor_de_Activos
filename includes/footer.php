
<?php 
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$sessionActive = $auth->isLoggedIn();

function obtenerIPLocal() {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $comando = 'ipconfig | findstr /i "IPv4"';
        $output = shell_exec($comando);
        preg_match_all('/\b(?:192\.168|10\.|172\.(?:1[6-9]|2[0-9]|3[0-1]))\.\d+\.\d+\b/', $output, $matches);
        
        if (!empty($matches[0])) {
            return $matches[0][0];
        }
    }
    return 'No se encontró IP local';
}

$mi_ip_local = obtenerIPLocal();
$enlace = "http://$mi_ip_local/PHP_Pract/Gestor_de_Activos";

//generar codigo qr
$texto_codificado = urlencode($enlace);
$tamaño = 200;
$url_qr = "https://api.qrserver.com/v1/create-qr-code/?size={$tamaño}x{$tamaño}&data=" . urlencode($enlace);

$username = $auth->getUsername();
?>

<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-section">
            <h3>Gestor de Activos</h3>
            <p>Base de Datos para gestionar los activos, cuentas y licencias del departamento de Tecnologia.</p>
            <!-- <p>Enlace local: <?php //echo $enlace; ?></p> -->
            
        </div>

        <div class="footer-section">
            <h3>Enlaces</h3>
            <ul>
                <?php if($username == 'admin1'){
                echo'<li><a href="backup_adm.php">B-Up Admin</a></li>';}
                ?>
                <li><a href="#" id="qrEnlaceLink">QR Enlace</a></li>
                <!-- <li><a href="memory_test.php">Memory-Test<i class="fa-solid fa-gamepad"> </i> </a></li> -->
            </ul>
        </div>

        <div class="footer-section">
            <h3>Estado del Sistema</h3>
            <ul>
                <li><p>Conexión con la BD<i class="fa-solid <?php echo $conn ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i></p></li>
                <li><p>Estado de la Sesión<i class="fa-solid <?php echo $sessionActive ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i></p></li>
                <li><p>Usuario: <?php 
                        if ($username == 'admin1') {
                            echo 'Administrador';
                        } else {
                            echo htmlspecialchars($auth->getUsername());
                        }
                        
                        // Mostrar icono según el tipo de usuario
                        if ($username == 'admin') {
                            echo '<i class="fas fa-user-check" style="margin-left: 5px; color: #28a745;"></i>';
                        } elseif ($username == 'admin1') {
                            echo '<i class="fas fa-user-tie" style="margin-left: 5px; color:rgb(3, 197, 107);"></i>';
                        } elseif ($username == 'invitado') {
                            echo '<i class="fas fa-ghost" style="margin-left: 5px; color:rgb(0, 171, 184);"></i>';
                        } else {
                            echo '<i class="fas fa-user" style="margin-left: 5px; color: #6c757d;"></i>';
                        }
                        ?>
                    </p>
                </li>
            </ul>
        </div>
    </div>

    <!-- Modal para QR -->
    <div id="qrModal" class="modal-qr">
    <div class="modal-content-qr">
        <span class="close-modal">&times;</span>
        <h3>Código QR</h3>
        <?php if(isset($url_qr)): ?>
        <img src="<?php echo $url_qr; ?>" alt="Código QR" class="qr-image">
        <?php else: ?>
        <p>El código QR no está disponible en este momento.</p>
        <?php endif; ?>
        <br>
        <p style="color: #16213e;"><i class="fa-solid fa-triangle-exclamation fa-bounce" style="color: #FFD43B;"></i>Solo es accesible desde la red local.</p>

    </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; <?php echo date("Y"); ?> Gestor de Activos Tecnologicos de Rodsa,S.A</p>
    </div>
</footer>

<style>
    .site-footer {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    color: #e0e0e0;
    padding: 40px 0 0;
    /* margin-top: 50px; */
    border-top: 1px solid rgba(107, 84, 240, 0.3);
    grid-row: 3;
    }

    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 30px;
    }

    /* Secciones del footer */
    .footer-section h3 {
        color: #3498db;
        font-size: 1.2rem;
        margin-bottom: 20px;
        position: relative;
    }
    .footer-section p {
        color: #b0b0b0;
        font-size: 0.95rem;
        line-height: 1.6;
    }

    .footer-section h3::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: -8px;
        width: 50px;
        height: 2px;
        background: #3498db;
    }

    .footer-section ul {
        list-style: none;
        padding: 0;
    }

    .footer-section li {
        margin-bottom: 10px;
    }

    .footer-section a {
        color: #b0b0b0;
        text-decoration: none;
        transition: color 0.3s;
    }

    .footer-section a:hover {
        color: #3498db;
    }
    /*estilo de icono a i sin hover */
    .footer-section p i {
        color: #3498db;
        margin-right: 5px;
        margin-left: 5px;
        transition: color 0.3s;
    }
    .footer-section a i {
        color: #4fa0d6ff;
        margin-right: 5px;
        margin-left: 5px;
        transition: color 0.3s; 
    }
    /*estilo de icono a i en verde si hay conexion con la bd */
    .footer-section p i.fa-circle-check {
        color: #28a745;
    }
    /*estilo de icono a i en rojo si no hay conexion con la bd */
    .footer-section p i.fa-circle-xmark {
        color: #dc3545;
    }

    /* estilos para imágenes */
    .social-links {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-top: 20px;
    }

    .social-link {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: #b0b0b0;
        transition: all 0.3s ease;
        padding: 8px 12px;
        border-radius: 6px;
    }

    .social-link:hover {
        background: rgba(240, 84, 84, 0.1);
        color: #ffffff;
        transform: translateX(5px);
    }

    .social-icon {
        width: 24px;
        height: 24px;
        transition: transform 0.3s ease;
    }

    .social-link:hover .social-icon {
        transform: scale(1.1);
    }

    .social-name {
        font-size: 0.95rem;
        font-weight: 500;
    }


    /* Parte inferior */
    .footer-bottom {
        text-align: center;
        padding: 20px;
        margin-top: 40px;
        background: rgba(0, 0, 0, 0.2);
        font-size: 0.9rem;
        color: #888;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .footer-content {
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .footer-section {
            margin-bottom: 30px;
        }
    }

    @media (max-width: 600px) {
        .icon-img {
            width: 28px;
            height: 28px;
        }
        
        .social-icon {
            width: 36px;
            height: 36px;
        }
    }

    /*               Estilos para el modal de QR */

    .modal-qr {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.7);
    }

    .modal-content-qr {
        background-color: #fefefe;
        margin: 10% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 300px;
        border-radius: 8px;
        text-align: center;
        position: relative;
    }
    .modal-content-qr h3 {
        font-family: inherit;
        margin-top: 10;
        color:#3498db;
    }

    .close-modal {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        position: absolute;
        right: 15px;
        top: 5px;
    }

    .close-modal:hover,
    .close-modal:focus {
        color: red;
        text-decoration: none;
    }

    .qr-image {
        max-width: 100%;
        height: auto;
        margin-top: 15px;
    }

</style>

<script>
// JavaScript para controlar el modal
document.addEventListener('DOMContentLoaded', function() {
  var modal = document.getElementById('qrModal');
  var btn = document.getElementById('qrEnlaceLink');
  var span = document.getElementsByClassName('close-modal')[0];

  btn.onclick = function(e) {
    e.preventDefault();
    modal.style.display = 'block';
  }

  span.onclick = function() {
    modal.style.display = 'none';
  }

  window.onclick = function(event) {
    if (event.target == modal) {
      modal.style.display = 'none';
    }
  }
});
</script>


