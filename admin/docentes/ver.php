<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/DocentesController.php';
require_once '../../includes/helpers.php';

// Obtener ID
$id_docente = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$docente = DocentesController::obtener_por_id($id_docente);

if (!$docente) {
    redirigir_con_mensaje('lista.php', 'El docente no existe', 'danger');
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Docentes</a></li>
            <li class="breadcrumb-item active"><?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></h1>
        <div>
            <a href="editar.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-primary me-2">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="lista.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Información Personal -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Información Personal</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">ID</h6>
                            <p><?php echo $docente['id_docente']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Estado</h6>
                            <p><?php echo badge_estado($docente['estado']); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p><?php echo escapar($docente['nombre']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Apellido</h6>
                            <p><?php echo escapar($docente['apellido']); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Email</h6>
                            <p><?php echo escapar($docente['email']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Usuario</h6>
                            <p><?php echo escapar($docente['usuario']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información Académica -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Información Académica</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Número de Empleado</h6>
                            <p><span class="badge bg-secondary"><?php echo escapar($docente['numero_empleado']); ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Teléfono</h6>
                            <p><?php echo escapar($docente['telefono'] ?? '-'); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Departamento</h6>
                            <p><?php echo escapar($docente['departamento'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Especialidad</h6>
                            <p><?php echo escapar($docente['especialidad'] ?? '-'); ?></p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Fecha de Contratación</h6>
                            <p><?php echo !empty($docente['fecha_contratacion']) ? formatear_fecha_corta($docente['fecha_contratacion']) : '-'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Lateral -->
        <div class="col-lg-4">
            <!-- Fechas -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Fechas</h5>
                </div>
                <div class="card-body small">
                    <h6 class="text-muted">Creado</h6>
                    <p><?php echo formatear_fecha($docente['fecha_creacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($docente['fecha_creacion']); ?></small></p>

                    <hr>

                    <h6 class="text-muted">Última Actualización</h6>
                    <p><?php echo formatear_fecha($docente['fecha_actualizacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($docente['fecha_actualizacion']); ?></small></p>
                </div>
            </div>

            <!-- Acciones Rápidas -->
            <div class="card">
                <div class="card-header">
                    <h5>Acciones Rápidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="editar.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    <a href="asignaciones.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-info btn-sm">
                        <i class="bi bi-journal-bookmark"></i> Asignaciones
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo $docente['id_docente']; ?>&estado=<?php echo $docente['estado'] === 'activo' ? 'inactivo' : 'activo'; ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-toggle-on"></i> <?php echo $docente['estado'] === 'activo' ? 'Desactivar' : 'Activar'; ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo $docente['id_docente']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Está seguro de eliminar este docente?');">
                        <i class="bi bi-trash"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
