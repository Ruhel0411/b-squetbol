<?php
require_once 'config/conexion.php';
require_once 'header.php';
verificarSesion();

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guardar'])) {
        $id_jugador = $_POST['id_jugador'];
        $id_partido = $_POST['id_partido'];
        $puntos = $_POST['puntos'];
        $rebotes = $_POST['rebotes'];
        $asistencias = $_POST['asistencias'];
        
        $query = "INSERT INTO estadisticas (id_jugador, id_partido, puntos, rebotes, asistencias) 
                  VALUES ($id_jugador, $id_partido, $puntos, $rebotes, $asistencias)";
        mysqli_query($conexion, $query);
        
        header("Location: estadisticas.php?msg=Creado");
        exit();
    } elseif (isset($_POST['editar'])) {
        $id = $_POST['id'];
        $id_jugador = $_POST['id_jugador'];
        $id_partido = $_POST['id_partido'];
        $puntos = $_POST['puntos'];
        $rebotes = $_POST['rebotes'];
        $asistencias = $_POST['asistencias'];
        
        $query = "UPDATE estadisticas SET id_jugador=$id_jugador, id_partido=$id_partido, 
                  puntos=$puntos, rebotes=$rebotes, asistencias=$asistencias WHERE id_estadistica=$id";
        mysqli_query($conexion, $query);
        
        header("Location: estadisticas.php?msg=Editado");
        exit();
    }
}

// Eliminar estadística
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    mysqli_query($conexion, "DELETE FROM estadisticas WHERE id_estadistica=$id");
    header("Location: estadisticas.php?msg=Eliminado");
    exit();
}

// Obtener datos para editar
$estadisticaEditar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $result = mysqli_query($conexion, "SELECT * FROM estadisticas WHERE id_estadistica = $id");
    $estadisticaEditar = mysqli_fetch_assoc($result);
}

