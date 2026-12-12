<?php
/**
 * ============================================================================
 * VER CALIFICACION - ALUMNO
 * ============================================================================
 * Archivo: alumno/ver_calificacion.php
 * Descripcion: Detalle completo de una calificacion publicada para el alumno
 * Acceso: Solo alumno (solo sus propias calificaciones)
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

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Alumno';

// Obtener id_alumno
$sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
$alumno = ConexionBD::obtener_fila($sql, [$id_usuario]);
$id_alumno = $alumno ? $alumno['id_alumno'] : null;

if (!$id_alumno) {
    redirigir_con_mensaje('dashboard.php', 'Alumno no encontrado', 'danger');
}

$id_calificacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_calificacion <= 0) {
    redirigir_con_mensaje('calificaciones.php', 'Calificacion no valida', 'warning');
}

// Obtener calificacion y verificar que pertenezca al alumno
$cal = CalificacionesController::obtener_por_id($id_calificacion);
if (!$cal || (int)$cal['id_alumno'] !== (int)$id_alumno) {
    redirigir_con_mensaje('calificaciones.php', 'Calificacion no encontrada', 'danger');
}

if (!in_array($cal['estado'], ['publicada', 'editada'])) {
    redirigir_con_mensaje('calificaciones.php', 'Esta calificacion aun no esta disponible', 'warning');
}

$es_editada_post_publicacion = false;
if (!empty($cal['fecha_actualizacion']) && !empty($cal['fecha_publicacion'])) {
    $es_editada_post_publicacion = $cal['fecha_actualizacion'] > $cal['fecha_publicacion'];
}

$umbral = obtener_configuracion('umbral_aprobacion') ?? 60;
$aprobado = $cal['calificacion'] >= $umbral;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Calificación - Alumno</title>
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
                        <li class="breadcrumb-item"><a href="calificaciones.php">Calificaciones</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Detalle</li>
                    </ol>
                </nav>

                <div class="detail-card">
                    <h5 class="mb-3 section-title"><i class="fas fa-clipboard-list me-2"></i>Detalle de Calificación</h5>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-label">Materia</div>
                            <div class="detail-value"><?php echo escapar($cal['nombre_materia'] . ' (' . $cal['codigo_materia'] . ')'); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Grupo</div>
                            <div class="detail-value"><?php echo escapar($cal['codigo_grupo'] . ' - ' . $cal['nombre_grupo']); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Unidad</div>
                            <div class="detail-value"><?php echo (int)$cal['unidad']; ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Calificación</div>
                            <div class="detail-value fw-bold fs-4" style="color: <?php echo $aprobado ? '#28a745' : '#dc3545'; ?>;">
                                <?php echo formatear_numero($cal['calificacion']); ?>
                                <?php if ($aprobado): ?>
                                    <span class="badge bg-success">Aprobado</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Reprobado</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Estado</div>
                            <div class="detail-value">
                                <?php if ($cal['estado'] === 'publicada'): ?>
                                    <span class="badge bg-success">Publicada</span>
                                <?php else: ?>
                                    <span class="badge bg-info">Editada</span>
                                <?php endif; ?>
                                <?php if ($es_editada_post_publicacion): ?>
                                    <span class="badge bg-warning text-dark ms-1">Editada después de publicación</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Fecha de Evaluación</div>
                            <div class="detail-value"><?php echo formatear_fecha_corta($cal['fecha_evaluacion']); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Fecha de Publicación</div>
                            <div class="detail-value"><?php echo formatear_fecha($cal['fecha_publicacion']); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Docente</div>
                            <div class="detail-value"><?php echo escapar(trim($cal['docente_apellido'] . ' ' . $cal['docente_nombre'])); ?></div>
                        </div>
                        <div class="col-12">
                            <div class="detail-label">Descripción de la Evaluación</div>
                            <div class="detail-value"><?php echo nl2br(escapar($cal['descripcion_evaluacion'] ?: '—')); ?></div>
                        </div>
                        <div class="col-12">
                            <div class="detail-label">Observaciones</div>
                            <div class="detail-value"><?php echo nl2br(escapar($cal['observaciones'] ?: '—')); ?></div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <a href="calificaciones.php" class="btn btn-outline-secondary">← Volver a Calificaciones</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
