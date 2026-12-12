<?php
/**
 * ============================================================================
 * VALIDADORES
 * ============================================================================
 * Archivo: includes/validadores.php
 * Descripción: Funciones de validación para formularios
 * Uso: require_once 'includes/validadores.php';
 * ============================================================================
 */

/**
 * Valida que un valor no esté vacío
 * @param mixed $valor Valor a validar
 * @return bool True si está vacío
 */
function es_vacio($valor) {
    return empty(trim($valor));
}

/**
 * Valida email
 * @param string $email Email a validar
 * @return bool True si es válido
 */
function es_email_valido($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valida que email sea único en BD
 * @param string $email Email a verificar
 * @param int $id_usuario ID del usuario actual (para edición)
 * @return bool True si es único
 */
function email_es_unico($email, $id_usuario = null) {
    $sql = "SELECT COUNT(*) FROM usuarios WHERE email = ?";
    $params = array($email);
    
    if ($id_usuario) {
        $sql .= " AND id_usuario != ?";
        $params[] = $id_usuario;
    }
    
    $count = ConexionBD::obtener_valor($sql, $params);
    return $count == 0;
}

/**
 * Valida que usuario sea único en BD
 * @param string $usuario Nombre de usuario
 * @param int $id_usuario ID del usuario actual (para edición)
 * @return bool True si es único
 */
function usuario_es_unico($usuario, $id_usuario = null) {
    $sql = "SELECT COUNT(*) FROM usuarios WHERE usuario = ?";
    $params = array($usuario);
    
    if ($id_usuario) {
        $sql .= " AND id_usuario != ?";
        $params[] = $id_usuario;
    }
    
    $count = ConexionBD::obtener_valor($sql, $params);
    return $count == 0;
}

/**
 * Valida longitud mínima de contraseña
 * @param string $contraseña Contraseña a validar
 * @param int $minimo Longitud mínima (default: 8)
 * @return bool True si cumple
 */
function contraseña_es_fuerte($contraseña, $minimo = 8) {
    if (strlen($contraseña) < $minimo) {
        return false;
    }
    
    // Debe contener mayúscula, minúscula, número y carácter especial
    $tiene_mayuscula = preg_match('/[A-Z]/', $contraseña);
    $tiene_minuscula = preg_match('/[a-z]/', $contraseña);
    $tiene_numero = preg_match('/[0-9]/', $contraseña);
    $tiene_especial = preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $contraseña);
    
    return $tiene_mayuscula && $tiene_minuscula && $tiene_numero && $tiene_especial;
}

/**
 * Valida longitud de campo
 * @param string $valor Valor a validar
 * @param int $minimo Longitud mínima
 * @param int $maximo Longitud máxima
 * @return bool True si está dentro del rango
 */
function es_longitud_valida($valor, $minimo, $maximo) {
    $length = strlen(trim($valor));
    return $length >= $minimo && $length <= $maximo;
}

/**
 * Valida que sea número
 * @param mixed $valor Valor a validar
 * @return bool True si es número
 */
function es_numero($valor) {
    return is_numeric($valor) && (int)$valor > 0;
}

/**
 * Valida que sea teléfono
 * @param string $telefono Teléfono a validar
 * @return bool True si es válido
 */
function es_telefono_valido($telefono) {
    // Formato: +1 (555) 555-5555 o variantes
    return preg_match('/^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/', $telefono);
}

/**
 * Valida que código de materia sea único
 * @param string $codigo Código de materia
 * @param int $id_materia ID de materia (para edición)
 * @return bool True si es único
 */
function codigo_materia_es_unico($codigo, $id_materia = null) {
    $sql = "SELECT COUNT(*) FROM materias WHERE codigo = ?";
    $params = array($codigo);
    
    if ($id_materia) {
        $sql .= " AND id_materia != ?";
        $params[] = $id_materia;
    }
    
    $count = ConexionBD::obtener_valor($sql, $params);
    return $count == 0;
}

/**
 * Valida fecha en formato YYYY-MM-DD
 * @param string $fecha Fecha a validar
 * @return bool True si es válida
 */
