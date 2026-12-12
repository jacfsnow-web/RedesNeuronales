<?php
/**
 * MateriasController.php
 * 
 * Controlador para la gestión de materias/cursos
 * Métodos estáticos para operaciones CRUD
 * 
 * @package Sistema de Calificaciones
 * @subpackage Controllers
 */

class MateriasController {
    
    /**
     * Obtiene lista de materias con paginación y filtros
     * 
     * @param int $pagina Número de página actual
     * @param int $registros_por_pagina Registros por página (default 10)
     * @param array $filtros Array con filtros opcionales ['busqueda', 'estado']
     * 
     * @return array ['materias' => array, 'total' => int, 'paginator' => Paginator]
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = []) {
        $bd = ConexionBD::obtener_instancia();
        
        // Validar página
        $pagina = max(1, (int)$pagina);
        
        // Construir consulta base
        $sql = "SELECT id_materia, codigo_materia, nombre, descripcion, creditos, 
                horas_teoricas, horas_practicas, estado, created_at 
                FROM materias 
                WHERE 1=1";
        
        $parametros = [];
        
        // Filtro de búsqueda
        if (!empty($filtros['busqueda'])) {
            $busqueda = '%' . $filtros['busqueda'] . '%';
            $sql .= " AND (codigo_materia LIKE :busqueda OR nombre LIKE :busqueda OR descripcion LIKE :busqueda)";
            $parametros[':busqueda'] = $busqueda;
        }
        
        // Filtro de estado
        if (!empty($filtros['estado']) && in_array($filtros['estado'], ['activo', 'inactivo', 'eliminado'])) {
            $sql .= " AND estado = :estado";
            $parametros[':estado'] = $filtros['estado'];
        } else {
            // Por defecto no mostrar eliminadas
            $sql .= " AND estado != 'eliminado'";
        }
        
        // Contar total
        $sql_count = "SELECT COUNT(*) as total FROM materias WHERE 1=1";
        if (!empty($filtros['busqueda'])) {
            $sql_count .= " AND (codigo_materia LIKE :busqueda OR nombre LIKE :busqueda OR descripcion LIKE :busqueda)";
        }
        if (!empty($filtros['estado']) && in_array($filtros['estado'], ['activo', 'inactivo', 'eliminado'])) {
            $sql_count .= " AND estado = :estado";
        } else {
            $sql_count .= " AND estado != 'eliminado'";
        }
        
        $resultado_count = $bd->ejecutar($sql_count, $parametros);
        $total = $resultado_count[0]['total'];
        
        // Paginación
        $paginator = new Paginator($total, $registros_por_pagina, $pagina);
        $offset = $paginator->obtener_offset();
        $limit = $paginator->obtener_limit();
        
        // Agregar orden y límite
        $sql .= " ORDER BY nombre ASC LIMIT :offset, :limit";
        $parametros[':offset'] = $offset;
        $parametros[':limit'] = $limit;
        
        // Ejecutar
        $materias = $bd->ejecutar($sql, $parametros);
        
        return [
            'materias' => $materias,
            'total' => $total,
            'paginator' => $paginator
        ];
    }
    
    /**
     * Obtiene una materia por ID
     * 
     * @param int $id_materia ID de la materia
     * 
     * @return array|false Array con datos o false si no existe
     */
    public static function obtener_por_id($id_materia) {
        $bd = ConexionBD::obtener_instancia();
        $sql = "SELECT * FROM materias WHERE id_materia = :id";
        $resultado = $bd->ejecutar($sql, [':id' => $id_materia]);
        return !empty($resultado) ? $resultado[0] : false;
    }
    
