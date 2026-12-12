<?php
/**
 * ============================================================================
 * FUNCIONES AUXILIARES (HELPERS)
 * ============================================================================
 * Archivo: includes/helpers.php
 * Descripción: Funciones auxiliares reutilizables
 * Uso: require_once 'includes/helpers.php';
 * ============================================================================
 */

/**
 * Escapa HTML para prevenir XSS
 * @param string $texto Texto a escapar
 * @return string Texto escapado
 */
function escapar($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Formatea fecha de BD a formato legible
 * @param string $fecha Fecha en formato YYYY-MM-DD o YYYY-MM-DD HH:MM:SS
 * @param string $formato Formato deseado (default: d/m/Y H:i)
 * @return string Fecha formateada
 */
function formatear_fecha($fecha, $formato = 'd/m/Y H:i') {
    if (empty($fecha) || $fecha === '0000-00-00 00:00:00') {
        return '—';
    }
    
    try {
        $d = new DateTime($fecha);
        return $d->format($formato);
    } catch (Exception $e) {
        return $fecha;
    }
}

/**
 * Formatea solo la fecha (sin hora)
 * @param string $fecha Fecha a formatear
 * @return string Fecha en formato d/m/Y
 */
function formatear_fecha_corta($fecha) {
    return formatear_fecha($fecha, 'd/m/Y');
}

/**
 * Obtiene diferencia de tiempo en texto
 * @param string $fecha Fecha a comparar
 * @return string Texto de diferencia (ej: "hace 2 horas")
 */
function tiempo_transcurrido($fecha) {
    try {
        $fecha_obj = new DateTime($fecha);
        $ahora = new DateTime();
        $diferencia = $ahora->diff($fecha_obj);
        
        if ($diferencia->days >= 365) {
            return 'hace ' . floor($diferencia->days / 365) . ' año(s)';
        } elseif ($diferencia->days >= 30) {
            return 'hace ' . floor($diferencia->days / 30) . ' mes(es)';
        } elseif ($diferencia->days > 0) {
            return 'hace ' . $diferencia->days . ' día(s)';
        } elseif ($diferencia->h > 0) {
            return 'hace ' . $diferencia->h . ' hora(s)';
        } elseif ($diferencia->i > 0) {
            return 'hace ' . $diferencia->i . ' minuto(s)';
        } else {
            return 'hace unos segundos';
        }
    } catch (Exception $e) {
        return $fecha;
    }
}

/**
 * Obtiene clase CSS para estado
 * @param string $estado Estado (activo, inactivo, suspendido)
 * @return string Clase Bootstrap (bg-success, bg-danger, etc)
 */
function clase_estado($estado) {
    $clases = array(
        'activo' => 'bg-success text-white',
        'inactivo' => 'bg-secondary text-white',
        'suspendido' => 'bg-warning text-dark',
        'borrador' => 'bg-info text-white',
        'publicada' => 'bg-success text-white',
        'rechazada' => 'bg-danger text-white'
    );
    
    return isset($clases[$estado]) ? $clases[$estado] : 'bg-light text-dark';
}

/**
 * Obtiene icono para rol
 * @param string $rol Rol (admin, docente, alumno)
 * @return string Icono HTML
 */
function icono_rol($rol) {
    $iconos = array(
        'admin' => '<i class="fas fa-user-shield" style="color: #dc3545;"></i>',
        'docente' => '<i class="fas fa-chalkboard-user" style="color: #007bff;"></i>',
        'alumno' => '<i class="fas fa-user-graduate" style="color: #28a745;"></i>'
    );
    
    return isset($iconos[$rol]) ? $iconos[$rol] : '<i class="fas fa-user"></i>';
}

/**
 * Obtiene nombre legible del rol
 * @param string $rol Rol (admin, docente, alumno)
 * @return string Nombre del rol en español
 */
function nombre_rol($rol) {
    $nombres = array(
        'admin' => 'Administrador',
        'docente' => 'Docente',
        'alumno' => 'Estudiante'
    );
    
    return isset($nombres[$rol]) ? $nombres[$rol] : $rol;
}

/**
 * Genera un badge HTML con estado
 * @param string $estado Estado
 * @return string Badge HTML
 */
function badge_estado($estado) {
    return '<span class="badge ' . clase_estado($estado) . '">' . ucfirst($estado) . '</span>';
}

/**
 * Obtiene URL con parámetros de página
 * @param int $pagina Número de página
 * @param string $url_base URL base (default: $_SERVER['PHP_SELF'])
 * @param array $parametros_extra Parámetros adicionales a mantener
 * @return string URL completa
 */
function url_pagina($pagina, $url_base = null, $parametros_extra = array()) {
    if ($url_base === null) {
        $url_base = $_SERVER['PHP_SELF'];
    }
    
    $parametros = array_merge($parametros_extra, array('pagina' => $pagina));
    return $url_base . '?' . http_build_query($parametros);
}

/**
 * Obtiene número de página actual
 * @param int $default Página por defecto (default: 1)
 * @return int Página actual
 */
function obtener_pagina_actual($default = 1) {
    $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : $default;
    return $pagina < 1 ? $default : $pagina;
}

/**
 * Genera CSRF token
 * @return string Token CSRF
 */
function generar_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica CSRF token
 * @param string $token Token a verificar
 * @return bool True si es válido
 */
function verificar_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Obtiene campo CSRF como HTML
 * @return string Input HTML oculto con token
 */
function campo_csrf() {
    $token = generar_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Redirige con mensaje de flash
 * @param string $url URL de redirección
 * @param string $mensaje Mensaje a mostrar
 * @param string $tipo Tipo de mensaje (success, error, warning, info)
 */
function redirigir_con_mensaje($url, $mensaje, $tipo = 'info') {
    $_SESSION['flash'] = array(
        'mensaje' => $mensaje,
        'tipo' => $tipo
    );
    header("Location: $url");
    exit();
}

/**
 * Obtiene mensaje flash si existe
 * @return array Array con 'mensaje' y 'tipo' o null
 */
function obtener_mensaje_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Obtiene HTML de alerta con mensaje flash
 * @return string HTML de alerta o string vacío
 */
function mostrar_mensaje_flash() {
    $flash = obtener_mensaje_flash();
    if ($flash) {
        $clase_alerta = 'alert-' . $flash['tipo'];
        return <<<HTML
        <div class="alert $clase_alerta alert-dismissible fade show" role="alert">
            {$flash['mensaje']}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        HTML;
    }
    return '';
}

/**
 * Formatea número para mostrar
 * @param mixed $numero Número a formatear
 * @param int $decimales Decimales (default: 2)
 * @return string Número formateado
 */
function formatear_numero($numero, $decimales = 2) {
    return number_format((float)$numero, $decimales, '.', ',');
}

/**
 * Formatea dinero/moneda
 * @param mixed $cantidad Cantidad a formatear
 * @param string $moneda Símbolo de moneda (default: $)
 * @return string Cantidad formateada
 */
function formatear_dinero($cantidad, $moneda = '$') {
    return $moneda . ' ' . formatear_numero($cantidad, 2);
}

/**
 * Genera slug a partir de texto
 * @param string $texto Texto a convertir en slug
 * @return string Slug generado
 */
function generar_slug($texto) {
    $texto = strtolower(trim($texto));
    $texto = iconv('UTF-8', 'ASCII//TRANSLIT', $texto);
    $texto = preg_replace('/[^a-z0-9_-]/', '', $texto);
    $texto = preg_replace('/_+/', '-', $texto);
    return trim($texto, '-');
}

/**
 * Trunca texto a longitud determinada
 * @param string $texto Texto a truncar
 * @param int $longitud Longitud máxima
 * @param string $sufijo Sufijo al truncar (default: ...)
 * @return string Texto truncado
 */
function truncar_texto($texto, $longitud = 50, $sufijo = '...') {
    if (strlen($texto) <= $longitud) {
        return $texto;
    }
    return substr($texto, 0, $longitud) . $sufijo;
}

/**
 * Obtiene iniciales de nombre
 * @param string $nombre Nombre completo
 * @return string Iniciales (máximo 2)
 */
function obtener_iniciales($nombre) {
    $partes = explode(' ', trim($nombre));
    $iniciales = '';
    
    foreach (array_slice($partes, 0, 2) as $parte) {
        $iniciales .= strtoupper(substr($parte, 0, 1));
    }
    
    return $iniciales;
}

/**
 * Registra evento en auditoría
 * @param string $tabla Tabla afectada
 * @param int $id_registro ID del registro
 * @param string $accion Acción realizada (INSERT, UPDATE, DELETE)
 * @param string $detalles Detalles del cambio (JSON)
 * @param int $id_usuario ID del usuario que realiza acción
 * @return bool True si se registra exitosamente
 */
function registrar_auditoria($tabla, $id_registro, $accion, $detalles, $id_usuario) {
    try {
        $sql = "INSERT INTO auditoria (tabla, id_registro, accion, detalles, id_usuario, fecha)
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $params = array(
            $tabla,
            $id_registro,
            $accion,
            $detalles,
            $id_usuario
        );
        
        ConexionBD::ejecutar($sql, $params);
        return true;
    } catch (Exception $e) {
        error_log("Error en auditoría: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene dirección IP del cliente
 * @return string IP del cliente
 */
function obtener_ip_cliente() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    return filter_var(trim($ip), FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Obtiene nombre del navegador/dispositivo
 * @return string Descripción del navegador
 */
function obtener_user_agent() {
    $ua = $_SERVER['HTTP_USER_AGENT'];
    return substr($ua, 0, 100);
}

/**
 * Crea directorio si no existe
 * @param string $ruta Ruta del directorio
 * @return bool True si existe o se crea
 */
function crear_directorio($ruta) {
    if (!is_dir($ruta)) {
        return @mkdir($ruta, 0755, true);
    }
    return true;
}

/**
 * Genera nombre de archivo único
 * @param string $nombre Nombre original
 * @param string $extension Extensión (incluye punto)
 * @return string Nombre único
 */
function nombre_archivo_unico($nombre, $extension = '') {
    $nombre = generar_slug($nombre);
    $timestamp = time();
    $random = substr(md5(rand()), 0, 8);
    return $nombre . '_' . $timestamp . '_' . $random . $extension;
}

?>
