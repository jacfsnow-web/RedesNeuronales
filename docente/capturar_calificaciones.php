<?php
/**
 * ============================================================================
 * CAPTURAR CALIFICACIONES - DOCENTE
 * ============================================================================
 * Archivo: docente/capturar_calificaciones.php
 * Descripcion: Captura masiva de calificaciones por grupo y unidad
 * Acceso: Solo docente (debe ser su grupo asignado)
 * ============================================================================
 */

session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../login.php?error=acceso_denegado');
    exit();
}

require_once '../config/conexion.php';
require_once '../controllers/CalificacionesController.php';
require_once '../includes/helpers.php';

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'] ?? 'Docente';

// Obtener id_docente
$sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
$id_docente = ConexionBD::obtener_valor($sql, [$id_usuario]);

if (!$id_docente) {
    header('Location: dashboard.php?error=docente_no_encontrado');
    exit();
}

// Parametros
$id_grupo = isset($_GET['id_grupo']) ? (int)$_GET['id_grupo'] : 0;
$unidad = isset($_GET['unidad']) ? (int)$_GET['unidad'] : 1;
if ($unidad < 1) $unidad = 1;
if ($unidad > 10) $unidad = 10;

if ($id_grupo <= 0) {
    header('Location: mis_grupos.php?error=grupo_invalido');
    exit();
}

// Verificar pertenencia
if (!CalificacionesController::verificar_pertenencia_docente($id_docente, $id_grupo)) {
    header('Location: mis_grupos.php?error=grupo_no_pertenece');
    exit();
}

// Obtener info del grupo
$sql = "SELECT g.*, m.nombre_materia, m.codigo_materia
        FROM grupos g
        JOIN materias m ON g.id_materia = m.id_materia
        WHERE g.id_grupo = ? AND g.estado = 'activo'";
$grupo_info = ConexionBD::obtener_fila($sql, [$id_grupo]);

if (!$grupo_info) {
    header('Location: mis_grupos.php?error=grupo_no_encontrado');
    exit();
}

// Obtener alumnos inscritos
$sql = "SELECT a.id_alumno, a.numero_matricula, u.nombre, u.apellido
        FROM grupo_alumnos ga
        JOIN alumnos a ON ga.id_alumno = a.id_alumno
        JOIN usuarios u ON a.id_usuario = u.id_usuario
        WHERE ga.id_grupo = ? AND ga.estado = 'inscrito'
        ORDER BY u.apellido, u.nombre";
$alumnos = ConexionBD::obtener_filas($sql, [$id_grupo]);

// Obtener calificaciones existentes para este grupo y unidad
$calificaciones_existentes = [];
foreach (CalificacionesController::obtener_por_grupo($id_grupo, $id_docente, $unidad) as $c) {
    $calificaciones_existentes[$c['id_alumno']] = $c;
}

