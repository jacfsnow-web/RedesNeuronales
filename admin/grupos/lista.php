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
require_once '../../includes/pagination.php';

$pagina = (int)($_GET['pagina'] ?? 1);
$busqueda = $_GET['busqueda'] ?? '';
$id_materia = $_GET['id_materia'] ?? '';
$estado = $_GET['estado'] ?? '';

$filtros = [
    'busqueda' => $busqueda,
    'id_materia' => $id_materia ?: null,
    'estado' => $estado ?: null
];

$resultado = GruposController::obtener_lista($pagina, 10, $filtros);
$grupos = $resultado['grupos'];
$paginator = $resultado['paginator'];

$stats = GruposController::obtener_estadisticas();

// Obtener lista de materias para filtro
$bd = ConexionBD::obtener_instancia();
$materias = $bd->ejecutar("SELECT id_materia, codigo_materia, nombre FROM materias WHERE estado = 'activo' ORDER BY nombre");

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Grupos</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Gestión de Grupos</h1>
        <a href="crear.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nuevo Grupo
        </a>
    </div>

    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6 class="card-title">Total de Grupos</h6>
                    <h3><?= $stats['total'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6 class="card-title">Activos</h6>
                    <h3><?= $stats['activos'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6 class="card-title">Inactivos</h6>
                    <h3><?= $stats['inactivos'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6 class="card-title">Exportar</h6>
                    <a href="acciones.php?accion=exportar<?= ($busqueda ? '&busqueda=' . urlencode($busqueda) : '') ?><?= ($id_materia ? '&id_materia=' . urlencode($id_materia) : '') ?>" class="btn btn-light btn-sm">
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
                <div class="col-md-4">
                    <label for="busqueda" class="form-label">Buscar</label>
                    <input type="text" class="form-control" id="busqueda" name="busqueda" placeholder="Código o nombre..." value="<?= escapar($busqueda) ?>">
                </div>
                <div class="col-md-4">
                    <label for="id_materia" class="form-label">Materia</label>
                    <select class="form-select" id="id_materia" name="id_materia">
                        <option value="">Todas las materias</option>
                        <?php foreach ($materias as $materia): ?>
                            <option value="<?= $materia['id_materia'] ?>" <?= $id_materia === (string)$materia['id_materia'] ? 'selected' : '' ?>>
                                <?= escapar($materia['codigo_materia'] . ' - ' . $materia['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">Todos los estados</option>
                        <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Grupos -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">ID</th>
                        <th style="width: 15%;">Código</th>
                        <th style="width: 20%;">Nombre</th>
                        <th style="width: 15%;">Materia</th>
                        <th style="width: 10%;">Período</th>
                        <th style="width: 10%;">Estado</th>
                        <th style="width: 20%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($grupos)): ?>
                        <?php foreach ($grupos as $grupo): ?>
                            <tr>
                                <td>#<?= $grupo['id_grupo'] ?></td>
                                <td><strong><?= escapar($grupo['codigo_grupo']) ?></strong></td>
                                <td><?= escapar($grupo['nombre']) ?></td>
                                <td><?= escapar($grupo['materia_nombre'] ?? 'N/A') ?></td>
                                <td class="text-center"><?= $grupo['año'] ?> - S<?= $grupo['semestre'] ?></td>
                                <td><?= badge_estado($grupo['estado']) ?></td>
                                <td>
                                    <a href="ver.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-sm btn-info" title="Ver">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="alumnos.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-sm btn-secondary" title="Alumnos">
                                        <i class="bi bi-people"></i>
                                    </a>
                                    <a href="editar.php?id=<?= $grupo['id_grupo'] ?>" class="btn btn-sm btn-warning" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmar_eliminar(<?= $grupo['id_grupo'] ?>, '<?= escapar($grupo['nombre']) ?>')" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox"></i> No hay grupos registrados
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
            <?= $paginator->obtener_html('lista.php', ['busqueda' => $busqueda, 'id_materia' => $id_materia, 'estado' => $estado]) ?>
        </nav>
    <?php endif; ?>
</div>

<script>
function confirmar_eliminar(id, nombre) {
    if (confirm(`¿Está seguro que desea eliminar el grupo "${nombre}"?`)) {
        window.location.href = `acciones.php?accion=eliminar&id=${id}`;
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>
