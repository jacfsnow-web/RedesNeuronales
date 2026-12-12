<?php
/**
 * ============================================================================
 * DASHBOARD ALUMNO
 * ============================================================================
 * Archivo: alumno/dashboard.php
 * Descripción: Panel principal para alumno
 * Acceso: Solo alumno
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar que sea alumno
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

// Incluir conexión
require_once __DIR__ . '/../config/conexion.php';

// Obtener datos de sesión
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Alumno';
$usuario = $_SESSION['usuario'];
$id_usuario = $_SESSION['id_usuario'];

// ============================================================================
// OBTENER DATOS DEL ALUMNO
// ============================================================================

try {
    // Obtener ID del alumno
    $sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
    $alumno = ConexionBD::obtener_fila($sql, array($id_usuario));
    $id_alumno = $alumno ? $alumno['id_alumno'] : null;
    
    if ($id_alumno) {
        // Materias inscritas
        $sql = "SELECT COUNT(DISTINCT g.id_materia) FROM grupo_alumnos ga
                JOIN grupos g ON ga.id_grupo = g.id_grupo
                WHERE ga.id_alumno = ? AND ga.estado = 'inscrito'";
        $total_materias = ConexionBD::obtener_valor($sql, array($id_alumno));
        
        // Grupos inscritos
        $sql = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_alumno = ? AND estado = 'inscrito'";
        $total_grupos = ConexionBD::obtener_valor($sql, array($id_alumno));
        
        // Calificaciones publicadas
        $sql = "SELECT COUNT(*) FROM calificaciones WHERE id_alumno = ? AND estado = 'publicada'";
        $calificaciones_publicadas = ConexionBD::obtener_valor($sql, array($id_alumno));
        
        // Calificaciones por publicar
        $sql = "SELECT COUNT(*) FROM calificaciones WHERE id_alumno = ? AND estado IN ('borrador', 'editada')";
        $calificaciones_pendientes = ConexionBD::obtener_valor($sql, array($id_alumno));
        
        // Notificaciones no leídas
        $sql = "SELECT COUNT(*) FROM notificaciones WHERE id_alumno = ? AND leida = FALSE";
        $notificaciones_no_leidas = ConexionBD::obtener_valor($sql, array($id_alumno));
    } else {
        $total_materias = $total_grupos = $calificaciones_publicadas = $calificaciones_pendientes = $notificaciones_no_leidas = 0;
    }
} catch (Exception $e) {
    $total_materias = $total_grupos = $calificaciones_publicadas = $calificaciones_pendientes = $notificaciones_no_leidas = 0;
    error_log('Error en dashboard alumno: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Alumno - Sistema de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
            color: #28a745;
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
            color: #28a745;
            padding-left: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 5px solid #28a745;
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
            color: #28a745;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
        
        .badge-notification {
            background: #dc3545;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand">📊 Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="text-white me-3">👤 <?php echo htmlspecialchars($nombre_usuario); ?> (Alumno)</span>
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
                    <h5>🎯 Menú de Alumno</h5>
                    <div class="nav">
                        <a href="#" class="nav-link">
                            📚 Mis Materias
                        </a>
                        <a href="#" class="nav-link">
                            ⭐ Mis Calificaciones
                        </a>
                        <a href="#" class="nav-link">
                            🔔 Notificaciones
                            <?php if ($notificaciones_no_leidas > 0): ?>
                                <span class="badge-notification"><?php echo $notificaciones_no_leidas; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="#" class="nav-link">📋 Mi Perfil</a>
                    </div>
                </div>
            </div>
            
            <!-- MAIN CONTENT -->
            <div class="col-lg-9">
                
                <!-- WELCOME CARD -->
                <div class="welcome-card">
                    <h2>👨‍🎓 Bienvenido, <?php echo htmlspecialchars(explode(' ', $nombre_usuario)[0]); ?></h2>
                    <p>Consulta tus calificaciones y notificaciones</p>
                </div>
                
                <!-- NOTIFICATION BADGE -->
                <?php if ($notificaciones_no_leidas > 0): ?>
                    <div class="alert alert-info" role="alert">
                        <strong>🔔 Tienes <?php echo $notificaciones_no_leidas; ?> notificación(es) sin leer</strong>
                    </div>
                <?php endif; ?>
                
                <!-- STATISTICS -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Materias Inscritas</h6>
                            <div class="number"><?php echo $total_materias; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Grupos</h6>
                            <div class="number"><?php echo $total_grupos; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Calificaciones Publicadas</h6>
                            <div class="number"><?php echo $calificaciones_publicadas; ?></div>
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
                    <strong>ℹ️ Información:</strong> Este es tu panel de alumno. Aquí puedes consultar tus calificaciones publicadas y ver las notificaciones de tus docentes.
                </div>
                
                <div class="alert alert-warning mt-3" role="alert">
                    <strong>⚠️ Nota:</strong> Los módulos de consulta de calificaciones y notificaciones se completarán en las próximas fases del desarrollo.
                </div>
                
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