// Procesar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf_token($_POST['csrf_token'] ?? '')) {
        redirigir_con_mensaje("capturar_calificaciones.php?id_grupo=$id_grupo&unidad=$unidad", 'Token de seguridad invalido', 'danger');
    }

    $accion = $_POST['accion'] ?? '';
    $unidad_post = isset($_POST['unidad']) ? (int)$_POST['unidad'] : $unidad;
    if ($unidad_post < 1) $unidad_post = 1;
    if ($unidad_post > 10) $unidad_post = 10;

    $errores = [];
    $guardados = 0;
    $eliminados = 0;

    $califs = $_POST['calificaciones'] ?? [];

    foreach ($califs as $id_alumno => $datos_alumno) {
        $calif = trim($datos_alumno['calificacion'] ?? '');
        $descripcion = trim($datos_alumno['descripcion'] ?? '');
        $fecha_eval = trim($datos_alumno['fecha_evaluacion'] ?? '');
        $observaciones = trim($datos_alumno['observaciones'] ?? '');

        $id_alumno = (int)$id_alumno;

        // Si está vacío y existe borrador previo, eliminar
        if ($calif === '' && isset($calificaciones_existentes[$id_alumno])) {
            if ($calificaciones_existentes[$id_alumno]['estado'] === 'borrador') {
                $res = CalificacionesController::eliminar($calificaciones_existentes[$id_alumno]['id_calificacion'], $id_docente, false);
                if ($res['exito']) $eliminados++;
            }
            continue;
        }

        if ($calif === '') {
            continue;
        }

        // Validar calificación numérica
        if (!CalificacionesController::validar_calificacion($calif)) {
            $errores[] = "Calificacion invalida para el alumno ID $id_alumno";
            continue;
        }

        // Si ya existe publicada/editada, no sobrescribir con borrador
        if (isset($calificaciones_existentes[$id_alumno]) && in_array($calificaciones_existentes[$id_alumno]['estado'], ['publicada', 'editada'])) {
            continue;
        }

        $res = CalificacionesController::guardar_borrador([
            'id_alumno' => $id_alumno,
            'id_grupo' => $id_grupo,
            'id_docente' => $id_docente,
            'unidad' => $unidad_post,
            'calificacion' => $calif,
            'descripcion_evaluacion' => $descripcion,
            'fecha_evaluacion' => $fecha_eval ?: date('Y-m-d'),
            'observaciones' => $observaciones
        ]);

        if ($res['exito']) {
            $guardados++;
        } else {
            $errores[] = $res['mensaje'];
        }
    }

    // Si accion es publicar, publicar todas las del grupo/unidad que tengan valor
    if ($accion === 'publicar') {
        $publicados = 0;
        $errores_pub = [];

        // Refrescar existentes tras guardar
        $existentes_actual = [];
        foreach (CalificacionesController::obtener_por_grupo($id_grupo, $id_docente, $unidad_post) as $c) {
            $existentes_actual[$c['id_alumno']] = $c;
        }

        foreach ($alumnos as $alumno) {
            $id_al = (int)$alumno['id_alumno'];
            $datos_enviados = $califs[$id_al] ?? [];
            $calif_enviada = trim($datos_enviados['calificacion'] ?? '');

            // Si el docente envió una calificación vacía y no existe registro, omitir (no se puede publicar null)
            if ($calif_enviada === '' && !isset($existentes_actual[$id_al])) {
                continue;
            }

            // Si hay registro existente
            if (isset($existentes_actual[$id_al])) {
                $c = $existentes_actual[$id_al];
                if ($c['estado'] === 'borrador' && $c['calificacion'] !== null) {
                    $res = CalificacionesController::publicar($c['id_calificacion'], $id_docente);
                    if ($res['exito']) {
                        $publicados++;
                    } else {
                        $errores_pub[] = $res['mensaje'];
                    }
                }
            } else {
                // Tratar de crear borrador primero y luego publicar (si el docente envió valor)
                if ($calif_enviada !== '' && CalificacionesController::validar_calificacion($calif_enviada)) {
                    $res_guardar = CalificacionesController::guardar_borrador([
                        'id_alumno' => $id_al,
                        'id_grupo' => $id_grupo,
                        'id_docente' => $id_docente,
                        'unidad' => $unidad_post,
                        'calificacion' => $calif_enviada,
                        'descripcion_evaluacion' => trim($datos_enviados['descripcion'] ?? ''),
                        'fecha_evaluacion' => !empty($datos_enviados['fecha_evaluacion']) ? $datos_enviados['fecha_evaluacion'] : date('Y-m-d'),
                        'observaciones' => trim($datos_enviados['observaciones'] ?? '')
                    ]);
                    if ($res_guardar['exito']) {
                        $res_pub = CalificacionesController::publicar($res_guardar['id'], $id_docente);
                        if ($res_pub['exito']) {
                            $publicados++;
                        } else {
                            $errores_pub[] = $res_pub['mensaje'];
                        }
                    } else {
                        $errores_pub[] = $res_guardar['mensaje'];
                    }
                }
            }
        }

        if (empty($errores) && empty($errores_pub)) {
            redirigir_con_mensaje("capturar_calificaciones.php?id_grupo=$id_grupo&unidad=$unidad_post", "Publicadas $publicados calificaciones correctamente", 'success');
        } else {
            $msg = "Publicadas $publicados calificaciones. " . implode(', ', array_merge($errores, $errores_pub));
            redirigir_con_mensaje("capturar_calificaciones.php?id_grupo=$id_grupo&unidad=$unidad_post", $msg, 'warning');
        }
    } else {
        // Solo guardar borrador
        if (empty($errores)) {
            redirigir_con_mensaje("capturar_calificaciones.php?id_grupo=$id_grupo&unidad=$unidad_post", "Guardadas $guardados calificaciones como borrador", 'success');
        } else {
            $msg = "Guardadas $guardados calificaciones. Errores: " . implode(', ', $errores);
            redirigir_con_mensaje("capturar_calificaciones.php?id_grupo=$id_grupo&unidad=$unidad_post", $msg, 'warning');
        }
    }
}

