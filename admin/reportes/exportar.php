<?php
/**
 * ============================================================================
 * EXPORTAR REPORTE - ADMIN
 * ============================================================================
 * Archivo: admin/reportes/exportar.php
 * Descripcion: Backend generico para exportar reportes a CSV
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/ReportesController.php';
require_once '../../includes/helpers.php';

$tipo = $_GET['tipo'] ?? '';

if ($tipo === 'rendimiento') {
    $id_grupo = !empty($_GET['grupo']) ? (int)$_GET['grupo'] : null;
    $id_materia = !empty($_GET['materia']) ? (int)$_GET['materia'] : null;
    $id_docente = !empty($_GET['docente']) ? (int)$_GET['docente'] : null;
    $datos = ReportesController::reporte_rendimiento_grupo($id_grupo, $id_materia, $id_docente);
    $columnas = [
        'codigo_grupo' => 'Grupo',
        'nombre_materia' => 'Materia',
        'docente_apellido' => 'Docente Apellido',
        'docente_nombre' => 'Docente Nombre',
        'total_alumnos' => 'Total Alumnos',
        'promedio' => 'Promedio',
        'minima' => 'Minima',
        'maxima' => 'Maxima',
        'aprobados' => 'Aprobados',
        'reprobados' => 'Reprobados',
    ];
    ReportesController::exportar_csv($datos, $columnas, 'reporte_rendimiento_' . date('Ymd_His') . '.csv');
}

if ($tipo === 'calificaciones') {
    $id_alumno = !empty($_GET['alumno']) ? (int)$_GET['alumno'] : null;
    $id_grupo = !empty($_GET['grupo']) ? (int)$_GET['grupo'] : null;
    $fecha_inicio = !empty($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
    $fecha_fin = !empty($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;
    $datos = ReportesController::reporte_calificaciones_alumno($id_alumno, $id_grupo, $fecha_inicio, $fecha_fin);
    $columnas = [
        'alumno_apellido' => 'Alumno Apellido',
        'alumno_nombre' => 'Alumno Nombre',
        'nombre_materia' => 'Materia',
        'codigo_grupo' => 'Grupo',
        'unidad' => 'Unidad',
        'calificacion' => 'Calificacion',
        'estado' => 'Estado',
        'fecha_evaluacion' => 'Fecha Evaluacion',
    ];
    ReportesController::exportar_csv($datos, $columnas, 'reporte_calificaciones_' . date('Ymd_His') . '.csv');
}

if ($tipo === 'docentes') {
    $id_docente = !empty($_GET['docente']) ? (int)$_GET['docente'] : null;
    $fecha_inicio = !empty($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
    $fecha_fin = !empty($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;
    $datos = ReportesController::reporte_actividad_docente($id_docente, $fecha_inicio, $fecha_fin);
    $columnas = [
        'docente_apellido' => 'Apellido',
        'docente_nombre' => 'Nombre',
        'numero_empleado' => 'No. Empleado',
        'grupos_asignados' => 'Grupos Asignados',
        'total_calificaciones' => 'Total Calificaciones',
        'publicadas' => 'Publicadas',
        'editadas' => 'Editadas',
        'ultima_actividad' => 'Ultima Actividad',
    ];
    ReportesController::exportar_csv($datos, $columnas, 'reporte_docentes_' . date('Ymd_His') . '.csv');
}

if ($tipo === 'estadisticas') {
    $stats = ReportesController::reporte_estadisticas_globales();
    $datos = [array_merge(['categoria' => 'Globales'], $stats)];
    $columnas = [
        'categoria' => 'Categoria',
        'total_usuarios' => 'Total Usuarios',
        'usuarios_activos' => 'Usuarios Activos',
        'promedio_global' => 'Promedio Global',
        'total_calificaciones_publicadas' => 'Calif. Publicadas',
        'total_notificaciones' => 'Notificaciones',
        'aprobacion_global' => 'Aprobacion Global %',
    ];
    ReportesController::exportar_csv($datos, $columnas, 'reporte_estadisticas_' . date('Ymd_His') . '.csv');
}

header('Location: index.php?error=tipo_invalido');
exit();
