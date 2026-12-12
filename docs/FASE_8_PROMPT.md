# Prompt de Desarrollo - Fase 8
## Sistema de Calificaciones Universitario

**Fecha de creacion:** 28 de abril de 2026  
**Estado:** Prompt listo para ejecucion  
**Responsable:** Agente de Desarrollo AI

---

## 1. Contexto del Proyecto

Sistema web desarrollado para docentes universitarios que permite capturar, guardar, publicar y consultar calificaciones de alumnos, ademas de notificar automaticamente cuando sus calificaciones esten disponibles.

**Stack tecnico:**
- Backend: PHP 7.4+ (sin framework)
- Base de Datos: MySQL 5.7+ (XAMPP local)
- Frontend: Bootstrap 5, HTML5, CSS3, JavaScript
- Arquitectura: Patron MVC simple / Estructura modular

**Fases completadas:**
- Fase 1: Base de Datos completa con 9 tablas
- Fase 2: Conexion PDO (config/conexion.php)
- Fase 3: Login, sesiones y autenticacion por roles
- Fase 4: CRUDs administrativos completos (Usuarios, Materias, Grupos, Docentes, Estudiantes)
- Fase 5: Modulos de operacion academica (Asignaciones Docente, Inscripciones, Dashboards funcionales)
- Fase 6: Modulo de captura y gestion de calificaciones (captura masiva, publicacion, CRUD admin)
- Fase 7: Notificaciones automaticas y consulta de calificaciones para alumnos

---

## 2. Objetivo de la Fase 8

Implementar el **modulo de reportes academicos**, el **perfil de usuario editable** para todos los roles, la **configuracion del sistema** y mejoras de UX que cierren los gaps funcionales restantes.

**Meta:** El administrador puede generar reportes de rendimiento academico. Cada usuario puede editar su perfil y cambiar su contraseña. El sistema tiene una pagina de configuracion basica y una vista de auditoria.

---

## 3. Estado Actual (Infraestructura Disponible Post-Fase 7)

### Archivos existentes relevantes:
```
/calificaciones
├── config/conexion.php              # Clase ConexionBD con Singleton
├── includes/header.php              # Layout compartido (Bootstrap 5 + Font Awesome)
├── includes/footer.php              # Layout compartido
├── includes/helpers.php             # escapar(), formatear_fecha(), formatear_numero(), tiempo_transcurrido(), campo_csrf(), verificar_csrf_token(), registrar_auditoria(), mensajes_flash(), mostrar_mensaje_flash(), redirigir_con_mensaje(), truncar_texto(), obtener_iniciales()
├── includes/validadores.php         # es_vacio(), es_email_valido(), contraseña_es_fuerte(), es_longitud_valida(), etc.
├── includes/pagination.php          # Clase Paginator
├── controllers/
│   ├── UsuariosController.php       # CRUD completo usuarios
│   ├── MateriasController.php
│   ├── GruposController.php
│   ├── DocentesController.php
│   ├── EstudiantesController.php
│   ├── AsignacionesController.php
│   ├── InscripcionesController.php
│   ├── CalificacionesController.php # Completo con notificaciones automaticas
│   └── NotificacionesController.php # Completo
├── admin/
│   ├── dashboard.php                # Sidebar tiene enlaces "Reportes" y "Configuracion" como placeholders (#)
│   └── [todos los modulos CRUD funcionales]
├── docente/
│   ├── dashboard.php                # Sidebar tiene enlace "Perfil" como placeholder (#)
│   └── [captura, calificaciones, grupos funcionales]
├── alumno/
│   ├── dashboard.php                # Sidebar tiene enlace "Perfil" como placeholder (#)
│   └── [calificaciones, notificaciones, grupos funcionales]
├── login.php                        # Login basico, sin recuperacion de contraseña
├── database/sistema_calificaciones.sql
└── docs/
    ├── FASE_5_PROMPT.md
    ├── FASE_6_PROMPT.md
    └── FASE_7_PROMPT.md
```

