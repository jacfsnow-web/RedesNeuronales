<?php
/**
 * ============================================================================
 * EDITAR CALIFICACION - DOCENTE
 * ============================================================================
 * Archivo: docente/editar_calificacion.php
 * Descripcion: Formulario para editar una calificacion existente
 * Acceso: Solo docente (propietario, estado borrador o editada)
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once '../config/conexion.php';
require_once '../controllers/CalificacionesController.php';
require_once '../includes/helpers.php';
require_once '../includes/validadores.php';

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Docente';

$sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
$id_docente = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_docente) {
    header('Location: dashboard.php?error=docente_no_encontrado');
    exit();
}

$id_calificacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$calificacion = CalificacionesController::obtener_por_id($id_calificacion);

if (!$calificacion || (int)$calificacion['id_docente'] !== (int)$id_docente) {
    redirigir_con_mensaje('calificaciones.php', 'Calificacion no encontrada o sin permiso', 'danger');
}

if ($calificacion['estado'] === 'publicada') {
    redirigir_con_mensaje('ver_calificacion.php?id=' . $id_calificacion, 'No se puede editar una calificacion publicada desde aqui. Contacte al administrador.', 'warning');
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad invalido';
    } else {
        $datos = [
            'id_calificacion' => $id_calificacion,
            'calificacion' => $_POST['calificacion'] ?? null,
            'descripcion_evaluacion' => $_POST['descripcion_evaluacion'] ?? null,
            'fecha_evaluacion' => $_POST['fecha_evaluacion'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null,
            'unidad' => isset($_POST['unidad']) ? (int)$_POST['unidad'] : null,
        ];

        $res = CalificacionesController::actualizar($datos, $id_docente, false);
        if ($res['exito']) {
            redirigir_con_mensaje('calificaciones.php', 'Calificacion actualizada correctamente', 'success');
        } else {
            $errores[] = $res['mensaje'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Calificacion - Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
    </style>
</head>
<body class="rol-docente">
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Docente)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    <div class="container-fluid main-content">
        <div class="row">
            <div class="col-lg-3">
                <?php require_once '../includes/menu_docente.php'; ?>
            </div>
            <div class="col-lg-9">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="calificaciones.php">Calificaciones</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Editar Calificacion</li>
                    </ol>
                </nav>

                <?php echo mostrar_mensaje_flash(); ?>

                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errores as $e): ?>
                                <li><?php echo escapar($e); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <h5 class="mb-3 section-title"><i class="fas fa-edit me-2"></i>Editar Calificacion</h5>
                    <form method="POST" action="editar_calificacion.php?id=<?php echo (int)$id_calificacion; ?>">
                        <?php echo campo_csrf(); ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alumno</label>
                                <input type="text" class="form-control" value="<?php echo escapar($calificacion['alumno_apellido'] . ', ' . $calificacion['alumno_nombre']); ?>" disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Grupo</label>
                                <input type="text" class="form-control" value="<?php echo escapar($calificacion['codigo_grupo'] . ' - ' . $calificacion['nombre_grupo']); ?>" disabled>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="unidad" class="form-label">Unidad</label>
                                <input type="number" name="unidad" id="unidad" class="form-control" min="1" max="10" value="<?php echo (int)$calificacion['unidad']; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="calificacion" class="form-label">Calificacion</label>
                                <input type="number" step="0.01" min="0" max="100" name="calificacion" id="calificacion" class="form-control" value="<?php echo escapar($calificacion['calificacion']); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="fecha_evaluacion" class="form-label">Fecha Evaluacion</label>
                                <input type="date" name="fecha_evaluacion" id="fecha_evaluacion" class="form-control" value="<?php echo escapar($calificacion['fecha_evaluacion'] ?? date('Y-m-d')); ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion_evaluacion" class="form-label">Descripcion de Evaluacion</label>
                            <input type="text" name="descripcion_evaluacion" id="descripcion_evaluacion" class="form-control" value="<?php echo escapar($calificacion['descripcion_evaluacion'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea name="observaciones" id="observaciones" class="form-control" rows="3"><?php echo escapar($calificacion['observaciones'] ?? ''); ?></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="calificaciones.php" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
