<?php
/**
 * ============================================================================
 * EDITAR PERIODO ACADEMICO
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../controllers/PeriodosController.php';
require_once '../../includes/helpers.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$periodo = PeriodosController::obtener_por_id($id);
if (!$periodo) {
    redirigir_con_mensaje('lista.php', 'Periodo no encontrado', 'danger');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verificar_csrf_token($token)) {
        redirigir_con_mensaje('lista.php', 'Token invalido', 'danger');
    }
    $res = PeriodosController::actualizar($id, [
        'nombre_periodo' => $_POST['nombre_periodo'] ?? '',
        'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
        'fecha_fin' => $_POST['fecha_fin'] ?? '',
        'estado' => $_POST['estado'] ?? 'activo',
        'es_actual' => isset($_POST['es_actual']),
    ]);
    if ($res['exito']) {
        redirigir_con_mensaje('lista.php', $res['mensaje'], 'success');
    } else {
        redirigir_con_mensaje('editar.php?id=' . $id, $res['mensaje'], 'danger');
    }
}
$titulo_pagina = 'Editar Periodo';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Periodos</a></li>
            <li class="breadcrumb-item active">Editar</li>
        </ol>
    </nav>
    <h2><i class="fas fa-calendar-edit"></i> Editar Periodo Academico</h2>
    <div class="card mt-3">
        <div class="card-body">
            <form method="POST">
                <?php echo campo_csrf(); ?>
                <div class="mb-3">
                    <label class="form-label">Nombre del Periodo</label>
                    <input type="text" name="nombre_periodo" class="form-control" value="<?php echo escapar($periodo['nombre_periodo']); ?>" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha de Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" value="<?php echo escapar($periodo['fecha_inicio']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha de Fin</label>
                        <input type="date" name="fecha_fin" class="form-control" value="<?php echo escapar($periodo['fecha_fin']); ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="activo" <?php echo $periodo['estado']==='activo'?'selected':''; ?>>Activo</option>
                        <option value="inactivo" <?php echo $periodo['estado']==='inactivo'?'selected':''; ?>>Inactivo</option>
                        <option value="cerrado" <?php echo $periodo['estado']==='cerrado'?'selected':''; ?>>Cerrado</option>
                    </select>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" name="es_actual" class="form-check-input" id="es_actual" <?php echo $periodo['es_actual']?'checked':''; ?>>
                    <label class="form-check-label" for="es_actual">Marcar como periodo actual</label>
                </div>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                <a href="lista.php" class="btn btn-secondary">Cancelar</a>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
