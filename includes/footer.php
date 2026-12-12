<?php
/**
 * ============================================================================
 * FOOTER COMPARTIDO
 * ============================================================================
 * Archivo: includes/footer.php
 * Descripción: Pie de página HTML compartido para todas las páginas
 * Uso: Incluir al final de cada página del sistema
 * Sintaxis: <?php include 'includes/footer.php'; ?>
 * ============================================================================
 */
?>
        </div>
    </main>
    
    <!-- FOOTER -->
    <footer style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px 0; margin-top: 40px; box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);">
        <div class="container-fluid">
            <div class="row">
                
                <!-- INFORMACIÓN DEL SISTEMA -->
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6 style="font-weight: bold; margin-bottom: 15px;">📊 Sistema de Calificaciones</h6>
                    <p style="font-size: 13px; opacity: 0.9; margin: 0;">
                        Plataforma integral para la gestión de calificaciones universitarias, 
                        captura de notas, publicación y notificación a estudiantes.
                    </p>
                </div>
                
                <!-- ACCESOS RÁPIDOS -->
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6 style="font-weight: bold; margin-bottom: 15px;">🔗 Accesos Rápidos</h6>
                    <ul style="list-style: none; padding: 0; font-size: 13px;">
                        <li style="margin-bottom: 8px;">
                            <a href="../index.php" style="color: rgba(255, 255, 255, 0.8); text-decoration: none;">
                                → Inicio
                            </a>
                        </li>
                        <li style="margin-bottom: 8px;">
                            <a href="../login.php" style="color: rgba(255, 255, 255, 0.8); text-decoration: none;">
                                → Iniciar Sesión
                            </a>
                        </li>
                        <li>
                            <a href="#" style="color: rgba(255, 255, 255, 0.8); text-decoration: none;">
                                → Contactar Administrador
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- INFORMACIÓN LEGAL -->
                <div class="col-md-4">
                    <h6 style="font-weight: bold; margin-bottom: 15px;">⚖️ Legal</h6>
                    <ul style="list-style: none; padding: 0; font-size: 13px;">
                        <li style="margin-bottom: 8px;">
                            <a href="#" style="color: rgba(255, 255, 255, 0.8); text-decoration: none;">
                                → Términos de Uso
                            </a>
                        </li>
                        <li style="margin-bottom: 8px;">
                            <a href="#" style="color: rgba(255, 255, 255, 0.8); text-decoration: none;">
                                → Política de Privacidad
                            </a>
                        </li>
                        <li>
                            <a href="#" style="color: rgba(255, 255, 255, 0.8); text-decoration: none;">
                                → Política de Cookies
                            </a>
                        </li>
                    </ul>
                </div>
                
            </div>
            
            <!-- DIVIDER -->
            <hr style="border-color: rgba(255, 255, 255, 0.2); margin: 20px 0;">
            
            <!-- COPYRIGHT -->
            <div style="text-align: center; font-size: 12px; opacity: 0.8;">
                <p style="margin: 0;">
                    &copy; 2024 Sistema de Calificaciones Universitario. Todos los derechos reservados.
                </p>
                <p style="margin: 5px 0 0 0;">
                    Versión 1.0 | Desarrollado con PHP, Bootstrap 5 y MySQL
                </p>
            </div>
            
        </div>
    </footer>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript Global -->
    <script>
        /**
         * Función para mostrar alertas de confirmación
         */
        function confirmar(mensaje) {
            return confirm(mensaje);
        }
        
        /**
         * Función para mostrar notificaciones toast
         */
        function mostrarNotificacion(titulo, mensaje, tipo = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${tipo} alert-dismissible fade show`;
            alertDiv.setAttribute('role', 'alert');
            alertDiv.innerHTML = `
                <strong>${titulo}:</strong> ${mensaje}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            
            const container = document.querySelector('.container-main');
            if (container) {
                container.insertBefore(alertDiv, container.firstChild);
            }
        }
        
        /**
         * Función para validar formularios
         */
        function validarFormulario(idFormulario) {
            const formulario = document.getElementById(idFormulario);
            if (!formulario) return false;
            
            const inputs = formulario.querySelectorAll('input[required], textarea[required], select[required]');
            let valido = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('is-invalid');
                    valido = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            });
            
            return valido;
        }
        
        /**
         * Función para formatear fechas
         */
        function formatearFecha(fecha) {
            const opciones = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' };
            return new Date(fecha).toLocaleDateString('es-ES', opciones);
        }
        
        /**
         * Inicialización de tooltips y popovers de Bootstrap
         */
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Inicializar popovers
            const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
            popoverTriggerList.map(function(popoverTriggerEl) {
                return new bootstrap.Popover(popoverTriggerEl);
            });
            
            // Agregar validación de formularios
            const forms = document.querySelectorAll('form[data-validate="true"]');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!validarFormulario(this.id)) {
                        e.preventDefault();
                        mostrarNotificacion('Error', 'Por favor completa todos los campos requeridos', 'warning');
                    }
                });
            });
        });
    </script>
    
    <?php if (isset($js_adicional)): ?>
        <!-- JavaScript Adicional de la Página -->
        <?php echo $js_adicional; ?>
    <?php endif; ?>
    
</body>
</html>
