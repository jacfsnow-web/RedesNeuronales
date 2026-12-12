<?php

/**
 * ============================================================================
 * CONTROLADOR DE INSCRIPCIONES
 * ============================================================================
 * Archivo: controllers/InscripcionesController.php
 * Descripcion: Controlador para la gestion de inscripciones de alumnos a grupos
 * ============================================================================
 */

class InscripcionesController
{
    private static $tabla = 'grupo_alumnos';

    /**
     * Obtiene lista de inscripciones con paginacion, busqueda y filtros
     *
     * @param int $pagina
     * @param int $registros_por_pagina
     * @param array $filtros (alumno, grupo, materia, estado)
     * @return array ['inscripciones' => [], 'total' => int, 'paginator' => Paginator]
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $donde = "WHERE 1=1";
            $parametros = [];

            // Filtro por alumno (nombre o numero_matricula)
            if (!empty($filtros['alumno'])) {
                $donde .= " AND (u.nombre LIKE ? OR u.apellido LIKE ? OR a.numero_matricula LIKE ?)";
                $parametros[] = '%' . $filtros['alumno'] . '%';
                $parametros[] = '%' . $filtros['alumno'] . '%';
                $parametros[] = '%' . $filtros['alumno'] . '%';
            }

            // Filtro por grupo
            if (!empty($filtros['grupo'])) {
                $donde .= " AND (g.codigo_grupo LIKE ? OR g.nombre_grupo LIKE ?)";
                $parametros[] = '%' . $filtros['grupo'] . '%';
                $parametros[] = '%' . $filtros['grupo'] . '%';
            }

            // Filtro por materia
            if (!empty($filtros['materia'])) {
                $donde .= " AND (m.nombre_materia LIKE ? OR m.codigo_materia LIKE ?)";
                $parametros[] = '%' . $filtros['materia'] . '%';
                $parametros[] = '%' . $filtros['materia'] . '%';
            }

            // Filtro por estado
            if (!empty($filtros['estado'])) {
                $donde .= " AND ga.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM " . self::$tabla . " ga
                          INNER JOIN alumnos a ON ga.id_alumno = a.id_alumno
                          INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
                          INNER JOIN grupos g ON ga.id_grupo = g.id_grupo
                          INNER JOIN materias m ON g.id_materia = m.id_materia
                          " . $donde;
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute($parametros);
            $total = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Paginator
            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            // Consulta paginada
            $sql = "SELECT ga.id_grupo_alumno, ga.fecha_inscripcion, ga.estado, ga.fecha_creacion, ga.fecha_actualizacion,
                           a.id_alumno, a.numero_matricula,
                           u.nombre as alumno_nombre, u.apellido as alumno_apellido,
                           g.id_grupo, g.codigo_grupo, g.nombre_grupo, g.capacidad,
                           m.id_materia, m.nombre_materia, m.codigo_materia
                    FROM " . self::$tabla . " ga
                    INNER JOIN alumnos a ON ga.id_alumno = a.id_alumno
                    INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
                    INNER JOIN grupos g ON ga.id_grupo = g.id_grupo
                    INNER JOIN materias m ON g.id_materia = m.id_materia
                    " . $donde . "
                    ORDER BY ga.fecha_creacion DESC
                    LIMIT ? OFFSET ?";
            $parametros[] = $paginator->obtener_limit();
            $parametros[] = $paginator->obtener_offset();

            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $inscripciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'inscripciones' => $inscripciones,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'inscripciones' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene una inscripcion por ID con informacion completa
     *
     * @param int $id_grupo_alumno
     * @return array|null
     */
    public static function obtener_por_id($id_grupo_alumno)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT ga.id_grupo_alumno, ga.fecha_inscripcion, ga.estado, ga.fecha_creacion, ga.fecha_actualizacion,
                           a.id_alumno, a.numero_matricula,
                           u.nombre as alumno_nombre, u.apellido as alumno_apellido, u.email as alumno_email,
                           g.id_grupo, g.codigo_grupo, g.nombre_grupo, g.horario, g.aula, g.capacidad,
                           m.id_materia, m.nombre_materia, m.codigo_materia, m.creditos
                    FROM " . self::$tabla . " ga
                    INNER JOIN alumnos a ON ga.id_alumno = a.id_alumno
                    INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
                    INNER JOIN grupos g ON ga.id_grupo = g.id_grupo
                    INNER JOIN materias m ON g.id_materia = m.id_materia
                    WHERE ga.id_grupo_alumno = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo_alumno]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Crea una nueva inscripcion
     *
     * @param array $datos (id_alumno, id_grupo, fecha_inscripcion, estado)
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public static function crear($datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';
            require_once __DIR__ . '/../includes/helpers.php';

            $errores = [];

            // Validar alumno
            if (empty($datos['id_alumno']) || !es_numero($datos['id_alumno'])) {
                $errores[] = "Debe seleccionar un alumno valido";
            } else {
                $conexion = ConexionBD::obtener_conexion();
                $sql = "SELECT COUNT(*) FROM alumnos a
                        INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
                        WHERE a.id_alumno = ? AND u.rol = 'alumno' AND u.estado = 'activo'";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([(int)$datos['id_alumno']]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $errores[] = "El alumno seleccionado no es valido o no esta activo";
                }
            }

            // Validar grupo
            if (empty($datos['id_grupo']) || !es_numero($datos['id_grupo'])) {
                $errores[] = "Debe seleccionar un grupo valido";
            } else {
                $conexion = ConexionBD::obtener_conexion();
                $sql = "SELECT COUNT(*) FROM grupos WHERE id_grupo = ? AND estado = 'activo'";
                $stmt = $conexion->prepare($sql);
                $stmt->execute([(int)$datos['id_grupo']]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $errores[] = "El grupo seleccionado no es valido o no esta activo";
                }
            }

            // Validar fecha
            if (!empty($datos['fecha_inscripcion']) && !es_fecha_valida($datos['fecha_inscripcion'])) {
                $errores[] = "La fecha de inscripcion no es valida";
            }

            // Validar estado
            $estado = $datos['estado'] ?? 'inscrito';
            if (!in_array($estado, ['inscrito', 'retirado'])) {
                $errores[] = "El estado no es valido";
            }

            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(', ', $errores),
                    'id' => null
                ];
            }

            $id_alumno = (int)$datos['id_alumno'];
            $id_grupo = (int)$datos['id_grupo'];

            // Verificar unique constraint
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT COUNT(*) FROM " . self::$tabla . " WHERE id_alumno = ? AND id_grupo = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_alumno, $id_grupo]);
            if ((int)$stmt->fetchColumn() > 0) {
                return [
                    'exito' => false,
                    'mensaje' => 'Este alumno ya esta inscrito en este grupo',
                    'id' => null
                ];
            }

            // Verificar capacidad
            $capacidad_ok = self::verificar_capacidad($id_grupo);
            if (!$capacidad_ok) {
                return [
                    'exito' => false,
                    'mensaje' => 'El grupo ha alcanzado su capacidad maxima',
                    'id' => null
                ];
            }

            // Insertar
            $fecha_inscripcion = !empty($datos['fecha_inscripcion']) ? $datos['fecha_inscripcion'] : date('Y-m-d');
            $sql = "INSERT INTO " . self::$tabla . " (id_alumno, id_grupo, fecha_inscripcion, estado, fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, NOW(), NOW())";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_alumno, $id_grupo, $fecha_inscripcion, $estado]);

            $id_grupo_alumno = $conexion->lastInsertId();

            // Auditoria
            registrar_auditoria(self::$tabla, $id_grupo_alumno, 'crear',
                json_encode(['id_alumno' => $id_alumno, 'id_grupo' => $id_grupo, 'fecha_inscripcion' => $fecha_inscripcion, 'estado' => $estado]),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Inscripcion creada correctamente',
                'id' => $id_grupo_alumno
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al crear la inscripcion: ' . $e->getMessage(),
                'id' => null
            ];
        }
    }

    /**
     * Actualiza una inscripcion
     *
     * @param int $id_grupo_alumno
     * @param array $datos (estado, fecha_inscripcion)
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function actualizar($id_grupo_alumno, $datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';
            require_once __DIR__ . '/../includes/helpers.php';

            $errores = [];
            $campos_actualizar = [];
            $valores = [];

            // Validar estado
            if (isset($datos['estado'])) {
                if (!in_array($datos['estado'], ['inscrito', 'retirado'])) {
                    $errores[] = "El estado no es valido";
                } else {
                    $campos_actualizar[] = "estado = ?";
                    $valores[] = $datos['estado'];
                }
            }

            // Validar fecha
            if (isset($datos['fecha_inscripcion'])) {
                if (!es_fecha_valida($datos['fecha_inscripcion'])) {
                    $errores[] = "La fecha de inscripcion no es valida";
                } else {
                    $campos_actualizar[] = "fecha_inscripcion = ?";
                    $valores[] = $datos['fecha_inscripcion'];
                }
            }

            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(', ', $errores)
                ];
            }

            if (empty($campos_actualizar)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No hay campos para actualizar'
                ];
            }

            $campos_actualizar[] = "fecha_actualizacion = NOW()";
            $valores[] = $id_grupo_alumno;

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET " . implode(', ', $campos_actualizar) . " WHERE id_grupo_alumno = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($valores);

            // Auditoria
            registrar_auditoria(self::$tabla, $id_grupo_alumno, 'actualizar',
                json_encode($datos),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Inscripcion actualizada correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar la inscripcion: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambia el estado de una inscripcion
     *
     * @param int $id_grupo_alumno
     * @param string $estado
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function cambiar_estado($id_grupo_alumno, $estado)
    {
        try {
            if (!in_array($estado, ['inscrito', 'retirado'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estado no es valido'
                ];
            }

            $inscripcion = self::obtener_por_id($id_grupo_alumno);
            if (!$inscripcion) {
                return [
                    'exito' => false,
                    'mensaje' => 'La inscripcion no existe'
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET estado = ?, fecha_actualizacion = NOW() WHERE id_grupo_alumno = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$estado, $id_grupo_alumno]);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_grupo_alumno, 'cambiar_estado',
                json_encode(['estado_anterior' => $inscripcion['estado'], 'estado_nuevo' => $estado]),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Estado cambiado correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al cambiar el estado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Elimina una inscripcion (DELETE fisico)
     *
     * @param int $id_grupo_alumno
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function eliminar($id_grupo_alumno)
    {
        try {
            $inscripcion = self::obtener_por_id($id_grupo_alumno);
            if (!$inscripcion) {
                return [
                    'exito' => false,
                    'mensaje' => 'La inscripcion no existe'
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "DELETE FROM " . self::$tabla . " WHERE id_grupo_alumno = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo_alumno]);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_grupo_alumno, 'eliminar',
                json_encode(['id_alumno' => $inscripcion['id_alumno'], 'id_grupo' => $inscripcion['id_grupo']]),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Inscripcion eliminada correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar la inscripcion: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Soft delete: cambia estado a retirado
     *
     * @param int $id_grupo_alumno
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function retirar($id_grupo_alumno)
    {
        return self::cambiar_estado($id_grupo_alumno, 'retirado');
    }

    /**
     * Obtiene estadisticas de inscripciones
     *
     * @return array
     */
    public static function obtener_estadisticas()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $stats = [];

            // Total
            $stmt = $conexion->query("SELECT COUNT(*) as total FROM " . self::$tabla);
            $stats['total'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Inscritos
            $stmt = $conexion->query("SELECT COUNT(*) as inscritos FROM " . self::$tabla . " WHERE estado = 'inscrito'");
            $stats['inscritos'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['inscritos'];

            // Retirados
            $stmt = $conexion->query("SELECT COUNT(*) as retirados FROM " . self::$tabla . " WHERE estado = 'retirado'");
            $stats['retirados'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['retirados'];

            // Grupos llenos (capacidad alcanzada o excedida)
            $sql = "SELECT COUNT(*) as grupos_llenos FROM grupos g
                    WHERE g.estado = 'activo'
                    AND (g.capacidad IS NOT NULL AND g.capacidad > 0)
                    AND (SELECT COUNT(*) FROM grupo_alumnos ga WHERE ga.id_grupo = g.id_grupo AND ga.estado = 'inscrito') >= g.capacidad";
            $stmt = $conexion->query($sql);
            $stats['grupos_llenos'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['grupos_llenos'];

            return $stats;
        } catch (Exception $e) {
            return [
                'total' => 0,
                'inscritos' => 0,
                'retirados' => 0,
                'grupos_llenos' => 0
            ];
        }
    }

    /**
     * Obtiene alumnos disponibles para inscribir en un grupo
     * Solo alumnos activos (rol='alumno', estado='activo') no inscritos ya en ese grupo
     *
     * @param int $id_grupo
     * @return array
     */
    public static function obtener_alumnos_disponibles($id_grupo)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT a.id_alumno, a.numero_matricula, u.nombre, u.apellido, u.email
                    FROM alumnos a
                    INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
                    WHERE u.rol = 'alumno'
                      AND u.estado = 'activo'
                      AND a.id_alumno NOT IN (
                          SELECT id_alumno FROM grupo_alumnos WHERE id_grupo = ?
                      )
                    ORDER BY u.apellido ASC, u.nombre ASC";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene grupos disponibles para inscripcion
     * Solo grupos activos con informacion de materia
     *
     * @return array
     */
    public static function obtener_grupos_disponibles()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT g.id_grupo, g.codigo_grupo, g.nombre_grupo, g.capacidad, g.horario, g.aula,
                           m.nombre_materia, m.codigo_materia
                    FROM grupos g
                    INNER JOIN materias m ON g.id_materia = m.id_materia
                    WHERE g.estado = 'activo'
                    ORDER BY m.nombre_materia ASC, g.codigo_grupo ASC";
            $stmt = $conexion->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Verifica si un grupo tiene capacidad disponible
     * Si capacidad es NULL o 0, toma como ilimitada (default 30)
     *
     * @param int $id_grupo
     * @return bool True si hay cupo
     */
    public static function verificar_capacidad($id_grupo)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            // Obtener capacidad del grupo
            $sql = "SELECT capacidad FROM grupos WHERE id_grupo = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $capacidad = $stmt->fetchColumn();

            if ($capacidad === null || (int)$capacidad === 0) {
                $capacidad = 30;
            } else {
                $capacidad = (int)$capacidad;
            }

            // Contar inscritos activos
            $sql = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_grupo = ? AND estado = 'inscrito'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            $inscritos = (int)$stmt->fetchColumn();

            return $inscritos < $capacidad;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Obtiene conteo de inscritos activos en un grupo
     *
     * @param int $id_grupo
     * @return int
     */
    public static function obtener_conteo_inscritos($id_grupo)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_grupo = ? AND estado = 'inscrito'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_grupo]);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Exporta inscripciones a CSV
     *
     * @param array $filtros
     * @return string CSV
     */
    public static function exportar_csv($filtros = [])
    {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $inscripciones = $resultado['inscripciones'];

        require_once __DIR__ . '/../includes/helpers.php';

        $csv = "ID,Alumno,Matricula,Grupo,Materia,Fecha Inscripcion,Estado,Creado,Actualizado\n";

        foreach ($inscripciones as $ins) {
            $csv .= implode(',', [
                $ins['id_grupo_alumno'],
                '"' . addslashes($ins['alumno_apellido'] . ', ' . $ins['alumno_nombre']) . '"',
                $ins['numero_matricula'],
                '"' . addslashes($ins['codigo_grupo'] . ' - ' . $ins['nombre_grupo']) . '"',
                '"' . addslashes($ins['nombre_materia']) . '"',
                $ins['fecha_inscripcion'],
                $ins['estado'],
                formatear_fecha($ins['fecha_creacion']),
                formatear_fecha($ins['fecha_actualizacion'])
            ]) . "\n";
        }

        return $csv;
    }
}
