<?php
/**
 * ============================================================================
 * CREAR INSCRIPCION
 * ============================================================================
 * Archivo: admin/inscripciones/crear.php
 * Descripcion: Formulario para crear una nueva inscripcion de alumno a grupo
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

$errores = [];
$datos = [
    'id_alumno' => $_POST['id_alumno'] ?? '',
    'id_grupo' => $_POST['id_grupo'] ?? '',
    'fecha_inscripcion' => $_POST['fecha_inscripcion'] ?? date('Y-m-d'),
    'estado' => $_POST['estado'] ?? 'inscrito'
];

// Obtener alumnos y grupos disponibles
$alumnos = InscripcionesController::obtener_alumnos_disponibles(0);
$grupos = InscripcionesController::obtener_grupos_disponibles();

// Si se selecciono un grupo, filtrar alumnos disponibles para ese grupo
if (!empty($datos['id_grupo']) && es_numero($datos['id_grupo'])) {
    $alumnos = InscripcionesController::obtener_alumnos_disponibles((int)$datos['id_grupo']);
}

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    // Validaciones basicas
    if (empty($datos['id_alumno']) || !es_numero($datos['id_alumno'])) {
        $errores[] = 'Debe seleccionar un alumno';
    }

    if (empty($datos['id_grupo']) || !es_numero($datos['id_grupo'])) {
        $errores[] = 'Debe seleccionar un grupo';
    }

    if (!es_fecha_valida($datos['fecha_inscripcion'])) {
        $errores[] = 'La fecha de inscripcion no es valida';
    }

    if (!in_array($datos['estado'], ['inscrito', 'retirado'])) {
        $errores[] = 'El estado no es valido';
    }

    // Verificar capacidad si hay grupo seleccionado
    if (empty($errores) && !empty($datos['id_grupo'])) {
        $capacidad_ok = InscripcionesController::verificar_capacidad((int)$datos['id_grupo']);
        if (!$capacidad_ok) {
            $errores[] = 'El grupo seleccionado ha alcanzado su capacidad maxima. No se pueden realizar mas inscripciones.';
        }
    }

    // Crear si no hay errores
    if (empty($errores)) {
        $resultado = InscripcionesController::crear($datos);

        if ($resultado['exito']) {
            mensaje_flash($resultado['mensaje'], 'success');
            header('Location: lista.php');
            exit();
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
            <li class="breadcrumb-item active">Nueva Inscripcion</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <!-- Formulario -->
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-user-plus"></i> Crear Nueva Inscripcion</h4>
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

                    <form method="post" data-validate="true" id="formInscripcion">
                        <?php echo campo_csrf(); ?>

                        <div class="mb-3">
                            <label for="id_alumno" class="form-label">Alumno <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_alumno" name="id_alumno" required>
                                <option value="">-- Seleccione un alumno --</option>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <option value="<?php echo (int)$alumno['id_alumno']; ?>" <?php echo $datos['id_alumno'] == $alumno['id_alumno'] ? 'selected' : ''; ?>>
                                        <?php echo escapar($alumno['apellido'] . ', ' . $alumno['nombre'] . ' (' . $alumno['numero_matricula'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Solo se muestran alumnos activos no inscritos en el grupo seleccionado</small>
                        </div>

                        <div class="mb-3">
                            <label for="id_grupo" class="form-label">Grupo <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_grupo" name="id_grupo" required onchange="this.form.submit()">
                                <option value="">-- Seleccione un grupo --</option>
                                <?php foreach ($grupos as $grupo): ?>
                                    <?php
                                    $inscritos = InscripcionesController::obtener_conteo_inscritos((int)$grupo['id_grupo']);
                                    $capacidad = (!empty($grupo['capacidad']) && (int)$grupo['capacidad'] > 0) ? (int)$grupo['capacidad'] : 30;
                                    $lleno = $inscritos >= $capacidad;
                                    ?>
                                    <option value="<?php echo (int)$grupo['id_grupo']; ?>" <?php echo $datos['id_grupo'] == $grupo['id_grupo'] ? 'selected' : ''; ?> <?php echo $lleno ? 'disabled' : ''; ?>>
                                        <?php echo escapar($grupo['codigo_grupo'] . ' - ' . $grupo['nombre_grupo'] . ' | ' . $grupo['nombre_materia'] . ' (' . $inscritos . '/' . $capacidad . ')'); ?>
                                        <?php echo $lleno ? ' [LLENO]' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Solo se muestran grupos activos. Los grupos llenos estan deshabilitados.</small>
                        </div>

                        <div class="mb-3">
                            <label for="fecha_inscripcion" class="form-label">Fecha de Inscripcion <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha_inscripcion" name="fecha_inscripcion" value="<?php echo escapar($datos['fecha_inscripcion']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="inscrito" <?php echo $datos['estado'] === 'inscrito' ? 'selected' : ''; ?>>Inscrito</option>
                                <option value="retirado" <?php echo $datos['estado'] === 'retirado' ? 'selected' : ''; ?>>Retirado</option>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary" id="btnGuardar">
                                <i class="fas fa-check-circle"></i> Guardar Inscripcion
                            </button>
                            <a href="lista.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times-circle"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Informativo -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle"></i> Informacion</h5>
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Requisitos:</h6>
                    <ul class="small">
                        <li><strong>Alumno:</strong> Debe estar activo y no inscrito previamente en el grupo</li>
                        <li><strong>Grupo:</strong> Debe estar activo y tener capacidad disponible</li>
                        <li><strong>Fecha:</strong> Fecha en que se realiza la inscripcion</li>
                        <li><strong>Estado:</strong> Por defecto "Inscrito"</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Capacidad de Grupos:</h6>
                    <ul class="small">
                        <li>La capacidad por defecto es de <strong>30 alumnos</strong></li>
                        <li>Grupos sin capacidad definida usan el limite por defecto</li>
                        <li>No se permite inscribir en grupos que hayan alcanzado su capacidad</li>
                    </ul>

                    <?php if (empty($alumnos) && !empty($datos['id_grupo'])): ?>
                        <div class="alert alert-warning mt-3 small">
                            <i class="fas fa-exclamation-triangle"></i> No hay alumnos disponibles para este grupo. Todos los alumnos activos ya estan inscritos.
                        </div>
                    <?php elseif (empty($grupos)): ?>
                        <div class="alert alert-warning mt-3 small">
                            <i class="fas fa-exclamation-triangle"></i> No hay grupos activos disponibles. Debe crear grupos primero.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
