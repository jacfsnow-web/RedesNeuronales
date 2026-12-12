<?php
/**
 * ============================================================================
 * ELIMINAR BACKUP
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../includes/helpers.php';

$token = $_GET['csrf_token'] ?? '';
if ($token && !verificar_csrf_token($token)) {
    redirigir_con_mensaje('index.php', 'Token invalido', 'danger');
}

$file = $_GET['file'] ?? '';
$backups_dir = __DIR__ . '/../../backups/';
$filepath = $backups_dir . basename($file);

if (file_exists($filepath) && str_ends_with($filepath, '.sql')) {
    unlink($filepath);
    registrar_auditoria('backup', 0, 'eliminar', $file, $_SESSION['id_usuario']);
    redirigir_con_mensaje('index.php', 'Backup eliminado', 'success');
} else {
    redirigir_con_mensaje('index.php', 'Archivo no encontrado', 'danger');
}
