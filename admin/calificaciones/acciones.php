<?php
/**
 * ============================================================================
 * ACCIONES DE CALIFICACIONES (ADMIN)
 * ============================================================================
 * Archivo: admin/calificaciones/acciones.php
 * Descripcion: Backend para eliminar, cambiar estado y exportar CSV de
 *              calificaciones. Solo administradores.
 * Acceso: Solo administradores
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/CalificacionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'eliminar':
        if (!isset($_GET['id'])) {
            redirigir_con_mensaje('lista.php', 'ID de calificacion invalido', 'danger');
        }

        // Verificar CSRF si se proporciona token (recomendado para acciones destructivas)
        $token = $_GET['csrf_token'] ?? '';
        if (!empty($token) && !verificar_csrf_token($token)) {
            redirigir_con_mensaje('lista.php', 'Error de seguridad: token CSRF invalido', 'danger');
        }

        $id_calificacion = (int)$_GET['id'];
        $resultado = CalificacionesController::eliminar($id_calificacion, null, true);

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

        // Verificar CSRF si se proporciona token
        $token = $_GET['csrf_token'] ?? '';
        if (!empty($token) && !verificar_csrf_token($token)) {
            redirigir_con_mensaje('lista.php', 'Error de seguridad: token CSRF invalido', 'danger');
        }

        $id_calificacion = (int)$_GET['id'];
        $estado = $_GET['estado'];

        if (!in_array($estado, ['borrador', 'publicada', 'editada'])) {
            redirigir_con_mensaje('lista.php', 'Estado no valido', 'danger');
        }

        $resultado = CalificacionesController::actualizar(
            ['id_calificacion' => $id_calificacion, 'estado' => $estado],
            null,
            true
        );

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'exportar_csv':
        $filtros = [
            'alumno' => $_GET['alumno'] ?? '',
            'docente' => $_GET['docente'] ?? '',
            'grupo' => $_GET['grupo'] ?? '',
            'materia' => $_GET['materia'] ?? '',
            'estado' => $_GET['estado'] ?? '',
            'unidad' => $_GET['unidad'] ?? ''
        ];

        $csv = CalificacionesController::exportar_csv($filtros);

        // Headers para descarga CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="calificaciones_' . date('Y-m-d_H-i-s') . '.csv"');

        // BOM para Excel
        echo "\xEF\xBB\xBF";

        echo $csv;
        exit;
        break;

    default:
        redirigir_con_mensaje('lista.php', 'Accion no valida', 'danger');
}
