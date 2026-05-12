<?php
require_once 'config/conexion.php';
verificarAdmin();

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guardar'])) {
        $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
        $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
        $password = mysqli_real_escape_string($conexion, $_POST['password']);
        $rol = $_POST['rol'];
        
        $query = "INSERT INTO usuarios (nombre, correo, password, rol) VALUES ('$nombre', '$correo', '$password', '$rol')";
        mysqli_query($conexion, $query);
        
        header("Location: usuarios.php?msg=Creado");
        exit();
    } elseif (isset($_POST['editar'])) {
        $id = $_POST['id'];
        $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
        $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
        $rol = $_POST['rol'];
        
        if (!empty($_POST['password'])) {
            $password = mysqli_real_escape_string($conexion, $_POST['password']);
            $query = "UPDATE usuarios SET nombre='$nombre', correo='$correo', password='$password', rol='$rol' WHERE id_usuario=$id";
        } else {
            $query = "UPDATE usuarios SET nombre='$nombre', correo='$correo', rol='$rol' WHERE id_usuario=$id";
        }
        mysqli_query($conexion, $query);
        
        header("Location: usuarios.php?msg=Editado");
        exit();
    }
}

// Eliminar usuario
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    mysqli_query($conexion, "UPDATE usuarios SET estado=0 WHERE id_usuario=$id");
    header("Location: usuarios.php?msg=Eliminado");
    exit();
}

// Obtener datos para editar
$usuarioEditar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $result = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id_usuario = $id");
    $usuarioEditar = mysqli_fetch_assoc($result);
}

// Listar usuarios
$usuarios = mysqli_query($conexion, "SELECT * FROM usuarios WHERE estado=1 ORDER BY id_usuario");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios - Sistema de Baloncesto</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <h1>🏀 Sistema de Baloncesto - Admin</h1>
        <div class="nav-links">
            <a href="dashboard.php">Inicio</a>
            <a href="equipos.php">Equipos</a>
            <a href="jugadores.php">Jugadores</a>
            <a href="partidos.php">Partidos</a>
            <a href="estadisticas.php">Estadísticas</a>
            <a href="resultados.php">Resultados</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="logout.php">Cerrar Sesión</a>
        </div>
    </div>
    
    <div class="container">
        <h2>Gestión de Usuarios</h2>
        
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success">Usuario <?php echo $_GET['msg']; ?> correctamente</div>
        <?php endif; ?>
        
        <div class="form-container">
            <h3><?php echo $usuarioEditar ? 'Editar' : 'Nuevo'; ?> Usuario</h3>
            <form method="POST">
                <?php if($usuarioEditar): ?>
                    <input type="hidden" name="id" value="<?php echo $usuarioEditar['id_usuario']; ?>">
                    <input type="hidden" name="editar" value="1">
                <?php else: ?>
                    <input type="hidden" name="guardar" value="1">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="nombre" required value="<?php echo $usuarioEditar['nombre'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>Correo</label>
                    <input type="email" name="correo" required value="<?php echo $usuarioEditar['correo'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" <?php echo !$usuarioEditar ? 'required' : ''; ?> placeholder="<?php echo $usuarioEditar ? 'Dejar en blanco para no cambiar' : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Rol</label>
                    <select name="rol">
                        <option value="usuario" <?php echo ($usuarioEditar['rol'] ?? '') == 'usuario' ? 'selected' : ''; ?>>Usuario</option>
                        <option value="admin" <?php echo ($usuarioEditar['rol'] ?? '') == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>
                <button type="submit"><?php echo $usuarioEditar ? 'Actualizar' : 'Guardar'; ?></button>
                <?php if($usuarioEditar): ?>
                    <a href="usuarios.php" style="display: inline-block; margin-top: 10px;">Cancelar</a>
                <?php endif; ?>
            </form>
        </div>
        
        <h3>Listado de Usuarios</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Fecha Registro</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while($usuario = mysqli_fetch_assoc($usuarios)): ?>
                <tr>
                    <td><?php echo $usuario['id_usuario']; ?></td>
                    <td><?php echo $usuario['nombre']; ?></td>
                    <td><?php echo $usuario['correo']; ?></td>
                    <td><?php echo $usuario['rol']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?></td>
                    <td>
                        <a href="?editar=<?php echo $usuario['id_usuario']; ?>" class="btn-edit">Editar</a>
                        <?php if($usuario['id_usuario'] != $_SESSION['usuario_id']): ?>
                            <a href="?eliminar=<?php echo $usuario['id_usuario']; ?>" class="btn-delete" onclick="return confirm('¿Eliminar este usuario?')">Eliminar</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>