<?php
/**
 * ============================================================================
 * CONTROLADOR DE USUARIOS
 * ============================================================================
 * Archivo: controllers/UsuariosController.php
 * Descripción: Lógica de negocio para gestión de usuarios
 * Uso: require_once 'controllers/UsuariosController.php';
 * ============================================================================
 */

class UsuariosController {
    
    /**
     * Obtiene lista de usuarios con paginación
     * @param int $pagina Número de página
     * @param int $registros_por_pagina Registros por página
     * @param array $filtros Filtros a aplicar (nombre, email, rol, estado)
     * @return array Array con 'usuarios' y 'total'
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = array()) {
        $offset = ($pagina - 1) * $registros_por_pagina;
        
        $sql = "SELECT id_usuario, usuario, email, nombre, rol, estado, fecha_creacion, fecha_actualizacion 
                FROM usuarios WHERE 1=1";
        $params = array();
        
        // Aplicar filtros
        if (!empty($filtros['nombre'])) {
            $sql .= " AND (nombre LIKE ? OR email LIKE ? OR usuario LIKE ?)";
            $busqueda = '%' . $filtros['nombre'] . '%';
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        if (!empty($filtros['rol'])) {
            $sql .= " AND rol = ?";
            $params[] = $filtros['rol'];
        }
        
        if (!empty($filtros['estado'])) {
            $sql .= " AND estado = ?";
            $params[] = $filtros['estado'];
        }
        
        // Contar total
        $sql_count = str_replace("SELECT id_usuario, usuario, email, nombre, rol, estado, fecha_creacion, fecha_actualizacion", 
                                 "SELECT COUNT(*) as total", $sql);
        $total = ConexionBD::obtener_valor($sql_count, $params);
        
        // Obtener datos
        $sql .= " ORDER BY fecha_creacion DESC LIMIT ? OFFSET ?";
        $params[] = $registros_por_pagina;
        $params[] = $offset;
        
        $usuarios = ConexionBD::obtener_filas($sql, $params);
        
        return array(
            'usuarios' => $usuarios,
            'total' => $total
        );
    }
    
    /**
     * Obtiene un usuario por ID
     * @param int $id_usuario ID del usuario
     * @return array Datos del usuario o null
     */
    public static function obtener_por_id($id_usuario) {
        $sql = "SELECT id_usuario, usuario, email, nombre, rol, estado, fecha_creacion, fecha_actualizacion 
                FROM usuarios WHERE id_usuario = ?";
        return ConexionBD::obtener_fila($sql, array($id_usuario));
    }
    
