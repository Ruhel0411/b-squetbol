<?php

require_once 'config/conexion.php';
require_once 'header.php';
verificarSesion();

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guardar'])) {
        $equipo_local = $_POST['equipo_local'];
        $equipo_visitante = $_POST['equipo_visitante'];
        $fecha = $_POST['fecha'];
        $lugar = mysqli_real_escape_string($conexion, $_POST['lugar']);
        $estado = $_POST['estado'];
        
        $query = "INSERT INTO partidos (equipo_local, equipo_visitante, fecha, lugar, estado) 
                  VALUES ($equipo_local, $equipo_visitante, '$fecha', '$lugar', '$estado')";
        mysqli_query($conexion, $query);
        
        header("Location: partidos.php?msg=Creado");
        exit();
    } elseif (isset($_POST['editar'])) {
        $id = $_POST['id'];
        $equipo_local = $_POST['equipo_local'];
        $equipo_visitante = $_POST['equipo_visitante'];
        $fecha = $_POST['fecha'];
        $lugar = mysqli_real_escape_string($conexion, $_POST['lugar']);
        $estado = $_POST['estado'];
        
        $query = "UPDATE partidos SET equipo_local=$equipo_local, equipo_visitante=$equipo_visitante, 
                  fecha='$fecha', lugar='$lugar', estado='$estado' WHERE id_partido=$id";
        mysqli_query($conexion, $query);
        
        header("Location: partidos.php?msg=Editado");
        exit();
    }
}

// Eliminar partido
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    mysqli_query($conexion, "DELETE FROM partidos WHERE id_partido=$id");
    header("Location: partidos.php?msg=Eliminado");
    exit();
}

// Obtener datos para editar
$partidoEditar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $result = mysqli_query($conexion, "SELECT * FROM partidos WHERE id_partido = $id");
    $partidoEditar = mysqli_fetch_assoc($result);
}

