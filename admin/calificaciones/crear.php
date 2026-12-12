<?php
/**
 * ============================================================================
 * CREAR CALIFICACION (ADMIN)
 * ============================================================================
 * Archivo: admin/calificaciones/crear.php
 * Descripcion: Formulario para crear una calificacion manualmente como admin.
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

$errores = [];

// Datos del formulario (mantener al recargar por cambio de grupo)
$datos = [
    'id_alumno' => $_POST['id_alumno'] ?? '',
    'id_grupo' => $_POST['id_grupo'] ?? ($_GET['id_grupo'] ?? ''),
    'id_docente' => $_POST['id_docente'] ?? '',
    'unidad' => $_POST['unidad'] ?? '1',
    'calificacion' => $_POST['calificacion'] ?? '',
    'descripcion_evaluacion' => $_POST['descripcion_evaluacion'] ?? '',
    'fecha_evaluacion' => $_POST['fecha_evaluacion'] ?? date('Y-m-d'),
    'estado' => $_POST['estado'] ?? 'borrador',
    'observaciones' => $_POST['observaciones'] ?? ''
];

$es_cambio_grupo = ($_POST['accion'] ?? '') === 'cambio_grupo';

// Obtener alumnos activos
$alumnos = ConexionBD::obtener_filas(
    "SELECT a.id_alumno, u.nombre, u.apellido, a.numero_matricula
     FROM alumnos a
     JOIN usuarios u ON a.id_usuario = u.id_usuario
     WHERE u.rol = 'alumno' AND u.estado = 'activo'
     ORDER BY u.apellido, u.nombre"
);

// Obtener grupos activos
$grupos = ConexionBD::obtener_filas(
    "SELECT id_grupo, codigo_grupo, nombre_grupo
     FROM grupos
     WHERE estado = 'activo'
     ORDER BY codigo_grupo"
);

// Obtener docentes activos con asignacion al grupo seleccionado
$docentes = [];
if (!empty($datos['id_grupo']) && es_numero($datos['id_grupo'])) {
    $docentes = ConexionBD::obtener_filas(
        "SELECT d.id_docente, u.nombre, u.apellido, d.numero_empleado
         FROM docentes d
         JOIN usuarios u ON d.id_usuario = u.id_usuario
         JOIN asignaciones_docente ad ON d.id_docente = ad.id_docente
         WHERE u.rol = 'docente' AND u.estado = 'activo'
           AND ad.id_grupo = ? AND ad.estado = 'activa'
         ORDER BY u.apellido, u.nombre",
        [(int)$datos['id_grupo']]
    );
}

// Auto-seleccionar docente si solo hay uno y no se ha seleccionado
if (count($docentes) === 1 && empty($datos['id_docente'])) {
    $datos['id_docente'] = $docentes[0]['id_docente'];
}

// Procesar POST (guardar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$es_cambio_grupo) {
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    // Validaciones servidor-side
    if (empty($datos['id_alumno']) || !es_numero($datos['id_alumno'])) {
        $errores[] = 'Debe seleccionar un alumno';
    }
    if (empty($datos['id_grupo']) || !es_numero($datos['id_grupo'])) {
        $errores[] = 'Debe seleccionar un grupo';
    }
    if (empty($datos['id_docente']) || !es_numero($datos['id_docente'])) {
        $errores[] = 'Debe seleccionar un docente';
    }
    if (!isset($datos['unidad']) || !is_numeric($datos['unidad']) || (int)$datos['unidad'] < 1 || (int)$datos['unidad'] > 10) {
        $errores[] = 'La unidad debe ser un numero entre 1 y 10';
    }
    if (!isset($datos['calificacion']) || !CalificacionesController::validar_calificacion($datos['calificacion'])) {
        $errores[] = 'La calificacion debe ser un numero entre 0.00 y 100.00';
    }
    if (!in_array($datos['estado'], ['borrador', 'publicada', 'editada'])) {
        $errores[] = 'El estado no es valido';
    }
    if (!es_fecha_valida($datos['fecha_evaluacion'])) {
        $errores[] = 'La fecha de evaluacion no es valida';
    }

    // Validar que alumno este inscrito en el grupo
    if (empty($errores) && !empty($datos['id_alumno']) && !empty($datos['id_grupo'])) {
        $inscrito = ConexionBD::obtener_valor(
            "SELECT COUNT(*) FROM grupo_alumnos WHERE id_alumno = ? AND id_grupo = ? AND estado = 'inscrito'",
            [(int)$datos['id_alumno'], (int)$datos['id_grupo']]
        );
        if (!$inscrito) {
            $errores[] = 'El alumno no esta inscrito en el grupo seleccionado';
        }
    }

    // Validar que docente tenga asignacion activa al grupo
    if (empty($errores) && !empty($datos['id_docente']) && !empty($datos['id_grupo'])) {
        if (!CalificacionesController::verificar_pertenencia_docente((int)$datos['id_docente'], (int)$datos['id_grupo'])) {
            $errores[] = 'El docente no tiene asignacion activa para este grupo';
        }
    }

    // Guardar
    if (empty($errores)) {
        // Si estado es publicada, usamos guardar_borrador + publicar, o directamente actualizar?
        // El controller guardar_borrador siempre guarda como borrador. Si queremos publicada/editada,
        // podemos guardar borrador y luego actualizar estado.
        $resultado = CalificacionesController::guardar_borrador($datos);

        if ($resultado['exito']) {
            $id_calificacion = $resultado['id'];

            // Si el estado deseado no es borrador, actualizar
            if ($datos['estado'] !== 'borrador' && $id_calificacion) {
                $res_actualizar = CalificacionesController::actualizar(
                    ['id_calificacion' => $id_calificacion, 'estado' => $datos['estado']],
                    null,
                    true
                );
                if (!$res_actualizar['exito']) {
                    $errores[] = 'Se guardo el borrador pero no se pudo cambiar el estado: ' . $res_actualizar['mensaje'];
                }
            }

            if (empty($errores)) {
                redirigir_con_mensaje('lista.php', 'Calificacion creada correctamente', 'success');
            }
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
            <li class="breadcrumb-item active">Nueva Calificacion</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Crear Nueva Calificacion</h4>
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

                    <form method="post" id="formCrearCalificacion" data-validate="true">
                        <?php echo campo_csrf(); ?>
                        <input type="hidden" name="accion" id="accion" value="">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="id_grupo" class="form-label">Grupo <span class="text-danger">*</span></label>
                                <select class="form-select" id="id_grupo" name="id_grupo" required
                                    onchange="document.getElementById('accion').value='cambio_grupo'; this.form.submit();">
                                    <option value="">-- Seleccione un grupo --</option>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <option value="<?php echo (int)$grupo['id_grupo']; ?>" <?php echo $datos['id_grupo'] == $grupo['id_grupo'] ? 'selected' : ''; ?>>
                                            <?php echo escapar($grupo['codigo_grupo'] . ' - ' . $grupo['nombre_grupo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Seleccione un grupo para cargar docentes asignados</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="id_docente" class="form-label">Docente <span class="text-danger">*</span></label>
                                <select class="form-select" id="id_docente" name="id_docente" required <?php echo empty($docentes) ? 'disabled' : ''; ?>>
                                    <option value="">-- Seleccione un docente --</option>
                                    <?php foreach ($docentes as $doc): ?>
                                        <option value="<?php echo (int)$doc['id_docente']; ?>" <?php echo $datos['id_docente'] == $doc['id_docente'] ? 'selected' : ''; ?>>
                                            <?php echo escapar($doc['apellido'] . ', ' . $doc['nombre'] . ' (' . $doc['numero_empleado'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (empty($docentes) && !empty($datos['id_grupo'])): ?>
                                    <small class="form-text text-danger">No hay docentes asignados a este grupo</small>
                                <?php else: ?>
                                    <small class="form-text text-muted">Solo docentes con asignacion activa al grupo</small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="id_alumno" class="form-label">Alumno <span class="text-danger">*</span></label>
                                <select class="form-select" id="id_alumno" name="id_alumno" required>
                                    <option value="">-- Seleccione un alumno --</option>
                                    <?php foreach ($alumnos as $alumno): ?>
                                        <option value="<?php echo (int)$alumno['id_alumno']; ?>" <?php echo $datos['id_alumno'] == $alumno['id_alumno'] ? 'selected' : ''; ?>>
                                            <?php echo escapar($alumno['apellido'] . ', ' . $alumno['nombre'] . ' (' . $alumno['numero_matricula'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Alumnos activos del sistema</small>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="unidad" class="form-label">Unidad <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="unidad" name="unidad" value="<?php echo escapar($datos['unidad']); ?>" min="1" max="10" required>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="calificacion" class="form-label">Calificacion <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="calificacion" name="calificacion" value="<?php echo escapar($datos['calificacion']); ?>" step="0.01" min="0" max="100" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="descripcion_evaluacion" class="form-label">Descripcion de Evaluacion</label>
                                <input type="text" class="form-control" id="descripcion_evaluacion" name="descripcion_evaluacion" value="<?php echo escapar($datos['descripcion_evaluacion']); ?>" placeholder="Ej. Examen parcial, Tarea 1...">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="fecha_evaluacion" class="form-label">Fecha de Evaluacion <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha_evaluacion" name="fecha_evaluacion" value="<?php echo escapar($datos['fecha_evaluacion']); ?>" required>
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

                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3" placeholder="Observaciones adicionales..."><?php echo escapar($datos['observaciones']); ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check-circle"></i> Guardar Calificacion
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
                        <li><strong>Grupo:</strong> Debe estar activo</li>
                        <li><strong>Docente:</strong> Debe tener asignacion activa al grupo</li>
                        <li><strong>Alumno:</strong> Debe estar activo e inscrito en el grupo</li>
                        <li><strong>Unidad:</strong> Numero entre 1 y 10</li>
                        <li><strong>Calificacion:</strong> Valor entre 0.00 y 100.00</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Estados:</h6>
                    <ul class="small">
                        <li><span class="badge bg-warning text-dark">Borrador</span>: No visible para el alumno</li>
                        <li><span class="badge bg-success">Publicada</span>: Visible para el alumno</li>
                        <li><span class="badge bg-info text-dark">Editada</span>: Publicada pero modificada</li>
                    </ul>

                    <?php if (empty($grupos)): ?>
                        <div class="alert alert-warning mt-3 small">
                            <i class="fas fa-exclamation-triangle"></i> No hay grupos activos disponibles.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
