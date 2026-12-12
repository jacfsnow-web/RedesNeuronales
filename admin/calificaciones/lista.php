<?php
/**
 * ============================================================================
 * LISTA DE CALIFICACIONES (ADMIN)
 * ============================================================================
 * Archivo: admin/calificaciones/lista.php
 * Descripcion: Lista paginada de todas las calificaciones del sistema con
 *              filtros, estadisticas globales y acciones de gestion.
 * Acceso: Solo administradores
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/CalificacionesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';

// Paginacion
$pagina = obtener_pagina_actual(1);
$por_pagina = 15;

// Filtros
$filtros = [
    'alumno' => $_GET['alumno'] ?? '',
    'docente' => $_GET['docente'] ?? '',
    'grupo' => $_GET['grupo'] ?? '',
    'materia' => $_GET['materia'] ?? '',
    'estado' => $_GET['estado'] ?? '',
    'unidad' => $_GET['unidad'] ?? ''
];

// Buscador general (aplica a alumno)
if (!empty($_GET['buscar'])) {
    $filtros['alumno'] = $_GET['buscar'];
}

// Obtener lista y estadisticas
$resultado = CalificacionesController::obtener_lista($pagina, $por_pagina, $filtros);
$calificaciones = $resultado['calificaciones'];
$paginator = $resultado['paginator'];
$estadisticas = CalificacionesController::obtener_estadisticas_globales();

require_once '../../includes/header.php';
?>

<style>
    .admin-navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .admin-accent { color: #667eea; }
    .admin-bg { background-color: #f8f9fa; }
    .admin-sidebar { background: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
</style>

<div class="container-fluid py-4 admin-bg">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Calificaciones</li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php echo mostrar_mensaje_flash(); ?>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="admin-accent"><i class="fas fa-clipboard-list"></i> Gestion de Calificaciones</h1>
        <div>
            <a href="crear.php" class="btn btn-primary me-2">
                <i class="fas fa-plus-circle"></i> Nueva Calificacion
            </a>
            <a href="acciones.php?accion=exportar_csv&amp;<?php echo http_build_query($filtros); ?>" class="btn btn-outline-secondary">
                <i class="fas fa-file-csv"></i> Exportar CSV
            </a>
        </div>
    </div>

    <!-- Estadisticas Globales -->
    <div class="row mb-4">
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total</h6>
                    <h3 class="admin-accent"><?php echo (int)$estadisticas['total']; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h6 class="text-muted">Publicadas</h6>
                    <h3 class="text-success"><?php echo (int)$estadisticas['publicadas']; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h6 class="text-muted">Borradores</h6>
                    <h3 class="text-warning"><?php echo (int)$estadisticas['borradores']; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h6 class="text-muted">Editadas</h6>
                    <h3 class="text-info"><?php echo (int)$estadisticas['editadas']; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-12 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <h6 class="text-muted">Promedio General</h6>
                    <h3 class="admin-accent"><?php echo formatear_numero($estadisticas['promedio'], 2); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-3">
                    <label for="buscar" class="form-label">Buscar Alumno</label>
                    <input type="text" class="form-control" id="buscar" name="buscar" value="<?php echo escapar($_GET['buscar'] ?? ''); ?>" placeholder="Nombre o matricula">
                </div>
                <div class="col-md-3">
                    <label for="docente" class="form-label">Docente</label>
                    <input type="text" class="form-control" id="docente" name="docente" value="<?php echo escapar($filtros['docente']); ?>" placeholder="Nombre o numero">
                </div>
                <div class="col-md-2">
                    <label for="grupo" class="form-label">Grupo</label>
                    <input type="text" class="form-control" id="grupo" name="grupo" value="<?php echo escapar($filtros['grupo']); ?>" placeholder="Codigo o nombre">
                </div>
                <div class="col-md-2">
                    <label for="materia" class="form-label">Materia</label>
                    <input type="text" class="form-control" id="materia" name="materia" value="<?php echo escapar($filtros['materia']); ?>" placeholder="Nombre o codigo">
                </div>
                <div class="col-md-1">
                    <label for="unidad" class="form-label">Unidad</label>
                    <input type="number" class="form-control" id="unidad" name="unidad" value="<?php echo escapar($filtros['unidad']); ?>" min="1" max="10" placeholder="1-10">
                </div>
                <div class="col-md-1">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">Todos</option>
                        <option value="borrador" <?php echo $filtros['estado'] === 'borrador' ? 'selected' : ''; ?>>Borrador</option>
                        <option value="publicada" <?php echo $filtros['estado'] === 'publicada' ? 'selected' : ''; ?>>Publicada</option>
                        <option value="editada" <?php echo $filtros['estado'] === 'editada' ? 'selected' : ''; ?>>Editada</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filtrar
                    </button>
                    <a href="lista.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sync-alt"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Alumno</th>
                        <th>Materia</th>
                        <th>Grupo</th>
                        <th>Docente</th>
                        <th>Unidad</th>
                        <th>Calificacion</th>
                        <th>Estado</th>
                        <th>Fecha Publicacion</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($calificaciones)): ?>
                        <?php foreach ($calificaciones as $c): ?>
                            <tr>
                                <td><?php echo (int)$c['id_calificacion']; ?></td>
                                <td>
                                    <strong><?php echo escapar($c['alumno_apellido'] . ', ' . $c['alumno_nombre']); ?></strong>
                                    <small class="d-block text-muted"><?php echo escapar($c['numero_matricula']); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar($c['nombre_materia']); ?>
                                    <small class="d-block text-muted"><?php echo escapar($c['codigo_materia']); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar($c['codigo_grupo']); ?>
                                    <small class="d-block text-muted"><?php echo escapar($c['nombre_grupo']); ?></small>
                                </td>
                                <td>
                                    <?php echo escapar($c['docente_apellido'] . ', ' . $c['docente_nombre']); ?>
                                    <small class="d-block text-muted"><?php echo escapar($c['numero_empleado']); ?></small>
                                </td>
                                <td><?php echo (int)$c['unidad']; ?></td>
                                <td>
                                    <strong><?php echo formatear_numero($c['calificacion'], 2); ?></strong>
                                </td>
                                <td>
                                    <?php if ($c['estado'] === 'borrador'): ?>
                                        <span class="badge bg-warning text-dark">Borrador</span>
                                    <?php elseif ($c['estado'] === 'publicada'): ?>
                                        <span class="badge bg-success">Publicada</span>
                                    <?php elseif ($c['estado'] === 'editada'): ?>
                                        <span class="badge bg-info text-dark">Editada</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?php echo escapar($c['estado']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo !empty($c['fecha_publicacion']) ? formatear_fecha_corta($c['fecha_publicacion']) : '—'; ?>
                                </td>
                                <td class="text-center">
                                    <a href="ver.php?id=<?php echo (int)$c['id_calificacion']; ?>" class="btn btn-sm btn-info" title="Ver">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo (int)$c['id_calificacion']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    <a href="acciones.php?accion=eliminar&amp;id=<?php echo (int)$c['id_calificacion']; ?>&amp;csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('Esta seguro de eliminar esta calificacion? Esta accion no se puede deshacer.');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                No se encontraron calificaciones con los filtros aplicados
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