// Fecha por defecto hoy
$fecha_hoy = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Capturar Calificaciones - Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .navbar-sistema { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
        .input-calif { max-width: 120px; }
        .readonly-calif { background: #e9ecef; padding: 6px 12px; border-radius: 4px; display: inline-block; }
    </style>
</head>
<body class="rol-docente">
    <nav class="navbar navbar-expand-lg navbar-sistema">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-graduation-cap"></i> Sistema de Calificaciones</span>
            <div class="ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user-circle me-1"></i> <?php echo escapar($nombre_usuario); ?> (Docente)</span>
                <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    <div class="container-fluid main-content">
        <div class="row">
            <div class="col-lg-3">
                <?php require_once '../includes/menu_docente.php'; ?>
            </div>
            <div class="col-lg-9">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="mis_grupos.php">Mis Grupos</a></li>
                        <li class="breadcrumb-item"><a href="alumnos_grupo.php?id_grupo=<?php echo (int)$grupo_info['id_grupo']; ?>">Alumnos del Grupo</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Capturar Calificaciones</li>
                    </ol>
                </nav>

                <?php echo mostrar_mensaje_flash(); ?>

                <div class="group-info">
                    <h5 class="mb-2" style="color: #17a2b8; font-weight: bold;">
                        <?php echo escapar($grupo_info['nombre_materia'] . ' (' . $grupo_info['codigo_materia'] . ')'); ?>
                    </h5>
                    <p class="mb-1">
                        <strong>Grupo:</strong> <?php echo escapar($grupo_info['codigo_grupo'] . ' - ' . $grupo_info['nombre_grupo']); ?> |
                        <strong>Total Alumnos:</strong> <?php echo count($alumnos); ?> |
                        <strong>Unidad:</strong> <?php echo (int)$unidad; ?>
                    </p>
                </div>

                <?php if (count($alumnos) > 0): ?>
                <div class="table-card">
                    <form method="POST" action="capturar_calificaciones.php?id_grupo=<?php echo (int)$id_grupo; ?>">
                        <?php echo campo_csrf(); ?>
                        <div class="row mb-3 align-items-end">
                            <div class="col-md-3">
                                <label for="unidad" class="form-label">Unidad</label>
                                <select name="unidad" id="unidad" class="form-select" onchange="window.location.href='capturar_calificaciones.php?id_grupo=<?php echo (int)$id_grupo; ?>&unidad='+this.value">
                                    <?php for ($i = 1; $i <= 10; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $i == $unidad ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-9 text-end">
                                <button type="submit" name="accion" value="guardar" class="btn btn-warning"><i class="fas fa-save me-1"></i> Guardar Borrador</button>
                                <button type="submit" name="accion" value="publicar" class="btn btn-success ms-2" onclick="return confirm('¿Estas seguro de publicar las calificaciones? Esta accion notificara a los alumnos.');"><i class="fas fa-bullhorn me-1"></i> Publicar Calificaciones</button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Alumno</th>
                                        <th>Matricula</th>
                                        <th>Calificacion</th>
                                        <th>Descripcion</th>
                                        <th>Fecha Eval.</th>
                                        <th>Observaciones</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alumnos as $alumno):
                                        $id_al = (int)$alumno['id_alumno'];
                                        $existe = $calificaciones_existentes[$id_al] ?? null;
                                        $estado = $existe ? $existe['estado'] : null;
                                        $readonly = in_array($estado, ['publicada', 'editada']);
                                    ?>
                                    <tr>
                                        <td><?php echo escapar($alumno['apellido'] . ', ' . $alumno['nombre']); ?></td>
                                        <td><?php echo escapar($alumno['numero_matricula']); ?></td>
                                        <td>
                                            <?php if ($readonly): ?>
                                                <span class="readonly-calif"><?php echo formatear_numero($existe['calificacion']); ?></span>
                                                <input type="hidden" name="calificaciones[<?php echo $id_al; ?>][calificacion]" value="<?php echo escapar($existe['calificacion']); ?>">
                                            <?php else: ?>
                                                <input type="number" step="0.01" min="0" max="100" name="calificaciones[<?php echo $id_al; ?>][calificacion]" class="form-control input-calif" value="<?php echo $existe ? escapar($existe['calificacion']) : ''; ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($readonly): ?>
                                                <span class="text-muted small"><?php echo escapar($existe['descripcion_evaluacion'] ?? ''); ?></span>
                                                <input type="hidden" name="calificaciones[<?php echo $id_al; ?>][descripcion]" value="<?php echo escapar($existe['descripcion_evaluacion'] ?? ''); ?>">
                                            <?php else: ?>
                                                <input type="text" name="calificaciones[<?php echo $id_al; ?>][descripcion]" class="form-control" value="<?php echo $existe ? escapar($existe['descripcion_evaluacion']) : ''; ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($readonly): ?>
                                                <span class="text-muted small"><?php echo escapar($existe['fecha_evaluacion'] ?? ''); ?></span>
                                                <input type="hidden" name="calificaciones[<?php echo $id_al; ?>][fecha_evaluacion]" value="<?php echo escapar($existe['fecha_evaluacion'] ?? ''); ?>">
                                            <?php else: ?>
                                                <input type="date" name="calificaciones[<?php echo $id_al; ?>][fecha_evaluacion]" class="form-control" value="<?php echo $existe ? escapar($existe['fecha_evaluacion']) : $fecha_hoy; ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($readonly): ?>
                                                <span class="text-muted small"><?php echo escapar($existe['observaciones'] ?? ''); ?></span>
                                                <input type="hidden" name="calificaciones[<?php echo $id_al; ?>][observaciones]" value="<?php echo escapar($existe['observaciones'] ?? ''); ?>">
                                            <?php else: ?>
                                                <textarea name="calificaciones[<?php echo $id_al; ?>][observaciones]" class="form-control" rows="1"><?php echo $existe ? escapar($existe['observaciones']) : ''; ?></textarea>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($estado === 'borrador'): ?>
                                                <span class="badge bg-warning text-dark">Borrador</span>
                                            <?php elseif ($estado === 'publicada'): ?>
                                                <span class="badge bg-success">Publicada</span>
                                            <?php elseif ($estado === 'editada'): ?>
                                                <span class="badge bg-info text-dark">Editada</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Sin calificar</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <button type="submit" name="accion" value="guardar" class="btn btn-warning"><i class="fas fa-save me-1"></i> Guardar Borrador</button>
                            <button type="submit" name="accion" value="publicar" class="btn btn-success ms-2" onclick="return confirm('¿Estas seguro de publicar las calificaciones? Esta accion notificara a los alumnos.');"><i class="fas fa-bullhorn me-1"></i> Publicar Calificaciones</button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                    <div class="alert alert-info">No hay alumnos inscritos en este grupo.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
