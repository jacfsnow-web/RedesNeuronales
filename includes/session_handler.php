<?php
/**
 * ============================================================================
 * MANEJO DE SESIONES Y AUTENTICACIÓN
 * ============================================================================
 * Archivo: includes/session_handler.php
 * Descripción: Funciones para gestionar sesiones y autenticación
 * Seguridad: Validación de sesión, cierre seguro
 * ============================================================================
 */

// ============================================================================
// INICIAR SESIÓN (Llamar al principio de cada página protegida)
// ============================================================================

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================================
// CONSTANTES DE SESIÓN
// ============================================================================

define('SESSION_TIMEOUT', 1800); // Timeout de 30 minutos
define('ROLES_PERMITIDOS', array('administrador', 'docente', 'alumno'));

// ============================================================================
// FUNCIÓN: Verificar si usuario está autenticado
// ============================================================================

/**
 * Verificar si el usuario ha iniciado sesión
 * 
 * @return bool True si está autenticado, false en caso contrario
 */
function esta_autenticado() {
    return isset($_SESSION['id_usuario']) && 
           isset($_SESSION['usuario']) && 
           isset($_SESSION['rol']);
}

// ============================================================================
// FUNCIÓN: Obtener información de usuario autenticado
// ============================================================================

/**
 * Obtener ID del usuario autenticado
 * 
 * @return int|null ID del usuario, o null si no está autenticado
 */
function obtener_id_usuario() {
    return esta_autenticado() ? $_SESSION['id_usuario'] : null;
}

/**
 * Obtener nombre de usuario autenticado
 * 
 * @return string|null Nombre de usuario, o null
 */
function obtener_usuario() {
    return esta_autenticado() ? $_SESSION['usuario'] : null;
}

/**
 * Obtener rol del usuario autenticado
 * 
 * @return string|null Rol (administrador, docente, alumno), o null
 */
function obtener_rol() {
    return esta_autenticado() ? $_SESSION['rol'] : null;
}

/**
 * Obtener nombre completo del usuario autenticado
 * 
 * @return string|null Nombre completo, o null
 */
function obtener_nombre_usuario() {
    return isset($_SESSION['nombre']) ? $_SESSION['nombre'] : null;
}

// ============================================================================
// FUNCIÓN: Verificar rol del usuario
// ============================================================================

/**
 * Verificar si el usuario tiene un rol específico
 * 
 * @param string $rol Rol a verificar (administrador, docente, alumno)
 * @return bool True si tiene el rol, false en caso contrario
 */
function tiene_rol($rol) {
    return esta_autenticado() && obtener_rol() === $rol;
}

/**
 * Verificar si el usuario es administrador
 * 
 * @return bool True si es administrador
 */
function es_administrador() {
    return tiene_rol('administrador');
}

/**
 * Verificar si el usuario es docente
 * 
 * @return bool True si es docente
 */
function es_docente() {
    return tiene_rol('docente');
}

/**
 * Verificar si el usuario es alumno
 * 
 * @return bool True si es alumno
 */
function es_alumno() {
    return tiene_rol('alumno');
}

/**
 * Verificar si el usuario tiene alguno de los roles permitidos
 * 
 * @param array $roles Array de roles permitidos
 * @return bool True si tiene alguno de los roles
 */
function tiene_alguno_de_los_roles($roles) {
    if (!esta_autenticado()) {
        return false;
    }
    return in_array(obtener_rol(), $roles);
}

// ============================================================================
// FUNCIÓN: Crear sesión de usuario
// ============================================================================

/**
 * Crear sesión después de autenticación exitosa
 * 
 * @param int $id_usuario ID del usuario
 * @param string $usuario Nombre de usuario
 * @param string $nombre Nombre completo
 * @param string $rol Rol del usuario
 * @return void
 */
function crear_sesion($id_usuario, $usuario, $nombre, $rol) {
    // Asignar datos a sesión
    $_SESSION['id_usuario'] = $id_usuario;
    $_SESSION['usuario'] = $usuario;
    $_SESSION['nombre'] = $nombre;
    $_SESSION['rol'] = $rol;
    
    // Timestamp de inicio de sesión
    $_SESSION['inicio_sesion'] = time();
    
    // Token de seguridad (CSRF prevention)
    $_SESSION['token'] = bin2hex(random_bytes(32));
    
    // Regenerar ID de sesión después de login (seguridad)
    session_regenerate_id(true);
}

// ============================================================================
// FUNCIÓN: Destruir sesión
// ============================================================================

