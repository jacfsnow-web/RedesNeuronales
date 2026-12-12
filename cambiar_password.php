<?php
/**
 * ============================================================================
 * CAMBIAR CONTRASEÑA
 * ============================================================================
 * Archivo: cambiar_password.php
 * Descripcion: Cambio de contraseña para cualquier usuario autenticado
 * Acceso: Cualquier rol autenticado
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/validadores.php';

$rol = $_SESSION['rol'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verificar_csrf_token($token)) {
        redirigir_con_mensaje('cambiar_password.php', 'Token de seguridad invalido', 'danger');
    }

    $id_usuario = $_SESSION['id_usuario'];
    $password_actual = $_POST['password_actual'] ?? '';
    $password_nueva = $_POST['password_nueva'] ?? '';
    $password_confirmar = $_POST['password_confirmar'] ?? '';

    $errores = [];
    if (es_vacio($password_actual)) $errores[] = 'La contraseña actual es requerida';
    if (es_vacio($password_nueva)) $errores[] = 'La nueva contraseña es requerida';
    if ($password_nueva !== $password_confirmar) $errores[] = 'Las contraseñas no coinciden';
    if (!contraseña_es_fuerte($password_nueva)) $errores[] = 'La nueva contraseña no es lo suficientemente fuerte';

    if (!empty($errores)) {
        redirigir_con_mensaje('cambiar_password.php', implode('. ', $errores), 'danger');
    }

    // Verificar contraseña actual
    $sql = "SELECT password FROM usuarios WHERE id_usuario = ?";
    $hash = ConexionBD::obtener_valor($sql, [$id_usuario]);

    if (!$hash || !password_verify($password_actual, $hash)) {
        redirigir_con_mensaje('cambiar_password.php', 'La contraseña actual es incorrecta', 'danger');
    }

    // Actualizar
    $nuevo_hash = password_hash($password_nueva, PASSWORD_BCRYPT);
    $sql = "UPDATE usuarios SET password = ? WHERE id_usuario = ?";
    ConexionBD::ejecutar($sql, [$nuevo_hash, $id_usuario]);

    registrar_auditoria('usuarios', $id_usuario, 'cambiar_password', '', $id_usuario);

    redirigir_con_mensaje('perfil.php', 'Contraseña actualizada correctamente', 'success');
}

$titulo_pagina = 'Cambiar Contraseña';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo ($rol === 'administrador') ? 'admin/dashboard.php' : (($rol === 'docente') ? 'docente/dashboard.php' : 'alumno/dashboard.php'); ?>">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="perfil.php">Mi Perfil</a></li>
            <li class="breadcrumb-item active">Cambiar Contraseña</li>
        </ol>
    </nav>

    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-6 mx-auto">
            <div class="card">
                <div class="card-header"><strong><i class="fas fa-key"></i> Cambiar Contraseña</strong></div>
                <div class="card-body">
                    <form method="POST" action="cambiar_password.php">
                        <?php echo campo_csrf(); ?>
                        <div class="mb-3">
                            <label class="form-label">Contraseña Actual</label>
                            <input type="password" name="password_actual" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña</label>
                            <input type="password" name="password_nueva" class="form-control" required>
                            <div class="form-text">Minimo 8 caracteres, mayuscula, minuscula, numero y caracter especial.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmar Nueva Contraseña</label>
                            <input type="password" name="password_confirmar" class="form-control" required>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Actualizar Contraseña</button>
                            <a href="perfil.php" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
