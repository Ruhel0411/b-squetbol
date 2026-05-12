<?php
session_start();
include_once '../config/conexion.php';

$errores = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (empty($_POST['correo'])) {
        $errores[] = "Ingrese su correo";
    }

    if (empty($_POST['password'])) {
        $errores[] = "Ingrese su contraseña";
    }

    if (empty($errores)) {

        $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
        $password = $_POST['password'];

        $sql = "SELECT * FROM usuarios WHERE correo = '$correo' LIMIT 1";
        $resultado = mysqli_query($conexion, $sql);

        if (mysqli_num_rows($resultado) == 1) {

            $usuario = mysqli_fetch_assoc($resultado);

            // Verificar contraseña encriptada
            if (password_verify($password, $usuario['password'])) {

                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre'] = $usuario['nombre'];
                $_SESSION['rol'] = $usuario['rol'];

                // Redirección simple
                header("Location: ../dashboard.php");
                exit();

            } else {
                $errores[] = "Contraseña incorrecta";
            }

        } else {
            $errores[] = "Usuario no existe";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .login-body {
            padding: 40px;
        }

        .error-messages {
            background: #fee;
            border-left: 4px solid #f44336;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .error-messages p {
            color: #d32f2f;
            font-size: 14px;
            margin: 5px 0;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group i {
            position: absolute;
            right: 15px;
            top: 38px;
            color: #999;
            cursor: pointer;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-footer {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            margin-top: 20px;
        }

        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 20px;
            }
            
            .login-header {
                padding: 30px;
            }
            
            .login-body {
                padding: 30px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>Bienvenido</h1>
            <p>Inicia sesión para continuar</p>
        </div>
        
        <div class="login-body">
            <?php if (!empty($errores)): ?>
                <div class="error-messages">
                    <?php foreach ($errores as $error): ?>
                        <p>⚠️ <?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="correo">📧 Correo Electrónico</label>
                    <input type="email" id="correo" name="correo" placeholder="ejemplo@correo.com" required>
                </div>

                <div class="form-group">
                    <label for="password">🔒 Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required>
                </div>

                <button type="submit" class="login-btn">Iniciar Sesión</button>

                <div class="login-footer">
                    <a href="#">¿Olvidaste tu contraseña?</a>
                    <br>
                    <a href="#">¿No tienes cuenta? Regístrate</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Opcional: Mostrar/ocultar contraseña
        document.querySelectorAll('.form-group').forEach(group => {
            const input = group.querySelector('input[type="password"]');
            if (input) {
                const eyeIcon = document.createElement('i');
                eyeIcon.innerHTML = '👁️';
                eyeIcon.style.cursor = 'pointer';
                eyeIcon.style.position = 'absolute';
                eyeIcon.style.right = '15px';
                eyeIcon.style.top = '38px';
                eyeIcon.onclick = () => {
                    input.type = input.type === 'password' ? 'text' : 'password';
                    eyeIcon.innerHTML = input.type === 'password' ? '👁️' : '🙈';
                };
                group.appendChild(eyeIcon);
            }
        });
    </script>
</body>
</html>