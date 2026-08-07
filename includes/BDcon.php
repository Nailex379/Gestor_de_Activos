<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "gestor_activosdb";
$confailed = "Conexión fallida";
$consuccess = "Conexión exitosa";

// conexión a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

  // verifica la conexión
if ($conn->connect_error) {
  die($confailed.": " . $conn->connect_error);
  echo "<p style='color:crimson; font-size: 20px;'>".$confailed.": ".$conn->connect_error."</p> <br>";
}
  //echo "<p class=conexionexitosa>".$consuccess."</p> <br>";

?>