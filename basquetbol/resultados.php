<?php
require_once 'config/conexion.php';
require_once 'header.php';
verificarSesion();

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guardar'])) {
        $id_partido = $_POST['id_partido'];
        $puntos_local = $_POST['puntos_local'];
        $puntos_visitante = $_POST['puntos_visitante'];
        
        // Verificar si ya existe resultado
        $check = mysqli_query($conexion, "SELECT COUNT(*) as total FROM resultados WHERE id_partido = $id_partido");
        $check_result = mysqli_fetch_assoc($check);
        
        if ($check_result['total'] > 0) {
            $query = "UPDATE resultados SET puntos_local=$puntos_local, puntos_visitante=$puntos_visitante WHERE id_partido=$id_partido";
        } else {
            $query = "INSERT INTO resultados (id_partido, puntos_local, puntos_visitante) VALUES ($id_partido, $puntos_local, $puntos_visitante)";
        }
        mysqli_query($conexion, $query);
        
        // Actualizar estado del partido a 'jugado'
        mysqli_query($conexion, "UPDATE partidos SET estado='jugado' WHERE id_partido=$id_partido");
        
        header("Location: resultados.php?msg=Guardado");
        exit();
    }
}

// Eliminar resultado
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    
    // Obtener el id_partido antes de eliminar
    $result = mysqli_query($conexion, "SELECT id_partido FROM resultados WHERE id_resultado=$id");
    $row = mysqli_fetch_assoc($result);
    $id_partido = $row['id_partido'];
    
    // Eliminar resultado
    mysqli_query($conexion, "DELETE FROM resultados WHERE id_resultado=$id");
    
    // Actualizar estado del partido a 'programado'
    mysqli_query($conexion, "UPDATE partidos SET estado='programado' WHERE id_partido=$id_partido");
    
    header("Location: resultados.php?msg=Eliminado");
    exit();
}

