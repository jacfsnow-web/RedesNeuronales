<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/GruposController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$bd = ConexionBD::obtener_instancia();

// Obtener materias activas
$materias = $bd->ejecutar("SELECT id_materia, codigo_materia, nombre FROM materias WHERE estado = 'activo' ORDER BY nombre");

// Obtener docentes
$docentes = $bd->ejecutar("SELECT id_usuario, nombre, email FROM usuarios WHERE rol = 'docente' AND estado = 'activo' ORDER BY nombre");

$errores = [];
$datos = $_POST;

// Procesar formulario
if ($_POST) {
    // Verificar CSRF
    if (!verificar_csrf_token($_POST['_token'] ?? '')) {
        $errores[] = "Token de seguridad inválido";
    }
    
    if (empty($errores)) {
        $resultado = GruposController::crear($datos);
        
        if ($resultado['exito']) {
            redirigir_con_mensaje('lista.php', 'Grupo creado exitosamente', 'success');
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
            <li class="breadcrumb-item"><a href="lista.php">Grupos</a></li>
            <li class="breadcrumb-item active">Nuevo Grupo</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Crear Nuevo Grupo</h5>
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

                        <!-- Datos Básicos -->
                        <h6 class="mb-3 text-muted"><i class="bi bi-info-circle"></i> Datos Básicos</h6>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="codigo_grupo" class="form-label">Código de Grupo *</label>
                                <input type="text" class="form-control" id="codigo_grupo" name="codigo_grupo" 
                                       placeholder="P.ej: MAT101-01" value="<?= escapar($datos['codigo_grupo'] ?? '') ?>" 
                                       required maxlength="20">
                                <small class="text-muted">3-20 caracteres</small>
                            </div>
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre del Grupo *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       placeholder="P.ej: Grupo A" value="<?= escapar($datos['nombre'] ?? '') ?>" 
                                       required maxlength="100">
                            </div>
                        </div>

                        <!-- Materia y Docente -->
                        <h6 class="mb-3 text-muted"><i class="bi bi-book"></i> Asignación</h6>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="id_materia" class="form-label">Materia *</label>
                                <select class="form-select" id="id_materia" name="id_materia" required>
                                    <option value="">-- Seleccionar materia --</option>
                                    <?php foreach ($materias as $materia): ?>
                                        <option value="<?= $materia['id_materia'] ?>" 
                                                <?= ($datos['id_materia'] ?? '') == $materia['id_materia'] ? 'selected' : '' ?>>
                                            <?= escapar($materia['codigo_materia'] . ' - ' . $materia['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="id_docente" class="form-label">Docente (Opcional)</label>
                                <select class="form-select" id="id_docente" name="id_docente">
                                    <option value="">-- Sin docente asignado --</option>
                                    <?php foreach ($docentes as $docente): ?>
                                        <option value="<?= $docente['id_usuario'] ?>"
                                                <?= ($datos['id_docente'] ?? '') == $docente['id_usuario'] ? 'selected' : '' ?>>
                                            <?= escapar($docente['nombre'] . ' (' . $docente['email'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Período Académico -->
                        <h6 class="mb-3 text-muted"><i class="bi bi-calendar"></i> Período Académico</h6>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="año" class="form-label">Año *</label>
                                <input type="number" class="form-control" id="año" name="año" 
                                       min="2000" max="2100" value="<?= escapar($datos['año'] ?? date('Y')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="semestre" class="form-label">Semestre *</label>
                                <select class="form-select" id="semestre" name="semestre" required>
                                    <option value="">-- Seleccionar --</option>
                                    <option value="1" <?= ($datos['semestre'] ?? '') == '1' ? 'selected' : '' ?>>Semestre 1</option>
                                    <option value="2" <?= ($datos['semestre'] ?? '') == '2' ? 'selected' : '' ?>>Semestre 2</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="aula" class="form-label">Aula</label>
                                <input type="text" class="form-control" id="aula" name="aula" 
                                       placeholder="P.ej: A101" value="<?= escapar($datos['aula'] ?? '') ?>" maxlength="10">
                            </div>
                        </div>

                        <!-- Horario -->
                        <h6 class="mb-3 text-muted"><i class="bi bi-clock"></i> Horario</h6>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="horario_inicio" class="form-label">Hora de Inicio</label>
                                <input type="time" class="form-control" id="horario_inicio" name="horario_inicio" 
                                       value="<?= escapar($datos['horario_inicio'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="horario_fin" class="form-label">Hora de Fin</label>
                                <input type="time" class="form-control" id="horario_fin" name="horario_fin" 
                                       value="<?= escapar($datos['horario_fin'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Crear Grupo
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
                    <h6 class="mb-3"><strong>Campos Obligatorios:</strong></h6>
                    <ul class="small">
                        <li>Código de Grupo</li>
                        <li>Nombre del Grupo</li>
                        <li>Materia</li>
                        <li>Año</li>
                        <li>Semestre</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3"><strong>Campos Opcionales:</strong></h6>
                    <ul class="small">
                        <li>Docente (puede asignarse después)</li>
                        <li>Aula</li>
                        <li>Horario</li>
                    </ul>

                    <hr>

                    <h6 class="mb-3"><strong>Notas:</strong></h6>
                    <p class="small">
                        <i class="bi bi-check-circle text-success"></i>
                        Los grupos se crean en estado "Activo" por defecto.<br><br>
                        <i class="bi bi-check-circle text-success"></i>
                        Puedes agregar alumnos después de crear el grupo.<br><br>
                        <i class="bi bi-check-circle text-success"></i>
                        El docente puede cambiar en cualquier momento.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
