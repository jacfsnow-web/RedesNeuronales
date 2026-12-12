<?php
/**
 * ============================================================================
 * HOMEPAGE/ÍNDICE PRINCIPAL
 * ============================================================================
 * Archivo: index.php
 * Descripción: Página principal del sistema
 * Acceso: Público (redirige al dashboard si está logueado)
 * ============================================================================
 */

session_start();

// Si el usuario ya está logueado, redirige a dashboard
if (isset($_SESSION['id_usuario']) && isset($_SESSION['rol'])) {
    header('Location: dashboard.php');
    exit();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Calificaciones Universitario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-main {
            max-width: 900px;
        }
        
        .card-header-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 30px;
            text-align: center;
        }
        
        .card-header-custom h1 {
            font-weight: bold;
            margin: 0;
            font-size: 32px;
        }
        
        .card-header-custom p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        
        .card-body-custom {
            padding: 40px;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
        }
        
        .feature-list li {
            padding: 12px 0;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
        }
        
        .feature-list li:last-child {
            border-bottom: none;
        }
        
        .feature-list li::before {
            content: "✓";
            display: inline-block;
            width: 30px;
            height: 30px;
            background: #28a745;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            margin-right: 15px;
            font-weight: bold;
        }
        
        .role-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .role-card {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
        }
        
        .role-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-5px);
        }
        
        .role-card .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .role-card h5 {
            color: #333;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .role-card p {
            color: #6c757d;
            font-size: 13px;
            margin: 0;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 40px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .btn-login:hover {
            color: white;
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .footer-text {
            text-align: center;
            margin-top: 30px;
            color: #6c757d;
            font-size: 13px;
        }
        
        .footer-text a {
            color: #667eea;
            text-decoration: none;
        }
        
        .footer-text a:hover {
            text-decoration: underline;
        }
        
        .alert-info-custom {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            color: #004085;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    
    <div class="container container-main">
        <div class="card" style="border: none; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);">
            
            <!-- HEADER -->
            <div class="card-header-custom">
                <h1>📊 Sistema de Calificaciones Universitario</h1>
                <p>Gestión Integral de Calificaciones para Docentes y Estudiantes</p>
            </div>
            
            <!-- BODY -->
            <div class="card-body-custom">
                
                <!-- WELCOME MESSAGE -->
                <div class="alert-info-custom">
                    <strong>✨ Bienvenido</strong> al Sistema de Calificaciones. Esta plataforma permite a docentes capturar, publicar y notificar calificaciones a estudiantes de manera segura y eficiente.
                </div>
                
                <!-- FEATURES -->
                <h5 style="margin-top: 30px; margin-bottom: 20px; color: #333;">🎯 Características Principales:</h5>
                <ul class="feature-list">
                    <li><strong>Captura de Calificaciones:</strong> Los docentes pueden capturar y editar calificaciones de forma segura</li>
                    <li><strong>Publicación de Notas:</strong> Control total sobre cuándo y qué calificaciones publicar</li>
                    <li><strong>Notificaciones Automáticas:</strong> Los estudiantes reciben notificaciones cuando sus notas están disponibles</li>
                    <li><strong>Consulta de Notas:</strong> Estudiantes pueden ver sus calificaciones publicadas en cualquier momento</li>
                    <li><strong>Reportes Académicos:</strong> Generación de reportes y estadísticas académicas</li>
                    <li><strong>Seguridad de Datos:</strong> Acceso basado en roles y cifrado de información sensible</li>
                </ul>
                
                <!-- ROLES DESCRIPTION -->
                <h5 style="margin-top: 30px; margin-bottom: 20px; color: #333;">👥 Roles de Usuario:</h5>
                <div class="role-cards">
                    
                    <div class="role-card">
                        <div class="icon">👨‍💼</div>
                        <h5>Administrador</h5>
                        <p>Gestión completa del sistema, usuarios, materias y grupos académicos</p>
                    </div>
                    
                    <div class="role-card">
                        <div class="icon">👨‍🏫</div>
                        <h5>Docente</h5>
                        <p>Captura de calificaciones, publicación y notificación a estudiantes</p>
                    </div>
                    
                    <div class="role-card">
                        <div class="icon">👨‍🎓</div>
                        <h5>Estudiante</h5>
                        <p>Consulta de calificaciones publicadas y recepción de notificaciones</p>
                    </div>
                    
                </div>
                
                <!-- QUICK ACCESS -->
                <div class="alert alert-success" style="margin-top: 30px; border-radius: 6px;">
                    <strong>🚀 Acceso Rápido:</strong> Si ya tienes credenciales de acceso, inicia sesión con tu usuario y contraseña.
                </div>
                
                <!-- LOGIN BUTTON -->
                <div style="text-align: center;">
                    <a href="login.php" class="btn-login">🔐 Iniciar Sesión</a>
                </div>
                
                <!-- FOOTER INFORMATION -->
                <div class="footer-text">
                    <p>¿No tienes cuenta? Contacta al administrador del sistema para obtener credenciales de acceso.</p>
                    <p style="margin-top: 15px;">
                        Sistema de Calificaciones v1.0 | 
                        <a href="#">Términos de Uso</a> | 
                        <a href="#">Política de Privacidad</a>
                    </p>
                </div>
                
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
