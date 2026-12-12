<?php

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/EstudiantesController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

// Obtener ID
$id_alumno = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$estudiante = EstudiantesController::obtener_por_id($id_alumno);

if (!$estudiante) {
    redirigir_con_mensaje('lista.php', 'El estudiante no existe', 'danger');
}

$errores = [];
$datos = $estudiante;

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    $tab_enviada = $_POST['tab'] ?? 'personales';

    // Obtener datos
    $datos_nuevos = [
        'nombre' => $_POST['nombre'] ?? '',
        'apellido' => $_POST['apellido'] ?? '',
        'email' => $_POST['email'] ?? '',
        'usuario' => $_POST['usuario'] ?? '',
        'password' => $_POST['password'] ?? '',
        'matricula' => $_POST['numero_matricula'] ?? '',
        'carrera' => $_POST['carrera'] ?? '',
        'semestre' => $_POST['semestre'] ?? '',
        'telefono' => $_POST['telefono'] ?? '',
        'fecha_ingreso' => $_POST['fecha_ingreso'] ?? ''
    ];

    // Validar segun tab
    if ($tab_enviada === 'personales') {
        if (es_vacio($datos_nuevos['nombre'])) {
            $errores[] = 'El nombre es requerido';
        }
        if (es_vacio($datos_nuevos['apellido'])) {
            $errores[] = 'El apellido es requerido';
        }
        if (es_vacio($datos_nuevos['email'])) {
            $errores[] = 'El email es requerido';
        } elseif (!es_email_valido($datos_nuevos['email'])) {
            $errores[] = 'El email no es valido';
        }
        if (es_vacio($datos_nuevos['usuario'])) {
            $errores[] = 'El usuario es requerido';
        }
    } elseif ($tab_enviada === 'academicos') {
        if (es_vacio($datos_nuevos['matricula'])) {
            $errores[] = 'La matricula es requerida';
        }
        if (es_vacio($datos_nuevos['carrera'])) {
            $errores[] = 'La carrera es requerida';
        }
        if (es_vacio($datos_nuevos['semestre']) || !is_numeric($datos_nuevos['semestre'])) {
            $errores[] = 'El semestre es requerido y debe ser un numero';
        }
    }

    // Actualizar si no hay errores
    if (empty($errores)) {
        $resultado = EstudiantesController::actualizar($id_alumno, $datos_nuevos);

        if ($resultado['exito']) {
            redirigir_con_mensaje('editar.php?id=' . $id_alumno, $resultado['mensaje'], 'success');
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
            <li class="breadcrumb-item"><a href="lista.php">Estudiantes</a></li>
            <li class="breadcrumb-item active"><?php echo escapar($estudiante['apellido'] . ', ' . $estudiante['nombre']); ?></li>
        </ol>
    </nav>

    <!-- Mensajes Flash -->
    <?php mostrar_mensaje_flash(); ?>

    <div class="row">
        <div class="col-lg-8">
            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="estudianteTabs">
                <li class="nav-item">
                    <a class="nav-link active" id="datos-personales-tab" data-bs-toggle="tab" href="#datos-personales">Datos Personales</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="datos-academicos-tab" data-bs-toggle="tab" href="#datos-academicos">Datos Academicos</a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Tab 1: Datos Personales -->
                <div id="datos-personales" class="tab-pane fade show active">
                    <div class="card">
                        <div class="card-header">
                            <h4>Datos Personales</h4>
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
                                <input type="hidden" name="tab" value="personales">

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
                                    <label for="password" class="form-label">Nueva Contrasena <small class="text-muted">(dejar en blanco para no cambiar)</small></label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Minimo 8 caracteres">
                                    <small class="form-text text-muted">Debe contener mayuscula, minuscula, numero y caracter especial</small>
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

                <!-- Tab 2: Datos Academicos -->
                <div id="datos-academicos" class="tab-pane fade">
                    <div class="card">
                        <div class="card-header">
                            <h4>Datos Academicos</h4>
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
                                <input type="hidden" name="tab" value="academicos">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="numero_matricula" class="form-label">Numero de Matricula <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="numero_matricula" name="numero_matricula" maxlength="50" value="<?php echo escapar($datos['matricula']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="carrera" class="form-label">Carrera <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="carrera" name="carrera" maxlength="100" value="<?php echo escapar($datos['carrera']); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="semestre" class="form-label">Semestre <span class="text-danger">*</span></label>
                                            <select class="form-select" id="semestre" name="semestre" required>
                                                <option value="">-- Seleccione --</option>
                                                <?php for ($s = 1; $s <= 12; $s++): ?>
                                                    <option value="<?php echo $s; ?>" <?php echo ($datos['semestre'] ?? '') == (string)$s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="telefono" class="form-label">Telefono</label>
                                            <input type="text" class="form-control" id="telefono" name="telefono" maxlength="20" value="<?php echo escapar($datos['telefono'] ?? ''); ?>" placeholder="ej: 555-0100">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="fecha_ingreso" class="form-label">Fecha de Ingreso</label>
                                            <input type="date" class="form-control" id="fecha_ingreso" name="fecha_ingreso" value="<?php echo escapar($datos['fecha_ingreso'] ?? ''); ?>">
                                        </div>
                                    </div>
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
            </div>
        </div>

        <!-- Panel Lateral -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Datos</h5>
                </div>
                <div class="card-body small">
                    <p><strong>ID:</strong> <?php echo $estudiante['id_alumno']; ?></p>
                    <p><strong>Matricula:</strong> <?php echo escapar($estudiante['numero_matricula']); ?></p>
                    <p><strong>Usuario:</strong> <?php echo escapar($estudiante['usuario']); ?></p>
                    <p><strong>Estado:</strong> <?php echo badge_estado($estudiante['estado']); ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Acciones Rapidas</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <a href="ver.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-info btn-sm">
                        <i class="bi bi-eye"></i> Ver Detalles
                    </a>
                    <a href="inscripciones.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-success btn-sm">
                        <i class="bi bi-journal-text"></i> Inscripciones
                    </a>
                    <a href="calificaciones.php?id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-clipboard-data"></i> Calificaciones
                    </a>
                    <a href="acciones.php?accion=cambiar_estado&id=<?php echo $estudiante['id_alumno']; ?>&estado=<?php echo $estudiante['estado'] === 'activo' ? 'inactivo' : 'activo'; ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-toggle-on"></i> <?php echo $estudiante['estado'] === 'activo' ? 'Desactivar' : 'Activar'; ?>
                    </a>
                    <a href="acciones.php?accion=eliminar&id=<?php echo $estudiante['id_alumno']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Esta seguro de eliminar este estudiante?');">
                        <i class="bi bi-trash"></i> Eliminar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
