<?php

/**
 * DocentesController.php
 * 
 * Controlador para la gestion de docentes
 * Métodos: listar, crear, actualizar, eliminar, cambiar estado, obtener estadísticas, obtener asignaciones, exportar CSV
 */

class DocentesController
{
    private static $tabla_usuarios = 'usuarios';
    private static $tabla_docentes = 'docentes';

    /**
     * Obtiene lista de docentes con paginación, búsqueda y filtros
     * 
     * @param int $pagina
     * @param int $registros_por_pagina
     * @param array $filtros (nombre, email, estado, departamento)
     * @return array ['docentes' => [], 'total' => int, 'paginator' => Paginator]
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = [])
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            
            $donde = "WHERE u.rol = 'docente'";
            $parametros = [];
            
            // Filtro por nombre, email o número de empleado
            if (!empty($filtros['nombre'])) {
                $donde .= " AND (u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ? OR d.numero_empleado LIKE ?)";
                $busqueda = '%' . $filtros['nombre'] . '%';
                $parametros[] = $busqueda;
                $parametros[] = $busqueda;
                $parametros[] = $busqueda;
                $parametros[] = $busqueda;
            }
            
            // Filtro por estado
            if (!empty($filtros['estado'])) {
                $donde .= " AND u.estado = ?";
                $parametros[] = $filtros['estado'];
            }
            
            // Filtro por departamento
            if (!empty($filtros['departamento'])) {
                $donde .= " AND d.departamento = ?";
                $parametros[] = $filtros['departamento'];
            }
            
            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM " . self::$tabla_usuarios . " u 
                          INNER JOIN " . self::$tabla_docentes . " d ON u.id_usuario = d.id_usuario " . $donde;
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute($parametros);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Paginator
            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);
            
            // Consulta paginada
            $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.email, u.usuario, u.estado, u.fecha_creacion, u.fecha_actualizacion,
                           d.id_docente, d.numero_empleado, d.departamento, d.especialidad, d.telefono, d.fecha_contratacion
                    FROM " . self::$tabla_usuarios . " u
                    INNER JOIN " . self::$tabla_docentes . " d ON u.id_usuario = d.id_usuario
                    " . $donde . "
                    ORDER BY u.nombre ASC LIMIT ? OFFSET ?";
            $parametros[] = $paginator->obtener_limit();
            $parametros[] = $paginator->obtener_offset();
            
            $stmt = $conexion->prepare($sql);
            $stmt->execute($parametros);
            $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'docentes' => $docentes,
                'total' => $total,
                'paginator' => $paginator
            ];
        } catch (Exception $e) {
            return [
                'docentes' => [],
                'total' => 0,
                'paginator' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene un docente por ID
     * 
     * @param int $id_docente
     * @return array|null
     */
    public static function obtener_por_id($id_docente)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT u.id_usuario, u.nombre, u.apellido, u.email, u.usuario, u.estado, u.fecha_creacion, u.fecha_actualizacion,
                           d.id_docente, d.numero_empleado, d.departamento, d.especialidad, d.telefono, d.fecha_contratacion
                    FROM " . self::$tabla_usuarios . " u
                    INNER JOIN " . self::$tabla_docentes . " d ON u.id_usuario = d.id_usuario
                    WHERE d.id_docente = ? AND u.rol = 'docente'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_docente]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Crea un nuevo docente (usuarios + docentes en transacción)
     * 
     * @param array $datos (nombre, apellido, email, usuario, password, numero_empleado, departamento, especialidad, telefono, fecha_contratacion)
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public static function crear($datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';
            
            // Validaciones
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
                $errores[] = "El email no es válido";
            } elseif (!email_es_unico($datos['email'])) {
                $errores[] = "Este email ya está registrado";
            }
            
            if (es_vacio($datos['usuario'] ?? '')) {
                $errores[] = "El usuario es requerido";
            } elseif (!es_longitud_valida($datos['usuario'], 3, 50)) {
                $errores[] = "El usuario debe tener entre 3 y 50 caracteres";
            } elseif (!usuario_es_unico($datos['usuario'])) {
                $errores[] = "Este nombre de usuario ya existe";
            }
            
            if (es_vacio($datos['password'] ?? '')) {
                $errores[] = "La contraseña es requerida";
            } elseif (!contraseña_es_fuerte($datos['password'])) {
                $errores[] = "La contraseña debe tener al menos 8 caracteres, mayúscula, minúscula, número y carácter especial";
            }
            
            if (es_vacio($datos['numero_empleado'] ?? '')) {
                $errores[] = "El número de empleado es requerido";
            }
            
            if (!empty($datos['fecha_contratacion']) && !es_fecha_valida($datos['fecha_contratacion'])) {
                $errores[] = "La fecha de contratación no es válida";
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
            
            try {
                // 1. Insertar en usuarios
                $sql_usuario = "INSERT INTO " . self::$tabla_usuarios . " 
                                (nombre, apellido, email, usuario, password, rol, estado, fecha_creacion, fecha_actualizacion)
                                VALUES (?, ?, ?, ?, ?, 'docente', 'activo', NOW(), NOW())";
                
                $password_hash = password_hash($datos['password'], PASSWORD_BCRYPT);
                
                $stmt = $conexion->prepare($sql_usuario);
                $stmt->execute([
                    $datos['nombre'],
                    $datos['apellido'],
                    $datos['email'],
                    $datos['usuario'],
                    $password_hash
                ]);
                
                $id_usuario = $conexion->lastInsertId();
                
                // 2. Insertar en docentes
                $sql_docente = "INSERT INTO " . self::$tabla_docentes . " 
                                (id_usuario, numero_empleado, departamento, especialidad, telefono, fecha_contratacion, fecha_creacion, fecha_actualizacion)
                                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
                
                $stmt = $conexion->prepare($sql_docente);
                $stmt->execute([
                    $id_usuario,
                    $datos['numero_empleado'],
                    $datos['departamento'] ?? '',
                    $datos['especialidad'] ?? '',
                    $datos['telefono'] ?? '',
                    !empty($datos['fecha_contratacion']) ? $datos['fecha_contratacion'] : null
                ]);
                
                $id_docente = $conexion->lastInsertId();
                
                $conexion->commit();
                
                // Auditoría
                require_once __DIR__ . '/../includes/helpers.php';
                registrar_auditoria(self::$tabla_docentes, $id_docente, 'crear', 
                    "Docente creado: " . $datos['nombre'] . " " . $datos['apellido'] . " - " . $datos['numero_empleado'],
                    $_SESSION['id_usuario'] ?? 0
                );
                
                return [
                    'exito' => true,
                    'mensaje' => 'Docente creado correctamente',
                    'id' => $id_docente
                ];
            } catch (Exception $e) {
                $conexion->rollBack();
                throw $e;
            }
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al crear el docente: ' . $e->getMessage(),
                'id' => null
            ];
        }
    }

    /**
     * Actualiza un docente (usuarios + docentes)
     * 
     * @param int $id_docente
     * @param array $datos
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function actualizar($id_docente, $datos)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';
            
            // Obtener docente actual para conocer id_usuario
            $docente = self::obtener_por_id($id_docente);
            if (!$docente) {
                return [
                    'exito' => false,
                    'mensaje' => 'El docente no existe'
                ];
            }
            
            $id_usuario = $docente['id_usuario'];
            $errores = [];
            $campos_usuario = [];
            $valores_usuario = [];
            $campos_docente = [];
            $valores_docente = [];
            
            // Validar nombre
            if (isset($datos['nombre'])) {
                if (es_vacio($datos['nombre'])) {
                    $errores[] = "El nombre es requerido";
                } elseif (!es_longitud_valida($datos['nombre'], 2, 100)) {
                    $errores[] = "El nombre debe tener entre 2 y 100 caracteres";
                } else {
                    $campos_usuario[] = "nombre = ?";
                    $valores_usuario[] = $datos['nombre'];
                }
            }
            
            // Validar apellido
            if (isset($datos['apellido'])) {
                if (es_vacio($datos['apellido'])) {
                    $errores[] = "El apellido es requerido";
                } elseif (!es_longitud_valida($datos['apellido'], 2, 100)) {
                    $errores[] = "El apellido debe tener entre 2 y 100 caracteres";
                } else {
                    $campos_usuario[] = "apellido = ?";
                    $valores_usuario[] = $datos['apellido'];
                }
            }
            
            // Validar email
            if (isset($datos['email'])) {
                if (es_vacio($datos['email'])) {
                    $errores[] = "El email es requerido";
                } elseif (!es_email_valido($datos['email'])) {
                    $errores[] = "El email no es válido";
                } elseif (!email_es_unico($datos['email'], $id_usuario)) {
                    $errores[] = "Este email ya está registrado";
                } else {
                    $campos_usuario[] = "email = ?";
                    $valores_usuario[] = $datos['email'];
                }
            }
            
            // Validar usuario
            if (isset($datos['usuario'])) {
                if (es_vacio($datos['usuario'])) {
                    $errores[] = "El usuario es requerido";
                } elseif (!es_longitud_valida($datos['usuario'], 3, 50)) {
                    $errores[] = "El usuario debe tener entre 3 y 50 caracteres";
                } elseif (!usuario_es_unico($datos['usuario'], $id_usuario)) {
                    $errores[] = "Este nombre de usuario ya existe";
                } else {
                    $campos_usuario[] = "usuario = ?";
                    $valores_usuario[] = $datos['usuario'];
                }
            }
            
            // Actualizar contraseña si se proporciona
            if (!empty($datos['password'])) {
                if (!contraseña_es_fuerte($datos['password'])) {
                    $errores[] = "La contraseña debe tener al menos 8 caracteres, mayúscula, minúscula, número y carácter especial";
                } else {
                    $campos_usuario[] = "password = ?";
                    $valores_usuario[] = password_hash($datos['password'], PASSWORD_BCRYPT);
                }
            }
            
            // Validar estado
            if (isset($datos['estado'])) {
                if (!in_array($datos['estado'], ['activo', 'inactivo'])) {
                    $errores[] = "El estado no es válido";
                } else {
                    $campos_usuario[] = "estado = ?";
                    $valores_usuario[] = $datos['estado'];
                }
            }
            
            // Campos de docente
            if (isset($datos['numero_empleado'])) {
                if (es_vacio($datos['numero_empleado'])) {
                    $errores[] = "El número de empleado es requerido";
                } else {
                    // Verificar unicidad de número de empleado
                    $conexion_check = ConexionBD::obtener_conexion();
                    $sql_check = "SELECT COUNT(*) as total FROM " . self::$tabla_docentes . " WHERE numero_empleado = ? AND id_docente != ?";
                    $stmt_check = $conexion_check->prepare($sql_check);
                    $stmt_check->execute([$datos['numero_empleado'], $id_docente]);
                    if ($stmt_check->fetch(PDO::FETCH_ASSOC)['total'] > 0) {
                        $errores[] = "Este número de empleado ya existe";
                    } else {
                        $campos_docente[] = "numero_empleado = ?";
                        $valores_docente[] = $datos['numero_empleado'];
                    }
                }
            }
            
            if (isset($datos['departamento'])) {
                $campos_docente[] = "departamento = ?";
                $valores_docente[] = $datos['departamento'];
            }
            
            if (isset($datos['especialidad'])) {
                $campos_docente[] = "especialidad = ?";
                $valores_docente[] = $datos['especialidad'];
            }
            
            if (isset($datos['telefono'])) {
                $campos_docente[] = "telefono = ?";
                $valores_docente[] = $datos['telefono'];
            }
            
            if (isset($datos['fecha_contratacion'])) {
                if (!empty($datos['fecha_contratacion']) && !es_fecha_valida($datos['fecha_contratacion'])) {
                    $errores[] = "La fecha de contratación no es válida";
                } else {
                    $campos_docente[] = "fecha_contratacion = ?";
                    $valores_docente[] = !empty($datos['fecha_contratacion']) ? $datos['fecha_contratacion'] : null;
                }
            }
            
            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(', ', $errores)
                ];
            }
            
            $conexion = ConexionBD::obtener_conexion();
            $conexion->beginTransaction();
            
            try {
                // Actualizar usuarios si hay cambios
                if (!empty($campos_usuario)) {
                    $campos_usuario[] = "fecha_actualizacion = NOW()";
                    $valores_usuario[] = $id_usuario;
                    
                    $sql = "UPDATE " . self::$tabla_usuarios . " SET " . implode(', ', $campos_usuario) . " WHERE id_usuario = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->execute($valores_usuario);
                }
                
                // Actualizar docentes si hay cambios
                if (!empty($campos_docente)) {
                    $campos_docente[] = "fecha_actualizacion = NOW()";
                    $valores_docente[] = $id_docente;
                    
                    $sql = "UPDATE " . self::$tabla_docentes . " SET " . implode(', ', $campos_docente) . " WHERE id_docente = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->execute($valores_docente);
                }
                
                $conexion->commit();
                
                // Auditoría
                require_once __DIR__ . '/../includes/helpers.php';
                registrar_auditoria(self::$tabla_docentes, $id_docente, 'actualizar', 
                    "Docente actualizado",
                    $_SESSION['id_usuario'] ?? 0
                );
                
                return [
                    'exito' => true,
                    'mensaje' => 'Docente actualizado correctamente'
                ];
            } catch (Exception $e) {
                $conexion->rollBack();
                throw $e;
            }
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar el docente: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Elimina un docente (soft delete - cambiar estado a inactivo)
     * 
     * @param int $id_docente
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function eliminar($id_docente)
    {
        try {
            $docente = self::obtener_por_id($id_docente);
            if (!$docente) {
                return [
                    'exito' => false,
                    'mensaje' => 'El docente no existe'
                ];
            }
            
            $conexion = ConexionBD::obtener_conexion();
            
            // Soft delete: cambiar estado a inactivo
            $sql = "UPDATE " . self::$tabla_usuarios . " SET estado = 'inactivo', fecha_actualizacion = NOW() WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$docente['id_usuario']]);
            
            // Auditoría
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla_docentes, $id_docente, 'eliminar', 
                "Docente eliminado (inactivado): " . $docente['nombre'] . " " . $docente['apellido'],
                $_SESSION['id_usuario'] ?? 0
            );
            
            return [
                'exito' => true,
                'mensaje' => 'Docente eliminado correctamente'
            ];
        } catch (Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar el docente: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambia el estado de un docente
     * 
     * @param int $id_docente
     * @param string $estado
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function cambiar_estado($id_docente, $estado)
    {
        try {
            require_once __DIR__ . '/../includes/validadores.php';
            
            if (!es_estado_valido($estado)) {
                return [
                    'exito' => false,
                    'mensaje' => 'El estado no es válido'
                ];
            }
            
            $docente = self::obtener_por_id($id_docente);
            if (!$docente) {
                return [
                    'exito' => false,
                    'mensaje' => 'El docente no existe'
                ];
            }
            
            $conexion = ConexionBD::obtener_conexion();
            $sql = "UPDATE " . self::$tabla_usuarios . " SET estado = ?, fecha_actualizacion = NOW() WHERE id_usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$estado, $docente['id_usuario']]);
            
            // Auditoría
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla_docentes, $id_docente, 'cambiar_estado', 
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
     * Obtiene estadísticas de docentes
     * 
     * @return array
     */
    public static function obtener_estadisticas()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            
            $stats = [];
            
            // Total
            $stmt = $conexion->query("SELECT COUNT(*) as total FROM " . self::$tabla_usuarios . " u 
                                      INNER JOIN " . self::$tabla_docentes . " d ON u.id_usuario = d.id_usuario 
                                      WHERE u.rol = 'docente'");
            $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Activos
            $stmt = $conexion->query("SELECT COUNT(*) as activos FROM " . self::$tabla_usuarios . " u 
                                      INNER JOIN " . self::$tabla_docentes . " d ON u.id_usuario = d.id_usuario 
                                      WHERE u.rol = 'docente' AND u.estado = 'activo'");
            $stats['activos'] = $stmt->fetch(PDO::FETCH_ASSOC)['activos'];
            
            // Inactivos
            $stmt = $conexion->query("SELECT COUNT(*) as inactivos FROM " . self::$tabla_usuarios . " u 
                                      INNER JOIN " . self::$tabla_docentes . " d ON u.id_usuario = d.id_usuario 
                                      WHERE u.rol = 'docente' AND u.estado = 'inactivo'");
            $stats['inactivos'] = $stmt->fetch(PDO::FETCH_ASSOC)['inactivos'];
            
            // Con asignaciones
            $stmt = $conexion->query("SELECT COUNT(DISTINCT d.id_docente) as con_asignaciones 
                                      FROM " . self::$tabla_docentes . " d 
                                      INNER JOIN asignaciones_docente ad ON d.id_docente = ad.id_docente");
            $stats['con_asignaciones'] = $stmt->fetch(PDO::FETCH_ASSOC)['con_asignaciones'];
            
            return $stats;
        } catch (Exception $e) {
            return [
                'total' => 0,
                'activos' => 0,
                'inactivos' => 0,
                'con_asignaciones' => 0
            ];
        }
    }

    /**
     * Obtiene asignaciones de un docente
     * 
     * @param int $id_docente
     * @param int $pagina
     * @param int $registros_por_pagina
     * @return array
     */
    public static function obtener_asignaciones($id_docente, $pagina = 1, $registros_por_pagina = 10)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            
            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM asignaciones_docente WHERE id_docente = ?";
            $stmt = $conexion->prepare($sql_count);
            $stmt->execute([$id_docente]);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Paginator
            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);
            
            // Consulta paginada
            $sql = "SELECT ad.*, m.nombre as materia_nombre, m.codigo as materia_codigo,
                           g.nombre as grupo_nombre, g.codigo as grupo_codigo
                    FROM asignaciones_docente ad
                    INNER JOIN materias m ON ad.id_materia = m.id_materia
                    INNER JOIN grupos g ON ad.id_grupo = g.id_grupo
                    WHERE ad.id_docente = ?
                    ORDER BY ad.fecha_inicio DESC LIMIT ? OFFSET ?";
            
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $id_docente,
                $paginator->obtener_limit(),
                $paginator->obtener_offset()
            ]);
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
     * Exporta docentes a CSV
     * 
     * @param array $filtros
     * @return string CSV
     */
    public static function exportar_csv($filtros = [])
    {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $docentes = $resultado['docentes'];
        
        // Crear CSV
        $csv = "ID,Nombre,Apellido,Email,Usuario,Número Empleado,Departamento,Especialidad,Teléfono,Fecha Contratación,Estado,Creado,Actualizado\n";
        
        foreach ($docentes as $docente) {
            require_once __DIR__ . '/../includes/helpers.php';
            $csv .= implode(',', [
                $docente['id_docente'],
                '"' . addslashes($docente['nombre']) . '"',
                '"' . addslashes($docente['apellido']) . '"',
                $docente['email'],
                $docente['usuario'],
                $docente['numero_empleado'],
                '"' . addslashes($docente['departamento'] ?? '') . '"',
                '"' . addslashes($docente['especialidad'] ?? '') . '"',
                $docente['telefono'] ?? '',
                $docente['fecha_contratacion'] ?? '',
                $docente['estado'],
                formatear_fecha($docente['fecha_creacion']),
                formatear_fecha($docente['fecha_actualizacion'])
            ]) . "\n";
        }
        
        return $csv;
    }

    /**
     * Obtiene lista de departamentos únicos
     * 
     * @return array
     */
    public static function obtener_departamentos()
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $sql = "SELECT DISTINCT departamento FROM " . self::$tabla_docentes . " 
                    WHERE departamento IS NOT NULL AND departamento != '' ORDER BY departamento ASC";
            $stmt = $conexion->query($sql);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            return [];
        }
    }
}
?>