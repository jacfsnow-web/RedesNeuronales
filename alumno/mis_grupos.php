<?php
/**
 * ============================================================================
 * MIS GRUPOS - ALUMNO
 * ============================================================================
 * Archivo: alumno/mis_grupos.php
 * Descripción: Vista detallada de grupos inscritos del alumno logueado
 * Acceso: Solo alumno
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar que sea alumno
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

// Incluir conexión y helpers
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/pagination.php';

// Obtener datos de sesión
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Alumno';
$id_usuario = $_SESSION['id_usuario'];

// ============================================================================
// OBTENER ID DEL ALUMNO
// ============================================================================

try {
    $sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
    $alumno = ConexionBD::obtener_fila($sql, array($id_usuario));
    $id_alumno = $alumno ? $alumno['id_alumno'] : null;

    if (!$id_alumno) {
        header('Location: dashboard.php?error=alumno_no_encontrado');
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
            FROM grupo_alumnos ga
            JOIN grupos g ON ga.id_grupo = g.id_grupo
            WHERE ga.id_alumno = ? AND ga.estado = 'inscrito' AND g.estado = 'activo'";
    $total_registros = ConexionBD::obtener_valor($sql, array($id_alumno));
    if ($total_registros === false) {
        $total_registros = 0;
    }

    $paginator = new Paginator($total_registros, $registros_por_pagina, $pagina_actual);

    // Obtener grupos paginados
    $sql = "SELECT g.*, m.nombre_materia, m.codigo_materia, ga.fecha_inscripcion, ga.estado as estado_inscripcion,
                   u.nombre as docente_nombre, u.apellido as docente_apellido
            FROM grupo_alumnos ga
            JOIN grupos g ON ga.id_grupo = g.id_grupo
            JOIN materias m ON g.id_materia = m.id_materia
            LEFT JOIN asignaciones_docente ad ON g.id_grupo = ad.id_grupo AND ad.estado = 'activa'
            LEFT JOIN docentes d ON ad.id_docente = d.id_docente
            LEFT JOIN usuarios u ON d.id_usuario = u.id_usuario
            WHERE ga.id_alumno = ? AND ga.estado = 'inscrito' AND g.estado = 'activo'
            ORDER BY m.nombre_materia, g.codigo_grupo
            LIMIT " . (int)$paginator->obtener_limit() . " OFFSET " . (int)$paginator->obtener_offset();
    $grupos = ConexionBD::obtener_filas($sql, array($id_alumno));
} catch (Exception $e) {
    $grupos = array();
    $paginator = new Paginator(0, $registros_por_pagina, $pagina_actual);
    error_log('Error en mis_grupos alumno: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Grupos - Alumno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #28a745 0%, #218838 100%); }
    </style>
</head>
<body class="rol-alumno">
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Alumno)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesion</a>
            </div>
        </div>
    </nav>
    <!-- MAIN CONTAINER -->
    <div class="container-fluid main-content">
        <div class="row">
            <!-- SIDEBAR -->
            <div class="col-lg-3">
                <?php require_once '../includes/menu_alumno.php'; ?>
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
                    <h5 class="mb-3 section-title"><i class="fas fa-layer-group me-2"></i>Mis Grupos Inscritos</h5>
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
                                        <th>Docente</th>
                                        <th>Horario</th>
                                        <th>Aula</th>
                                        <th>Fecha Inscripción</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <tr>
                                            <td><?php echo escapar($grupo['nombre_materia'] . ' (' . $grupo['codigo_materia'] . ')'); ?></td>
                                            <td><?php echo escapar($grupo['codigo_grupo'] . ' - ' . $grupo['nombre_grupo']); ?></td>
                                            <td>
                                                <?php 
                                                $docente_nombre = trim($grupo['docente_apellido'] . ' ' . $grupo['docente_nombre']);
                                                echo escapar($docente_nombre ?: 'Sin asignar');
                                                ?>
                                            </td>
                                            <td><?php echo escapar($grupo['horario']); ?></td>
                                            <td><?php echo escapar($grupo['aula']); ?></td>
                                            <td><?php echo formatear_fecha_corta($grupo['fecha_inscripcion']); ?></td>
                                            <td>
                                                <span class="badge bg-success"><?php echo escapar($grupo['estado_inscripcion']); ?></span>
                                            </td>
                                            <td>
                                                <a href="calificaciones.php?grupo=<?php echo (int)$grupo['id_grupo']; ?>" class="btn btn-sm btn-outline-success">Ver Calificaciones</a>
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
                            No estás inscrito en ningún grupo actualmente.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
