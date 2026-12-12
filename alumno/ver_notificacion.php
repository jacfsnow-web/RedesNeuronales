<?php
/**
 * ============================================================================
 * VER NOTIFICACION - ALUMNO
 * ============================================================================
 * Archivo: alumno/ver_notificacion.php
 * Descripcion: Detalle de una notificacion. Al cargar, marca como leida.
 * Acceso: Solo alumno (solo sus propias notificaciones)
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../controllers/NotificacionesController.php';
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

$id_notificacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_notificacion <= 0) {
    redirigir_con_mensaje('notificaciones.php', 'Notificacion no valida', 'warning');
}

// Obtener notificacion
$notif = NotificacionesController::obtener_por_id($id_notificacion);
if (!$notif || (int)$notif['id_alumno'] !== (int)$id_alumno) {
    redirigir_con_mensaje('notificaciones.php', 'Notificacion no encontrada', 'danger');
}

// Marcar como leida automaticamente si no lo esta
if (!$notif['leida']) {
    NotificacionesController::marcar_como_leida($id_notificacion, $id_alumno);
    $notif['leida'] = true;
    $notif['fecha_lectura'] = date('Y-m-d H:i:s');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Notificación - Alumno</title>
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
                        <li class="breadcrumb-item"><a href="notificaciones.php">Notificaciones</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Detalle</li>
                    </ol>
                </nav>

                <div class="detail-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h4 class="m-0"><i class="fas fa-bell me-2"></i><?php echo escapar($notif['asunto']); ?></h4>
                        <?php if ($notif['leida']): ?>
                            <span class="badge bg-secondary">Leída</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Sin leer</span>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="detail-label">Mensaje</div>
                            <div class="detail-value" style="white-space: pre-wrap;"><?php echo escapar($notif['mensaje']); ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="detail-label">Tipo</div>
                            <div class="detail-value">
                                <?php if ($notif['tipo'] === 'calificacion_publicada'): ?>
                                    <span class="badge bg-success">Calificación Publicada</span>
                                <?php elseif ($notif['tipo'] === 'recordatorio'): ?>
                                    <span class="badge bg-warning text-dark">Recordatorio</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark">Otro</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="detail-label">Fecha de Creación</div>
                            <div class="detail-value"><?php echo formatear_fecha($notif['fecha_creacion']); ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="detail-label">Fecha de Lectura</div>
                            <div class="detail-value"><?php echo !empty($notif['fecha_lectura']) ? formatear_fecha($notif['fecha_lectura']) : '—'; ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Docente</div>
                            <div class="detail-value"><?php echo escapar(trim($notif['docente_apellido'] . ' ' . $notif['docente_nombre'])); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Calificación Relacionada</div>
                            <div class="detail-value">
                                <?php if (!empty($notif['id_calificacion'])): ?>
                                    <a href="ver_calificacion.php?id=<?php echo (int)$notif['id_calificacion']; ?>" class="btn btn-sm btn-outline-primary">
                                        Ver calificación (Unidad <?php echo (int)$notif['unidad']; ?> - <?php echo formatear_numero($notif['calificacion']); ?>)
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <a href="notificaciones.php" class="btn btn-outline-secondary">← Volver a Notificaciones</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
