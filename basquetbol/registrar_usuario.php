<?php
require_once 'config/conexion.php';  // 👈 Cambiado de 'conn' a 'conexion'

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);  // 👈 $conexion
    $correo = mysqli_real_escape_string($conexion, $_POST['correo']);  // 👈 $conexion
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validar contraseñas
    if ($password !== $confirm_password) {
        header("Location: registro.php?error=Las contraseñas no coinciden");
        exit();
    }
    
    if (strlen($password) < 6) {
        header("Location: registro.php?error=La contraseña debe tener al menos 6 caracteres");
        exit();
    }
    
    // Verificar si el correo ya existe
    $check_email = "SELECT id_usuario FROM usuarios WHERE correo = '$correo'";
    $result = mysqli_query($conexion, $check_email);  // 👈 $conexion
    
    if (mysqli_num_rows($result) > 0) {
        header("Location: registro.php?error=El correo electrónico ya está registrado");
        exit();
    }
    
    // Procesar la foto
    $foto_nombre = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $carpeta_destino = "uploads/";
        
        if (!file_exists($carpeta_destino)) {
            mkdir($carpeta_destino, 0777, true);
        }
        
        $extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nombre = time() . "_" . uniqid() . "." . $extension;
        $ruta_destino = $carpeta_destino . $foto_nombre;
        
        $tipos_permitidos = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['foto']['type'], $tipos_permitidos)) {
            move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_destino);
        } else {
            header("Location: registro.php?error=Solo se permiten imágenes JPG, JPEG o PNG");
            exit();
        }
    }
    
    // Encriptar contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar usuario con foto
    $sql = "INSERT INTO usuarios (nombre, correo, password, foto, rol, estado) 
            VALUES ('$nombre', '$correo', '$password_hash', '$foto_nombre', 'usuario', 1)";
    
    if (mysqli_query($conexion, $sql)) {  // 👈 $conexion
        header("Location: registro.php?success=1");
    } else {
        header("Location: registro.php?error=Error al registrar: " . mysqli_error($conexion));  // 👈 $conexion
    }
    
    mysqli_close($conexion);  // 👈 $conexion
} else {
    header("Location: registro.php");
    exit();
}
?>