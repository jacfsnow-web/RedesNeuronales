<?php
/**
 * ============================================================================
 * RECUPERAR CONTRASEÑA
 * ============================================================================
 */

session_start();

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/validadores.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_csrf = $_POST['csrf_token'] ?? '';
    if (!verificar_csrf_token($token_csrf)) {
        redirigir_con_mensaje('recuperar_password.php', 'Token de seguridad invalido', 'danger');
    }

    $email = trim($_POST['email'] ?? '');
    if (es_vacio($email) || !es_email_valido($email)) {
        redirigir_con_mensaje('recuperar_password.php', 'Ingresa un email valido', 'danger');
    }

    // Buscar usuario (sin revelar si existe)
    $sql = "SELECT id_usuario FROM usuarios WHERE email = ? AND estado = 'activo'";
    $id_usuario = ConexionBD::obtener_valor($sql, [$email]);

    if ($id_usuario) {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $sql = "INSERT INTO reset_password_tokens (id_usuario, token, fecha_expiracion) VALUES (?, ?, ?)";
        ConexionBD::ejecutar($sql, [$id_usuario, $hash, $expiracion]);

        $enlace = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['PHP_SELF']) . '/restablecer_password.php?token=' . $token;
        $log = date('Y-m-d H:i:s') . " - Email: $email - Enlace: $enlace\n";
        @file_put_contents(__DIR__ . '/logs/recuperaciones.log', $log, FILE_APPEND);

        // En modo desarrollo, mostrar enlace
        $_SESSION['flash'] = [
            'mensaje' => 'Si el email existe, se han enviado las instrucciones. (Modo desarrollo: revisa el enlace mostrado)',
            'tipo' => 'info',
            'enlace_recuperacion' => $enlace
        ];
        header('Location: recuperar_password.php');
        exit();
    }

    // Mensaje generico para no revelar existencia
    redirigir_con_mensaje('recuperar_password.php', 'Si el email existe en nuestro sistema, se han enviado las instrucciones para restablecer tu contraseña.', 'info');
}

$titulo_pagina = 'Recuperar Contraseña';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Sistema de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-recovery { background: white; border-radius: 16px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 450px; }
        .logo { font-size: 48px; text-align: center; margin-bottom: 10px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-primary:hover { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="card-recovery">
        <div class="logo"><i class="fas fa-lock fa-2x"></i></div>
        <h3 class="text-center mb-3">Recuperar Contraseña</h3>
        <p class="text-muted text-center mb-4">Ingresa tu email registrado y te enviaremos instrucciones.</p>

        <?php
        $flash = obtener_mensaje_flash();
        if ($flash) {
            echo '<div class="alert alert-' . $flash['tipo'] . ' alert-dismissible fade show" role="alert">' . escapar($flash['mensaje']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            if (!empty($flash['enlace_recuperacion'])) {
                echo '<div class="alert alert-warning"><strong>Modo desarrollo:</strong><br><a href="' . escapar($flash['enlace_recuperacion']) . '">' . escapar($flash['enlace_recuperacion']) . '</a></div>';
            }
        }
        ?>

        <form method="POST" action="recuperar_password.php">
            <?php echo campo_csrf(); ?>
            <div class="mb-3">
                <label class="form-label">Correo Electronico</label>
                <input type="email" name="email" class="form-control" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Enviar Instrucciones</button>
        </form>
        <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none">Volver al inicio de sesion</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