// Listar resultados
$resultados = mysqli_query($conexion, "
    SELECT r.*, p.fecha, p.lugar,
           e1.nombre as local_nombre, e2.nombre as visitante_nombre
    FROM resultados r
    JOIN partidos p ON r.id_partido = p.id_partido
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    ORDER BY p.fecha DESC
");

// Partidos sin resultado para nuevo registro
$partidosDisponibles = mysqli_query($conexion, "
    SELECT p.*, e1.nombre as local, e2.nombre as visitante 
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    WHERE p.id_partido NOT IN (SELECT id_partido FROM resultados)
    AND p.estado = 'programado'
    ORDER BY p.fecha ASC
");

$totalResultados = mysqli_num_rows($resultados);
mysqli_data_seek($resultados, 0);

// Calcular estadísticas de resultados
$victoriasLocal = 0;
$victoriasVisitante = 0;
$puntosTotales = 0;
while($res = mysqli_fetch_assoc($resultados)) {
    if($res['puntos_local'] > $res['puntos_visitante']) {
        $victoriasLocal++;
    } elseif($res['puntos_visitante'] > $res['puntos_local']) {
        $victoriasVisitante++;
    }
    $puntosTotales += $res['puntos_local'] + $res['puntos_visitante'];
}
mysqli_data_seek($resultados, 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados | Sistema de Baloncesto</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            <li class="active"><a href="resultados.php"><i class="fas fa-trophy"></i> Resultados</a></li>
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
                <h2><i class="fas fa-trophy"></i> Gestión de Resultados</h2>
                <p>Registra y consulta los resultados de los partidos</p>
            </div>
            
        </div>

        <div class="content-wrapper">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalResultados; ?></h3>
                        <p>Partidos Finalizados</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon home">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $victoriasLocal; ?></h3>
                        <p>Victorias Local</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon away">
                        <i class="fas fa-plane"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $victoriasVisitante; ?></h3>
                        <p>Victorias Visitante</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon points">
                        <i class="fas fa-basketball-ball"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $puntosTotales; ?></h3>
                        <p>Puntos Totales</p>
                    </div>
                </div>
            </div>

            <!-- Formulario de Resultado -->
            <?php if(mysqli_num_rows($partidosDisponibles) > 0): ?>
            <div class="form-card">
                <div class="form-header">
                    <h3><i class="fas fa-plus-circle"></i> Registrar Nuevo Resultado</h3>
                </div>
                <form method="POST" class="modern-form">
                    <input type="hidden" name="guardar" value="1">
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Seleccionar Partido</label>
                        <select name="id_partido" id="id_partido" required>
                            <option value="">Seleccione un partido</option>
                            <?php while($partido = mysqli_fetch_assoc($partidosDisponibles)): ?>
                                <option value="<?php echo $partido['id_partido']; ?>">
                                    🏀 <?php echo $partido['local'] . ' vs ' . $partido['visitante']; ?> - <?php echo date('d/m/Y H:i', strtotime($partido['fecha'])); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="score-input-group">
                        <div class="score-box local">
                            <label><i class="fas fa-home"></i> Equipo Local</label>
                            <div class="score-input">
                                <button type="button" onclick="cambiarPuntaje('local', -1)">-</button>
                                <input type="number" id="puntos_local" name="puntos_local" value="0" min="0" required>
                                <button type="button" onclick="cambiarPuntaje('local', 1)">+</button>
                            </div>
                            <div class="team-name-display" id="localName">Local</div>
                        </div>
                        <div class="vs-divider">
                            <span>VS</span>
                        </div>
                        <div class="score-box visitante">
                            <label><i class="fas fa-plane"></i> Equipo Visitante</label>
                            <div class="score-input">
                                <button type="button" onclick="cambiarPuntaje('visitante', -1)">-</button>
                                <input type="number" id="puntos_visitante" name="puntos_visitante" value="0" min="0" required>
                                <button type="button" onclick="cambiarPuntaje('visitante', 1)">+</button>
                            </div>
                            <div class="team-name-display" id="visitanteName">Visitante</div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Guardar Resultado
                        </button>
                    </div>
                </form>
            </div>
            <?php else: ?>
                <div class="info-card">
                    <i class="fas fa-info-circle"></i>
                    <p>No hay partidos pendientes por registrar resultado</p>
                    <small>Todos los partidos ya tienen resultado registrado</small>
                </div>
            <?php endif; ?>

            <!-- Tarjetas de Resultados -->
            <div class="data-card">
                <div class="data-header">
                    <h3><i class="fas fa-history"></i> Historial de Resultados</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchResultado" placeholder="Buscar partido...">
                    </div>
                </div>
                
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert-success-custom">
                        <i class="fas fa-check-circle"></i> Resultado <?php echo $_GET['msg']; ?> correctamente
                    </div>
                <?php endif; ?>
                
                <div class="results-grid" id="resultsGrid">
                    <?php if(mysqli_num_rows($resultados) > 0): ?>
                        <?php while($res = mysqli_fetch_assoc($resultados)): 
                            $localWinner = $res['puntos_local'] > $res['puntos_visitante'];
                            $visitanteWinner = $res['puntos_visitante'] > $res['puntos_local'];
                            $isTie = $res['puntos_local'] == $res['puntos_visitante'];
                        ?>
                            <div class="result-card" data-search="<?php echo strtolower($res['local_nombre'] . ' ' . $res['visitante_nombre']); ?>">
                                <div class="result-date">
                                    <i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y', strtotime($res['fecha'])); ?>
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo $res['lugar']; ?></span>
                                </div>
                                <div class="result-match">
                                    <div class="team-result <?php echo $localWinner ? 'winner' : ($isTie ? 'tie' : ''); ?>">
                                        <div class="team-name"><?php echo $res['local_nombre']; ?></div>
                                        <div class="team-score <?php echo $localWinner ? 'winning-score' : ''; ?>">
                                            <?php echo $res['puntos_local']; ?>
                                        </div>
                                    </div>
                                    <div class="result-vs">
                                        <span class="vs-circle">VS</span>
                                    </div>
                                    <div class="team-result <?php echo $visitanteWinner ? 'winner' : ($isTie ? 'tie' : ''); ?>">
                                        <div class="team-name"><?php echo $res['visitante_nombre']; ?></div>
                                        <div class="team-score <?php echo $visitanteWinner ? 'winning-score' : ''; ?>">
                                            <?php echo $res['puntos_visitante']; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if($localWinner): ?>
                                    <div class="result-badge winner-badge">
                                        <i class="fas fa-trophy"></i> Ganó <?php echo $res['local_nombre']; ?>
                                    </div>
                                <?php elseif($visitanteWinner): ?>
                                    <div class="result-badge winner-badge">
                                        <i class="fas fa-trophy"></i> Ganó <?php echo $res['visitante_nombre']; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="result-badge tie-badge">
                                        <i class="fas fa-handshake"></i> Empate
                                    </div>
                                <?php endif; ?>
                                <div class="result-actions">
                                    <button onclick="confirmDelete(<?php echo $res['id_resultado']; ?>)" class="btn-icon delete" title="Eliminar resultado">
                                        <i class="fas fa-trash-alt"></i> Eliminar
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-trophy"></i>
                            <p>No hay resultados registrados</p>
                            <small>Comienza registrando resultados de partidos</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Cambiar puntaje
        function cambiarPuntaje(equipo, delta) {
            let input = document.getElementById(`puntos_${equipo}`);
            let nuevoValor = parseInt(input.value) + delta;
            if (nuevoValor >= 0) {
                input.value = nuevoValor;
            }
        }
        
        // Mostrar nombres de equipos al seleccionar partido
        document.getElementById('id_partido')?.addEventListener('change', function() {
            let selectedOption = this.options[this.selectedIndex];
            let text = selectedOption.text;
            if (text && text !== 'Seleccione un partido') {
                let teams = text.split(' - ')[0].replace('🏀 ', '').split(' vs ');
                if (teams.length === 2) {
                    document.getElementById('localName').textContent = teams[0];
                    document.getElementById('visitanteName').textContent = teams[1];
                }
            }
        });
        
        // Búsqueda en tiempo real
        document.getElementById('searchResultado').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let resultCards = document.querySelectorAll('#resultsGrid .result-card');
            
            resultCards.forEach(card => {
                let searchText = card.getAttribute('data-search') || '';
                if (searchText.includes(searchValue)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
        
        // Confirmación de eliminación con SweetAlert
        function confirmDelete(id) {
            Swal.fire({
                title: '¿Eliminar resultado?',
                text: "Esta acción no se puede deshacer. El partido volverá a estado 'Programado'.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?eliminar=' + id;
                }
            });
        }
        
        // Auto ocultar mensaje de éxito después de 3 segundos
        setTimeout(() => {
            const alert = document.querySelector('.alert-success-custom');
            if (alert) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        }, 3000);
    </script>
</body>
</html>