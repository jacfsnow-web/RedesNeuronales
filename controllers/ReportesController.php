<?php
/**
 * ============================================================================
 * CONTROLADOR DE REPORTES
 * ============================================================================
 * Archivo: controllers/ReportesController.php
 * Descripcion: Controlador para generar reportes academicos y estadisticas
 * Metodos: rendimiento_grupo, calificaciones_alumno, actividad_docente,
 *          estadisticas_globales, alumnos_carrera, exportar_csv
 * ============================================================================
 */

class ReportesController
{
    /**
     * Obtiene configuracion del sistema
     */
    private static function umbral()
    {
        require_once __DIR__ . '/../includes/helpers.php';
        $umbral = obtener_configuracion('umbral_aprobacion');
        return $umbral !== null ? (float)$umbral : 60.00;
    }

    /**
     * Reporte de rendimiento por grupo/materia/docente
     */
    public static function reporte_rendimiento_grupo($id_grupo = null, $id_materia = null, $id_docente = null)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $umbral = self::umbral();

            $donde = "WHERE c.estado IN ('publicada', 'editada')";
            $parametros = [];

            if ($id_grupo !== null) {
                $donde .= " AND c.id_grupo = ?";
                $parametros[] = (int)$id_grupo;
            }
            if ($id_materia !== null) {
                $donde .= " AND m.id_materia = ?";
                $parametros[] = (int)$id_materia;
            }
            if ($id_docente !== null) {
                $donde .= " AND c.id_docente = ?";
                $parametros[] = (int)$id_docente;
            }

            $sql = "SELECT c.id_grupo, g.codigo_grupo, g.nombre_grupo,
                           m.id_materia, m.nombre_materia, m.codigo_materia,
                           c.id_docente, ud.nombre AS docente_nombre, ud.apellido AS docente_apellido,
                           COUNT(DISTINCT c.id_alumno) AS total_alumnos,
                           COUNT(c.id_calificacion) AS total_calificaciones,
                           AVG(c.calificacion) AS promedio,
                           MIN(c.calificacion) AS minima,
                           MAX(c.calificacion) AS maxima,
                           SUM(CASE WHEN c.calificacion >= ? THEN 1 ELSE 0 END) AS aprobados,
                           SUM(CASE WHEN c.calificacion < ? THEN 1 ELSE 0 END) AS reprobados
                    FROM calificaciones c
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    " . $donde . "
                    GROUP BY c.id_grupo, c.id_docente, m.id_materia
                    ORDER BY m.nombre_materia, g.codigo_grupo";

            array_unshift($parametros, $umbral, $umbral);
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Error reporte_rendimiento_grupo: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Reporte detallado de calificaciones por alumno
     */
    public static function reporte_calificaciones_alumno($id_alumno = null, $id_grupo = null, $fecha_inicio = null, $fecha_fin = null)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $donde = "WHERE c.estado IN ('publicada', 'editada')";
            $parametros = [];

            if ($id_alumno !== null) {
                $donde .= " AND c.id_alumno = ?";
                $parametros[] = (int)$id_alumno;
            }
            if ($id_grupo !== null) {
                $donde .= " AND c.id_grupo = ?";
                $parametros[] = (int)$id_grupo;
            }
            if ($fecha_inicio !== null) {
                $donde .= " AND c.fecha_evaluacion >= ?";
                $parametros[] = $fecha_inicio;
            }
            if ($fecha_fin !== null) {
                $donde .= " AND c.fecha_evaluacion <= ?";
                $parametros[] = $fecha_fin;
            }

            $sql = "SELECT c.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.numero_matricula,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido
                    FROM calificaciones c
                    JOIN alumnos a ON c.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    " . $donde . "
                    ORDER BY c.fecha_evaluacion DESC";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Error reporte_calificaciones_alumno: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Reporte de actividad docente
     */
    public static function reporte_actividad_docente($id_docente = null, $fecha_inicio = null, $fecha_fin = null)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $sql = "SELECT d.id_docente, ud.nombre AS docente_nombre, ud.apellido AS docente_apellido, d.numero_empleado,
                           COUNT(DISTINCT ad.id_grupo) AS grupos_asignados,
                           COUNT(c.id_calificacion) AS total_calificaciones,
                           SUM(CASE WHEN c.estado = 'publicada' THEN 1 ELSE 0 END) AS publicadas,
                           SUM(CASE WHEN c.estado = 'editada' THEN 1 ELSE 0 END) AS editadas,
                           MAX(c.fecha_actualizacion) AS ultima_actividad
                    FROM docentes d
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    LEFT JOIN asignaciones_docente ad ON d.id_docente = ad.id_docente AND ad.estado = 'activa'
                    LEFT JOIN calificaciones c ON d.id_docente = c.id_docente
                    WHERE 1=1";

            $parametros = [];

            if ($id_docente !== null) {
                $sql .= " AND d.id_docente = ?";
                $parametros[] = (int)$id_docente;
            }
            if ($fecha_inicio !== null) {
                $sql .= " AND c.fecha_evaluacion >= ?";
                $parametros[] = $fecha_inicio;
            }
            if ($fecha_fin !== null) {
                $sql .= " AND c.fecha_evaluacion <= ?";
                $parametros[] = $fecha_fin;
            }

            $sql .= " GROUP BY d.id_docente ORDER BY ud.apellido, ud.nombre";

            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Error reporte_actividad_docente: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Estadisticas globales del sistema
     */
    public static function reporte_estadisticas_globales()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $umbral = self::umbral();

