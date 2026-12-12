<?php
/**
 * ============================================================================
 * CONTROLADOR DE CALIFICACIONES
 * ============================================================================
 * Archivo: controllers/CalificacionesController.php
 * Descripcion: Controlador para la gestion de calificaciones
 * Metodos: lista, detalle, por grupo/alumno, guardar borrador, publicar,
 *          actualizar, eliminar, estadisticas, exportar CSV, validaciones
 * ============================================================================
 */

class CalificacionesController
{
    private static $tabla = 'calificaciones';

    /**
     * Valida que un valor numerico este entre 0.00 y 100.00
     *
     * @param mixed $valor
     * @return bool
     */
    public static function validar_calificacion($valor)
    {
        if (!is_numeric($valor)) {
            return false;
        }
        $num = (float)$valor;
        return $num >= 0.00 && $num <= 100.00;
    }

    /**
     * Verifica que el docente tenga una asignacion activa para el grupo
     *
     * @param int $id_docente
     * @param int $id_grupo
     * @return bool
     */
    public static function verificar_pertenencia_docente($id_docente, $id_grupo)
    {
        try {
            $sql = "SELECT COUNT(*) FROM asignaciones_docente
                    WHERE id_docente = ? AND id_grupo = ? AND estado = 'activa'";
            $count = ConexionBD::obtener_valor($sql, [$id_docente, $id_grupo]);
            return (int)$count > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Obtiene lista de calificaciones con paginacion y filtros
     *
     * @param int $pagina
     * @param int $registros_por_pagina
     * @param array $filtros (docente, alumno, grupo, materia, estado, unidad)
     * @return array
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $donde = 'WHERE 1=1';
            $parametros = [];

            if (!empty($filtros['docente'])) {
                $donde .= " AND (ud.nombre LIKE ? OR ud.apellido LIKE ? OR d.numero_empleado LIKE ?)";
                $parametros[] = '%' . $filtros['docente'] . '%';
                $parametros[] = '%' . $filtros['docente'] . '%';
                $parametros[] = '%' . $filtros['docente'] . '%';
            }

            if (!empty($filtros['alumno'])) {
                $donde .= " AND (ua.nombre LIKE ? OR ua.apellido LIKE ? OR a.numero_matricula LIKE ?)";
                $parametros[] = '%' . $filtros['alumno'] . '%';
                $parametros[] = '%' . $filtros['alumno'] . '%';
                $parametros[] = '%' . $filtros['alumno'] . '%';
            }

            if (!empty($filtros['grupo'])) {
                $donde .= " AND (g.nombre_grupo LIKE ? OR g.codigo_grupo LIKE ?)";
                $parametros[] = '%' . $filtros['grupo'] . '%';
                $parametros[] = '%' . $filtros['grupo'] . '%';
            }

            if (!empty($filtros['materia'])) {
                $donde .= " AND (m.nombre_materia LIKE ? OR m.codigo_materia LIKE ?)";
                $parametros[] = '%' . $filtros['materia'] . '%';
                $parametros[] = '%' . $filtros['materia'] . '%';
            }

            if (!empty($filtros['estado'])) {
                $donde .= " AND c.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            if (!empty($filtros['unidad'])) {
                $donde .= " AND c.unidad = ?";
                $parametros[] = (int)$filtros['unidad'];
            }

            if (!empty($filtros['id_docente'])) {
                $donde .= " AND c.id_docente = ?";
                $parametros[] = (int)$filtros['id_docente'];
            }

            if (!empty($filtros['id_grupo'])) {
                $donde .= " AND c.id_grupo = ?";
                $parametros[] = (int)$filtros['id_grupo'];
            }

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM " . self::$tabla . " c
                          JOIN alumnos a ON c.id_alumno = a.id_alumno
                          JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                          JOIN grupos g ON c.id_grupo = g.id_grupo
                          JOIN materias m ON g.id_materia = m.id_materia
                          JOIN docentes d ON c.id_docente = d.id_docente
                          JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                          " . $donde;
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute($parametros);
            $total = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];

            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            $sql = "SELECT c.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.numero_matricula,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido, d.numero_empleado
                    FROM " . self::$tabla . " c
                    JOIN alumnos a ON c.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    " . $donde . "
                    ORDER BY c.fecha_creacion DESC
                    LIMIT ? OFFSET ?";
            $parametros[] = $paginator->obtener_limit();
            $parametros[] = $paginator->obtener_offset();

            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $calificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'calificaciones' => $calificaciones,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'calificaciones' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene una calificacion por ID con datos relacionados
     *
     * @param int $id_calificacion
     * @return array|null
     */
    public static function obtener_por_id($id_calificacion)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT c.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.numero_matricula,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo, g.horario, g.aula,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido, d.numero_empleado
                    FROM " . self::$tabla . " c
                    JOIN alumnos a ON c.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    WHERE c.id_calificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_calificacion]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Obtiene calificaciones de un grupo, opcionalmente filtradas por docente y unidad
     *
     * @param int $id_grupo
     * @param int|null $id_docente
     * @param int|null $unidad
     * @return array
     */
    public static function obtener_por_grupo($id_grupo, $id_docente = null, $unidad = null)
    {
        try {
            if ($id_docente !== null) {
                if (!self::verificar_pertenencia_docente($id_docente, $id_grupo)) {
                    return [];
                }
            }

            $conexion = ConexionBD::obtener_conexion();
            $donde = "WHERE c.id_grupo = ?";
            $parametros = [$id_grupo];

            if ($id_docente !== null) {
                $donde .= " AND c.id_docente = ?";
                $parametros[] = $id_docente;
            }

            if ($unidad !== null) {
                $donde .= " AND c.unidad = ?";
                $parametros[] = (int)$unidad;
            }

            $sql = "SELECT c.*,
                           ua.nombre AS alumno_nombre, ua.apellido AS alumno_apellido, a.numero_matricula
                    FROM " . self::$tabla . " c
                    JOIN alumnos a ON c.id_alumno = a.id_alumno
                    JOIN usuarios ua ON a.id_usuario = ua.id_usuario
                    " . $donde . "
                    ORDER BY ua.apellido, ua.nombre";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene calificaciones de un alumno con paginacion
     *
     * @param int $id_alumno
     * @param int $pagina
     * @param int $registros_por_pagina
     * @return array
     */
    public static function obtener_por_alumno($id_alumno, $pagina = 1, $registros_por_pagina = 10)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $sql_count = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_alumno = ?";
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute([$id_alumno]);
            $total = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            $sql = "SELECT c.*,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo,
                           ud.nombre AS docente_nombre, ud.apellido AS docente_apellido
                    FROM " . self::$tabla . " c
                    JOIN grupos g ON c.id_grupo = g.id_grupo
                    JOIN materias m ON g.id_materia = m.id_materia
                    JOIN docentes d ON c.id_docente = d.id_docente
                    JOIN usuarios ud ON d.id_usuario = ud.id_usuario
                    WHERE c.id_alumno = ?
                    ORDER BY c.fecha_evaluacion DESC
                    LIMIT ? OFFSET ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $id_alumno,
                $paginator->obtener_limit(),
                $paginator->obtener_offset()
            ]);
            $calificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'calificaciones' => $calificaciones,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'calificaciones' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Guarda o actualiza una calificacion en estado borrador
     *
     * @param array $datos (id_alumno, id_grupo, id_docente, unidad, calificacion, descripcion_evaluacion, fecha_evaluacion, observaciones)
     * @return array
     */
    public static function guardar_borrador($datos)
    {
        try {
            $errores = [];

            if (empty($datos['id_alumno']) || !is_numeric($datos['id_alumno'])) {
                $errores[] = 'El alumno es requerido';
            }
            if (empty($datos['id_grupo']) || !is_numeric($datos['id_grupo'])) {
                $errores[] = 'El grupo es requerido';
            }
            if (empty($datos['id_docente']) || !is_numeric($datos['id_docente'])) {
                $errores[] = 'El docente es requerido';
            }
            if (!isset($datos['unidad']) || !is_numeric($datos['unidad']) || (int)$datos['unidad'] < 1 || (int)$datos['unidad'] > 10) {
                $errores[] = 'La unidad debe ser un numero entre 1 y 10';
            }
            if (!isset($datos['calificacion']) || !self::validar_calificacion($datos['calificacion'])) {
                $errores[] = 'La calificacion debe ser un numero entre 0.00 y 100.00';
            }

            if (!empty($errores)) {
                return ['exito' => false, 'mensaje' => implode(', ', $errores), 'id' => null];
            }

            $conexion = ConexionBD::obtener_conexion();

            // Verificar que el alumno este inscrito en el grupo
            $sql_inscrito = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_alumno = ? AND id_grupo = ? AND estado = 'inscrito'";
            $inscrito = ConexionBD::obtener_valor($sql_inscrito, [$datos['id_alumno'], $datos['id_grupo']]);
            if (!$inscrito) {
                return ['exito' => false, 'mensaje' => 'El alumno no esta inscrito en el grupo', 'id' => null];
            }

            // Verificar que exista una asignacion activa del docente al grupo
            if (!self::verificar_pertenencia_docente($datos['id_docente'], $datos['id_grupo'])) {
                return ['exito' => false, 'mensaje' => 'El docente no tiene asignacion activa para este grupo', 'id' => null];
            }

            // Buscar si ya existe calificacion para esta combinacion
            $sql_existe = "SELECT id_calificacion, estado FROM " . self::$tabla . "
                           WHERE id_alumno = ? AND id_grupo = ? AND unidad = ?";
            $existe = ConexionBD::obtener_fila($sql_existe, [
                $datos['id_alumno'],
                $datos['id_grupo'],
                (int)$datos['unidad']
            ]);

            if ($existe) {
                // Si ya existe y no es borrador, no permitir sobrescribir
                if ($existe['estado'] !== 'borrador') {
                    return [
                        'exito' => false,
                        'mensaje' => 'Ya existe una calificacion publicada/editada para este alumno, grupo y unidad. No se puede sobrescribir con borrador.',
                        'id' => (int)$existe['id_calificacion']
                    ];
                }

                // Actualizar borrador existente
                $sql = "UPDATE " . self::$tabla . " SET
                        calificacion = ?,
                        descripcion_evaluacion = ?,
                        fecha_evaluacion = ?,
                        observaciones = ?,
                        fecha_actualizacion = NOW()
                        WHERE id_calificacion = ?";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $datos['calificacion'],
                    !empty($datos['descripcion_evaluacion']) ? $datos['descripcion_evaluacion'] : null,
                    !empty($datos['fecha_evaluacion']) ? $datos['fecha_evaluacion'] : date('Y-m-d'),
                    !empty($datos['observaciones']) ? $datos['observaciones'] : null,
                    $existe['id_calificacion']
                ]);

                $id = (int)$existe['id_calificacion'];
                $accion = 'actualizar_borrador';
            } else {
                // Insertar nuevo borrador
                $sql = "INSERT INTO " . self::$tabla . "
                        (id_alumno, id_grupo, id_docente, unidad, calificacion, descripcion_evaluacion, fecha_evaluacion, estado, observaciones, fecha_creacion, fecha_actualizacion)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'borrador', ?, NOW(), NOW())";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $datos['id_alumno'],
                    $datos['id_grupo'],
                    $datos['id_docente'],
                    (int)$datos['unidad'],
                    $datos['calificacion'],
                    !empty($datos['descripcion_evaluacion']) ? $datos['descripcion_evaluacion'] : null,
                    !empty($datos['fecha_evaluacion']) ? $datos['fecha_evaluacion'] : date('Y-m-d'),
                    !empty($datos['observaciones']) ? $datos['observaciones'] : null
                ]);

                $id = (int)$conexion->lastInsertId();
                $accion = 'crear_borrador';
            }

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id, $accion, json_encode($datos), $_SESSION['id_usuario'] ?? 0);

            return [
                'exito' => true,
                'mensaje' => 'Calificacion guardada correctamente',
                'id' => $id
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al guardar la calificacion: ' . $e->getMessage(),
                'id' => null
            ];
        }
    }

    /**
     * Publica una calificacion individual
     *
     * @param int $id_calificacion
     * @param int|null $id_docente
     * @return array
     */
    public static function publicar($id_calificacion, $id_docente = null)
    {
        try {
            $calificacion = self::obtener_por_id($id_calificacion);
            if (!$calificacion) {
                return ['exito' => false, 'mensaje' => 'La calificacion no existe'];
            }

            if ($id_docente !== null && (int)$calificacion['id_docente'] !== (int)$id_docente) {
                return ['exito' => false, 'mensaje' => 'No tienes permiso para publicar esta calificacion'];
            }

            if ($calificacion['calificacion'] === null) {
                return ['exito' => false, 'mensaje' => 'No se puede publicar una calificacion sin valor'];
            }

            if ($calificacion['estado'] === 'publicada') {
                return ['exito' => false, 'mensaje' => 'La calificacion ya esta publicada'];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET
                    estado = 'publicada',
                    fecha_publicacion = NOW(),
                    fecha_actualizacion = NOW()
                    WHERE id_calificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_calificacion]);

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_calificacion, 'publicar',
                json_encode(['estado_anterior' => $calificacion['estado'], 'estado_nuevo' => 'publicada']),
                $_SESSION['id_usuario'] ?? 0
            );

            // Generar notificacion al publicar (no debe fallar la publicacion si esto falla)
            try {
                require_once __DIR__ . '/NotificacionesController.php';
                NotificacionesController::crear_desde_calificacion($id_calificacion);
            } catch (Exception $e) {
                error_log('Error al generar notificacion al publicar: ' . $e->getMessage());
            }

            return ['exito' => true, 'mensaje' => 'Calificacion publicada correctamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al publicar: ' . $e->getMessage()];
        }
    }

    /**
     * Actualiza una calificacion existente
     *
     * @param array $datos
     * @param int|null $id_docente
     * @param bool $es_admin
     * @return array
     */
    public static function actualizar($datos, $id_docente = null, $es_admin = false)
    {
        try {
            $id_calificacion = $datos['id_calificacion'] ?? 0;
            $calificacion_actual = self::obtener_por_id($id_calificacion);

            if (!$calificacion_actual) {
                return ['exito' => false, 'mensaje' => 'La calificacion no existe'];
            }

            if (!$es_admin && $id_docente !== null && (int)$calificacion_actual['id_docente'] !== (int)$id_docente) {
                return ['exito' => false, 'mensaje' => 'No tienes permiso para editar esta calificacion'];
            }

            $campos = [];
            $valores = [];

            if (isset($datos['calificacion'])) {
                if (!self::validar_calificacion($datos['calificacion'])) {
                    return ['exito' => false, 'mensaje' => 'La calificacion debe ser un numero entre 0.00 y 100.00'];
                }
                $campos[] = "calificacion = ?";
                $valores[] = $datos['calificacion'];
            }

            if (array_key_exists('descripcion_evaluacion', $datos)) {
                $campos[] = "descripcion_evaluacion = ?";
                $valores[] = !empty($datos['descripcion_evaluacion']) ? $datos['descripcion_evaluacion'] : null;
            }

            if (array_key_exists('fecha_evaluacion', $datos)) {
                $campos[] = "fecha_evaluacion = ?";
                $valores[] = !empty($datos['fecha_evaluacion']) ? $datos['fecha_evaluacion'] : null;
            }

            if (array_key_exists('observaciones', $datos)) {
                $campos[] = "observaciones = ?";
                $valores[] = !empty($datos['observaciones']) ? $datos['observaciones'] : null;
            }

            if (isset($datos['unidad'])) {
                $u = (int)$datos['unidad'];
                if ($u < 1 || $u > 10) {
                    return ['exito' => false, 'mensaje' => 'La unidad debe estar entre 1 y 10'];
                }
                $campos[] = "unidad = ?";
                $valores[] = $u;
            }

            if (isset($datos['estado'])) {
                if (!in_array($datos['estado'], ['borrador', 'publicada', 'editada'])) {
                    return ['exito' => false, 'mensaje' => 'Estado no valido'];
                }
                $campos[] = "estado = ?";
                $valores[] = $datos['estado'];

                if ($datos['estado'] === 'publicada' && $calificacion_actual['estado'] !== 'publicada') {
                    $campos[] = "fecha_publicacion = NOW()";
                }
            } else {
                // Si estaba publicada y se edito sin cambiar estado explicito, pasar a editada
                if ($calificacion_actual['estado'] === 'publicada' && !empty($campos)) {
                    $campos[] = "estado = 'editada'";
                }
            }

            if (empty($campos)) {
                return ['exito' => false, 'mensaje' => 'No hay campos para actualizar'];
            }

            $campos[] = "fecha_actualizacion = NOW()";
            $valores[] = $id_calificacion;

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET " . implode(', ', $campos) . " WHERE id_calificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($valores);

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_calificacion, 'actualizar', json_encode($datos), $_SESSION['id_usuario'] ?? 0);

            // Si la calificacion estaba publicada/editada y se modifico, notificar al alumno
            if (in_array($calificacion_actual['estado'], ['publicada', 'editada']) && !empty($campos)) {
                try {
                    require_once __DIR__ . '/NotificacionesController.php';
                    NotificacionesController::crear_desde_edicion($id_calificacion);
                } catch (Exception $e) {
                    error_log('Error al generar notificacion de edicion: ' . $e->getMessage());
                }
            }

            return ['exito' => true, 'mensaje' => 'Calificacion actualizada correctamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al actualizar: ' . $e->getMessage()];
        }
    }

    /**
     * Elimina una calificacion
     *
     * @param int $id_calificacion
     * @param int|null $id_docente
     * @param bool $es_admin
     * @return array
     */
    public static function eliminar($id_calificacion, $id_docente = null, $es_admin = false)
    {
        try {
            $calificacion = self::obtener_por_id($id_calificacion);
            if (!$calificacion) {
                return ['exito' => false, 'mensaje' => 'La calificacion no existe'];
            }

            if (!$es_admin && $id_docente !== null && (int)$calificacion['id_docente'] !== (int)$id_docente) {
                return ['exito' => false, 'mensaje' => 'No tienes permiso para eliminar esta calificacion'];
            }

            if (!$es_admin && $calificacion['estado'] !== 'borrador') {
                return ['exito' => false, 'mensaje' => 'Solo puedes eliminar calificaciones en estado borrador'];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "DELETE FROM " . self::$tabla . " WHERE id_calificacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_calificacion]);

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_calificacion, 'eliminar', json_encode($calificacion), $_SESSION['id_usuario'] ?? 0);

            return ['exito' => true, 'mensaje' => 'Calificacion eliminada correctamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al eliminar: ' . $e->getMessage()];
        }
    }

    /**
     * Obtiene estadisticas por grupo
     *
     * @param int $id_grupo
     * @return array
     */
    public static function obtener_estadisticas_por_grupo($id_grupo)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $stats = [];

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_grupo = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $stats['total'] = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_grupo = ? AND estado = 'borrador'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $stats['borradores'] = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_grupo = ? AND estado = 'publicada'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $stats['publicadas'] = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_grupo = ? AND estado = 'editada'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $stats['editadas'] = (int)$stmt->fetchColumn();

            $sql = "SELECT AVG(calificacion) FROM " . self::$tabla . " WHERE id_grupo = ? AND calificacion IS NOT NULL";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $stats['promedio'] = $stmt->fetchColumn() ?: 0;

            $sql = "SELECT COUNT(DISTINCT id_alumno) FROM " . self::$tabla . " WHERE id_grupo = ? AND calificacion IS NOT NULL";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $stats['con_calificacion'] = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_grupo = ? AND estado = 'inscrito'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $total_inscritos = (int)$stmt->fetchColumn();
            $stats['sin_calificar'] = max(0, $total_inscritos - $stats['con_calificacion']);

            return $stats;
        } catch (Exception $e) {
            return [
                'total' => 0, 'borradores' => 0, 'publicadas' => 0, 'editadas' => 0,
                'promedio' => 0, 'con_calificacion' => 0, 'sin_calificar' => 0
            ];
        }
    }

    /**
     * Obtiene estadisticas globales
     *
     * @param array $filtros
     * @return array
     */
    public static function obtener_estadisticas_globales($filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $donde = '';
            $parametros = [];

            if (!empty($filtros['id_docente'])) {
                $donde .= " WHERE id_docente = ?";
                $parametros[] = (int)$filtros['id_docente'];
            }

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . $donde;
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $total = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . $donde . ($donde ? " AND" : " WHERE") . " estado = 'publicada'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $publicadas = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . $donde . ($donde ? " AND" : " WHERE") . " estado = 'borrador'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $borradores = (int)$stmt->fetchColumn();

            $sql = "SELECT COUNT(*) FROM " . self::$tabla . $donde . ($donde ? " AND" : " WHERE") . " estado = 'editada'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $editadas = (int)$stmt->fetchColumn();

            $sql = "SELECT AVG(calificacion) FROM " . self::$tabla . $donde . ($donde ? " AND" : " WHERE") . " calificacion IS NOT NULL";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $promedio = $stmt->fetchColumn() ?: 0;

            return [
                'total' => $total,
                'publicadas' => $publicadas,
                'borradores' => $borradores,
                'editadas' => $editadas,
                'promedio' => $promedio
            ];
        } catch (Exception $e) {
            return ['total' => 0, 'publicadas' => 0, 'borradores' => 0, 'editadas' => 0, 'promedio' => 0];
        }
    }

    /**
     * Exporta calificaciones a CSV
     *
     * @param array $filtros
     * @return string
     */
    public static function exportar_csv($filtros = [])
    {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $calificaciones = $resultado['calificaciones'];

        $csv = "ID,Alumno,Matricula,Materia,Grupo,Docente,Unidad,Calificacion,Estado,Fecha Evaluacion,Fecha Publicacion\n";

        foreach ($calificaciones as $c) {
            $alumno = ($c['alumno_apellido'] ?? '') . ' ' . ($c['alumno_nombre'] ?? '');
            $docente = ($c['docente_apellido'] ?? '') . ' ' . ($c['docente_nombre'] ?? '');
            $grupo = ($c['codigo_grupo'] ?? '') . ' - ' . ($c['nombre_grupo'] ?? '');
            $csv .= implode(',', [
                $c['id_calificacion'],
                '"' . addslashes($alumno) . '"',
                $c['numero_matricula'] ?? '',
                '"' . addslashes($c['nombre_materia'] ?? '') . '"',
                '"' . addslashes($grupo) . '"',
                '"' . addslashes($docente) . '"',
                $c['unidad'],
                $c['calificacion'] ?? '',
                $c['estado'],
                $c['fecha_evaluacion'] ?? '',
                $c['fecha_publicacion'] ?? ''
            ]) . "\n";
        }

        return $csv;
    }
}
