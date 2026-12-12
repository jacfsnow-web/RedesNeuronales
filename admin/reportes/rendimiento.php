<?php
/**
 * ============================================================================
 * REPORTE DE RENDIMIENTO - ADMIN
 * ============================================================================
 * Archivo: admin/reportes/rendimiento.php
 * Descripcion: Reporte de rendimiento por grupo/materia/docente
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

// Filtros
$id_grupo = isset($_GET['grupo']) ? (int)$_GET['grupo'] : null;
$id_materia = isset($_GET['materia']) ? (int)$_GET['materia'] : null;
$id_docente = isset($_GET['docente']) ? (int)$_GET['docente'] : null;

$datos = ReportesController::reporte_rendimiento_grupo($id_grupo, $id_materia, $id_docente);

// Opciones para filtros
$grupos = ConexionBD::obtener_filas("SELECT id_grupo, codigo_grupo, nombre_grupo FROM grupos WHERE estado = 'activo' ORDER BY codigo_grupo");
$materias = ConexionBD::obtener_filas("SELECT id_materia, nombre_materia, codigo_materia FROM materias WHERE estado = 'activo' ORDER BY nombre_materia");
$docentes = ConexionBD::obtener_filas("SELECT d.id_docente, u.nombre, u.apellido FROM docentes d JOIN usuarios u ON d.id_usuario = u.id_usuario ORDER BY u.apellido, u.nombre");

$umbral = obtener_configuracion('umbral_aprobacion') ?? 60;

$titulo_pagina = 'Reporte de Rendimiento';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Reportes</a></li>
            <li class="breadcrumb-item active">Rendimiento</li>
        </ol>
    </nav>

    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-chart-line"></i> Rendimiento por Grupo</h2></div>
        <div class="col-md-6 text-end">
            <a href="exportar.php?tipo=rendimiento&grupo=<?php echo $id_grupo ?? ''; ?>&materia=<?php echo $id_materia ?? ''; ?>&docente=<?php echo $id_docente ?? ''; ?>" class="btn btn-success"><i class="fas fa-download"></i> Exportar CSV</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <select name="grupo" class="form-select">
                        <option value="">Todos los grupos</option>
                        <?php foreach ($grupos as $g): ?>
                            <option value="<?php echo (int)$g['id_grupo']; ?>" <?php echo ($id_grupo == $g['id_grupo']) ? 'selected' : ''; ?>><?php echo escapar($g['codigo_grupo'] . ' - ' . $g['nombre_grupo']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="materia" class="form-select">
                        <option value="">Todas las materias</option>
                        <?php foreach ($materias as $m): ?>
                            <option value="<?php echo (int)$m['id_materia']; ?>" <?php echo ($id_materia == $m['id_materia']) ? 'selected' : ''; ?>><?php echo escapar($m['nombre_materia']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="docente" class="form-select">
                        <option value="">Todos los docentes</option>
                        <?php foreach ($docentes as $d): ?>
                            <option value="<?php echo (int)$d['id_docente']; ?>" <?php echo ($id_docente == $d['id_docente']) ? 'selected' : ''; ?>><?php echo escapar($d['apellido'] . ' ' . $d['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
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
                        <th>Grupo</th>
                        <th>Materia</th>
                        <th>Docente</th>
                        <th>Alumnos</th>
                        <th>Promedio</th>
                        <th>Min</th>
                        <th>Max</th>
                        <th>Aprobados</th>
                        <th>Reprobados</th>
                        <th>% Aprob.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos as $fila):
                        $promedio = round((float)$fila['promedio'], 2);
                        $clase = $promedio < $umbral ? 'text-danger' : ($promedio < 80 ? 'text-warning' : 'text-success');
                        $total_alumnos = (int)$fila['total_alumnos'];
                        $aprobados = (int)$fila['aprobados'];
                        $reprobados = (int)$fila['reprobados'];
                        $pct = $total_alumnos > 0 ? round(($aprobados / $total_alumnos) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?php echo escapar($fila['codigo_grupo']); ?></td>
                            <td><?php echo escapar($fila['nombre_materia']); ?></td>
                            <td><?php echo escapar($fila['docente_apellido'] . ' ' . $fila['docente_nombre']); ?></td>
                            <td><?php echo $total_alumnos; ?></td>
                            <td class="fw-bold <?php echo $clase; ?>"><?php echo formatear_numero($promedio); ?></td>
                            <td><?php echo formatear_numero($fila['minima']); ?></td>
                            <td><?php echo formatear_numero($fila['maxima']); ?></td>
                            <td><?php echo $aprobados; ?></td>
                            <td><?php echo $reprobados; ?></td>
                            <td><?php echo $pct; ?>%</td>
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
