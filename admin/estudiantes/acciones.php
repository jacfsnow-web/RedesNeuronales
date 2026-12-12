<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/EstudiantesController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'eliminar':
        if (!isset($_GET['id'])) {
            redirigir_con_mensaje('lista.php', 'ID de estudiante invalido', 'danger');
        }

        $id_alumno = (int)$_GET['id'];
        $resultado = EstudiantesController::eliminar($id_alumno);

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

        $id_alumno = (int)$_GET['id'];
        $estado = $_GET['estado'];

        if (!es_estado_valido($estado)) {
            redirigir_con_mensaje('lista.php', 'Estado no valido', 'danger');
        }

        $resultado = EstudiantesController::cambiar_estado($id_alumno, $estado);

        redirigir_con_mensaje(
            'lista.php',
            $resultado['mensaje'],
            $resultado['exito'] ? 'success' : 'danger'
        );
        break;

    case 'exportar':
        $filtros = [
            'busqueda' => $_GET['busqueda'] ?? '',
            'carrera' => $_GET['carrera'] ?? '',
            'semestre' => $_GET['semestre'] ?? '',
            'estado' => $_GET['estado'] ?? ''
        ];

        $csv = EstudiantesController::exportar_csv($filtros);

        // Headers para descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="estudiantes_' . date('Y-m-d_H-i-s') . '.csv"');

        // BOM para Excel
        echo "\xEF\xBB\xBF";

        echo $csv;
        exit;
        break;

    default:
        redirigir_con_mensaje('lista.php', 'Accion no valida', 'danger');
}