### Enlaces placeholder identificados:
- `admin/dashboard.php`: `📊 Reportes` apunta a `#`
- `admin/dashboard.php`: `⚙️ Configuracion` apunta a `#`
- `docente/dashboard.php`: `👤 Perfil` apunta a `#`
- `alumno/dashboard.php`: `👤 Perfil` apunta a `#`

### Conexiones a la BD:
- Host: localhost via TCP (puerto 3306)
- Usuario: root (sin contraseña)
- Base de datos: sistema_calificaciones
- Charset: utf8mb4

---

## 4. Estructura Real de la Base de Datos (Tablas Relevantes)

### Tabla: `calificaciones`
```sql
id_calificacion, id_alumno, id_grupo, id_docente, unidad, descripcion_evaluacion,
calificacion DECIMAL(5,2), fecha_evaluacion DATE, estado ENUM('borrador','publicada','editada'),
observaciones, fecha_creacion, fecha_actualizacion, fecha_publicacion
```

### Tabla: `notificaciones`
```sql
id_notificacion, id_alumno, id_calificacion, id_docente, asunto, mensaje,
tipo ENUM('calificacion_publicada','recordatorio','otro'), leida BOOLEAN,
fecha_lectura, fecha_creacion
```

### Tabla: `grupo_alumnos`
```sql
id_grupo_alumno, id_alumno, id_grupo, fecha_inscripcion, estado ENUM('inscrito','retirado')
```

### Tabla: `asignaciones_docente`
```sql
id_asignacion, id_docente, id_materia, id_grupo, fecha_inicio, fecha_fin, estado ENUM('activa','inactiva')
```

### Tabla: `grupos`
```sql
id_grupo, id_materia, codigo_grupo, nombre_grupo, semestre, horario, aula, capacidad, estado
```

### Tabla: `materias`
```sql
id_materia, nombre_materia, codigo_materia, descripcion, creditos, semestre, estado
```

### Tabla: `alumnos`
```sql
id_alumno, id_usuario, numero_matricula, carrera, semestre, telefono, fecha_ingreso
```

### Tabla: `docentes`
```sql
id_docente, id_usuario, numero_empleado, departamento, especialidad, telefono, fecha_contratacion
```

### Tabla: `usuarios`
```sql
id_usuario, nombre, apellido, email, usuario, password, rol, estado, fecha_creacion, fecha_actualizacion
```

---

## 5. Modulos a Implementar en Fase 8

### 5.1 ReportesController
**Ubicacion:** `controllers/ReportesController.php`

Controlador para generar reportes academicos y estadisticas avanzadas. Sin persistencia de datos (solo consultas).

**Metodos a crear:**
1. `reporte_rendimiento_grupo(id_grupo = null, id_materia = null, id_docente = null)`
   - Si no se pasan filtros, agrupa por grupo
   - Por cada grupo: total alumnos, total calificaciones publicadas, promedio general, calificacion minima, maxima, cantidad aprobados (>= 60), cantidad reprobados (< 60), porcentaje aprobacion
   - JOIN con grupos, materias, docentes, usuarios
   - Retorna array de resultados

2. `reporte_calificaciones_alumno(id_alumno = null, id_grupo = null, fecha_inicio = null, fecha_fin = null)`
   - Detalle de calificaciones con filtros de fecha
   - Si no se pasa id_alumno, incluir todos los alumnos
   - Retorna array con calificaciones + estadisticas del alumno (promedio, materias cursadas, etc.)

3. `reporte_actividad_docente(id_docente = null, fecha_inicio = null, fecha_fin = null)`
   - Por docente: total grupos asignados, total calificaciones capturadas, total publicadas, total editadas, ultima actividad (fecha mas reciente de modificacion)
   - Si no se pasa id_docente, reporte de todos los docentes
   - Retorna array

4. `reporte_estadisticas_globales()`
   - Totales del sistema: usuarios activos/inactivos por rol, materias activas, grupos activos, promedio general de todas las calificaciones publicadas, total calificaciones por estado, total notificaciones generadas
   - Retorna array asociativo

5. `reporte_alumnos_carrera(carrera = null, semestre = null)`
   - Agrupar alumnos por carrera y semestre
   - Por grupo: total alumnos, promedio general de calificaciones, mejores alumnos (top 5)
   - Retorna array

