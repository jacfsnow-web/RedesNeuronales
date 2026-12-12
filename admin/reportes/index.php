<?php
/**
 * ============================================================================
 * REPORTES - INDEX
 * ============================================================================
 * Archivo: admin/reportes/index.php
 * Descripcion: Pagina principal de reportes para administrador
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../includes/helpers.php';

$titulo_pagina = 'Reportes del Sistema';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Reportes</li>
        </ol>
    </nav>

    <?php echo mostrar_mensaje_flash(); ?>

    <div class="row mb-4">
        <div class="col-md-12">
            <h2><i class="fas fa-chart-bar"></i> Reportes del Sistema</h2>
            <p class="text-muted">Genera reportes academicos y estadisticas del sistema.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-chart-line fa-3x text-primary"></i>
                    </div>
                    <h5 class="card-title">Rendimiento por Grupo</h5>
                    <p class="card-text text-muted">Promedios, aprobados, reprobados y estadisticas por grupo y materia.</p>
                    <a href="rendimiento.php" class="btn btn-primary">Ver Reporte</a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-list-ol fa-3x text-success"></i>
                    </div>
                    <h5 class="card-title">Calificaciones Detalladas</h5>
                    <p class="card-text text-muted">Listado detallado de calificaciones con filtros por alumno, grupo y fecha.</p>
                    <a href="calificaciones.php" class="btn btn-success">Ver Reporte</a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-chalkboard-teacher fa-3x text-info"></i>
                    </div>
                    <h5 class="card-title">Actividad Docente</h5>
                    <p class="card-text text-muted">Resumen de actividad por docente: grupos, calificaciones capturadas y publicadas.</p>
                    <a href="docentes.php" class="btn btn-info text-white">Ver Reporte</a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-globe fa-3x text-warning"></i>
                    </div>
                    <h5 class="card-title">Estadisticas Globales</h5>
                    <p class="card-text text-muted">Estadisticas generales del sistema: usuarios, promedios, top materias y docentes.</p>
                    <a href="estadisticas.php" class="btn btn-warning">Ver Reporte</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
