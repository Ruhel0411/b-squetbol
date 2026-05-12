<?php

require_once 'config/conexion.php';
require_once 'header.php';
verificarSesion();

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guardar'])) {
        $id_equipo = $_POST['id_equipo'];
        $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
        $apellido = mysqli_real_escape_string($conexion, $_POST['apellido']);
        $posicion = mysqli_real_escape_string($conexion, $_POST['posicion']);
        $numero = $_POST['numero'];
        $edad = $_POST['edad'];
        $altura = $_POST['altura'];
        $peso = $_POST['peso'];
        
        $query = "INSERT INTO jugadores (id_equipo, nombre, apellido, posicion, numero, edad, altura, peso) VALUES ($id_equipo, '$nombre', '$apellido', '$posicion', $numero, $edad, $altura, $peso)";
        mysqli_query($conexion, $query);
        header("Location: jugadores.php?msg=Creado");
        exit();
    } elseif (isset($_POST['editar'])) {
        $id = $_POST['id'];
        $id_equipo = $_POST['id_equipo'];
        $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
        $apellido = mysqli_real_escape_string($conexion, $_POST['apellido']);
        $posicion = mysqli_real_escape_string($conexion, $_POST['posicion']);
        $numero = $_POST['numero'];
        $edad = $_POST['edad'];
        $altura = $_POST['altura'];
        $peso = $_POST['peso'];
        
        $query = "UPDATE jugadores SET id_equipo=$id_equipo, nombre='$nombre', apellido='$apellido', posicion='$posicion', numero=$numero, edad=$edad, altura=$altura, peso=$peso WHERE id_jugador=$id";
        mysqli_query($conexion, $query);
        header("Location: jugadores.php?msg=Editado");
        exit();
    }
}

// Eliminar jugador
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    mysqli_query($conexion, "UPDATE jugadores SET estado=0 WHERE id_jugador=$id");
    header("Location: jugadores.php?msg=Eliminado");
    exit();
}

// Obtener datos para editar
$jugadorEditar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $result = mysqli_query($conexion, "SELECT * FROM jugadores WHERE id_jugador = $id");
    $jugadorEditar = mysqli_fetch_assoc($result);
}

