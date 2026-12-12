<?php
/**
 * ============================================================================
 * REPORTE DE CALIFICACIONES - ADMIN
 * ============================================================================
 * Archivo: admin/reportes/calificaciones.php
 * Descripcion: Reporte detallado de calificaciones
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
require_once '../../includes/pagination.php';

$id_alumno = !empty($_GET['alumno']) ? (int)$_GET['alumno'] : null;
$id_grupo = !empty($_GET['grupo']) ? (int)$_GET['grupo'] : null;
$fecha_inicio = !empty($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
$fecha_fin = !empty($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;

$datos = ReportesController::reporte_calificaciones_alumno($id_alumno, $id_grupo, $fecha_inicio, $fecha_fin);

// Paginacion manual sobre array
$pagina = obtener_pagina_actual(1);
$registros_por_pagina = 20;
$total = count($datos);
$paginator = new Paginator($total, $registros_por_pagina, $pagina);
$offset = $paginator->obtener_offset();
$limit = $paginator->obtener_limit();
$datos_pag = array_slice($datos, $offset, $limit);

$alumnos = ConexionBD::obtener_filas("SELECT a.id_alumno, u.nombre, u.apellido, a.numero_matricula FROM alumnos a JOIN usuarios u ON a.id_usuario = u.id_usuario ORDER BY u.apellido, u.nombre");
$grupos = ConexionBD::obtener_filas("SELECT id_grupo, codigo_grupo, nombre_grupo FROM grupos WHERE estado = 'activo' ORDER BY codigo_grupo");

$params_extra = [];
if ($id_alumno) $params_extra['alumno'] = $id_alumno;
if ($id_grupo) $params_extra['grupo'] = $id_grupo;
if ($fecha_inicio) $params_extra['fecha_inicio'] = $fecha_inicio;
if ($fecha_fin) $params_extra['fecha_fin'] = $fecha_fin;

$titulo_pagina = 'Reporte de Calificaciones';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Reportes</a></li>
            <li class="breadcrumb-item active">Calificaciones</li>
        </ol>
    </nav>

    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-list-ol"></i> Calificaciones Detalladas</h2></div>
        <div class="col-md-6 text-end">
            <a href="exportar.php?tipo=calificaciones&alumno=<?php echo $id_alumno ?? ''; ?>&grupo=<?php echo $id_grupo ?? ''; ?>&fecha_inicio=<?php echo $fecha_inicio ?? ''; ?>&fecha_fin=<?php echo $fecha_fin ?? ''; ?>" class="btn btn-success"><i class="fas fa-download"></i> Exportar CSV</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <select name="alumno" class="form-select">
                        <option value="">Todos los alumnos</option>
                        <?php foreach ($alumnos as $a): ?>
                            <option value="<?php echo (int)$a['id_alumno']; ?>" <?php echo ($id_alumno == $a['id_alumno']) ? 'selected' : ''; ?>><?php echo escapar($a['apellido'] . ' ' . $a['nombre'] . ' (' . $a['numero_matricula'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="grupo" class="form-select">
                        <option value="">Todos los grupos</option>
                        <?php foreach ($grupos as $g): ?>
                            <option value="<?php echo (int)$g['id_grupo']; ?>" <?php echo ($id_grupo == $g['id_grupo']) ? 'selected' : ''; ?>><?php echo escapar($g['codigo_grupo']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="fecha_inicio" class="form-control" placeholder="Fecha inicio" value="<?php echo escapar($fecha_inicio ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <input type="date" name="fecha_fin" class="form-control" placeholder="Fecha fin" value="<?php echo escapar($fecha_fin ?? ''); ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <?php if (count($datos_pag) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Alumno</th>
                        <th>Materia</th>
                        <th>Grupo</th>
                        <th>Unidad</th>
                        <th>Calificacion</th>
                        <th>Estado</th>
                        <th>Fecha Eval.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos_pag as $fila): ?>
                        <tr>
                            <td><?php echo escapar($fila['alumno_apellido'] . ' ' . $fila['alumno_nombre']); ?></td>
                            <td><?php echo escapar($fila['nombre_materia']); ?></td>
                            <td><?php echo escapar($fila['codigo_grupo']); ?></td>
                            <td><?php echo (int)$fila['unidad']; ?></td>
                            <td class="fw-bold"><?php echo formatear_numero($fila['calificacion']); ?></td>
                            <td><?php echo badge_estado($fila['estado']); ?></td>
                            <td><?php echo formatear_fecha_corta($fila['fecha_evaluacion']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
            <small class="text-muted"><?php echo $paginator->obtener_info_texto(); ?></small>
            <?php echo $paginator->obtener_html('calificaciones.php', $params_extra); ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No se encontraron calificaciones para los filtros seleccionados.</div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
