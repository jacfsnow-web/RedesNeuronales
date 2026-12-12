<?php
/**
 * ============================================================================
 * VER INSCRIPCION
 * ============================================================================
 * Archivo: admin/inscripciones/ver.php
 * Descripcion: Vista detallada de una inscripcion
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/InscripcionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Obtener ID
$id_grupo_alumno = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$inscripcion = InscripcionesController::obtener_por_id($id_grupo_alumno);

if (!$inscripcion) {
    redirigir_con_mensaje('lista.php', 'La inscripcion no existe', 'danger');
}

// Verificar capacidad del grupo
$tiene_cupo = InscripcionesController::verificar_capacidad((int)$inscripcion['id_grupo']);
$inscritos = InscripcionesController::obtener_conteo_inscritos((int)$inscripcion['id_grupo']);
$capacidad = (!empty($inscripcion['capacidad']) && (int)$inscripcion['capacidad'] > 0) ? (int)$inscripcion['capacidad'] : 30;

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Inscripciones</a></li>
            <li class="breadcrumb-item active">Inscripcion #<?php echo (int)$id_grupo_alumno; ?></li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Detalle de Inscripcion</h1>
        <div>
            <a href="editar.php?id=<?php echo (int)$id_grupo_alumno; ?>" class="btn btn-primary me-2">
                <i class="fas fa-pencil-alt"></i> Editar
            </a>
            <a href="lista.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Informacion General -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-user-graduate"></i> Informacion del Alumno</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p><strong><?php echo escapar($inscripcion['alumno_nombre'] . ' ' . $inscripcion['alumno_apellido']); ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Numero de Matricula</h6>
                            <p><?php echo escapar($inscripcion['numero_matricula']); ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Email</h6>
                            <p><?php echo escapar($inscripcion['alumno_email']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">ID Alumno</h6>
                            <p><?php echo (int)$inscripcion['id_alumno']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informacion del Grupo -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-users"></i> Informacion del Grupo</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Codigo de Grupo</h6>
                            <p><strong><?php echo escapar($inscripcion['codigo_grupo']); ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p><?php echo escapar($inscripcion['nombre_grupo']); ?></p>
                        </div>
                    </div>

                    <div class="mb-3">
                        <h6 class="text-muted">Materia</h6>
                        <p><?php echo escapar($inscripcion['nombre_materia']); ?> <small class="text-muted">(<?php echo escapar($inscripcion['codigo_materia']); ?>)</small></p>
                    </div>

                    <?php if (!empty($inscripcion['horario'])): ?>
                        <div class="mb-3">
                            <h6 class="text-muted">Horario</h6>
                            <p><?php echo escapar($inscripcion['horario']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($inscripcion['aula'])): ?>
                        <div class="mb-3">
                            <h6 class="text-muted">Aula</h6>
                            <p><?php echo escapar($inscripcion['aula']); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Capacidad</h6>
                            <p><?php echo $capacidad; ?> alumnos</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Cupo</h6>
                            <p>
                                <?php if ($tiene_cupo): ?>
                                    <span class="badge bg-success text-white"><i class="fas fa-check-circle"></i> Disponible (<?php echo $inscritos; ?>/<?php echo $capacidad; ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white"><i class="fas fa-times-circle"></i> Grupo Lleno (<?php echo $inscritos; ?>/<?php echo $capacidad; ?>)</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informacion de la Inscripcion -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-clipboard-list"></i> Detalles de la Inscripcion</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">ID Inscripcion</h6>
                            <p><?php echo (int)$inscripcion['id_grupo_alumno']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Estado</h6>
                            <p>
                                <?php if ($inscripcion['estado'] === 'inscrito'): ?>
                                    <span class="badge bg-success text-white">Inscrito</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white">Retirado</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Fecha de Inscripcion</h6>
                            <p><?php echo formatear_fecha($inscripcion['fecha_inscripcion'], 'd/m/Y'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Creditos de Materia</h6>
                            <p><?php echo (int)($inscripcion['creditos'] ?? 0); ?></p>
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
                    <p><?php echo formatear_fecha($inscripcion['fecha_creacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($inscripcion['fecha_creacion']); ?></small></p>

                    <hr>

                    <h6 class="text-muted">Ultima Actualizacion</h6>
                    <p><?php echo formatear_fecha($inscripcion['fecha_actualizacion']); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($inscripcion['fecha_actualizacion']); ?></small></p>
                </div>
            </div>

            <!-- Acciones Rapidas -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bolt"></i> Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="editar.php?id=<?php echo (int)$id_grupo_alumno; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-pencil-alt"></i> Editar Inscripcion
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo (int)$id_grupo_alumno; ?>&estado=<?php echo $inscripcion['estado'] === 'inscrito' ? 'retirado' : 'inscrito'; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-exchange-alt"></i> <?php echo $inscripcion['estado'] === 'inscrito' ? 'Retirar Alumno' : 'Reinscribir Alumno'; ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo (int)$id_grupo_alumno; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de eliminar esta inscripcion? Esta accion no se puede deshacer.');">
                        <i class="fas fa-trash-alt"></i> Eliminar Inscripcion
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
