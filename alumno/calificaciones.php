<?php
/**
 * ============================================================================
 * CALIFICACIONES - ALUMNO
 * ============================================================================
 * Archivo: alumno/calificaciones.php
 * Descripcion: Vista para que el alumno consulte sus calificaciones publicadas
 * Acceso: Solo alumno
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../controllers/CalificacionesController.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/pagination.php';

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Alumno';

// Obtener id_alumno
$sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
$alumno = ConexionBD::obtener_fila($sql, [$id_usuario]);
$id_alumno = $alumno ? $alumno['id_alumno'] : null;

if (!$id_alumno) {
    redirigir_con_mensaje('dashboard.php', 'Alumno no encontrado', 'danger');
}

// Filtros
$filtro_grupo = isset($_GET['grupo']) ? (int)$_GET['grupo'] : 0;
$filtro_materia = isset($_GET['materia']) ? trim($_GET['materia']) : '';
$filtro_unidad = isset($_GET['unidad']) ? (int)$_GET['unidad'] : 0;
$busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';

$pagina = obtener_pagina_actual(1);
$registros_por_pagina = 10;

// Obtener calificaciones del alumno solo publicadas/editadas
$donde = "WHERE c.id_alumno = ? AND c.estado IN ('publicada', 'editada')";
$parametros = [$id_alumno];

if ($filtro_grupo > 0) {
    $donde .= " AND c.id_grupo = ?";
    $parametros[] = $filtro_grupo;
}
if ($filtro_materia !== '') {
    $donde .= " AND (m.nombre_materia LIKE ? OR m.codigo_materia LIKE ?)";
    $parametros[] = '%' . $filtro_materia . '%';
    $parametros[] = '%' . $filtro_materia . '%';
}
if ($filtro_unidad > 0) {
    $donde .= " AND c.unidad = ?";
    $parametros[] = $filtro_unidad;
}
if ($busqueda !== '') {
    $donde .= " AND (m.nombre_materia LIKE ? OR m.codigo_materia LIKE ? OR g.codigo_grupo LIKE ?)";
    $parametros[] = '%' . $busqueda . '%';
    $parametros[] = '%' . $busqueda . '%';
    $parametros[] = '%' . $busqueda . '%';
}

$conexion = ConexionBD::obtener_conexion();

// Total
$sql_count = "SELECT COUNT(*) FROM calificaciones c
              JOIN grupos g ON c.id_grupo = g.id_grupo
              JOIN materias m ON g.id_materia = m.id_materia
              " . $donde;
$stmt = $conexion->prepare($sql_count);
$stmt->execute($parametros);
$total = (int)$stmt->fetchColumn();

$paginator = new Paginator($total, $registros_por_pagina, $pagina);

// Calificaciones paginadas
$sql = "SELECT c.*,
               m.nombre_materia, m.codigo_materia,
               g.codigo_grupo, g.nombre_grupo,
               ud.nombre AS docente_nombre, ud.apellido AS docente_apellido
        FROM calificaciones c
        JOIN grupos g ON c.id_grupo = g.id_grupo
        JOIN materias m ON g.id_materia = m.id_materia
        JOIN docentes d ON c.id_docente = d.id_docente
        JOIN usuarios ud ON d.id_usuario = ud.id_usuario
        " . $donde . "
        ORDER BY c.fecha_publicacion DESC, c.fecha_creacion DESC
        LIMIT ? OFFSET ?";
$parametros[] = $paginator->obtener_limit();
$parametros[] = $paginator->obtener_offset();

$stmt = $conexion->prepare($sql);
$stmt->execute($parametros);
$calificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadisticas
$sql_stats = "SELECT COUNT(*) as total,
                     AVG(c.calificacion) as promedio,
                     MAX(c.calificacion) as mejor,
                     COUNT(DISTINCT c.id_grupo) as grupos_con_calif
              FROM calificaciones c
              JOIN grupos g ON c.id_grupo = g.id_grupo
              JOIN materias m ON g.id_materia = m.id_materia
              " . str_replace("LIMIT ? OFFSET ?", "", $sql_count) . "";
// Rehacer stats con parametros correctos (sin limit/offset)
$param_stats = array_slice($parametros, 0, count($parametros) - 2);
$stmt = $conexion->prepare($sql_count);
$stmt->execute($param_stats);
$total_calif = (int)$stmt->fetchColumn();

$promedio = 0;
$mejor = 0;
$grupos_con_calif = 0;
if ($total_calif > 0) {
    $sql = "SELECT AVG(calificacion), MAX(calificacion), COUNT(DISTINCT id_grupo)
            FROM calificaciones
            WHERE id_alumno = ? AND estado IN ('publicada', 'editada')";
    $p = [$id_alumno];
    $stmt = $conexion->prepare($sql);
    $stmt->execute($p);
    $row = $stmt->fetch(PDO::FETCH_NUM);
    $promedio = round((float)$row[0], 2);
    $mejor = (float)$row[1];
    $grupos_con_calif = (int)$row[2];
}

// Grupos inscritos para filtro
$sql = "SELECT g.id_grupo, g.codigo_grupo, g.nombre_grupo, m.nombre_materia
        FROM grupo_alumnos ga
        JOIN grupos g ON ga.id_grupo = g.id_grupo
        JOIN materias m ON g.id_materia = m.id_materia
        WHERE ga.id_alumno = ? AND ga.estado = 'inscrito'
        ORDER BY m.nombre_materia, g.codigo_grupo";
$grupos_filtro = ConexionBD::obtener_filas($sql, [$id_alumno]);

$umbral = obtener_configuracion('umbral_aprobacion') ?? 60;

$params_extra = [];
if ($filtro_grupo > 0) $params_extra['grupo'] = $filtro_grupo;
if ($filtro_materia !== '') $params_extra['materia'] = $filtro_materia;
if ($filtro_unidad > 0) $params_extra['unidad'] = $filtro_unidad;
if ($busqueda !== '') $params_extra['busqueda'] = $busqueda;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Calificaciones - Alumno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #28a745 0%, #218838 100%); }
    </style>
</head>
<body class="rol-alumno">
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Alumno)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    <div class="container-fluid main-content">
        <div class="row">
            <div class="col-lg-3">
                <?php require_once '../includes/menu_alumno.php'; ?>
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
                            <h6>Total Publicadas</h6>
                            <div class="number"><?php echo (int)$total_calif; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Promedio General</h6>
                            <div class="number"><?php echo formatear_numero($promedio); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Mejor Calificación</h6>
                            <div class="number"><?php echo formatear_numero($mejor); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6>Grupos con Calificaciones</h6>
                            <div class="number"><?php echo (int)$grupos_con_calif; ?></div>
                        </div>
                    </div>
                </div>

                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="m-0 section-title"><i class="fas fa-star me-2"></i>Mis Calificaciones</h5>
                        <div class="d-flex gap-2">
                            <a href="acciones_calificaciones.php?accion=exportar_csv" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i>Exportar CSV</a>
                        </div>
                    </div>

                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-3">
                            <select name="grupo" class="form-select form-select-sm">
                                <option value="0">Todos los grupos</option>
                                <?php foreach ($grupos_filtro as $gf): ?>
                                    <option value="<?php echo (int)$gf['id_grupo']; ?>" <?php echo $filtro_grupo === (int)$gf['id_grupo'] ? 'selected' : ''; ?>>
                                        <?php echo escapar($gf['nombre_materia'] . ' - ' . $gf['codigo_grupo']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="unidad" class="form-control form-control-sm" placeholder="Unidad" min="1" max="10" value="<?php echo $filtro_unidad > 0 ? (int)$filtro_unidad : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="busqueda" class="form-control form-control-sm" placeholder="Buscar materia..." value="<?php echo escapar($busqueda); ?>">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-success">Filtrar</button>
                            <a href="calificaciones.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                        </div>
                    </form>

                    <?php if (count($calificaciones) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Materia</th>
                                        <th>Grupo</th>
                                        <th>Unidad</th>
                                        <th>Descripción</th>
                                        <th>Calificación</th>
                                        <th>Estado</th>
                                        <th>Fecha Eval.</th>
                                        <th>Docente</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($calificaciones as $c): ?>
                                        <tr>
                                            <td><?php echo escapar($c['nombre_materia'] . ' (' . $c['codigo_materia'] . ')'); ?></td>
                                            <td><?php echo escapar($c['codigo_grupo'] . ' - ' . $c['nombre_grupo']); ?></td>
                                            <td><?php echo (int)$c['unidad']; ?></td>
                                            <td><?php echo escapar(truncar_texto($c['descripcion_evaluacion'] ?? '', 30)); ?></td>
                                            <td class="fw-bold">
                                                <?php echo formatear_numero($c['calificacion']); ?>
                                                <?php if ($c['calificacion'] >= $umbral): ?>
                                                    <span class="badge bg-success">Aprobado</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Reprobado</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($c['estado'] === 'publicada'): ?>
                                                    <span class="badge bg-success">Publicada</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info">Editada</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo formatear_fecha_corta($c['fecha_evaluacion']); ?></td>
                                            <td><?php echo escapar(trim($c['docente_apellido'] . ' ' . $c['docente_nombre'])); ?></td>
                                            <td>
                                                <a href="ver_calificacion.php?id=<?php echo (int)$c['id_calificacion']; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                            </td>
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
                        <div class="alert alert-info" role="alert">
                            Aún no tienes calificaciones publicadas. Tu docente las publicará pronto.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
