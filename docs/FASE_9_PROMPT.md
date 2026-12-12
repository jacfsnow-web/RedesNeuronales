# Prompt de Desarrollo - Fase 9
## Sistema de Calificaciones Universitario

**Fecha de creacion:** 28 de abril de 2026  
**Estado:** Prompt listo para ejecucion  
**Responsable:** Agente de Desarrollo AI

---

## 0. Skill Recomendada: frontend-design (OpenCode)

### 0.1 Instalacion de la Skill

Para mejorar el diseno visual de todas las vistas nuevas y existentes en esta fase, se recomienda usar la skill **`frontend-design`** de OpenCode. Esta skill genera interfaces web distintivas, con direccion estetica audaz y evita los disenos genericos de IA.

**Opcion A: Instalar via opencode-power-pack (recomendado)**

1. Clonar el repositorio del power-pack:
```bash
git clone https://github.com/waybarrios/opencode-power-pack.git ~/code/opencode-power-pack
```

2. Agregar a `~/.config/opencode/opencode.json`:
```json
{
  "$schema": "https://opencode.ai/config.json",
  "plugin": [
    "opencode-power-pack@git+https://github.com/waybarrios/opencode-power-pack.git"
  ]
}
```

3. Crear symlinks de los comandos:
```bash
mkdir -p ~/.config/opencode/commands
ln -s ~/code/opencode-power-pack/commands/*.md ~/.config/opencode/commands/
```

4. Reiniciar OpenCode:
```bash
pkill -f opencode
rm -rf ~/.cache/opencode/node_modules/opencode-power-pack
opencode
```

5. Verificar: presionar `ctrl+p` y buscar `frontend-design` en el command palette.

**Opcion B: Cargar la skill directamente (si ya esta instalada)**

Dentro de la sesion de OpenCode, ejecutar:
```
/skill frontend-design
```
O usar el comando:
```
/frontend-design
```

### 0.2 Uso de la Skill en este Prompt

**Cuando el agente ejecutor desarrolle vistas nuevas o refactorice vistas existentes en esta fase:**

1. **Cargar la skill** antes de comenzar el trabajo de frontend:
   ```
   /frontend-design
   ```

2. **Aplicar los principios** que la skill proporciona:
   - Evitar disenos genericos de Bootstrap sin personalizacion
   - Definir una paleta de colores coherente para todo el sistema
   - Usar tipografia legible pero con personalidad
   - Crear componentes visuales reutilizables (cards, botones, badges)
   - Mantener consistencia visual entre admin (morado), docente (cyan) y alumno (verde)
   - Agregar micro-interacciones (hover states, transitions) que mejoren la UX
   - Usar espaciado y jerarquia visual para guiar al usuario

3. **Alcance de aplicacion en Fase 9:**
   - Dashboards de admin, docente y alumno (mejoras visuales)
   - Pagina de login (rediseño)
   - Pagina de inicio index.php (rediseño)
   - Todas las vistas nuevas de esta fase (graficas, reportes visuales, etc.)
   - Vistas de error (404, 403, 500)

4. **No es necesario** usar la skill para:
   - Logica de backend (controllers, validaciones)
   - Scripts SQL o operaciones de BD
   - Exportacion CSV/PDF

---

## 1. Contexto del Proyecto

Sistema web desarrollado para docentes universitarios que permite capturar, guardar, publicar y consultar calificaciones de alumnos, ademas de notificar automaticamente cuando sus calificaciones esten disponibles.

**Stack tecnico:**
- Backend: PHP 7.4+ (sin framework)
- Base de Datos: MySQL 5.7+ (XAMPP local)
- Frontend: Bootstrap 5, HTML5, CSS3, JavaScript
- Arquitectura: Patron MVC simple / Estructura modular

**Fases completadas:**
- Fases 1-4: BD, conexion, login, CRUDs administrativos
- Fase 5: Asignaciones, inscripciones, dashboards funcionales
- Fase 6: Captura y gestion de calificaciones
- Fase 7: Notificaciones automaticas y consulta para alumnos
- Fase 8: Reportes, perfil de usuario, configuracion y auditoria

---

## 2. Objetivo de la Fase 9

