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
require_once '../../includes/pagination.php';

$pagina = (int)($_GET['pagina'] ?? 1);
$busqueda = $_GET['busqueda'] ?? '';
$estado = $_GET['estado'] ?? '';

$filtros = [
    'busqueda' => $busqueda,
    'estado' => $estado ?: null
];

$resultado = MateriasController::obtener_lista($pagina, 10, $filtros);
$materias = $resultado['materias'];
$paginator = $resultado['paginator'];

$stats = MateriasController::obtener_estadisticas();

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Materias</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Gestión de Materias</h1>
        <a href="crear.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nueva Materia
        </a>
    </div>

    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6 class="card-title">Total de Materias</h6>
                    <h3><?= $stats['total'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6 class="card-title">Activas</h6>
                    <h3><?= $stats['activas'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6 class="card-title">Inactivas</h6>
                    <h3><?= $stats['inactivas'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6 class="card-title">Exportar</h6>
                    <a href="acciones.php?accion=exportar<?= ($busqueda ? '&busqueda=' . urlencode($busqueda) : '') ?><?= ($estado ? '&estado=' . urlencode($estado) : '') ?>" class="btn btn-light btn-sm">
                        <i class="bi bi-download"></i> CSV
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <label for="busqueda" class="form-label">Buscar</label>
                    <input type="text" class="form-control" id="busqueda" name="busqueda" placeholder="Código, nombre o descripción..." value="<?= escapar($busqueda) ?>">
                </div>
                <div class="col-md-4">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">Todos los estados</option>
                        <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Materias -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">ID</th>
                        <th style="width: 15%;">Código</th>
                        <th style="width: 25%;">Nombre</th>
                        <th style="width: 10%;">Créditos</th>
                        <th style="width: 15%;">Horas</th>
                        <th style="width: 10%;">Estado</th>
                        <th style="width: 15%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($materias)): ?>
                        <?php foreach ($materias as $materia): ?>
                            <tr>
                                <td>#<?= $materia['id_materia'] ?></td>
                                <td><strong><?= escapar($materia['codigo_materia']) ?></strong></td>
                                <td><?= escapar($materia['nombre']) ?></td>
                                <td class="text-center"><?= $materia['creditos'] ?></td>
                                <td class="text-center"><?= $materia['horas_teoricas'] ?>h T / <?= $materia['horas_practicas'] ?>h P</td>
                                <td><?= badge_estado($materia['estado']) ?></td>
                                <td>
                                    <a href="ver.php?id=<?= $materia['id_materia'] ?>" class="btn btn-sm btn-info" title="Ver">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?= $materia['id_materia'] ?>" class="btn btn-sm btn-warning" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmar_eliminar(<?= $materia['id_materia'] ?>, '<?= escapar($materia['nombre']) ?>')" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox"></i> No hay materias registradas
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginación -->
    <?php if ($paginator->obtener_paginas_proximales() !== []): ?>
        <nav class="mt-4">
            <?= $paginator->obtener_html('lista.php', ['busqueda' => $busqueda, 'estado' => $estado]) ?>
        </nav>
    <?php endif; ?>
</div>

<script>
function confirmar_eliminar(id, nombre) {
    if (confirm(`¿Está seguro que desea eliminar la materia "${nombre}"?`)) {
        window.location.href = `acciones.php?accion=eliminar&id=${id}`;
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>
