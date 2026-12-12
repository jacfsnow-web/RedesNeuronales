<?php
/**
 * ============================================================================
 * ACCIONES CALIFICACIONES - DOCENTE
 * ============================================================================
 * Archivo: docente/acciones_calificaciones.php
 * Descripcion: Backend para publicar, eliminar y exportar CSV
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

$id_usuario = $_SESSION['id_usuario'];

$sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
$id_docente = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_docente) {
    redirigir_con_mensaje('dashboard.php', 'Docente no encontrado', 'danger');
}

$accion = $_GET['accion'] ?? '';

if ($accion === 'exportar_csv') {
    $filtros = ['id_docente' => $id_docente];
    if (!empty($_GET['grupo'])) $filtros['id_grupo'] = (int)$_GET['grupo'];
    if (!empty($_GET['unidad'])) $filtros['unidad'] = (int)$_GET['unidad'];
    if (!empty($_GET['estado'])) $filtros['estado'] = $_GET['estado'];

    $csv = CalificacionesController::exportar_csv($filtros);
    $filename = 'calificaciones_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    echo $csv;
    exit();
}

// Para publicar y eliminar, verificar CSRF si se envia token
$token = $_GET['csrf_token'] ?? '';
if ($token && !verificar_csrf_token($token)) {
    redirigir_con_mensaje('calificaciones.php', 'Token de seguridad invalido', 'danger');
}

if ($accion === 'publicar') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $res = CalificacionesController::publicar($id, $id_docente);
    if ($res['exito']) {
        redirigir_con_mensaje('calificaciones.php', 'Calificacion publicada correctamente', 'success');
    } else {
        redirigir_con_mensaje('calificaciones.php', $res['mensaje'], 'danger');
    }
}

if ($accion === 'eliminar') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $res = CalificacionesController::eliminar($id, $id_docente, false);
    if ($res['exito']) {
        redirigir_con_mensaje('calificaciones.php', 'Calificacion eliminada correctamente', 'success');
    } else {
        redirigir_con_mensaje('calificaciones.php', $res['mensaje'], 'danger');
    }
}

redirigir_con_mensaje('calificaciones.php', 'Accion no valida', 'warning');
