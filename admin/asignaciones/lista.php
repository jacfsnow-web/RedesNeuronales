<?php

/** ============================================================================
 * LISTA DE ASIGNACIONES DOCENTE
 * ============================================================================
 * Archivo: admin/asignaciones/lista.php
 * Descripcion: Vista de listado de asignaciones docente con filtros,
 *              paginacion, estadisticas y acciones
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
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Obtener parametros
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$filtros = [
    'docente' => $_GET['docente'] ?? '',
    'materia' => $_GET['materia'] ?? '',
    'grupo' => $_GET['grupo'] ?? '',
    'estado' => $_GET['estado'] ?? ''
];

// Obtener asignaciones
$resultado = AsignacionesController::obtener_lista($pagina, 10, $filtros);
$asignaciones = $resultado['asignaciones'];
$paginator = $resultado['paginator'];
$estadisticas = AsignacionesController::obtener_estadisticas();

require_once '../../includes/header.php';
?>

<style>
    .btn-accion {
        padding: 4px 8px;
        font-size: 12px;
    }
</style>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Asignaciones</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <!-- Header con titulo y botones -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion de Asignaciones Docente</h1>
        <div>
            <a href="crear.php" class="btn btn-primary me-2">
                <i class="fas fa-plus-circle"></i> Nueva Asignacion
            </a>
            <a href="acciones.php?accion=exportar" class="btn btn-outline-secondary">
                <i class="fas fa-download"></i> Exportar CSV
            </a>
        </div>
    </div>

    <!-- Tarjetas de Estadisticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Asignaciones</h5>
                    <h2 class="text-primary"><?php echo (int)$estadisticas['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Activas</h5>
                    <h2 class="text-success"><?php echo (int)$estadisticas['activas']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Inactivas</h5>
                    <h2 class="text-warning"><?php echo (int)$estadisticas['inactivas']; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario de busqueda y filtros -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-3">
                    <label for="docente" class="form-label">Docente</label>
                    <input type="text" class="form-control" id="docente" name="docente" value="<?php echo escapar($filtros['docente']); ?>" placeholder="Nombre, apellido o numero">
                </div>
                <div class="col-md-3">
                    <label for="materia" class="form-label">Materia</label>
                    <input type="text" class="form-control" id="materia" name="materia" value="<?php echo escapar($filtros['materia']); ?>" placeholder="Nombre o codigo">
                </div>
                <div class="col-md-3">
                    <label for="grupo" class="form-label">Grupo</label>
                    <input type="text" class="form-control" id="grupo" name="grupo" value="<?php echo escapar($filtros['grupo']); ?>" placeholder="Codigo o nombre">
                </div>
                <div class="col-md-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">-- Todos --</option>
                        <option value="activa" <?php echo $filtros['estado'] === 'activa' ? 'selected' : ''; ?>>Activa</option>
                        <option value="inactiva" <?php echo $filtros['estado'] === 'inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="lista.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sync-alt"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Asignaciones -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Docente</th>
                        <th>Materia</th>
                        <th>Grupo</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Fin</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($asignaciones)): ?>
                        <?php foreach ($asignaciones as $a): ?>
                            <tr>
                                <td><?php echo (int)$a['id_asignacion']; ?></td>
                                <td>
                                    <strong><?php echo escapar(($a['docente_apellido'] ?? '') . ' ' . ($a['docente_nombre'] ?? '')); ?></strong>
                                    <br><small class="text-muted"><?php echo escapar($a['numero_empleado'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar($a['nombre_materia'] ?? ''); ?>
                                    <br><small class="text-muted"><?php echo escapar($a['codigo_materia'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar(($a['codigo_grupo'] ?? '') . ' - ' . ($a['nombre_grupo'] ?? '')); ?>
                                </td>
                                <td><?php echo formatear_fecha_corta($a['fecha_inicio'] ?? ''); ?></td>
                                <td><?php echo formatear_fecha_corta($a['fecha_fin'] ?? ''); ?></td>
                                <td>
                                    <?php if (($a['estado'] ?? '') === 'activa'): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="ver.php?id=<?php echo (int)$a['id_asignacion']; ?>" class="btn btn-sm btn-info btn-accion" title="Ver">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo (int)$a['id_asignacion']; ?>" class="btn btn-sm btn-warning btn-accion" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo (int)$a['id_asignacion']; ?>&estado=<?php echo ($a['estado'] === 'activa' ? 'inactiva' : 'activa'); ?>" class="btn btn-sm btn-<?php echo ($a['estado'] === 'activa' ? 'secondary' : 'success'); ?> btn-accion" title="<?php echo ($a['estado'] === 'activa' ? 'Desactivar' : 'Activar'); ?>">
                                        <i class="fas fa-<?php echo ($a['estado'] === 'activa' ? 'toggle-off' : 'toggle-on'); ?>"></i>
                                    </a>
                                    <a href="acciones.php?accion=eliminar&id=<?php echo (int)$a['id_asignacion']; ?>" class="btn btn-sm btn-danger btn-accion" title="Eliminar" onclick="return confirm('Esta seguro de eliminar esta asignacion?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No hay asignaciones registradas
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginacion -->
    <?php if ($paginator && $paginator->obtener_total_paginas() > 1): ?>
        <nav aria-label="Paginacion" class="mt-4">
            <?php echo $paginator->obtener_html('lista.php', $filtros); ?>
        </nav>
    <?php endif; ?>

    <div class="mt-2 text-muted small">
        <?php echo $paginator ? $paginator->obtener_info_texto() : ''; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