Implementar **funcionalidades avanzadas** que elevan la madurez del sistema: recuperacion de contraseña por email, visualizacion grafica de estadisticas, gestion de periodos academicos, backup/restauracion de base de datos, exportacion a PDF, y un rediseño visual integral de las paginas publicas y dashboards usando la skill `frontend-design`.

**Meta:** El sistema cuenta con ciclo de vida completo de usuario (registro, login, recuperacion password), gestion por periodos academicos, visualizacion de datos con graficas, capacidad de respaldo, y una experiencia visual moderna y profesional.

---

## 3. Estado Actual (Infraestructura Disponible Post-Fase 8)

### Archivos existentes relevantes:
```
/calificaciones
├── config/
│   ├── conexion.php
│   └── configuracion_sistema.php
├── includes/header.php, footer.php, helpers.php, validadores.php, pagination.php
├── controllers/ (10 controllers funcionales)
├── admin/ (todos los modulos + reportes/ + configuracion.php + auditoria.php)
├── docente/ (dashboard, mis_grupos, alumnos_grupo, capturar_calificaciones,
│             calificaciones, editar_calificacion, ver_calificacion, acciones)
├── alumno/ (dashboard, mis_grupos, calificaciones, ver_calificacion,
│            notificaciones, ver_notificacion, acciones_*)
├── perfil.php, cambiar_password.php, perfil/actualizar.php
├── login.php (login basico sin recuperacion)
├── index.php (landing basica)
├── acceso_denegado.php
├── database/sistema_calificaciones.sql
└── docs/ (FASE_5 a FASE_8)
```

### Conexiones a la BD:
- Host: localhost via TCP (puerto 3306)
- Usuario: root (sin contraseña)
- Base de datos: sistema_calificaciones
- Charset: utf8mb4

---

## 4. Modulos a Implementar en Fase 9

### 4.1 Recuperacion de Contraseña
**Ubicacion:** `/recuperar_password.php`, `/restablecer_password.php`

**Flujo:**
1. Usuario accede a `recuperar_password.php` desde el login
2. Ingresa su email registrado
3. Sistema genera token unico (hash temporal) y lo guarda en BD con expiracion (1 hora)
4. Se muestra mensaje: "Si el email existe, se han enviado las instrucciones" (sin revelar si existe)
5. Como NO hay servidor SMTP configurado, el sistema muestra el enlace de restablecimiento en pantalla (modo desarrollo) o guarda en un log de recuperacion (`logs/recuperaciones.log`)
6. Usuario accede a `restablecer_password.php?token=XXX`
7. Sistema valida token (no expirado, no usado)
8. Usuario ingresa nueva contraseña (validar fortaleza) y confirmacion
9. Sistema actualiza password y marca token como usado

