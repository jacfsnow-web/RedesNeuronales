<?php

/** ============================================================================
 * EDITAR ASIGNACION DOCENTE
 * ============================================================================
 * Archivo: admin/asignaciones/editar.php
 * Descripcion: Formulario para editar una asignacion docente existente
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

// Obtener ID
$id_asignacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$asignacion = AsignacionesController::obtener_por_id($id_asignacion);

if (!$asignacion) {
    redirigir_con_mensaje('lista.php', 'La asignacion no existe', 'danger');
}

$errores = [];
$datos = $asignacion;

// Si hay GET id_materia (cambio de materia para filtrar grupos), actualizar
$id_materia_filtro = $_GET['id_materia'] ?? $asignacion['id_materia'];

// Obtener listas desplegables
$docentes = AsignacionesController::obtener_docentes_disponibles();
$materias = AsignacionesController::obtener_materias_disponibles();
$grupos = AsignacionesController::obtener_grupos_disponibles(!empty($id_materia_filtro) ? $id_materia_filtro : null);

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    $datos_nuevos = [
        'id_docente' => $_POST['id_docente'] ?? '',
        'id_materia' => $_POST['id_materia'] ?? '',
        'id_grupo' => $_POST['id_grupo'] ?? '',
        'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
        'fecha_fin' => $_POST['fecha_fin'] ?? '',
        'estado' => $_POST['estado'] ?? ''
    ];

    // Validar
    if (empty($datos_nuevos['id_docente']) || !es_numero($datos_nuevos['id_docente'])) {
        $errores[] = 'El docente es requerido';
    }
    if (empty($datos_nuevos['id_materia']) || !es_numero($datos_nuevos['id_materia'])) {
        $errores[] = 'La materia es requerida';
    }
    if (empty($datos_nuevos['id_grupo']) || !es_numero($datos_nuevos['id_grupo'])) {
        $errores[] = 'El grupo es requerido';
    }
    if (empty($datos_nuevos['fecha_inicio']) || !es_fecha_valida($datos_nuevos['fecha_inicio'])) {
        $errores[] = 'La fecha de inicio es requerida y debe tener formato YYYY-MM-DD';
    }
    if (!empty($datos_nuevos['fecha_fin']) && !es_fecha_valida($datos_nuevos['fecha_fin'])) {
        $errores[] = 'La fecha de fin no es valida';
    }
    if (!in_array($datos_nuevos['estado'], ['activa', 'inactiva'])) {
        $errores[] = 'El estado no es valido';
    }

    // Actualizar si no hay errores
    if (empty($errores)) {
        $resultado = AsignacionesController::actualizar($id_asignacion, $datos_nuevos);

        if ($resultado['exito']) {
            redirigir_con_mensaje('editar.php?id=' . $id_asignacion, $resultado['mensaje'], 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }

    // Mantener datos enviados
    $datos = array_merge($datos, $datos_nuevos);
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Asignaciones</a></li>
            <li class="breadcrumb-item active">Editar Asignacion #<?php echo (int)$id_asignacion; ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8">
            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="asignacionTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab">Datos de Asignacion</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">Informacion</button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Tab 1: Datos de Asignacion -->
                <div class="tab-pane fade show active" id="datos" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-edit"></i> Editar Asignacion</h4>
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

                            <form method="post" action="editar.php?id=<?php echo (int)$id_asignacion; ?>">
                                <?php echo campo_csrf(); ?>

                                <div class="mb-3">
                                    <label for="id" class="form-label">ID</label>
                                    <input type="text" class="form-control" id="id" disabled value="<?php echo (int)$asignacion['id_asignacion']; ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="id_docente" class="form-label">Docente <span class="text-danger">*</span></label>
                                    <select class="form-select" id="id_docente" name="id_docente" required>
                                        <option value="">-- Seleccione un docente --</option>
                                        <?php foreach ($docentes as $doc): ?>
                                            <option value="<?php echo (int)$doc['id_docente']; ?>" <?php echo (int)($datos['id_docente'] ?? 0) === (int)$doc['id_docente'] ? 'selected' : ''; ?>>
                                                <?php echo escapar(($doc['apellido'] ?? '') . ' ' . ($doc['nombre'] ?? '') . ' (' . ($doc['numero_empleado'] ?? '') . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="id_materia" class="form-label">Materia <span class="text-danger">*</span></label>
                                    <select class="form-select" id="id_materia" name="id_materia" required onchange="filtrarGruposEditar(this.value)">
                                        <option value="">-- Seleccione una materia --</option>
                                        <?php foreach ($materias as $mat): ?>
                                            <option value="<?php echo (int)$mat['id_materia']; ?>" <?php echo (int)($datos['id_materia'] ?? 0) === (int)$mat['id_materia'] ? 'selected' : ''; ?>>
                                                <?php echo escapar(($mat['codigo_materia'] ?? '') . ' - ' . ($mat['nombre_materia'] ?? '')); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="id_grupo" class="form-label">Grupo <span class="text-danger">*</span></label>
                                    <select class="form-select" id="id_grupo" name="id_grupo" required>
                                        <option value="">-- Seleccione un grupo --</option>
                                        <?php foreach ($grupos as $grp): ?>
                                            <option value="<?php echo (int)$grp['id_grupo']; ?>" <?php echo (int)($datos['id_grupo'] ?? 0) === (int)$grp['id_grupo'] ? 'selected' : ''; ?>>
                                                <?php echo escapar(($grp['codigo_grupo'] ?? '') . ' - ' . ($grp['nombre_grupo'] ?? '') . ' (' . ($grp['aula'] ?? '') . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="fecha_inicio" class="form-label">Fecha Inicio <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" value="<?php echo escapar($datos['fecha_inicio'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="fecha_fin" class="form-label">Fecha Fin <small class="text-muted">(opcional)</small></label>
                                            <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?php echo escapar($datos['fecha_fin'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select class="form-select" id="estado" name="estado">
                                        <option value="activa" <?php echo ($datos['estado'] ?? '') === 'activa' ? 'selected' : ''; ?>>Activa</option>
                                        <option value="inactiva" <?php echo ($datos['estado'] ?? '') === 'inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                                    </select>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-check-circle"></i> Guardar Cambios
                                    </button>
                                    <a href="lista.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times-circle"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Informacion -->
                <div class="tab-pane fade" id="info" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-info-circle"></i> Informacion</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-muted">Creado</h6>
                                    <p><?php echo formatear_fecha($asignacion['fecha_creacion'] ?? ''); ?></p>
                                    <p><small class="text-muted"><?php echo tiempo_transcurrido($asignacion['fecha_creacion'] ?? ''); ?></small></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted">Ultima Actualizacion</h6>
                                    <p><?php echo formatear_fecha($asignacion['fecha_actualizacion'] ?? ''); ?></p>
                                    <p><small class="text-muted"><?php echo tiempo_transcurrido($asignacion['fecha_actualizacion'] ?? ''); ?></small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Lateral -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Resumen Actual</h5>
                </div>
                <div class="card-body small">
                    <p><strong>ID:</strong> <?php echo (int)$asignacion['id_asignacion']; ?></p>
                    <p><strong>Docente:</strong> <?php echo escapar(($asignacion['docente_apellido'] ?? '') . ' ' . ($asignacion['docente_nombre'] ?? '')); ?></p>
                    <p><strong>Materia:</strong> <?php echo escapar($asignacion['nombre_materia'] ?? ''); ?></p>
                    <p><strong>Grupo:</strong> <?php echo escapar(($asignacion['codigo_grupo'] ?? '') . ' - ' . ($asignacion['nombre_grupo'] ?? '')); ?></p>
                    <p><strong>Estado:</strong>
                        <?php if (($asignacion['estado'] ?? '') === 'activa'): ?>
                            <span class="badge bg-success">Activa</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactiva</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="ver.php?id=<?php echo (int)$asignacion['id_asignacion']; ?>" class="btn btn-info btn-sm">
                        <i class="fas fa-eye"></i> Ver Detalles
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo (int)$asignacion['id_asignacion']; ?>&estado=<?php echo ($asignacion['estado'] === 'activa' ? 'inactiva' : 'activa'); ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-toggle-on"></i> <?php echo ($asignacion['estado'] === 'activa' ? 'Desactivar' : 'Activar'); ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo (int)$asignacion['id_asignacion']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de eliminar esta asignacion?');">
                        <i class="fas fa-trash-alt"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function filtrarGruposEditar(idMateria) {
    if (!idMateria) {
        window.location.href = 'editar.php?id=<?php echo (int)$id_asignacion; ?>';
        return;
    }
    window.location.href = 'editar.php?id=<?php echo (int)$id_asignacion; ?>&id_materia=' + encodeURIComponent(idMateria);
}
</script>

<?php require_once '../../includes/footer.php'; ?>
