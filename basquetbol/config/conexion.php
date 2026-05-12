<?php
session_start();

$host = "localhost";
$user = "root";
$clave = "";
$bd = "bd_basquetbol";

// Conexión con MySQLi
$conexion = mysqli_connect($host, $user, $clave, $bd);

if (mysqli_connect_errno()) {
    echo "No se pudo conectar a la base de datos";
    exit();
}

mysqli_set_charset($conexion, "utf8");

// Función para verificar sesión
function verificarSesion() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: index.php");
        exit();
    }
}

// Función para verificar rol admin
function verificarAdmin() {
    verificarSesion();
    if ($_SESSION['rol'] != 'admin') {
        header("Location: dashboard.php");
        exit();
    }
}
?>