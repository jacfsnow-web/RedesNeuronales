<?php
/**
 * ============================================================================
 * PÁGINA DE LOGIN
 * ============================================================================
 * Archivo: login.php
 * Descripción: Formulario de autenticación con validación de credenciales
 * Seguridad: password_verify, consultas preparadas, validación de entrada
 * ============================================================================
 */

// Iniciar sesión
session_start();

// Incluir conexión a BD
require_once __DIR__ . '/config/conexion.php';

// Si ya está autenticado, redirigir al dashboard
if (isset($_SESSION['id_usuario'])) {
    // Redirigir según rol
    $rol = $_SESSION['rol'];
    switch ($rol) {
        case 'administrador':
            header('Location: admin/dashboard.php');
            break;
        case 'docente':
            header('Location: docente/dashboard.php');
            break;
        case 'alumno':
            header('Location: alumno/dashboard.php');
            break;
    }
    exit();
}

// ============================================================================
// PROCESAR FORMULARIO DE LOGIN
// ============================================================================

$error = '';
$usuario_ingresado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Obtener datos del formulario
    $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Validar que no estén vacíos
    if (empty($usuario) || empty($password)) {
        $error = 'Usuario y contraseña son requeridos';
        $usuario_ingresado = htmlspecialchars($usuario);
    } else {
        
        try {
            // Consulta preparada para buscar usuario
            $sql = "SELECT id_usuario, nombre, apellido, usuario, password, rol, estado 
                    FROM usuarios 
                    WHERE usuario = ?";
            
            $datos = ConexionBD::obtener_fila($sql, array($usuario));
            
            if ($datos) {
                
                // Verificar que el usuario esté activo
                if ($datos['estado'] !== 'activo') {
                    $error = 'Este usuario está inactivo. Contacte al administrador.';
                    $usuario_ingresado = htmlspecialchars($usuario);
                }
                // Verificar contraseña usando password_verify
                elseif (!password_verify($password, $datos['password'])) {
                    $error = 'Usuario o contraseña incorrecta';
                    $usuario_ingresado = htmlspecialchars($usuario);
                }
                else {
                    // ============================================================
                    // LOGIN EXITOSO - CREAR SESIÓN
                    // ============================================================
                    
                    // Regenerar ID de sesión (seguridad)
                    session_regenerate_id(true);
                    
                    // Crear sesión
                    $_SESSION['id_usuario'] = $datos['id_usuario'];
                    $_SESSION['usuario'] = $datos['usuario'];
                    $_SESSION['nombre'] = $datos['nombre'] . ' ' . $datos['apellido'];
                    $_SESSION['rol'] = $datos['rol'];
                    $_SESSION['inicio_sesion'] = time();
                    $_SESSION['token'] = bin2hex(random_bytes(32));
                    
                    // Redirigir según rol
                    switch ($datos['rol']) {
                        case 'administrador':
                            header('Location: admin/dashboard.php');
                            break;
                        case 'docente':
                            header('Location: docente/dashboard.php');
                            break;
                        case 'alumno':
                            header('Location: alumno/dashboard.php');
                            break;
                    }
                    exit();
                }
                
            } else {
                // Usuario no encontrado
                $error = 'Usuario o contraseña incorrecta';
                $usuario_ingresado = htmlspecialchars($usuario);
            }
            
        } catch (Exception $e) {
            // Error de base de datos
            $error = 'Error en el servidor. Por favor, intenta más tarde.';
            error_log('Error en login: ' . $e->getMessage());
        }
    }
}

// Obtener mensaje de error si viene como parámetro GET
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'sesion_expirada':
            $error = 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.';
            break;
        case 'acceso_denegado':
            $error = 'No tienes permisos para acceder a esa página.';
            break;
        case 'rol_invalido':
            $error = 'Tu rol de usuario es inválido.';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Calificaciones</title>
    
    <!-- Bootstrap 5 CSS -->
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
        
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 15px;
        }
        
        .login-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            padding: 40px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .login-header h1 {
            color: #667eea;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: #6c757d;
            font-size: 14px;
            margin: 0;
        }
        
        .login-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 30px;
            margin: 0 auto 15px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            display: block;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            padding: 10px 15px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            outline: none;
        }
        
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .alert {
            border-radius: 6px;
            margin-bottom: 20px;
            border: none;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 20px;
            color: #6c757d;
            font-size: 12px;
        }
        
        .credentials-info {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 6px;
            margin-top: 30px;
            font-size: 12px;
        }
        
        .credentials-info h6 {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 10px;
            margin-top: 0;
        }
        
        .credentials-info p {
            margin-bottom: 5px;
            color: #495057;
        }
        
        .credentials-info code {
            background: white;
            padding: 2px 6px;
            border-radius: 3px;
            color: #e83e8c;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            
            <!-- Header -->
            <div class="login-header">
                <div class="login-icon">📚</div>
                <h1>Sistema de Calificaciones</h1>
                <p>Gestión de Calificaciones Universitarias</p>
            </div>
            
            <!-- Mostrar errores -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <!-- Mostrar mensaje de información de credenciales (solo en desarrollo) -->
            <div class="alert alert-info" role="alert">
                <strong>ℹ️ Datos de Prueba:</strong><br>
                <small>
                    <strong>Admin:</strong> admin / Admin123!<br>
                    <strong>Docente:</strong> docente1 / Docente123!<br>
                    <strong>Alumno:</strong> alumno1 / Alumno123!
                </small>
            </div>
            
            <!-- Formulario de Login -->
            <form method="POST" action="login.php">
                
                <!-- Campo Usuario -->
                <div class="form-group">
                    <label for="usuario" class="form-label">👤 Usuario</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="usuario" 
                        name="usuario" 
                        placeholder="Ingresa tu usuario"
                        value="<?php echo $usuario_ingresado; ?>"
                        required
                        autocomplete="username"
                    >
                </div>
                
                <!-- Campo Contraseña -->
                <div class="form-group">
                    <label for="password" class="form-label">🔒 Contraseña</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password" 
                        placeholder="Ingresa tu contraseña"
                        required
                        autocomplete="current-password"
                    >
                </div>
                
                <!-- Botón Login -->
                <button type="submit" class="btn-login">
                    🔓 Iniciar Sesión
                </button>
                
            </form>
            
            <!-- Información de credenciales -->
            <div class="credentials-info">
                <h6>🔐 Credenciales de Prueba</h6>
                <p><strong>Administrador:</strong> <code>admin</code> / <code>Admin123!</code></p>
                <p><strong>Docente 1:</strong> <code>docente1</code> / <code>Docente123!</code></p>
                <p><strong>Docente 2:</strong> <code>docente2</code> / <code>Docente123!</code></p>
                <p><strong>Alumno 1:</strong> <code>alumno1</code> / <code>Alumno123!</code></p>
                <p style="margin-bottom: 0;"><strong>Todos los alumnos:</strong> <code>Alumno123!</code></p>
            </div>
            
        </div>
        
        <!-- Footer -->
        <div class="login-footer" style="margin-top: 20px; color: white;">
            <p>&copy; 2024 Sistema Web de Gestión de Calificaciones<br>
            Universidad • Fase 3</p>
        </div>
        
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Script para enfocar en el campo de usuario
        document.addEventListener('DOMContentLoaded', function() {
            const usuarioInput = document.getElementById('usuario');
            if (usuarioInput.value === '') {
                usuarioInput.focus();
            } else {
                document.getElementById('password').focus();
            }
        });
    </script>
    
</body>
</html>
