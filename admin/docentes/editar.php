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

// Obtener ID
$id_docente = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$docente = DocentesController::obtener_por_id($id_docente);

if (!$docente) {
    redirigir_con_mensaje('lista.php', 'El docente no existe', 'danger');
}

$errores = [];
$datos = $docente;

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token inválido');
    }

    // Obtener datos del tab activo
    $tab = $_POST['tab'] ?? 'personales';
    
    $datos_nuevos = [];
    
    if ($tab === 'personales') {
        $datos_nuevos = [
            'nombre' => $_POST['nombre'] ?? '',
            'apellido' => $_POST['apellido'] ?? '',
            'email' => $_POST['email'] ?? '',
            'usuario' => $_POST['usuario'] ?? '',
            'estado' => $_POST['estado'] ?? ''
        ];
    } elseif ($tab === 'academicos') {
        $datos_nuevos = [
            'numero_empleado' => $_POST['numero_empleado'] ?? '',
            'departamento' => $_POST['departamento'] ?? '',
            'especialidad' => $_POST['especialidad'] ?? '',
            'telefono' => $_POST['telefono'] ?? '',
            'fecha_contratacion' => $_POST['fecha_contratacion'] ?? ''
        ];
    } elseif ($tab === 'seguridad') {
        if (!empty($_POST['password'])) {
            $datos_nuevos = [
                'password' => $_POST['password']
            ];
        } else {
            $errores[] = 'La contraseña es requerida para actualizar';
        }
    }

    // Actualizar si no hay errores
    if (empty($errores) && !empty($datos_nuevos)) {
        $resultado = DocentesController::actualizar($id_docente, $datos_nuevos);
        
        if ($resultado['exito']) {
            redirigir_con_mensaje('editar.php?id=' . $id_docente, $resultado['mensaje'], 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }

    // Mantener los datos enviados en el formulario si hay errores
    $datos = array_merge($datos, $datos_nuevos);
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Panel</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Docentes</a></li>
            <li class="breadcrumb-item active"><?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8">
            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="docenteTabs">
                <li class="nav-item">
                    <a class="nav-link active" id="personales-tab" data-bs-toggle="tab" href="#personales">Datos Personales</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="academicos-tab" data-bs-toggle="tab" href="#academicos">Datos Académicos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="seguridad-tab" data-bs-toggle="tab" href="#seguridad">Seguridad</a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Tab 1: Datos Personales -->
                <div id="personales" class="tab-pane fade show active">
                    <div class="card">
                        <div class="card-header">
                            <h4>Datos Personales</h4>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($errores) && ($_POST['tab'] ?? '') === 'personales'): ?>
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
                                <input type="hidden" name="tab" value="personales">

                                <div class="mb-3">
                                    <label for="id" class="form-label">ID</label>
                                    <input type="text" class="form-control" id="id" disabled value="<?php echo $docente['id_docente']; ?>">
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" value="<?php echo escapar($datos['nombre']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="apellido" class="form-label">Apellido <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="apellido" name="apellido" maxlength="100" value="<?php echo escapar($datos['apellido']); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?php echo escapar($datos['email']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="usuario" class="form-label">Usuario <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="usuario" name="usuario" maxlength="50" value="<?php echo escapar($datos['usuario']); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select class="form-select" id="estado" name="estado">
                                        <option value="activo" <?php echo $datos['estado'] === 'activo' ? 'selected' : ''; ?>>Activo</option>
                                        <option value="inactivo" <?php echo $datos['estado'] === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                    </select>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Guardar Cambios
                                    </button>
                                    <a href="lista.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Datos Académicos -->
                <div id="academicos" class="tab-pane fade">
                    <div class="card">
                        <div class="card-header">
                            <h4>Datos Académicos</h4>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($errores) && ($_POST['tab'] ?? '') === 'academicos'): ?>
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
                                <input type="hidden" name="tab" value="academicos">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="numero_empleado" class="form-label">Número de Empleado <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="numero_empleado" name="numero_empleado" maxlength="50" value="<?php echo escapar($datos['numero_empleado']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="telefono" class="form-label">Teléfono</label>
                                            <input type="text" class="form-control" id="telefono" name="telefono" maxlength="20" value="<?php echo escapar($datos['telefono'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="departamento" class="form-label">Departamento</label>
                                            <input type="text" class="form-control" id="departamento" name="departamento" maxlength="100" value="<?php echo escapar($datos['departamento'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="especialidad" class="form-label">Especialidad</label>
                                            <input type="text" class="form-control" id="especialidad" name="especialidad" maxlength="100" value="<?php echo escapar($datos['especialidad'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="fecha_contratacion" class="form-label">Fecha de Contratación</label>
                                    <input type="date" class="form-control" id="fecha_contratacion" name="fecha_contratacion" value="<?php echo escapar($datos['fecha_contratacion'] ?? ''); ?>">
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Guardar Cambios
                                    </button>
                                    <a href="lista.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Seguridad -->
                <div id="seguridad" class="tab-pane fade">
                    <div class="card">
                        <div class="card-header">
                            <h4>Cambiar Contraseña</h4>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($errores) && ($_POST['tab'] ?? '') === 'seguridad'): ?>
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
                                <input type="hidden" name="tab" value="seguridad">

                                <div class="mb-3">
                                    <label for="password" class="form-label">Nueva Contraseña <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Mínimo 8 caracteres" required>
                                    <small class="form-text text-muted">Debe contener mayúscula, minúscula, número y carácter especial</small>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Actualizar Contraseña
                                    </button>
                                    <a href="lista.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Lateral -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Datos del Docente</h5>
                </div>
                <div class="card-body small">
                    <p><strong>ID:</strong> <?php echo $docente['id_docente']; ?></p>
                    <p><strong>Nombre:</strong> <?php echo escapar($docente['nombre'] . ' ' . $docente['apellido']); ?></p>
                    <p><strong>Email:</strong> <?php echo escapar($docente['email']); ?></p>
                    <p><strong>Usuario:</strong> <?php echo escapar($docente['usuario']); ?></p>
                    <p><strong>Estado:</strong> <?php echo badge_estado($docente['estado']); ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Acciones Rápidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="ver.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-info btn-sm">
                        <i class="bi bi-eye"></i> Ver Detalles
                    </a>
                    <a href="asignaciones.php?id=<?php echo $docente['id_docente']; ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-journal-bookmark"></i> Ver Asignaciones
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo $docente['id_docente']; ?>&estado=<?php echo $docente['estado'] === 'activo' ? 'inactivo' : 'activo'; ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-toggle-on"></i> <?php echo $docente['estado'] === 'activo' ? 'Desactivar' : 'Activar'; ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo $docente['id_docente']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Está seguro de eliminar este docente?');">
                        <i class="bi bi-trash"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
