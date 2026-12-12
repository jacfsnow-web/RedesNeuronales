<?php
/**
 * ============================================================================
 * LISTA DE INSCRIPCIONES
 * ============================================================================
 * Archivo: admin/inscripciones/lista.php
 * Descripcion: Lista paginada de inscripciones de alumnos a grupos
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/InscripcionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Obtener parametros
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$filtros = [
    'alumno' => $_GET['alumno'] ?? '',
    'grupo' => $_GET['grupo'] ?? '',
    'materia' => $_GET['materia'] ?? '',
    'estado' => $_GET['estado'] ?? ''
];

// Obtener inscripciones
$resultado = InscripcionesController::obtener_lista($pagina, 10, $filtros);
$inscripciones = $resultado['inscripciones'];
$paginator = $resultado['paginator'];
$estadisticas = InscripcionesController::obtener_estadisticas();

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item active">Inscripciones</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <!-- Header con titulo y botones -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion de Inscripciones</h1>
        <div>
            <a href="crear.php" class="btn btn-primary me-2">
                <i class="fas fa-plus-circle"></i> Nueva Inscripcion
            </a>
            <a href="acciones.php?accion=exportar" class="btn btn-outline-secondary">
                <i class="fas fa-download"></i> Exportar CSV
            </a>
        </div>
    </div>

    <!-- Tarjetas de Estadisticas -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Inscripciones</h5>
                    <h2 class="text-primary"><?php echo (int)$estadisticas['total']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Inscritos</h5>
                    <h2 class="text-success"><?php echo (int)$estadisticas['inscritos']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Retirados</h5>
                    <h2 class="text-warning"><?php echo (int)$estadisticas['retirados']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Grupos Llenos</h5>
                    <h2 class="text-danger"><?php echo (int)$estadisticas['grupos_llenos']; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario de busqueda y filtros -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-3">
                    <label for="alumno" class="form-label">Alumno</label>
                    <input type="text" class="form-control" id="alumno" name="alumno" value="<?php echo escapar($filtros['alumno']); ?>" placeholder="Nombre o matricula">
                </div>
                <div class="col-md-3">
                    <label for="grupo" class="form-label">Grupo</label>
                    <input type="text" class="form-control" id="grupo" name="grupo" value="<?php echo escapar($filtros['grupo']); ?>" placeholder="Codigo o nombre">
                </div>
                <div class="col-md-3">
                    <label for="materia" class="form-label">Materia</label>
                    <input type="text" class="form-control" id="materia" name="materia" value="<?php echo escapar($filtros['materia']); ?>" placeholder="Nombre o codigo">
                </div>
                <div class="col-md-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">-- Todos los estados --</option>
                        <option value="inscrito" <?php echo $filtros['estado'] === 'inscrito' ? 'selected' : ''; ?>>Inscrito</option>
                        <option value="retirado" <?php echo $filtros['estado'] === 'retirado' ? 'selected' : ''; ?>>Retirado</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="lista.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sync-alt"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Inscripciones -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Alumno</th>
                        <th>Matricula</th>
                        <th>Grupo</th>
                        <th>Materia</th>
                        <th>Fecha Inscripcion</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($inscripciones)): ?>
                        <?php foreach ($inscripciones as $ins): ?>
                            <tr>
                                <td><?php echo (int)$ins['id_grupo_alumno']; ?></td>
                                <td>
                                    <strong><?php echo escapar($ins['alumno_apellido'] . ', ' . $ins['alumno_nombre']); ?></strong>
                                </td>
                                <td><?php echo escapar($ins['numero_matricula']); ?></td>
                                <td>
                                    <strong><?php echo escapar($ins['codigo_grupo']); ?></strong>
                                    <small class="d-block text-muted"><?php echo escapar($ins['nombre_grupo']); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar($ins['nombre_materia']); ?>
                                    <small class="d-block text-muted"><?php echo escapar($ins['codigo_materia']); ?></small>
                                </td>
                                <td><?php echo formatear_fecha($ins['fecha_inscripcion'], 'd/m/Y'); ?></td>
                                <td>
                                    <?php if ($ins['estado'] === 'inscrito'): ?>
                                        <span class="badge bg-success text-white">Inscrito</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary text-white">Retirado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="ver.php?id=<?php echo (int)$ins['id_grupo_alumno']; ?>" class="btn btn-sm btn-info" title="Ver">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo (int)$ins['id_grupo_alumno']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    <a href="acciones.php?accion=eliminar&id=<?php echo (int)$ins['id_grupo_alumno']; ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('Esta seguro de eliminar esta inscripcion?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No hay inscripciones registradas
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
        <div class="text-center text-muted small mt-2">
            <?php echo $paginator->obtener_info_texto(); ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
