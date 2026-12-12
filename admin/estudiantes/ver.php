<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/EstudiantesController.php';
require_once '../../includes/helpers.php';

// Obtener ID
$id_alumno = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$estudiante = EstudiantesController::obtener_por_id($id_alumno);

if (!$estudiante) {
    redirigir_con_mensaje('lista.php', 'El estudiante no existe', 'danger');
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Estudiantes</a></li>
            <li class="breadcrumb-item active"><?php echo escapar($estudiante['apellido'] . ', ' . $estudiante['nombre']); ?></li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><?php echo escapar($estudiante['nombre'] . ' ' . $estudiante['apellido']); ?></h1>
        <div>
            <a href="editar.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-primary me-2">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="lista.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Informacion General -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Informacion del Estudiante</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">ID Alumno</h6>
                            <p><?php echo $estudiante['id_alumno']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Matricula</h6>
                            <p><strong><?php echo escapar($estudiante['numero_matricula']); ?></strong></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p><?php echo escapar($estudiante['nombre']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Apellido</h6>
                            <p><?php echo escapar($estudiante['apellido']); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Email</h6>
                            <p><?php echo escapar($estudiante['email']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Usuario</h6>
                            <p><?php echo escapar($estudiante['usuario']); ?></p>
                        </div>
                    </div>

                    <hr>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Carrera</h6>
                            <p><?php echo escapar($estudiante['carrera']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Semestre</h6>
                            <p><span class="badge bg-info"><?php echo $estudiante['semestre']; ?></span></p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Telefono</h6>
                            <p><?php echo !empty($estudiante['telefono']) ? escapar($estudiante['telefono']) : '<span class="text-muted">--</span>'; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Fecha de Ingreso</h6>
                            <p><?php echo !empty($estudiante['fecha_ingreso']) ? formatear_fecha_corta($estudiante['fecha_ingreso']) : '<span class="text-muted">--</span>'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Lateral -->
        <div class="col-lg-4">
            <!-- Estado -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Estado</h5>
                </div>
                <div class="card-body text-center">
                    <h3><?php echo badge_estado($estudiante['estado']); ?></h3>
                </div>
            </div>

            <!-- Fechas -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Fechas</h5>
                </div>
                <div class="card-body small">
                    <h6 class="text-muted">Creado</h6>
                    <p><?php echo formatear_fecha($estudiante['fecha_creacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($estudiante['fecha_creacion']); ?></small></p>

                    <hr>

                    <h6 class="text-muted">Ultima Actualizacion</h6>
                    <p><?php echo formatear_fecha($estudiante['fecha_actualizacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($estudiante['fecha_actualizacion']); ?></small></p>
                </div>
            </div>

            <!-- Acciones Rapidas -->
            <div class="card">
                <div class="card-header">
                    <h5>Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="editar.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    <a href="inscripciones.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-success btn-sm">
                        <i class="bi bi-journal-text"></i> Inscripciones
                    </a>
                    <a href="calificaciones.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-info btn-sm">
                        <i class="bi bi-clipboard-data"></i> Calificaciones
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo $estudiante['id_alumno']; ?>&estado=<?php echo $estudiante['estado'] === 'activo' ? 'inactivo' : 'activo'; ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-toggle-on"></i> <?php echo $estudiante['estado'] === 'activo' ? 'Desactivar' : 'Activar'; ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de eliminar este estudiante?');">
                        <i class="bi bi-trash"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