**Tabla nueva (si no existe):**
```sql
CREATE TABLE IF NOT EXISTS reset_password_tokens (
    id_token INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    usado BOOLEAN DEFAULT FALSE,
    fecha_expiracion DATETIME NOT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Archivos:**
- `recuperar_password.php` - Formulario de solicitud
- `restablecer_password.php` - Formulario de nueva contraseña con validacion de token
- Backend en ambos: validaciones CSRF, mensajes flash
- Actualizar `login.php`: agregar enlace "¿Olvidaste tu contraseña?" debajo del formulario

### 4.2 Graficas y Visualizacion de Datos
**Ubicacion:** Dashboards de admin, docente y alumno

**Libreria:** Chart.js (via CDN) - `https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js`

**Graficas a implementar:**

**Admin Dashboard (`admin/dashboard.php`):**
- Grafica de barras: Calificaciones publicadas por mes (ultimos 6 meses)
- Grafica de pastel (doughnut): Distribucion de usuarios por rol
- Grafica de linea: Actividad del sistema (inscripciones, calificaciones, notificaciones por semana)
- Tarjetas KPI existentes mejoradas visualmente (iconos, colores, tendencias)

**Docente Dashboard (`docente/dashboard.php`):**
- Grafica de barras: Promedio de calificaciones por grupo
- Grafica de linea: Calificaciones capturadas vs publicadas por semana
- Indicador visual de alumnos aprobados vs reprobados en sus grupos

**Alumno Dashboard (`alumno/dashboard.php`):**
- Grafica de barras: Calificaciones por materia (solo publicadas/editadas)
- Grafica de linea: Progreso academico por unidad
- Indicador circular: Promedio general vs umbral de aprobacion

**Reportes (`admin/reportes/estadisticas.php`):**
- Grafica de barras: Top 5 materias con mejor promedio
- Grafica de pastel: Distribucion de aprobados/reprobados global
- Grafica de barras horizontales: Actividad por docente

**Implementacion tecnica:**
- Incluir Chart.js via CDN en el `<head>` de cada dashboard
- Crear endpoint AJAX `api/estadisticas.php` que retorne JSON con los datos
- O generar datos inline en PHP como JSON embebido en JavaScript
- Preferir inline para evitar endpoints adicionales (simpler)

**Ejemplo de patron:**
```php
<script>
const datosGrafica = <?php echo json_encode($datos_para_chart); ?>;
</script>
```

### 4.3 Gestion de Periodos Academicos
**Ubicacion:** `/admin/periodos/`, tabla `periodos_academicos`

**Tabla nueva:**
```sql
CREATE TABLE IF NOT EXISTS periodos_academicos (
    id_periodo INT PRIMARY KEY AUTO_INCREMENT,
    nombre_periodo VARCHAR(100) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('activo','inactivo','cerrado') NOT NULL DEFAULT 'activo',
    es_actual BOOLEAN DEFAULT FALSE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado (estado),
    INDEX idx_actual (es_actual)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Archivos:**
1. `admin/periodos/lista.php` - CRUD de periodos (lista, crear, editar, eliminar)
2. `admin/periodos/crear.php`
3. `admin/periodos/editar.php`
4. `admin/periodos/acciones.php`
5. `controllers/PeriodosController.php` con metodos: lista, crear, editar, eliminar, obtener_actual, establecer_actual

**Reglas de negocio:**
- Solo puede haber UN periodo marcado como `es_actual = TRUE`
- Al marcar uno como actual, desmarcar el anterior automaticamente
- No se puede eliminar un periodo que tenga grupos, calificaciones o asignaciones asociadas (o usar soft delete cambiando estado a 'cerrado')
- Las fechas de inicio deben ser menores que fecha_fin

**Integracion con vistas existentes:**
- En `admin/grupos/crear.php` y `editar.php`: agregar select de periodo academico
- En `admin/asignaciones/crear.php` y `editar.php`: filtrar grupos por periodo activo
- En `admin/dashboard.php`: mostrar periodo actual destacado
- En `docente/dashboard.php`: mostrar periodo actual
- En `alumno/dashboard.php`: mostrar periodo actual

### 4.4 Backup y Restauracion de Base de Datos
**Ubicacion:** `/admin/backup/`

**Funcionalidad:**
- Solo administrador
- Backup completo de la BD en formato SQL (mysqldump via exec o generacion manual de SQL)
- Como alternativa a mysqldump (que requiere acceso a binarios), implementar backup via PHP:
  - Leer estructura de todas las tablas (`SHOW CREATE TABLE`)
  - Leer datos de todas las tablas y generar INSERTs
  - Comprimir en archivo `.sql` con fecha/hora
  - Forzar descarga del archivo
- Listado de backups existentes en carpeta `backups/`
- Restauracion: subir archivo SQL y ejecutarlo (preparar statements, ejecutar con PDO)
- **ADVERTENCIA:** La restauracion debe tener confirmacion fuerte y backup automatico previo

**Archivos:**
1. `admin/backup/index.php` - Interfaz para crear backup, listar existentes, restaurar
2. `admin/backup/crear.php` - Backend para generar backup SQL
3. `admin/backup/restaurar.php` - Backend para ejecutar restore
4. `admin/backup/descargar.php` - Backend para descargar backup
5. `admin/backup/eliminar.php` - Backend para eliminar archivo de backup

**Seguridad:**
- CSRF obligatorio
- Carpeta `backups/` protegida via `.htaccess` (denegar acceso directo)
- Solo archivos `.sql` permitidos
- Limite de tamaño para upload

**Reglas:**
- Backup incluye estructura + datos de TODAS las tablas
- Nombre de archivo: `backup_YYYY-MM-DD_HH-MM-SS.sql`
- Mantener maximo 10 backups; eliminar el mas antiguo automaticamente si se excede

### 4.5 Exportacion a PDF
**Ubicacion:** Integrado en reportes y vistas de detalle

**Libreria:** Usar `dompdf/dompdf` via Composer si Composer esta disponible. Si no, usar solucion alternativa:

**Opcion A: dompdf (si se puede instalar)**
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/calificaciones
composer require dompdf/dompdf
```

**Opcion B: HTML imprimible (sin dependencias)**
- Crear una vista de "vista previa para imprimir" con CSS `@media print`
- Boton "Imprimir / Guardar como PDF" que abre `window.print()`
- Esta opcion es mas simple y no requiere librerias externas

**Vistas con exportacion PDF:**
1. `admin/reportes/rendimiento.php` - Boton "Vista para imprimir"
2. `admin/reportes/estadisticas.php` - Boton "Vista para imprimir"
3. `alumno/ver_calificacion.php` - Boton "Descargar PDF" (HTML imprimible)
4. `docente/calificaciones.php` - Boton "Imprimir reporte"

**Para HTML imprimible:**
- Crear `assets/css/print.css` con estilos optimizados para impresion
- Ocultar elementos no necesarios (navbar, sidebar, botones) en `@media print`
- Asegurar que tablas se rompan bien entre paginas (`page-break-inside: avoid`)
- Incluir encabezado de institucion y fecha en cada pagina

### 4.6 Rediseño Visual Integral
**Alcance:** Paginas publicas y dashboards principales

**Aplicar la skill `frontend-design` para:**

**1. Pagina de Login (`login.php`):**
   - Dividir pantalla: mitad izquierda con imagen/gradiente institucional, mitad derecha con formulario
   - Formulario flotante con sombra suave y bordes redondeados
   - Animacion sutil al cargar
   - Iconos en inputs
   - Mensaje de error con animacion

**2. Pagina de Inicio (`index.php`):**
   - Hero section con gradiente y CTA a login
   - Seccion de caracteristicas con iconos
   - Footer profesional
   - Responsive completo

**3. Dashboards (admin, docente, alumno):**
   - Mejorar tarjetas de estadisticas (iconos, tendencias, colores mas vivos)
   - Agregar sombras suaves y hover states
   - Mejorar tipografia (jerarquia clara)
   - Agregar transiciones suaves a elementos interactivos
   - Unificar altura de tarjetas en filas

**4. Vistas de error:**
   - `acceso_denegado.php`: Diseno ilustrativo con enlace de retorno
   - Crear `404.php` y `500.php` si no existen

**NOTA:** Mantener la estructura Bootstrap 5 existente. No migrar a otro framework. El rediseño se hace con CSS custom + Bootstrap utilities.

---

## 5. Estructura de Carpetas Esperada al Finalizar

```
calificaciones/
├── config/
│   ├── conexion.php
│   └── configuracion_sistema.php
├── backups/                         (nueva carpeta, protegida por .htaccess)
├── logs/
│   └── recuperaciones.log
├── assets/
│   └── css/
│       └── print.css               (nuevo)
├── api/
│   └── estadisticas.php            (nuevo, endpoint AJAX para Chart.js)
├── admin/
│   ├── dashboard.php               (actualizado con graficas)
│   ├── periodos/                   (nuevo modulo)
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   └── acciones.php
│   ├── backup/                     (nuevo modulo)
│   │   ├── index.php
│   │   ├── crear.php
│   │   ├── restaurar.php
│   │   ├── descargar.php
│   │   └── eliminar.php
│   └── reportes/                   (actualizado con botones de imprimir)
├── docente/
│   └── dashboard.php               (actualizado con graficas)
├── alumno/
│   └── dashboard.php               (actualizado con graficas)
├── controllers/
│   └── PeriodosController.php      (nuevo)
├── database/
│   └── sistema_calificaciones.sql  (actualizado con tablas nuevas)
├── recuperar_password.php          (nuevo)
├── restablecer_password.php        (nuevo)
├── login.php                       (rediseñado)
├── index.php                       (rediseñado)
├── 404.php                         (nuevo)
├── 500.php                         (nuevo)
├── acceso_denegado.php             (rediseñado)
├── docs/
│   └── FASE_9_PROMPT.md            (este documento)
└── ... (resto de archivos existentes)
```

---

## 6. Patrones y Estandares de Codigo (OBLIGATORIOS)

Seguir exactamente los patrones de Fases anteriores:

### 6.1 Estructura de Archivo PHP
```php
<?php
/**
 * ============================================================================
 * NOMBRE DEL ARCHIVO
 * ============================================================================
 * Archivo: ruta/archivo.php
 * Descripcion: Breve descripcion
 * Acceso: Rol requerido
 * ============================================================================
 */
```

### 6.2 Seguridad Base
```php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}
```

### 6.3 CSRF en Todos los Formularios
```php
campo_csrf();
if (!verificar_csrf_token()) { /* error */ }
```

### 6.4 Escapado de Salida
```php
echo escapar($variable);
```

### 6.5 Mensajes Flash
```php
mensaje_flash('Operacion exitosa', 'success');
mostrar_mensaje_flash();
```

### 6.6 Paginacion
```php
$paginator = new Paginator($total, $registros_por_pagina, $pagina);
```

### 6.7 Nombres de Columnas BD
- Usar exactamente los nombres reales: `fecha_creacion`, `nombre_materia`, `codigo_grupo`, etc.
- Estados: `activo`/`inactivo` (usuarios), `activa`/`inactiva` (materias/asignaciones), `borrador`/`publicada`/`editada` (calificaciones)

---

## 7. Reglas de Negocio Criticas

1. **Recuperacion de Password:**
   - Token unico, expira en 1 hora, de un solo uso
   - No revelar si el email existe (mensaje generico)
   - Nueva contraseña debe cumplir `contraseña_es_fuerte()`

2. **Periodos Academicos:**
   - Solo UN periodo puede estar marcado como `es_actual = TRUE`
   - No eliminar periodo con datos asociados; usar cambio de estado a 'cerrado'
   - Fecha inicio < fecha fin

3. **Backup:**
   - Solo administrador puede crear/restaurar
   - Backup automatico previo a cualquier restauracion
   - Maximo 10 archivos en carpeta backups
   - Solo archivos `.sql` permitidos

4. **Graficas:**
   - Solo mostrar datos que el usuario tiene permiso de ver
   - Admin ve todo; docente solo sus grupos; alumno solo sus calificaciones
   - Usar datos reales de la BD, no placeholders

5. **PDF/Impresion:**
   - Si se usa dompdf, validar que este instalado antes de usar
   - Si no, usar HTML imprimible como fallback
   - Ocultar elementos de navegacion en vista de impresion

---

## 8. Flujo de Datos Esperado

```
Usuario olvida contraseña
    -> Clic en "¿Olvidaste tu contraseña?" en login
    -> Ingresa email
    -> Sistema genera token y muestra enlace (modo dev)
    -> Usuario accede a enlace con token
    -> Ingresa nueva contraseña
    -> Accede al sistema

