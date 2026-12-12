<?php
/**
 * ============================================================================
 * CONFIGURACION DEL SISTEMA - ADMIN
 * ============================================================================
 * Archivo: admin/configuracion.php
 * Descripcion: Configuracion basica del sistema
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/helpers.php';

$config_file = __DIR__ . '/../config/configuracion_sistema.php';
$config = obtener_configuracion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verificar_csrf_token($token)) {
        redirigir_con_mensaje('configuracion.php', 'Token de seguridad invalido', 'danger');
    }

    $nueva_config = [
        'nombre_institucion' => trim($_POST['nombre_institucion'] ?? 'Universidad'),
        'umbral_aprobacion' => max(0, min(100, (float)($_POST['umbral_aprobacion'] ?? 60))),
        'escala_maxima' => max(1, (float)($_POST['escala_maxima'] ?? 100)),
        'unidades_por_materia' => max(1, min(20, (int)($_POST['unidades_por_materia'] ?? 10))),
        'notificaciones_activas' => isset($_POST['notificaciones_activas']),
        'permitir_registro_publico' => isset($_POST['permitir_registro_publico']),
    ];

    file_put_contents($config_file, "<?php\nreturn " . var_export($nueva_config, true) . ";\n");

    registrar_auditoria('configuracion', 0, 'actualizar', json_encode($nueva_config), $_SESSION['id_usuario']);
    redirigir_con_mensaje('configuracion.php', 'Configuracion guardada correctamente', 'success');
}

$titulo_pagina = 'Configuracion del Sistema';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Configuracion</li>
        </ol>
    </nav>

    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header"><strong><i class="fas fa-cogs"></i> Configuracion del Sistema</strong></div>
                <div class="card-body">
                    <form method="POST" action="configuracion.php">
                        <?php echo campo_csrf(); ?>
                        <div class="mb-3">
                            <label class="form-label">Nombre de la Institucion</label>
                            <input type="text" name="nombre_institucion" class="form-control" value="<?php echo escapar($config['nombre_institucion'] ?? 'Universidad'); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Umbral de Aprobacion</label>
                                <input type="number" name="umbral_aprobacion" class="form-control" step="0.01" min="0" max="100" value="<?php echo (float)($config['umbral_aprobacion'] ?? 60); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Escala Maxima</label>
                                <input type="number" name="escala_maxima" class="form-control" step="0.01" min="1" value="<?php echo (float)($config['escala_maxima'] ?? 100); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Unidades por Materia</label>
                                <input type="number" name="unidades_por_materia" class="form-control" min="1" max="20" value="<?php echo (int)($config['unidades_por_materia'] ?? 10); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="notificaciones_activas" class="form-check-input" id="notif" <?php echo ($config['notificaciones_activas'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="notif">Activar Notificaciones Automaticas</label>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="permitir_registro_publico" class="form-check-input" id="registro" <?php echo ($config['permitir_registro_publico'] ?? false) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="registro">Permitir Registro Publico</label>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Configuracion</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
