<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/DocentesController.php';
require_once '../../includes/helpers.php';

// Obtener parámetros
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$filtros = [
    'nombre' => $_GET['nombre'] ?? '',
    'estado' => $_GET['estado'] ?? '',
    'departamento' => $_GET['departamento'] ?? ''
];

// Obtener docentes
$resultado = DocentesController::obtener_lista($pagina, 10, $filtros);
$docentes = $resultado['docentes'];
$paginator = $resultado['paginator'];
$estadisticas = DocentesController::obtener_estadisticas();

// Obtener departamentos para filtro
$departamentos = DocentesController::obtener_departamentos();

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item active">Docentes</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header con título y botón -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestión de Docentes</h1>
        <div>
            <a href="crear.php" class="btn btn-primary me-2">
                <i class="bi bi-plus-circle"></i> Nuevo Docente
            </a>
            <a href="acciones.php?accion=exportar" class="btn btn-outline-secondary">
                <i class="bi bi-download"></i> Exportar CSV
            </a>
        </div>
    </div>

    <!-- Tarjetas de Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Docentes</h5>
                    <h2 class="text-primary"><?php echo $estadisticas['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Activos</h5>
                    <h2 class="text-success"><?php echo $estadisticas['activos']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Inactivos</h5>
                    <h2 class="text-warning"><?php echo $estadisticas['inactivos']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Con Asignaciones</h5>
                    <h2 class="text-info"><?php echo $estadisticas['con_asignaciones']; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario de búsqueda y filtros -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-4">
                    <label for="nombre" class="form-label">Buscar por nombre, email o número de empleado</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo escapar($filtros['nombre']); ?>" placeholder="Ingrese término de búsqueda">
                </div>
                <div class="col-md-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">-- Todos los estados --</option>
                        <option value="activo" <?php echo $filtros['estado'] === 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo $filtros['estado'] === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="departamento" class="form-label">Departamento</label>
                    <select class="form-select" id="departamento" name="departamento">
                        <option value="">-- Todos los departamentos --</option>
                        <?php foreach ($departamentos as $depto): ?>
                            <option value="<?php echo escapar($depto); ?>" <?php echo $filtros['departamento'] === $depto ? 'selected' : ''; ?>>
                                <?php echo escapar($depto); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="lista.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Docentes -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre Completo</th>
                        <th>Email</th>
                        <th>Usuario</th>
                        <th>Número Empleado</th>
                        <th>Departamento</th>
                        <th>Especialidad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($docentes)): ?>
                        <?php foreach ($docentes as $docente): ?>
                            <tr>
                                <td><?php echo $docente['id_docente']; ?></td>
                                <td><strong><?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></strong></td>
                                <td><?php echo escapar($docente['email']); ?></td>
                                <td><?php echo escapar($docente['usuario']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo escapar($docente['numero_empleado']); ?></span></td>
                                <td><?php echo escapar($docente['departamento'] ?? '-'); ?></td>
                                <td><?php echo escapar($docente['especialidad'] ?? '-'); ?></td>
                                <td><?php echo badge_estado($docente['estado']); ?></td>
                                <td>
                                    <a href="ver.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-sm btn-info" title="Ver">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="asignaciones.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-sm btn-primary" title="Asignaciones">
                                        <i class="bi bi-journal-bookmark"></i>
                                    </a>
                                    <a href="acciones.php?accion=eliminar&id=<?php echo $docente['id_docente']; ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este docente?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                No hay docentes registrados
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginación -->
    <?php if ($paginator && $paginator->obtener_total_paginas() > 1): ?>
        <nav aria-label="Paginación" class="mt-4">
            <?php echo $paginator->obtener_html('lista.php', $filtros); ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
