<?php
/**
 * ============================================================================
 * EDITAR INSCRIPCION
 * ============================================================================
 * Archivo: admin/inscripciones/editar.php
 * Descripcion: Formulario para editar estado y fecha de una inscripcion
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/InscripcionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Obtener ID
$id_grupo_alumno = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$inscripcion = InscripcionesController::obtener_por_id($id_grupo_alumno);

if (!$inscripcion) {
    redirigir_con_mensaje('lista.php', 'La inscripcion no existe', 'danger');
}

$errores = [];
$datos = [
    'estado' => $_POST['estado'] ?? $inscripcion['estado'],
    'fecha_inscripcion' => $_POST['fecha_inscripcion'] ?? $inscripcion['fecha_inscripcion']
];

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    // Validar estado
    if (!in_array($datos['estado'], ['inscrito', 'retirado'])) {
        $errores[] = 'El estado no es valido';
    }

    // Validar fecha
    if (!es_fecha_valida($datos['fecha_inscripcion'])) {
        $errores[] = 'La fecha de inscripcion no es valida';
    }

    // Actualizar si no hay errores
    if (empty($errores)) {
        $resultado = InscripcionesController::actualizar($id_grupo_alumno, $datos);

        if ($resultado['exito']) {
            redirigir_con_mensaje('editar.php?id=' . $id_grupo_alumno, $resultado['mensaje'], 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Inscripciones</a></li>
            <li class="breadcrumb-item active">Editar Inscripcion #<?php echo (int)$id_grupo_alumno; ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Editar Inscripcion</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            <strong><i class="fas fa-exclamation-circle"></i> Errores:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($errores as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" data-validate="true" id="formEditarInscripcion">
                        <?php echo campo_csrf(); ?>

                        <div class="mb-3">
                            <label class="form-label">ID de Inscripcion</label>
                            <input type="text" class="form-control" disabled value="<?php echo (int)$inscripcion['id_grupo_alumno']; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alumno</label>
                            <input type="text" class="form-control" disabled value="<?php echo escapar($inscripcion['alumno_apellido'] . ', ' . $inscripcion['alumno_nombre'] . ' (' . $inscripcion['numero_matricula'] . ')'); ?>">
                            <small class="form-text text-muted">No se puede cambiar el alumno</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Grupo</label>
                            <input type="text" class="form-control" disabled value="<?php echo escapar($inscripcion['codigo_grupo'] . ' - ' . $inscripcion['nombre_grupo'] . ' | ' . $inscripcion['nombre_materia']); ?>">
                            <small class="form-text text-muted">No se puede cambiar el grupo</small>
                        </div>

                        <div class="mb-3">
                            <label for="fecha_inscripcion" class="form-label">Fecha de Inscripcion <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha_inscripcion" name="fecha_inscripcion" value="<?php echo escapar($datos['fecha_inscripcion']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado <span class="text-danger">*</span></label>
                            <select class="form-select" id="estado" name="estado" required>
                                <option value="inscrito" <?php echo $datos['estado'] === 'inscrito' ? 'selected' : ''; ?>>Inscrito</option>
                                <option value="retirado" <?php echo $datos['estado'] === 'retirado' ? 'selected' : ''; ?>>Retirado</option>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                            <a href="ver.php?id=<?php echo (int)$id_grupo_alumno; ?>" class="btn btn-info">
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
                    <h5><i class="fas fa-info-circle"></i> Datos de la Inscripcion</h5>
                </div>
                <div class="card-body small">
                    <p><strong>Alumno:</strong> <?php echo escapar($inscripcion['alumno_nombre'] . ' ' . $inscripcion['alumno_apellido']); ?></p>
                    <p><strong>Matricula:</strong> <?php echo escapar($inscripcion['numero_matricula']); ?></p>
                    <p><strong>Grupo:</strong> <?php echo escapar($inscripcion['codigo_grupo'] . ' - ' . $inscripcion['nombre_grupo']); ?></p>
                    <p><strong>Materia:</strong> <?php echo escapar($inscripcion['nombre_materia']); ?></p>
                    <p><strong>Estado actual:</strong>
                        <?php if ($inscripcion['estado'] === 'inscrito'): ?>
                            <span class="badge bg-success text-white">Inscrito</span>
                        <?php else: ?>
                            <span class="badge bg-secondary text-white">Retirado</span>
                        <?php endif; ?>
                    </p>
                    <p><strong>Creado:</strong> <?php echo formatear_fecha($inscripcion['fecha_creacion']); ?></p>
                    <p><strong>Actualizado:</strong> <?php echo formatear_fecha($inscripcion['fecha_actualizacion']); ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bolt"></i> Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="ver.php?id=<?php echo (int)$id_grupo_alumno; ?>" class="btn btn-info btn-sm">
                        <i class="fas fa-eye"></i> Ver Detalles
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo (int)$id_grupo_alumno; ?>&estado=<?php echo $inscripcion['estado'] === 'inscrito' ? 'retirado' : 'inscrito'; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-exchange-alt"></i> <?php echo $inscripcion['estado'] === 'inscrito' ? 'Retirar' : 'Reinscribir'; ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo (int)$id_grupo_alumno; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de eliminar esta inscripcion?');">
                        <i class="fas fa-trash-alt"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
