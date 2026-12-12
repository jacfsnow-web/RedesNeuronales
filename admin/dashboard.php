<?php
/**
 * ============================================================================
 * DASHBOARD ADMINISTRADOR
 * ============================================================================
 * Archivo: admin/dashboard.php
 * Descripción: Panel principal para administrador
 * Acceso: Solo administrador
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Verificar que sea administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

// Incluir conexión
require_once __DIR__ . '/../config/conexion.php';

// Obtener datos de sesión
$nombre_usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Administrador';
$usuario = $_SESSION['usuario'];

// ============================================================================
// OBTENER ESTADÍSTICAS
// ============================================================================

try {
    $total_usuarios = ConexionBD::obtener_valor("SELECT COUNT(*) FROM usuarios");
    $total_docentes = ConexionBD::obtener_valor("SELECT COUNT(*) FROM docentes");
    $total_alumnos = ConexionBD::obtener_valor("SELECT COUNT(*) FROM alumnos");
    $total_materias = ConexionBD::obtener_valor("SELECT COUNT(*) FROM materias");
    $total_grupos = ConexionBD::obtener_valor("SELECT COUNT(*) FROM grupos");
    $total_calificaciones = ConexionBD::obtener_valor("SELECT COUNT(*) FROM calificaciones");
} catch (Exception $e) {
    $total_usuarios = $total_docentes = $total_alumnos = $total_materias = $total_grupos = $total_calificaciones = 0;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - Sistema de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            color: #667eea;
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
            color: #667eea;
            padding-left: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 5px solid #667eea;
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
            color: #667eea;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
    </style>
</head>
<body>
    
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand">📊 Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="text-white me-3">👤 <?php echo htmlspecialchars($nombre_usuario); ?></span>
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
                    <h5>🎯 Menú Principal</h5>
                    <div class="nav">
                        <a href="usuarios/lista.php" class="nav-link">📋 Gestión de Usuarios</a>
                        <a href="docentes/lista.php" class="nav-link">👨‍🏫 Gestión de Docentes</a>
                        <a href="estudiantes/lista.php" class="nav-link">👨‍🎓 Gestión de Alumnos</a>
                        <a href="materias/lista.php" class="nav-link">📚 Gestión de Materias</a>
                        <a href="grupos/lista.php" class="nav-link">👥 Gestión de Grupos</a>
                        <a href="#" class="nav-link">📊 Reportes</a>
                        <a href="#" class="nav-link">⚙️ Configuración</a>
                    </div>
                </div>
            </div>
            
            <!-- MAIN CONTENT -->
            <div class="col-lg-9">
                
                <!-- WELCOME CARD -->
                <div class="welcome-card">
                    <h2>🎓 Bienvenido, Administrador</h2>
                    <p>Panel de control para la gestión del sistema de calificaciones</p>
                </div>
                
                <!-- STATISTICS -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total de Usuarios</h6>
                            <div class="number"><?php echo $total_usuarios; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total de Docentes</h6>
                            <div class="number"><?php echo $total_docentes; ?></div>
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
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total de Materias</h6>
                            <div class="number"><?php echo $total_materias; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total de Grupos</h6>
                            <div class="number"><?php echo $total_grupos; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6>Total de Calificaciones</h6>
                            <div class="number"><?php echo $total_calificaciones; ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- INFO MESSAGE -->
                <div class="alert alert-info mt-4" role="alert">
                    <strong>ℹ️ Información:</strong> Este es el panel de administrador. Aquí puedes gestionar todos los aspectos del sistema: usuarios, docentes, alumnos, materias, grupos y más.
                </div>
                
                <div class="alert alert-warning mt-3" role="alert">
                    <strong>⚠️ Nota:</strong> Los módulos de administración se completarán en las próximas fases del desarrollo.
                </div>
                
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
