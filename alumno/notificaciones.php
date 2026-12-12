<?php
/**
 * ============================================================================
 * NOTIFICACIONES - ALUMNO
 * ============================================================================
 * Archivo: alumno/notificaciones.php
 * Descripcion: Centro de notificaciones del alumno
 * Acceso: Solo alumno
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
$filtro_tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$filtro_leida = isset($_GET['leida']) && $_GET['leida'] !== '' ? (int)$_GET['leida'] : null;

$pagina = obtener_pagina_actual(1);
$registros_por_pagina = 10;

$filtros = [];
if ($filtro_tipo !== '') $filtros['tipo'] = $filtro_tipo;
if ($filtro_leida !== null) $filtros['leida'] = $filtro_leida;

$resultado = NotificacionesController::obtener_lista($id_alumno, $pagina, $registros_por_pagina, $filtros);
$notificaciones = $resultado['notificaciones'];
$total = $resultado['total'];
$paginator = $resultado['paginator'];

// Estadisticas
$stats = NotificacionesController::obtener_estadisticas($id_alumno);

$params_extra = [];
if ($filtro_tipo !== '') $params_extra['tipo'] = $filtro_tipo;
if ($filtro_leida !== null) $params_extra['leida'] = $filtro_leida;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones - Alumno</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Notificaciones</li>
                    </ol>
                </nav>

                <?php echo mostrar_mensaje_flash(); ?>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total Notificaciones</h6>
                            <div class="number"><?php echo (int)$stats['total']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Sin Leer</h6>
                            <div class="number"><?php echo (int)$stats['sin_leer']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Leídas</h6>
                            <div class="number"><?php echo (int)$stats['leidas']; ?></div>
                        </div>
                    </div>
                </div>

                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="m-0 section-title"><i class="fas fa-bell me-2"></i>Mis Notificaciones</h5>
                        <div class="d-flex gap-2">
                            <?php if ($stats['sin_leer'] > 0): ?>
                                <form method="POST" action="acciones_notificaciones.php" class="d-inline">
                                    <?php echo campo_csrf(); ?>
                                    <input type="hidden" name="accion" value="marcar_todas">
                                    <button type="submit" class="btn btn-sm btn-success">Marcar todas como leídas</button>
                                </form>
                            <?php endif; ?>
                            <a href="acciones_notificaciones.php?accion=exportar_csv" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i>Exportar CSV</a>
                        </div>
                    </div>

                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-4">
                            <select name="tipo" class="form-select form-select-sm">
                                <option value="">Todos los tipos</option>
                                <option value="calificacion_publicada" <?php echo $filtro_tipo === 'calificacion_publicada' ? 'selected' : ''; ?>>Calificación Publicada</option>
                                <option value="recordatorio" <?php echo $filtro_tipo === 'recordatorio' ? 'selected' : ''; ?>>Recordatorio</option>
                                <option value="otro" <?php echo $filtro_tipo === 'otro' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="leida" class="form-select form-select-sm">
                                <option value="">Todos los estados</option>
                                <option value="0" <?php echo $filtro_leida === 0 ? 'selected' : ''; ?>>Sin leer</option>
                                <option value="1" <?php echo $filtro_leida === 1 ? 'selected' : ''; ?>>Leídas</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-sm btn-success">Filtrar</button>
                            <a href="notificaciones.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                        </div>
                    </form>

                    <?php if (count($notificaciones) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 30px;"></th>
                                        <th>Asunto</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notificaciones as $n): ?>
                                        <?php $es_leida = (bool)$n['leida']; ?>
                                        <tr class="<?php echo $es_leida ? 'notif-read' : 'notif-unread'; ?>">
                                            <td><?php echo $es_leida ? '<i class="fas fa-envelope"></i>' : '<i class="fas fa-bell"></i>'; ?></td>
                                            <td>
                                                <div class="fw-semibold"><?php echo escapar($n['asunto']); ?></div>
                                                <small class="text-muted"><?php echo escapar(truncar_texto($n['mensaje'], 60)); ?></small>
                                            </td>
                                            <td>
                                                <?php if ($n['tipo'] === 'calificacion_publicada'): ?>
                                                    <span class="badge bg-success">Calificación</span>
                                                <?php elseif ($n['tipo'] === 'recordatorio'): ?>
                                                    <span class="badge bg-warning text-dark">Recordatorio</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info text-dark">Otro</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($es_leida): ?>
                                                    <span class="badge bg-secondary">Leída</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Sin leer</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?php echo tiempo_transcurrido($n['fecha_creacion']); ?></small>
                                            </td>
                                            <td>
                                                <a href="ver_notificacion.php?id=<?php echo (int)$n['id_notificacion']; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                                <?php if (!$es_leida): ?>
                                                    <form method="POST" action="acciones_notificaciones.php" class="d-inline">
                                                        <?php echo campo_csrf(); ?>
                                                        <input type="hidden" name="accion" value="marcar_leida">
                                                        <input type="hidden" name="id" value="<?php echo (int)$n['id_notificacion']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-success">Leída</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" action="acciones_notificaciones.php" class="d-inline" onsubmit="return confirm('¿Eliminar esta notificación?');">
                                                    <?php echo campo_csrf(); ?>
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id" value="<?php echo (int)$n['id_notificacion']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <small class="text-muted"><?php echo $paginator->obtener_info_texto(); ?></small>
                            <?php echo $paginator->obtener_html('notificaciones.php', $params_extra); ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info" role="alert">
                            No tienes notificaciones. Te avisaremos cuando publiquen tus calificaciones.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
