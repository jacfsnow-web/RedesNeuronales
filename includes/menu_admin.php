<?php
/**
 * ============================================================================
 * MENU ADMINISTRADOR
 * ============================================================================
 * Archivo: includes/menu_admin.php
 * Descripcion: Menu lateral estandar para el rol administrador
 * Uso: Incluir en las vistas de admin/ que usen layout con sidebar
 * ============================================================================
 */
?>
<div class="sidebar">
    <h5 class="sidebar-title"><i class="fas fa-bars me-2"></i>Menú de Administrador</h5>
    <div class="nav">
        <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="usuarios/lista.php" class="nav-link"><i class="fas fa-users"></i> Gestión de Usuarios</a>
        <a href="docentes/lista.php" class="nav-link"><i class="fas fa-chalkboard-teacher"></i> Gestión de Docentes</a>
        <a href="estudiantes/lista.php" class="nav-link"><i class="fas fa-user-graduate"></i> Gestión de Alumnos</a>
        <a href="materias/lista.php" class="nav-link"><i class="fas fa-book"></i> Gestión de Materias</a>
        <a href="grupos/lista.php" class="nav-link"><i class="fas fa-layer-group"></i> Gestión de Grupos</a>
        <a href="asignaciones/lista.php" class="nav-link"><i class="fas fa-clipboard-list"></i> Asignaciones Docente</a>
        <a href="inscripciones/lista.php" class="nav-link"><i class="fas fa-file-signature"></i> Inscripciones</a>
        <a href="calificaciones/lista.php" class="nav-link"><i class="fas fa-star"></i> Calificaciones</a>
        <a href="periodos/lista.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Periodos Académicos</a>
        <a href="reportes/index.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
        <a href="backup/index.php" class="nav-link"><i class="fas fa-database"></i> Backup</a>
        <a href="configuracion.php" class="nav-link"><i class="fas fa-cog"></i> Configuración</a>
        <a href="auditoria.php" class="nav-link"><i class="fas fa-history"></i> Auditoría</a>
        <a href="../perfil.php" class="nav-link"><i class="fas fa-user"></i> Perfil</a>
        <a href="../cambiar_password.php" class="nav-link"><i class="fas fa-key"></i> Cambiar Contraseña</a>
        <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
    </div>
</div>
