<?php
/**
 * ============================================================================
 * LISTA DE USUARIOS
 * ============================================================================
 * Archivo: admin/usuarios/lista.php
 * Descripción: Página para listar todos los usuarios del sistema
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

// Verificar sesión y rol
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/UsuariosController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';
require_once '../../includes/pagination.php';

// Obtener página actual
$pagina = obtener_pagina_actual(1);
$registros_por_pagina = 10;

// Obtener filtros
$filtros = array();
if (!empty($_GET['buscar'])) {
    $filtros['nombre'] = $_GET['buscar'];
}
if (!empty($_GET['rol'])) {
    $filtros['rol'] = $_GET['rol'];
}
if (!empty($_GET['estado'])) {
    $filtros['estado'] = $_GET['estado'];
}

// Obtener datos
$resultado = UsuariosController::obtener_lista($pagina, $registros_por_pagina, $filtros);
$usuarios = $resultado['usuarios'];
$total = $resultado['total'];

// Configurar paginador
$paginator = new Paginator($total, $registros_por_pagina, $pagina);

// Título de página
$titulo_pagina = 'Gestión de Usuarios';

// Incluir header
require_once '../../includes/header.php';

?>

<div class="container-fluid py-4">
    
    <!-- BREADCRUMB -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Usuarios</li>
        </ol>
    </nav>
    
    <!-- MENSAJE FLASH -->
    <?php echo mostrar_mensaje_flash(); ?>
    
    <!-- ENCABEZADO -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="fas fa-users"></i> Gestión de Usuarios</h2>
        </div>
        <div class="col-md-6 text-end">
            <a href="crear.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nuevo Usuario
            </a>
            <a href="acciones.php?accion=exportar" class="btn btn-success">
                <i class="fas fa-download"></i> Exportar CSV
            </a>
        </div>
    </div>
    
    <!-- TARJETAS DE ESTADÍSTICAS -->
    <div class="row mb-4">
        <?php
        $stats = UsuariosController::obtener_estadisticas();
        ?>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total de Usuarios</h5>
                    <p class="card-text display-4 text-primary"><?php echo $stats['total']; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Activos</h5>
                    <p class="card-text display-4 text-success"><?php echo $stats['activos']; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Inactivos</h5>
                    <p class="card-text display-4 text-warning"><?php echo $stats['inactivos']; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Docentes</h5>
                    <p class="card-text display-4 text-info"><?php echo $stats['docentes']; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- FORMULARIO DE BÚSQUEDA Y FILTROS -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="buscar" class="form-control" placeholder="Buscar por nombre, email o usuario..."
                           value="<?php echo isset($_GET['buscar']) ? escapar($_GET['buscar']) : ''; ?>">
                </div>
                <div class="col-md-3">
                    <select name="rol" class="form-select">
                        <option value="">- Todos los roles -</option>
                        <option value="admin" <?php echo (isset($_GET['rol']) && $_GET['rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
                        <option value="docente" <?php echo (isset($_GET['rol']) && $_GET['rol'] == 'docente') ? 'selected' : ''; ?>>Docente</option>
                        <option value="alumno" <?php echo (isset($_GET['rol']) && $_GET['rol'] == 'alumno') ? 'selected' : ''; ?>>Estudiante</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="estado" class="form-select">
                        <option value="">- Todos los estados -</option>
                        <option value="activo" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- TABLA DE USUARIOS -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <strong><i class="fas fa-list"></i> Lista de Usuarios</strong>
            <span class="float-end"><?php echo $paginator->obtener_info_texto(); ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (count($usuarios) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuario</th>
                                <th>Email</th>
                                <th>Nombre</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Creado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr>
                                    <td><strong>#<?php echo $usuario['id_usuario']; ?></strong></td>
                                    <td><?php echo escapar($usuario['usuario']); ?></td>
                                    <td><?php echo escapar($usuario['email']); ?></td>
                                    <td><?php echo escapar($usuario['nombre']); ?></td>
                                    <td>
                                        <?php echo icono_rol($usuario['rol']); ?>
                                        <?php echo nombre_rol($usuario['rol']); ?>
                                    </td>
                                    <td>
                                        <?php echo badge_estado($usuario['estado']); ?>
                                    </td>
                                    <td><?php echo formatear_fecha($usuario['fecha_creacion'], 'd/m/Y'); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="ver.php?id=<?php echo $usuario['id_usuario']; ?>" 
                                               class="btn btn-sm btn-info" title="Ver detalles">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="editar.php?id=<?php echo $usuario['id_usuario']; ?>" 
                                               class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($usuario['id_usuario'] != $_SESSION['id_usuario']): ?>
                                                <a href="acciones.php?accion=eliminar&id=<?php echo $usuario['id_usuario']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('¿Estás seguro de eliminar este usuario?');"
                                                   title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-danger" disabled title="No puedes eliminar tu propio usuario">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info m-3">
                    <i class="fas fa-info-circle"></i> No hay usuarios que coincidan con los filtros aplicados.
                </div>
            <?php endif; ?>
        </div>
        <?php if ($paginator->obtener_total_paginas() > 1): ?>
            <div class="card-footer bg-light">
                <?php echo $paginator->obtener_html($_SERVER['PHP_SELF'], $filtros); ?>
            </div>
        <?php endif; ?>
    </div>
    
</div>

<?php require_once '../../includes/footer.php'; ?>