// Listar partidos
$partidos = mysqli_query($conexion, "
    SELECT p.*, e1.nombre as local_nombre, e2.nombre as visitante_nombre,
           r.puntos_local, r.puntos_visitante
    FROM partidos p
    JOIN equipos e1 ON p.equipo_local = e1.id_equipo
    JOIN equipos e2 ON p.equipo_visitante = e2.id_equipo
    LEFT JOIN resultados r ON p.id_partido = r.id_partido
    ORDER BY p.fecha DESC
");

// Equipos para combobox
$equipos = mysqli_query($conexion, "SELECT id_equipo, nombre FROM equipos WHERE estado=1");
$totalPartidos = mysqli_num_rows($partidos);
mysqli_data_seek($partidos, 0);

// Contar partidos programados y jugados
$partidosProgramados = 0;
$partidosJugados = 0;
while($p = mysqli_fetch_assoc($partidos)) {
    if($p['estado'] == 'programado') $partidosProgramados++;
    else $partidosJugados++;
}
mysqli_data_seek($partidos, 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partidos | Sistema de Baloncesto</title>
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
            <li class="active"><a href="partidos.php"><i class="fas fa-calendar-alt"></i> Partidos</a></li>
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
        

        <div class="content-wrapper">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalPartidos; ?></h3>
                        <p>Total Partidos</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon active">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $partidosProgramados; ?></h3>
                        <p>Programados</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $partidosJugados; ?></h3>
                        <p>Finalizados</p>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <div class="form-header">
                    <h3><i class="fas fa-<?php echo $partidoEditar ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $partidoEditar ? 'Editar Partido' : 'Programar Nuevo Partido'; ?></h3>
                </div>
                <form method="POST" class="modern-form">
                    <?php if($partidoEditar): ?>
                        <input type="hidden" name="id" value="<?php echo $partidoEditar['id_partido']; ?>">
                        <input type="hidden" name="editar" value="1">
                    <?php else: ?>
                        <input type="hidden" name="guardar" value="1">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-home"></i> Equipo Local</label>
                            <select name="equipo_local" required>
                                <option value="">Seleccione equipo local</option>
                                <?php 
                                mysqli_data_seek($equipos, 0);
                                while($equipo = mysqli_fetch_assoc($equipos)): 
                                ?>
                                    <option value="<?php echo $equipo['id_equipo']; ?>" <?php echo ($partidoEditar['equipo_local'] ?? '') == $equipo['id_equipo'] ? 'selected' : ''; ?>>
                                        <?php echo $equipo['nombre']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-plane"></i> Equipo Visitante</label>
                            <select name="equipo_visitante" required>
                                <option value="">Seleccione equipo visitante</option>
                                <?php 
                                mysqli_data_seek($equipos, 0);
                                while($equipo = mysqli_fetch_assoc($equipos)): 
                                ?>
                                    <option value="<?php echo $equipo['id_equipo']; ?>" <?php echo ($partidoEditar['equipo_visitante'] ?? '') == $equipo['id_equipo'] ? 'selected' : ''; ?>>
                                        <?php echo $equipo['nombre']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-day"></i> Fecha y Hora</label>
                            <input type="datetime-local" name="fecha" required value="<?php echo isset($partidoEditar['fecha']) ? date('Y-m-d\TH:i', strtotime($partidoEditar['fecha'])) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> Lugar</label>
                            <input type="text" name="lugar" value="<?php echo $partidoEditar['lugar'] ?? ''; ?>" placeholder="Estadio, Coliseo, etc.">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-flag-checkered"></i> Estado</label>
                            <select name="estado">
                                <option value="programado" <?php echo ($partidoEditar['estado'] ?? '') == 'programado' ? 'selected' : ''; ?>>📅 Programado</option>
                                <option value="jugado" <?php echo ($partidoEditar['estado'] ?? '') == 'jugado' ? 'selected' : ''; ?>>✅ Finalizado</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> <?php echo $partidoEditar ? 'Actualizar Partido' : 'Guardar Partido'; ?>
                        </button>
                        <?php if($partidoEditar): ?>
                            <a href="partidos.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabla de Partidos -->
            <div class="data-card">
                <div class="data-header">
                    <h3><i class="fas fa-list"></i> Lista de Partidos</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchPartido" placeholder="Buscar partido...">
                    </div>
                </div>
                
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert-success-custom">
                        <i class="fas fa-check-circle"></i> Partido <?php echo $_GET['msg']; ?> correctamente
                    </div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="data-table" id="partidosTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Local</th>
                                <th>Resultado</th>
                                <th>Visitante</th>
                                <th>Fecha</th>
                                <th>Lugar</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if(mysqli_num_rows($partidos) > 0): 
                                $contador = 1;
                                while($partido = mysqli_fetch_assoc($partidos)): 
                            ?>
                                <tr>
                                    <td class="id-cell"><?php echo $contador++; ?></td>
                                    <td class="team-name-cell">
                                        <div class="team-info">
                                            <div class="team-avatar local">
                                                <i class="fas fa-home"></i>
                                            </div>
                                            <strong><?php echo $partido['local_nombre']; ?></strong>
                                        </div>
                                    </td>
                                    <td class="score-cell">
                                        <?php if($partido['puntos_local'] !== null): ?>
                                            <span class="score-badge">
                                                <strong><?php echo $partido['puntos_local']; ?></strong>
                                                <span class="vs-small">VS</span>
                                                <strong><?php echo $partido['puntos_visitante']; ?></strong>
                                            </span>
                                        <?php else: ?>
                                            <span class="pending-score">— vs —</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="team-name-cell">
                                        <div class="team-info">
                                            <div class="team-avatar visitant">
                                                <i class="fas fa-plane"></i>
                                            </div>
                                            <strong><?php echo $partido['visitante_nombre']; ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="date-info">
                                            <i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($partido['fecha'])); ?>
                                            <br>
                                            <small><i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($partido['fecha'])); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="location-info">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo $partido['lugar'] ?: 'No especificado'; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($partido['estado'] == 'jugado'): ?>
                                            <span class="status-badge completed">
                                                <i class="fas fa-check-circle"></i> Finalizado
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge pending">
                                                <i class="fas fa-clock"></i> Programado
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions-cell">
                                        <a href="?editar=<?php echo $partido['id_partido']; ?>" class="btn-icon edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $partido['id_partido']; ?>)" class="btn-icon delete" title="Eliminar">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-row">
                                        <i class="fas fa-calendar-times"></i>
                                        <p>No hay partidos registrados</p>
                                        <small>Programa tu primer partido</small>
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
        // Búsqueda en tiempo real
        document.getElementById('searchPartido').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let tableRows = document.querySelectorAll('#partidosTable tbody tr');
            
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
                title: '¿Eliminar partido?',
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