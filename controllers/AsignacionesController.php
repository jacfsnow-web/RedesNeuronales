<?php

/** ============================================================================
 * CONTROLADOR DE ASIGNACIONES DOCENTE
 * ============================================================================
 * Archivo: controllers/AsignacionesController.php
 * Descripcion: Controlador para la gestion de asignaciones docente-materia-grupo
 * Metodos: listar, crear, actualizar, eliminar, cambiar estado, estadisticas,
 *          docentes/materias/grupos disponibles, exportar CSV
 * ============================================================================
 */

class AsignacionesController
{
    private static $tabla = 'asignaciones_docente';

    /**
     * Obtiene lista de asignaciones con paginacion, busqueda y filtros
     *
     * @param int $pagina
     * @param int $registros_por_pagina
     * @param array $filtros (docente, materia, grupo, estado)
     * @return array ['asignaciones' => [], 'total' => int, 'paginator' => Paginator]
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $donde = 'WHERE 1=1';
            $parametros = [];

            // Filtro por docente (nombre, apellido, numero_empleado)
            if (!empty($filtros['docente'])) {
                $donde .= " AND (u.nombre LIKE ? OR u.apellido LIKE ? OR d.numero_empleado LIKE ?)";
                $parametros[] = '%' . $filtros['docente'] . '%';
                $parametros[] = '%' . $filtros['docente'] . '%';
                $parametros[] = '%' . $filtros['docente'] . '%';
            }

            // Filtro por materia (nombre_materia, codigo_materia)
            if (!empty($filtros['materia'])) {
                $donde .= " AND (m.nombre_materia LIKE ? OR m.codigo_materia LIKE ?)";
                $parametros[] = '%' . $filtros['materia'] . '%';
                $parametros[] = '%' . $filtros['materia'] . '%';
            }

            // Filtro por grupo (nombre_grupo, codigo_grupo)
            if (!empty($filtros['grupo'])) {
                $donde .= " AND (g.nombre_grupo LIKE ? OR g.codigo_grupo LIKE ?)";
                $parametros[] = '%' . $filtros['grupo'] . '%';
                $parametros[] = '%' . $filtros['grupo'] . '%';
            }

            // Filtro por estado
            if (!empty($filtros['estado'])) {
                $donde .= " AND ad.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM " . self::$tabla . " ad
                          JOIN docentes d ON ad.id_docente = d.id_docente
                          JOIN usuarios u ON d.id_usuario = u.id_usuario
                          JOIN materias m ON ad.id_materia = m.id_materia
                          JOIN grupos g ON ad.id_grupo = g.id_grupo
                          " . $donde;
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute($parametros);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Paginator
            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            // Consulta paginada
            $sql = "SELECT ad.*,
                           u.nombre AS docente_nombre, u.apellido AS docente_apellido, d.numero_empleado,
                           m.nombre_materia, m.codigo_materia,
                           g.codigo_grupo, g.nombre_grupo, g.semestre
                    FROM " . self::$tabla . " ad
                    JOIN docentes d ON ad.id_docente = d.id_docente
                    JOIN usuarios u ON d.id_usuario = u.id_usuario
                    JOIN materias m ON ad.id_materia = m.id_materia
                    JOIN grupos g ON ad.id_grupo = g.id_grupo
                    " . $donde . "
                    ORDER BY ad.fecha_creacion DESC
                    LIMIT ? OFFSET ?";
            $parametros[] = $paginator->obtener_limit();
            $parametros[] = $paginator->obtener_offset();

            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'asignaciones' => $asignaciones,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'asignaciones' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene una asignacion por ID con datos relacionados
     *
     * @param int $id_asignacion
     * @return array|null
     */
    public static function obtener_por_id($id_asignacion)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT ad.*,
                           u.nombre AS docente_nombre, u.apellido AS docente_apellido, d.numero_empleado,
                           m.nombre_materia, m.codigo_materia, m.descripcion AS materia_descripcion, m.creditos,
                           g.codigo_grupo, g.nombre_grupo, g.semestre, g.horario, g.aula, g.capacidad
                    FROM " . self::$tabla . " ad
                    JOIN docentes d ON ad.id_docente = d.id_docente
                    JOIN usuarios u ON d.id_usuario = u.id_usuario
                    JOIN materias m ON ad.id_materia = m.id_materia
                    JOIN grupos g ON ad.id_grupo = g.id_grupo
                    WHERE ad.id_asignacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_asignacion]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Crea una nueva asignacion docente
     *
     * @param array $datos (id_docente, id_materia, id_grupo, fecha_inicio, fecha_fin, estado)
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public static function crear($datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';

            $errores = [];

            // Validar campos requeridos
            if (empty($datos['id_docente']) || !es_numero($datos['id_docente'])) {
                $errores[] = 'El docente es requerido';
            }
            if (empty($datos['id_materia']) || !es_numero($datos['id_materia'])) {
                $errores[] = 'La materia es requerida';
            }
            if (empty($datos['id_grupo']) || !es_numero($datos['id_grupo'])) {
                $errores[] = 'El grupo es requerido';
            }
            if (empty($datos['fecha_inicio']) || !es_fecha_valida($datos['fecha_inicio'])) {
                $errores[] = 'La fecha de inicio es requerida y debe tener formato YYYY-MM-DD';
            }
            if (!empty($datos['fecha_fin']) && !es_fecha_valida($datos['fecha_fin'])) {
                $errores[] = 'La fecha de fin no es valida (formato: YYYY-MM-DD)';
            }
            if (!in_array($datos['estado'] ?? 'activa', ['activa', 'inactiva'])) {
                $errores[] = 'El estado no es valido';
            }

            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(', ', $errores),
                    'id' => null
                ];
            }

            $conexion = ConexionBD::obtener_conexion();

            // Verificar que docente exista y este activo (rol docente, estado activo)
            $sql_docente = "SELECT COUNT(*) FROM docentes d
                            JOIN usuarios u ON d.id_usuario = u.id_usuario
                            WHERE d.id_docente = ? AND u.rol = 'docente' AND u.estado = 'activo'";
            $existe_docente = ConexionBD::obtener_valor($sql_docente, [$datos['id_docente']]);
            if (!$existe_docente) {
                return [
                    'exito' => false,
                    'mensaje' => 'El docente seleccionado no existe o no esta activo',
                    'id' => null
                ];
            }

            // Verificar que materia exista y este activa
            $sql_materia = "SELECT COUNT(*) FROM materias WHERE id_materia = ? AND estado = 'activa'";
            $existe_materia = ConexionBD::obtener_valor($sql_materia, [$datos['id_materia']]);
            if (!$existe_materia) {
                return [
                    'exito' => false,
                    'mensaje' => 'La materia seleccionada no existe o no esta activa',
                    'id' => null
                ];
            }

            // Verificar que grupo exista y este activo
            $sql_grupo = "SELECT COUNT(*) FROM grupos WHERE id_grupo = ? AND estado = 'activa'";
            $existe_grupo = ConexionBD::obtener_valor($sql_grupo, [$datos['id_grupo']]);
            if (!$existe_grupo) {
                return [
                    'exito' => false,
                    'mensaje' => 'El grupo seleccionado no existe o no esta activo',
                    'id' => null
                ];
            }

            // Verificar combinacion duplicada activa
            $sql_dup = "SELECT COUNT(*) FROM " . self::$tabla . "
                        WHERE id_docente = ? AND id_materia = ? AND id_grupo = ? AND estado = 'activa'";
            $duplicado = ConexionBD::obtener_valor($sql_dup, [
                $datos['id_docente'],
                $datos['id_materia'],
                $datos['id_grupo']
            ]);
            if ($duplicado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe una asignacion activa con esta combinacion de docente, materia y grupo',
                    'id' => null
                ];
            }

            // Insertar
            $sql = "INSERT INTO " . self::$tabla . "
                    (id_docente, id_materia, id_grupo, fecha_inicio, fecha_fin, estado, fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $datos['id_docente'],
                $datos['id_materia'],
                $datos['id_grupo'],
                $datos['fecha_inicio'],
                !empty($datos['fecha_fin']) ? $datos['fecha_fin'] : null,
                $datos['estado'] ?? 'activa'
            ]);

            $id_asignacion = $conexion->lastInsertId();

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_asignacion, 'crear',
                json_encode($datos),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Asignacion creada correctamente',
                'id' => $id_asignacion
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al crear la asignacion: ' . $e->getMessage(),
                'id' => null
            ];
        }
    }

    /**
     * Actualiza una asignacion docente
     *
     * @param int $id_asignacion
     * @param array $datos
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function actualizar($id_asignacion, $datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';

            $errores = [];
            $campos_actualizar = [];
            $valores = [];

            // Validar y construir campos a actualizar
            if (isset($datos['id_docente'])) {
                if (!es_numero($datos['id_docente'])) {
                    $errores[] = 'El docente no es valido';
                } else {
                    $campos_actualizar[] = "id_docente = ?";
                    $valores[] = $datos['id_docente'];
                }
            }

            if (isset($datos['id_materia'])) {
                if (!es_numero($datos['id_materia'])) {
                    $errores[] = 'La materia no es valida';
                } else {
                    $campos_actualizar[] = "id_materia = ?";
                    $valores[] = $datos['id_materia'];
                }
            }

            if (isset($datos['id_grupo'])) {
                if (!es_numero($datos['id_grupo'])) {
                    $errores[] = 'El grupo no es valido';
                } else {
                    $campos_actualizar[] = "id_grupo = ?";
                    $valores[] = $datos['id_grupo'];
                }
            }

            if (isset($datos['fecha_inicio'])) {
                if (empty($datos['fecha_inicio']) || !es_fecha_valida($datos['fecha_inicio'])) {
                    $errores[] = 'La fecha de inicio es requerida y debe tener formato YYYY-MM-DD';
                } else {
                    $campos_actualizar[] = "fecha_inicio = ?";
                    $valores[] = $datos['fecha_inicio'];
                }
            }

            if (array_key_exists('fecha_fin', $datos)) {
                if (!empty($datos['fecha_fin']) && !es_fecha_valida($datos['fecha_fin'])) {
                    $errores[] = 'La fecha de fin no es valida';
                } else {
                    $campos_actualizar[] = "fecha_fin = ?";
                    $valores[] = !empty($datos['fecha_fin']) ? $datos['fecha_fin'] : null;
                }
            }

            if (isset($datos['estado'])) {
                if (!in_array($datos['estado'], ['activa', 'inactiva'])) {
                    $errores[] = 'El estado no es valido';
                } else {
                    $campos_actualizar[] = "estado = ?";
                    $valores[] = $datos['estado'];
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

            $conexion = ConexionBD::obtener_conexion();

            // Obtener asignacion actual para verificar duplicados
            $asignacion_actual = self::obtener_por_id($id_asignacion);
            if (!$asignacion_actual) {
                return [
                    'exito' => false,
                    'mensaje' => 'La asignacion no existe'
                ];
            }

            $id_docente = $datos['id_docente'] ?? $asignacion_actual['id_docente'];
            $id_materia = $datos['id_materia'] ?? $asignacion_actual['id_materia'];
            $id_grupo = $datos['id_grupo'] ?? $asignacion_actual['id_grupo'];

            // Verificar que entidades existan y esten activas
            $sql_docente = "SELECT COUNT(*) FROM docentes d
                            JOIN usuarios u ON d.id_usuario = u.id_usuario
                            WHERE d.id_docente = ? AND u.rol = 'docente' AND u.estado = 'activo'";
            if (!ConexionBD::obtener_valor($sql_docente, [$id_docente])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El docente seleccionado no existe o no esta activo'
                ];
            }

            if (!ConexionBD::obtener_valor("SELECT COUNT(*) FROM materias WHERE id_materia = ? AND estado = 'activa'", [$id_materia])) {
                return [
                    'exito' => false,
                    'mensaje' => 'La materia seleccionada no existe o no esta activa'
                ];
            }

            if (!ConexionBD::obtener_valor("SELECT COUNT(*) FROM grupos WHERE id_grupo = ? AND estado = 'activa'", [$id_grupo])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El grupo seleccionado no existe o no esta activo'
                ];
            }

            // Verificar duplicado activo excluyendo la actual
            $sql_dup = "SELECT COUNT(*) FROM " . self::$tabla . "
                        WHERE id_docente = ? AND id_materia = ? AND id_grupo = ?
                          AND estado = 'activa' AND id_asignacion != ?";
            $duplicado = ConexionBD::obtener_valor($sql_dup, [$id_docente, $id_materia, $id_grupo, $id_asignacion]);
            if ($duplicado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe otra asignacion activa con esta combinacion de docente, materia y grupo'
                ];
            }

            $campos_actualizar[] = "fecha_actualizacion = NOW()";
            $valores[] = $id_asignacion;

            $sql = "UPDATE " . self::$tabla . " SET " . implode(', ', $campos_actualizar) . " WHERE id_asignacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($valores);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_asignacion, 'actualizar',
                json_encode($datos),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Asignacion actualizada correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar la asignacion: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambia el estado de una asignacion
     *
     * @param int $id_asignacion
     * @param string $estado
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function cambiar_estado($id_asignacion, $estado)
    {
        try {
            if (!in_array($estado, ['activa', 'inactiva'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estado no es valido'
                ];
            }

            $asignacion = self::obtener_por_id($id_asignacion);
            if (!$asignacion) {
                return [
                    'exito' => false,
                    'mensaje' => 'La asignacion no existe'
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET estado = ?, fecha_actualizacion = NOW() WHERE id_asignacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$estado, $id_asignacion]);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_asignacion, 'cambiar_estado',
                json_encode(['estado_anterior' => $asignacion['estado'], 'estado_nuevo' => $estado]),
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
     * Elimina una asignacion (soft delete)
     *
     * @param int $id_asignacion
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function eliminar($id_asignacion)
    {
        try {
            $asignacion = self::obtener_por_id($id_asignacion);
            if (!$asignacion) {
                return [
                    'exito' => false,
                    'mensaje' => 'La asignacion no existe'
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla . " SET estado = 'inactiva', fecha_actualizacion = NOW() WHERE id_asignacion = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_asignacion]);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_asignacion, 'eliminar',
                json_encode(['asignacion' => $asignacion]),
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Asignacion eliminada correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar la asignacion: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene estadisticas de asignaciones
     *
     * @return array
     */
    public static function obtener_estadisticas()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $stats = [];

            $stmt = $conexion->query("SELECT COUNT(*) as total FROM " . self::$tabla);
            $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conexion->query("SELECT COUNT(*) as activas FROM " . self::$tabla . " WHERE estado = 'activa'");
            $stats['activas'] = $stmt->fetch(PDO::FETCH_ASSOC)['activas'];

            $stmt = $conexion->query("SELECT COUNT(*) as inactivas FROM " . self::$tabla . " WHERE estado = 'inactiva'");
            $stats['inactivas'] = $stmt->fetch(PDO::FETCH_ASSOC)['inactivas'];

            return $stats;
        } catch (Exception $e) {
            return [
                'total' => 0,
                'activas' => 0,
                'inactivas' => 0
            ];
        }
    }

    /**
     * Obtiene docentes activos (rol docente, estado activo)
     *
     * @return array
     */
    public static function obtener_docentes_disponibles()
    {
        try {
            $sql = "SELECT d.id_docente, d.numero_empleado, u.nombre, u.apellido
                    FROM docentes d
                    JOIN usuarios u ON d.id_usuario = u.id_usuario
                    WHERE u.rol = 'docente' AND u.estado = 'activo'
                    ORDER BY u.apellido, u.nombre";
            return ConexionBD::obtener_filas($sql);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene materias activas
     *
     * @return array
     */
    public static function obtener_materias_disponibles()
    {
        try {
            $sql = "SELECT id_materia, nombre_materia, codigo_materia
                    FROM materias
                    WHERE estado = 'activa'
                    ORDER BY nombre_materia";
            return ConexionBD::obtener_filas($sql);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene grupos activos, opcionalmente filtrados por materia
     *
     * @param int|null $id_materia
     * @return array
     */
    public static function obtener_grupos_disponibles($id_materia = null)
    {
        try {
            $sql = "SELECT id_grupo, codigo_grupo, nombre_grupo, id_materia, semestre, aula
                    FROM grupos
                    WHERE estado = 'activa'";
            $parametros = [];

            if ($id_materia !== null && $id_materia !== '') {
                $sql .= " AND id_materia = ?";
                $parametros[] = $id_materia;
            }

            $sql .= " ORDER BY codigo_grupo";
            return ConexionBD::obtener_filas($sql, $parametros);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Exporta asignaciones a CSV
     *
     * @param array $filtros
     * @return string CSV
     */
    public static function exportar_csv($filtros = [])
    {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $asignaciones = $resultado['asignaciones'];

        $csv = "ID,Docente,Materia,Grupo,Fecha Inicio,Fecha Fin,Estado,Creado,Actualizado\n";

        foreach ($asignaciones as $a) {
            require_once __DIR__ . '/../includes/helpers.php';
            $docente = ($a['docente_apellido'] ?? '') . ' ' . ($a['docente_nombre'] ?? '');
            $grupo = ($a['codigo_grupo'] ?? '') . ' - ' . ($a['nombre_grupo'] ?? '');
            $csv .= implode(',', [
                $a['id_asignacion'],
                '"' . addslashes($docente) . '"',
                '"' . addslashes($a['nombre_materia'] ?? '') . '"',
                '"' . addslashes($grupo) . '"',
                $a['fecha_inicio'] ?? '',
                $a['fecha_fin'] ?? '',
                $a['estado'],
                formatear_fecha($a['fecha_creacion']),
                formatear_fecha($a['fecha_actualizacion'])
            ]) . "\n";
        }

        return $csv;
    }
}
