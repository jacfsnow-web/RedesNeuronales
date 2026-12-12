<?php
/**
 * ============================================================================
 * PÁGINA DE LOGOUT
 * ============================================================================
 * Archivo: logout.php
 * Descripción: Cerrar sesión de manera segura
 * Seguridad: Limpiar sesión completamente
 * ============================================================================
 */

// Iniciar sesión
session_start();

// ============================================================================
// CERRAR SESIÓN SEGURA
// ============================================================================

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

// Destruir la sesión
session_destroy();

// ============================================================================
// REDIRIGIR AL LOGIN
// ============================================================================

// Redirigir a página de login con mensaje de éxito
header('Location: login.php?logout=exitoso');
exit();

?>
