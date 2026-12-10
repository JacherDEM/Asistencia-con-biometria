<?php
$conn = new mysqli("localhost", "root", "1234", "gestion_asistencia");
if ($conn->connect_error) { die("Error de conexión database"); }
?>