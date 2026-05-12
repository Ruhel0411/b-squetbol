<?php
require_once 'header.php';
require_once 'config/conexion.php';
verificarSesion();

$id_usuario = $_SESSION['usuario_id'];
$mensaje = '';
$error = '';

// Obtener datos actuales del usuario
$query = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id_usuario = $id_usuario");
$usuario = mysqli_fetch_assoc($query);
$foto_actual = $usuario['foto'] ? 'uploads/' . $usuario['foto'] : 'img/default-avatar.png';

// Procesar actualización de foto
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        
        // Crear carpeta si no existe
        if (!file_exists('uploads/')) {
            mkdir('uploads/', 0777, true);
        }
        
        $extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $tipos_permitidos = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($extension), $tipos_permitidos)) {
            $nuevo_nombre = time() . "_" . $id_usuario . "." . $extension;
            $ruta_destino = 'uploads/' . $nuevo_nombre;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_destino)) {
                // Eliminar foto anterior si existe y no es la default
                if ($usuario['foto'] && file_exists('uploads/' . $usuario['foto'])) {
                    unlink('uploads/' . $usuario['foto']);
                }
                
                // Actualizar base de datos
                $foto_nombre = mysqli_real_escape_string($conexion, $nuevo_nombre);
                $update = mysqli_query($conexion, "UPDATE usuarios SET foto = '$foto_nombre' WHERE id_usuario = $id_usuario");
                
                if ($update) {
                    $mensaje = "¡Foto de perfil actualizada correctamente!";
                    // Recargar datos del usuario
                    $query = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id_usuario = $id_usuario");
                    $usuario = mysqli_fetch_assoc($query);
                    $foto_actual = 'uploads/' . $usuario['foto'];
                } else {
                    $error = "Error al actualizar la base de datos";
                }
            } else {
                $error = "Error al subir la imagen";
            }
        } else {
            $error = "Solo se permiten archivos JPG, JPEG, PNG o GIF";
        }
    } else {
        $error = "Por favor selecciona una imagen";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Foto de Perfil | BasketAdmin</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .perfil-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .perfil-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            color: white;
        }

        .perfil-header h2 {
            margin: 0;
            font-size: 24px;
        }

        .perfil-header p {
            margin: 5px 0 0;
            opacity: 0.9;
        }

        .perfil-body {
            padding: 40px;
        }

        .foto-actual {
            text-align: center;
            margin-bottom: 30px;
        }

        .foto-actual img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .info-usuario {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .info-usuario h3 {
            margin: 0 0 5px;
            color: #333;
        }

        .info-usuario p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }

        .input-foto {
            margin-bottom: 20px;
        }

        .input-foto label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
        }

        .input-foto input {
            width: 100%;
            padding: 10px;
            border: 2px dashed #ddd;
            border-radius: 10px;
            cursor: pointer;
        }

        .input-foto input:hover {
            border-color: #667eea;
        }

        .preview {
            text-align: center;
            margin: 20px 0;
            display: none;
        }

        .preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            border: 2px solid #667eea;
        }

        .btn-actualizar {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn-actualizar:hover {
            transform: translateY(-2px);
        }

        .btn-volver {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #667eea;
            text-decoration: none;
        }

        .btn-volver:hover {
            text-decoration: underline;
        }

        .mensaje {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .mensaje.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensaje.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .recomendaciones {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            font-size: 12px;
            color: #666;
        }

        .recomendaciones h4 {
            margin: 0 0 10px;
            color: #333;
        }

        .recomendaciones ul {
            margin: 0;
            padding-left: 20px;
        }

        .recomendaciones li {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-basketball-ball"></i> BasketAdmin</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="equipos.php"><i class="fas fa-users"></i> Equipos</a></li>
            <li><a href="jugadores.php"><i class="fas fa-user-friends"></i> Jugadores</a></li>
            <li><a href="partidos.php"><i class="fas fa-calendar-alt"></i> Partidos</a></li>
            <li><a href="estadisticas.php"><i class="fas fa-chart-line"></i> Estadísticas</a></li>
            <li><a href="resultados.php"><i class="fas fa-trophy"></i> Resultados</a></li>
            <?php if($_SESSION['rol'] == 'admin'): ?>
                <li><a href="usuarios.php"><i class="fas fa-user-shield"></i> Usuarios</a></li>
            <?php endif; ?>
            <li><a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-wrapper">
            <div class="perfil-container">
                <div class="perfil-header">
                    <h2><i class="fas fa-user-edit"></i> Editar Foto de Perfil</h2>
                    <p>Actualiza tu imagen de perfil</p>
                </div>
                
                <div class="perfil-body">
                    <?php if($mensaje): ?>
                        <div class="mensaje success">
                            <i class="fas fa-check-circle"></i> <?php echo $mensaje; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($error): ?>
                        <div class="mensaje error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="foto-actual">
                        <img src="<?php echo $foto_actual; ?>" alt="Foto actual" id="fotoActual">
                    </div>
                    
                    <div class="info-usuario">
                        <h3><i class="fas fa-user"></i> <?php echo $usuario['nombre']; ?></h3>
                        <p><i class="fas fa-envelope"></i> <?php echo $usuario['correo']; ?></p>
                    </div>
                    
                    <form action="" method="POST" enctype="multipart/form-data" id="formFoto">
                        <div class="input-foto">
                            <label><i class="fas fa-camera"></i> Seleccionar nueva foto:</label>
                            <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/jpg,image/gif" required>
                        </div>
                        
                        <div class="preview" id="preview">
                            <img id="previewImg" src="#" alt="Vista previa">
                        </div>
                        
                        <button type="submit" class="btn-actualizar">
                            <i class="fas fa-upload"></i> Actualizar Foto
                        </button>
                    </form>
                    
                    <a href="dashboard.php" class="btn-volver">
                        <i class="fas fa-arrow-left"></i> Volver al Dashboard
                    </a>
                    
                    <div class="recomendaciones">
                        <h4><i class="fas fa-info-circle"></i> Recomendaciones:</h4>
                        <ul>
                            <li>Formatos permitidos: JPG, JPEG, PNG, GIF</li>
                            <li>Tamaño máximo recomendado: 2MB</li>
                            <li>La imagen se ajustará automáticamente</li>
                            <li>Foto cuadrada para mejor visualización</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Vista previa de la imagen
        document.getElementById('foto').addEventListener('change', function(e) {
            const preview = document.getElementById('preview');
            const previewImg = document.getElementById('previewImg');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });
    </script>
</body>
</html>