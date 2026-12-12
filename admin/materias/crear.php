<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/MateriasController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$errores = [];
$datos = $_POST;

// Procesar formulario
if ($_POST) {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['_token'] ?? '')) {
        $errores[] = "Token de seguridad inválido";
    }
    
    if (empty($errores)) {
        $resultado = MateriasController::crear($datos);
        
        if ($resultado['exito']) {
            redirigir_con_mensaje('lista.php', 'Materia creada exitosamente', 'success');
        } else {
            $errores[] = $resultado['mensaje'];
        }
    }
}

require_once '../../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Materias</a></li>
            <li class="breadcrumb-item active">Nueva Materia</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Crear Nueva Materia</h5>
                </div>
                <div class="card-body">
                    <!-- Errores -->
                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong><i class="bi bi-exclamation-circle"></i> Errores encontrados:</strong>
                            <ul class="mb-0">
                                <?php foreach ($errores as $error): ?>
                                    <li><?= escapar($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Formulario -->
                    <form method="POST">
                        <?= campo_csrf() ?>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="codigo_materia" class="form-label">Código de Materia *</label>
                                <input type="text" class="form-control" id="codigo_materia" name="codigo_materia" 
                                       placeholder="P.ej: MAT101" value="<?= escapar($datos['codigo_materia'] ?? '') ?>" 
                                       required maxlength="10">
                                <small class="text-muted">3-10 caracteres, mayúsculas y números</small>
                            </div>
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre de la Materia *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       placeholder="P.ej: Matemáticas I" value="<?= escapar($datos['nombre'] ?? '') ?>" 
                                       required maxlength="100">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" 
                                      placeholder="Descripción de la materia..." rows="3" maxlength="500"><?= escapar($datos['descripcion'] ?? '') ?></textarea>
                            <small class="text-muted">Máximo 500 caracteres</small>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="creditos" class="form-label">Créditos *</label>
                                <input type="number" class="form-control" id="creditos" name="creditos" 
                                       min="1" max="4" value="<?= escapar($datos['creditos'] ?? '3') ?>" required>
                                <small class="text-muted">Entre 1 y 4</small>
                            </div>
                            <div class="col-md-4">
                                <label for="horas_teoricas" class="form-label">Horas Teóricas *</label>
                                <input type="number" class="form-control" id="horas_teoricas" name="horas_teoricas" 
                                       min="0" max="99" value="<?= escapar($datos['horas_teoricas'] ?? '0') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="horas_practicas" class="form-label">Horas Prácticas *</label>
                                <input type="number" class="form-control" id="horas_practicas" name="horas_practicas" 
                                       min="0" max="99" value="<?= escapar($datos['horas_practicas'] ?? '0') ?>" required>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Crear Materia
                            </button>
                            <a href="lista.php" class="btn btn-secondary">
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
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Información</h6>
                </div>
                <div class="card-body">
                    <h6 class="mb-3"><strong>Requisitos del Código:</strong></h6>
                    <ul class="small">
                        <li>3 a 10 caracteres</li>
                        <li>Solo mayúsculas y números</li>
                        <li>Debe ser único en el sistema</li>
                        <li>P.ej: MAT101, ENG202</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3"><strong>Créditos:</strong></h6>
                    <p class="small">Indica el valor académico de la materia. Típicamente entre 1 y 4 créditos.</p>

                    <hr>

                    <h6 class="mb-3"><strong>Horas de Clase:</strong></h6>
                    <p class="small">
                        <strong>Teóricas:</strong> Clases de teoría<br>
                        <strong>Prácticas:</strong> Laboratorios y ejercicios prácticos
                    </p>

                    <hr>

                    <div class="alert alert-warning small" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> 
                        <strong>Nota:</strong> Las materias se crean en estado "Activo" por defecto.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