6. `exportar_csv(datos, columnas, nombre_archivo)`
   - Metodo generico para exportar cualquier array a CSV
   - Headers HTTP para descarga
   - Sanitizar nombre de archivo

7. `exportar_pdf_simple(html_contenido, nombre_archivo)` (OPCIONAL)
   - Si existe alguna libreria simple disponible (como mpdf o dompdf) o generar HTML imprimible
   - No es obligatorio si no hay libreria instalada

### 5.2 Modulo de Reportes (Admin)
**Ubicacion:** `/admin/reportes/`

**Archivos a crear:**
1. `admin/reportes/index.php`
   - Sesion + rol administrador
   - Pagina principal de reportes con tarjetas/enlaces a cada tipo de reporte
   - Diseno tipo dashboard con cards para cada reporte disponible
   - Breadcrumb: Dashboard > Reportes

2. `admin/reportes/rendimiento.php`
   - Filtros: select Grupo, select Materia, select Docente (todos opcionales)
   - Tabla de resultados: Grupo, Materia, Docente, Total Alumnos, Promedio, Min, Max, Aprobados, Reprobados, % Aprobacion
   - Color condicional: promedio < 60 en rojo, >= 60 y < 80 en amarillo, >= 80 en verde
   - Boton "Exportar CSV"
   - Estadisticas resumen arriba de la tabla

3. `admin/reportes/calificaciones.php`
   - Filtros: Alumno, Grupo, Fecha Inicio, Fecha Fin
   - Tabla detallada: Alumno, Materia, Grupo, Unidad, Calificacion, Estado, Fecha
   - Paginacion (20 registros)
   - Boton "Exportar CSV"

4. `admin/reportes/docentes.php`
   - Filtros: Docente, Fecha Inicio, Fecha Fin
   - Tabla: Docente, Grupos Asignados, Calificaciones Capturadas, Publicadas, Editadas, Ultima Actividad
   - Boton "Exportar CSV"

5. `admin/reportes/estadisticas.php`
   - Vista de estadisticas globales del sistema
   - Cards grandes con: Total Usuarios, Promedio General, Total Calificaciones Publicadas, Total Notificaciones, Aprobacion Global
   - Tablas: Distribucion de usuarios por rol, Top 5 materias con mejor promedio, Top 5 docentes con mas actividad
   - Boton "Exportar CSV"

6. `admin/reportes/exportar.php`
   - Backend generico para exportar reportes a CSV
   - Parametro `tipo_reporte` para determinar que datos exportar
   - Aplicar mismos filtros que la vista correspondiente

### 5.3 Perfil de Usuario (Todos los Roles)
**Ubicacion:** `/perfil.php` (raiz, accesible para todos los roles autenticados)

Permite a cualquier usuario logueado ver y editar sus datos personales.

**Funcionalidad:**
- Sesion requerida (cualquier rol)
- Obtener datos del usuario logueado desde `$_SESSION['id_usuario']`
- Mostrar datos: Nombre, Apellido, Email, Usuario, Rol (readonly), Estado (readonly), Fecha de creacion (readonly)
- Formulario editable: Nombre, Apellido, Email (validar unicidad excluyendo el propio usuario)
- No permitir cambiar usuario, rol, estado, ni password desde esta vista
- Mostrar datos especificos del rol en seccion adicional:
  - Si es docente: mostrar numero_empleado, departamento, especialidad, telefono (solo lectura, editable solo por admin)
  - Si es alumno: mostrar numero_matricula, carrera, semestre, telefono (solo lectura, editable solo por admin)
- Boton "Guardar Cambios"
- CSRF token
- Mensajes flash

**Archivos adicionales:**
- `perfil/actualizar.php` - Backend para actualizar datos del perfil
- Validar email unico (excluyendo id_usuario actual)
- Actualizar tabla `usuarios`
- Registrar auditoria

### 5.4 Cambio de Contraseña (Todos los Roles)
**Ubicacion:** `/cambiar_password.php` (raiz)

**Funcionalidad:**
- Sesion requerida (cualquier rol)
- Formulario:
  - Contraseña actual (requerida)
  - Nueva contraseña (requerida, validar fortaleza con `contraseña_es_fuerte()`)
  - Confirmar nueva contraseña (debe coincidir)
