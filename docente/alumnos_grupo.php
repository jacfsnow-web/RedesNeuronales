<?php
/**
 * ============================================================================
 * ALUMNOS DEL GRUPO - DOCENTE
 * ============================================================================
 * Archivo: docente/alumnos_grupo.php
 * Descripción: Lista de alumnos inscritos en un grupo específico
 * Acceso: Solo docente (debe ser su grupo asignado)
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar que sea docente
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

// Incluir conexión y helpers
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/helpers.php';

// Obtener datos de sesión
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Docente';
$id_usuario = $_SESSION['id_usuario'];

// ============================================================================
// VALIDAR PARÁMETRO ID_GRUPO
// ============================================================================

$id_grupo = isset($_GET['id_grupo']) ? (int)$_GET['id_grupo'] : 0;

if ($id_grupo <= 0) {
    header('Location: mis_grupos.php?error=grupo_invalido');
    exit();
}

// ============================================================================
// OBTENER ID DEL DOCENTE Y VALIDAR GRUPO
// ============================================================================

try {
    $sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
    $docente = ConexionBD::obtener_fila($sql, array($id_usuario));
    $id_docente = $docente ? $docente['id_docente'] : null;

    if (!$id_docente) {
        header('Location: dashboard.php?error=docente_no_encontrado');
        exit();
    }

    // Validar que el grupo pertenezca al docente
    $sql = "SELECT ad.id_asignacion, g.*, m.nombre_materia, m.codigo_materia
            FROM asignaciones_docente ad
            JOIN grupos g ON ad.id_grupo = g.id_grupo
            JOIN materias m ON ad.id_materia = m.id_materia
            WHERE ad.id_docente = ? AND ad.id_grupo = ? AND ad.estado = 'activa' AND g.estado = 'activo'";
    $grupo_info = ConexionBD::obtener_fila($sql, array($id_docente, $id_grupo));

    if (!$grupo_info) {
        header('Location: mis_grupos.php?error=grupo_no_pertenece');
        exit();
    }
} catch (Exception $e) {
    header('Location: mis_grupos.php?error=error_db');
    exit();
}

// ============================================================================
// OBTENER ALUMNOS INSCRITOS
// ============================================================================

try {
    $sql = "SELECT ga.id_grupo_alumno, ga.fecha_inscripcion, ga.estado as estado_inscripcion,
                   a.id_alumno, a.numero_matricula,
                   u.nombre, u.apellido, u.email
            FROM grupo_alumnos ga
            JOIN alumnos a ON ga.id_alumno = a.id_alumno
            JOIN usuarios u ON a.id_usuario = u.id_usuario
            WHERE ga.id_grupo = ? AND ga.estado = 'inscrito'
            ORDER BY u.apellido, u.nombre";
    $alumnos = ConexionBD::obtener_filas($sql, array($id_grupo));
} catch (Exception $e) {
    $alumnos = array();
    error_log('Error en alumnos_grupo: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumnos del Grupo - Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
    </style>
</head>
<body class="rol-docente">
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Docente)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    <!-- MAIN CONTAINER -->
    <div class="container-fluid main-content">
        <div class="row">
            <!-- SIDEBAR -->
            <div class="col-lg-3">
                <?php require_once '../includes/menu_docente.php'; ?>
            </div>
            <!-- MAIN CONTENT -->
            <div class="col-lg-9">
                <!-- BREADCRUMB -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="mis_grupos.php">Mis Grupos</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Alumnos del Grupo</li>
                    </ol>
                </nav>
                <!-- GROUP INFO -->
                <div class="group-info">
                    <h5 class="mb-2" style="color: #17a2b8; font-weight: bold;">
                        <?php echo escapar($grupo_info['nombre_materia'] . ' (' . $grupo_info['codigo_materia'] . ')'); ?>
                    </h5>
                    <p class="mb-1">
                        <strong>Grupo:</strong> <?php echo escapar($grupo_info['codigo_grupo'] . ' - ' . $grupo_info['nombre_grupo']); ?><br>
                        <strong>Horario:</strong> <?php echo escapar($grupo_info['horario']); ?> | 
                        <strong>Aula:</strong> <?php echo escapar($grupo_info['aula']); ?>
                    </p>
                </div>
                <!-- ALUMNOS TABLE -->
                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0 section-title"><i class="fas fa-user-graduate me-2"></i>Alumnos Inscritos</h5>
                        <div>
                            <a href="capturar_calificaciones.php?id_grupo=<?php echo (int)$grupo_info['id_grupo']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-pen me-1"></i> Capturar Calificaciones</a>
                            <a href="calificaciones.php?grupo=<?php echo (int)$grupo_info['id_grupo']; ?>" class="btn btn-secondary btn-sm ms-2">Ver Calificaciones del Grupo</a>
                        </div>
                    </div>
                    <?php if (count($alumnos) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Matrícula</th>
                                        <th>Fecha Inscripción</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alumnos as $alumno): ?>
                                        <tr>
                                            <td><?php echo escapar($alumno['apellido'] . ', ' . $alumno['nombre']); ?></td>
                                            <td><?php echo escapar($alumno['numero_matricula']); ?></td>
                                            <td><?php echo formatear_fecha_corta($alumno['fecha_inscripcion']); ?></td>
                                            <td>
                                                <span class="badge bg-success"><?php echo escapar($alumno['estado_inscripcion']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info" role="alert">
                            No hay alumnos inscritos en este grupo.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
