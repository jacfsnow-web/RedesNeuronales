<?php
/**
 * ============================================================================
 * LISTA DE PERIODOS ACADEMICOS
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../controllers/PeriodosController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/pagination.php';

$pagina = obtener_pagina_actual(1);
$resultado = PeriodosController::obtener_lista($pagina, 10);
$periodos = $resultado['periodos'];
$paginator = $resultado['paginator'];
$titulo_pagina = 'Periodos Academicos';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Periodos</li>
        </ol>
    </nav>
    <?php echo mostrar_mensaje_flash(); ?>
    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-calendar-alt"></i> Periodos Academicos</h2></div>
        <div class="col-md-6 text-end">
            <a href="crear.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Periodo</a>
        </div>
    </div>
    <div class="card">
        <div class="card-body p-0">
            <?php if (count($periodos) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>ID</th><th>Nombre</th><th>Inicio</th><th>Fin</th><th>Estado</th><th>Actual</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($periodos as $p): ?>
                        <tr>
                            <td>#<?php echo (int)$p['id_periodo']; ?></td>
                            <td><?php echo escapar($p['nombre_periodo']); ?></td>
                            <td><?php echo formatear_fecha_corta($p['fecha_inicio']); ?></td>
                            <td><?php echo formatear_fecha_corta($p['fecha_fin']); ?></td>
                            <td><?php echo badge_estado($p['estado']); ?></td>
                            <td><?php echo $p['es_actual'] ? '<span class="badge bg-success">Si</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
                            <td>
                                <a href="editar.php?id=<?php echo (int)$p['id_periodo']; ?>" class="btn btn-sm btn-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                <a href="acciones.php?accion=eliminar&id=<?php echo (int)$p['id_periodo']; ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('¿Eliminar este periodo?');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="alert alert-info m-3">No hay periodos registrados.</div>
            <?php endif; ?>
        </div>
        <?php if ($paginator && $paginator->obtener_total_paginas() > 1): ?>
            <div class="card-footer bg-light"><?php echo $paginator->obtener_html($_SERVER['PHP_SELF']); ?></div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