- Verificar contraseña actual con `password_verify()`
- Actualizar con `password_hash()` usando bcrypt
- CSRF token
- Mensajes flash
- Redirigir a perfil.php con mensaje de exito

### 5.5 Configuracion del Sistema (Admin)
**Ubicacion:** `/admin/configuracion.php`

Pagina de configuracion basica del sistema. Como no hay tabla de configuraciones, usar un archivo PHP o almacenar en sesion/archivo JSON.

**Opcion recomendada: archivo de configuracion PHP**
Crear `config/configuracion_sistema.php` con constantes/variables:
```php
<?php
// Configuracion del sistema de calificaciones
return [
    'nombre_institucion' => 'Universidad Ejemplo',
    'umbral_aprobacion' => 60.00,  // Calificacion minima para aprobar
    'escala_maxima' => 100.00,
    'unidades_por_materia' => 10,
    'notificaciones_activas' => true,
    'permitir_registro_publico' => false,
];
```

**Funcionalidad de la vista:**
- Sesion + rol administrador
- Formulario para editar:
  - Nombre de la Institucion (text)
  - Umbral de Aprobacion (number, 0-100, default 60)
  - Escala Maxima (number, default 100)
  - Unidades por Materia (number, 1-20, default 10)
  - Activar Notificaciones (checkbox)
  - Permitir Registro Publico (checkbox)
- CSRF token
- Guardar cambios en el archivo PHP
- Mensajes flash
- Breadcrumb: Dashboard > Configuracion

**Adaptar reportes y vistas para usar el umbral de aprobacion:**
- En `ReportesController::reporte_rendimiento_grupo()`, usar `ConfigHelper::umbral_aprobacion()` en lugar de hardcodear 60
- En vistas de alumno (ver_calificacion.php, calificaciones.php), mostrar indicador de aprobado/reprobado basado en el umbral

### 5.6 Logs de Auditoria (Admin)
**Ubicacion:** `/admin/auditoria.php`

El sistema ya tiene la funcion `registrar_auditoria()` en helpers.php. Verificar si existe tabla de auditoria.

**Nota:** Si NO existe tabla `auditoria`, crearla. Si existe, usarla.

**Verificar tabla auditoria:**
```sql
-- Si no existe, ejecutar:
CREATE TABLE IF NOT EXISTS auditoria (
    id_auditoria INT PRIMARY KEY AUTO_INCREMENT,
    tabla_afectada VARCHAR(50) NOT NULL,
    id_registro INT,
    accion VARCHAR(50) NOT NULL,
    descripcion TEXT,
    id_usuario INT,
    ip_address VARCHAR(45),
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tabla (tabla_afectada),
    INDEX idx_fecha (fecha),
    INDEX idx_usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Actualizar `registrar_auditoria()` en helpers.php** para incluir IP del usuario:
```php
function registrar_auditoria($tabla, $id_registro, $accion, $descripcion, $id_usuario = 0) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $sql = "INSERT INTO auditoria (tabla_afectada, id_registro, accion, descripcion, id_usuario, ip_address, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        // ... ejecutar
    } catch (Exception $e) {
        error_log('Error auditoria: ' . $e->getMessage());
    }
}
```

**Vista `admin/auditoria.php`:**
- Sesion + rol administrador
- Tabla con: Fecha, Usuario, Accion, Tabla Afectada, ID Registro, Descripcion, IP
- Filtros: por tabla, por accion, por usuario, por fecha (rango)
- Paginacion (20 registros)
- Boton "Exportar CSV"
- Breadcrumb: Dashboard > Auditoria

### 5.7 Mejoras de UX y Seguridad

**Archivos a modificar:**

1. **Confirmaciones de eliminacion:**
   - Agregar `onclick="return confirm('¿Esta seguro de eliminar este registro?')"` a todos los botones de eliminar en:
     - admin/*/lista.php (todos los modulos)
     - docente/calificaciones.php
     - alumno/notificaciones.php
   - Para calificaciones en estado publicada/editada, mostrar confirmacion adicional: "Esta calificacion ya fue publicada. ¿Eliminar de todas formas?"

2. **Mejoras de accesibilidad:**
   - Agregar atributo `title` a iconos y botones sin texto
   - Asegurar que todos los formularios tengan `label` asociados

3. **Responsive:**
   - Verificar que las tablas grandes usen `table-responsive`
   - Asegurar que los sidebars se colapsen en movil (ya tienen grid de Bootstrap, verificar)

4. **Pagina de error 404/403 mejorada:**
   - `acceso_denegado.php` ya existe, verificar que sea visualmente consistente

5. **Titulos de pagina dinamicos:**
   - Asegurar que todas las vistas tengan `<title>` descriptivo

6. **Meta tags basicos:**
   - En `includes/header.php` o en cada vista, asegurar charset utf-8 y viewport

### 5.8 Actualizacion de Navegacion

**Modificar los siguientes archivos:**

1. `admin/dashboard.php`
   - Cambiar enlace `📊 Reportes` de `#` a `reportes/index.php`
   - Cambiar enlace `⚙️ Configuracion` de `#` a `configuracion.php`
   - Agregar enlace `🔍 Auditoria` apuntando a `auditoria.php`

