<?php
/**
 * ============================================================================
 * ACCIONES PERIODOS
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../controllers/PeriodosController.php';
require_once '../../includes/helpers.php';

$accion = $_GET['accion'] ?? '';
$token = $_GET['csrf_token'] ?? '';
if ($token && !verificar_csrf_token($token)) {
    redirigir_con_mensaje('lista.php', 'Token invalido', 'danger');
}

if ($accion === 'eliminar') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $res = PeriodosController::eliminar($id);
    if ($res['exito']) {
        redirigir_con_mensaje('lista.php', $res['mensaje'], 'success');
    } else {
        redirigir_con_mensaje('lista.php', $res['mensaje'], 'danger');
    }
}

redirigir_con_mensaje('lista.php', 'Accion no valida', 'warning');
