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

$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$resultado = EstudiantesController::obtener_calificaciones($id_alumno, $pagina, 10);
$calificaciones = $resultado['calificaciones'];
$paginator = $resultado['paginator'];

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Estudiantes</a></li>
            <li class="breadcrumb-item"><a href="ver.php?id=<?php echo $estudiante['id_alumno']; ?>"><?php echo escapar($estudiante['apellido'] . ', ' . $estudiante['nombre']); ?></a></li>
            <li class="breadcrumb-item active">Calificaciones</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1>Calificaciones de <?php echo escapar($estudiante['nombre'] . ' ' . $estudiante['apellido']); ?></h1>
            <p class="text-muted">Historial de calificaciones por grupo y unidad</p>
        </div>
        <div>
            <a href="ver.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Calificaciones</h5>
                    <h2 class="text-primary"><?php echo $resultado['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Promedio General</h5>
                    <h2 class="text-info">
                        <?php
                        $promedio = 0;
                        if (!empty($calificaciones)) {
                            $suma = array_sum(array_column($calificaciones, 'calificacion'));
                            $promedio = $suma / count($calificaciones);
                        }
                        echo formatear_numero($promedio);
                        ?>
                    </h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Publicadas</h5>
                    <h2 class="text-success"><?php echo count(array_filter($calificaciones, fn($c) => $c['estado'] === 'publicada')); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Borradores</h5>
                    <h2 class="text-warning"><?php echo count(array_filter($calificaciones, fn($c) => $c['estado'] === 'borrador')); ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de Calificaciones -->
    <div class="card">
        <div class="card-header">
            <h5>Detalle de Calificaciones</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Materia</th>
                        <th>Grupo</th>
                        <th>Unidad</th>
                        <th>Calificacion</th>
                        <th>Estado</th>
                        <th>Fecha Evaluacion</th>
                        <th>Docente</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($calificaciones)): ?>
                        <?php foreach ($calificaciones as $cal): ?>
                            <tr>
                                <td><?php echo escapar($cal['materia_nombre'] ?? '-'); ?> <small class="text-muted">(<?php echo escapar($cal['materia_codigo'] ?? ''); ?>)</small></td>
                                <td><?php echo escapar($cal['grupo_nombre'] ?? '-'); ?> <small class="text-muted">(<?php echo escapar($cal['grupo_codigo'] ?? ''); ?>)</small></td>
                                <td><span class="badge bg-secondary"><?php echo $cal['unidad']; ?></span></td>
                                <td><strong><?php echo formatear_numero($cal['calificacion']); ?></strong></td>
                                <td><?php echo badge_estado($cal['estado']); ?></td>
                                <td><small><?php echo !empty($cal['fecha_evaluacion']) ? formatear_fecha_corta($cal['fecha_evaluacion']) : '--'; ?></small></td>
                                <td><?php echo escapar($cal['docente_nombre'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No hay calificaciones registradas para este estudiante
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
            <?php echo $paginator->obtener_html('calificaciones.php', ['id' => $id_alumno]); ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
