<?php
/**
 * ============================================================================
 * ACCIONES CALIFICACIONES - ALUMNO
 * ============================================================================
 * Archivo: alumno/acciones_calificaciones.php
 * Descripcion: Backend para exportar CSV de calificaciones del alumno
 * Acceso: Solo alumno
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../controllers/CalificacionesController.php';
require_once __DIR__ . '/../includes/helpers.php';

$id_usuario = $_SESSION['id_usuario'];

$sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
$id_alumno = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_alumno) {
    redirigir_con_mensaje('calificaciones.php', 'Alumno no encontrado', 'danger');
}

$accion = $_GET['accion'] ?? '';

if ($accion === 'exportar_csv') {
    $conexion = ConexionBD::obtener_conexion();
    $sql = "SELECT c.*,
                   m.nombre_materia, m.codigo_materia,
                   g.codigo_grupo, g.nombre_grupo,
                   ud.nombre AS docente_nombre, ud.apellido AS docente_apellido
            FROM calificaciones c
            JOIN grupos g ON c.id_grupo = g.id_grupo
            JOIN materias m ON g.id_materia = m.id_materia
            JOIN docentes d ON c.id_docente = d.id_docente
            JOIN usuarios ud ON d.id_usuario = ud.id_usuario
            WHERE c.id_alumno = ? AND c.estado IN ('publicada', 'editada')
            ORDER BY c.fecha_publicacion DESC, c.fecha_creacion DESC";
    $calificaciones = ConexionBD::obtener_filas($sql, [$id_alumno]);

    $csv = "ID,Materia,Grupo,Unidad,Descripcion,Calificacion,Estado,Fecha Evaluacion,Fecha Publicacion,Docente,Observaciones\n";
    foreach ($calificaciones as $c) {
        $docente = ($c['docente_apellido'] ?? '') . ' ' . ($c['docente_nombre'] ?? '');
        $csv .= implode(',', [
            $c['id_calificacion'],
            '"' . addslashes($c['nombre_materia'] ?? '') . '"',
            '"' . addslashes($c['codigo_grupo'] ?? '') . '"',
            $c['unidad'],
            '"' . addslashes($c['descripcion_evaluacion'] ?? '') . '"',
            $c['calificacion'] ?? '',
            $c['estado'],
            $c['fecha_evaluacion'] ?? '',
            $c['fecha_publicacion'] ?? '',
            '"' . addslashes($docente) . '"',
            '"' . addslashes($c['observaciones'] ?? '') . '"'
        ]) . "\n";
    }

    $filename = 'mis_calificaciones_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    echo $csv;
    exit();
}

redirigir_con_mensaje('calificaciones.php', 'Accion no valida', 'warning');
