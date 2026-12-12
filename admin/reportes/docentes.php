<?php
/**
 * ============================================================================
 * REPORTE DE ACTIVIDAD DOCENTE - ADMIN
 * ============================================================================
 * Archivo: admin/reportes/docentes.php
 * Descripcion: Reporte de actividad por docente
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/ReportesController.php';
require_once '../../includes/helpers.php';

$id_docente = !empty($_GET['docente']) ? (int)$_GET['docente'] : null;
$fecha_inicio = !empty($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
$fecha_fin = !empty($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;

$datos = ReportesController::reporte_actividad_docente($id_docente, $fecha_inicio, $fecha_fin);

$docentes = ConexionBD::obtener_filas("SELECT d.id_docente, u.nombre, u.apellido FROM docentes d JOIN usuarios u ON d.id_usuario = u.id_usuario ORDER BY u.apellido, u.nombre");

$titulo_pagina = 'Actividad Docente';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Reportes</a></li>
            <li class="breadcrumb-item active">Actividad Docente</li>
        </ol>
    </nav>

    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-chalkboard-teacher"></i> Actividad Docente</h2></div>
        <div class="col-md-6 text-end">
            <a href="exportar.php?tipo=docentes&docente=<?php echo $id_docente ?? ''; ?>&fecha_inicio=<?php echo $fecha_inicio ?? ''; ?>&fecha_fin=<?php echo $fecha_fin ?? ''; ?>" class="btn btn-success"><i class="fas fa-download"></i> Exportar CSV</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <select name="docente" class="form-select">
                        <option value="">Todos los docentes</option>
                        <?php foreach ($docentes as $d): ?>
                            <option value="<?php echo (int)$d['id_docente']; ?>" <?php echo ($id_docente == $d['id_docente']) ? 'selected' : ''; ?>><?php echo escapar($d['apellido'] . ' ' . $d['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="fecha_inicio" class="form-control" value="<?php echo escapar($fecha_inicio ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <input type="date" name="fecha_fin" class="form-control" value="<?php echo escapar($fecha_fin ?? ''); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (count($datos) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Docente</th>
                        <th>No. Empleado</th>
                        <th>Grupos Asignados</th>
                        <th>Calif. Capturadas</th>
                        <th>Publicadas</th>
                        <th>Editadas</th>
                        <th>Ultima Actividad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos as $fila): ?>
                        <tr>
                            <td><?php echo escapar($fila['docente_apellido'] . ' ' . $fila['docente_nombre']); ?></td>
                            <td><?php echo escapar($fila['numero_empleado']); ?></td>
                            <td><?php echo (int)$fila['grupos_asignados']; ?></td>
                            <td><?php echo (int)$fila['total_calificaciones']; ?></td>
                            <td><?php echo (int)$fila['publicadas']; ?></td>
                            <td><?php echo (int)$fila['editadas']; ?></td>
                            <td><?php echo !empty($fila['ultima_actividad']) ? formatear_fecha($fila['ultima_actividad']) : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No se encontraron datos para los filtros seleccionados.</div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