// Listar jugadores
$jugadores = mysqli_query($conexion, "
    SELECT j.*, e.nombre as equipo_nombre 
    FROM jugadores j
    JOIN equipos e ON j.id_equipo = e.id_equipo
    WHERE j.estado=1
    ORDER BY j.nombre
");

// Equipos para combobox
$equipos = mysqli_query($conexion, "SELECT id_equipo, nombre FROM equipos WHERE estado=1");
$totalJugadores = mysqli_num_rows($jugadores);
mysqli_data_seek($jugadores, 0); // Reset pointer
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jugadores | Sistema de Baloncesto</title>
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
            <li class="active"><a href="jugadores.php"><i class="fas fa-user-friends"></i> Jugadores</a></li>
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
                <h2><i class="fas fa-user-friends"></i> Gestión de Jugadores</h2>
                <p>Administra los jugadores de baloncesto</p>
            </div>
        </div>

        <div class="content-wrapper">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalJugadores; ?></h3>
                        <p>Total Jugadores</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon active">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo mysqli_num_rows($equipos); ?></h3>
                        <p>Equipos Activos</p>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <div class="form-header">
                    <h3><i class="fas fa-<?php echo $jugadorEditar ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $jugadorEditar ? 'Editar Jugador' : 'Registrar Nuevo Jugador'; ?></h3>
                </div>
                <form method="POST" class="modern-form">
                    <?php if($jugadorEditar): ?>
                        <input type="hidden" name="id" value="<?php echo $jugadorEditar['id_jugador']; ?>">
                        <input type="hidden" name="editar" value="1">
                    <?php else: ?>
                        <input type="hidden" name="guardar" value="1">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-users"></i> Equipo</label>
                            <select name="id_equipo" required>
                                <option value="">Seleccione equipo</option>
                                <?php 
                                mysqli_data_seek($equipos, 0);
                                while($equipo = mysqli_fetch_assoc($equipos)): 
                                ?>
                                    <option value="<?php echo $equipo['id_equipo']; ?>" <?php echo ($jugadorEditar['id_equipo'] ?? '') == $equipo['id_equipo'] ? 'selected' : ''; ?>>
                                        <?php echo $equipo['nombre']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Número de Camiseta</label>
                            <input type="number" name="numero" value="<?php echo $jugadorEditar['numero'] ?? ''; ?>" placeholder="Ej: 23">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nombre</label>
                            <input type="text" name="nombre" required value="<?php echo $jugadorEditar['nombre'] ?? ''; ?>" placeholder="Nombre del jugador">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Apellido</label>
                            <input type="text" name="apellido" value="<?php echo $jugadorEditar['apellido'] ?? ''; ?>" placeholder="Apellido del jugador">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-basketball-ball"></i> Posición</label>
                            <select name="posicion">
                                <option value="">Seleccione posición</option>
                                <option value="Base" <?php echo ($jugadorEditar['posicion'] ?? '') == 'Base' ? 'selected' : ''; ?>>🏀 Base (PG)</option>
                                <option value="Escolta" <?php echo ($jugadorEditar['posicion'] ?? '') == 'Escolta' ? 'selected' : ''; ?>>🎯 Escolta (SG)</option>
                                <option value="Alero" <?php echo ($jugadorEditar['posicion'] ?? '') == 'Alero' ? 'selected' : ''; ?>>⭐ Alero (SF)</option>
                                <option value="Ala-pivot" <?php echo ($jugadorEditar['posicion'] ?? '') == 'Ala-pivot' ? 'selected' : ''; ?>>💪 Ala-Pívot (PF)</option>
                                <option value="Pivot" <?php echo ($jugadorEditar['posicion'] ?? '') == 'Pivot' ? 'selected' : ''; ?>>🏆 Pívot (C)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Edad</label>
                            <input type="number" name="edad" value="<?php echo $jugadorEditar['edad'] ?? ''; ?>" placeholder="Edad">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-arrow-up"></i> Altura (metros)</label>
                            <input type="number" step="0.01" name="altura" value="<?php echo $jugadorEditar['altura'] ?? ''; ?>" placeholder="Ej: 1.95">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-weight-hanging"></i> Peso (kg)</label>
                            <input type="number" step="0.01" name="peso" value="<?php echo $jugadorEditar['peso'] ?? ''; ?>" placeholder="Ej: 85.5">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> <?php echo $jugadorEditar ? 'Actualizar Jugador' : 'Guardar Jugador'; ?>
                        </button>
                        <?php if($jugadorEditar): ?>
                            <a href="jugadores.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabla de Jugadores -->
            <div class="data-card">
                <div class="data-header">
                    <h3><i class="fas fa-list"></i> Lista de Jugadores</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchJugador" placeholder="Buscar jugador...">
                    </div>
                </div>
                
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert-success-custom">
                        <i class="fas fa-check-circle"></i> Jugador <?php echo $_GET['msg']; ?> correctamente
                    </div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="data-table" id="jugadoresTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Jugador</th>
                                <th>Equipo</th>
                                <th>Posición</th>
                                <th>N°</th>
                                <th>Edad</th>
                                <th>Altura</th>
                                <th>Peso</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($jugadores, 0);
                            if(mysqli_num_rows($jugadores) > 0): 
                                $contador = 1;
                                while($jugador = mysqli_fetch_assoc($jugadores)): 
                            ?>
                                <tr>
                                    <td class="id-cell"><?php echo $contador++; ?></td>
                                    <td class="player-name-cell">
                                        <div class="player-info">
                                            <div class="player-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo $jugador['nombre'] . ' ' . $jugador['apellido']; ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="team-badge">
                                            <i class="fas fa-users"></i> <?php echo $jugador['equipo_nombre']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $posicionIcon = [
                                            'Base' => '🏀',
                                            'Escolta' => '🎯',
                                            'Alero' => '⭐',
                                            'Ala-pivot' => '💪',
                                            'Pivot' => '🏆'
                                        ];
                                        $icon = $posicionIcon[$jugador['posicion']] ?? '🏃';
                                        ?>
                                        <span class="position-badge"><?php echo $icon; ?> <?php echo $jugador['posicion'] ?: 'No asignada'; ?></span>
                                    </td>
                                    <td class="number-cell">#<?php echo $jugador['numero'] ?: '?'; ?></td>
                                    <td><?php echo $jugador['edad'] ?: '—'; ?> años</td>
                                    <td><?php echo $jugador['altura'] ?: '—'; ?> m</td>
                                    <td><?php echo $jugador['peso'] ?: '—'; ?> kg</td>
                                    <td class="actions-cell">
                                        <a href="?editar=<?php echo $jugador['id_jugador']; ?>" class="btn-icon edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $jugador['id_jugador']; ?>)" class="btn-icon delete" title="Eliminar">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="empty-row">
                                        <i class="fas fa-user-friends"></i>
                                        <p>No hay jugadores registrados</p>
                                        <small>Comienza agregando tu primer jugador</small>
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
        document.getElementById('searchJugador').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let tableRows = document.querySelectorAll('#jugadoresTable tbody tr');
            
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
                title: '¿Eliminar jugador?',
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