<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/DocentesController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'eliminar':
        // Verificar ID
        if (!isset($_GET['id'])) {
            redirigir_con_mensaje('lista.php', 'ID de docente inválido', 'danger');
        }

        $id_docente = (int)$_GET['id'];
        $resultado = DocentesController::eliminar($id_docente);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'cambiar_estado':
        if (!isset($_GET['id']) || !isset($_GET['estado'])) {
            redirigir_con_mensaje('lista.php', 'Parámetros inválidos', 'danger');
        }

        $id_docente = (int)$_GET['id'];
        $estado = $_GET['estado'];

        if (!es_estado_valido($estado)) {
            redirigir_con_mensaje('lista.php', 'Estado no válido', 'danger');
        }

        $resultado = DocentesController::cambiar_estado($id_docente, $estado);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'exportar':
        $filtros = [
            'nombre' => $_GET['nombre'] ?? '',
            'estado' => $_GET['estado'] ?? '',
            'departamento' => $_GET['departamento'] ?? ''
        ];

        $csv = DocentesController::exportar_csv($filtros);

        // Headers para descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="docentes_' . date('Y-m-d_H-i-s') . '.csv"');

        // BOM para Excel
        echo "\xEF\xBB\xBF";

        echo $csv;
        exit;
        break;

    default:
        redirigir_con_mensaje('lista.php', 'Acción no válida', 'danger');
}
?>