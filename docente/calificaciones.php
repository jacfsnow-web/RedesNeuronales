<?php
/**
 * ============================================================================
 * CALIFICACIONES - DOCENTE
 * ============================================================================
 * Archivo: docente/calificaciones.php
 * Descripcion: Resumen de calificaciones capturadas por el docente
 * Acceso: Solo docente
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once '../config/conexion.php';
require_once '../controllers/CalificacionesController.php';
require_once '../includes/helpers.php';
require_once '../includes/pagination.php';

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Docente';

$sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
$id_docente = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_docente) {
    header('Location: dashboard.php?error=docente_no_encontrado');
    exit();
}

// Filtros
$filtros = ['id_docente' => $id_docente];
$grupo_filtro = isset($_GET['grupo']) ? (int)$_GET['grupo'] : 0;
$unidad_filtro = isset($_GET['unidad']) ? (int)$_GET['unidad'] : 0;
$estado_filtro = isset($_GET['estado']) ? trim($_GET['estado']) : '';

if ($grupo_filtro > 0) $filtros['id_grupo'] = $grupo_filtro;
if ($unidad_filtro > 0) $filtros['unidad'] = $unidad_filtro;
if ($estado_filtro !== '' && in_array($estado_filtro, ['borrador','publicada','editada'])) {
    $filtros['estado'] = $estado_filtro;
}

$pagina = obtener_pagina_actual(1);
$resultado = CalificacionesController::obtener_lista($pagina, 10, $filtros);
$calificaciones = $resultado['calificaciones'];
$paginator = $resultado['paginator'];
$total = $resultado['total'];

$stats = CalificacionesController::obtener_estadisticas_globales(['id_docente' => $id_docente]);

// Grupos asignados para filtro
$sql = "SELECT g.id_grupo, g.codigo_grupo, g.nombre_grupo, m.nombre_materia
        FROM asignaciones_docente ad
        JOIN grupos g ON ad.id_grupo = g.id_grupo
        JOIN materias m ON g.id_materia = m.id_materia
        WHERE ad.id_docente = ? AND ad.estado = 'activa' AND g.estado = 'activo'
        ORDER BY m.nombre_materia, g.codigo_grupo";
$grupos_asignados = ConexionBD::obtener_filas($sql, [$id_docente]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Calificaciones - Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
    </style>
</head>
<body class="rol-docente">
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Docente)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    <div class="container-fluid main-content">
        <div class="row">
            <div class="col-lg-3">
                <?php require_once '../includes/menu_docente.php'; ?>
            </div>
            <div class="col-lg-9">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Calificaciones</li>
                    </ol>
                </nav>

                <?php echo mostrar_mensaje_flash(); ?>

                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Total</h6>
                            <div class="number"><?php echo (int)$stats['total']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Publicadas</h6>
                            <div class="number"><?php echo (int)$stats['publicadas']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Borradores</h6>
                            <div class="number"><?php echo (int)$stats['borradores']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Promedio</h6>
                            <div class="number"><?php echo formatear_numero($stats['promedio']); ?></div>
                        </div>
                    </div>
                </div>

                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="mb-0 section-title"><i class="fas fa-star me-2"></i>Mis Calificaciones</h5>
                        <div class="d-flex gap-2">
                            <a href="acciones_calificaciones.php?accion=exportar_csv<?php echo $grupo_filtro ? '&grupo='.$grupo_filtro : ''; echo $unidad_filtro ? '&unidad='.$unidad_filtro : ''; echo $estado_filtro ? '&estado='.urlencode($estado_filtro) : ''; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-download me-1"></i> Exportar CSV</a>
                        </div>
                    </div>
                    <form method="GET" action="calificaciones.php" class="row g-2 mb-3">
                        <div class="col-md-3">
                            <select name="grupo" class="form-select form-select-sm">
                                <option value="">Todos los grupos</option>
                                <?php foreach ($grupos_asignados as $g): ?>
                                    <option value="<?php echo (int)$g['id_grupo']; ?>" <?php echo $grupo_filtro == $g['id_grupo'] ? 'selected' : ''; ?>>
                                        <?php echo escapar($g['nombre_materia'] . ' - ' . $g['codigo_grupo']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="unidad" class="form-select form-select-sm">
                                <option value="">Unidad</option>
                                <?php for ($i=1; $i<=10; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $unidad_filtro == $i ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="estado" class="form-select form-select-sm">
                                <option value="">Estado</option>
                                <option value="borrador" <?php echo $estado_filtro === 'borrador' ? 'selected' : ''; ?>>Borrador</option>
                                <option value="publicada" <?php echo $estado_filtro === 'publicada' ? 'selected' : ''; ?>>Publicada</option>
                                <option value="editada" <?php echo $estado_filtro === 'editada' ? 'selected' : ''; ?>>Editada</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
                            <a href="calificaciones.php" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                        </div>
                    </form>

                    <?php if (count($calificaciones) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Materia</th>
                                        <th>Grupo</th>
                                        <th>Alumno</th>
                                        <th>Unidad</th>
                                        <th>Calif.</th>
                                        <th>Estado</th>
                                        <th>Fecha Eval.</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($calificaciones as $c): ?>
                                    <tr>
                                        <td><?php echo escapar($c['nombre_materia'] . ' (' . $c['codigo_materia'] . ')'); ?></td>
                                        <td><?php echo escapar($c['codigo_grupo'] . ' - ' . $c['nombre_grupo']); ?></td>
                                        <td><?php echo escapar($c['alumno_apellido'] . ', ' . $c['alumno_nombre']); ?></td>
                                        <td><?php echo (int)$c['unidad']; ?></td>
                                        <td><strong><?php echo formatear_numero($c['calificacion']); ?></strong></td>
                                        <td>
                                            <?php if ($c['estado'] === 'borrador'): ?>
                                                <span class="badge bg-warning text-dark">Borrador</span>
                                            <?php elseif ($c['estado'] === 'publicada'): ?>
                                                <span class="badge bg-success">Publicada</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-dark">Editada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo !empty($c['fecha_evaluacion']) ? formatear_fecha_corta($c['fecha_evaluacion']) : '—'; ?></td>
                                        <td>
                                            <a href="ver_calificacion.php?id=<?php echo (int)$c['id_calificacion']; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                            <?php if ($c['estado'] === 'borrador'): ?>
                                                <a href="editar_calificacion.php?id=<?php echo (int)$c['id_calificacion']; ?>" class="btn btn-sm btn-outline-warning">Editar</a>
                                                <a href="acciones_calificaciones.php?accion=publicar&id=<?php echo (int)$c['id_calificacion']; ?>&csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('¿Publicar esta calificacion?');">Publicar</a>
                                            <?php elseif ($c['estado'] === 'editada'): ?>
                                                <a href="editar_calificacion.php?id=<?php echo (int)$c['id_calificacion']; ?>" class="btn btn-sm btn-outline-warning">Editar</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center mt-3">
                            <?php echo $paginator->obtener_html('calificaciones.php', ['grupo'=>$grupo_filtro,'unidad'=>$unidad_filtro,'estado'=>$estado_filtro]); ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No se encontraron calificaciones con los filtros aplicados.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
