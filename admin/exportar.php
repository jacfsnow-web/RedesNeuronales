<?php
/**
 * ============================================================================
 * EXPORTAR ADMIN
 * ============================================================================
 * Archivo: admin/exportar.php
 * Descripcion: Backend para exportar auditoria a CSV
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/helpers.php';

$tipo = $_GET['tipo'] ?? '';

if ($tipo === 'auditoria') {
    $filtro_tabla = isset($_GET['tabla']) ? trim($_GET['tabla']) : '';
    $filtro_accion = isset($_GET['accion']) ? trim($_GET['accion']) : '';
    $filtro_usuario = isset($_GET['usuario']) ? (int)$_GET['usuario'] : 0;
    $filtro_fecha_inicio = isset($_GET['fecha_inicio']) ? trim($_GET['fecha_inicio']) : '';
    $filtro_fecha_fin = isset($_GET['fecha_fin']) ? trim($_GET['fecha_fin']) : '';

    $donde = 'WHERE 1=1';
    $parametros = [];

    if ($filtro_tabla !== '') {
        $donde .= " AND a.tabla_afectada = ?";
        $parametros[] = $filtro_tabla;
    }
    if ($filtro_accion !== '') {
        $donde .= " AND a.accion = ?";
        $parametros[] = $filtro_accion;
    }
    if ($filtro_usuario > 0) {
        $donde .= " AND a.id_usuario = ?";
        $parametros[] = $filtro_usuario;
    }
    if ($filtro_fecha_inicio !== '') {
        $donde .= " AND DATE(a.fecha) >= ?";
        $parametros[] = $filtro_fecha_inicio;
    }
    if ($filtro_fecha_fin !== '') {
        $donde .= " AND DATE(a.fecha) <= ?";
        $parametros[] = $filtro_fecha_fin;
    }

    $sql = "SELECT a.*, u.nombre, u.apellido, u.usuario
            FROM auditoria a
            LEFT JOIN usuarios u ON a.id_usuario = u.id_usuario
            " . $donde . "
            ORDER BY a.fecha DESC";
    $stmt = ConexionBD::obtener_conexion()->prepare($sql);
    $stmt->execute($parametros);
    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filename = 'auditoria_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    echo "ID,Fecha,Usuario,Accion,Tabla,ID Registro,Descripcion,IP\n";
    foreach ($datos as $a) {
        $usuario = ($a['apellido'] ?? '') . ' ' . ($a['nombre'] ?? '') . ' (' . ($a['usuario'] ?? 'Sistema') . ')';
        echo implode(',', [
            $a['id_auditoria'],
            $a['fecha'],
            '"' . str_replace('"', '""', $usuario) . '"',
            $a['accion'],
            $a['tabla_afectada'],
            $a['id_registro'],
            '"' . str_replace('"', '""', $a['descripcion'] ?? '') . '"',
            $a['ip_address'] ?? ''
        ]) . "\n";
    }
    exit();
}

header('Location: dashboard.php');
exit();
