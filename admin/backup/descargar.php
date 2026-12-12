<?php
/**
 * ============================================================================
 * DESCARGAR BACKUP
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}

$file = $_GET['file'] ?? '';
$backups_dir = __DIR__ . '/../../backups/';
$filepath = $backups_dir . basename($file);

if (!file_exists($filepath) || !str_ends_with($filepath, '.sql')) {
    header('Location: index.php?error=archivo_no_encontrado'); exit();
}

header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
readfile($filepath);
exit();
