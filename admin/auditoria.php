<?php
/**
 * ============================================================================
 * AUDITORIA - ADMIN
 * ============================================================================
 * Archivo: admin/auditoria.php
 * Descripcion: Log de auditoria del sistema
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/pagination.php';

$filtro_tabla = isset($_GET['tabla']) ? trim($_GET['tabla']) : '';
$filtro_accion = isset($_GET['accion']) ? trim($_GET['accion']) : '';
$filtro_usuario = isset($_GET['usuario']) ? (int)$_GET['usuario'] : 0;
$filtro_fecha_inicio = isset($_GET['fecha_inicio']) ? trim($_GET['fecha_inicio']) : '';
$filtro_fecha_fin = isset($_GET['fecha_fin']) ? trim($_GET['fecha_fin']) : '';

$donde = 'WHERE 1=1';
$parametros = [];

if ($filtro_tabla !== '') {
    $donde .= " AND a.tabla_afectada = ?";
    $parametros[] = $filtro_tabla;
}
if ($filtro_accion !== '') {
    $donde .= " AND a.accion = ?";
    $parametros[] = $filtro_accion;
}
if ($filtro_usuario > 0) {
    $donde .= " AND a.id_usuario = ?";
    $parametros[] = $filtro_usuario;
}
if ($filtro_fecha_inicio !== '') {
    $donde .= " AND DATE(a.fecha) >= ?";
    $parametros[] = $filtro_fecha_inicio;
}
if ($filtro_fecha_fin !== '') {
    $donde .= " AND DATE(a.fecha) <= ?";
    $parametros[] = $filtro_fecha_fin;
}

$conexion = ConexionBD::obtener_conexion();

// Total
$sql_count = "SELECT COUNT(*) FROM auditoria a " . $donde;
$stmt = $conexion->prepare($sql_count);
$stmt->execute($parametros);
$total = (int)$stmt->fetchColumn();

$pagina = obtener_pagina_actual(1);
$registros_por_pagina = 20;
$paginator = new Paginator($total, $registros_por_pagina, $pagina);

// Datos
$sql = "SELECT a.*, u.nombre, u.apellido, u.usuario
        FROM auditoria a
        LEFT JOIN usuarios u ON a.id_usuario = u.id_usuario
        " . $donde . "
        ORDER BY a.fecha DESC
        LIMIT ? OFFSET ?";
$parametros[] = $paginator->obtener_limit();
$parametros[] = $paginator->obtener_offset();

$stmt = $conexion->prepare($sql);
$stmt->execute($parametros);
$auditoria = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Opciones para filtros
$tablas = ConexionBD::obtener_columna("SELECT DISTINCT tabla_afectada FROM auditoria ORDER BY tabla_afectada");
$acciones = ConexionBD::obtener_columna("SELECT DISTINCT accion FROM auditoria ORDER BY accion");
$usuarios = ConexionBD::obtener_filas("SELECT id_usuario, nombre, apellido, usuario FROM usuarios ORDER BY apellido, nombre");

$params_extra = [];
if ($filtro_tabla !== '') $params_extra['tabla'] = $filtro_tabla;
if ($filtro_accion !== '') $params_extra['accion'] = $filtro_accion;
if ($filtro_usuario > 0) $params_extra['usuario'] = $filtro_usuario;
if ($filtro_fecha_inicio !== '') $params_extra['fecha_inicio'] = $filtro_fecha_inicio;
if ($filtro_fecha_fin !== '') $params_extra['fecha_fin'] = $filtro_fecha_fin;

$titulo_pagina = 'Auditoria del Sistema';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Auditoria</li>
        </ol>
    </nav>

    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-search"></i> Auditoria del Sistema</h2></div>
        <div class="col-md-6 text-end">
            <a href="exportar.php?tipo=auditoria" class="btn btn-success"><i class="fas fa-download"></i> Exportar CSV</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <select name="tabla" class="form-select">
                        <option value="">Tabla</option>
                        <?php foreach ($tablas as $t): ?>
                            <option value="<?php echo escapar($t); ?>" <?php echo ($filtro_tabla === $t) ? 'selected' : ''; ?>><?php echo escapar($t); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="accion" class="form-select">
                        <option value="">Accion</option>
                        <?php foreach ($acciones as $a): ?>
                            <option value="<?php echo escapar($a); ?>" <?php echo ($filtro_accion === $a) ? 'selected' : ''; ?>><?php echo escapar($a); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="usuario" class="form-select">
                        <option value="0">Usuario</option>
                        <?php foreach ($usuarios as $u): ?>
                            <option value="<?php echo (int)$u['id_usuario']; ?>" <?php echo ($filtro_usuario == $u['id_usuario']) ? 'selected' : ''; ?>><?php echo escapar($u['apellido'] . ' ' . $u['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="fecha_inicio" class="form-control" value="<?php echo escapar($filtro_fecha_inicio); ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" name="fecha_fin" class="form-control" value="<?php echo escapar($filtro_fecha_fin); ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <?php if (count($auditoria) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Accion</th>
                        <th>Tabla</th>
                        <th>ID Registro</th>
                        <th>Descripcion</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditoria as $a): ?>
                        <tr>
                            <td><?php echo formatear_fecha($a['fecha']); ?></td>
                            <td><?php echo escapar(($a['apellido'] ?? '') . ' ' . ($a['nombre'] ?? '') . ' (' . ($a['usuario'] ?? 'Sistema') . ')'); ?></td>
                            <td><span class="badge bg-secondary"><?php echo escapar($a['accion']); ?></span></td>
                            <td><?php echo escapar($a['tabla_afectada']); ?></td>
                            <td><?php echo (int)$a['id_registro']; ?></td>
                            <td><small><?php echo escapar(truncar_texto($a['descripcion'] ?? '', 80)); ?></small></td>
                            <td><small class="text-muted"><?php echo escapar($a['ip_address'] ?? ''); ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
            <small class="text-muted"><?php echo $paginator->obtener_info_texto(); ?></small>
            <?php echo $paginator->obtener_html('auditoria.php', $params_extra); ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No se encontraron registros de auditoria.</div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
