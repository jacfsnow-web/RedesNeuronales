<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/EstudiantesController.php';
require_once '../../includes/helpers.php';

// Obtener parametros
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$filtros = [
    'busqueda' => $_GET['busqueda'] ?? '',
    'carrera' => $_GET['carrera'] ?? '',
    'semestre' => $_GET['semestre'] ?? '',
    'estado' => $_GET['estado'] ?? ''
];

// Obtener estudiantes
$resultado = EstudiantesController::obtener_lista($pagina, 10, $filtros);
$estudiantes = $resultado['estudiantes'];
$paginator = $resultado['paginator'];
$estadisticas = EstudiantesController::obtener_estadisticas();

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item active">Estudiantes</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <!-- Header con titulo y boton -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion de Estudiantes</h1>
        <div>
            <a href="crear.php" class="btn btn-primary me-2">
                <i class="bi bi-plus-circle"></i> Nuevo Estudiante
            </a>
            <a href="acciones.php?accion=exportar" class="btn btn-outline-secondary">
                <i class="bi bi-download"></i> Exportar CSV
            </a>
        </div>
    </div>

    <!-- Tarjetas de Estadisticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Estudiantes</h5>
                    <h2 class="text-primary"><?php echo $estadisticas['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Activos</h5>
                    <h2 class="text-success"><?php echo $estadisticas['activos']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Inactivos</h5>
                    <h2 class="text-warning"><?php echo $estadisticas['inactivos']; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario de busqueda y filtros -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-3">
                    <label for="busqueda" class="form-label">Buscar por nombre, email o matricula</label>
                    <input type="text" class="form-control" id="busqueda" name="busqueda" value="<?php echo escapar($filtros['busqueda']); ?>" placeholder="Ingrese termino de busqueda">
                </div>
                <div class="col-md-3">
                    <label for="carrera" class="form-label">Carrera</label>
                    <input type="text" class="form-control" id="carrera" name="carrera" value="<?php echo escapar($filtros['carrera']); ?>" placeholder="Filtrar por carrera">
                </div>
                <div class="col-md-2">
                    <label for="semestre" class="form-label">Semestre</label>
                    <select class="form-select" id="semestre" name="semestre">
                        <option value="">-- Todos --</option>
                        <?php for ($s = 1; $s <= 12; $s++): ?>
                            <option value="<?php echo $s; ?>" <?php echo $filtros['semestre'] == (string)$s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">-- Todos --</option>
                        <option value="activo" <?php echo $filtros['estado'] === 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo $filtros['estado'] === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="lista.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Estudiantes -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre Completo</th>
                        <th>Email</th>
                        <th>Usuario</th>
                        <th>Matricula</th>
                        <th>Carrera</th>
                        <th>Semestre</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($estudiantes)): ?>
                        <?php foreach ($estudiantes as $estudiante): ?>
                            <tr>
                                <td><?php echo $estudiante['id_alumno']; ?></td>
                                <td>
                                    <strong><?php echo escapar($estudiante['apellido'] . ', ' . $estudiante['nombre']); ?></strong>
                                </td>
                                <td><?php echo escapar($estudiante['email']); ?></td>
                                <td><?php echo escapar($estudiante['usuario']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo escapar($estudiante['numero_matricula']); ?></span></td>
                                <td><?php echo escapar($estudiante['carrera']); ?></td>
                                <td><span class="badge bg-info"><?php echo $estudiante['semestre']; ?></span></td>
                                <td><?php echo badge_estado($estudiante['estado']); ?></td>
                                <td>
                                    <a href="ver.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-sm btn-info" title="Ver">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="inscripciones.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-sm btn-success" title="Inscripciones">
                                        <i class="bi bi-journal-text"></i>
                                    </a>
                                    <a href="calificaciones.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-sm btn-primary" title="Calificaciones">
                                        <i class="bi bi-clipboard-data"></i>
                                    </a>
                                    <a href="acciones.php?accion=eliminar&id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('Esta seguro de eliminar este estudiante?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                No hay estudiantes registrados
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginacion -->
    <?php if ($paginator && $paginator->obtener_total_paginas() > 1): ?>
        <nav aria-label="Paginacion" class="mt-4">
            <?php echo $paginator->obtener_html('lista.php', $filtros); ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
