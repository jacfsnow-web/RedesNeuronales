<?php
/**
 * ============================================================================
 * RESTABLECER CONTRASEÑA
 * ============================================================================
 */

session_start();

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/validadores.php';

$token = $_GET['token'] ?? '';
if (empty($token) || strlen($token) !== 64) {
    redirigir_con_mensaje('login.php', 'El enlace de recuperacion no es valido', 'danger');
}

$hash = hash('sha256', $token);
$sql = "SELECT t.*, u.id_usuario, u.email FROM reset_password_tokens t
        JOIN usuarios u ON t.id_usuario = u.id_usuario
        WHERE t.token = ? AND t.usado = FALSE AND t.fecha_expiracion > NOW()
        LIMIT 1";
$registro = ConexionBD::obtener_fila($sql, [$hash]);

if (!$registro) {
    redirigir_con_mensaje('login.php', 'El enlace de recuperacion ha expirado o no es valido', 'danger');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_csrf = $_POST['csrf_token'] ?? '';
    if (!verificar_csrf_token($token_csrf)) {
        redirigir_con_mensaje('restablecer_password.php?token=' . urlencode($token), 'Token de seguridad invalido', 'danger');
    }

    $password_nueva = $_POST['password_nueva'] ?? '';
    $password_confirmar = $_POST['password_confirmar'] ?? '';

    $errores = [];
    if ($password_nueva !== $password_confirmar) $errores[] = 'Las contraseñas no coinciden';
    if (!contraseña_es_fuerte($password_nueva)) $errores[] = 'La contraseña no cumple con los requisitos de fortaleza';

    if (!empty($errores)) {
        redirigir_con_mensaje('restablecer_password.php?token=' . urlencode($token), implode('. ', $errores), 'danger');
    }

    $nuevo_hash = password_hash($password_nueva, PASSWORD_BCRYPT);
    $sql = "UPDATE usuarios SET password = ? WHERE id_usuario = ?";
    ConexionBD::ejecutar($sql, [$nuevo_hash, $registro['id_usuario']]);

    $sql = "UPDATE reset_password_tokens SET usado = TRUE WHERE id_token = ?";
    ConexionBD::ejecutar($sql, [$registro['id_token']]);

    registrar_auditoria('usuarios', $registro['id_usuario'], 'restablecer_password', '', $registro['id_usuario']);
    redirigir_con_mensaje('login.php', 'Contraseña restablecida correctamente. Inicia sesion con tu nueva contraseña.', 'success');
}

$titulo_pagina = 'Restablecer Contraseña';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-reset { background: white; border-radius: 16px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 450px; }
        .logo { font-size: 48px; text-align: center; margin-bottom: 10px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-primary:hover { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="card-reset">
        <div class="logo"><i class="fas fa-key fa-2x"></i></div>
        <h3 class="text-center mb-3">Restablecer Contraseña</h3>
        <p class="text-muted text-center mb-4">Ingresa tu nueva contraseña para <strong><?php echo escapar($registro['email']); ?></strong></p>

        <?php echo mostrar_mensaje_flash(); ?>

        <form method="POST" action="restablecer_password.php?token=<?php echo escapar($token); ?>">
            <?php echo campo_csrf(); ?>
            <div class="mb-3">
                <label class="form-label">Nueva Contraseña</label>
                <input type="password" name="password_nueva" class="form-control" required>
                <div class="form-text">Minimo 8 caracteres, mayuscula, minuscula, numero y especial.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirmar Contraseña</label>
                <input type="password" name="password_confirmar" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Guardar Nueva Contraseña</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
