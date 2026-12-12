<?php
/**
 * ============================================================================
 * RESTAURAR BACKUP
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir_con_mensaje('index.php', 'Metodo no permitido', 'danger');
}

$token = $_POST['csrf_token'] ?? '';
if (!verificar_csrf_token($token)) {
    redirigir_con_mensaje('index.php', 'Token invalido', 'danger');
}

if (empty($_FILES['backup_file']['tmp_name'])) {
    redirigir_con_mensaje('index.php', 'No se recibio ningun archivo', 'danger');
}

$tmp = $_FILES['backup_file']['tmp_name'];
$original = $_FILES['backup_file']['name'];

if (!str_ends_with(strtolower($original), '.sql')) {
    redirigir_con_mensaje('index.php', 'Solo se permiten archivos .sql', 'danger');
}

// Backup previo automatico
function generar_backup_sql() {
    $conexion = ConexionBD::obtener_conexion();
    $sql = "-- Backup previo auto " . date('Y-m-d H:i:s') . "\n\n";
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
            $valores = implode(', ', array_map(function($v){ return is_null($v)?'NULL':"'" . addslashes($v) . "'"; }, array_values($fila)));
            $sql .= "INSERT INTO `$tabla` (`$columnas`) VALUES ($valores);\n";
        }
        $sql .= "\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

$backups_dir = __DIR__ . '/../../backups/';
$previo = 'backup_previo_' . date('Y-m-d_H-i-s') . '.sql';
file_put_contents($backups_dir . $previo, generar_backup_sql());

// Ejecutar SQL restaurado
$contenido = file_get_contents($tmp);
$conexion = ConexionBD::obtener_conexion();
$conexion->exec("SET FOREIGN_KEY_CHECKS=0");

// Separar por sentencias y ejecutar
$lineas = explode(";", $contenido);
foreach ($lineas as $linea) {
    $linea = trim($linea);
    if (!empty($linea) && !str_starts_with($linea, '--') && !str_starts_with($linea, '/*')) {
        try {
            $conexion->exec($linea);
        } catch (Exception $e) {
            error_log('Error restaurando: ' . $e->getMessage());
        }
    }
}
$conexion->exec("SET FOREIGN_KEY_CHECKS=1");

registrar_auditoria('backup', 0, 'restaurar', $original, $_SESSION['id_usuario']);
redirigir_con_mensaje('index.php', 'Base de datos restaurada. Se creo un backup previo automatico.', 'success');
