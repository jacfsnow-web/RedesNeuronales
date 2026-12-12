<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/MateriasController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$accion = $_GET['accion'] ?? $_POST['accion'] ?? null;

switch ($accion) {
    case 'eliminar':
        $id = (int)($_GET['id'] ?? 0);
        if ($id === 0) {
            redirigir_con_mensaje('lista.php', 'ID inválido', 'danger');
        }
        
        $resultado = MateriasController::eliminar($id);
        redirigir_con_mensaje('lista.php', $resultado['mensaje'], $resultado['exito'] ? 'success' : 'danger');
        break;

    case 'cambiar_estado':
        // Verificar CSRF
        if (!verificar_csrf_token($_POST['_token'] ?? '')) {
            redirigir_con_mensaje('lista.php', 'Token de seguridad inválido', 'danger');
        }
        
        $id = (int)($_POST['id'] ?? 0);
        $estado = $_POST['estado'] ?? null;
        
        if ($id === 0 || empty($estado)) {
            redirigir_con_mensaje('lista.php', 'Datos inválidos', 'danger');
        }
        
        if (!in_array($estado, ['activo', 'inactivo'])) {
            redirigir_con_mensaje('lista.php', 'Estado inválido', 'danger');
        }
        
        $resultado = MateriasController::cambiar_estado($id, $estado);
        redirigir_con_mensaje('lista.php', $resultado['mensaje'], $resultado['exito'] ? 'success' : 'danger');
        break;

    case 'exportar':
        $filtros = [
            'busqueda' => $_GET['busqueda'] ?? null,
            'estado' => $_GET['estado'] ?? null
        ];
        
        $csv = MateriasController::exportar_csv($filtros);
        
        // Headers para descargar
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="materias_' . date('Y-m-d_H-i-s') . '.csv"');
        
        // BOM para Excel
        echo "\xEF\xBB\xBF";
        echo $csv;
        exit;
        break;

    default:
        redirigir_con_mensaje('lista.php', 'Acción no reconocida', 'danger');
}
?>
