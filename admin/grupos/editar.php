<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/GruposController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$id_grupo = (int)($_GET['id'] ?? 0);
$grupo = GruposController::obtener_por_id($id_grupo);

if (!$grupo) {
    header('Location: lista.php?error=no_encontrado');
    exit();
}

$bd = ConexionBD::obtener_instancia();
$materias = $bd->ejecutar("SELECT id_materia, codigo_materia, nombre FROM materias WHERE estado = 'activo' ORDER BY nombre");
$docentes = $bd->ejecutar("SELECT id_usuario, nombre, email FROM usuarios WHERE rol = 'docente' AND estado = 'activo' ORDER BY nombre");

$errores = [];
$datos = $_POST;

// Procesar formulario
if ($_POST) {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['_token'] ?? '')) {
        $errores[] = "Token de seguridad inválido";
    }
    
    if (empty($errores)) {
        $resultado = GruposController::actualizar($id_grupo, $datos);
        
        if ($resultado['exito']) {
            redirigir_con_mensaje("editar.php?id={$id_grupo}", 'Grupo actualizado exitosamente', 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }
}

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Grupos</a></li>
            <li class="breadcrumb-item active">Editar: <?= escapar($grupo['nombre']) ?></li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-pencil"></i> Editar Grupo</h5>
                </div>
                <div class="card-body">
                    <!-- Mensajes -->
                    <?php mostrar_mensaje_flash(); ?>

                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong><i class="bi bi-exclamation-circle"></i> Errores encontrados:</strong>
                            <ul class="mb-0">
                                <?php foreach ($errores as $error): ?>
                                    <li><?= escapar($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Tabs -->
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button">
                                <i class="bi bi-info-circle"></i> Datos del Grupo
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">
                                <i class="bi bi-calendar-event"></i> Información
                            </button>
                        </li>
                    </ul>

                    <!-- Contenido Tabs -->
                    <div class="tab-content">
                        <!-- Tab Datos -->
                        <div class="tab-pane fade show active" id="datos" role="tabpanel">
                            <form method="POST">
                                <?= campo_csrf() ?>

                                <h6 class="mb-3 text-muted"><i class="bi bi-info-circle"></i> Datos Básicos</h6>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="codigo_grupo" class="form-label">Código de Grupo</label>
                                        <input type="text" class="form-control" id="codigo_grupo" name="codigo_grupo" 
                                               value="<?= escapar($datos['codigo_grupo'] ?? $grupo['codigo_grupo']) ?>" 
                                               maxlength="20">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nombre" class="form-label">Nombre del Grupo</label>
                                        <input type="text" class="form-control" id="nombre" name="nombre" 
                                               value="<?= escapar($datos['nombre'] ?? $grupo['nombre']) ?>" 
                                               maxlength="100">
                                    </div>
                                </div>

                                <h6 class="mb-3 text-muted"><i class="bi bi-book"></i> Asignación</h6>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="id_materia" class="form-label">Materia</label>
                                        <select class="form-select" id="id_materia" name="id_materia">
                                            <option value="">-- Seleccionar --</option>
                                            <?php foreach ($materias as $materia): ?>
                                                <option value="<?= $materia['id_materia'] ?>" 
                                                        <?= ($datos['id_materia'] ?? $grupo['id_materia']) == $materia['id_materia'] ? 'selected' : '' ?>>
                                                    <?= escapar($materia['codigo_materia'] . ' - ' . $materia['nombre']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="id_docente" class="form-label">Docente</label>
                                        <select class="form-select" id="id_docente" name="id_docente">
                                            <option value="">-- Sin docente --</option>
                                            <?php foreach ($docentes as $docente): ?>
                                                <option value="<?= $docente['id_usuario'] ?>"
                                                        <?= ($datos['id_docente'] ?? $grupo['id_docente']) == $docente['id_usuario'] ? 'selected' : '' ?>>
                                                    <?= escapar($docente['nombre']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <h6 class="mb-3 text-muted"><i class="bi bi-calendar"></i> Período Académico</h6>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label for="año" class="form-label">Año</label>
                                        <input type="number" class="form-control" id="año" name="año" 
                                               min="2000" max="2100" value="<?= escapar($datos['año'] ?? $grupo['año']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="semestre" class="form-label">Semestre</label>
                                        <select class="form-select" id="semestre" name="semestre">
                                            <option value="">-- Seleccionar --</option>
                                            <option value="1" <?= ($datos['semestre'] ?? $grupo['semestre']) == '1' ? 'selected' : '' ?>>Semestre 1</option>
                                            <option value="2" <?= ($datos['semestre'] ?? $grupo['semestre']) == '2' ? 'selected' : '' ?>>Semestre 2</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="aula" class="form-label">Aula</label>
                                        <input type="text" class="form-control" id="aula" name="aula" 
                                               value="<?= escapar($datos['aula'] ?? $grupo['aula']) ?>" maxlength="10">
                                    </div>
                                </div>

                                <h6 class="mb-3 text-muted"><i class="bi bi-clock"></i> Horario</h6>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="horario_inicio" class="form-label">Hora de Inicio</label>
                                        <input type="time" class="form-control" id="horario_inicio" name="horario_inicio" 
                                               value="<?= escapar($datos['horario_inicio'] ?? $grupo['horario_inicio']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="horario_fin" class="form-label">Hora de Fin</label>
                                        <input type="time" class="form-control" id="horario_fin" name="horario_fin" 
                                               value="<?= escapar($datos['horario_fin'] ?? $grupo['horario_fin']) ?>">
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Guardar Cambios
                                    </button>
                                    <a href="lista.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>

                        <!-- Tab Información -->
                        <div class="tab-pane fade" id="info" role="tabpanel">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6><strong>Identificadores</strong></h6>
                                    <p>
                                        <strong>ID:</strong> <?= $grupo['id_grupo'] ?><br>
                                        <strong>Código:</strong> <?= escapar($grupo['codigo_grupo']) ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <h6><strong>Fechas</strong></h6>
                                    <p>
                                        <strong>Creado:</strong> <?= formatear_fecha($grupo['created_at']) ?><br>
                                        <strong>Actualizado:</strong> <?= formatear_fecha($grupo['updated_at']) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6><strong>Estado Actual</strong></h6>
                                    <p><?= badge_estado($grupo['estado']) ?></p>
                                    <form method="POST" action="acciones.php">
                                        <input type="hidden" name="accion" value="cambiar_estado">
                                        <input type="hidden" name="id" value="<?= $grupo['id_grupo'] ?>">
                                        <input type="hidden" name="_token" value="<?= generar_csrf_token() ?>">
                                        
                                        <?php if ($grupo['estado'] === 'activo'): ?>
                                            <button type="submit" name="estado" value="inactivo" class="btn btn-warning btn-sm">
                                                <i class="bi bi-x-circle"></i> Desactivar
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="estado" value="activo" class="btn btn-success btn-sm">
                                                <i class="bi bi-check-circle"></i> Activar
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Detalles</h6>
                </div>
                <div class="card-body">
                    <p><strong>ID:</strong> <?= $grupo['id_grupo'] ?></p>
                    <p><strong>Código:</strong> <?= escapar($grupo['codigo_grupo']) ?></p>
                    <p><strong>Materia:</strong> <?= escapar($grupo['materia_nombre'] ?? 'N/A') ?></p>
                    <p><strong>Docente:</strong> <?= escapar($grupo['docente_nombre'] ?? 'Sin asignar') ?></p>
                    <hr>
                    <p><strong>Estado:</strong> <?= badge_estado($grupo['estado']) ?></p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-people"></i> Alumnos</h6>
                </div>
                <div class="card-body">
                    <p class="small mb-3">Gestiona los alumnos inscritos en este grupo.</p>
                    <a href="alumnos.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-info w-100">
                        <i class="bi bi-people"></i> Gestionar Alumnos
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h6 class="mb-0"><i class="bi bi-trash"></i> Zona de Peligro</h6>
                </div>
                <div class="card-body">
                    <p class="small mb-3">La eliminación es permanente.</p>
                    <button type="button" class="btn btn-danger w-100" onclick="confirmar_eliminar(<?= $grupo['id_grupo'] ?>, '<?= escapar($grupo['nombre']) ?>')">
                        <i class="bi bi-trash"></i> Eliminar Grupo
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmar_eliminar(id, nombre) {
    if (confirm(`¿Está seguro que desea eliminar el grupo "${nombre}"?`)) {
        window.location.href = `acciones.php?accion=eliminar&id=${id}`;
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>