2. `docente/dashboard.php`
   - Cambiar enlace `👤 Perfil` de `#` a `../perfil.php`
   - Agregar enlace `🔒 Cambiar Contraseña` apuntando a `../cambiar_password.php`

3. `alumno/dashboard.php`
   - Cambiar enlace `👤 Perfil` de `#` a `../perfil.php`
   - Agregar enlace `🔒 Cambiar Contraseña` apuntando a `../cambiar_password.php`

4. `includes/header.php` o navbar compartido (si existe):
   - Agregar dropdown de usuario con enlaces a Perfil y Cambiar Contraseña

---

## 6. Patrones y Estandares de Codigo (OBLIGATORIOS)

Todos los archivos deben seguir EXACTAMENTE los patrones establecidos en Fases anteriores:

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
Para admin agregar: `$_SESSION['rol'] !== 'administrador'`

### 6.3 Includes Estandar
```php
require_once '../../config/conexion.php';
require_once '../../controllers/ReportesController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';
```

### 6.4 Conexion a BD
```php
$conexion = ConexionBD::obtener_conexion();  // Devuelve instancia PDO
```

### 6.5 Salida HTML
```php
echo escapar($variable);  // Wrapper de htmlspecialchars()
```

### 6.6 Formularios POST
```php
// Generar token
campo_csrf();
// Verificar token
if (!verificar_csrf_token()) { /* error */ }
```

### 6.7 Mensajes Flash
```php
// En controller/accion:
mensaje_flash('Operacion exitosa', 'success');
// En vista:
mostrar_mensaje_flash();
```

### 6.8 Paginacion
```php
$paginator = new Paginator($total, $registros_por_pagina, $pagina);
$paginator->obtener_html($url_base, $parametros_extra);
```

### 6.9 Estilos CSS
Usar CSS inline dentro de `<style>` en cada vista, siguiendo la paleta del proyecto:
- Gradiente principal admin: `linear-gradient(135deg, #667eea 0%, #764ba2 100%)`
- Gradiente principal docente: `linear-gradient(135deg, #17a2b8 0%, #138496 100%)`
- Gradiente principal alumno: `linear-gradient(135deg, #28a745 0%, #218838 100%)`
- Fondo: `#f8f9fa`
- Bootstrap 5 como framework base

---

## 7. Reglas de Negocio Criticas

1. **Acceso a Reportes:** Solo administradores pueden acceder al modulo de reportes.

2. **Perfil Propio:** Cualquier usuario puede editar SU propio perfil. No puede editar perfiles de otros usuarios.

3. **Unicidad de Email:** Al editar el perfil, el email debe seguir siendo unico en el sistema (excluyendo el propio usuario).

4. **Contraseña Actual Obligatoria:** Para cambiar la contraseña, el usuario debe proporcionar la contraseña actual correctamente.

5. **Fortaleza de Contraseña:** La nueva contraseña debe cumplir con los mismos criterios que en registro (`contraseña_es_fuerte()`).

