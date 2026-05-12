<?php
// header.php - Incluir este archivo en todas las páginas del dashboard
if(session_status() == PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/conexion.php';

// Obtener datos del usuario con su foto
$id_usuario = $_SESSION['usuario_id'];
$query_usuario = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id_usuario = $id_usuario");
$usuario_actual = mysqli_fetch_assoc($query_usuario);
$foto_usuario = $usuario_actual['foto'] ? 'uploads/' . $usuario_actual['foto'] : 'img/default-avatar.png';
$_SESSION['usuario_correo'] = $usuario_actual['correo'];
$_SESSION['usuario_nombre'] = $usuario_actual['nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BasketAdmin - Sistema de Gestión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fb;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(135deg, #1e1e2f 0%, #2a2a3e 100%);
            color: white;
            position: fixed;
            height: 100%;
            left: 0;
            top: 0;
            transition: all 0.3s;
            z-index: 100;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            font-size: 20px;
        }

        .sidebar-header h2 i {
            color: #c41230;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: 0.3s;
        }

        .sidebar-menu li a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar-menu li.active a {
            background: #c41230;
            color: white;
            border-left: 4px solid white;
        }

        .logout-btn {
            color: #ff6b6b !important;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
        }

        /* Top Bar */
        .top-bar {
            background: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .welcome-message h2 {
            color: #333;
            font-size: 18px;
        }

        .welcome-message p {
            color: #666;
            font-size: 12px;
            margin-top: 3px;
        }

        /* User Info con foto */
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 50px;
            transition: background 0.3s;
        }

        .user-info:hover {
            background: #f5f5f5;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #c41230;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
            color: #333;
        }

        .user-role {
            font-size: 11px;
            color: #c41230;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .user-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 180px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            margin-top: 10px;
            z-index: 1000;
            display: none;
        }

        .user-info:hover .user-menu {
            display: block;
        }

        .user-menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            color: #666;
            text-decoration: none;
            transition: background 0.3s;
        }

        .user-menu-item:hover {
            background: #f5f5f5;
        }

        .user-menu-item.logout {
            color: #dc3545;
            border-top: 1px solid #eee;
        }

        /* Content wrapper */
        .content-wrapper {
            padding: 25px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar-header h2 {
                font-size: 0;
            }
            .sidebar-header h2 i {
                font-size: 24px;
            }
            .sidebar-menu li a span {
                display: none;
            }
            .main-content {
                margin-left: 70px;
            }
            .user-details {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-basketball-ball"></i> <span>BasketAdmin</span></h2>
        </div>
        <ul class="sidebar-menu">
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'equipos.php' ? 'active' : ''; ?>">
                <a href="equipos.php"><i class="fas fa-users"></i> <span>Equipos</span></a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'jugadores.php' ? 'active' : ''; ?>">
                <a href="jugadores.php"><i class="fas fa-user-friends"></i> <span>Jugadores</span></a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'partidos.php' ? 'active' : ''; ?>">
                <a href="partidos.php"><i class="fas fa-calendar-alt"></i> <span>Partidos</span></a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'estadisticas.php' ? 'active' : ''; ?>">
                <a href="estadisticas.php"><i class="fas fa-chart-line"></i> <span>Estadísticas</span></a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'resultados.php' ? 'active' : ''; ?>">
                <a href="resultados.php"><i class="fas fa-trophy"></i> <span>Resultados</span></a>
            </li>
            <?php if($_SESSION['rol'] == 'admin'): ?>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>">
                <a href="usuarios.php"><i class="fas fa-user-shield"></i> <span>Usuarios</span></a>
            </li>
            <?php endif; ?>
            <li>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar con foto de perfil -->
        <div class="top-bar">
            <div class="welcome-message">
                <h2>Bienvenido, <?php echo $_SESSION['usuario_nombre']; ?></h2>
                <p><?php echo date('l, d F Y'); ?></p>
            </div>
            <div class="user-info">
                <img src="<?php echo $foto_usuario; ?>" alt="Foto perfil" class="user-avatar" id="userAvatar">
                <div class="user-details">
                    <span class="user-name"><?php echo $_SESSION['usuario_nombre']; ?></span>
                    <span class="user-role"><i class="fas fa-shield-alt"></i> <?php echo ucfirst($_SESSION['rol']); ?></span>
                </div>
                <div class="user-menu">
                    <a href="perfil.php" class="user-menu-item"><i class="fas fa-camera"></i> Cambiar foto</a>
                    <a href="logout.php" class="user-menu-item logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
                </div>
            </div>
        </div>
        <div class="content-wrapper">