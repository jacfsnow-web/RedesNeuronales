<?php

/** ============================================================================
 * ACCIONES DE ASIGNACIONES DOCENTE
 * ============================================================================
 * Archivo: admin/asignaciones/acciones.php
 * Descripcion: Backend para operaciones de eliminar, cambiar estado y
 *              exportar CSV de asignaciones docente
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/AsignacionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

switch ($accion) {
    case 'eliminar':
        $id_asignacion = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);

        if ($id_asignacion <= 0) {
            redirigir_con_mensaje('lista.php', 'ID de asignacion invalido', 'danger');
        }

        // Verificar CSRF si es POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
                die('Error de seguridad: CSRF token invalido');
            }
        }

        $resultado = AsignacionesController::eliminar($id_asignacion);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'cambiar_estado':
        $id_asignacion = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
        $estado = $_GET['estado'] ?? ($_POST['estado'] ?? '');

        if ($id_asignacion <= 0 || empty($estado)) {
            redirigir_con_mensaje('lista.php', 'Parametros invalidos', 'danger');
        }

        if (!in_array($estado, ['activa', 'inactiva'])) {
            redirigir_con_mensaje('lista.php', 'Estado no valido', 'danger');
        }

        // Verificar CSRF si es POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
                die('Error de seguridad: CSRF token invalido');
            }
        }

        $resultado = AsignacionesController::cambiar_estado($id_asignacion, $estado);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'exportar':
        $filtros = [
            'docente' => $_GET['docente'] ?? '',
            'materia' => $_GET['materia'] ?? '',
            'grupo' => $_GET['grupo'] ?? '',
            'estado' => $_GET['estado'] ?? ''
        ];

        $csv = AsignacionesController::exportar_csv($filtros);

        // Headers para descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="asignaciones_' . date('Y-m-d_H-i-s') . '.csv"');

        // BOM para Excel
        echo "\xEF\xBB\xBF";

        echo $csv;
        exit;
        break;

    default:
        redirigir_con_mensaje('lista.php', 'Accion no valida', 'danger');
}