6. **Configuracion del Sistema:** Solo el administrador puede modificar la configuracion. Los cambios se aplican inmediatamente.

7. **Umbral de Aprobacion:** El valor configurado debe ser numerico entre 0 y la escala maxima. Por defecto: 60 sobre 100.

8. **Auditoria:** Todas las operaciones de creacion, actualizacion y eliminacion ya deben estar registrandose. La vista de auditoria es solo lectura.

9. **Confirmacion de Eliminacion:** Todas las acciones destructivas (eliminar) deben requerir confirmacion del usuario via `confirm()` de JavaScript.

10. **Exportacion CSV:** Los reportes exportados deben usar punto y coma (;) o coma (,) como separador, con codificacion UTF-8 y BOM para Excel.

---

## 8. Flujo de Datos Esperado

```
Administrador entra a Reportes
    -> Selecciona tipo de reporte
    -> Aplica filtros (grupo, materia, docente, fechas)
    -> Sistema genera consulta via ReportesController
    -> Se muestra tabla con resultados y estadisticas
    -> Admin puede exportar a CSV

Usuario entra a Perfil
    -> Ve sus datos personales
    -> Puede editar nombre, apellido, email
    -> No puede cambiar rol, estado, ni datos academicos
    -> Guarda cambios -> actualiza tabla usuarios

Usuario entra a Cambiar Contraseña
    -> Ingresa contraseña actual
    -> Ingresa nueva contraseña y confirmacion
    -> Sistema valida actual con password_verify
    -> Sistema valida fortaleza de la nueva
    -> Actualiza con password_hash

Administrador entra a Configuracion
    -> Modifica nombre de institucion, umbral de aprobacion, etc.
    -> Guarda en archivo de configuracion
    -> Los reportes usan el nuevo umbral automaticamente

Administrador entra a Auditoria
    -> Ve registro cronologico de todas las operaciones del sistema
    -> Puede filtrar por tabla, accion, usuario, fecha
    -> Solo lectura, no editable
```

---

## 9. Definicion de Terminado (Definition of Done)

- [ ] Todos los controllers nuevos pasan `php -l` sin errores
- [ ] Todas las vistas nuevas pasan `php -l` sin errores
- [ ] Los archivos modificados pasan `php -l`
- [ ] El administrador puede generar reportes de rendimiento por grupo/materia/docente
- [ ] El administrador puede generar reporte de calificaciones detallado
- [ ] El administrador puede generar reporte de actividad docente
- [ ] El administrador puede ver estadisticas globales del sistema
- [ ] Los reportes se pueden exportar a CSV
- [ ] Cualquier usuario puede ver y editar su perfil (nombre, apellido, email)
- [ ] Cualquier usuario puede cambiar su contraseña (requiere contraseña actual)
- [ ] El administrador puede configurar parametros del sistema (umbral, nombre institucion, etc.)
- [ ] El administrador puede ver el log de auditoria con filtros
- [ ] Los enlaces placeholder de todos los dashboards quedan funcionales
- [ ] Los botones de eliminar tienen confirmacion JavaScript
- [ ] Las calificaciones y reportes usan el umbral de aprobacion configurable
- [ ] Los formularios incluyen proteccion CSRF
- [ ] Todas las salidas HTML estan escapadas
- [ ] Se genera documentacion de Fase 8 (FASE_8_PROMPT.md, FASE_8_PROGRESO.md opcional)

---

## 10. Notas para el Agente Ejecutor

1. **Prioridad de implementacion:**
   1. ReportesController + vistas de reportes (rendimiento, calificaciones, docentes, estadisticas)
   2. Perfil de usuario (`perfil.php`, `perfil/actualizar.php`)
   3. Cambio de contraseña (`cambiar_password.php`)
   4. Configuracion del sistema (`config/configuracion_sistema.php`, `admin/configuracion.php`)
   5. Auditoria (tabla + vista + actualizar helper)
   6. Mejoras de UX (confirmaciones, navegacion, titulos)