            $stats = [];

            $sql = "SELECT COUNT(*) FROM usuarios";
            $stats['total_usuarios'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT COUNT(*) FROM usuarios WHERE estado = 'activo'";
            $stats['usuarios_activos'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT COUNT(*) FROM usuarios WHERE estado = 'inactivo'";
            $stats['usuarios_inactivos'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT rol, COUNT(*) as total FROM usuarios GROUP BY rol";
            $stmt = $conexion->prepare($sql);
            $stmt->execute();
            $stats['usuarios_por_rol'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $sql = "SELECT COUNT(*) FROM materias WHERE estado = 'activo'";
            $stats['materias_activas'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT COUNT(*) FROM grupos WHERE estado = 'activo'";
            $stats['grupos_activos'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT COUNT(*) FROM calificaciones WHERE estado IN ('publicada', 'editada')";
            $stats['total_calificaciones_publicadas'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT COUNT(*) FROM calificaciones WHERE estado = 'borrador'";
            $stats['total_borradores'] = (int)ConexionBD::obtener_valor($sql);

            $sql = "SELECT AVG(calificacion) FROM calificaciones WHERE estado IN ('publicada', 'editada') AND calificacion IS NOT NULL";
            $stats['promedio_global'] = round((float)ConexionBD::obtener_valor($sql), 2);

            $sql = "SELECT COUNT(*) FROM notificaciones";
            $stats['total_notificaciones'] = (int)ConexionBD::obtener_valor($sql);

            // Top 5 materias con mejor promedio
            $sql = "SELECT m.nombre_materia, AVG(c.calificacion) as promedio
                    FROM calificaciones c
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    WHERE c.estado IN ('publicada', 'editada')
                    GROUP BY m.id_materia
                    ORDER BY promedio DESC
                    LIMIT 5";
            $stats['top_materias'] = ConexionBD::obtener_filas($sql);

            // Top 5 docentes con mas actividad (calificaciones publicadas)
            $sql = "SELECT ud.nombre, ud.apellido, COUNT(c.id_calificacion) as total
                    FROM calificaciones c
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    WHERE c.estado IN ('publicada', 'editada')
                    GROUP BY d.id_docente
                    ORDER BY total DESC
                    LIMIT 5";
            $stats['top_docentes'] = ConexionBD::obtener_filas($sql);

            // Aprobacion global
            $sql = "SELECT COUNT(*) FROM calificaciones WHERE estado IN ('publicada', 'editada') AND calificacion >= ?";
            $aprobados = (int)ConexionBD::obtener_valor($sql, [$umbral]);
            $sql = "SELECT COUNT(*) FROM calificaciones WHERE estado IN ('publicada', 'editada') AND calificacion IS NOT NULL";
            $total = (int)ConexionBD::obtener_valor($sql);
            $stats['aprobacion_global'] = $total > 0 ? round(($aprobados / $total) * 100, 2) : 0;

            return $stats;
        } catch (Exception $e) {
            error_log('Error estadisticas_globales: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Reporte de alumnos por carrera y semestre
     */
    public static function reporte_alumnos_carrera($carrera = null, $semestre = null)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $donde = "WHERE 1=1";
            $parametros = [];

            if ($carrera !== null && $carrera !== '') {
                $donde .= " AND a.carrera = ?";
                $parametros[] = $carrera;
            }
            if ($semestre !== null && $semestre !== '') {
                $donde .= " AND a.semestre = ?";
                $parametros[] = (int)$semestre;
            }

            $sql = "SELECT a.carrera, a.semestre,
                           COUNT(DISTINCT a.id_alumno) AS total_alumnos,
                           AVG(c.calificacion) AS promedio_general
                    FROM alumnos a
                    LEFT JOIN calificaciones c ON a.id_alumno = c.id_alumno AND c.estado IN ('publicada', 'editada')
                    " . $donde . "
                    GROUP BY a.carrera, a.semestre
                    ORDER BY a.carrera, a.semestre";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Top 5 alumnos por carrera/semestre
            foreach ($grupos as &$grupo) {
                $sql = "SELECT ua.nombre, ua.apellido, a.numero_matricula, AVG(c.calificacion) as promedio
                        FROM alumnos a
                        JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                        LEFT JOIN calificaciones c ON a.id_alumno = c.id_alumno AND c.estado IN ('publicada', 'editada')
                        WHERE a.carrera = ? AND a.semestre = ?
                        GROUP BY a.id_alumno
                        ORDER BY promedio DESC
                        LIMIT 5";
                $grupo['top_alumnos'] = ConexionBD::obtener_filas($sql, [$grupo['carrera'], $grupo['semestre']]);
            }
            unset($grupo);

            return $grupos;
        } catch (Exception $e) {
            error_log('Error reporte_alumnos_carrera: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Exporta datos a CSV
     */
    public static function exportar_csv($datos, $columnas, $nombre_archivo = 'reporte.csv')
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
        echo "\xEF\xBB\xBF";

        // Cabeceras
        $headers = [];
        foreach ($columnas as $key => $label) {
            $headers[] = $label;
        }
        echo implode(',', $headers) . "\n";

        // Datos
        foreach ($datos as $fila) {
            $row = [];
            foreach ($columnas as $key => $label) {
                $valor = isset($fila[$key]) ? $fila[$key] : '';
                $row[] = '"' . str_replace('"', '""', $valor) . '"';
            }
            echo implode(',', $row) . "\n";
        }
        exit();
    }
}
