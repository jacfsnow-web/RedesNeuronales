<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/DocentesController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$errores = [];
$datos = [];

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token inválido');
    }

    // Obtener datos
    $datos = [
        'nombre' => $_POST['nombre'] ?? '',
        'apellido' => $_POST['apellido'] ?? '',
        'email' => $_POST['email'] ?? '',
        'usuario' => $_POST['usuario'] ?? '',
        'password' => $_POST['password'] ?? '',
        'numero_empleado' => $_POST['numero_empleado'] ?? '',
        'departamento' => $_POST['departamento'] ?? '',
        'especialidad' => $_POST['especialidad'] ?? '',
        'telefono' => $_POST['telefono'] ?? '',
        'fecha_contratacion' => $_POST['fecha_contratacion'] ?? ''
    ];

    // Validar básico
    if (es_vacio($datos['nombre'])) {
        $errores[] = 'El nombre es requerido';
    }
    if (es_vacio($datos['apellido'])) {
        $errores[] = 'El apellido es requerido';
    }
    if (es_vacio($datos['email'])) {
        $errores[] = 'El email es requerido';
    }
    if (es_vacio($datos['usuario'])) {
        $errores[] = 'El usuario es requerido';
    }
    if (es_vacio($datos['password'])) {
        $errores[] = 'La contraseña es requerida';
    }
    if (es_vacio($datos['numero_empleado'])) {
        $errores[] = 'El número de empleado es requerido';
    }

    // Crear si no hay errores
    if (empty($errores)) {
        $resultado = DocentesController::crear($datos);
        
        if ($resultado['exito']) {
            redirigir_con_mensaje('lista.php', $resultado['mensaje'], 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Docentes</a></li>
            <li class="breadcrumb-item active">Nuevo Docente</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <!-- Formulario -->
            <div class="card">
                <div class="card-header">
                    <h4>Crear Nuevo Docente</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            <strong>Errores:</strong>
                            <ul class="mb-0">
                                <?php foreach ($errores as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <?php echo campo_csrf(); ?>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" value="<?php echo escapar($datos['nombre'] ?? ''); ?>" placeholder="ej: Juan" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="apellido" class="form-label">Apellido <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="apellido" name="apellido" maxlength="100" value="<?php echo escapar($datos['apellido'] ?? ''); ?>" placeholder="ej: Pérez" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?php echo escapar($datos['email'] ?? ''); ?>" placeholder="ej: juan.perez@universidad.edu" required>
                                    <small class="form-text text-muted">Debe ser único en el sistema</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuario" class="form-label">Usuario <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="usuario" name="usuario" maxlength="50" value="<?php echo escapar($datos['usuario'] ?? ''); ?>" placeholder="ej: docente1" required>
                                    <small class="form-text text-muted">Entre 3 y 50 caracteres, debe ser único</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Mínimo 8 caracteres" required>
                            <small class="form-text text-muted">Debe contener mayúscula, minúscula, número y carácter especial</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="numero_empleado" class="form-label">Número de Empleado <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="numero_empleado" name="numero_empleado" maxlength="50" value="<?php echo escapar($datos['numero_empleado'] ?? ''); ?>" placeholder="ej: DOC001" required>
                                    <small class="form-text text-muted">Debe ser único</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="text" class="form-control" id="telefono" name="telefono" maxlength="20" value="<?php echo escapar($datos['telefono'] ?? ''); ?>" placeholder="ej: 555-0101">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="departamento" class="form-label">Departamento</label>
                                    <input type="text" class="form-control" id="departamento" name="departamento" maxlength="100" value="<?php echo escapar($datos['departamento'] ?? ''); ?>" placeholder="ej: Ingeniería">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="especialidad" class="form-label">Especialidad</label>
                                    <input type="text" class="form-control" id="especialidad" name="especialidad" maxlength="100" value="<?php echo escapar($datos['especialidad'] ?? ''); ?>" placeholder="ej: Informática">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="fecha_contratacion" class="form-label">Fecha de Contratación</label>
                            <input type="date" class="form-control" id="fecha_contratacion" name="fecha_contratacion" value="<?php echo escapar($datos['fecha_contratacion'] ?? ''); ?>">
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Crear Docente
                            </button>
                            <a href="lista.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Informativo -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5>Información</h5>
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Requisitos del Usuario:</h6>
                    <ul class="small">
                        <li>Nombre y apellido obligatorios</li>
                        <li>Email válido y único</li>
                        <li>Usuario entre 3 y 50 caracteres</li>
                        <li>Usuario único en el sistema</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Requisitos de Contraseña:</h6>
                    <ul class="small">
                        <li>Mínimo 8 caracteres</li>
                        <li>Al menos una mayúscula</li>
                        <li>Al menos una minúscula</li>
                        <li>Al menos un número</li>
                        <li>Al menos un carácter especial</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Datos Académicos:</h6>
                    <ul class="small">
                        <li>Número de empleado único</li>
                        <li>Departamento opcional</li>
                        <li>Especialidad opcional</li>
                        <li>Fecha de contratación opcional</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
