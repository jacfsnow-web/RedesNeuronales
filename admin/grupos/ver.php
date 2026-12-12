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

$alumnos = GruposController::obtener_alumnos($id_grupo);

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Grupos</a></li>
            <li class="breadcrumb-item active"><?= escapar($grupo['nombre']) ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><?= escapar($grupo['nombre']) ?></h1>
        <div class="btn-group" role="group">
            <a href="editar.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="lista.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Contenido Principal -->
        <div class="col-lg-8">
            <!-- Información General -->
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Información General</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Código</h6>
                            <p class="h5"><strong><?= escapar($grupo['codigo_grupo']) ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p class="h5"><strong><?= escapar($grupo['nombre']) ?></strong></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Asignación -->
            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-book"></i> Asignación</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Materia</h6>
                            <p><?= escapar($grupo['materia_nombre'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Docente</h6>
                            <p><?= escapar($grupo['docente_nombre'] ?? 'Sin asignar') ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Período y Horario -->
            <div class="card mb-3">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="bi bi-calendar"></i> Período y Horario</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <h6 class="text-muted">Año</h6>
                            <p><?= $grupo['año'] ?></p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-muted">Semestre</h6>
                            <p><?= $grupo['semestre'] ?></p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-muted">Aula</h6>
                            <p><?= $grupo['aula'] ?? 'N/A' ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Inicio</h6>
                            <p><?= $grupo['horario_inicio'] ?? 'N/A' ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Fin</h6>
                            <p><?= $grupo['horario_fin'] ?? 'N/A' ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alumnos Inscritos -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-people"></i> Alumnos Inscritos (<?= count($alumnos) ?>)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 15%;">ID</th>
                                <th style="width: 25%;">Usuario</th>
                                <th style="width: 35%;">Email</th>
                                <th style="width: 25%;">Inscripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($alumnos)): ?>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td>#<?= $alumno['id_alumno'] ?></td>
                                        <td><?= escapar($alumno['nombre']) ?></td>
                                        <td><?= escapar($alumno['email']) ?></td>
                                        <td><?= formatear_fecha($alumno['fecha_inscripcion']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox"></i> No hay alumnos inscritos
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <a href="alumnos.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-people"></i> Gestionar Alumnos
                    </a>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Fechas -->
            <div class="card mb-3">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="bi bi-calendar-event"></i> Fechas</h6>
                </div>
                <div class="card-body">
                    <p>
                        <strong>Creado:</strong><br>
                        <small class="text-muted"><?= formatear_fecha($grupo['created_at']) ?></small><br>
                        <small><?= tiempo_transcurrido($grupo['created_at']) ?></small>
                    </p>
                    <hr>
                    <p>
                        <strong>Actualizado:</strong><br>
                        <small class="text-muted"><?= formatear_fecha($grupo['updated_at']) ?></small><br>
                        <small><?= tiempo_transcurrido($grupo['updated_at']) ?></small>
                    </p>
                </div>
            </div>

            <!-- Estado -->
            <div class="card mb-3">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-toggle2-on"></i> Estado</h6>
                </div>
                <div class="card-body">
                    <p class="mb-3"><?= badge_estado($grupo['estado']) ?></p>
                    <form method="POST" action="acciones.php">
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="id" value="<?= $grupo['id_grupo'] ?>">
                        <input type="hidden" name="_token" value="<?= generar_csrf_token() ?>">
                        
                        <?php if ($grupo['estado'] === 'activo'): ?>
                            <button type="submit" name="estado" value="inactivo" class="btn btn-warning w-100">
                                <i class="bi bi-pause-circle"></i> Desactivar
                            </button>
                        <?php else: ?>
                            <button type="submit" name="estado" value="activo" class="btn btn-success w-100">
                                <i class="bi bi-play-circle"></i> Activar
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Acciones -->
            <div class="card mb-3">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="bi bi-sliders"></i> Acciones</h6>
                </div>
                <div class="card-body">
                    <a href="editar.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-warning w-100 mb-2">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    <a href="alumnos.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-info w-100 mb-2">
                        <i class="bi bi-people"></i> Alumnos
                    </a>
                    <button type="button" class="btn btn-danger w-100" onclick="confirmar_eliminar(<?= $grupo['id_grupo'] ?>, '<?= escapar($grupo['nombre']) ?>')">
                        <i class="bi bi-trash"></i> Eliminar
                    </button>
                </div>
            </div>

            <!-- Identificadores -->
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0"><i class="bi bi-tag"></i> Identificadores</h6>
                </div>
                <div class="card-body">
                    <p><strong>ID Grupo:</strong> <code><?= $grupo['id_grupo'] ?></code></p>
                    <p><strong>Código:</strong> <code><?= escapar($grupo['codigo_grupo']) ?></code></p>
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
