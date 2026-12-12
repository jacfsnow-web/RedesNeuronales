<?php
/**
 * ============================================================================
 * EDITAR USUARIO
 * ============================================================================
 * Archivo: admin/usuarios/editar.php
 * Descripción: Formulario para editar usuario existente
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

// Obtener ID del usuario
$id_usuario = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_usuario == 0) {
    redirigir_con_mensaje('lista.php', 'Usuario no encontrado', 'danger');
}

// Obtener datos del usuario
$usuario = UsuariosController::obtener_por_id($id_usuario);
if (!$usuario) {
    redirigir_con_mensaje('lista.php', 'Usuario no encontrado', 'danger');
}

$errores = array();
$datos = $usuario;

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF token
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        $errores['csrf'] = 'Token de seguridad inválido';
    } else {
        // Recopilar datos
        $datos_actualizar = array(
            'nombre' => $_POST['nombre'] ?? '',
            'email' => $_POST['email'] ?? '',
            'rol' => $_POST['rol'] ?? '',
            'estado' => $_POST['estado'] ?? ''
        );
        
        // Validar
        if (es_vacio($datos_actualizar['nombre'])) {
            $errores['nombre'] = 'El nombre es requerido';
        } elseif (!es_longitud_valida($datos_actualizar['nombre'], 3, 100)) {
            $errores['nombre'] = 'El nombre debe tener entre 3 y 100 caracteres';
        }
        
        if (es_vacio($datos_actualizar['email'])) {
            $errores['email'] = 'El email es requerido';
        } elseif (!es_email_valido($datos_actualizar['email'])) {
            $errores['email'] = 'Email no válido';
        } elseif ($datos_actualizar['email'] != $usuario['email'] && !email_es_unico($datos_actualizar['email'], $id_usuario)) {
            $errores['email'] = 'Este email ya está registrado';
        }
        
        if (!es_rol_valido($datos_actualizar['rol'])) {
            $errores['rol'] = 'Rol no válido';
        }
        
        if (!es_estado_valido($datos_actualizar['estado'])) {
            $errores['estado'] = 'Estado no válido';
        }
        
        // Si no hay errores, actualizar usuario
        if (empty($errores)) {
            $resultado = UsuariosController::actualizar($id_usuario, $datos_actualizar);
            
            if ($resultado['exito']) {
                redirigir_con_mensaje('lista.php', $resultado['mensaje'], 'success');
            } else {
                $errores['general'] = $resultado['mensaje'];
            }
        }
    }
}

// Título de página
$titulo_pagina = 'Editar Usuario';

// Incluir header
require_once '../../includes/header.php';

?>

<div class="container-fluid py-4">
    
    <!-- BREADCRUMB -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lista.php">Usuarios</a></li>
            <li class="breadcrumb-item active">Editar</li>
        </ol>
    </nav>
    
    <!-- ENCABEZADO -->
    <h2 class="mb-4"><i class="fas fa-edit"></i> Editar Usuario</h2>
    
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
    
    <!-- TABS -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab">
                <i class="fas fa-user"></i> Datos Personales
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="seguridad-tab" data-bs-toggle="tab" data-bs-target="#seguridad" type="button" role="tab">
                <i class="fas fa-lock"></i> Seguridad
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">
                <i class="fas fa-info-circle"></i> Información
            </button>
        </li>
    </ul>
    
    <!-- CONTENIDO TABS -->
    <div class="tab-content">
        
        <!-- TAB 1: DATOS PERSONALES -->
        <div class="tab-pane fade show active" id="datos" role="tabpanel">
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <strong>Datos Personales</strong>
                        </div>
                        <div class="card-body">
                            
                            <form method="POST" action="">
                                
                                <!-- CSRF Token -->
                                <?php echo campo_csrf(); ?>
                                
                                <!-- ID -->
                                <div class="mb-3">
                                    <label class="form-label">ID de Usuario</label>
                                    <input type="text" class="form-control" value="<?php echo $usuario['id_usuario']; ?>" disabled>
                                </div>
                                
                                <!-- USUARIO -->
                                <div class="mb-3">
                                    <label class="form-label">Usuario</label>
                                    <input type="text" class="form-control" value="<?php echo escapar($usuario['usuario']); ?>" disabled>
                                    <small class="text-muted">El usuario no se puede cambiar</small>
                                </div>
                                
                                <!-- EMAIL -->
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control <?php echo isset($errores['email']) ? 'is-invalid' : ''; ?>" 
                                           id="email" name="email" value="<?php echo escapar($datos['email'] ?? ''); ?>">
                                    <?php if (isset($errores['email'])): ?>
                                        <div class="invalid-feedback"><?php echo $errores['email']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- NOMBRE -->
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre Completo *</label>
                                    <input type="text" class="form-control <?php echo isset($errores['nombre']) ? 'is-invalid' : ''; ?>" 
                                           id="nombre" name="nombre" value="<?php echo escapar($datos['nombre'] ?? ''); ?>">
                                    <?php if (isset($errores['nombre'])): ?>
                                        <div class="invalid-feedback"><?php echo $errores['nombre']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- ROL -->
                                <div class="mb-3">
                                    <label for="rol" class="form-label">Rol *</label>
                                    <select class="form-select <?php echo isset($errores['rol']) ? 'is-invalid' : ''; ?>" 
                                            id="rol" name="rol">
                                        <option value="admin" <?php echo ($datos['rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
                                        <option value="docente" <?php echo ($datos['rol'] == 'docente') ? 'selected' : ''; ?>>Docente</option>
                                        <option value="alumno" <?php echo ($datos['rol'] == 'alumno') ? 'selected' : ''; ?>>Estudiante</option>
                                    </select>
                                    <?php if (isset($errores['rol'])): ?>
                                        <div class="invalid-feedback"><?php echo $errores['rol']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- ESTADO -->
                                <div class="mb-3">
                                    <label for="estado" class="form-label">Estado *</label>
                                    <select class="form-select <?php echo isset($errores['estado']) ? 'is-invalid' : ''; ?>" 
                                            id="estado" name="estado">
                                        <option value="activo" <?php echo ($datos['estado'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                                        <option value="inactivo" <?php echo ($datos['estado'] == 'inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                                        <option value="suspendido" <?php echo ($datos['estado'] == 'suspendido') ? 'selected' : ''; ?>>Suspendido</option>
                                    </select>
                                    <?php if (isset($errores['estado'])): ?>
                                        <div class="invalid-feedback"><?php echo $errores['estado']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- BOTONES -->
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="lista.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Guardar Cambios
                                    </button>
                                </div>
                                
                            </form>
                            
                        </div>
                    </div>
                </div>
                
                <!-- INFORMACIÓN -->
                <div class="col-lg-6">
                    <div class="card bg-light">
                        <div class="card-header bg-info text-white">
                            <strong><i class="fas fa-info-circle"></i> Información</strong>
                        </div>
                        <div class="card-body">
                            <p><strong>ID de Usuario:</strong> #<?php echo $usuario['id_usuario']; ?></p>
                            <p><strong>Usuario:</strong> <?php echo escapar($usuario['usuario']); ?></p>
                            <p><strong>Creado:</strong> <?php echo formatear_fecha($usuario['fecha_creacion']); ?></p>
                            <p><strong>Última Actualización:</strong> <?php echo formatear_fecha($usuario['fecha_actualizacion']); ?></p>
                            
                            <hr>
                            
                            <h6>Notas:</h6>
                            <ul>
                                <li>El nombre de usuario no puede modificarse</li>
                                <li>Puedes cambiar el email, rol y estado</li>
                                <li>Para cambiar contraseña, usa la pestaña "Seguridad"</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- TAB 2: SEGURIDAD -->
        <div class="tab-pane fade" id="seguridad" role="tabpanel">
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header bg-warning text-dark">
                            <strong><i class="fas fa-lock"></i> Cambiar Contraseña</strong>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="acciones.php">
                                <input type="hidden" name="accion" value="cambiar_contraseña">
                                <input type="hidden" name="id" value="<?php echo $usuario['id_usuario']; ?>">
                                <?php echo campo_csrf(); ?>
                                
                                <div class="mb-3">
                                    <label for="nueva_contraseña" class="form-label">Nueva Contraseña *</label>
                                    <input type="password" class="form-control" id="nueva_contraseña" name="nueva_contraseña"
                                           placeholder="Mín 8 caracteres, mayúscula, minúscula, número y especial">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirmar_nueva_contraseña" class="form-label">Confirmar Contraseña *</label>
                                    <input type="password" class="form-control" id="confirmar_nueva_contraseña" name="confirmar_nueva_contraseña"
                                           placeholder="Repite la contraseña">
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-key"></i> Cambiar Contraseña
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- TAB 3: INFORMACIÓN -->
        <div class="tab-pane fade" id="info" role="tabpanel">
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <strong><i class="fas fa-history"></i> Historial</strong>
                        </div>
                        <div class="card-body">
                            <p><strong>Creado:</strong></p>
                            <p><?php echo formatear_fecha($usuario['fecha_creacion']); ?></p>
                            
                            <hr>
                            
                            <p><strong>Última Actualización:</strong></p>
                            <p><?php echo formatear_fecha($usuario['fecha_actualizacion']); ?></p>
                            
                            <hr>
                            
                            <p><strong>Estado Actual:</strong></p>
                            <p><?php echo badge_estado($usuario['estado']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    
</div>

<?php require_once '../../includes/footer.php'; ?>
