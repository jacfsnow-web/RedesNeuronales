<?php
/**
 * ============================================================================
 * PÁGINA: ACCESO DENEGADO
 * ============================================================================
 * Archivo: acceso_denegado.php
 * Descripción: Mostrar mensaje cuando usuario no tiene permiso
 * ============================================================================
 */

session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Denegado - Sistema de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .error-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            padding: 60px 40px;
            text-align: center;
            max-width: 500px;
        }
        
        .error-icon {
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 20px;
        }
        
        h1 {
            color: #dc3545;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        p {
            color: #6c757d;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .btn-volver {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-volver:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #dc3545;
            padding: 15px;
            margin-top: 30px;
            border-radius: 6px;
            text-align: left;
            font-size: 14px;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">🚫</div>
        <h1>Acceso Denegado</h1>
        <p>No tienes permisos para acceder a esta página.</p>
        <p>Solo los usuarios con rol específico pueden ingresar aquí.</p>
        
        <?php if (isset($_SESSION['usuario'])): ?>
            <p style="font-size: 14px; color: #6c757d;">
                <strong>Usuario actual:</strong> <?php echo htmlspecialchars($_SESSION['usuario']); ?><br>
                <strong>Rol:</strong> <?php echo htmlspecialchars($_SESSION['rol']); ?>
            </p>
        <?php endif; ?>
        
        <a href="<?php echo isset($_SESSION['rol']) ? (
            $_SESSION['rol'] === 'administrador' ? 'admin/dashboard.php' :
            ($_SESSION['rol'] === 'docente' ? 'docente/dashboard.php' :
            'alumno/dashboard.php')
        ) : 'login.php'; ?>" class="btn-volver">
            ← Volver al inicio
        </a>
        
        <div class="info-box">
            <strong>¿Necesitas ayuda?</strong><br>
            Si crees que esto es un error, contacta al administrador del sistema.
        </div>
    </div>
</body>
</html>
