<?php
/**
 * ============================================================================
 * DASHBOARD - PÁGINA PRINCIPAL
 * ============================================================================
 * Archivo: dashboard.php
 * Descripción: Panel principal con redirección por rol
 * Seguridad: Requerir autenticación
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar si está autenticado
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php?error=sesion_expirada');
    exit();
}

// Incluir conexión
require_once __DIR__ . '/config/conexion.php';

// Obtener datos de sesión
$id_usuario = $_SESSION['id_usuario'];
$usuario = $_SESSION['usuario'];
$nombre = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';
$rol = $_SESSION['rol'];

// ============================================================================
// REDIRIGIR SEGÚN ROL
// ============================================================================

// Cada rol tiene su propio dashboard en su carpeta
if ($rol === 'administrador') {
    header('Location: admin/dashboard.php');
    exit();
} elseif ($rol === 'docente') {
    header('Location: docente/dashboard.php');
    exit();
} elseif ($rol === 'alumno') {
    header('Location: alumno/dashboard.php');
    exit();
} else {
    // Rol inválido
    header('Location: logout.php');
    exit();
}

?>
