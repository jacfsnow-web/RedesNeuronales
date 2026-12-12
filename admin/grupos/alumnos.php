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

$alumnos_inscritos = GruposController::obtener_alumnos($id_grupo);
$ids_inscritos = array_column($alumnos_inscritos, 'id_alumno');

// Obtener todos los alumnos disponibles
$bd = ConexionBD::obtener_instancia();
$todos_alumnos = $bd->ejecutar(
    "SELECT a.id_alumno, a.id_usuario, u.nombre, u.email 
     FROM alumnos a
     INNER JOIN usuarios u ON a.id_usuario = u.id_usuario 
     WHERE u.estado = 'activo' 
     ORDER BY u.nombre"
);

// Procesar acciones
if ($_GET['accion'] === 'agregar' && isset($_GET['id_alumno'])) {
    if (!verificar_csrf_token($_GET['_token'] ?? '')) {
        redirigir_con_mensaje("alumnos.php?id={$id_grupo}", 'Token inválido', 'danger');
    }
    
    $resultado = GruposController::agregar_alumno($id_grupo, $_GET['id_alumno']);
    redirigir_con_mensaje("alumnos.php?id={$id_grupo}", $resultado['mensaje'], $resultado['exito'] ? 'success' : 'danger');
}

if ($_GET['accion'] === 'remover' && isset($_GET['id_alumno'])) {
    if (!verificar_csrf_token($_GET['_token'] ?? '')) {
        redirigir_con_mensaje("alumnos.php?id={$id_grupo}", 'Token inválido', 'danger');
    }
    
    $resultado = GruposController::remover_alumno($id_grupo, $_GET['id_alumno']);
    redirigir_con_mensaje("alumnos.php?id={$id_grupo}", $resultado['mensaje'], $resultado['exito'] ? 'success' : 'danger');
}

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Grupos</a></li>
            <li class="breadcrumb-item"><a href="ver.php?id=<?= $id_grupo ?>"><?= escapar($grupo['nombre']) ?></a></li>
            <li class="breadcrumb-item active">Gestión de Alumnos</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><?= escapar($grupo['nombre']) ?> - Gestión de Alumnos</h1>
        <a href="ver.php?id=<?= $id_grupo ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="row">
        <!-- Alumnos Inscritos -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-check-circle"></i> Alumnos Inscritos (<?= count($alumnos_inscritos) ?>)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Alumno</th>
                                <th>Email</th>
                                <th style="width: 15%;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($alumnos_inscritos)): ?>
                                <?php foreach ($alumnos_inscritos as $alumno): ?>
                                    <tr>
                                        <td><?= escapar($alumno['nombre']) ?></td>
                                        <td><small><?= escapar($alumno['email']) ?></small></td>
                                        <td>
                                            <a href="alumnos.php?id=<?= $id_grupo ?>&accion=remover&id_alumno=<?= $alumno['id_alumno'] ?>&_token=<?= generar_csrf_token() ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('¿Remover este alumno del grupo?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox"></i> No hay alumnos inscritos
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Alumnos Disponibles -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-plus-circle"></i> Alumnos Disponibles</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Alumno</th>
                                <th>Email</th>
                                <th style="width: 15%;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $disponibles = array_filter($todos_alumnos, function($alumno) use ($ids_inscritos) {
                                return !in_array($alumno['id_alumno'], $ids_inscritos);
                            });
                            
                            if (!empty($disponibles)): 
                            ?>
                                <?php foreach ($disponibles as $alumno): ?>
                                    <tr>
                                        <td><?= escapar($alumno['nombre']) ?></td>
                                        <td><small><?= escapar($alumno['email']) ?></small></td>
                                        <td>
                                            <a href="alumnos.php?id=<?= $id_grupo ?>&accion=agregar&id_alumno=<?= $alumno['id_alumno'] ?>&_token=<?= generar_csrf_token() ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="bi bi-plus"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox"></i> No hay alumnos disponibles
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Información del Grupo -->
    <div class="card mt-4">
        <div class="card-header bg-secondary text-white">
            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Información del Grupo</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <strong>Código:</strong> <?= escapar($grupo['codigo_grupo']) ?><br>
                    <strong>Nombre:</strong> <?= escapar($grupo['nombre']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Materia:</strong> <?= escapar($grupo['materia_nombre'] ?? 'N/A') ?><br>
                    <strong>Docente:</strong> <?= escapar($grupo['docente_nombre'] ?? 'Sin asignar') ?>
                </div>
                <div class="col-md-3">
                    <strong>Año:</strong> <?= $grupo['año'] ?><br>
                    <strong>Semestre:</strong> <?= $grupo['semestre'] ?>
                </div>
                <div class="col-md-3">
                    <strong>Total Alumnos:</strong> <?= count($alumnos_inscritos) ?><br>
                    <strong>Estado:</strong> <?= badge_estado($grupo['estado']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