    /**
     * Crea una nueva materia
     * 
     * @param array $datos Array con datos ['codigo_materia', 'nombre', 'descripcion', 'creditos', 'horas_teoricas', 'horas_practicas']
     * 
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public static function crear($datos) {
        $errores = [];
        
        // Validar código_materia
        if (es_vacio($datos['codigo_materia'] ?? '')) {
            $errores[] = "El código de materia es obligatorio";
        } elseif (!es_longitud_valida($datos['codigo_materia'], 3, 10)) {
            $errores[] = "El código debe tener entre 3 y 10 caracteres";
        } elseif (!preg_match('/^[A-Z0-9]{3,10}$/', $datos['codigo_materia'])) {
            $errores[] = "El código debe contener solo letras mayúsculas y números";
        } elseif (!self::codigo_es_unico($datos['codigo_materia'])) {
            $errores[] = "Este código de materia ya existe";
        }
        
        // Validar nombre
        if (es_vacio($datos['nombre'] ?? '')) {
            $errores[] = "El nombre de la materia es obligatorio";
        } elseif (!es_longitud_valida($datos['nombre'], 3, 100)) {
            $errores[] = "El nombre debe tener entre 3 y 100 caracteres";
        }
        
        // Validar descripción (opcional pero si se proporciona...)
        if (!empty($datos['descripcion']) && !es_longitud_valida($datos['descripcion'], 0, 500)) {
            $errores[] = "La descripción no debe exceder 500 caracteres";
        }
        
        // Validar créditos
        $creditos = (int)($datos['creditos'] ?? 0);
        if ($creditos < 1 || $creditos > 4) {
            $errores[] = "Los créditos deben estar entre 1 y 4";
        }
        
        // Validar horas teóricas
        $horas_teoricas = (int)($datos['horas_teoricas'] ?? 0);
        if ($horas_teoricas < 0 || $horas_teoricas > 99) {
            $errores[] = "Las horas teóricas deben ser un número entre 0 y 99";
        }
        
        // Validar horas prácticas
        $horas_practicas = (int)($datos['horas_practicas'] ?? 0);
        if ($horas_practicas < 0 || $horas_practicas > 99) {
            $errores[] = "Las horas prácticas deben ser un número entre 0 y 99";
        }
        
        if (!empty($errores)) {
            return ['exito' => false, 'mensaje' => implode(', ', $errores), 'id' => null];
        }
        
        // Crear materia
        $bd = ConexionBD::obtener_instancia();
        $sql = "INSERT INTO materias (codigo_materia, nombre, descripcion, creditos, 
                horas_teoricas, horas_practicas, estado, created_at, updated_at) 
                VALUES (:codigo, :nombre, :descripcion, :creditos, :horas_teo, :horas_prac, 'activo', NOW(), NOW())";
        
        $parametros = [
            ':codigo' => $datos['codigo_materia'],
            ':nombre' => $datos['nombre'],
            ':descripcion' => $datos['descripcion'] ?? '',
            ':creditos' => $creditos,
            ':horas_teo' => $horas_teoricas,
            ':horas_prac' => $horas_practicas
        ];
        
        try {
            $bd->ejecutar($sql, $parametros);
            $id_materia = $bd->obtener_ultimo_id();
            
            // Registrar auditoría
            registrar_auditoria('materias', $id_materia, 'crear', 
                "Materia creada: {$datos['codigo_materia']} - {$datos['nombre']}", 
                $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Materia creada exitosamente', 'id' => $id_materia];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al crear la materia: ' . $e->getMessage(), 'id' => null];
        }
    }
    
    /**
     * Actualiza una materia existente
     * 
     * @param int $id_materia ID de la materia
     * @param array $datos Array con datos a actualizar
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function actualizar($id_materia, $datos) {
        $errores = [];
        
        // Verificar que la materia existe
        if (!self::obtener_por_id($id_materia)) {
            return ['exito' => false, 'mensaje' => 'La materia no existe'];
        }
        
        // Validaciones
        if (!empty($datos['codigo_materia'])) {
            if (!es_longitud_valida($datos['codigo_materia'], 3, 10)) {
                $errores[] = "El código debe tener entre 3 y 10 caracteres";
            } elseif (!preg_match('/^[A-Z0-9]{3,10}$/', $datos['codigo_materia'])) {
                $errores[] = "El código debe contener solo letras mayúsculas y números";
            } elseif (!self::codigo_es_unico($datos['codigo_materia'], $id_materia)) {
                $errores[] = "Este código de materia ya existe";
            }
        }
        
        if (!empty($datos['nombre']) && !es_longitud_valida($datos['nombre'], 3, 100)) {
            $errores[] = "El nombre debe tener entre 3 y 100 caracteres";
        }
        
        if (!empty($datos['descripcion']) && !es_longitud_valida($datos['descripcion'], 0, 500)) {
            $errores[] = "La descripción no debe exceder 500 caracteres";
        }
        
        if (!empty($datos['creditos'])) {
            $creditos = (int)$datos['creditos'];
            if ($creditos < 1 || $creditos > 4) {
                $errores[] = "Los créditos deben estar entre 1 y 4";
            }
        }
        
        if (!empty($datos['horas_teoricas'])) {
            $horas_teo = (int)$datos['horas_teoricas'];
            if ($horas_teo < 0 || $horas_teo > 99) {
                $errores[] = "Las horas teóricas deben ser un número entre 0 y 99";
            }
        }
        
        if (!empty($datos['horas_practicas'])) {
            $horas_prac = (int)$datos['horas_practicas'];
            if ($horas_prac < 0 || $horas_prac > 99) {
                $errores[] = "Las horas prácticas deben ser un número entre 0 y 99";
            }
        }
        
        if (!empty($errores)) {
            return ['exito' => false, 'mensaje' => implode(', ', $errores)];
        }
        
        // Actualizar solo campos no vacíos
        $campos = [];
        $parametros = [':id' => $id_materia];
        
        if (!empty($datos['codigo_materia'])) {
            $campos[] = "codigo_materia = :codigo";
            $parametros[':codigo'] = $datos['codigo_materia'];
        }
        
        if (!empty($datos['nombre'])) {
            $campos[] = "nombre = :nombre";
            $parametros[':nombre'] = $datos['nombre'];
        }
        
        if (isset($datos['descripcion'])) {
            $campos[] = "descripcion = :descripcion";
            $parametros[':descripcion'] = $datos['descripcion'];
        }
        
        if (!empty($datos['creditos'])) {
            $campos[] = "creditos = :creditos";
            $parametros[':creditos'] = (int)$datos['creditos'];
        }
        
        if (!empty($datos['horas_teoricas'])) {
            $campos[] = "horas_teoricas = :horas_teo";
            $parametros[':horas_teo'] = (int)$datos['horas_teoricas'];
        }
        
        if (!empty($datos['horas_practicas'])) {
            $campos[] = "horas_practicas = :horas_prac";
            $parametros[':horas_prac'] = (int)$datos['horas_practicas'];
        }
        
        if (empty($campos)) {
            return ['exito' => false, 'mensaje' => 'No hay datos para actualizar'];
        }
        
        $campos[] = "updated_at = NOW()";
        $sql = "UPDATE materias SET " . implode(', ', $campos) . " WHERE id_materia = :id";
        
        try {
            $bd = ConexionBD::obtener_instancia();
            $bd->ejecutar($sql, $parametros);
            
            registrar_auditoria('materias', $id_materia, 'actualizar', 
                "Materia actualizada con campos: " . implode(', ', array_keys($datos)), 
                $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Materia actualizada exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al actualizar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cambia el estado de una materia
     * 
     * @param int $id_materia ID de la materia
     * @param string $estado Nuevo estado (activo, inactivo)
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function cambiar_estado($id_materia, $estado) {
        if (!in_array($estado, ['activo', 'inactivo'])) {
            return ['exito' => false, 'mensaje' => 'Estado inválido'];
        }
        
        if (!self::obtener_por_id($id_materia)) {
            return ['exito' => false, 'mensaje' => 'La materia no existe'];
        }
        
        $bd = ConexionBD::obtener_instancia();
        $sql = "UPDATE materias SET estado = :estado, updated_at = NOW() WHERE id_materia = :id";
        
        try {
            $bd->ejecutar($sql, [':estado' => $estado, ':id' => $id_materia]);
            
            registrar_auditoria('materias', $id_materia, 'cambiar_estado', 
                "Estado cambiado a: {$estado}", $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Estado actualizado exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al cambiar estado'];
        }
    }
    
    /**
     * Elimina una materia (soft delete)
     * 
     * @param int $id_materia ID de la materia
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function eliminar($id_materia) {
        if (!self::obtener_por_id($id_materia)) {
            return ['exito' => false, 'mensaje' => 'La materia no existe'];
        }
        
        $bd = ConexionBD::obtener_instancia();
        $sql = "UPDATE materias SET estado = 'eliminado', updated_at = NOW() WHERE id_materia = :id";
        
        try {
            $bd->ejecutar($sql, [':id' => $id_materia]);
            
            registrar_auditoria('materias', $id_materia, 'eliminar', 
                'Materia eliminada (soft delete)', $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Materia eliminada exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al eliminar la materia'];
        }
    }
    
    /**
     * Obtiene estadísticas de materias
     * 
     * @return array Estadísticas
     */
    public static function obtener_estadisticas() {
        $bd = ConexionBD::obtener_instancia();
        
        $total = $bd->ejecutar("SELECT COUNT(*) as total FROM materias WHERE estado != 'eliminado'");
        $activas = $bd->ejecutar("SELECT COUNT(*) as total FROM materias WHERE estado = 'activo'");
        $inactivas = $bd->ejecutar("SELECT COUNT(*) as total FROM materias WHERE estado = 'inactivo'");
        
        return [
            'total' => $total[0]['total'],
            'activas' => $activas[0]['total'],
            'inactivas' => $inactivas[0]['total']
        ];
    }
    
