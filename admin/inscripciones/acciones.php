<?php
/**
 * ============================================================================
 * ACCIONES DE INSCRIPCIONES
 * ============================================================================
 * Archivo: admin/inscripciones/acciones.php
 * Descripcion: Backend para eliminar, cambiar estado y exportar CSV
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/InscripcionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'eliminar':
        if (!isset($_GET['id'])) {
            redirigir_con_mensaje('lista.php', 'ID de inscripcion invalido', 'danger');
        }

        $id_grupo_alumno = (int)$_GET['id'];
        $resultado = InscripcionesController::eliminar($id_grupo_alumno);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'cambiar_estado':
        if (!isset($_GET['id']) || !isset($_GET['estado'])) {
            redirigir_con_mensaje('lista.php', 'Parametros invalidos', 'danger');
        }

        $id_grupo_alumno = (int)$_GET['id'];
        $estado = $_GET['estado'];

        if (!in_array($estado, ['inscrito', 'retirado'])) {
            redirigir_con_mensaje('lista.php', 'Estado no valido', 'danger');
        }

        $resultado = InscripcionesController::cambiar_estado($id_grupo_alumno, $estado);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'exportar':
        $filtros = [
            'alumno' => $_GET['alumno'] ?? '',
            'grupo' => $_GET['grupo'] ?? '',
            'materia' => $_GET['materia'] ?? '',
            'estado' => $_GET['estado'] ?? ''
        ];

        $csv = InscripcionesController::exportar_csv($filtros);

        // Headers para descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inscripciones_' . date('Y-m-d_H-i-s') . '.csv"');

        // BOM para Excel
        echo "\xEF\xBB\xBF";

        echo $csv;
        exit;
        break;

    default:
        redirigir_con_mensaje('lista.php', 'Accion no valida', 'danger');
}