function es_fecha_valida($fecha) {
    $d = \DateTime::createFromFormat('Y-m-d', $fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}

/**
 * Valida rol válido
 * @param string $rol Rol a validar
 * @return bool True si es válido
 */
function es_rol_valido($rol) {
    $roles_validos = array('admin', 'docente', 'alumno');
    return in_array($rol, $roles_validos);
}

/**
 * Valida estado válido
 * @param string $estado Estado a validar
 * @return bool True si es válido
 */
function es_estado_valido($estado) {
    $estados_validos = array('activo', 'inactivo', 'suspendido');
    return in_array($estado, $estados_validos);
}

/**
 * Obtiene el mensaje de error de validación
 * @param string $campo Nombre del campo
 * @param string $tipo Tipo de error (requerido, email, unico, etc)
 * @return string Mensaje de error
 */
function obtener_error($campo, $tipo = 'requerido') {
    $errores = array(
        'requerido' => "El campo '$campo' es requerido",
        'email' => "El campo '$campo' debe ser un email válido",
        'unico' => "El valor en '$campo' ya existe",
        'longitud' => "El campo '$campo' tiene longitud inválida",
        'numero' => "El campo '$campo' debe ser un número válido",
        'fuerte' => "La contraseña debe tener al menos 8 caracteres, mayúscula, minúscula, número y carácter especial",
        'coincide' => "Las contraseñas no coinciden",
        'telefono' => "El teléfono '$campo' no es válido",
        'fecha' => "La fecha '$campo' no es válida (formato: YYYY-MM-DD)",
        'rol' => "El rol '$campo' no es válido",
        'estado' => "El estado '$campo' no es válido",
    );
    
    return isset($errores[$tipo]) ? $errores[$tipo] : "Error en validación de '$campo'";
}

/**
 * Valida un formulario según reglas
 * @param array $datos Datos del formulario
 * @param array $reglas Reglas de validación
 * @return array Array con errores (vacío si no hay errores)
 * 
 * Ejemplo de reglas:
 * $reglas = array(
 *     'nombre' => array('requerido', 'longitud:2,100'),
 *     'email' => array('requerido', 'email', 'unico'),
 *     'contraseña' => array('requerido', 'fuerte')
 * );
 */
function validar_formulario($datos, $reglas) {
    $errores = array();
    
    foreach ($reglas as $campo => $reglas_campo) {
        $valor = isset($datos[$campo]) ? $datos[$campo] : '';
        
        foreach ($reglas_campo as $regla) {
            // Separar regla de parámetros (ej: 'longitud:2,100')
            $partes = explode(':', $regla);
            $tipo_regla = $partes[0];
            $parametros = isset($partes[1]) ? explode(',', $partes[1]) : array();
            
            switch ($tipo_regla) {
                case 'requerido':
                    if (es_vacio($valor)) {
                        $errores[$campo] = obtener_error($campo, 'requerido');
                    }
                    break;
                    
                case 'email':
                    if (!es_vacio($valor) && !es_email_valido($valor)) {
                        $errores[$campo] = obtener_error($campo, 'email');
                    }
                    break;
                    
                case 'unico':
                    if (!es_vacio($valor) && !email_es_unico($valor)) {
                        $errores[$campo] = obtener_error($campo, 'unico');
                    }
                    break;
                    
                case 'longitud':
                    if (!es_vacio($valor) && !es_longitud_valida($valor, (int)$parametros[0], (int)$parametros[1])) {
                        $errores[$campo] = obtener_error($campo, 'longitud');
                    }
                    break;
                    
                case 'numero':
                    if (!es_vacio($valor) && !es_numero($valor)) {
                        $errores[$campo] = obtener_error($campo, 'numero');
                    }
                    break;
                    
                case 'fuerte':
                    if (!es_vacio($valor) && !contraseña_es_fuerte($valor)) {
                        $errores[$campo] = obtener_error($campo, 'fuerte');
                    }
                    break;
                    
                case 'fecha':
                    if (!es_vacio($valor) && !es_fecha_valida($valor)) {
                        $errores[$campo] = obtener_error($campo, 'fecha');
                    }
                    break;
            }
        }
    }
    
    return $errores;
}

?>
