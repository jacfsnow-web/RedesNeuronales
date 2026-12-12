<?php
/**
 * ============================================================================
 * ACCIONES NOTIFICACIONES - ALUMNO
 * ============================================================================
 * Archivo: alumno/acciones_notificaciones.php
 * Descripcion: Backend para marcar leida, marcar todas, eliminar, exportar CSV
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

$id_usuario = $_SESSION['id_usuario'];

$sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
$id_alumno = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_alumno) {
    redirigir_con_mensaje('notificaciones.php', 'Alumno no encontrado', 'danger');
}

$accion = $_POST['accion'] ?? ($_GET['accion'] ?? '');

// Acciones POST requieren CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verificar_csrf_token($token)) {
        redirigir_con_mensaje('notificaciones.php', 'Token de seguridad invalido', 'danger');
    }
}

if ($accion === 'marcar_leida') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $res = NotificacionesController::marcar_como_leida($id, $id_alumno);
    if ($res['exito']) {
        redirigir_con_mensaje('notificaciones.php', 'Notificacion marcada como leida', 'success');
    } else {
        redirigir_con_mensaje('notificaciones.php', $res['mensaje'], 'danger');
    }
}

if ($accion === 'marcar_todas') {
    $res = NotificacionesController::marcar_todas_como_leidas($id_alumno);
    if ($res['exito']) {
        redirigir_con_mensaje('notificaciones.php', 'Todas las notificaciones marcadas como leidas', 'success');
    } else {
        redirigir_con_mensaje('notificaciones.php', $res['mensaje'], 'danger');
    }
}

if ($accion === 'eliminar') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $res = NotificacionesController::eliminar($id, $id_alumno, false);
    if ($res['exito']) {
        redirigir_con_mensaje('notificaciones.php', 'Notificacion eliminada correctamente', 'success');
    } else {
        redirigir_con_mensaje('notificaciones.php', $res['mensaje'], 'danger');
    }
}

if ($accion === 'exportar_csv') {
    $csv = NotificacionesController::exportar_csv($id_alumno);
    $filename = 'mis_notificaciones_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    echo $csv;
    exit();
}

redirigir_con_mensaje('notificaciones.php', 'Accion no valida', 'warning');
