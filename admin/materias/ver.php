<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/MateriasController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$id_materia = (int)($_GET['id'] ?? 0);
$materia = MateriasController::obtener_por_id($id_materia);

if (!$materia) {
    header('Location: lista.php?error=no_encontrada');
    exit();
}

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Materias</a></li>
            <li class="breadcrumb-item active"><?= escapar($materia['nombre']) ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><?= escapar($materia['nombre']) ?></h1>
        <div class="btn-group" role="group">
            <a href="editar.php?id=<?= $materia['id_materia'] ?>" class="btn btn-warning">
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
            <!-- Información Personal -->
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Información General</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Código</h6>
                            <p class="h5"><strong><?= escapar($materia['codigo_materia']) ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Nombre</h6>
                            <p class="h5"><strong><?= escapar($materia['nombre']) ?></strong></p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-muted">Descripción</h6>
                        <p><?= !empty($materia['descripcion']) ? escapar($materia['descripcion']) : '<em class="text-muted">Sin descripción</em>' ?></p>
                    </div>
                </div>
            </div>

            <!-- Información Académica -->
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-book"></i> Información Académica</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <h6 class="text-muted mb-2">Créditos</h6>
                                <h3><strong><?= $materia['creditos'] ?></strong></h3>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <h6 class="text-muted mb-2">Horas Teóricas</h6>
                                <h3><strong><?= $materia['horas_teoricas'] ?></strong></h3>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <h6 class="text-muted mb-2">Horas Prácticas</h6>
                                <h3><strong><?= $materia['horas_practicas'] ?></strong></h3>
                            </div>
                        </div>
                    </div>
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
                        <strong>Creada:</strong><br>
                        <small class="text-muted"><?= formatear_fecha($materia['created_at']) ?></small><br>
                        <small><?= tiempo_transcurrido($materia['created_at']) ?></small>
                    </p>
                    <hr>
                    <p>
                        <strong>Última Actualización:</strong><br>
                        <small class="text-muted"><?= formatear_fecha($materia['updated_at']) ?></small><br>
                        <small><?= tiempo_transcurrido($materia['updated_at']) ?></small>
                    </p>
                </div>
            </div>

            <!-- Estado -->
            <div class="card mb-3">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-toggle2-on"></i> Estado</h6>
                </div>
                <div class="card-body">
                    <p class="mb-3"><?= badge_estado($materia['estado']) ?></p>
                    <form method="POST" action="acciones.php">
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="id" value="<?= $materia['id_materia'] ?>">
                        <input type="hidden" name="_token" value="<?= generar_csrf_token() ?>">
                        
                        <?php if ($materia['estado'] === 'activo'): ?>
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
                    <a href="editar.php?id=<?= $materia['id_materia'] ?>" class="btn btn-warning w-100 mb-2">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    <button type="button" class="btn btn-danger w-100" onclick="confirmar_eliminar(<?= $materia['id_materia'] ?>, '<?= escapar($materia['nombre']) ?>')">
                        <i class="bi bi-trash"></i> Eliminar
                    </button>
                </div>
            </div>

            <!-- Información de ID -->
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0"><i class="bi bi-tag"></i> Identificadores</h6>
                </div>
                <div class="card-body">
                    <p><strong>ID:</strong> <code><?= $materia['id_materia'] ?></code></p>
                    <p><strong>Código:</strong> <code><?= escapar($materia['codigo_materia']) ?></code></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmar_eliminar(id, nombre) {
    if (confirm(`¿Está seguro que desea eliminar la materia "${nombre}"?`)) {
        window.location.href = `acciones.php?accion=eliminar&id=${id}`;
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>