Admin gestiona periodos
    -> Crea periodo academico (ej. "Enero-Junio 2026")
    -> Marca como "periodo actual"
    -> Los grupos y asignaciones nuevas se vinculan a ese periodo
    -> Al cerrar periodo, se preservan datos historicos

Admin respalda datos
    -> Admin entra a Backup
    -> Clic en "Crear Backup"
    -> Sistema genera archivo SQL con fecha
    -> Admin puede descargar o restaurar desde backup

Usuario visualiza datos
    -> Dashboard muestra graficas con datos reales
    -> Reportes pueden exportarse a PDF o imprimirse
    -> Paginas publicas tienen diseno profesional moderno
```

---

## 9. Definicion de Terminado (Definition of Done)

- [ ] Todos los archivos nuevos pasan `php -l` sin errores
- [ ] Los archivos modificados pasan `php -l`
- [ ] Recuperacion de contraseña funcional (genera token, valida expiracion, actualiza password)
- [ ] Login muestra enlace a recuperacion de contraseña
- [ ] Admin puede crear, editar, eliminar periodos academicos
- [ ] Solo un periodo puede ser "actual" a la vez
- [ ] Dashboards muestran graficas con Chart.js usando datos reales
- [ ] Admin puede crear backup de la BD
- [ ] Admin puede descargar backups existentes
- [ ] Admin puede restaurar BD desde backup (con confirmacion y backup previo)
- [ ] Carpetas backups/ y logs/ estan protegidas por .htaccess
- [ ] Reportes tienen opcion de "Vista para imprimir" con CSS print
- [ ] Pagina de login rediseñada visualmente
- [ ] Pagina de inicio index.php rediseñada visualmente
- [ ] Vistas de error (404, 500, acceso_denegado) rediseñadas
- [ ] Todos los formularios incluyen proteccion CSRF
- [ ] Todas las salidas HTML estan escapadas
- [ ] Se genera documentacion de Fase 9 (FASE_9_PROMPT.md)

---

## 10. Notas para el Agente Ejecutor

1. **Prioridad de implementacion:**
   1. Tablas nuevas en BD (reset_password_tokens, periodos_academicos)
   2. Recuperacion de contraseña
   3. Periodos academicos (CRUD + integracion en grupos/asignaciones)
   4. Backup y restauracion
   5. Graficas con Chart.js en dashboards
   6. Exportacion PDF / Vista imprimible
   7. Rediseño visual (login, index, dashboards, errores)

2. **Para Chart.js:** Incluir en el `<head>`:
   ```html
   <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
   ```
   Generar datos desde PHP como JSON inline.

3. **Para backup sin mysqldump:**
   ```php
   function generar_backup_sql() {
       $tablas = ConexionBD::obtener_filas("SHOW TABLES");
       $sql = "-- Backup generado el " . date('Y-m-d H:i:s') . "\n\n";
       foreach ($tablas as $tabla) {
           $nombre = array_values($tabla)[0];
           $sql .= "DROP TABLE IF EXISTS `$nombre`;\n";
           $create = ConexionBD::obtener_fila("SHOW CREATE TABLE `$nombre`");
           $sql .= $create['Create Table'] . ";\n\n";
           $datos = ConexionBD::obtener_filas("SELECT * FROM `$nombre`");
           foreach ($datos as $fila) {
               $columnas = implode('`, `', array_keys($fila));
               $valores = implode(', ', array_map(function($v) {
                   return is_null($v) ? 'NULL' : "'" . addslashes($v) . "'";
               }, array_values($fila)));
               $sql .= "INSERT INTO `$nombre` (`$columnas`) VALUES ($valores);\n";
           }
           $sql .= "\n";
       }
       return $sql;
   }
   ```

4. **Para tokens de recuperacion:**
   ```php
   $token = bin2hex(random_bytes(32));
   $hash = hash('sha256', $token); // guardar hash, no token plano
   ```

5. **CSS para impresion:**
   ```css
   @media print {
       .no-print { display: none !important; }
       body { background: white !important; }
       .card { box-shadow: none !important; border: 1px solid #ddd; }
   }
   ```

6. **Uso de la skill frontend-design:**
   - Antes de rediseñar cualquier vista, cargar la skill con `/frontend-design`
   - Describirle el proposito de la vista y el rol del usuario
   - Aplicar sus recomendaciones de paleta, espaciado y jerarquia
   - Mantener consistencia con los colores de rol existentes (admin morado, docente cyan, alumno verde)

7. **dompdf (opcional):**
   - Si Composer no esta disponible o la instalacion falla, omitir y usar solo HTML imprimible
   - No detener la fase por esto

8. **Mensajes amigables:**
   - Backup creado: "Backup creado exitosamente: backup_2026-04-28_10-30-00.sql"
   - Restauracion: "Base de datos restaurada. Se creo un backup previo automatico."
   - Periodo actualizado: "Periodo academico actualizado"
   - Token invalido: "El enlace de recuperacion ha expirado o no es valido."

---

**Fin del Prompt de Fase 9**
