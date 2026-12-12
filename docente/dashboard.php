<?php
/**
 * ============================================================================
 * DASHBOARD DOCENTE
 * ============================================================================
 * Archivo: docente/dashboard.php
 * Descripción: Panel principal para docente
 * Acceso: Solo docente
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar que sea docente
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

// Incluir conexión
require_once __DIR__ . '/../config/conexion.php';

// Obtener datos de sesión
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Docente';
$usuario = $_SESSION['usuario'];
$id_usuario = $_SESSION['id_usuario'];

// ============================================================================
// OBTENER DATOS DEL DOCENTE
// ============================================================================

try {
    // Obtener ID del docente
    $sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
    $docente = ConexionBD::obtener_fila($sql, array($id_usuario));
    $id_docente = $docente ? $docente['id_docente'] : null;
    
    if ($id_docente) {
        // Materias y grupos asignados
        $sql = "SELECT COUNT(DISTINCT id_materia) as total_materias FROM asignaciones_docente WHERE id_docente = ? AND estado = 'activa'";
        $total_materias = ConexionBD::obtener_valor($sql, array($id_docente));
        
        $sql = "SELECT COUNT(*) as total_grupos FROM asignaciones_docente WHERE id_docente = ? AND estado = 'activa'";
        $total_grupos = ConexionBD::obtener_valor($sql, array($id_docente));
        
        // Calificaciones pendientes de publicar
        $sql = "SELECT COUNT(*) FROM calificaciones WHERE id_docente = ? AND estado = 'borrador'";
        $calificaciones_pendientes = ConexionBD::obtener_valor($sql, array($id_docente));
        
        // Total de alumnos bajo este docente
        $sql = "SELECT COUNT(DISTINCT ga.id_alumno) FROM grupo_alumnos ga
                JOIN asignaciones_docente ad ON ga.id_grupo = ad.id_grupo
                WHERE ad.id_docente = ? AND ad.estado = 'activa'";
        $total_alumnos = ConexionBD::obtener_valor($sql, array($id_docente));
    } else {
        $total_materias = $total_grupos = $calificaciones_pendientes = $total_alumnos = 0;
    }
} catch (Exception $e) {
    $total_materias = $total_grupos = $calificaciones_pendientes = $total_alumnos = 0;
    error_log('Error en dashboard docente: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Docente - Sistema de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 20px;
            color: white !important;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: color 0.3s;
        }
        
        .nav-link:hover {
            color: white !important;
        }
        
        .sidebar {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        
        .sidebar h5 {
            color: #17a2b8;
            margin-bottom: 15px;
            font-weight: bold;
        }
        
        .sidebar .nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .sidebar .nav-link {
            color: #495057;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover {
            background-color: #f8f9fa;
            color: #17a2b8;
            padding-left: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 5px solid #17a2b8;
        }
        
        .stat-card h6 {
            color: #6c757d;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #17a2b8;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .welcome-card h2 {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .welcome-card p {
            margin: 0;
            opacity: 0.9;
        }
        
        .btn-logout {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .btn-logout:hover {
            background: #c82333;
            color: white;
            text-decoration: none;
        }
        
        .main-content {
            padding: 30px 0;
        }
        
        .alert-pending {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
        }
    </style>
</head>
<body>
    
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand">📊 Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="text-white me-3">👤 <?php echo htmlspecialchars($nombre_usuario); ?> (Docente)</span>
                <a href="../logout.php" class="btn-logout">Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    
    <!-- MAIN CONTAINER -->
    <div class="container-fluid main-content">
        <div class="row">
            
            <!-- SIDEBAR -->
            <div class="col-lg-3">
                <div class="sidebar">
                    <h5>🎯 Menú de Docente</h5>
                    <div class="nav">
                        <a href="#" class="nav-link">📚 Mis Materias y Grupos</a>
                        <a href="#" class="nav-link">✍️ Capturar Calificaciones</a>
                        <a href="#" class="nav-link">📢 Publicar Calificaciones</a>
                        <a href="#" class="nav-link">📝 Historial de Calificaciones</a>
                        <a href="#" class="nav-link">🔔 Notificaciones</a>
                        <a href="#" class="nav-link">📊 Mis Reportes</a>
                    </div>
                </div>
            </div>
            
            <!-- MAIN CONTENT -->
            <div class="col-lg-9">
                
                <!-- WELCOME CARD -->
                <div class="welcome-card">
                    <h2>👨‍🏫 Bienvenido, <?php echo htmlspecialchars(explode(' ', $nombre_usuario)[0]); ?></h2>
                    <p>Gestiona tus calificaciones y grupos de estudiantes</p>
                </div>
                
                <!-- ALERT IF PENDING GRADES -->
                <?php if ($calificaciones_pendientes > 0): ?>
                    <div class="alert alert-pending" role="alert">
                        <strong>⚠️ Atención:</strong> Tienes <strong><?php echo $calificaciones_pendientes; ?></strong> calificaciones pendientes de publicar.
                    </div>
                <?php endif; ?>
                
                <!-- STATISTICS -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Materias Asignadas</h6>
                            <div class="number"><?php echo $total_materias; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Grupos a Mi Cargo</h6>
                            <div class="number"><?php echo $total_grupos; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total de Alumnos</h6>
                            <div class="number"><?php echo $total_alumnos; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="stat-card">
                            <h6>Calificaciones Pendientes de Publicar</h6>
                            <div class="number" style="color: #ffc107;"><?php echo $calificaciones_pendientes; ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- INFO MESSAGE -->
                <div class="alert alert-info mt-4" role="alert">
                    <strong>ℹ️ Información:</strong> Este es tu panel de docente. Aquí puedes capturar, guardar, editar y publicar las calificaciones de tus alumnos.
                </div>
                
                <div class="alert alert-warning mt-3" role="alert">
                    <strong>⚠️ Nota:</strong> Los módulos de captura y publicación de calificaciones se completarán en las próximas fases del desarrollo.
                </div>
                
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
