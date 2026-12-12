<?php
/**
 * ============================================================================
 * CREAR BACKUP
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../includes/helpers.php';

function generar_backup_sql() {
    $conexion = ConexionBD::obtener_conexion();
    $sql = "-- Backup generado el " . date('Y-m-d H:i:s') . "\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $stmt = $conexion->query("SHOW TABLES");
    $tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tablas as $tabla) {
        $sql .= "DROP TABLE IF EXISTS `$tabla`;\n";
        $create = ConexionBD::obtener_fila("SHOW CREATE TABLE `$tabla`");
        $sql .= $create['Create Table'] . ";\n\n";

        $datos = ConexionBD::obtener_filas("SELECT * FROM `$tabla`");
        foreach ($datos as $fila) {
            $columnas = implode('`, `', array_keys($fila));
            $valores = implode(', ', array_map(function($v) {
                return is_null($v) ? 'NULL' : "'" . addslashes($v) . "'";
            }, array_values($fila)));
            $sql .= "INSERT INTO `$tabla` (`$columnas`) VALUES ($valores);\n";
        }
        $sql .= "\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

$backups_dir = __DIR__ . '/../../backups/';
$filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
$filepath = $backups_dir . $filename;

$contenido = generar_backup_sql();
file_put_contents($filepath, $contenido);

// Mantener maximo 10 backups
$archivos = glob($backups_dir . 'backup_*.sql');
if (count($archivos) > 10) {
    usort($archivos, function($a,$b){ return filemtime($a) - filemtime($b); });
    $a_eliminar = array_slice($archivos, 0, count($archivos) - 10);
    foreach ($a_eliminar as $f) @unlink($f);
}

registrar_auditoria('backup', 0, 'crear', $filename, $_SESSION['id_usuario']);
redirigir_con_mensaje('index.php', 'Backup creado exitosamente: ' . $filename, 'success');
