<?php
/**
 * ============================================================================
 * CONTROLADOR DE NOTIFICACIONES
 * ============================================================================
 * Archivo: controllers/NotificacionesController.php
 * Descripcion: Controlador para gestionar notificaciones del sistema
 * Metodos: crear, crear_desde_calificacion, lista, detalle, marcar leida,
 *          marcar todas, eliminar, contar sin leer, estadisticas, exportar CSV
 * ============================================================================
 */

class NotificacionesController
{
    private static $tabla = 'notificaciones';

    /**
     * Inserta una nueva notificacion
     *
     * @param array $datos
     * @return array
     */
    public static function crear($datos)
    {
        try {
            $errores = [];

            if (empty($datos['id_alumno']) || !is_numeric($datos['id_alumno'])) {
                $errores[] = 'El alumno es requerido';
            }
            if (empty($datos['id_calificacion']) || !is_numeric($datos['id_calificacion'])) {
                $errores[] = 'La calificacion es requerida';
            }
            if (empty($datos['id_docente']) || !is_numeric($datos['id_docente'])) {
                $errores[] = 'El docente es requerido';
            }
            if (empty($datos['asunto'])) {
                $errores[] = 'El asunto es requerido';
            }
            if (empty($datos['mensaje'])) {
                $errores[] = 'El mensaje es requerido';
            }

            if (!empty($errores)) {
                return ['exito' => false, 'mensaje' => implode(', ', $errores), 'id' => null];
            }

            $conexion = ConexionBD::obtener_conexion();

            // Verificar que el alumno exista
            $sql = "SELECT COUNT(*) FROM alumnos WHERE id_alumno = ?";
            $existe = ConexionBD::obtener_valor($sql, [(int)$datos['id_alumno']]);
            if (!$existe) {
                return ['exito' => false, 'mensaje' => 'El alumno no existe', 'id' => null];
            }

            // Verificar que la calificacion exista y este publicada/editada
            $sql = "SELECT estado FROM calificaciones WHERE id_calificacion = ?";
            $cal = ConexionBD::obtener_fila($sql, [(int)$datos['id_calificacion']]);
            if (!$cal) {
                return ['exito' => false, 'mensaje' => 'La calificacion no existe', 'id' => null];
            }
            if (!in_array($cal['estado'], ['publicada', 'editada'])) {
                return ['exito' => false, 'mensaje' => 'No se puede notificar una calificacion en borrador', 'id' => null];
            }

            // Verificar que el docente exista
            $sql = "SELECT COUNT(*) FROM docentes WHERE id_docente = ?";
            $existe = ConexionBD::obtener_valor($sql, [(int)$datos['id_docente']]);
            if (!$existe) {
                return ['exito' => false, 'mensaje' => 'El docente no existe', 'id' => null];
            }

            $sql = "INSERT INTO " . self::$tabla . "
                    (id_alumno, id_calificacion, id_docente, asunto, mensaje, tipo, leida, fecha_creacion)
                    VALUES (?, ?, ?, ?, ?, ?, FALSE, NOW())";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                (int)$datos['id_alumno'],
                (int)$datos['id_calificacion'],
                (int)$datos['id_docente'],
                $datos['asunto'],
                $datos['mensaje'],
                !empty($datos['tipo']) ? $datos['tipo'] : 'calificacion_publicada'
            ]);

