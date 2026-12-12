<?php
/**
 * ============================================================================
 * PERFIL DE USUARIO
 * ============================================================================
 * Archivo: perfil.php
 * Descripcion: Perfil editable para cualquier usuario autenticado
 * Acceso: Cualquier rol autenticado
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/helpers.php';

$id_usuario = $_SESSION['id_usuario'];
$rol = $_SESSION['rol'];

// Obtener datos del usuario
$sql = "SELECT * FROM usuarios WHERE id_usuario = ?";
$usuario = ConexionBD::obtener_fila($sql, [$id_usuario]);

// Datos especificos del rol
$datos_rol = null;
if ($rol === 'docente') {
    $sql = "SELECT * FROM docentes WHERE id_usuario = ?";
    $datos_rol = ConexionBD::obtener_fila($sql, [$id_usuario]);
} elseif ($rol === 'alumno') {
    $sql = "SELECT * FROM alumnos WHERE id_usuario = ?";
    $datos_rol = ConexionBD::obtener_fila($sql, [$id_usuario]);
}

$titulo_pagina = 'Mi Perfil';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo ($rol === 'administrador') ? 'admin/dashboard.php' : (($rol === 'docente') ? 'docente/dashboard.php' : 'alumno/dashboard.php'); ?>">Dashboard</a></li>
            <li class="breadcrumb-item active">Mi Perfil</li>
        </ol>
    </nav>

    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header"><strong><i class="fas fa-user-circle"></i> Mi Perfil</strong></div>
                <div class="card-body">
                    <form method="POST" action="perfil/actualizar.php">
                        <?php echo campo_csrf(); ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre</label>
                                <input type="text" name="nombre" class="form-control" value="<?php echo escapar($usuario['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido</label>
                                <input type="text" name="apellido" class="form-control" value="<?php echo escapar($usuario['apellido'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo escapar($usuario['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Usuario</label>
                                <input type="text" class="form-control" value="<?php echo escapar($usuario['usuario'] ?? ''); ?>" readonly disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Rol</label>
                                <input type="text" class="form-control" value="<?php echo escapar(nombre_rol($rol)); ?>" readonly disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Estado</label>
                                <input type="text" class="form-control" value="<?php echo escapar($usuario['estado'] ?? ''); ?>" readonly disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha de Creacion</label>
                                <input type="text" class="form-control" value="<?php echo formatear_fecha($usuario['fecha_creacion'] ?? ''); ?>" readonly disabled>
                            </div>
                        </div>

                        <?php if ($datos_rol): ?>
                            <hr>
                            <h6 class="mb-3 text-muted">Informacion <?php echo ($rol === 'docente') ? 'Docente' : 'de Estudiante'; ?></h6>
                            <div class="row">
                                <?php if ($rol === 'docente'): ?>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">No. Empleado</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['numero_empleado'] ?? ''); ?>" readonly disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Departamento</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['departamento'] ?? ''); ?>" readonly disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Especialidad</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['especialidad'] ?? ''); ?>" readonly disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Telefono</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['telefono'] ?? ''); ?>" readonly disabled>
                                    </div>
                                <?php else: ?>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">No. Matricula</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['numero_matricula'] ?? ''); ?>" readonly disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carrera</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['carrera'] ?? ''); ?>" readonly disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Semestre</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['semestre'] ?? ''); ?>" readonly disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Telefono</label>
                                        <input type="text" class="form-control" value="<?php echo escapar($datos_rol['telefono'] ?? ''); ?>" readonly disabled>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Cambios</button>
                            <a href="cambiar_password.php" class="btn btn-outline-warning"><i class="fas fa-key"></i> Cambiar Contraseña</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
