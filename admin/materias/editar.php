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

$errores = [];
$datos = $_POST;

// Procesar formulario
if ($_POST) {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['_token'] ?? '')) {
        $errores[] = "Token de seguridad inválido";
    }
    
    if (empty($errores)) {
        $resultado = MateriasController::actualizar($id_materia, $datos);
        
        if ($resultado['exito']) {
            redirigir_con_mensaje("editar.php?id={$id_materia}", 'Materia actualizada exitosamente', 'success');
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
            <li class="breadcrumb-item"><a href="lista.php">Materias</a></li>
            <li class="breadcrumb-item active">Editar: <?= escapar($materia['nombre']) ?></li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-pencil"></i> Editar Materia</h5>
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
                                <i class="bi bi-info-circle"></i> Datos Generales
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
                        <!-- Tab Datos Generales -->
                        <div class="tab-pane fade show active" id="datos" role="tabpanel">
                            <form method="POST">
                                <?= campo_csrf() ?>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="codigo_materia" class="form-label">Código de Materia</label>
                                        <input type="text" class="form-control" id="codigo_materia" name="codigo_materia" 
                                               value="<?= escapar($datos['codigo_materia'] ?? $materia['codigo_materia']) ?>" 
                                               maxlength="10">
                                        <small class="text-muted">Dejar vacío para no cambiar</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nombre" class="form-label">Nombre de la Materia</label>
                                        <input type="text" class="form-control" id="nombre" name="nombre" 
                                               value="<?= escapar($datos['nombre'] ?? $materia['nombre']) ?>" 
                                               maxlength="100">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="descripcion" class="form-label">Descripción</label>
                                    <textarea class="form-control" id="descripcion" name="descripcion" 
                                              rows="3" maxlength="500"><?= escapar($datos['descripcion'] ?? $materia['descripcion']) ?></textarea>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label for="creditos" class="form-label">Créditos</label>
                                        <input type="number" class="form-control" id="creditos" name="creditos" 
                                               min="1" max="4" value="<?= escapar($datos['creditos'] ?? $materia['creditos']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="horas_teoricas" class="form-label">Horas Teóricas</label>
                                        <input type="number" class="form-control" id="horas_teoricas" name="horas_teoricas" 
                                               min="0" max="99" value="<?= escapar($datos['horas_teoricas'] ?? $materia['horas_teoricas']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="horas_practicas" class="form-label">Horas Prácticas</label>
                                        <input type="number" class="form-control" id="horas_practicas" name="horas_practicas" 
                                               min="0" max="99" value="<?= escapar($datos['horas_practicas'] ?? $materia['horas_practicas']) ?>">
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
                            <div class="row">
                                <div class="col-md-6">
                                    <h6><strong>Identificadores</strong></h6>
                                    <p>
                                        <strong>ID:</strong> <?= $materia['id_materia'] ?><br>
                                        <strong>Código:</strong> <?= escapar($materia['codigo_materia']) ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <h6><strong>Fechas</strong></h6>
                                    <p>
                                        <strong>Creada:</strong> <?= formatear_fecha($materia['created_at']) ?><br>
                                        <strong>Actualizada:</strong> <?= formatear_fecha($materia['updated_at']) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6><strong>Estado Actual</strong></h6>
                                    <p><?= badge_estado($materia['estado']) ?></p>
                                    <form method="POST" action="acciones.php">
                                        <input type="hidden" name="accion" value="cambiar_estado">
                                        <input type="hidden" name="id" value="<?= $materia['id_materia'] ?>">
                                        <input type="hidden" name="_token" value="<?= generar_csrf_token() ?>">
                                        
                                        <?php if ($materia['estado'] === 'activo'): ?>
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
                    <p><strong>ID:</strong> <?= $materia['id_materia'] ?></p>
                    <p><strong>Código:</strong> <?= escapar($materia['codigo_materia']) ?></p>
                    <p><strong>Estado:</strong> <?= badge_estado($materia['estado']) ?></p>
                    <hr>
                    <p><strong>Creada:</strong> <?= tiempo_transcurrido($materia['created_at']) ?></p>
                    <p><strong>Actualizada:</strong> <?= tiempo_transcurrido($materia['updated_at']) ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h6 class="mb-0"><i class="bi bi-trash"></i> Zona de Peligro</h6>
                </div>
                <div class="card-body">
                    <p class="small mb-3">La eliminación es permanente y no se puede deshacer.</p>
                    <button type="button" class="btn btn-danger w-100" onclick="confirmar_eliminar(<?= $materia['id_materia'] ?>, '<?= escapar($materia['nombre']) ?>')">
                        <i class="bi bi-trash"></i> Eliminar Materia
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmar_eliminar(id, nombre) {
    if (confirm(`¿Está seguro que desea eliminar la materia "${nombre}"? Esta acción es permanente.`)) {
        window.location.href = `acciones.php?accion=eliminar&id=${id}`;
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>
