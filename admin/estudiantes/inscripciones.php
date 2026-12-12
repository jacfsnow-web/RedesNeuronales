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
$resultado = EstudiantesController::obtener_inscripciones($id_alumno, $pagina, 10);
$inscripciones = $resultado['inscripciones'];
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
            <li class="breadcrumb-item active">Inscripciones</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1>Inscripciones de <?php echo escapar($estudiante['nombre'] . ' ' . $estudiante['apellido']); ?></h1>
            <p class="text-muted">Grupos y materias inscritas</p>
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
                    <h5 class="card-title">Total Inscripciones</h5>
                    <h2 class="text-primary"><?php echo $resultado['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Inscrito</h5>
                    <h2 class="text-success"><?php echo count(array_filter($inscripciones, fn($i) => $i['estado'] === 'inscrito')); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Retirado</h5>
                    <h2 class="text-warning"><?php echo count(array_filter($inscripciones, fn($i) => $i['estado'] === 'retirado')); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Matricula</h5>
                    <p class="text-muted"><?php echo escapar($estudiante['numero_matricula']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de Inscripciones -->
    <div class="card">
        <div class="card-header">
            <h5>Grupos Inscritos</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Materia</th>
                        <th>Grupo</th>
                        <th>Codigo Grupo</th>
                        <th>Fecha Inscripcion</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($inscripciones)): ?>
                        <?php foreach ($inscripciones as $inscripcion): ?>
                            <tr>
                                <td><?php echo escapar($inscripcion['materia_nombre'] ?? '-'); ?> <small class="text-muted">(<?php echo escapar($inscripcion['materia_codigo'] ?? ''); ?>)</small></td>
                                <td><?php echo escapar($inscripcion['grupo_nombre'] ?? '-'); ?></td>
                                <td><span class="badge bg-secondary"><?php echo escapar($inscripcion['grupo_codigo'] ?? ''); ?></span></td>
                                <td><small><?php echo formatear_fecha($inscripcion['fecha_inscripcion']); ?></small></td>
                                <td><?php echo badge_estado($inscripcion['estado']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                No hay inscripciones registradas para este estudiante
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
            <?php echo $paginator->obtener_html('inscripciones.php', ['id' => $id_alumno]); ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