    /**
     * Crea un nuevo usuario
     * @param array $datos Datos del usuario (usuario, email, contraseña, nombre, rol, estado)
     * @return array Array con 'exito' y 'mensaje'
     */
    public static function crear($datos) {
        try {
            // Validar datos requeridos
            if (empty($datos['usuario']) || empty($datos['email']) || empty($datos['contraseña']) || 
                empty($datos['nombre']) || empty($datos['rol'])) {
                return array('exito' => false, 'mensaje' => 'Todos los campos son requeridos');
            }
            
            // Validar email único
            if (!email_es_unico($datos['email'])) {
                return array('exito' => false, 'mensaje' => 'El email ya existe en el sistema');
            }
            
            // Validar usuario único
            if (!usuario_es_unico($datos['usuario'])) {
                return array('exito' => false, 'mensaje' => 'El nombre de usuario ya existe');
            }
            
            // Validar rol
            if (!es_rol_valido($datos['rol'])) {
                return array('exito' => false, 'mensaje' => 'Rol no válido');
            }
            
            // Hash de contraseña
            $contraseña_hash = password_hash($datos['contraseña'], PASSWORD_DEFAULT);
            $estado = isset($datos['estado']) ? $datos['estado'] : 'activo';
            
            $sql = "INSERT INTO usuarios (usuario, email, nombre, contraseña, rol, estado, fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $params = array(
                $datos['usuario'],
                $datos['email'],
                $datos['nombre'],
                $contraseña_hash,
                $datos['rol'],
                $estado
            );
            
            ConexionBD::ejecutar($sql, $params);
            $id_usuario = ConexionBD::ultimo_id();
            
            // Registrar en auditoría
            registrar_auditoria('usuarios', $id_usuario, 'INSERT', 
                json_encode($datos), $_SESSION['id_usuario']);
            
            return array('exito' => true, 'mensaje' => 'Usuario creado exitosamente', 'id' => $id_usuario);
            
        } catch (Exception $e) {
            error_log('Error al crear usuario: ' . $e->getMessage());
            return array('exito' => false, 'mensaje' => 'Error al crear usuario');
        }
    }
    
    /**
     * Actualiza un usuario existente
     * @param int $id_usuario ID del usuario
     * @param array $datos Datos a actualizar
     * @return array Array con 'exito' y 'mensaje'
     */
    public static function actualizar($id_usuario, $datos) {
        try {
            $usuario = self::obtener_por_id($id_usuario);
            if (!$usuario) {
                return array('exito' => false, 'mensaje' => 'Usuario no encontrado');
            }
            
            // Validar email único (excluyendo el actual)
            if (!empty($datos['email']) && $datos['email'] != $usuario['email']) {
                if (!email_es_unico($datos['email'], $id_usuario)) {
                    return array('exito' => false, 'mensaje' => 'El email ya existe');
                }
            }
            
            // Construir query dinámico
            $campos_actualizar = array();
            $params = array();
            
            if (!empty($datos['nombre'])) {
                $campos_actualizar[] = 'nombre = ?';
                $params[] = $datos['nombre'];
            }
            
            if (!empty($datos['email'])) {
                $campos_actualizar[] = 'email = ?';
                $params[] = $datos['email'];
            }
            
            if (!empty($datos['rol']) && es_rol_valido($datos['rol'])) {
                $campos_actualizar[] = 'rol = ?';
                $params[] = $datos['rol'];
            }
            
            if (!empty($datos['estado']) && es_estado_valido($datos['estado'])) {
                $campos_actualizar[] = 'estado = ?';
                $params[] = $datos['estado'];
            }
            
            if (!empty($campos_actualizar)) {
                $campos_actualizar[] = 'fecha_actualizacion = NOW()';
                
                $sql = "UPDATE usuarios SET " . implode(', ', $campos_actualizar) . " WHERE id_usuario = ?";
                $params[] = $id_usuario;
                
                ConexionBD::ejecutar($sql, $params);
                
                // Registrar en auditoría
                registrar_auditoria('usuarios', $id_usuario, 'UPDATE', 
                    json_encode($datos), $_SESSION['id_usuario']);
                
                return array('exito' => true, 'mensaje' => 'Usuario actualizado exitosamente');
            }
            
            return array('exito' => false, 'mensaje' => 'No hay cambios para guardar');
            
        } catch (Exception $e) {
            error_log('Error al actualizar usuario: ' . $e->getMessage());
            return array('exito' => false, 'mensaje' => 'Error al actualizar usuario');
        }
    }
    
    /**
     * Cambia la contraseña de un usuario
     * @param int $id_usuario ID del usuario
     * @param string $contraseña_nueva Nueva contraseña
     * @return array Array con 'exito' y 'mensaje'
     */
    public static function cambiar_contraseña($id_usuario, $contraseña_nueva) {
        try {
            if (!contraseña_es_fuerte($contraseña_nueva)) {
                return array('exito' => false, 
                    'mensaje' => 'La contraseña debe tener al menos 8 caracteres, mayúscula, minúscula, número y carácter especial');
            }
            
            $contraseña_hash = password_hash($contraseña_nueva, PASSWORD_DEFAULT);
            
            $sql = "UPDATE usuarios SET contraseña = ?, fecha_actualizacion = NOW() WHERE id_usuario = ?";
            ConexionBD::ejecutar($sql, array($contraseña_hash, $id_usuario));
            
            // Registrar en auditoría
            registrar_auditoria('usuarios', $id_usuario, 'UPDATE_PASSWORD', 
                json_encode(['accion' => 'cambio_contraseña']), $_SESSION['id_usuario']);
            
            return array('exito' => true, 'mensaje' => 'Contraseña actualizada exitosamente');
            
        } catch (Exception $e) {
            error_log('Error al cambiar contraseña: ' . $e->getMessage());
            return array('exito' => false, 'mensaje' => 'Error al cambiar contraseña');
        }
    }
    
    /**
     * Cambia el estado de un usuario
     * @param int $id_usuario ID del usuario
     * @param string $estado Nuevo estado (activo, inactivo, suspendido)
     * @return array Array con 'exito' y 'mensaje'
     */
    public static function cambiar_estado($id_usuario, $estado) {
        try {
            if (!es_estado_valido($estado)) {
                return array('exito' => false, 'mensaje' => 'Estado no válido');
            }
            
            $sql = "UPDATE usuarios SET estado = ?, fecha_actualizacion = NOW() WHERE id_usuario = ?";
            ConexionBD::ejecutar($sql, array($estado, $id_usuario));
            
            // Registrar en auditoría
            registrar_auditoria('usuarios', $id_usuario, 'UPDATE_STATE', 
                json_encode(['estado' => $estado]), $_SESSION['id_usuario']);
            
            return array('exito' => true, 'mensaje' => 'Estado del usuario actualizado');
            
        } catch (Exception $e) {
            error_log('Error al cambiar estado: ' . $e->getMessage());
            return array('exito' => false, 'mensaje' => 'Error al cambiar estado');
        }
    }
    
    /**
     * Elimina un usuario (soft delete)
     * @param int $id_usuario ID del usuario a eliminar
     * @return array Array con 'exito' y 'mensaje'
     */
    public static function eliminar($id_usuario) {
        try {
            // Evitar eliminar al usuario logueado
            if ($id_usuario == $_SESSION['id_usuario']) {
                return array('exito' => false, 'mensaje' => 'No puedes eliminar tu propio usuario');
            }
            
            // Hacer soft delete
            $sql = "UPDATE usuarios SET estado = 'inactivo', fecha_actualizacion = NOW() WHERE id_usuario = ?";
            ConexionBD::ejecutar($sql, array($id_usuario));
            
            // Registrar en auditoría
            registrar_auditoria('usuarios', $id_usuario, 'DELETE', 
                json_encode(['accion' => 'soft_delete']), $_SESSION['id_usuario']);
            
            return array('exito' => true, 'mensaje' => 'Usuario eliminado exitosamente');
            
        } catch (Exception $e) {
            error_log('Error al eliminar usuario: ' . $e->getMessage());
            return array('exito' => false, 'mensaje' => 'Error al eliminar usuario');
        }
    }
    
    /**
     * Obtiene estadísticas de usuarios
     * @return array Array con estadísticas
     */
    public static function obtener_estadisticas() {
        $stats = array();
        
        $stats['total'] = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios");
        $stats['activos'] = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios WHERE estado = 'activo'");
        $stats['inactivos'] = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios WHERE estado = 'inactivo'");
        $stats['admins'] = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'");
        $stats['docentes'] = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios WHERE rol = 'docente'");
        $stats['alumnos'] = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios WHERE rol = 'alumno'");
        
        return $stats;
    }
    
    /**
     * Exporta usuarios a CSV
     * @param array $filtros Filtros a aplicar
     * @return string CSV como string
     */
    public static function exportar_csv($filtros = array()) {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $usuarios = $resultado['usuarios'];
        
        $csv = "ID,Usuario,Email,Nombre,Rol,Estado,Creado,Actualizado\n";
        
        foreach ($usuarios as $usuario) {
            $csv .= $usuario['id_usuario'] . ',' .
                    $usuario['usuario'] . ',' .
                    $usuario['email'] . ',' .
                    '"' . $usuario['nombre'] . '",' .
                    $usuario['rol'] . ',' .
                    $usuario['estado'] . ',' .
                    $usuario['fecha_creacion'] . ',' .
                    $usuario['fecha_actualizacion'] . "\n";
        }
        
        return $csv;
    }
}

?>
