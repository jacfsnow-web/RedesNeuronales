<?php

/**
 * EstudiantesController.php
 *
 * Controlador para la gestion de estudiantes (alumnos)
 * Maneja las tablas usuarios y alumnos dentro de transacciones
 */

class EstudiantesController
{
    private static $tabla_usuarios = 'usuarios';
    private static $tabla_alumnos = 'alumnos';

    /**
     * Obtiene lista de estudiantes con paginacion, busqueda y filtros
     *
     * @param int $pagina
     * @param int $registros_por_pagina
     * @param array $filtros (busqueda, carrera, semestre, estado)
     * @return array ['estudiantes' => [], 'total' => int, 'paginator' => Paginator]
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $donde = "WHERE u.estado = 'activo' AND u.rol = 'alumno'";
            $parametros = [];

            // Filtro por nombre, email o matricula
            if (!empty($filtros['busqueda'])) {
                $donde .= " AND (u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ? OR a.numero_matricula LIKE ?)";
                $like = '%' . $filtros['busqueda'] . '%';
                $parametros[] = $like;
                $parametros[] = $like;
                $parametros[] = $like;
                $parametros[] = $like;
            }

            // Filtro por carrera
            if (!empty($filtros['carrera'])) {
                $donde .= " AND a.carrera = ?";
                $parametros[] = $filtros['carrera'];
            }

            // Filtro por semestre
            if (!empty($filtros['semestre'])) {
                $donde .= " AND a.semestre = ?";
                $parametros[] = (int)$filtros['semestre'];
            }

            // Filtro por estado
            if (!empty($filtros['estado'])) {
                $donde .= " AND u.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM " . self::$tabla_alumnos . " a
                          INNER JOIN " . self::$tabla_usuarios . " u ON a.id_usuario = u.id_usuario " . $donde;
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute($parametros);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Paginator
            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            // Consulta paginada
            $sql = "SELECT a.*, u.nombre, u.apellido, u.email, u.usuario, u.estado, u.fecha_creacion, u.fecha_actualizacion
                    FROM " . self::$tabla_alumnos . " a
                    INNER JOIN " . self::$tabla_usuarios . " u ON a.id_usuario = u.id_usuario
                    " . $donde . "
                    ORDER BY u.apellido ASC, u.nombre ASC LIMIT ? OFFSET ?";
            $parametros[] = $paginator->obtener_limit();
            $parametros[] = $paginator->obtener_offset();

            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'estudiantes' => $estudiantes,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'estudiantes' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene un estudiante por ID con informacion completa de usuario y alumno
     *
     * @param int $id_alumno
     * @return array|null
     */
    public static function obtener_por_id($id_alumno)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT a.*, u.nombre, u.apellido, u.email, u.usuario, u.estado, u.fecha_creacion, u.fecha_actualizacion
                    FROM " . self::$tabla_alumnos . " a
                    INNER JOIN " . self::$tabla_usuarios . " u ON a.id_usuario = u.id_usuario
                    WHERE a.id_alumno = ? AND u.estado = 'activo'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_alumno]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Crea un nuevo estudiante (usuario + alumno) dentro de una transaccion
     *
     * @param array $datos
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public static function crear($datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';

            $errores = [];

            if (es_vacio($datos['nombre'] ?? '')) {
                $errores[] = "El nombre es requerido";
            } elseif (!es_longitud_valida($datos['nombre'], 2, 100)) {
                $errores[] = "El nombre debe tener entre 2 y 100 caracteres";
            }

            if (es_vacio($datos['apellido'] ?? '')) {
                $errores[] = "El apellido es requerido";
            } elseif (!es_longitud_valida($datos['apellido'], 2, 100)) {
                $errores[] = "El apellido debe tener entre 2 y 100 caracteres";
            }

            if (es_vacio($datos['email'] ?? '')) {
                $errores[] = "El email es requerido";
            } elseif (!es_email_valido($datos['email'])) {
                $errores[] = "El email no es valido";
            } elseif (!email_es_unico($datos['email'])) {
                $errores[] = "Este email ya esta registrado";
            }

            if (es_vacio($datos['usuario'] ?? '')) {
                $errores[] = "El nombre de usuario es requerido";
            } elseif (!es_longitud_valida($datos['usuario'], 3, 50)) {
                $errores[] = "El usuario debe tener entre 3 y 50 caracteres";
            } elseif (!usuario_es_unico($datos['usuario'])) {
                $errores[] = "Este nombre de usuario ya existe";
            }

            if (es_vacio($datos['password'] ?? '')) {
                $errores[] = "La contrasena es requerida";
            } elseif (!contraseña_es_fuerte($datos['password'])) {
                $errores[] = "La contrasena debe tener al menos 8 caracteres, mayuscula, minuscula, numero y caracter especial";
            }

            if (es_vacio($datos['matricula'] ?? '')) {
                $errores[] = "El numero de matricula es requerido";
            } elseif (!es_longitud_valida($datos['matricula'], 2, 50)) {
                $errores[] = "La matricula debe tener entre 2 y 50 caracteres";
            }

            if (es_vacio($datos['carrera'] ?? '')) {
                $errores[] = "La carrera es requerida";
            }

            if (!isset($datos['semestre']) || !is_numeric($datos['semestre']) || $datos['semestre'] < 1) {
                $errores[] = "El semestre debe ser un numero mayor a 0";
            }

            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(', ', $errores),
                    'id' => null
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $conexion->beginTransaction();

            // Insertar usuario
            $sql_usuario = "INSERT INTO " . self::$tabla_usuarios . "
                            (nombre, apellido, email, usuario, password, rol, estado, fecha_creacion, fecha_actualizacion)
                            VALUES (?, ?, ?, ?, ?, 'alumno', 'activo', NOW(), NOW())";
            $stmt = $conexion->prepare($sql_usuario);
            $password_hash = password_hash($datos['password'], PASSWORD_BCRYPT);
            $stmt->execute([
                $datos['nombre'],
                $datos['apellido'],
                $datos['email'],
                $datos['usuario'],
                $password_hash
            ]);
            $id_usuario = $conexion->lastInsertId();

            // Insertar alumno
            $sql_alumno = "INSERT INTO " . self::$tabla_alumnos . "
                           (id_usuario, numero_matricula, carrera, semestre, telefono, fecha_ingreso, fecha_creacion, fecha_actualizacion)
                           VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $stmt_alumno = $conexion->prepare($sql_alumno);
            $stmt_alumno->execute([
                $id_usuario,
                $datos['matricula'],
                $datos['carrera'],
                (int)$datos['semestre'],
                !empty($datos['telefono']) ? $datos['telefono'] : null,
                !empty($datos['fecha_ingreso']) ? $datos['fecha_ingreso'] : null
            ]);
            $id_alumno = $conexion->lastInsertId();

            $conexion->commit();

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla_alumnos, $id_alumno, 'crear',
                "Alumno creado: " . $datos['matricula'] . " - " . $datos['nombre'] . " " . $datos['apellido'],
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Estudiante creado correctamente',
                'id' => $id_alumno
            ];
        } catch (Exception $e) {
            if (isset($conexion) && $conexion->inTransaction()) {
                $conexion->rollBack();
            }
            return [
                'exito' => false,
                'mensaje' => 'Error al crear el estudiante: ' . $e->getMessage(),
                'id' => null
            ];
        }
    }

    /**
     * Actualiza un estudiante (usuarios + alumnos)
     *
     * @param int $id_alumno
     * @param array $datos
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function actualizar($id_alumno, $datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';

            $estudiante = self::obtener_por_id($id_alumno);
            if (!$estudiante) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estudiante no existe'
                ];
            }

            $id_usuario = $estudiante['id_usuario'];
            $errores = [];
            $campos_usuario = [];
            $valores_usuario = [];
            $campos_alumno = [];
            $valores_alumno = [];

            // Validar y preparar campos de usuario
            if (isset($datos['nombre']) && !es_vacio($datos['nombre'])) {
                if (!es_longitud_valida($datos['nombre'], 2, 100)) {
                    $errores[] = "El nombre debe tener entre 2 y 100 caracteres";
                } else {
                    $campos_usuario[] = "nombre = ?";
                    $valores_usuario[] = $datos['nombre'];
                }
            }

            if (isset($datos['apellido']) && !es_vacio($datos['apellido'])) {
                if (!es_longitud_valida($datos['apellido'], 2, 100)) {
                    $errores[] = "El apellido debe tener entre 2 y 100 caracteres";
                } else {
                    $campos_usuario[] = "apellido = ?";
                    $valores_usuario[] = $datos['apellido'];
                }
            }

            if (isset($datos['email']) && !es_vacio($datos['email'])) {
                if (!es_email_valido($datos['email'])) {
                    $errores[] = "El email no es valido";
                } elseif (!email_es_unico($datos['email'], $id_usuario)) {
                    $errores[] = "Este email ya esta registrado";
                } else {
                    $campos_usuario[] = "email = ?";
                    $valores_usuario[] = $datos['email'];
                }
            }

            if (isset($datos['usuario']) && !es_vacio($datos['usuario'])) {
                if (!es_longitud_valida($datos['usuario'], 3, 50)) {
                    $errores[] = "El usuario debe tener entre 3 y 50 caracteres";
                } elseif (!usuario_es_unico($datos['usuario'], $id_usuario)) {
                    $errores[] = "Este nombre de usuario ya existe";
                } else {
                    $campos_usuario[] = "usuario = ?";
                    $valores_usuario[] = $datos['usuario'];
                }
            }

            if (!empty($datos['password'])) {
                if (!contraseña_es_fuerte($datos['password'])) {
                    $errores[] = "La contrasena debe tener al menos 8 caracteres, mayuscula, minuscula, numero y caracter especial";
                } else {
                    $campos_usuario[] = "password = ?";
                    $valores_usuario[] = password_hash($datos['password'], PASSWORD_BCRYPT);
                }
            }

            // Validar y preparar campos de alumno
            if (isset($datos['matricula']) && !es_vacio($datos['matricula'])) {
                if (!es_longitud_valida($datos['matricula'], 2, 50)) {
                    $errores[] = "La matricula debe tener entre 2 y 50 caracteres";
                } else {
                    $campos_alumno[] = "numero_matricula = ?";
                    $valores_alumno[] = $datos['matricula'];
                }
            }

            if (isset($datos['carrera'])) {
                if (es_vacio($datos['carrera'])) {
                    $errores[] = "La carrera es requerida";
                } else {
                    $campos_alumno[] = "carrera = ?";
                    $valores_alumno[] = $datos['carrera'];
                }
            }

            if (isset($datos['semestre'])) {
                if (!is_numeric($datos['semestre']) || $datos['semestre'] < 1) {
                    $errores[] = "El semestre debe ser un numero mayor a 0";
                } else {
                    $campos_alumno[] = "semestre = ?";
                    $valores_alumno[] = (int)$datos['semestre'];
                }
            }

            if (isset($datos['telefono'])) {
                $campos_alumno[] = "telefono = ?";
                $valores_alumno[] = !empty($datos['telefono']) ? $datos['telefono'] : null;
            }

            if (isset($datos['fecha_ingreso'])) {
                $campos_alumno[] = "fecha_ingreso = ?";
                $valores_alumno[] = !empty($datos['fecha_ingreso']) ? $datos['fecha_ingreso'] : null;
            }

            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(', ', $errores)
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $conexion->beginTransaction();

            // Actualizar usuario
            if (!empty($campos_usuario)) {
                $campos_usuario[] = "fecha_actualizacion = NOW()";
                $valores_usuario[] = $id_usuario;
                $sql_usuario = "UPDATE " . self::$tabla_usuarios . " SET " . implode(', ', $campos_usuario) . " WHERE id_usuario = ?";
                $stmt = $conexion->prepare($sql_usuario);
                $stmt->execute($valores_usuario);
            }

            // Actualizar alumno
            if (!empty($campos_alumno)) {
                $campos_alumno[] = "fecha_actualizacion = NOW()";
                $valores_alumno[] = $id_alumno;
                $sql_alumno = "UPDATE " . self::$tabla_alumnos . " SET " . implode(', ', $campos_alumno) . " WHERE id_alumno = ?";
                $stmt = $conexion->prepare($sql_alumno);
                $stmt->execute($valores_alumno);
            }

            $conexion->commit();

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla_alumnos, $id_alumno, 'actualizar',
                "Alumno actualizado",
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Estudiante actualizado correctamente'
            ];
        } catch (Exception $e) {
            if (isset($conexion) && $conexion->inTransaction()) {
                $conexion->rollBack();
            }
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar el estudiante: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Elimina un estudiante (soft delete en usuarios)
     *
     * @param int $id_alumno
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function eliminar($id_alumno)
    {
        try {
            $estudiante = self::obtener_por_id($id_alumno);
            if (!$estudiante) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estudiante no existe'
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla_usuarios . " SET estado = 'inactivo', fecha_actualizacion = NOW() WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$estudiante['id_usuario']]);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla_alumnos, $id_alumno, 'eliminar',
                "Alumno eliminado: " . $estudiante['numero_matricula'],
                $_SESSION['id_usuario'] ?? 0
            );

            return [
                'exito' => true,
                'mensaje' => 'Estudiante eliminado correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar el estudiante: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambia el estado de un estudiante
     *
     * @param int $id_alumno
     * @param string $estado
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function cambiar_estado($id_alumno, $estado)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';

            if (!es_estado_valido($estado)) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estado no es valido'
                ];
            }

            $estudiante = self::obtener_por_id($id_alumno);
            if (!$estudiante) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estudiante no existe'
                ];
            }

            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla_usuarios . " SET estado = ?, fecha_actualizacion = NOW() WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$estado, $estudiante['id_usuario']]);

            // Auditoria
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla_alumnos, $id_alumno, 'cambiar_estado',
                "Estado cambiado a: " . $estado,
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
     * Obtiene estadisticas de estudiantes
     *
     * @return array
     */
    public static function obtener_estadisticas()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            $stats = [];

            $sql_base = "FROM " . self::$tabla_alumnos . " a
                         INNER JOIN " . self::$tabla_usuarios . " u ON a.id_usuario = u.id_usuario
                         WHERE u.rol = 'alumno'";

            $stmt = $conexion->query("SELECT COUNT(*) as total " . $sql_base);
            $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conexion->query("SELECT COUNT(*) as activos " . $sql_base . " AND u.estado = 'activo'");
            $stats['activos'] = $stmt->fetch(PDO::FETCH_ASSOC)['activos'];

            $stmt = $conexion->query("SELECT COUNT(*) as inactivos " . $sql_base . " AND u.estado = 'inactivo'");
            $stats['inactivos'] = $stmt->fetch(PDO::FETCH_ASSOC)['inactivos'];

            return $stats;
        } catch (Exception $e) {
            return [
                'total' => 0,
                'activos' => 0,
                'inactivos' => 0
            ];
        }
    }

    /**
     * Obtiene inscripciones de un estudiante
     *
     * @param int $id_alumno
     * @param int $pagina
     * @param int $registros_por_pagina
     * @return array
     */
    public static function obtener_inscripciones($id_alumno, $pagina = 1, $registros_por_pagina = 10)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM grupo_alumnos ga
                          INNER JOIN grupos g ON ga.id_grupo = g.id_grupo
                          WHERE ga.id_alumno = ?";
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute([$id_alumno]);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            $sql = "SELECT ga.*, g.nombre as grupo_nombre, g.codigo as grupo_codigo,
                           m.nombre as materia_nombre, m.codigo as materia_codigo
                    FROM grupo_alumnos ga
                    INNER JOIN grupos g ON ga.id_grupo = g.id_grupo
                    INNER JOIN materias m ON g.id_materia = m.id_materia
                    WHERE ga.id_alumno = ?
                    ORDER BY ga.fecha_inscripcion DESC
                    LIMIT ? OFFSET ?";

            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_alumno, $paginator->obtener_limit(), $paginator->obtener_offset()]);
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
     * Obtiene calificaciones de un estudiante
     *
     * @param int $id_alumno
     * @param int $pagina
     * @param int $registros_por_pagina
     * @return array
     */
    public static function obtener_calificaciones($id_alumno, $pagina = 1, $registros_por_pagina = 10)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();

            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM calificaciones WHERE id_alumno = ?";
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute([$id_alumno]);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            $sql = "SELECT c.*, g.nombre as grupo_nombre, g.codigo as grupo_codigo,
                           m.nombre as materia_nombre, m.codigo as materia_codigo,
                           u.nombre as docente_nombre
                    FROM calificaciones c
                    INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                    INNER JOIN materias m ON g.id_materia = m.id_materia
                    LEFT JOIN docentes d ON c.id_docente = d.id_docente
                    LEFT JOIN usuarios u ON d.id_usuario = u.id_usuario
                    WHERE c.id_alumno = ?
                    ORDER BY c.fecha_evaluacion DESC
                    LIMIT ? OFFSET ?";

            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_alumno, $paginator->obtener_limit(), $paginator->obtener_offset()]);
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
     * Exporta estudiantes a CSV
     *
     * @param array $filtros
     * @return string CSV
     */
    public static function exportar_csv($filtros = [])
    {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $estudiantes = $resultado['estudiantes'];

        $csv = "ID,Matricula,Nombre,Apellido,Email,Usuario,Carrera,Semestre,Telefono,Fecha Ingreso,Estado,Creado,Actualizado\n";

        foreach ($estudiantes as $e) {
            require_once __DIR__ . '/../includes/helpers.php';
            $csv .= implode(',', [
                $e['id_alumno'],
                $e['numero_matricula'],
                '"' . addslashes($e['nombre']) . '"',
                '"' . addslashes($e['apellido']) . '"',
                '"' . addslashes($e['email']) . '"',
                '"' . addslashes($e['usuario']) . '"',
                '"' . addslashes($e['carrera']) . '"',
                $e['semestre'],
                '"' . addslashes($e['telefono'] ?? '') . '"',
                $e['fecha_ingreso'] ?? '',
                $e['estado'],
                formatear_fecha($e['fecha_creacion']),
                formatear_fecha($e['fecha_actualizacion'])
            ]) . "\n";
        }

        return $csv;
    }
}