    /**
     * Valida si un código de materia es único
     * 
     * @param string $codigo Código de materia
     * @param int $id_materia ID a excluir (para edición)
     * 
     * @return bool True si es único
     */
    private static function codigo_es_unico($codigo, $id_materia = null) {
        $bd = ConexionBD::obtener_instancia();
        $sql = "SELECT COUNT(*) as total FROM materias WHERE codigo_materia = :codigo AND estado != 'eliminado'";
        $parametros = [':codigo' => $codigo];
        
        if ($id_materia) {
            $sql .= " AND id_materia != :id";
            $parametros[':id'] = $id_materia;
        }
        
        $resultado = $bd->ejecutar($sql, $parametros);
        return $resultado[0]['total'] == 0;
    }
    
    /**
     * Exporta materias a CSV
     * 
     * @param array $filtros Filtros a aplicar
     * 
     * @return string CSV string
     */
    public static function exportar_csv($filtros = []) {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $materias = $resultado['materias'];
        
        $csv = "Código,Nombre,Descripción,Créditos,Horas Teóricas,Horas Prácticas,Estado,Creado\n";
        
        foreach ($materias as $materia) {
            $csv .= sprintf(
                '"%s","%s","%s","%d","%d","%d","%s","%s"' . "\n",
                $materia['codigo_materia'],
                $materia['nombre'],
                $materia['descripcion'],
                $materia['creditos'],
                $materia['horas_teoricas'],
                $materia['horas_practicas'],
                $materia['estado'],
                formatear_fecha($materia['created_at'])
            );
        }
        
        return $csv;
    }
}
?>
