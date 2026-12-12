<?php
/**
 * ============================================================================
 * EDITAR CALIFICACION (ADMIN)
 * ============================================================================
 * Archivo: admin/calificaciones/editar.php
 * Descripcion: Formulario para editar una calificacion existente.
 * Acceso: Solo administradores
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/CalificacionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Obtener ID
$id_calificacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$calificacion = CalificacionesController::obtener_por_id($id_calificacion);

if (!$calificacion) {
    redirigir_con_mensaje('lista.php', 'La calificacion no existe', 'danger');
}

$errores = [];

// Campos editables (precargar de POST o de BD)
$datos = [
    'id_calificacion' => $id_calificacion,
    'calificacion' => $_POST['calificacion'] ?? $calificacion['calificacion'] ?? '',
    'descripcion_evaluacion' => $_POST['descripcion_evaluacion'] ?? $calificacion['descripcion_evaluacion'] ?? '',
    'fecha_evaluacion' => $_POST['fecha_evaluacion'] ?? $calificacion['fecha_evaluacion'] ?? '',
    'observaciones' => $_POST['observaciones'] ?? $calificacion['observaciones'] ?? '',
    'estado' => $_POST['estado'] ?? $calificacion['estado'] ?? 'borrador'
];

// Procesar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    // Validaciones
    if (!isset($datos['calificacion']) || !CalificacionesController::validar_calificacion($datos['calificacion'])) {
        $errores[] = 'La calificacion debe ser un numero entre 0.00 y 100.00';
    }
    if (!in_array($datos['estado'], ['borrador', 'publicada', 'editada'])) {
        $errores[] = 'El estado no es valido';
    }
    if (!empty($datos['fecha_evaluacion']) && !es_fecha_valida($datos['fecha_evaluacion'])) {
        $errores[] = 'La fecha de evaluacion no es valida';
    }

    // Actualizar
    if (empty($errores)) {
        $datos_actualizar = [
            'id_calificacion' => $id_calificacion,
            'calificacion' => $datos['calificacion'],
            'descripcion_evaluacion' => $datos['descripcion_evaluacion'],
            'fecha_evaluacion' => $datos['fecha_evaluacion'],
            'observaciones' => $datos['observaciones'],
            'estado' => $datos['estado']
        ];

        $resultado = CalificacionesController::actualizar($datos_actualizar, null, true);

        if ($resultado['exito']) {
            redirigir_con_mensaje('lista.php', 'Calificacion actualizada correctamente', 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }
}

require_once '../../includes/header.php';
?>

<style>
    .admin-navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .admin-accent { color: #667eea; }
    .admin-bg { background-color: #f8f9fa; }
    .admin-sidebar { background: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
</style>

<div class="container-fluid py-4 admin-bg">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Calificaciones</a></li>
            <li class="breadcrumb-item active">Editar Calificacion #<?php echo (int)$id_calificacion; ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Editar Calificacion</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong><i class="fas fa-exclamation-circle"></i> Errores:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($errores as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" id="formEditarCalificacion" data-validate="true">
                        <?php echo campo_csrf(); ?>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alumno</label>
                                <input type="text" class="form-control" disabled
                                    value="<?php echo escapar($calificacion['alumno_apellido'] . ', ' . $calificacion['alumno_nombre'] . ' (' . $calificacion['numero_matricula'] . ')'); ?>">
                                <small class="form-text text-muted">No se puede cambiar el alumno</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Grupo</label>
                                <input type="text" class="form-control" disabled
                                    value="<?php echo escapar($calificacion['codigo_grupo'] . ' - ' . $calificacion['nombre_grupo'] . ' | ' . $calificacion['nombre_materia']); ?>">
                                <small class="form-text text-muted">No se puede cambiar el grupo</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Docente</label>
                                <input type="text" class="form-control" disabled
                                    value="<?php echo escapar($calificacion['docente_apellido'] . ', ' . $calificacion['docente_nombre'] . ' (' . $calificacion['numero_empleado'] . ')'); ?>">
                                <small class="form-text text-muted">No se puede cambiar el docente</small>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Unidad</label>
                                <input type="text" class="form-control" disabled value="<?php echo (int)$calificacion['unidad']; ?>">
                                <small class="form-text text-muted">No se puede cambiar la unidad</small>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="estado" class="form-label">Estado <span class="text-danger">*</span></label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="borrador" <?php echo $datos['estado'] === 'borrador' ? 'selected' : ''; ?>>Borrador</option>
                                    <option value="publicada" <?php echo $datos['estado'] === 'publicada' ? 'selected' : ''; ?>>Publicada</option>
                                    <option value="editada" <?php echo $datos['estado'] === 'editada' ? 'selected' : ''; ?>>Editada</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="calificacion" class="form-label">Calificacion <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="calificacion" name="calificacion" value="<?php echo escapar($datos['calificacion']); ?>" step="0.01" min="0" max="100" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="fecha_evaluacion" class="form-label">Fecha de Evaluacion</label>
                                <input type="date" class="form-control" id="fecha_evaluacion" name="fecha_evaluacion" value="<?php echo escapar($datos['fecha_evaluacion']); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="descripcion_evaluacion" class="form-label">Descripcion</label>
                                <input type="text" class="form-control" id="descripcion_evaluacion" name="descripcion_evaluacion" value="<?php echo escapar($datos['descripcion_evaluacion']); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3"><?php echo escapar($datos['observaciones']); ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                            <a href="ver.php?id=<?php echo (int)$id_calificacion; ?>" class="btn btn-info">
                                <i class="fas fa-eye"></i> Ver Detalles
                            </a>
                            <a href="lista.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times-circle"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Lateral -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle"></i> Datos de la Calificacion</h5>
                </div>
                <div class="card-body small">
                    <p><strong>ID:</strong> <?php echo (int)$calificacion['id_calificacion']; ?></p>
                    <p><strong>Alumno:</strong> <?php echo escapar($calificacion['alumno_nombre'] . ' ' . $calificacion['alumno_apellido']); ?></p>
                    <p><strong>Materia:</strong> <?php echo escapar($calificacion['nombre_materia']); ?></p>
                    <p><strong>Grupo:</strong> <?php echo escapar($calificacion['codigo_grupo'] . ' - ' . $calificacion['nombre_grupo']); ?></p>
                    <p><strong>Docente:</strong> <?php echo escapar($calificacion['docente_nombre'] . ' ' . $calificacion['docente_apellido']); ?></p>
                    <p><strong>Unidad:</strong> <?php echo (int)$calificacion['unidad']; ?></p>
                    <p><strong>Estado actual:</strong>
                        <?php if ($calificacion['estado'] === 'borrador'): ?>
                            <span class="badge bg-warning text-dark">Borrador</span>
                        <?php elseif ($calificacion['estado'] === 'publicada'): ?>
                            <span class="badge bg-success">Publicada</span>
                        <?php elseif ($calificacion['estado'] === 'editada'): ?>
                            <span class="badge bg-info text-dark">Editada</span>
                        <?php endif; ?>
                    </p>
                    <p><strong>Creado:</strong> <?php echo formatear_fecha($calificacion['fecha_creacion']); ?></p>
                    <p><strong>Actualizado:</strong> <?php echo formatear_fecha($calificacion['fecha_actualizacion']); ?></p>
                    <?php if (!empty($calificacion['fecha_publicacion'])): ?>
                        <p><strong>Publicado:</strong> <?php echo formatear_fecha($calificacion['fecha_publicacion']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
