<?php
/**
 * ============================================================================
 * ESTADISTICAS GLOBALES - ADMIN
 * ============================================================================
 * Archivo: admin/reportes/estadisticas.php
 * Descripcion: Estadisticas globales del sistema
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/ReportesController.php';
require_once '../../includes/helpers.php';

$stats = ReportesController::reporte_estadisticas_globales();

$titulo_pagina = 'Estadisticas Globales';
require_once '../../includes/header.php';
?>
<link rel="stylesheet" href="../../assets/css/print.css">

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Reportes</a></li>
            <li class="breadcrumb-item active">Estadisticas</li>
        </ol>
    </nav>

    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-globe"></i> Estadisticas Globales</h2></div>
        <div class="col-md-6 text-end no-print">
            <a href="exportar.php?tipo=estadisticas" class="btn btn-success"><i class="fas fa-download"></i> Exportar CSV</a>
            <button onclick="window.print();" class="btn btn-outline-secondary"><i class="fas fa-print"></i> Imprimir</button>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Usuarios</h5>
                    <p class="display-4 text-primary"><?php echo (int)($stats['total_usuarios'] ?? 0); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Promedio Global</h5>
                    <p class="display-4 text-success"><?php echo formatear_numero($stats['promedio_global'] ?? 0); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Calif. Publicadas</h5>
                    <p class="display-4 text-info"><?php echo (int)($stats['total_calificaciones_publicadas'] ?? 0); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Notificaciones</h5>
                    <p class="display-4 text-warning"><?php echo (int)($stats['total_notificaciones'] ?? 0); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header"><strong><i class="fas fa-users"></i> Usuarios por Rol</strong></div>
                <div class="card-body">
                    <?php if (!empty($stats['usuarios_por_rol'])): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($stats['usuarios_por_rol'] as $rol => $total): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo escapar(nombre_rol($rol)); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo (int)$total; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted">Sin datos.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header"><strong><i class="fas fa-book"></i> Top Materias</strong></div>
                <div class="card-body">
                    <?php if (!empty($stats['top_materias'])): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($stats['top_materias'] as $m): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo escapar($m['nombre_materia']); ?>
                                    <span class="badge bg-success rounded-pill"><?php echo formatear_numero($m['promedio']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted">Sin datos.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header"><strong><i class="fas fa-chalkboard-teacher"></i> Top Docentes</strong></div>
                <div class="card-body">
                    <?php if (!empty($stats['top_docentes'])): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($stats['top_docentes'] as $d): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo escapar($d['apellido'] . ' ' . $d['nombre']); ?>
                                    <span class="badge bg-info rounded-pill"><?php echo (int)$d['total']; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted">Sin datos.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Aprobacion Global</h5>
                    <p class="display-4 text-success"><?php echo formatear_numero($stats['aprobacion_global'] ?? 0); ?>%</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Materias Activas</h5>
                    <p class="display-4 text-primary"><?php echo (int)($stats['materias_activas'] ?? 0); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Grupos Activos</h5>
                    <p class="display-4 text-primary"><?php echo (int)($stats['grupos_activos'] ?? 0); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><strong>Top Materias (Grafica)</strong></div>
                <div class="card-body"><canvas id="chartTopMaterias" height="180"></canvas></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><strong>Distribucion de Usuarios</strong></div>
                <div class="card-body"><canvas id="chartUsuarios" height="180"></canvas></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const topMaterias = <?php echo json_encode($stats['top_materias'] ?? []); ?>;
new Chart(document.getElementById('chartTopMaterias'), {
    type: 'bar',
    data: { labels: topMaterias.map(d => d.nombre_materia), datasets: [{ label: 'Promedio', data: topMaterias.map(d => parseFloat(d.promedio)), backgroundColor: '#28a745', borderRadius: 6 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
});
const usuariosRol = <?php echo json_encode($stats['usuarios_por_rol'] ?? []); ?>;
const mapRol = { 'admin': 'Administrador', 'docente': 'Docente', 'alumno': 'Alumno' };
new Chart(document.getElementById('chartUsuarios'), {
    type: 'doughnut',
    data: { labels: Object.keys(usuariosRol).map(r => mapRol[r] || r), datasets: [{ data: Object.values(usuariosRol).map(v => parseInt(v)), backgroundColor: ['#667eea','#17a2b8','#28a745'] }] },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