/**
 * Cerrar sesión de manera segura
 * 
 * @return void
 */
function cerrar_sesion() {
    // Limpiar todas las variables de sesión
    $_SESSION = array();
    
    // Obtener parámetros de la cookie de sesión
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    // Destruir sesión
    session_destroy();
}

// ============================================================================
// FUNCIÓN: Verificar timeout de sesión
// ============================================================================

/**
 * Verificar si la sesión ha expirado por timeout
 * 
 * @return bool True si ha expirado
 */
function sesion_ha_expirado() {
    if (!esta_autenticado()) {
        return true;
    }
    
    // Verificar si ha pasado el tiempo de timeout
    if (time() - $_SESSION['inicio_sesion'] > SESSION_TIMEOUT) {
        cerrar_sesion();
        return true;
    }
    
    // Actualizar timestamp de actividad
    $_SESSION['inicio_sesion'] = time();
    
    return false;
}

// ============================================================================
// FUNCIÓN: Requerir autenticación
// ============================================================================

/**
 * Requerir que el usuario esté autenticado
 * Si no está autenticado, redirigir a login
 * 
 * @return void
 */
function requerir_autenticacion() {
    if (!esta_autenticado() || sesion_ha_expirado()) {
        header('Location: /calificaciones/login.php?error=sesion_expirada');
        exit();
    }
}

/**
 * Requerir rol específico
 * Si no tiene el rol, redirigir a acceso denegado
 * 
 * @param string $rol Rol requerido
 * @return void
 */
function requerir_rol($rol) {
    requerir_autenticacion();
    
    if (!tiene_rol($rol)) {
        header('Location: /calificaciones/acceso_denegado.php');
        exit();
    }
}

/**
 * Requerir uno de varios roles
 * 
 * @param array $roles Array de roles permitidos
 * @return void
 */
function requerir_uno_de_los_roles($roles) {
    requerir_autenticacion();
    
    if (!tiene_alguno_de_los_roles($roles)) {
        header('Location: /calificaciones/acceso_denegado.php');
        exit();
    }
}

// ============================================================================
// FUNCIÓN: Generar token CSRF
// ============================================================================

/**
 * Generar token CSRF para formularios
 * 
 * @return string Token CSRF
 */
function generar_token_csrf() {
    if (!isset($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token'];
}

/**
 * Verificar token CSRF
 * 
 * @param string $token Token a verificar
 * @return bool True si es válido
 */
function verificar_token_csrf($token) {
    return isset($_SESSION['token']) && hash_equals($_SESSION['token'], $token);
}

// ============================================================================
// FUNCIÓN: Obtener información detallada del usuario
// ============================================================================

/**
 * Obtener datos completos del usuario autenticado desde BD
 * 
 * @return array|null Datos del usuario o null si no está autenticado
 */
function obtener_datos_usuario_autenticado() {
    if (!esta_autenticado()) {
        return null;
    }
    
    require_once __DIR__ . '/../config/conexion.php';
    
    $id_usuario = obtener_id_usuario();
    $sql = "SELECT * FROM usuarios WHERE id_usuario = ?";
    
    return ConexionBD::obtener_fila($sql, array($id_usuario));
}

// ============================================================================
// FUNCIÓN: Registrar actividad de usuario
// ============================================================================

/**
 * Registrar actividad del usuario (para auditoría)
 * 
 * @param string $accion Acción realizada
 * @param string $detalles Detalles adicionales
 * @return void
 */
function registrar_actividad($accion, $detalles = '') {
    // Esta función puede extenderse para crear tabla de auditoría
    // Por ahora, simplemente se documenta la estructura
    
    // Ejemplo:
    // $id_usuario = obtener_id_usuario();
    // $ip = $_SERVER['REMOTE_ADDR'];
    // $timestamp = date('Y-m-d H:i:s');
    // // Insertar en tabla auditoria
}

// ============================================================================
// FUNCIÓN: Redirigir según rol después de login
// ============================================================================

/**
 * Redirigir a la página principal según rol del usuario
 * 
 * @return void
 */
function redirigir_por_rol() {
    $rol = obtener_rol();
    
    switch ($rol) {
        case 'administrador':
            header('Location: /calificaciones/admin/dashboard.php');
            break;
        case 'docente':
            header('Location: /calificaciones/docente/dashboard.php');
            break;
        case 'alumno':
            header('Location: /calificaciones/alumno/dashboard.php');
            break;
        default:
            header('Location: /calificaciones/login.php?error=rol_invalido');
    }
    exit();
}

?>
