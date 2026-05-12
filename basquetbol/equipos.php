<?php

require_once 'config/conexion.php';
require_once 'header.php';
verificarSesion();

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guardar'])) {
        $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
        $ciudad = mysqli_real_escape_string($conexion, $_POST['ciudad']);
        $entrenador = mysqli_real_escape_string($conexion, $_POST['entrenador']);
        $fecha_creacion = $_POST['fecha_creacion'];
        
        $query = "INSERT INTO equipos (nombre, ciudad, entrenador, fecha_creacion) VALUES ('$nombre', '$ciudad', '$entrenador', '$fecha_creacion')";
        mysqli_query($conexion, $query);
        
        header("Location: equipos.php?msg=Creado");
        exit();
    } elseif (isset($_POST['editar'])) {
        $id = $_POST['id'];
        $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
        $ciudad = mysqli_real_escape_string($conexion, $_POST['ciudad']);
        $entrenador = mysqli_real_escape_string($conexion, $_POST['entrenador']);
        $fecha_creacion = $_POST['fecha_creacion'];
        
        $query = "UPDATE equipos SET nombre='$nombre', ciudad='$ciudad', entrenador='$entrenador', fecha_creacion='$fecha_creacion' WHERE id_equipo=$id";
        mysqli_query($conexion, $query);
        
        header("Location: equipos.php?msg=Editado");
        exit();
    }
}

// Eliminar equipo
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    mysqli_query($conexion, "UPDATE equipos SET estado=0 WHERE id_equipo=$id");
    header("Location: equipos.php?msg=Eliminado");
    exit();
}

// Obtener datos para editar
$equipoEditar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $result = mysqli_query($conexion, "SELECT * FROM equipos WHERE id_equipo = $id");
    $equipoEditar = mysqli_fetch_assoc($result);
}

// Listar equipos
$equipos = mysqli_query($conexion, "SELECT * FROM equipos WHERE estado=1 ORDER BY nombre");
$totalEquipos = mysqli_num_rows($equipos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipos | Sistema de Baloncesto</title>
    <link rel="stylesheet" href="css/style.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 -->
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
            <li class="active"><a href="equipos.php"><i class="fas fa-users"></i> Equipos</a></li>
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
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalEquipos; ?></h3>
                        <p>Total Equipos</p>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon active">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="summary-info">
                        <h3><?php echo $totalEquipos; ?></h3>
                        <p>Equipos Activos</p>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <div class="form-header">
                    <h3><i class="fas fa-<?php echo $equipoEditar ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $equipoEditar ? 'Editar Equipo' : 'Registrar Nuevo Equipo'; ?></h3>
                </div>
                <form method="POST" class="modern-form">
                    <?php if($equipoEditar): ?>
                        <input type="hidden" name="id" value="<?php echo $equipoEditar['id_equipo']; ?>">
                        <input type="hidden" name="editar" value="1">
                    <?php else: ?>
                        <input type="hidden" name="guardar" value="1">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Nombre del Equipo</label>
                            <input type="text" name="nombre" required value="<?php echo $equipoEditar['nombre'] ?? ''; ?>" placeholder="Ej: Lakers, Bulls, Spurs">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-city"></i> Ciudad</label>
                            <input type="text" name="ciudad" value="<?php echo $equipoEditar['ciudad'] ?? ''; ?>" placeholder="Ciudad de origen">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-chalkboard-user"></i> Entrenador</label>
                            <input type="text" name="entrenador" value="<?php echo $equipoEditar['entrenador'] ?? ''; ?>" placeholder="Nombre del entrenador">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Fecha de Creación</label>
                            <input type="date" name="fecha_creacion" value="<?php echo $equipoEditar['fecha_creacion'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> <?php echo $equipoEditar ? 'Actualizar Equipo' : 'Guardar Equipo'; ?>
                        </button>
                        <?php if($equipoEditar): ?>
                            <a href="equipos.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabla de Equipos -->
            <div class="data-card">
                <div class="data-header">
                    <h3><i class="fas fa-list"></i> Lista de Equipos</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchEquipo" placeholder="Buscar equipo...">
                    </div>
                </div>
                
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert-success-custom">
                        <i class="fas fa-check-circle"></i> Equipo <?php echo $_GET['msg']; ?> correctamente
                    </div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="data-table" id="equiposTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Ciudad</th>
                                <th>Entrenador</th>
                                <th>Fecha Creación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($equipos) > 0): ?>
                                <?php while($equipo = mysqli_fetch_assoc($equipos)): ?>
                                <tr>
                                    <td class="id-cell">#<?php echo $equipo['id_equipo']; ?></td>
                                    <td class="team-name-cell">
                                        <div class="team-info">
                                            <div class="team-avatar">
                                                <i class="fas fa-basketball-ball"></i>
                                            </div>
                                            <strong><?php echo $equipo['nombre']; ?></strong>
                                        </div>
                                    </td>
                                    <td><i class="fas fa-map-marker-alt"></i> <?php echo $equipo['ciudad'] ?: 'No especificada'; ?></td>
                                    <td><i class="fas fa-chalkboard-user"></i> <?php echo $equipo['entrenador'] ?: 'No asignado'; ?></td>
                                    <td><i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y', strtotime($equipo['fecha_creacion'])); ?></td>
                                    <td class="actions-cell">
                                        <a href="?editar=<?php echo $equipo['id_equipo']; ?>" class="btn-icon edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $equipo['id_equipo']; ?>)" class="btn-icon delete" title="Eliminar">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-row">
                                        <i class="fas fa-users-slash"></i>
                                        <p>No hay equipos registrados</p>
                                        <small>Comienza creando tu primer equipo</small>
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
        document.getElementById('searchEquipo').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let tableRows = document.querySelectorAll('#equiposTable tbody tr');
            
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
                title: '¿Eliminar equipo?',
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
<?php require_once 'footer.php'; ?>