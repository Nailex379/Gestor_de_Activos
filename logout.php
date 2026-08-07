<?php

include 'includes/BDcon.php';
include 'includes/Auth.php';

$auth = new Auth($conn);
$auth->logout();

// Usa la ruta absoluta definida en config.php
header('Location: login.php');

exit;
//mucho texto
?>