<?php
/**
 * ============================================================================
 * MIS GRUPOS - DOCENTE
 * ============================================================================
 * Archivo: docente/mis_grupos.php
 * Descripción: Lista detallada de grupos asignados al docente logueado
 * Acceso: Solo docente
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar que sea docente
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

// Incluir conexión, helpers y paginación
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/pagination.php';

// Obtener datos de sesión
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Docente';
$id_usuario = $_SESSION['id_usuario'];

// ============================================================================
// OBTENER ID DEL DOCENTE
// ============================================================================

try {
    $sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
    $docente = ConexionBD::obtener_fila($sql, array($id_usuario));
    $id_docente = $docente ? $docente['id_docente'] : null;

    if (!$id_docente) {
        header('Location: dashboard.php?error=docente_no_encontrado');
        exit();
    }
} catch (Exception $e) {
    header('Location: dashboard.php?error=error_db');
    exit();
}

// ============================================================================
// OBTENER GRUPOS CON PAGINACIÓN
// ============================================================================

$pagina_actual = obtener_pagina_actual(1);
$registros_por_pagina = 10;

try {
    // Contar total de grupos
    $sql = "SELECT COUNT(*) 
            FROM asignaciones_docente ad
            JOIN grupos g ON ad.id_grupo = g.id_grupo
            JOIN materias m ON ad.id_materia = m.id_materia
            WHERE ad.id_docente = ? AND ad.estado = 'activa' AND g.estado = 'activo'";
    $total_registros = ConexionBD::obtener_valor($sql, array($id_docente));
    if ($total_registros === false) {
        $total_registros = 0;
    }

    $paginator = new Paginator($total_registros, $registros_por_pagina, $pagina_actual);

    // Obtener grupos paginados
    $sql = "SELECT g.*, m.nombre_materia, m.codigo_materia, ad.estado as estado_asignacion, ad.fecha_inicio
            FROM asignaciones_docente ad
            JOIN grupos g ON ad.id_grupo = g.id_grupo
            JOIN materias m ON ad.id_materia = m.id_materia
            WHERE ad.id_docente = ? AND ad.estado = 'activa' AND g.estado = 'activo'
            ORDER BY m.nombre_materia, g.codigo_grupo
            LIMIT " . (int)$paginator->obtener_limit() . " OFFSET " . (int)$paginator->obtener_offset();
    $grupos = ConexionBD::obtener_filas($sql, array($id_docente));

    // Contar alumnos por grupo
    foreach ($grupos as &$grupo) {
        $sql = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_grupo = ? AND estado = 'inscrito'";
        $grupo['total_alumnos'] = ConexionBD::obtener_valor($sql, array($grupo['id_grupo']));
        if ($grupo['total_alumnos'] === false) {
            $grupo['total_alumnos'] = 0;
        }
    }
    unset($grupo);
} catch (Exception $e) {
    $grupos = array();
    $paginator = new Paginator(0, $registros_por_pagina, $pagina_actual);
    error_log('Error en mis_grupos docente: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Grupos - Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
    </style>
</head>
<body class="rol-docente">
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Docente)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesion</a>
            </div>
        </div>
    </nav>
    <!-- MAIN CONTAINER -->
    <div class="container-fluid main-content">
        <div class="row">
            <!-- SIDEBAR -->
            <div class="col-lg-3">
                <?php require_once '../includes/menu_docente.php'; ?>
            </div>
            <!-- MAIN CONTENT -->
            <div class="col-lg-9">
                <!-- BREADCRUMB -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Mis Grupos</li>
                    </ol>
                </nav>
                <!-- TABLE -->
                <div class="table-card">
                    <h5 class="mb-3 section-title"><i class="fas fa-layer-group me-2"></i>Mis Grupos Asignados</h5>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <small class="text-muted"><?php echo $paginator->obtener_info_texto(); ?></small>
                    </div>
                    <?php if (count($grupos) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Materia</th>
                                        <th>Grupo</th>
                                        <th>Horario</th>
                                        <th>Aula</th>
                                        <th>Alumnos Inscritos</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <tr>
                                            <td><?php echo escapar($grupo['nombre_materia'] . ' (' . $grupo['codigo_materia'] . ')'); ?></td>
                                            <td><?php echo escapar($grupo['codigo_grupo'] . ' - ' . $grupo['nombre_grupo']); ?></td>
                                            <td><?php echo escapar($grupo['horario']); ?></td>
                                            <td><?php echo escapar($grupo['aula']); ?></td>
                                            <td><?php echo (int)$grupo['total_alumnos']; ?></td>
                                            <td>
                                                <span class="badge bg-success"><?php echo escapar($grupo['estado_asignacion']); ?></span>
                                            </td>
                                            <td>
                                                <a href="alumnos_grupo.php?id_grupo=<?php echo (int)$grupo['id_grupo']; ?>" class="btn btn-sm btn-info text-white">Ver Alumnos</a>
                                                <a href="capturar_calificaciones.php?id_grupo=<?php echo (int)$grupo['id_grupo']; ?>" class="btn btn-sm btn-primary ms-1">Capturar Calificaciones</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- PAGINACIÓN -->
                        <div class="d-flex justify-content-center mt-3">
                            <?php echo $paginator->obtener_html($_SERVER['PHP_SELF']); ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info" role="alert">
                            No tienes grupos asignados actualmente.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
