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

$errores = [];
$datos = [];

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Error de seguridad: CSRF token invalido');
    }

    // Obtener datos
    $datos = [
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

    // Validar
    if (es_vacio($datos['nombre'])) {
        $errores[] = 'El nombre es requerido';
    }
    if (es_vacio($datos['apellido'])) {
        $errores[] = 'El apellido es requerido';
    }
    if (es_vacio($datos['email'])) {
        $errores[] = 'El email es requerido';
    } elseif (!es_email_valido($datos['email'])) {
        $errores[] = 'El email no es valido';
    }
    if (es_vacio($datos['usuario'])) {
        $errores[] = 'El usuario es requerido';
    }
    if (es_vacio($datos['password'])) {
        $errores[] = 'La contrasena es requerida';
    }
    if (es_vacio($datos['matricula'])) {
        $errores[] = 'La matricula es requerida';
    }
    if (es_vacio($datos['carrera'])) {
        $errores[] = 'La carrera es requerida';
    }
    if (es_vacio($datos['semestre']) || !is_numeric($datos['semestre'])) {
        $errores[] = 'El semestre es requerido y debe ser un numero';
    }

    // Crear si no hay errores
    if (empty($errores)) {
        $resultado = EstudiantesController::crear($datos);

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
            <li class="breadcrumb-item"><a href="lista.php">Estudiantes</a></li>
            <li class="breadcrumb-item active">Nuevo Estudiante</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <!-- Formulario -->
            <div class="card">
                <div class="card-header">
                    <h4>Crear Nuevo Estudiante</h4>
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
                                    <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" value="<?php echo escapar($datos['nombre'] ?? ''); ?>" placeholder="ej: Carlos" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="apellido" class="form-label">Apellido <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="apellido" name="apellido" maxlength="100" value="<?php echo escapar($datos['apellido'] ?? ''); ?>" placeholder="ej: Lopez" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?php echo escapar($datos['email'] ?? ''); ?>" placeholder="ej: correo@universidad.edu" required>
                                    <small class="form-text text-muted">Debe ser unico</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuario" class="form-label">Usuario <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="usuario" name="usuario" maxlength="50" value="<?php echo escapar($datos['usuario'] ?? ''); ?>" placeholder="ej: alumno1" required>
                                    <small class="form-text text-muted">Debe ser unico, entre 3 y 50 caracteres</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Contrasena <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Minimo 8 caracteres" required>
                            <small class="form-text text-muted">Debe contener mayuscula, minuscula, numero y caracter especial</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="numero_matricula" class="form-label">Numero de Matricula <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="numero_matricula" name="numero_matricula" maxlength="50" value="<?php echo escapar($datos['matricula'] ?? ''); ?>" placeholder="ej: ALU001" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="carrera" class="form-label">Carrera <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="carrera" name="carrera" maxlength="100" value="<?php echo escapar($datos['carrera'] ?? ''); ?>" placeholder="ej: Ingenieria en Sistemas" required>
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
                                <i class="bi bi-check-circle"></i> Crear Estudiante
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
                    <h5>Informacion</h5>
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Requisitos del Usuario:</h6>
                    <ul class="small">
                        <li>Nombre y apellido requeridos</li>
                        <li>Email valido y unico</li>
                        <li>Usuario unico (3-50 caracteres)</li>
                        <li>Contrasena segura (8+ caracteres)</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Requisitos Academicos:</h6>
                    <ul class="small">
                        <li>Matricula unica requerida</li>
                        <li>Carrera requerida</li>
                        <li>Semestre entre 1 y 12</li>
                        <li>Fecha de ingreso opcional</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3">Notas:</h6>
                    <ul class="small">
                        <li>Se creara automaticamente el usuario con rol 'alumno'</li>
                        <li>El estado inicial sera 'activo'</li>
                        <li>La contrasena se almacenara de forma segura</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