2. **Para verificar contraseña actual:**
   ```php
   $sql = "SELECT password FROM usuarios WHERE id_usuario = ?";
   $hash = ConexionBD::obtener_valor($sql, [$_SESSION['id_usuario']]);
   if (!password_verify($password_actual, $hash)) {
       // Error: contraseña actual incorrecta
   }
   ```

3. **Para guardar configuracion en archivo PHP:**
   ```php
   $config = [
       'nombre_institucion' => $datos['nombre_institucion'],
       'umbral_aprobacion' => (float)$datos['umbral_aprobacion'],
       // ...
   ];
   file_put_contents(__DIR__ . '/../config/configuracion_sistema.php', '<?php return ' . var_export($config, true) . ';');
   ```
   Para leer: `$config = require __DIR__ . '/../config/configuracion_sistema.php';`

4. **Para el helper de configuracion:**
   ```php
   function obtener_configuracion($clave = null) {
       $config_file = __DIR__ . '/../config/configuracion_sistema.php';
       $config = file_exists($config_file) ? require $config_file : [
           'nombre_institucion' => 'Universidad',
           'umbral_aprobacion' => 60.00,
           'escala_maxima' => 100.00,
           'unidades_por_materia' => 10,
           'notificaciones_activas' => true,
           'permitir_registro_publico' => false,
       ];
       return $clave ? ($config[$clave] ?? null) : $config;
   }
   ```
   Agregar esto a `includes/helpers.php`.

5. **Umbral de aprobacion en vistas:**
   - En `alumno/calificaciones.php` y `alumno/ver_calificacion.php`, mostrar badge "Aprobado" (verde) si calificacion >= umbral, "Reprobado" (rojo) si < umbral.
   - En reportes de rendimiento, usar el umbral para calcular aprobados/reprobados.

6. **Exportacion CSV con BOM:**
   ```php
   header('Content-Type: text/csv; charset=utf-8');
   header('Content-Disposition: attachment; filename="reporte.csv"');
   echo "\xEF\xBB\xBF"; // BOM para Excel
   // ... resto del CSV
   ```

7. **Tabla auditoria:** Si al ejecutar `DESCRIBE auditoria` o similar da error porque la tabla no existe, crearla con el script SQL proporcionado en la seccion 5.6.

8. **Confirmaciones de eliminacion:** No modificar la logica de eliminacion, solo agregar el atributo `onclick="return confirm('...')"` a los enlaces/botones correspondientes.

9. **Titulos de pagina:** Asegurar que cada vista tenga un `<title>` descriptivo. Ejemplo:
   - `<title>Reporte de Rendimiento - Admin</title>`
   - `<title>Mi Perfil - Sistema de Calificaciones</title>`

10. **Navegacion breadcrumb:** Agregar breadcrumb en todas las nuevas vistas siguiendo el patron existente:
    ```html
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Nombre de la Pagina</li>
        </ol>
    </nav>
    ```

---

## 11. Estructura de Carpetas Esperada al Finalizar

```
calificaciones/
├── config/
│   ├── conexion.php
│   └── configuracion_sistema.php (nuevo)
├── admin/
│   ├── dashboard.php (actualizado)
│   ├── reportes/
│   │   ├── index.php
│   │   ├── rendimiento.php
│   │   ├── calificaciones.php
│   │   ├── docentes.php
│   │   ├── estadisticas.php
│   │   └── exportar.php
│   ├── configuracion.php (nuevo)
│   └── auditoria.php (nuevo)
├── docente/
│   └── dashboard.php (actualizado)
├── alumno/
│   └── dashboard.php (actualizado)
├── perfil.php (nuevo, raiz)
├── cambiar_password.php (nuevo, raiz)
├── perfil/
│   └── actualizar.php (nuevo)
├── controllers/
│   └── ReportesController.php (nuevo)
├── includes/
│   └── helpers.php (actualizado: obtener_configuracion, registrar_auditoria mejorado)
├── docs/
│   ├── FASE_5_PROMPT.md
│   ├── FASE_6_PROMPT.md
│   ├── FASE_7_PROMPT.md
│   └── FASE_8_PROMPT.md (este documento)
└── ... (resto de archivos existentes)
```

---

**Fin del Prompt de Fase 8**
