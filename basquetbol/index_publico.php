<?php
require_once 'config/conexion.php';

// Obtener partidos de hoy
$hoy = date('Y-m-d');
$partidosHoy = mysqli_query($conexion, "
    SELECT p.*, 
           e1.nombre as local_nombre, e1.id_equipo as local_id,
           e2.nombre as visitante_nombre, e2.id_equipo as visitante_id,
           r.puntos_local, r.puntos_visitante
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    LEFT JOIN resultados r ON p.id_partido = r.id_partido
    WHERE DATE(p.fecha) = '$hoy'
    ORDER BY p.fecha ASC
");

// Obtener próximos partidos
$proximosPartidos = mysqli_query($conexion, "
    SELECT p.*, 
           e1.nombre as local_nombre, e1.id_equipo as local_id,
           e2.nombre as visitante_nombre, e2.id_equipo as visitante_id
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    WHERE DATE(p.fecha) > '$hoy' AND p.estado = 'programado'
    ORDER BY p.fecha ASC
    LIMIT 10
");

// Obtener todos los equipos con imagen
$equipos = mysqli_query($conexion, "
    SELECT * FROM equipos WHERE estado = 1 ORDER BY nombre
");

// Obtener todos los jugadores con imagen (usando la tabla usuarios como referencia o imagen default)
$jugadores = mysqli_query($conexion, "
    SELECT j.*, e.nombre as equipo_nombre 
    FROM jugadores j
    JOIN equipos e ON j.id_equipo = e.id_equipo
    WHERE j.estado = 1
    ORDER BY j.nombre
");

// Obtener clasificación
$clasificacion = mysqli_query($conexion, "
    SELECT e.id_equipo, e.nombre, e.ciudad,
           SUM(est.puntos) as total_puntos
    FROM equipos e
    LEFT JOIN jugadores j ON e.id_equipo = j.id_equipo
    LEFT JOIN estadisticas est ON j.id_jugador = est.id_jugador
    WHERE e.estado = 1
    GROUP BY e.id_equipo
    ORDER BY total_puntos DESC
");

// Obtener top jugadores por puntos
$topJugadores = mysqli_query($conexion, "
    SELECT j.id_jugador, j.nombre, j.apellido, j.numero, j.posicion, e.nombre as equipo,
           SUM(est.puntos) as total_puntos
    FROM jugadores j
    JOIN equipos e ON j.id_equipo = e.id_equipo
    JOIN estadisticas est ON j.id_jugador = est.id_jugador
    WHERE j.estado = 1
    GROUP BY j.id_jugador
    ORDER BY total_puntos DESC
    LIMIT 10
");

// Estadísticas generales
$totalPartidos = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM partidos"))['total'];
$totalEquipos = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM equipos WHERE estado=1"))['total'];
$totalJugadores = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) as total FROM jugadores WHERE estado=1"))['total'];

// Función para obtener imagen del equipo
function getEquipoImagen($id_equipo, $nombre) {
    // Buscar imagen del equipo en uploads
    $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    foreach ($extensions as $ext) {
        $ruta = "uploads/equipo_{$id_equipo}.{$ext}";
        if (file_exists($ruta)) {
            return $ruta;
        }
    }
    // Imagen por defecto según el nombre o color
    $colores = ['#c41230', '#1d428a', '#ffcd00', '#006bb6', '#e03a3e', '#007a33', '#ce1141', '#f58426'];
    $color = $colores[$id_equipo % count($colores)];
    return "https://via.placeholder.com/100x100/{$color}/white?text=" . urlencode(substr($nombre, 0, 2));
}

// Función para obtener imagen del jugador
function getJugadorImagen($id_jugador) {
    $extensions = ['jpg', 'jpeg', 'png', 'gif'];
    foreach ($extensions as $ext) {
        $ruta = "uploads/jugador_{$id_jugador}.{$ext}";
        if (file_exists($ruta)) {
            return $ruta;
        }
    }
    return "https://via.placeholder.com/80x80/0f3460/white?text=🏀";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BASKET - Liga de Básquetbol</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #0f0f1a;
            color: #fff;
        }

        /* Header */
        .nba-header {
            background: linear-gradient(135deg, #0a0a0f 0%, #1a1a2e 100%);
            padding: 20px 40px;
            border-bottom: 3px solid #c41230;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo h1 {
            font-size: 28px;
            background: linear-gradient(135deg, #fff 0%, #c41230 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo i {
            background: none;
            -webkit-text-fill-color: #c41230;
        }

        .btn-login {
            background: #c41230;
            color: white;
            border: none;
            padding: 8px 25px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(196, 18, 48, 0.4);
        }

        /* Navegación */
        .nav-bar {
            background: #0a0a0f;
            padding: 12px 40px;
            border-bottom: 1px solid #2a2a3e;
            position: sticky;
            top: 70px;
            z-index: 99;
            backdrop-filter: blur(10px);
        }

        .nav-links {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            max-width: 1400px;
            margin: 0 auto;
            justify-content: center;
        }

        .nav-links a {
            color: #ccc;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 20px;
        }

        .nav-links a:hover {
            color: #c41230;
            background: rgba(196, 18, 48, 0.1);
        }

        /* Main container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 40px;
        }

        /* Secciones */
        .section {
            margin-bottom: 60px;
            scroll-margin-top: 120px;
        }

        .section-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 3px solid #c41230;
            display: inline-block;
        }

        /* Tarjetas de juegos */
        .games-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .game-card {
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            border-radius: 16px;
            transition: all 0.3s;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .game-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            border-color: rgba(196, 18, 48, 0.3);
        }

        .game-header {
            padding: 12px 20px;
            background: rgba(0,0,0,0.4);
            font-size: 12px;
            color: #aaa;
            display: flex;
            justify-content: space-between;
        }

        .game-status {
            color: #c41230;
            font-weight: bold;
        }

        .game-body {
            padding: 25px;
        }

        .team-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
        }

        .team-name {
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 600;
            font-size: 18px;
        }

        .team-logo {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            background: #0f3460;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .team-score {
            font-size: 28px;
            font-weight: bold;
            color: #ffd700;
        }

        .vs-badge {
            text-align: center;
            font-size: 12px;
            color: #c41230;
            margin: 5px 0;
            font-weight: bold;
        }

        .game-location {
            font-size: 12px;
            color: #aaa;
            margin-top: 15px;
            text-align: center;
            padding-top: 10px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        /* Tablas */
        .data-table {
            width: 100%;
            background: #16213e;
            border-radius: 16px;
            overflow: hidden;
        }

        .data-table th,
        .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #1a1a2e;
        }

        .data-table th {
            background: #0f3460;
            font-weight: 600;
            font-size: 13px;
            color: #c41230;
        }

        .data-table tr:hover {
            background: #0f3460;
        }

        .player-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            vertical-align: middle;
        }

        /* Grid de equipos */
        .equipos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
        }

        .equipo-card {
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            padding: 25px;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .equipo-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            border-color: #c41230;
        }

        .equipo-logo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            border: 3px solid #c41230;
        }

        .equipo-nombre {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 8px;
        }

        .equipo-ciudad {
            font-size: 13px;
            color: #aaa;
        }

        .equipo-entrenador {
            font-size: 11px;
            color: #c41230;
            margin-top: 10px;
        }

        /* Top jugadores */
        .top-players-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .top-player-card {
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s;
        }

        .top-player-card:hover {
            transform: translateX(5px);
            border-left: 3px solid #c41230;
        }

        .top-player-img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #c41230;
        }

        .top-player-info {
            flex: 1;
        }

        .top-player-name {
            font-weight: bold;
            font-size: 16px;
        }

        .top-player-team {
            font-size: 12px;
            color: #aaa;
        }

        .top-player-points {
            font-size: 20px;
            font-weight: bold;
            color: #ffd700;
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            padding: 30px;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: scale(1.02);
        }

        .stat-number {
            font-size: 42px;
            font-weight: bold;
            color: #c41230;
        }

        .stat-label {
            font-size: 14px;
            color: #aaa;
            margin-top: 10px;
        }

        /* Footer */
        .footer {
            background: #0a0a0f;
            padding: 40px;
            text-align: center;
            border-top: 1px solid #2a2a3e;
            margin-top: 50px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                padding: 20px;
            }
            .nav-links {
                gap: 12px;
            }
            .games-grid, .equipos-grid {
                grid-template-columns: 1fr;
            }
            .section-title {
                font-size: 22px;
            }
        }

        .empty-message {
            text-align: center;
            padding: 50px;
            background: #16213e;
            border-radius: 16px;
            color: #aaa;
        }

        .rank-number {
            background: #c41230;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="nba-header">
        <div class="header-content">
            <div class="logo">
                <h1><i class="fas fa-basketball-ball"></i> BASKET</h1>
            </div>
            <a href="index.php" class="btn-login"><i class="fas fa-sign-in-alt"></i> Iniciar sesión</a>
        </div>
    </div>

    <!-- Navegación -->
    <div class="nav-bar">
        <div class="nav-links">
            <a href="#juegos"><i class="fas fa-calendar"></i> Juegos</a>
            <a href="#cronograma"><i class="fas fa-clock"></i> Cronograma</a>
            <a href="#playoffs"><i class="fas fa-trophy"></i> Playoffs</a>
            <a href="#noticias"><i class="fas fa-newspaper"></i> Noticias</a>
            <a href="#estadisticas"><i class="fas fa-chart-line"></i> Estadísticas</a>
            <a href="#clasificacion"><i class="fas fa-list"></i> Clasificación</a>
            <a href="#equipos"><i class="fas fa-users"></i> Equipos</a>
            <a href="#jugadores"><i class="fas fa-user-friends"></i> Jugadores</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-container">

        <!-- SECCIÓN JUEGOS -->
        <div id="juegos" class="section">
            <h2 class="section-title"><i class="fas fa-calendar"></i> Juegos de Hoy</h2>
            <div class="games-grid">
                <?php if(mysqli_num_rows($partidosHoy) > 0): ?>
                    <?php while($partido = mysqli_fetch_assoc($partidosHoy)): ?>
                    <div class="game-card">
                        <div class="game-header">
                            <span><i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($partido['fecha'])); ?></span>
                            <span class="game-status">
                                <?php if($partido['estado'] == 'jugado'): ?>
                                    <i class="fas fa-check-circle"></i> FINAL
                                <?php else: ?>
                                    <i class="fas fa-clock"></i> PROGRAMADO
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="game-body">
                            <div class="team-row">
                                <div class="team-name">
                                    <img src="<?php echo getEquipoImagen($partido['local_id'], $partido['local_nombre']); ?>" class="team-logo" alt="<?php echo $partido['local_nombre']; ?>">
                                    <?php echo $partido['local_nombre']; ?>
                                </div>
                                <div class="team-score">
                                    <?php echo $partido['puntos_local'] ?? '-'; ?>
                                </div>
                            </div>
                            <div class="vs-badge">VS</div>
                            <div class="team-row">
                                <div class="team-name">
                                    <img src="<?php echo getEquipoImagen($partido['visitante_id'], $partido['visitante_nombre']); ?>" class="team-logo" alt="<?php echo $partido['visitante_nombre']; ?>">
                                    <?php echo $partido['visitante_nombre']; ?>
                                </div>
                                <div class="team-score">
                                    <?php echo $partido['puntos_visitante'] ?? '-'; ?>
                                </div>
                            </div>
                            <div class="game-location">
                                <i class="fas fa-map-marker-alt"></i> <?php echo $partido['lugar']; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-message">
                        <i class="fas fa-calendar" style="font-size: 40px; margin-bottom: 15px; display: block;"></i>
                        No hay partidos programados para hoy
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SECCIÓN CRONOGRAMA -->
        <div id="cronograma" class="section">
            <h2 class="section-title"><i class="fas fa-clock"></i> Próximos Partidos</h2>
            <div class="games-grid">
                <?php if(mysqli_num_rows($proximosPartidos) > 0): ?>
                    <?php while($partido = mysqli_fetch_assoc($proximosPartidos)): ?>
                    <div class="game-card">
                        <div class="game-header">
                            <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($partido['fecha'])); ?></span>
                            <span><i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($partido['fecha'])); ?></span>
                        </div>
                        <div class="game-body">
                            <div class="team-row">
                                <div class="team-name">
                                    <img src="<?php echo getEquipoImagen($partido['local_id'], $partido['local_nombre']); ?>" class="team-logo" alt="<?php echo $partido['local_nombre']; ?>">
                                    <?php echo $partido['local_nombre']; ?>
                                </div>
                                <div class="team-score">-</div>
                            </div>
                            <div class="vs-badge">VS</div>
                            <div class="team-row">
                                <div class="team-name">
                                    <img src="<?php echo getEquipoImagen($partido['visitante_id'], $partido['visitante_nombre']); ?>" class="team-logo" alt="<?php echo $partido['visitante_nombre']; ?>">
                                    <?php echo $partido['visitante_nombre']; ?>
                                </div>
                                <div class="team-score">-</div>
                            </div>
                            <div class="game-location">
                                <i class="fas fa-map-marker-alt"></i> <?php echo $partido['lugar']; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-message">No hay partidos programados próximamente</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SECCIÓN PLAYOFFS -->
        <div id="playoffs" class="section">
            <h2 class="section-title"><i class="fas fa-trophy"></i> Playoffs</h2>
            <div class="empty-message">
                <i class="fas fa-trophy" style="font-size: 50px; margin-bottom: 15px; display: block; color: #c41230;"></i>
                <h3>¡Próximamente!</h3>
                <p>Los playoffs comenzarán al final de la temporada regular</p>
            </div>
        </div>

        <!-- SECCIÓN NOTICIAS -->
        <div id="noticias" class="section">
            <h2 class="section-title"><i class="fas fa-newspaper"></i> Noticias</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalPartidos; ?></div>
                    <div class="stat-label">Partidos Disputados</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalEquipos; ?></div>
                    <div class="stat-label">Equipos en Competencia</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalJugadores; ?></div>
                    <div class="stat-label">Jugadores Activos</div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN ESTADÍSTICAS (Top Jugadores) -->
        <div id="estadisticas" class="section">
            <h2 class="section-title"><i class="fas fa-chart-line"></i> Top 10 Máximos Anotadores</h2>
            <div class="top-players-grid">
                <?php $rank = 1; while($jugador = mysqli_fetch_assoc($topJugadores)): ?>
                <div class="top-player-card">
                    <div class="rank-number"><?php echo $rank++; ?></div>
                    <img src="<?php echo getJugadorImagen($jugador['id_jugador']); ?>" class="top-player-img" alt="<?php echo $jugador['nombre']; ?>">
                    <div class="top-player-info">
                        <div class="top-player-name"><?php echo $jugador['nombre'] . ' ' . $jugador['apellido']; ?></div>
                        <div class="top-player-team"><?php echo $jugador['equipo']; ?> • #<?php echo $jugador['numero']; ?> • <?php echo $jugador['posicion']; ?></div>
                    </div>
                    <div class="top-player-points"><?php echo $jugador['total_puntos']; ?> pts</div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- SECCIÓN CLASIFICACIÓN -->
        <div id="clasificacion" class="section">
            <h2 class="section-title"><i class="fas fa-list"></i> Clasificación</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipo</th>
                        <th>Ciudad</th>
                        <th>Puntos Totales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; while($equipo = mysqli_fetch_assoc($clasificacion)): ?>
                    <tr>
                        <td style="width: 50px;"><span class="rank-number"><?php echo $rank++; ?></span></td>
                        <td><strong><?php echo $equipo['nombre']; ?></strong></td>
                        <td><?php echo $equipo['ciudad']; ?></td>
                        <td style="color: #ffd700; font-weight: bold; font-size: 18px;"><?php echo $equipo['total_puntos'] ?? 0; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- SECCIÓN EQUIPOS -->
        <div id="equipos" class="section">
            <h2 class="section-title"><i class="fas fa-users"></i> Equipos</h2>
            <div class="equipos-grid">
                <?php while($equipo = mysqli_fetch_assoc($equipos)): ?>
                <div class="equipo-card">
                    <img src="<?php echo getEquipoImagen($equipo['id_equipo'], $equipo['nombre']); ?>" class="equipo-logo" alt="<?php echo $equipo['nombre']; ?>">
                    <div class="equipo-nombre"><?php echo $equipo['nombre']; ?></div>
                    <div class="equipo-ciudad"><i class="fas fa-map-marker-alt"></i> <?php echo $equipo['ciudad']; ?></div>
                    <div class="equipo-entrenador"><i class="fas fa-chalkboard-user"></i> <?php echo $equipo['entrenador']; ?></div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- SECCIÓN JUGADORES -->
        <div id="jugadores" class="section">
            <h2 class="section-title"><i class="fas fa-user-friends"></i> Todos los Jugadores</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Nombre</th>
                        <th>Equipo</th>
                        <th>Posición</th>
                        <th>#</th>
                        <th>Edad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($jugador = mysqli_fetch_assoc($jugadores)): ?>
                    <tr>
                        <td><img src="<?php echo getJugadorImagen($jugador['id_jugador']); ?>" class="player-avatar" alt="Foto"></td>
                        <td><strong><?php echo $jugador['nombre'] . ' ' . $jugador['apellido']; ?></strong></td>
                        <td><?php echo $jugador['equipo_nombre']; ?></td>
                        <td><?php echo $jugador['posicion']; ?></td>
                        <td>#<?php echo $jugador['numero']; ?></td>
                        <td><?php echo $jugador['edad']; ?> años</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>© 2026 BASKET - Liga de Básquetbol Profesional</p>
        <p style="font-size: 12px; margin-top: 10px;">Todos los derechos reservados</p>
    </div>

    <script>
        // Scroll suave
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetSection = document.querySelector(targetId);
                if (targetSection) {
                    const offset = 120;
                    const targetPosition = targetSection.offsetTop - offset;
                    window.scrollTo({
                        top: targetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>