// Listar estadísticas
$estadisticas = mysqli_query($conexion, "
    SELECT e.*, j.nombre, j.apellido, j.numero, e2.nombre as equipo_nombre,
           p.fecha,
           eq1.nombre as local_nombre, eq2.nombre as visitante_nombre
    FROM estadisticas e
    JOIN jugadores j ON e.id_jugador = j.id_jugador
    JOIN equipos e2 ON j.id_equipo = e2.id_equipo
    JOIN partidos p ON e.id_partido = p.id_partido
    JOIN equipos eq1 ON p.equipo_local = eq1.id_equipo
    JOIN equipos eq2 ON p.equipo_visitante = eq2.id_equipo
    ORDER BY e.id_estadistica DESC
");

// Jugadores para combobox
$jugadores = mysqli_query($conexion, "
    SELECT j.*, e.nombre as equipo_nombre 
    FROM jugadores j
    JOIN equipos e ON j.id_equipo = e.id_equipo
    WHERE j.estado=1
    ORDER BY j.nombre
");

// Partidos para combobox
$partidos = mysqli_query($conexion, "
    SELECT p.*, e1.nombre as local, e2.nombre as visitante 
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    ORDER BY p.fecha DESC
");

$totalEstadisticas = mysqli_num_rows($estadisticas);
mysqli_data_seek($estadisticas, 0);

// Calcular totales
$totalPuntos = 0;
$totalRebotes = 0;
$totalAsistencias = 0;
while($est = mysqli_fetch_assoc($estadisticas)) {
    $totalPuntos += $est['puntos'];
    $totalRebotes += $est['rebotes'];
    $totalAsistencias += $est['asistencias'];
}
mysqli_data_seek($estadisticas, 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estadísticas | Sistema de Baloncesto</title>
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
            <li class="active"><a href="estadisticas.php"><i class="fas fa-chart-line"></i> Estadísticas</a></li>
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
                <h2><i class="fas fa-chart-line"></i> Gestión de Estadísticas</h2>
                <p>Registra y administra las estadísticas de los jugadores</p>
            </div>
            
        </div>

        <div class="content-wrapper">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-icon puntos">
                        <i class="fas fa-basketball-ball"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalPuntos; ?></h3>
                        <p>Puntos Totales</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon rebotes">
                        <i class="fas fa-hand-paper"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalRebotes; ?></h3>
                        <p>Rebotes Totales</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon asistencias">
                        <i class="fas fa-share-alt"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalAsistencias; ?></h3>
                        <p>Asistencias Totales</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon registros">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalEstadisticas; ?></h3>
                        <p>Registros</p>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <div class="form-header">
                    <h3><i class="fas fa-<?php echo $estadisticaEditar ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $estadisticaEditar ? 'Editar Estadísticas' : 'Registrar Nuevas Estadísticas'; ?></h3>
                </div>
                <form method="POST" class="modern-form">
                    <?php if($estadisticaEditar): ?>
                        <input type="hidden" name="id" value="<?php echo $estadisticaEditar['id_estadistica']; ?>">
                        <input type="hidden" name="editar" value="1">
                    <?php else: ?>
                        <input type="hidden" name="guardar" value="1">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Jugador</label>
                            <select name="id_jugador" required>
                                <option value="">Seleccione jugador</option>
                                <?php 
                                mysqli_data_seek($jugadores, 0);
                                while($jugador = mysqli_fetch_assoc($jugadores)): 
                                ?>
                                    <option value="<?php echo $jugador['id_jugador']; ?>" <?php echo ($estadisticaEditar['id_jugador'] ?? '') == $jugador['id_jugador'] ? 'selected' : ''; ?>>
                                        🏀 <?php echo $jugador['nombre'] . ' ' . $jugador['apellido']; ?> (#<?php echo $jugador['numero']; ?>) - <?php echo $jugador['equipo_nombre']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Partido</label>
                            <select name="id_partido" required>
                                <option value="">Seleccione partido</option>
                                <?php 
                                mysqli_data_seek($partidos, 0);
                                while($partido = mysqli_fetch_assoc($partidos)): 
                                ?>
                                    <option value="<?php echo $partido['id_partido']; ?>" <?php echo ($estadisticaEditar['id_partido'] ?? '') == $partido['id_partido'] ? 'selected' : ''; ?>>
                                        🏀 <?php echo $partido['local'] . ' vs ' . $partido['visitante']; ?> - <?php echo date('d/m/Y', strtotime($partido['fecha'])); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div class="stats-input-group">
                        <div class="form-row">
                            <div class="form-group stat-input">
                                <label><i class="fas fa-basketball-ball"></i> Puntos</label>
                                <div class="input-number">
                                    <button type="button" onclick="cambiarValor('puntos', -1)">-</button>
                                    <input type="number" id="puntos" name="puntos" value="<?php echo $estadisticaEditar['puntos'] ?? 0; ?>" min="0">
                                    <button type="button" onclick="cambiarValor('puntos', 1)">+</button>
                                </div>
                            </div>
                            <div class="form-group stat-input">
                                <label><i class="fas fa-hand-paper"></i> Rebotes</label>
                                <div class="input-number">
                                    <button type="button" onclick="cambiarValor('rebotes', -1)">-</button>
                                    <input type="number" id="rebotes" name="rebotes" value="<?php echo $estadisticaEditar['rebotes'] ?? 0; ?>" min="0">
                                    <button type="button" onclick="cambiarValor('rebotes', 1)">+</button>
                                </div>
                            </div>
                            <div class="form-group stat-input">
                                <label><i class="fas fa-share-alt"></i> Asistencias</label>
                                <div class="input-number">
                                    <button type="button" onclick="cambiarValor('asistencias', -1)">-</button>
                                    <input type="number" id="asistencias" name="asistencias" value="<?php echo $estadisticaEditar['asistencias'] ?? 0; ?>" min="0">
                                    <button type="button" onclick="cambiarValor('asistencias', 1)">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> <?php echo $estadisticaEditar ? 'Actualizar Estadísticas' : 'Guardar Estadísticas'; ?>
                        </button>
                        <?php if($estadisticaEditar): ?>
                            <a href="estadisticas.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabla de Estadísticas -->
            <div class="data-card">
                <div class="data-header">
                    <h3><i class="fas fa-list"></i> Registro de Estadísticas</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchEstadistica" placeholder="Buscar por jugador...">
                    </div>
                </div>
                
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert-success-custom">
                        <i class="fas fa-check-circle"></i> Estadística <?php echo $_GET['msg']; ?> correctamente
                    </div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="data-table" id="estadisticasTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Jugador</th>
                                <th>Partido</th>
                                <th>PTS</th>
                                <th>REB</th>
                                <th>AST</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if(mysqli_num_rows($estadisticas) > 0): 
                                $contador = 1;
                                while($est = mysqli_fetch_assoc($estadisticas)): 
                            ?>
                                <tr>
                                    <td class="id-cell"><?php echo $contador++; ?></td>
                                    <td class="player-cell">
                                        <div class="player-stats-info">
                                            <div class="player-stats-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo $est['nombre'] . ' ' . $est['apellido']; ?></strong>
                                                <br>
                                                <small><?php echo $est['equipo_nombre']; ?> - #<?php echo $est['numero']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="match-stats-info">
                                            <small><?php echo $est['local_nombre'] . ' vs ' . $est['visitante_nombre']; ?></small>
                                        </div>
                                    </td>
                                    <td class="stat-cell puntos-cell">
                                        <span class="stat-value puntos"><?php echo $est['puntos']; ?></span>
                                    </td>
                                    <td class="stat-cell rebotes-cell">
                                        <span class="stat-value rebotes"><?php echo $est['rebotes']; ?></span>
                                    </td>
                                    <td class="stat-cell asistencias-cell">
                                        <span class="stat-value asistencias"><?php echo $est['asistencias']; ?></span>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y', strtotime($est['fecha'])); ?></small>
                                    </td>
                                    <td class="actions-cell">
                                        <a href="?editar=<?php echo $est['id_estadistica']; ?>" class="btn-icon edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $est['id_estadistica']; ?>)" class="btn-icon delete" title="Eliminar">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </table>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-row">
                                        <i class="fas fa-chart-line"></i>
                                        <p>No hay estadísticas registradas</p>
                                        <small>Comienza registrando estadísticas de partidos</small>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Cambiar valor de inputs numéricos
        function cambiarValor(campo, delta) {
            let input = document.getElementById(campo);
            let nuevoValor = parseInt(input.value) + delta;
            if (nuevoValor >= 0) {
                input.value = nuevoValor;
            }
        }
        
        // Búsqueda en tiempo real
        document.getElementById('searchEstadistica').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let tableRows = document.querySelectorAll('#estadisticasTable tbody tr');
            
            tableRows.forEach(row => {
                let text = row.textContent.toLowerCase();
                if (text.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Confirmación de eliminación con SweetAlert
        function confirmDelete(id) {
            Swal.fire({
                title: '¿Eliminar estadística?',
                text: "Esta acción no se puede deshacer",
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