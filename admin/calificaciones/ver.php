<?php
/**
 * ============================================================================
 * VER CALIFICACION (ADMIN)
 * ============================================================================
 * Archivo: admin/calificaciones/ver.php
 * Descripcion: Vista detallada de una calificacion con acciones rapidas.
 * Acceso: Solo administradores
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/CalificacionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Obtener ID
$id_calificacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$calificacion = CalificacionesController::obtener_por_id($id_calificacion);

if (!$calificacion) {
    redirigir_con_mensaje('lista.php', 'La calificacion no existe', 'danger');
}

require_once '../../includes/header.php';
?>

<style>
    .admin-navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .admin-accent { color: #667eea; }
    .admin-bg { background-color: #f8f9fa; }
    .admin-sidebar { background: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
</style>

<div class="container-fluid py-4 admin-bg">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Calificaciones</a></li>
            <li class="breadcrumb-item active">Calificacion #<?php echo (int)$id_calificacion; ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="admin-accent"><i class="fas fa-clipboard-check"></i> Detalle de Calificacion</h1>
        <div>
            <a href="editar.php?id=<?php echo (int)$id_calificacion; ?>" class="btn btn-primary me-2">
                <i class="fas fa-pencil-alt"></i> Editar
            </a>
            <a href="lista.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Informacion del Alumno -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-user-graduate"></i> Informacion del Alumno</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p><strong><?php echo escapar($calificacion['alumno_nombre'] . ' ' . $calificacion['alumno_apellido']); ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Numero de Matricula</h6>
                            <p><?php echo escapar($calificacion['numero_matricula']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informacion del Grupo y Materia -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-users"></i> Grupo y Materia</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Materia</h6>
                            <p><strong><?php echo escapar($calificacion['nombre_materia']); ?></strong> <small class="text-muted">(<?php echo escapar($calificacion['codigo_materia']); ?>)</small></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Grupo</h6>
                            <p><strong><?php echo escapar($calificacion['codigo_grupo']); ?></strong> <small class="text-muted"><?php echo escapar($calificacion['nombre_grupo']); ?></small></p>
                        </div>
                    </div>
                    <?php if (!empty($calificacion['horario'])): ?>
                        <div class="mb-3">
                            <h6 class="text-muted">Horario</h6>
                            <p><?php echo escapar($calificacion['horario']); ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($calificacion['aula'])): ?>
                        <div class="mb-3">
                            <h6 class="text-muted">Aula</h6>
                            <p><?php echo escapar($calificacion['aula']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Detalles de la Calificacion -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-star"></i> Detalles de la Calificacion</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <h6 class="text-muted">Unidad</h6>
                            <p><strong><?php echo (int)$calificacion['unidad']; ?></strong></p>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Calificacion</h6>
                            <p><strong class="admin-accent" style="font-size: 1.25rem;"><?php echo formatear_numero($calificacion['calificacion'], 2); ?></strong></p>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Estado</h6>
                            <p>
                                <?php if ($calificacion['estado'] === 'borrador'): ?>
                                    <span class="badge bg-warning text-dark" style="font-size: 1rem;">Borrador</span>
                                <?php elseif ($calificacion['estado'] === 'publicada'): ?>
                                    <span class="badge bg-success" style="font-size: 1rem;">Publicada</span>
                                <?php elseif ($calificacion['estado'] === 'editada'): ?>
                                    <span class="badge bg-info text-dark" style="font-size: 1rem;">Editada</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Fecha de Evaluacion</h6>
                            <p><?php echo !empty($calificacion['fecha_evaluacion']) ? formatear_fecha_corta($calificacion['fecha_evaluacion']) : '—'; ?></p>
                        </div>
                    </div>

                    <div class="mb-3">
                        <h6 class="text-muted">Descripcion de la Evaluacion</h6>
                        <p><?php echo !empty($calificacion['descripcion_evaluacion']) ? nl2br(escapar($calificacion['descripcion_evaluacion'])) : '—'; ?></p>
                    </div>

                    <div class="mb-0">
                        <h6 class="text-muted">Observaciones</h6>
                        <p><?php echo !empty($calificacion['observaciones']) ? nl2br(escapar($calificacion['observaciones'])) : '—'; ?></p>
                    </div>
                </div>
            </div>

            <!-- Informacion del Docente -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chalkboard-user"></i> Informacion del Docente</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p><strong><?php echo escapar($calificacion['docente_nombre'] . ' ' . $calificacion['docente_apellido']); ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Numero de Empleado</h6>
                            <p><?php echo escapar($calificacion['numero_empleado']); ?></p>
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
                    <h5><i class="fas fa-clock"></i> Fechas</h5>
                </div>
                <div class="card-body small">
                    <h6 class="text-muted">Creado</h6>
                    <p><?php echo formatear_fecha($calificacion['fecha_creacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($calificacion['fecha_creacion']); ?></small></p>

                    <hr>

                    <h6 class="text-muted">Ultima Actualizacion</h6>
                    <p><?php echo formatear_fecha($calificacion['fecha_actualizacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($calificacion['fecha_actualizacion']); ?></small></p>

                    <?php if (!empty($calificacion['fecha_publicacion'])): ?>
                        <hr>
                        <h6 class="text-muted">Fecha de Publicacion</h6>
                        <p><?php echo formatear_fecha($calificacion['fecha_publicacion']); ?></p>
                        <p><small class="text-muted"><?php echo tiempo_transcurrido($calificacion['fecha_publicacion']); ?></small></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Acciones Rapidas -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bolt"></i> Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="editar.php?id=<?php echo (int)$id_calificacion; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-pencil-alt"></i> Editar Calificacion
                    </a>

                    <?php if ($calificacion['estado'] !== 'publicada'): ?>
                        <a href="acciones.php?accion=cambiar_estado&amp;id=<?php echo (int)$id_calificacion; ?>&amp;estado=publicada&amp;csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-success btn-sm" onclick="return confirm('Esta seguro de cambiar el estado a PUBLICADA?');">
                            <i class="fas fa-check-circle"></i> Publicar
                        </a>
                    <?php endif; ?>

                    <?php if ($calificacion['estado'] !== 'borrador'): ?>
                        <a href="acciones.php?accion=cambiar_estado&amp;id=<?php echo (int)$id_calificacion; ?>&amp;estado=borrador&amp;csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-warning btn-sm" onclick="return confirm('Esta seguro de cambiar el estado a BORRADOR?');">
                            <i class="fas fa-undo"></i> Revertir a Borrador
                        </a>
                    <?php endif; ?>

                    <?php if ($calificacion['estado'] !== 'editada'): ?>
                        <a href="acciones.php?accion=cambiar_estado&amp;id=<?php echo (int)$id_calificacion; ?>&amp;estado=editada&amp;csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-info btn-sm" onclick="return confirm('Esta seguro de cambiar el estado a EDITADA?');">
                            <i class="fas fa-pen"></i> Marcar como Editada
                        </a>
                    <?php endif; ?>

                    <a href="acciones.php?accion=eliminar&amp;id=<?php echo (int)$id_calificacion; ?>&amp;csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de ELIMINAR esta calificacion? Esta accion no se puede deshacer.');">
                        <i class="fas fa-trash-alt"></i> Eliminar Calificacion
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
