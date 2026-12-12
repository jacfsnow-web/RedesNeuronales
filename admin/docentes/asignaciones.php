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

// Obtener asignaciones
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$resultado = DocentesController::obtener_asignaciones($id_docente, $pagina, 10);
$asignaciones = $resultado['asignaciones'];
$paginator = $resultado['paginator'];

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Docentes</a></li>
            <li class="breadcrumb-item"><a href="ver.php?id=<?php echo $docente['id_docente']; ?>"><?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></a></li>
            <li class="breadcrumb-item active">Asignaciones</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Asignaciones de <?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></h1>
        <div>
            <a href="ver.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <!-- Tabla de Asignaciones -->
    <div class="card">
        <div class="card-header">
            <h5>Asignaciones Docentes</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Materia</th>
                        <th>Grupo</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Fin</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($asignaciones)): ?>
                        <?php foreach ($asignaciones as $asignacion): ?>
                            <tr>
                                <td><?php echo $asignacion['id_asignacion']; ?></td>
                                <td>
                                    <strong><?php echo escapar($asignacion['materia_nombre'] ?? '-'); ?></strong>
                                    <br><small class="text-muted"><?php echo escapar($asignacion['materia_codigo'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar($asignacion['grupo_nombre'] ?? '-'); ?>
                                    <br><small class="text-muted"><?php echo escapar($asignacion['grupo_codigo'] ?? ''); ?></small>
                                </td>
                                <td><?php echo !empty($asignacion['fecha_inicio']) ? formatear_fecha_corta($asignacion['fecha_inicio']) : '-'; ?></td>
                                <td><?php echo !empty($asignacion['fecha_fin']) ? formatear_fecha_corta($asignacion['fecha_fin']) : '-'; ?></td>
                                <td><?php echo badge_estado($asignacion['estado']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No hay asignaciones registradas para este docente
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginación -->
    <?php if ($paginator && $paginator->obtener_total_paginas() > 1): ?>
        <nav aria-label="Paginación" class="mt-4">
            <?php echo $paginator->obtener_html('asignaciones.php?id=' . $id_docente); ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
