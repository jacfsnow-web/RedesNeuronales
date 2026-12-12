<?php
/**
 * ============================================================================
 * CREAR USUARIO
 * ============================================================================
 * Archivo: admin/usuarios/crear.php
 * Descripción: Formulario para crear nuevo usuario
 * Acceso: Solo administrador
 * ============================================================================
 */

session_start();

// Verificar sesión y rol
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}

require_once '../../config/conexion.php';
require_once '../../controllers/UsuariosController.php';
require_once '../../includes/validadores.php';
require_once '../../includes/helpers.php';

$errores = array();
$datos = array();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF token
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        $errores['csrf'] = 'Token de seguridad inválido';
    } else {
        // Recopilar datos
        $datos = array(
            'usuario' => $_POST['usuario'] ?? '',
            'email' => $_POST['email'] ?? '',
            'nombre' => $_POST['nombre'] ?? '',
            'contraseña' => $_POST['contraseña'] ?? '',
            'confirmar_contraseña' => $_POST['confirmar_contraseña'] ?? '',
            'rol' => $_POST['rol'] ?? '',
            'estado' => $_POST['estado'] ?? 'activo'
        );
        
        // Validar
        if (es_vacio($datos['usuario'])) {
            $errores['usuario'] = 'El usuario es requerido';
        } elseif (!es_longitud_valida($datos['usuario'], 3, 20)) {
            $errores['usuario'] = 'El usuario debe tener entre 3 y 20 caracteres';
        } elseif (!usuario_es_unico($datos['usuario'])) {
            $errores['usuario'] = 'Este usuario ya existe';
        }
        
        if (es_vacio($datos['email'])) {
            $errores['email'] = 'El email es requerido';
        } elseif (!es_email_valido($datos['email'])) {
            $errores['email'] = 'Email no válido';
        } elseif (!email_es_unico($datos['email'])) {
            $errores['email'] = 'Este email ya está registrado';
        }
        
        if (es_vacio($datos['nombre'])) {
            $errores['nombre'] = 'El nombre es requerido';
        } elseif (!es_longitud_valida($datos['nombre'], 3, 100)) {
            $errores['nombre'] = 'El nombre debe tener entre 3 y 100 caracteres';
        }
        
        if (es_vacio($datos['contraseña'])) {
            $errores['contraseña'] = 'La contraseña es requerida';
        } elseif (!contraseña_es_fuerte($datos['contraseña'])) {
            $errores['contraseña'] = 'La contraseña debe tener al menos 8 caracteres, mayúscula, minúscula, número y carácter especial';
        }
        
        if ($datos['contraseña'] !== $datos['confirmar_contraseña']) {
            $errores['confirmar_contraseña'] = 'Las contraseñas no coinciden';
        }
        
        if (!es_rol_valido($datos['rol'])) {
            $errores['rol'] = 'Rol no válido';
        }
        
        // Si no hay errores, crear usuario
        if (empty($errores)) {
            $resultado = UsuariosController::crear($datos);
            
            if ($resultado['exito']) {
                redirigir_con_mensaje('lista.php', $resultado['mensaje'], 'success');
            } else {
                $errores['general'] = $resultado['mensaje'];
            }
        }
    }
}

// Título de página
$titulo_pagina = 'Crear Usuario';

// Incluir header
require_once '../../includes/header.php';

?>

