<?php
require_once 'config/conexion.php';
verificarSesion();

// Obtener datos del usuario incluyendo su foto
$id_usuario = $_SESSION['usuario_id'];
$query_usuario = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id_usuario = $id_usuario");
$usuario_actual = mysqli_fetch_assoc($query_usuario);
$foto_usuario = $usuario_actual['foto'] ? 'uploads/' . $usuario_actual['foto'] : 'img/default-avatar.png';

// Obtener estadísticas
$result = mysqli_query($conexion, "SELECT COUNT(*) as total FROM equipos WHERE estado=1");
$totalEquipos = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conexion, "SELECT COUNT(*) as total FROM jugadores WHERE estado=1");
$totalJugadores = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conexion, "SELECT COUNT(*) as total FROM partidos");
$totalPartidos = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conexion, "SELECT COUNT(*) as total FROM usuarios WHERE estado=1");
$totalUsuarios = mysqli_fetch_assoc($result)['total'];

// Obtener últimos 5 partidos
$ultimosPartidos = mysqli_query($conexion, "
    SELECT p.*, e1.nombre as local_nombre, e2.nombre as visitante_nombre,
           r.puntos_local, r.puntos_visitante
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    LEFT JOIN resultados r ON p.id_partido = r.id_partido
    ORDER BY p.fecha DESC LIMIT 5
");

// Obtener top 5 jugadores con más puntos
$topJugadores = mysqli_query($conexion, "
    SELECT j.nombre, j.apellido, j.numero, e.nombre as equipo,
           SUM(est.puntos) as total_puntos
    FROM estadisticas est
    JOIN jugadores j ON est.id_jugador = j.id_jugador
    JOIN equipos e ON j.id_equipo = e.id_equipo
    GROUP BY j.id_jugador
    ORDER BY total_puntos DESC
    LIMIT 5
");

// Obtener próximos partidos
$proximosPartidos = mysqli_query($conexion, "
    SELECT p.*, e1.nombre as local_nombre, e2.nombre as visitante_nombre
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    WHERE p.fecha > NOW() AND p.estado = 'programado'
    ORDER BY p.fecha ASC
    LIMIT 3
");

// Datos para gráfico de puntos por equipo
$puntosEquipos = mysqli_query($conexion, "
    SELECT e.nombre, SUM(est.puntos) as total_puntos
    FROM estadisticas est
    JOIN jugadores j ON est.id_jugador = j.id_jugador
    JOIN equipos e ON j.id_equipo = e.id_equipo
    GROUP BY e.id_equipo
    ORDER BY total_puntos DESC
    LIMIT 5
");

$nombresEquipos = [];
$puntosEquiposData = [];
while($row = mysqli_fetch_assoc($puntosEquipos)) {
    $nombresEquipos[] = $row['nombre'];
    $puntosEquiposData[] = $row['total_puntos'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Sistema de Baloncesto</title>
    <link rel="stylesheet" href="css/style.css">
    <!-- Font Awesome para íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js para gráficas -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Estilos adicionales para la foto de perfil */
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
            background: rgba(0,0,0,0.05);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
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
            font-size: 12px;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .user-role i {
            font-size: 10px;
        }

        /* Menú desplegable del usuario */
        .user-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 200px;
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
            border-radius: 10px;
        }

        .user-menu-item:hover {
            background: #f5f5f5;
        }

        .user-menu-item.logout {
            color: #dc3545;
            border-top: 1px solid #eee;
        }

        .user-menu-item i {
            width: 20px;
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
            <li class="active"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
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
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="welcome-message">
                <h2>Bienvenido, <?php echo $_SESSION['usuario_nombre']; ?></h2>
                <p><?php echo date('l, d F Y'); ?></p>
            </div>
            <div class="user-info">
                <img src="<?php echo $foto_usuario; ?>" alt="Foto perfil" class="user-avatar">
                <div class="user-details">
                    <span class="user-name"><?php echo $_SESSION['usuario_nombre']; ?></span>
                    <span class="user-role"><i class="fas fa-shield-alt"></i> <?php echo ucfirst($_SESSION['rol']); ?></span>
                </div>
                <div class="user-menu">
                    <a href="perfil.php" class="user-menu-item"><i class="fas fa-user-edit"></i> Editar perfil</a>
                    <a href="logout.php" class="user-menu-item logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
                </div>
            </div>
        </div>

        <div class="content-wrapper">
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card equipos">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalEquipos; ?></h3>
                        <p>Equipos Registrados</p>
                    </div>
                </div>
                <div class="stat-card jugadores">
                    <div class="stat-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalJugadores; ?></h3>
                        <p>Jugadores Activos</p>
                    </div>
                </div>
                <div class="stat-card partidos">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalPartidos; ?></h3>
                        <p>Partidos Totales</p>
                    </div>
                </div>
                <div class="stat-card usuarios">
                    <div class="stat-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalUsuarios; ?></h3>
                        <p>Usuarios Activos</p>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <div class="chart-container">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-bar"></i> Top Equipos por Puntos</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="puntosChart"></canvas>
                    </div>
                </div>
                <div class="chart-container">
                    <div class="chart-header">
                        <h3><i class="fas fa-trophy"></i> Top 5 Jugadores</h3>
                    </div>
                    <div class="chart-body">
                        <div class="top-players-list">
                            <?php $rank = 1; while($jugador = mysqli_fetch_assoc($topJugadores)): ?>
                            <div class="player-item">
                                <div class="player-rank">#<?php echo $rank++; ?></div>
                                <div class="player-info">
                                    <strong><?php echo $jugador['nombre'] . ' ' . $jugador['apellido']; ?></strong>
                                    <span><?php echo $jugador['equipo']; ?> - #<?php echo $jugador['numero']; ?></span>
                                </div>
                                <div class="player-points">
                                    <i class="fas fa-basketball-ball"></i> <?php echo $jugador['total_puntos']; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Matches -->
            <?php if(mysqli_num_rows($proximosPartidos) > 0): ?>
            <div class="matches-section">
                <h3><i class="fas fa-clock"></i> Próximos Partidos</h3>
                <div class="matches-grid">
                    <?php while($partido = mysqli_fetch_assoc($proximosPartidos)): ?>
                    <div class="match-card">
                        <div class="match-date">
                            <i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($partido['fecha'])); ?>
                            <span><i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($partido['fecha'])); ?></span>
                        </div>
                        <div class="match-teams">
                            <div class="team"><?php echo $partido['local_nombre']; ?></div>
                            <div class="vs">VS</div>
                            <div class="team"><?php echo $partido['visitante_nombre']; ?></div>
                        </div>
                        <div class="match-location">
                            <i class="fas fa-map-marker-alt"></i> <?php echo $partido['lugar']; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Matches Table -->
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-history"></i> Últimos Partidos</h3>
                    <a href="partidos.php" class="btn-view-all">Ver todos <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Equipo Local</th>
                                <th>Resultado</th>
                                <th>Equipo Visitante</th>
                                <th>Lugar</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($ultimosPartidos) > 0): ?>
                                <?php while($partido = mysqli_fetch_assoc($ultimosPartidos)): ?>
                                <tr>
                                    <td><span class="date-badge"><?php echo date('d/m/Y', strtotime($partido['fecha'])); ?></span><br><small><?php echo date('H:i', strtotime($partido['fecha'])); ?></small></td>
                                    <td class="team-name"><?php echo $partido['local_nombre']; ?></td>
                                    <td class="score">
                                        <?php if($partido['puntos_local'] !== null): ?>
                                            <strong><?php echo $partido['puntos_local']; ?> - <?php echo $partido['puntos_visitante']; ?></strong>
                                        <?php else: ?>
                                            <span class="pending">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="team-name"><?php echo $partido['visitante_nombre']; ?></td>
                                    <td><i class="fas fa-map-marker-alt"></i> <?php echo $partido['lugar']; ?></td>
                                    <td>
                                        <?php if($partido['estado'] == 'jugado'): ?>
                                            <span class="status-badge completed"><i class="fas fa-check-circle"></i> Finalizado</span>
                                        <?php else: ?>
                                            <span class="status-badge pending"><i class="fas fa-clock"></i> Programado</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-row">No hay partidos registrados</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gráfico de puntos por equipo
        const ctx = document.getElementById('puntosChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($nombresEquipos); ?>,
                datasets: [{
                    label: 'Puntos Totales',
                    data: <?php echo json_encode($puntosEquiposData); ?>,
                    backgroundColor: [
                        'rgba(67, 97, 238, 0.8)',
                        'rgba(76, 201, 240, 0.8)',
                        'rgba(114, 9, 183, 0.8)',
                        'rgba(247, 37, 133, 0.8)',
                        'rgba(72, 149, 239, 0.8)'
                    ],
                    borderRadius: 8,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
<?php require_once 'footer.php'; ?>