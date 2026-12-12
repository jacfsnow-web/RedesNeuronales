<?php
/**
 * ============================================================================
 * VER CALIFICACION - DOCENTE
 * ============================================================================
 * Archivo: docente/ver_calificacion.php
 * Descripcion: Detalle completo de una calificacion especifica
 * Acceso: Solo docente (propietario)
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

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Docente';

$sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
$id_docente = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_docente) {
    header('Location: dashboard.php?error=docente_no_encontrado');
    exit();
}

$id_calificacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$calificacion = CalificacionesController::obtener_por_id($id_calificacion);

if (!$calificacion || (int)$calificacion['id_docente'] !== (int)$id_docente) {
    redirigir_con_mensaje('calificaciones.php', 'Calificacion no encontrada o sin permiso', 'danger');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Calificacion - Docente</title>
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
                        <li class="breadcrumb-item"><a href="calificaciones.php">Calificaciones</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Ver Calificacion</li>
                    </ol>
                </nav>

                <?php echo mostrar_mensaje_flash(); ?>

                <div class="row">
                    <div class="col-md-8">
                        <div class="detail-card">
                            <h5 class="mb-3 section-title"><i class="fas fa-list-alt me-2"></i>Detalle de Calificacion</h5>
                            <table class="table table-borderless">
                                <tr><td class="text-muted" style="width: 35%;">Alumno</td><td><strong><?php echo escapar($calificacion['alumno_apellido'] . ', ' . $calificacion['alumno_nombre']); ?></strong> (<?php echo escapar($calificacion['numero_matricula']); ?>)</td></tr>
                                <tr><td class="text-muted">Materia</td><td><?php echo escapar($calificacion['nombre_materia'] . ' (' . $calificacion['codigo_materia'] . ')'); ?></td></tr>
                                <tr><td class="text-muted">Grupo</td><td><?php echo escapar($calificacion['codigo_grupo'] . ' - ' . $calificacion['nombre_grupo']); ?></td></tr>
                                <tr><td class="text-muted">Docente</td><td><?php echo escapar($calificacion['docente_apellido'] . ', ' . $calificacion['docente_nombre']); ?></td></tr>
                                <tr><td class="text-muted">Unidad</td><td><?php echo (int)$calificacion['unidad']; ?></td></tr>
                                <tr><td class="text-muted">Calificacion</td><td><strong><?php echo formatear_numero($calificacion['calificacion']); ?></strong></td></tr>
                                <tr><td class="text-muted">Estado</td><td>
                                    <?php if ($calificacion['estado'] === 'borrador'): ?>
                                        <span class="badge bg-warning text-dark">Borrador</span>
                                    <?php elseif ($calificacion['estado'] === 'publicada'): ?>
                                        <span class="badge bg-success">Publicada</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark">Editada</span>
                                    <?php endif; ?>
                                </td></tr>
                                <tr><td class="text-muted">Descripcion</td><td><?php echo escapar($calificacion['descripcion_evaluacion'] ?? '—'); ?></td></tr>
                                <tr><td class="text-muted">Fecha Evaluacion</td><td><?php echo !empty($calificacion['fecha_evaluacion']) ? formatear_fecha_corta($calificacion['fecha_evaluacion']) : '—'; ?></td></tr>
                                <tr><td class="text-muted">Observaciones</td><td><?php echo nl2br(escapar($calificacion['observaciones'] ?? '—')); ?></td></tr>
                                <tr><td class="text-muted">Creado</td><td><?php echo formatear_fecha($calificacion['fecha_creacion']); ?> <small class="text-muted">(<?php echo tiempo_transcurrido($calificacion['fecha_creacion']); ?>)</small></td></tr>
                                <tr><td class="text-muted">Actualizado</td><td><?php echo formatear_fecha($calificacion['fecha_actualizacion']); ?></td></tr>
                                <?php if (!empty($calificacion['fecha_publicacion'])): ?>
                                <tr><td class="text-muted">Publicado</td><td><?php echo formatear_fecha($calificacion['fecha_publicacion']); ?> <small class="text-muted">(<?php echo tiempo_transcurrido($calificacion['fecha_publicacion']); ?>)</small></td></tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-card">
                            <h5 class="mb-3 section-title"><i class="fas fa-cogs me-2"></i>Acciones</h5>
                            <div class="d-grid gap-2">
                                <?php if ($calificacion['estado'] === 'borrador'): ?>
                                    <a href="editar_calificacion.php?id=<?php echo (int)$calificacion['id_calificacion']; ?>" class="btn btn-warning"><i class="fas fa-edit me-1"></i> Editar</a>
                                    <a href="acciones_calificaciones.php?accion=publicar&id=<?php echo (int)$calificacion['id_calificacion']; ?>&csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-success" onclick="return confirm('¿Publicar esta calificacion?');"><i class="fas fa-bullhorn me-1"></i> Publicar</a>
                                    <a href="acciones_calificaciones.php?accion=eliminar&id=<?php echo (int)$calificacion['id_calificacion']; ?>&csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar esta calificacion?');"><i class="fas fa-trash me-1"></i> Eliminar</a>
                                <?php elseif ($calificacion['estado'] === 'editada'): ?>
                                    <a href="editar_calificacion.php?id=<?php echo (int)$calificacion['id_calificacion']; ?>" class="btn btn-warning"><i class="fas fa-edit me-1"></i> Editar</a>
                                <?php endif; ?>
                                <a href="calificaciones.php" class="btn btn-outline-secondary">← Volver</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