<div class="container-fluid py-4">
    
    <!-- BREADCRUMB -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Usuarios</a></li>
            <li class="breadcrumb-item active">Crear</li>
        </ol>
    </nav>
    
    <!-- ENCABEZADO -->
    <h2 class="mb-4"><i class="fas fa-user-plus"></i> Crear Nuevo Usuario</h2>
    
    <!-- ERRORES -->
    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong><i class="fas fa-exclamation-circle"></i> Errores encontrados:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errores as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- FORMULARIO -->
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <strong>Información del Usuario</strong>
                </div>
                <div class="card-body">
                    
                    <form method="POST" action="">
                        
                        <!-- CSRF Token -->
                        <?php echo campo_csrf(); ?>
                        
                        <!-- USUARIO -->
                        <div class="mb-3">
                            <label for="usuario" class="form-label">Usuario *</label>
                            <input type="text" class="form-control <?php echo isset($errores['usuario']) ? 'is-invalid' : ''; ?>" 
                                   id="usuario" name="usuario" value="<?php echo escapar($datos['usuario'] ?? ''); ?>"
                                   placeholder="Nombre de usuario (3-20 caracteres)">
                            <?php if (isset($errores['usuario'])): ?>
                                <div class="invalid-feedback"><?php echo $errores['usuario']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- EMAIL -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control <?php echo isset($errores['email']) ? 'is-invalid' : ''; ?>" 
                                   id="email" name="email" value="<?php echo escapar($datos['email'] ?? ''); ?>"
                                   placeholder="usuario@ejemplo.com">
                            <?php if (isset($errores['email'])): ?>
                                <div class="invalid-feedback"><?php echo $errores['email']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- NOMBRE -->
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre Completo *</label>
                            <input type="text" class="form-control <?php echo isset($errores['nombre']) ? 'is-invalid' : ''; ?>" 
                                   id="nombre" name="nombre" value="<?php echo escapar($datos['nombre'] ?? ''); ?>"
                                   placeholder="Nombre completo del usuario">
                            <?php if (isset($errores['nombre'])): ?>
                                <div class="invalid-feedback"><?php echo $errores['nombre']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- CONTRASEÑA -->
                        <div class="mb-3">
                            <label for="contraseña" class="form-label">Contraseña *</label>
                            <input type="password" class="form-control <?php echo isset($errores['contraseña']) ? 'is-invalid' : ''; ?>" 
                                   id="contraseña" name="contraseña" 
                                   placeholder="Min 8 car., mayúscula, minúscula, número y carácter especial">
                            <?php if (isset($errores['contraseña'])): ?>
                                <div class="invalid-feedback"><?php echo $errores['contraseña']; ?></div>
                            <?php endif; ?>
                            <small class="text-muted d-block mt-2">
                                <i class="fas fa-info-circle"></i> Requisitos: Mínimo 8 caracteres, al menos una mayúscula, una minúscula, un número y un carácter especial.
                            </small>
                        </div>
                        
                        <!-- CONFIRMAR CONTRASEÑA -->
                        <div class="mb-3">
                            <label for="confirmar_contraseña" class="form-label">Confirmar Contraseña *</label>
                            <input type="password" class="form-control <?php echo isset($errores['confirmar_contraseña']) ? 'is-invalid' : ''; ?>" 
                                   id="confirmar_contraseña" name="confirmar_contraseña" 
                                   placeholder="Repite la contraseña">
                            <?php if (isset($errores['confirmar_contraseña'])): ?>
                                <div class="invalid-feedback"><?php echo $errores['confirmar_contraseña']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- ROL -->
                        <div class="mb-3">
                            <label for="rol" class="form-label">Rol *</label>
                            <select class="form-select <?php echo isset($errores['rol']) ? 'is-invalid' : ''; ?>" 
                                    id="rol" name="rol">
                                <option value="">-- Selecciona un rol --</option>
                                <option value="admin" <?php echo (isset($datos['rol']) && $datos['rol'] == 'admin') ? 'selected' : ''; ?>>
                                    Administrador
                                </option>
                                <option value="docente" <?php echo (isset($datos['rol']) && $datos['rol'] == 'docente') ? 'selected' : ''; ?>>
                                    Docente
                                </option>
                                <option value="alumno" <?php echo (isset($datos['rol']) && $datos['rol'] == 'alumno') ? 'selected' : ''; ?>>
                                    Estudiante
                                </option>
                            </select>
                            <?php if (isset($errores['rol'])): ?>
                                <div class="invalid-feedback"><?php echo $errores['rol']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- ESTADO -->
                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado Inicial</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="activo" selected>Activo</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                        
                        <!-- BOTONES -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="lista.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Crear Usuario
                            </button>
                        </div>
                        
                    </form>
                    
                </div>
            </div>
        </div>
        
        <!-- INFORMACIÓN ADICIONAL -->
        <div class="col-lg-6">
            <div class="card bg-light">
                <div class="card-header bg-info text-white">
                    <strong><i class="fas fa-circle-info"></i> Información</strong>
                </div>
                <div class="card-body">
                    <h6>Requisitos de Contraseña:</h6>
                    <ul>
                        <li>Mínimo 8 caracteres</li>
                        <li>Al menos una letra mayúscula (A-Z)</li>
                        <li>Al menos una letra minúscula (a-z)</li>
                        <li>Al menos un número (0-9)</li>
                        <li>Al menos un carácter especial (!@#$%^&*)</li>
                    </ul>
                    
                    <hr>
                    
                    <h6>Ejemplo de Contraseña Válida:</h6>
                    <code>MiPassword123!</code>
                    
                    <hr>
                    
                    <h6>Roles Disponibles:</h6>
                    <ul>
                        <li><strong>Administrador:</strong> Acceso total al sistema</li>
                        <li><strong>Docente:</strong> Captura y publicación de calificaciones</li>
                        <li><strong>Estudiante:</strong> Consulta de calificaciones</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
</div>

<?php require_once '../../includes/footer.php'; ?>
