<?php

/** ============================================================================
 * CREAR ASIGNACION DOCENTE
 * ============================================================================
 * Archivo: admin/asignaciones/crear.php
 * Descripcion: Formulario para crear una nueva asignacion docente
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/AsignacionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';

$errores = [];
$datos = [
    'id_docente' => $_POST['id_docente'] ?? '',
    'id_materia' => $_GET['id_materia'] ?? ($_POST['id_materia'] ?? ''),
    'id_grupo' => $_POST['id_grupo'] ?? '',
    'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
    'fecha_fin' => $_POST['fecha_fin'] ?? '',
    'estado' => $_POST['estado'] ?? 'activa'
];

// Obtener listas desplegables
$docentes = AsignacionesController::obtener_docentes_disponibles();
$materias = AsignacionesController::obtener_materias_disponibles();
$grupos = AsignacionesController::obtener_grupos_disponibles(!empty($datos['id_materia']) ? $datos['id_materia'] : null);

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    // Validar
    if (empty($datos['id_docente']) || !es_numero($datos['id_docente'])) {
        $errores[] = 'El docente es requerido';
    }
    if (empty($datos['id_materia']) || !es_numero($datos['id_materia'])) {
        $errores[] = 'La materia es requerida';
    }
    if (empty($datos['id_grupo']) || !es_numero($datos['id_grupo'])) {
        $errores[] = 'El grupo es requerido';
    }
    if (empty($datos['fecha_inicio'])) {
        $errores[] = 'La fecha de inicio es requerida';
    } elseif (!es_fecha_valida($datos['fecha_inicio'])) {
        $errores[] = 'La fecha de inicio no es valida (formato: YYYY-MM-DD)';
    }
    if (!empty($datos['fecha_fin']) && !es_fecha_valida($datos['fecha_fin'])) {
        $errores[] = 'La fecha de fin no es valida (formato: YYYY-MM-DD)';
    }

    // Crear si no hay errores
    if (empty($errores)) {
        $resultado = AsignacionesController::crear([
            'id_docente' => $datos['id_docente'],
            'id_materia' => $datos['id_materia'],
            'id_grupo' => $datos['id_grupo'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'estado' => $datos['estado']
        ]);

        if ($resultado['exito']) {
            redirigir_con_mensaje('lista.php', $resultado['mensaje'], 'success');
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
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Asignaciones</a></li>
            <li class="breadcrumb-item active">Nueva Asignacion</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <!-- Formulario -->
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Crear Nueva Asignacion</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            <strong>Errores:</strong>
                            <ul class="mb-0">
                                <?php foreach ($errores as $error): ?>
                                    <li><?php echo escapar($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="crear.php<?php echo !empty($datos['id_materia']) ? '?id_materia=' . (int)$datos['id_materia'] : ''; ?>">
                        <?php echo campo_csrf(); ?>

                        <div class="mb-3">
                            <label for="id_docente" class="form-label">Docente <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_docente" name="id_docente" required>
                                <option value="">-- Seleccione un docente --</option>
                                <?php foreach ($docentes as $doc): ?>
                                    <option value="<?php echo (int)$doc['id_docente']; ?>" <?php echo (int)$datos['id_docente'] === (int)$doc['id_docente'] ? 'selected' : ''; ?>>
                                        <?php echo escapar(($doc['apellido'] ?? '') . ' ' . ($doc['nombre'] ?? '') . ' (' . ($doc['numero_empleado'] ?? '') . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Solo docentes activos</small>
                        </div>

                        <div class="mb-3">
                            <label for="id_materia" class="form-label">Materia <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_materia" name="id_materia" required onchange="filtrarGrupos(this.value)">
                                <option value="">-- Seleccione una materia --</option>
                                <?php foreach ($materias as $mat): ?>
                                    <option value="<?php echo (int)$mat['id_materia']; ?>" <?php echo (int)$datos['id_materia'] === (int)$mat['id_materia'] ? 'selected' : ''; ?>>
                                        <?php echo escapar(($mat['codigo_materia'] ?? '') . ' - ' . ($mat['nombre_materia'] ?? '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Al seleccionar una materia se filtraran los grupos disponibles</small>
                        </div>

                        <div class="mb-3">
                            <label for="id_grupo" class="form-label">Grupo <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_grupo" name="id_grupo" required>
                                <option value="">-- Seleccione un grupo --</option>
                                <?php foreach ($grupos as $grp): ?>
                                    <option value="<?php echo (int)$grp['id_grupo']; ?>" <?php echo (int)$datos['id_grupo'] === (int)$grp['id_grupo'] ? 'selected' : ''; ?>>
                                        <?php echo escapar(($grp['codigo_grupo'] ?? '') . ' - ' . ($grp['nombre_grupo'] ?? '') . ' (' . ($grp['aula'] ?? '') . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="fecha_inicio" class="form-label">Fecha Inicio <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" value="<?php echo escapar($datos['fecha_inicio']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="fecha_fin" class="form-label">Fecha Fin <small class="text-muted">(opcional)</small></label>
                                    <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?php echo escapar($datos['fecha_fin']); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="activa" <?php echo ($datos['estado'] ?? 'activa') === 'activa' ? 'selected' : ''; ?>>Activa</option>
                                <option value="inactiva" <?php echo ($datos['estado'] ?? '') === 'inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check-circle"></i> Crear Asignacion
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
                    <h6 class="mb-3">Reglas de Asignacion:</h6>
                    <ul class="small">
                        <li>Solo se pueden asignar docentes activos.</li>
                        <li>Solo materias y grupos activos estan disponibles.</li>
                        <li>No puede existir una asignacion activa duplicada (mismo docente, materia y grupo).</li>
                        <li>La fecha de inicio es obligatoria.</li>
                        <li>La fecha de fin es opcional y debe ser posterior a la de inicio.</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Estados:</h6>
                    <ul class="small">
                        <li><strong>Activa:</strong> La asignacion esta vigente y visible.</li>
                        <li><strong>Inactiva:</strong> La asignacion fue desactivada o eliminada.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function filtrarGrupos(idMateria) {
    if (!idMateria) {
        window.location.href = 'crear.php';
        return;
    }
    window.location.href = 'crear.php?id_materia=' + encodeURIComponent(idMateria);
}
</script>

<?php require_once '../../includes/footer.php'; ?>
