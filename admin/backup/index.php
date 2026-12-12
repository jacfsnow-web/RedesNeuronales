<?php
/**
 * ============================================================================
 * BACKUP Y RESTAURACION
 * ============================================================================
 */
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado'); exit();
}
require_once '../../config/conexion.php';
require_once '../../includes/helpers.php';

$backups_dir = __DIR__ . '/../../backups/';
$archivos = glob($backups_dir . 'backup_*.sql');
rsort($archivos);

$titulo_pagina = 'Backup y Restauracion';
require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Backup</li>
        </ol>
    </nav>
    <?php echo mostrar_mensaje_flash(); ?>
    <div class="row mb-4">
        <div class="col-md-6"><h2><i class="fas fa-database"></i> Backup y Restauracion</h2></div>
        <div class="col-md-6 text-end">
            <a href="crear.php" class="btn btn-primary"><i class="fas fa-download"></i> Crear Backup</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><strong>Restaurar desde archivo</strong></div>
        <div class="card-body">
            <form method="POST" action="restaurar.php" enctype="multipart/form-data">
                <?php echo campo_csrf(); ?>
                <div class="input-group">
                    <input type="file" name="backup_file" class="form-control" accept=".sql" required>
                    <button type="submit" class="btn btn-warning" onclick="return confirm('ADVERTENCIA: Esto reemplazara todos los datos actuales. Se creara un backup previo automatico. ¿Continuar?');">Restaurar</button>
                </div>
                <div class="form-text">Solo archivos .sql generados por este sistema.</div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>Backups Existentes</strong></div>
        <div class="card-body p-0">
            <?php if (count($archivos) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Archivo</th><th>Tamaño</th><th>Fecha</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($archivos as $archivo):
                            $nombre = basename($archivo);
                            $size = filesize($archivo);
                            $size_label = $size < 1024*1024 ? round($size/1024,1).' KB' : round($size/(1024*1024),1).' MB';
                        ?>
                        <tr>
                            <td><?php echo escapar($nombre); ?></td>
                            <td><?php echo $size_label; ?></td>
                            <td><?php echo date('d/m/Y H:i', filemtime($archivo)); ?></td>
                            <td>
                                <a href="descargar.php?file=<?php echo urlencode($nombre); ?>" class="btn btn-sm btn-success"><i class="fas fa-download"></i></a>
                                <a href="eliminar.php?file=<?php echo urlencode($nombre); ?>&csrf_token=<?php echo urlencode($_SESSION['csrf_token'] ?? ''); ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar este backup?');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="alert alert-info m-3">No hay backups disponibles.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
