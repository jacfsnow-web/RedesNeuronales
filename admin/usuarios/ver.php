<?php
/**
 * ============================================================================
 * VER USUARIO
 * ============================================================================
 * Archivo: admin/usuarios/ver.php
 * Descripción: Página para ver detalles de un usuario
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

// Obtener ID del usuario
$id_usuario = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_usuario == 0) {
    redirigir_con_mensaje('lista.php', 'Usuario no encontrado', 'danger');
}

// Obtener datos del usuario
$usuario = UsuariosController::obtener_por_id($id_usuario);
if (!$usuario) {
    redirigir_con_mensaje('lista.php', 'Usuario no encontrado', 'danger');
}

// Título de página
$titulo_pagina = 'Ver Usuario';

// Incluir header
require_once '../../includes/header.php';

?>

<div class="container-fluid py-4">
    
    <!-- BREADCRUMB -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Usuarios</a></li>
            <li class="breadcrumb-item active">Ver</li>
        </ol>
    </nav>
    
    <!-- ENCABEZADO -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="fas fa-user"></i> <?php echo escapar($usuario['nombre']); ?></h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="editar.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Editar
            </a>
            <a href="lista.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
    
    <!-- TARJETA PRINCIPAL -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <strong><i class="fas fa-user-circle"></i> Información Personal</strong>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">ID de Usuario</label>
                            <p class="fs-5"><strong>#<?php echo $usuario['id_usuario']; ?></strong></p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Usuario</label>
                            <p class="fs-5"><strong><?php echo escapar($usuario['usuario']); ?></strong></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Email</label>
                            <p class="fs-5"><a href="mailto:<?php echo escapar($usuario['email']); ?>"><?php echo escapar($usuario['email']); ?></a></p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Nombre Completo</label>
                            <p class="fs-5"><strong><?php echo escapar($usuario['nombre']); ?></strong></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-info text-white">
                    <strong><i class="fas fa-cogs"></i> Configuración</strong>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Rol</label>
                            <p class="fs-5">
                                <?php echo icono_rol($usuario['rol']); ?>
                                <?php echo nombre_rol($usuario['rol']); ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Estado</label>
                            <p class="fs-5">
                                <?php echo badge_estado($usuario['estado']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- PANEL LATERAL -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <strong><i class="fas fa-calendar"></i> Fechas</strong>
                </div>
                <div class="card-body">
                    <label class="form-label text-muted">Creado</label>
                    <p class="mb-3">
                        <strong><?php echo formatear_fecha($usuario['fecha_creacion']); ?></strong><br>
                        <small class="text-muted"><?php echo tiempo_transcurrido($usuario['fecha_creacion']); ?></small>
                    </p>
                    
                    <label class="form-label text-muted">Última Actualización</label>
                    <p>
                        <strong><?php echo formatear_fecha($usuario['fecha_actualizacion']); ?></strong><br>
                        <small class="text-muted"><?php echo tiempo_transcurrido($usuario['fecha_actualizacion']); ?></small>
                    </p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-success text-white">
                    <strong><i class="fas fa-link"></i> Acciones Rápidas</strong>
                </div>
                <div class="card-body d-grid gap-2">
                    <a href="editar.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Editar Usuario
                    </a>
                    
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo $usuario['id_usuario']; ?>&estado=<?php echo ($usuario['estado'] == 'activo') ? 'inactivo' : 'activo'; ?>"
                       class="btn btn-<?php echo ($usuario['estado'] == 'activo') ? 'danger' : 'success'; ?>"
                       onclick="return confirm('¿Cambiar estado del usuario?');">
                        <i class="fas fa-toggle-on"></i> 
                        <?php echo ($usuario['estado'] == 'activo') ? 'Desactivar' : 'Activar'; ?>
                    </a>
                    
                    <?php if ($usuario['id_usuario'] != $_SESSION['id_usuario']): ?>
                        <a href="acciones.php?accion=eliminar&id=<?php echo $usuario['id_usuario']; ?>"
                           class="btn btn-danger"
                           onclick="return confirm('¿Eliminar este usuario? Esta acción no se puede deshacer.');">
                            <i class="fas fa-trash"></i> Eliminar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
</div>

<?php require_once '../../includes/footer.php'; ?>
