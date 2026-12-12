<?php

/** ============================================================================
 * VER ASIGNACION DOCENTE
 * ============================================================================
 * Archivo: admin/asignaciones/ver.php
 * Descripcion: Vista detallada de una asignacion docente
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/AsignacionesController.php';
require_once '../../includes/helpers.php';

// Obtener ID
$id_asignacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$asignacion = AsignacionesController::obtener_por_id($id_asignacion);

if (!$asignacion) {
    redirigir_con_mensaje('lista.php', 'La asignacion no existe', 'danger');
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Asignaciones</a></li>
            <li class="breadcrumb-item active">Asignacion #<?php echo (int)$id_asignacion; ?></li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Detalle de Asignacion</h1>
        <div>
            <a href="editar.php?id=<?php echo (int)$asignacion['id_asignacion']; ?>" class="btn btn-primary me-2">
                <i class="fas fa-edit"></i> Editar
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
                    <h5><i class="fas fa-user-tie"></i> Informacion de la Asignacion</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">ID de Asignacion</h6>
                            <p class="fw-bold"><?php echo (int)$asignacion['id_asignacion']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Estado</h6>
                            <p>
                                <?php if (($asignacion['estado'] ?? '') === 'activa'): ?>
                                    <span class="badge bg-success">Activa</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactiva</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Docente</h6>
                            <p class="fw-bold">
                                <?php echo escapar(($asignacion['docente_apellido'] ?? '') . ' ' . ($asignacion['docente_nombre'] ?? '')); ?>
                            </p>
                            <p class="small text-muted">Numero de Empleado: <?php echo escapar($asignacion['numero_empleado'] ?? ''); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Materia</h6>
                            <p class="fw-bold"><?php echo escapar($asignacion['nombre_materia'] ?? ''); ?></p>
                            <p class="small text-muted">Codigo: <?php echo escapar($asignacion['codigo_materia'] ?? ''); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Grupo</h6>
                            <p class="fw-bold"><?php echo escapar(($asignacion['codigo_grupo'] ?? '') . ' - ' . ($asignacion['nombre_grupo'] ?? '')); ?></p>
                            <p class="small text-muted">Semestre: <?php echo escapar($asignacion['semestre'] ?? ''); ?> | Aula: <?php echo escapar($asignacion['aula'] ?? ''); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Capacidad del Grupo</h6>
                            <p class="fw-bold"><?php echo (int)($asignacion['capacidad'] ?? 0); ?> alumnos</p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Fecha de Inicio</h6>
                            <p class="fw-bold"><?php echo formatear_fecha_corta($asignacion['fecha_inicio'] ?? ''); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Fecha de Fin</h6>
                            <p class="fw-bold"><?php echo !empty($asignacion['fecha_fin']) ? formatear_fecha_corta($asignacion['fecha_fin']) : '<span class="text-muted">— Sin fecha de fin —</span>'; ?></p>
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
                    <h5><i class="fas fa-clock"></i> Fechas del Sistema</h5>
                </div>
                <div class="card-body small">
                    <h6 class="text-muted">Creado</h6>
                    <p><?php echo formatear_fecha($asignacion['fecha_creacion'] ?? ''); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($asignacion['fecha_creacion'] ?? ''); ?></small></p>

                    <hr>

                    <h6 class="text-muted">Ultima Actualizacion</h6>
                    <p><?php echo formatear_fecha($asignacion['fecha_actualizacion'] ?? ''); ?></p>
                    <p><small class="text-muted"><?php echo tiempo_transcurrido($asignacion['fecha_actualizacion'] ?? ''); ?></small></p>
                </div>
            </div>

            <!-- Acciones Rapidas -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bolt"></i> Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="editar.php?id=<?php echo (int)$asignacion['id_asignacion']; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-edit"></i> Editar Asignacion
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo (int)$asignacion['id_asignacion']; ?>&estado=<?php echo ($asignacion['estado'] === 'activa' ? 'inactiva' : 'activa'); ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-toggle-on"></i> <?php echo ($asignacion['estado'] === 'activa' ? 'Desactivar' : 'Activar'); ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo (int)$asignacion['id_asignacion']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de eliminar esta asignacion?');">
                        <i class="fas fa-trash-alt"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
