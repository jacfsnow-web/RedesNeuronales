<?php
/**
 * ============================================================================
 * ERROR 404
 * ============================================================================
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagina no encontrada - 404</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .error-card { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); padding: 60px 40px; text-align: center; max-width: 480px; width: 100%; }
        .error-icon { font-size: 80px; margin-bottom: 20px; color: #667eea; }
        .btn-volver { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 10px; font-weight: 600; transition: all 0.3s; }
        .btn-volver:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(102,126,234,0.4); }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon"><i class="fas fa-search"></i></div>
        <h1 class="fw-bold text-primary mb-3">404</h1>
        <p class="text-muted mb-4">La pagina que buscas no existe o ha sido movida.</p>
        <a href="index.php" class="btn-volver">Ir al inicio</a>
    </div>
</body>
</html>
