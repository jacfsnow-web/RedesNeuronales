<?php
/**
 * ============================================================================
 * MENU ALUMNO
 * ============================================================================
 * Archivo: includes/menu_alumno.php
 * Descripcion: Menu lateral estandar para el rol alumno
 * Uso: Incluir en todas las vistas de alumno/
 * Nota: La variable $notificaciones_sin_leer puede estar definida previamente
 * ============================================================================
 */
?>
<div class="sidebar">
    <h5 class="sidebar-title"><i class="fas fa-bars me-2"></i>Menú de Alumno</h5>
    <div class="nav">
        <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="mis_grupos.php" class="nav-link"><i class="fas fa-layer-group"></i> Mis Grupos</a>
        <a href="calificaciones.php" class="nav-link"><i class="fas fa-star"></i> Calificaciones</a>
        <a href="notificaciones.php" class="nav-link"><i class="fas fa-bell"></i> Notificaciones <?php if (isset($notificaciones_sin_leer) && $notificaciones_sin_leer > 0): ?><span class="badge-notificacion"><?php echo $notificaciones_sin_leer; ?></span><?php endif; ?></a>
        <a href="../perfil.php" class="nav-link"><i class="fas fa-user"></i> Perfil</a>
        <a href="../cambiar_password.php" class="nav-link"><i class="fas fa-key"></i> Cambiar Contraseña</a>
        <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
    </div>
</div>