            $id = (int)$conexion->lastInsertId();

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id, 'crear', json_encode($datos), $_SESSION['id_usuario'] ?? 0);

            return ['exito' => true, 'mensaje' => 'Notificacion creada correctamente', 'id' => $id];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al crear notificacion: ' . $e->getMessage(), 'id' => null];
        }
    }

    /**
     * Genera notificacion automatica al publicar una calificacion
     *
     * @param int $id_calificacion
     * @return array
     */
    public static function crear_desde_calificacion($id_calificacion)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            // Verificar que no exista notificacion previa del mismo tipo
            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_calificacion = ? AND tipo = 'calificacion_publicada'";
            $existe = ConexionBD::obtener_valor($sql, [$id_calificacion]);
            if ($existe) {
                return ['exito' => false, 'mensaje' => 'Ya existe una notificacion para esta calificacion', 'id' => null];
            }

            // Obtener datos completos de la calificacion
            $sql = "SELECT c.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.id_alumno,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido, d.id_docente
                    FROM calificaciones c
                    JOIN alumnos a ON c.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    WHERE c.id_calificacion = ?";
            $cal = ConexionBD::obtener_fila($sql, [$id_calificacion]);

            if (!$cal) {
                return ['exito' => false, 'mensaje' => 'Calificacion no encontrada', 'id' => null];
            }

            $asunto = 'Nueva calificacion publicada: ' . $cal['nombre_materia'] . ' - Unidad ' . $cal['unidad'];
            $mensaje = 'El docente ' . trim($cal['docente_nombre'] . ' ' . $cal['docente_apellido']) .
                       ' ha publicado tu calificacion para ' . $cal['nombre_materia'] .
                       ' (' . $cal['codigo_grupo'] . ') en la unidad ' . $cal['unidad'] .
                       '. Calificacion obtenida: ' . $cal['calificacion'] . '.';

            return self::crear([
                'id_alumno' => $cal['id_alumno'],
                'id_calificacion' => $id_calificacion,
                'id_docente' => $cal['id_docente'],
                'asunto' => $asunto,
                'mensaje' => $mensaje,
                'tipo' => 'calificacion_publicada'
            ]);
        } catch (Exception $e) {
            error_log('Error crear_desde_calificacion: ' . $e->getMessage());
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage(), 'id' => null];
        }
    }

    /**
     * Crea notificacion cuando una calificacion publicada es editada
     *
     * @param int $id_calificacion
     * @return array
     */
    public static function crear_desde_edicion($id_calificacion)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $sql = "SELECT c.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.id_alumno,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido, d.id_docente
                    FROM calificaciones c
                    JOIN alumnos a ON c.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    WHERE c.id_calificacion = ?";
            $cal = ConexionBD::obtener_fila($sql, [$id_calificacion]);

            if (!$cal) {
                return ['exito' => false, 'mensaje' => 'Calificacion no encontrada', 'id' => null];
            }

            $asunto = 'Calificacion actualizada: ' . $cal['nombre_materia'] . ' - Unidad ' . $cal['unidad'];
            $mensaje = 'Tu calificacion para ' . $cal['nombre_materia'] .
                       ' (' . $cal['codigo_grupo'] . ') en la unidad ' . $cal['unidad'] .
                       ' ha sido actualizada. Nueva calificacion: ' . $cal['calificacion'] . '.';

            return self::crear([
                'id_alumno' => $cal['id_alumno'],
                'id_calificacion' => $id_calificacion,
                'id_docente' => $cal['id_docente'],
                'asunto' => $asunto,
                'mensaje' => $mensaje,
                'tipo' => 'otro'
            ]);
        } catch (Exception $e) {
            error_log('Error crear_desde_edicion: ' . $e->getMessage());
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage(), 'id' => null];
        }
    }

    /**
     * Obtiene lista de notificaciones con paginacion y filtros
     *
     * @param int|null $id_alumno
     * @param int $pagina
     * @param int $registros_por_pagina
     * @param array $filtros
     * @return array
     */
    public static function obtener_lista($id_alumno = null, $pagina = 1, $registros_por_pagina = 10, $filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $donde = 'WHERE 1=1';
            $parametros = [];

            if ($id_alumno !== null) {
                $donde .= " AND n.id_alumno = ?";
                $parametros[] = (int)$id_alumno;
            }

            if (!empty($filtros['tipo'])) {
                $donde .= " AND n.tipo = ?";
                $parametros[] = $filtros['tipo'];
            }

            if (isset($filtros['leida']) && $filtros['leida'] !== '') {
                $donde .= " AND n.leida = ?";
                $parametros[] = $filtros['leida'] ? 1 : 0;
            }

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM " . self::$tabla . " n " . $donde;
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute($parametros);
            $total = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];

            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            $sql = "SELECT n.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.numero_matricula,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido,
                           c.calificacion, c.unidad
                    FROM " . self::$tabla . " n
                    JOIN alumnos a ON n.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN calificaciones c ON n.id_calificacion = c.id_calificacion
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON n.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    " . $donde . "
                    ORDER BY n.fecha_creacion DESC
                    LIMIT ? OFFSET ?";
            $parametros[] = $paginator->obtener_limit();
            $parametros[] = $paginator->obtener_offset();

            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'notificaciones' => $notificaciones,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'notificaciones' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene una notificacion por ID con datos relacionados
     *
     * @param int $id_notificacion
     * @return array|null
     */
    public static function obtener_por_id($id_notificacion)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT n.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.numero_matricula,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido,
                           c.calificacion, c.unidad, c.estado AS calificacion_estado, c.fecha_evaluacion
                    FROM " . self::$tabla . " n
                    JOIN alumnos a ON n.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN calificaciones c ON n.id_calificacion = c.id_calificacion
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON n.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    WHERE n.id_notificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_notificacion]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Marca una notificacion como leida
     *
     * @param int $id_notificacion
     * @param int|null $id_alumno
     * @return array
     */
    public static function marcar_como_leida($id_notificacion, $id_alumno = null)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            if ($id_alumno !== null) {
                $sql = "SELECT id_alumno FROM " . self::$tabla . " WHERE id_notificacion = ?";
                $notif = ConexionBD::obtener_fila($sql, [$id_notificacion]);
                if (!$notif || (int)$notif['id_alumno'] !== (int)$id_alumno) {
                    return ['exito' => false, 'mensaje' => 'No tienes permiso para esta notificacion'];
                }
            }

            $sql = "UPDATE " . self::$tabla . " SET leida = TRUE, fecha_lectura = NOW() WHERE id_notificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_notificacion]);

            return ['exito' => true, 'mensaje' => 'Notificacion marcada como leida'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al marcar como leida: ' . $e->getMessage()];
        }
    }

    /**
     * Marca todas las notificaciones de un alumno como leidas
     *
     * @param int $id_alumno
     * @return array
     */
    public static function marcar_todas_como_leidas($id_alumno)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET leida = TRUE, fecha_lectura = NOW() WHERE id_alumno = ? AND leida = FALSE";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_alumno]);
            $afectadas = $stmt->rowCount();

            return [
                'exito' => true,
                'mensaje' => 'Todas las notificaciones marcadas como leidas',
                'afectadas' => $afectadas
            ];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage(), 'afectadas' => 0];
        }
    }

    /**
     * Elimina una notificacion
     *
     * @param int $id_notificacion
     * @param int|null $id_alumno
     * @param bool $es_admin
     * @return array
     */
    public static function eliminar($id_notificacion, $id_alumno = null, $es_admin = false)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            if (!$es_admin && $id_alumno !== null) {
                $sql = "SELECT id_alumno FROM " . self::$tabla . " WHERE id_notificacion = ?";
                $notif = ConexionBD::obtener_fila($sql, [$id_notificacion]);
                if (!$notif || (int)$notif['id_alumno'] !== (int)$id_alumno) {
                    return ['exito' => false, 'mensaje' => 'No tienes permiso para eliminar esta notificacion'];
                }
            }

            $sql = "DELETE FROM " . self::$tabla . " WHERE id_notificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_notificacion]);

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_notificacion, 'eliminar', '', $_SESSION['id_usuario'] ?? 0);

            return ['exito' => true, 'mensaje' => 'Notificacion eliminada correctamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al eliminar: ' . $e->getMessage()];
        }
    }

    /**
     * Cuenta notificaciones sin leer de un alumno
     *
     * @param int $id_alumno
     * @return int
     */
    public static function contar_sin_leer($id_alumno)
    {
        try {
            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_alumno = ? AND leida = FALSE";
            $count = ConexionBD::obtener_valor($sql, [$id_alumno]);
            return $count !== false ? (int)$count : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Obtiene estadisticas de notificaciones
     *
     * @param int|null $id_alumno
     * @return array
     */
    public static function obtener_estadisticas($id_alumno = null)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $donde = '';
            $parametros = [];

            if ($id_alumno !== null) {
                $donde = "WHERE id_alumno = ?";
                $parametros[] = (int)$id_alumno;
            }

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " " . $donde;
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $total = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " " . ($donde ? $donde . " AND" : "WHERE") . " leida = TRUE";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $leidas = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " " . ($donde ? $donde . " AND" : "WHERE") . " leida = FALSE";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $sin_leer = (int)$stmt->fetchColumn();

            $sql = "SELECT tipo, COUNT(*) as total FROM " . self::$tabla . " " . $donde . " GROUP BY tipo";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $por_tipo = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            return [
                'total' => $total,
                'leidas' => $leidas,
                'sin_leer' => $sin_leer,
                'por_tipo' => $por_tipo
            ];
        } catch (Exception $e) {
            return ['total' => 0, 'leidas' => 0, 'sin_leer' => 0, 'por_tipo' => []];
        }
    }

    /**
     * Exporta notificaciones a CSV
     *
     * @param int|null $id_alumno
     * @param array $filtros
     * @return string
     */
    public static function exportar_csv($id_alumno = null, $filtros = [])
    {
        $resultado = self::obtener_lista($id_alumno, 1, 10000, $filtros);
        $notificaciones = $resultado['notificaciones'];

        $csv = "ID,Alumno,Matricula,Asunto,Mensaje,Tipo,Leida,Fecha Creacion,Fecha Lectura,Docente\n";

        foreach ($notificaciones as $n) {
            $alumno = ($n['alumno_apellido'] ?? '') . ' ' . ($n['alumno_nombre'] ?? '');
            $docente = ($n['docente_apellido'] ?? '') . ' ' . ($n['docente_nombre'] ?? '');
            $csv .= implode(',', [
                $n['id_notificacion'],
                '"' . addslashes($alumno) . '"',
                $n['numero_matricula'] ?? '',
                '"' . addslashes($n['asunto']) . '"',
                '"' . addslashes($n['mensaje']) . '"',
                $n['tipo'],
                $n['leida'] ? 'Si' : 'No',
                $n['fecha_creacion'] ?? '',
                $n['fecha_lectura'] ?? '',
                '"' . addslashes($docente) . '"'
            ]) . "\n";
        }

        return $csv;
    }
}
