<?php
/**
 * ============================================================================
 * ERROR 500
 * ============================================================================
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error del Servidor - 500</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #dc3545 0%, #a71d2a 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .error-card { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); padding: 60px 40px; text-align: center; max-width: 480px; width: 100%; }
        .error-icon { font-size: 80px; margin-bottom: 20px; color: #dc3545; }
        .btn-volver { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #dc3545 0%, #a71d2a 100%); color: white; text-decoration: none; border-radius: 10px; font-weight: 600; transition: all 0.3s; }
        .btn-volver:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,53,69,0.4); }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <h1 class="fw-bold text-danger mb-3">500</h1>
        <p class="text-muted mb-4">Ha ocurrido un error en el servidor. Por favor, intenta mas tarde.</p>
        <a href="index.php" class="btn-volver">Ir al inicio</a>
    </div>
</body>
</html>
