<?php
/**
 * ============================================================================
 * ACCIONES DE USUARIOS
 * ============================================================================
 * Archivo: admin/usuarios/acciones.php
 * Descripción: Backend para procesar acciones de usuarios
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

// Verificar sesión y rol
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/UsuariosController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$accion = isset($_GET['accion']) ? $_GET['accion'] : (isset($_POST['accion']) ? $_POST['accion'] : '');

switch ($accion) {
    
    // ========== ELIMINAR USUARIO ==========
    case 'eliminar':
        $id_usuario = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id_usuario == 0) {
            redirigir_con_mensaje('lista.php', 'Usuario no encontrado', 'danger');
        }
        
        $resultado = UsuariosController::eliminar($id_usuario);
        redirigir_con_mensaje('lista.php', $resultado['mensaje'], $resultado['exito'] ? 'success' : 'danger');
        break;
    
    // ========== CAMBIAR ESTADO ==========
    case 'cambiar_estado':
        $id_usuario = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $estado = isset($_GET['estado']) ? $_GET['estado'] : '';
        
        if ($id_usuario == 0 || !es_estado_valido($estado)) {
            redirigir_con_mensaje('lista.php', 'Parámetros inválidos', 'danger');
        }
        
        $resultado = UsuariosController::cambiar_estado($id_usuario, $estado);
        redirigir_con_mensaje('lista.php', $resultado['mensaje'], $resultado['exito'] ? 'success' : 'danger');
        break;
    
    // ========== CAMBIAR CONTRASEÑA ==========
    case 'cambiar_contraseña':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirigir_con_mensaje('lista.php', 'Método no permitido', 'danger');
        }
        
        if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
            redirigir_con_mensaje('editar.php?id=' . $_POST['id'], 'Token de seguridad inválido', 'danger');
        }
        
        $id_usuario = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $nueva_contraseña = isset($_POST['nueva_contraseña']) ? $_POST['nueva_contraseña'] : '';
        $confirmar = isset($_POST['confirmar_nueva_contraseña']) ? $_POST['confirmar_nueva_contraseña'] : '';
        
        if ($id_usuario == 0) {
            redirigir_con_mensaje('lista.php', 'Usuario no encontrado', 'danger');
        }
        
        if (empty($nueva_contraseña) || empty($confirmar)) {
            redirigir_con_mensaje('editar.php?id=' . $id_usuario, 'Todos los campos son requeridos', 'danger');
        }
        
        if ($nueva_contraseña !== $confirmar) {
            redirigir_con_mensaje('editar.php?id=' . $id_usuario, 'Las contraseñas no coinciden', 'danger');
        }
        
        $resultado = UsuariosController::cambiar_contraseña($id_usuario, $nueva_contraseña);
        redirigir_con_mensaje('editar.php?id=' . $id_usuario, $resultado['mensaje'], 
                              $resultado['exito'] ? 'success' : 'danger');
        break;
    
    // ========== EXPORTAR A CSV ==========
    case 'exportar':
        $filtros = array();
        if (!empty($_GET['buscar'])) {
            $filtros['nombre'] = $_GET['buscar'];
        }
        if (!empty($_GET['rol'])) {
            $filtros['rol'] = $_GET['rol'];
        }
        if (!empty($_GET['estado'])) {
            $filtros['estado'] = $_GET['estado'];
        }
        
        try {
            $csv = UsuariosController::exportar_csv($filtros);
            
            // Headers para descargar
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="usuarios_' . date('Y-m-d_H-i-s') . '.csv"');
            
            // BOM para Excel
            echo "\xEF\xBB\xBF";
            echo $csv;
            
            exit;
        } catch (Exception $e) {
            error_log('Error al exportar usuarios: ' . $e->getMessage());
            redirigir_con_mensaje('lista.php', 'Error al exportar usuarios', 'danger');
        }
        break;
    
    // ========== ACCIÓN NO ENCONTRADA ==========
    default:
        redirigir_con_mensaje('lista.php', 'Acción no válida', 'danger');
        break;
}

?>
