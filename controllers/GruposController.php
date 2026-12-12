<?php
/**
 * GruposController.php
 * 
 * Controlador para la gestión de grupos
 * Métodos estáticos para operaciones CRUD
 * 
 * @package Sistema de Calificaciones
 * @subpackage Controllers
 */

class GruposController {
    
    /**
     * Obtiene lista de grupos con paginación y filtros
     * 
     * @param int $pagina Número de página actual
     * @param int $registros_por_pagina Registros por página (default 10)
     * @param array $filtros Array con filtros opcionales ['busqueda', 'id_materia', 'id_docente', 'estado']
     * 
     * @return array ['grupos' => array, 'total' => int, 'paginator' => Paginator]
     */
    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10, $filtros = []) {
        $bd = ConexionBD::obtener_instancia();
        
        $pagina = max(1, (int)$pagina);
        
        $sql = "SELECT g.id_grupo, g.codigo_grupo, g.nombre, g.id_materia, m.nombre as materia_nombre,
                g.id_docente, u.nombre as docente_nombre, g.año, g.semestre, g.aula, 
                g.horario_inicio, g.horario_fin, g.estado, g.created_at 
                FROM grupos g
                LEFT JOIN materias m ON g.id_materia = m.id_materia
                LEFT JOIN usuarios u ON g.id_docente = u.id_usuario
                WHERE 1=1";
        
        $parametros = [];
        
        // Filtro de búsqueda
        if (!empty($filtros['busqueda'])) {
            $busqueda = '%' . $filtros['busqueda'] . '%';
            $sql .= " AND (g.codigo_grupo LIKE :busqueda OR g.nombre LIKE :busqueda OR g.aula LIKE :busqueda)";
            $parametros[':busqueda'] = $busqueda;
        }
        
        // Filtro por materia
        if (!empty($filtros['id_materia'])) {
            $sql .= " AND g.id_materia = :id_materia";
            $parametros[':id_materia'] = (int)$filtros['id_materia'];
        }
        
        // Filtro por docente
        if (!empty($filtros['id_docente'])) {
            $sql .= " AND g.id_docente = :id_docente";
            $parametros[':id_docente'] = (int)$filtros['id_docente'];
        }
        
        // Filtro de estado
        if (!empty($filtros['estado']) && in_array($filtros['estado'], ['activo', 'inactivo', 'eliminado'])) {
            $sql .= " AND g.estado = :estado";
            $parametros[':estado'] = $filtros['estado'];
        } else {
            $sql .= " AND g.estado != 'eliminado'";
        }
        
        // Contar total
        $sql_count = "SELECT COUNT(*) as total FROM grupos g WHERE 1=1";
        if (!empty($filtros['busqueda'])) {
            $sql_count .= " AND (g.codigo_grupo LIKE :busqueda OR g.nombre LIKE :busqueda OR g.aula LIKE :busqueda)";
        }
        if (!empty($filtros['id_materia'])) {
            $sql_count .= " AND g.id_materia = :id_materia";
        }
        if (!empty($filtros['id_docente'])) {
            $sql_count .= " AND g.id_docente = :id_docente";
        }
        if (!empty($filtros['estado']) && in_array($filtros['estado'], ['activo', 'inactivo', 'eliminado'])) {
            $sql_count .= " AND g.estado = :estado";
        } else {
            $sql_count .= " AND g.estado != 'eliminado'";
        }
        
        $resultado_count = $bd->ejecutar($sql_count, $parametros);
        $total = $resultado_count[0]['total'];
        
        // Paginación
        $paginator = new Paginator($total, $registros_por_pagina, $pagina);
        $offset = $paginator->obtener_offset();
        $limit = $paginator->obtener_limit();
        
        $sql .= " ORDER BY g.año DESC, g.semestre DESC, g.nombre ASC LIMIT :offset, :limit";
        $parametros[':offset'] = $offset;
        $parametros[':limit'] = $limit;
        
        $grupos = $bd->ejecutar($sql, $parametros);
        
        return [
            'grupos' => $grupos,
            'total' => $total,
            'paginator' => $paginator
        ];
    }
    
    /**
     * Obtiene un grupo por ID
     * 
     * @param int $id_grupo ID del grupo
     * 
     * @return array|false Array con datos o false si no existe
     */
    public static function obtener_por_id($id_grupo) {
        $bd = ConexionBD::obtener_instancia();
        $sql = "SELECT g.*, m.nombre as materia_nombre, u.nombre as docente_nombre 
                FROM grupos g
                LEFT JOIN materias m ON g.id_materia = m.id_materia
                LEFT JOIN usuarios u ON g.id_docente = u.id_usuario
                WHERE g.id_grupo = :id";
        
        $resultado = $bd->ejecutar($sql, [':id' => $id_grupo]);
        return !empty($resultado) ? $resultado[0] : false;
    }
    
    /**
     * Crea un nuevo grupo
     * 
     * @param array $datos Array con datos del grupo
     * 
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public static function crear($datos) {
        $errores = [];
        
        // Validar código_grupo
        if (es_vacio($datos['codigo_grupo'] ?? '')) {
            $errores[] = "El código de grupo es obligatorio";
        } elseif (!es_longitud_valida($datos['codigo_grupo'], 3, 20)) {
            $errores[] = "El código debe tener entre 3 y 20 caracteres";
        } elseif (!self::codigo_es_unico($datos['codigo_grupo'])) {
            $errores[] = "Este código de grupo ya existe";
        }
        
        // Validar nombre
        if (es_vacio($datos['nombre'] ?? '')) {
            $errores[] = "El nombre del grupo es obligatorio";
        } elseif (!es_longitud_valida($datos['nombre'], 3, 100)) {
            $errores[] = "El nombre debe tener entre 3 y 100 caracteres";
        }
        
        // Validar id_materia
        if (empty($datos['id_materia'])) {
            $errores[] = "La materia es obligatoria";
        } else {
            $bd = ConexionBD::obtener_instancia();
            $materia = $bd->ejecutar("SELECT id_materia FROM materias WHERE id_materia = :id", 
                [':id' => $datos['id_materia']]);
            if (empty($materia)) {
                $errores[] = "La materia seleccionada no existe";
            }
        }
        
        // Validar id_docente (opcional)
        if (!empty($datos['id_docente'])) {
            $bd = ConexionBD::obtener_instancia();
            $docente = $bd->ejecutar("SELECT id_usuario FROM usuarios WHERE id_usuario = :id AND rol = 'docente'", 
                [':id' => $datos['id_docente']]);
            if (empty($docente)) {
                $errores[] = "El docente seleccionado no existe";
            }
        }
        
        // Validar año
        $año = (int)($datos['año'] ?? date('Y'));
        if ($año < 2000 || $año > 2100) {
            $errores[] = "El año debe estar entre 2000 y 2100";
        }
        
        // Validar semestre
        if (empty($datos['semestre']) || !in_array($datos['semestre'], ['1', '2', 1, 2])) {
            $errores[] = "El semestre debe ser 1 o 2";
        }
        
        // Validar aula (opcional)
        if (!empty($datos['aula']) && !es_longitud_valida($datos['aula'], 2, 10)) {
            $errores[] = "El aula debe tener entre 2 y 10 caracteres";
        }
        
        // Validar horarios (opcionales)
        if (!empty($datos['horario_inicio'])) {
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $datos['horario_inicio'])) {
                $errores[] = "El horario de inicio es inválido (formato HH:MM)";
            }
        }
        
        if (!empty($datos['horario_fin'])) {
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $datos['horario_fin'])) {
                $errores[] = "El horario de fin es inválido (formato HH:MM)";
            }
        }
        
        if (!empty($errores)) {
            return ['exito' => false, 'mensaje' => implode(', ', $errores), 'id' => null];
        }
        
        // Crear grupo
        $bd = ConexionBD::obtener_instancia();
        $sql = "INSERT INTO grupos (codigo_grupo, nombre, id_materia, id_docente, año, semestre, 
                aula, horario_inicio, horario_fin, estado, created_at, updated_at) 
                VALUES (:codigo, :nombre, :id_materia, :id_docente, :año, :semestre, 
                :aula, :horario_inicio, :horario_fin, 'activo', NOW(), NOW())";
        
        $parametros = [
            ':codigo' => $datos['codigo_grupo'],
            ':nombre' => $datos['nombre'],
            ':id_materia' => $datos['id_materia'],
            ':id_docente' => $datos['id_docente'] ?? null,
            ':año' => $año,
            ':semestre' => $datos['semestre'],
            ':aula' => $datos['aula'] ?? null,
            ':horario_inicio' => $datos['horario_inicio'] ?? null,
            ':horario_fin' => $datos['horario_fin'] ?? null
        ];
        
        try {
            $bd->ejecutar($sql, $parametros);
            $id_grupo = $bd->obtener_ultimo_id();
            
            registrar_auditoria('grupos', $id_grupo, 'crear', 
                "Grupo creado: {$datos['codigo_grupo']} - {$datos['nombre']}", 
                $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Grupo creado exitosamente', 'id' => $id_grupo];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al crear el grupo', 'id' => null];
        }
    }
    
    /**
     * Actualiza un grupo
     * 
     * @param int $id_grupo ID del grupo
     * @param array $datos Array con datos a actualizar
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function actualizar($id_grupo, $datos) {
        $errores = [];
        
        if (!self::obtener_por_id($id_grupo)) {
            return ['exito' => false, 'mensaje' => 'El grupo no existe'];
        }
        
        // Validaciones
        if (!empty($datos['codigo_grupo'])) {
            if (!es_longitud_valida($datos['codigo_grupo'], 3, 20)) {
                $errores[] = "El código debe tener entre 3 y 20 caracteres";
            } elseif (!self::codigo_es_unico($datos['codigo_grupo'], $id_grupo)) {
                $errores[] = "Este código de grupo ya existe";
            }
        }
        
        if (!empty($datos['nombre']) && !es_longitud_valida($datos['nombre'], 3, 100)) {
            $errores[] = "El nombre debe tener entre 3 y 100 caracteres";
        }
        
        if (!empty($datos['id_materia'])) {
            $bd = ConexionBD::obtener_instancia();
            $materia = $bd->ejecutar("SELECT id_materia FROM materias WHERE id_materia = :id", 
                [':id' => $datos['id_materia']]);
            if (empty($materia)) {
                $errores[] = "La materia seleccionada no existe";
            }
        }
        
        if (!empty($datos['id_docente'])) {
            $bd = ConexionBD::obtener_instancia();
            $docente = $bd->ejecutar("SELECT id_usuario FROM usuarios WHERE id_usuario = :id AND rol = 'docente'", 
                [':id' => $datos['id_docente']]);
            if (empty($docente)) {
                $errores[] = "El docente seleccionado no existe";
            }
        }
        
        if (!empty($datos['año'])) {
            $año = (int)$datos['año'];
            if ($año < 2000 || $año > 2100) {
                $errores[] = "El año debe estar entre 2000 y 2100";
            }
        }
        
        if (!empty($datos['semestre']) && !in_array($datos['semestre'], ['1', '2', 1, 2])) {
            $errores[] = "El semestre debe ser 1 o 2";
        }
        
        if (!empty($datos['aula']) && !es_longitud_valida($datos['aula'], 2, 10)) {
            $errores[] = "El aula debe tener entre 2 y 10 caracteres";
        }
        
        if (!empty($datos['horario_inicio'])) {
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $datos['horario_inicio'])) {
                $errores[] = "El horario de inicio es inválido";
            }
        }
        
        if (!empty($datos['horario_fin'])) {
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $datos['horario_fin'])) {
                $errores[] = "El horario de fin es inválido";
            }
        }
        
        if (!empty($errores)) {
            return ['exito' => false, 'mensaje' => implode(', ', $errores)];
        }
        
        $campos = [];
        $parametros = [':id' => $id_grupo];
        
        if (!empty($datos['codigo_grupo'])) {
            $campos[] = "codigo_grupo = :codigo";
            $parametros[':codigo'] = $datos['codigo_grupo'];
        }
        
        if (!empty($datos['nombre'])) {
            $campos[] = "nombre = :nombre";
            $parametros[':nombre'] = $datos['nombre'];
        }
        
        if (!empty($datos['id_materia'])) {
            $campos[] = "id_materia = :id_materia";
            $parametros[':id_materia'] = $datos['id_materia'];
        }
        
        if (!empty($datos['id_docente']) || isset($datos['id_docente']) && $datos['id_docente'] === null) {
            $campos[] = "id_docente = :id_docente";
            $parametros[':id_docente'] = $datos['id_docente'] ?? null;
        }
        
        if (!empty($datos['año'])) {
            $campos[] = "año = :año";
            $parametros[':año'] = (int)$datos['año'];
        }
        
        if (!empty($datos['semestre'])) {
            $campos[] = "semestre = :semestre";
            $parametros[':semestre'] = $datos['semestre'];
        }
        
        if (isset($datos['aula'])) {
            $campos[] = "aula = :aula";
            $parametros[':aula'] = $datos['aula'] ?? null;
        }
        
        if (isset($datos['horario_inicio'])) {
            $campos[] = "horario_inicio = :horario_inicio";
            $parametros[':horario_inicio'] = $datos['horario_inicio'] ?? null;
        }
        
        if (isset($datos['horario_fin'])) {
            $campos[] = "horario_fin = :horario_fin";
            $parametros[':horario_fin'] = $datos['horario_fin'] ?? null;
        }
        
        if (empty($campos)) {
            return ['exito' => false, 'mensaje' => 'No hay datos para actualizar'];
        }
        
        $campos[] = "updated_at = NOW()";
        $sql = "UPDATE grupos SET " . implode(', ', $campos) . " WHERE id_grupo = :id";
        
        try {
            $bd = ConexionBD::obtener_instancia();
            $bd->ejecutar($sql, $parametros);
            
            registrar_auditoria('grupos', $id_grupo, 'actualizar', 
                "Grupo actualizado con campos: " . implode(', ', array_keys($datos)), 
                $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Grupo actualizado exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al actualizar'];
        }
    }
    
    /**
     * Cambia el estado de un grupo
     * 
     * @param int $id_grupo ID del grupo
     * @param string $estado Nuevo estado
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function cambiar_estado($id_grupo, $estado) {
        if (!in_array($estado, ['activo', 'inactivo'])) {
            return ['exito' => false, 'mensaje' => 'Estado inválido'];
        }
        
        if (!self::obtener_por_id($id_grupo)) {
            return ['exito' => false, 'mensaje' => 'El grupo no existe'];
        }
        
        $bd = ConexionBD::obtener_instancia();
        $sql = "UPDATE grupos SET estado = :estado, updated_at = NOW() WHERE id_grupo = :id";
        
        try {
            $bd->ejecutar($sql, [':estado' => $estado, ':id' => $id_grupo]);
            
            registrar_auditoria('grupos', $id_grupo, 'cambiar_estado', 
                "Estado cambiado a: {$estado}", $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Estado actualizado exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al cambiar estado'];
        }
    }
    
    /**
     * Elimina un grupo
     * 
     * @param int $id_grupo ID del grupo
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function eliminar($id_grupo) {
        if (!self::obtener_por_id($id_grupo)) {
            return ['exito' => false, 'mensaje' => 'El grupo no existe'];
        }
        
        $bd = ConexionBD::obtener_instancia();
        $sql = "UPDATE grupos SET estado = 'eliminado', updated_at = NOW() WHERE id_grupo = :id";
        
        try {
            $bd->ejecutar($sql, [':id' => $id_grupo]);
            
            registrar_auditoria('grupos', $id_grupo, 'eliminar', 
                'Grupo eliminado (soft delete)', $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Grupo eliminado exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al eliminar el grupo'];
        }
    }
    
    /**
     * Obtiene estadísticas de grupos
     * 
     * @return array Estadísticas
     */
    public static function obtener_estadisticas() {
        $bd = ConexionBD::obtener_instancia();
        
        $total = $bd->ejecutar("SELECT COUNT(*) as total FROM grupos WHERE estado != 'eliminado'");
        $activos = $bd->ejecutar("SELECT COUNT(*) as total FROM grupos WHERE estado = 'activo'");
        $inactivos = $bd->ejecutar("SELECT COUNT(*) as total FROM grupos WHERE estado = 'inactivo'");
        
        return [
            'total' => $total[0]['total'],
            'activos' => $activos[0]['total'],
            'inactivos' => $inactivos[0]['total']
        ];
    }
    
    /**
     * Obtiene alumnos de un grupo
     * 
     * @param int $id_grupo ID del grupo
     * 
     * @return array Lista de alumnos
     */
    public static function obtener_alumnos($id_grupo) {
        $bd = ConexionBD::obtener_instancia();
        $sql = "SELECT a.id_alumno, a.id_usuario, u.nombre, u.email, u.usuario, ga.fecha_inscripcion
                FROM grupo_alumnos ga
                INNER JOIN alumnos a ON ga.id_alumno = a.id_alumno
                INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
                WHERE ga.id_grupo = :id_grupo
                ORDER BY u.nombre ASC";
        
        return $bd->ejecutar($sql, [':id_grupo' => $id_grupo]);
    }
    
    /**
     * Agrega un alumno a un grupo
     * 
     * @param int $id_grupo ID del grupo
     * @param int $id_alumno ID del alumno
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function agregar_alumno($id_grupo, $id_alumno) {
        if (!self::obtener_por_id($id_grupo)) {
            return ['exito' => false, 'mensaje' => 'El grupo no existe'];
        }
        
        $bd = ConexionBD::obtener_instancia();
        
        // Verificar si alumno existe
        $alumno = $bd->ejecutar("SELECT id_alumno FROM alumnos WHERE id_alumno = :id", 
            [':id' => $id_alumno]);
        if (empty($alumno)) {
            return ['exito' => false, 'mensaje' => 'El alumno no existe'];
        }
        
        // Verificar si ya está inscrito
        $inscrito = $bd->ejecutar(
            "SELECT id_grupo FROM grupo_alumnos WHERE id_grupo = :id_grupo AND id_alumno = :id_alumno",
            [':id_grupo' => $id_grupo, ':id_alumno' => $id_alumno]
        );
        
        if (!empty($inscrito)) {
            return ['exito' => false, 'mensaje' => 'El alumno ya está inscrito en este grupo'];
        }
        
        $sql = "INSERT INTO grupo_alumnos (id_grupo, id_alumno, fecha_inscripcion) 
                VALUES (:id_grupo, :id_alumno, NOW())";
        
        try {
            $bd->ejecutar($sql, [':id_grupo' => $id_grupo, ':id_alumno' => $id_alumno]);
            
            registrar_auditoria('grupo_alumnos', $id_grupo, 'agregar_alumno', 
                "Alumno {$id_alumno} agregado al grupo", $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Alumno agregado exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al agregar alumno'];
        }
    }
    
    /**
     * Remueve un alumno de un grupo
     * 
     * @param int $id_grupo ID del grupo
     * @param int $id_alumno ID del alumno
     * 
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public static function remover_alumno($id_grupo, $id_alumno) {
        $bd = ConexionBD::obtener_instancia();
        $sql = "DELETE FROM grupo_alumnos WHERE id_grupo = :id_grupo AND id_alumno = :id_alumno";
        
        try {
            $bd->ejecutar($sql, [':id_grupo' => $id_grupo, ':id_alumno' => $id_alumno]);
            
            registrar_auditoria('grupo_alumnos', $id_grupo, 'remover_alumno', 
                "Alumno {$id_alumno} removido del grupo", $_SESSION['id_usuario']);
            
            return ['exito' => true, 'mensaje' => 'Alumno removido exitosamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al remover alumno'];
        }
    }
    
    /**
     * Valida si un código de grupo es único
     * 
     * @param string $codigo Código de grupo
     * @param int $id_grupo ID a excluir
     * 
     * @return bool True si es único
     */
    private static function codigo_es_unico($codigo, $id_grupo = null) {
        $bd = ConexionBD::obtener_instancia();
        $sql = "SELECT COUNT(*) as total FROM grupos WHERE codigo_grupo = :codigo AND estado != 'eliminado'";
        $parametros = [':codigo' => $codigo];
        
        if ($id_grupo) {
            $sql .= " AND id_grupo != :id";
            $parametros[':id'] = $id_grupo;
        }
        
        $resultado = $bd->ejecutar($sql, $parametros);
        return $resultado[0]['total'] == 0;
    }
    
    /**
     * Exporta grupos a CSV
     * 
     * @param array $filtros Filtros a aplicar
     * 
     * @return string CSV string
     */
    public static function exportar_csv($filtros = []) {
        $resultado = self::obtener_lista(1, 10000, $filtros);
        $grupos = $resultado['grupos'];
        
        $csv = "Código,Nombre,Materia,Docente,Año,Semestre,Aula,Inicio,Fin,Estado,Creado\n";
        
        foreach ($grupos as $grupo) {
            $csv .= sprintf(
                '"%s","%s","%s","%s","%d","%d","%s","%s","%s","%s","%s"' . "\n",
                $grupo['codigo_grupo'],
                $grupo['nombre'],
                $grupo['materia_nombre'] ?? 'N/A',
                $grupo['docente_nombre'] ?? 'Sin asignar',
                $grupo['año'],
                $grupo['semestre'],
                $grupo['aula'] ?? '',
                $grupo['horario_inicio'] ?? '',
                $grupo['horario_fin'] ?? '',
                $grupo['estado'],
                formatear_fecha($grupo['created_at'])
            );
        }
        
        return $csv;
    }
}
?>
