# Prompt de Desarrollo - Fase 6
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
- Fase 3: Login, sesiones y autenticacion por roles (administrador, docente, alumno)
- Fase 4: CRUDs administrativos completos (Usuarios, Materias, Grupos, Docentes, Estudiantes)
- Fase 5: Modulos de operacion academica (Asignaciones Docente, Inscripciones de Alumnos, Dashboards funcionales)

---

## 2. Objetivo de la Fase 6

Implementar el **modulo de captura y gestion de calificaciones**, permitiendo a los docentes registrar calificaciones por unidad para los alumnos inscritos en sus grupos asignados. El administrador debe poder supervisar y gestionar todas las calificaciones del sistema.

**Meta:** Un docente puede capturar calificaciones masivamente por grupo y unidad, guardar como borrador, editar y publicar. Un administrador puede consultar, editar y eliminar cualquier calificacion.

---

## 3. Estado Actual (Infraestructura Disponible)

### Archivos existentes relevantes:
```
/calificaciones
├── config/conexion.php              # Clase ConexionBD con Singleton y obtener_conexion()
├── includes/header.php              # Layout compartido (Bootstrap 5 + Font Awesome)
├── includes/footer.php              # Layout compartido
├── includes/helpers.php             # escapar(), formatear_fecha(), tiempo_transcurrido(), campo_csrf(), verificar_csrf_token(), registrar_auditoria(), mensajes_flash(), mostrar_mensaje_flash(), redirigir_con_mensaje()
├── includes/validadores.php         # es_vacio(), es_email_valido(), email_es_unico(), usuario_es_unico(), contraseña_es_fuerte(), es_longitud_valida(), etc.
├── includes/pagination.php          # Clase Paginator
├── controllers/
│   ├── UsuariosController.php
│   ├── MateriasController.php
│   ├── GruposController.php
│   ├── DocentesController.php
│   ├── EstudiantesController.php    # Ya incluye obtener_calificaciones(id_alumno)
│   ├── AsignacionesController.php
│   └── InscripcionesController.php
├── admin/
│   ├── dashboard.php
│   ├── usuarios/, materias/, grupos/, docentes/, estudiantes/, asignaciones/, inscripciones/
│   └── estudiantes/calificaciones.php   # Vista admin de calificaciones de un alumno (ya funcional)
├── docente/
│   ├── dashboard.php                # Con estadisticas reales
│   ├── mis_grupos.php               # Lista grupos asignados con paginacion
│   └── alumnos_grupo.php            # Lista alumnos inscritos (boton "Capturar Calificaciones" deshabilitado)
├── alumno/
│   ├── dashboard.php
│   └── mis_grupos.php
├── database/sistema_calificaciones.sql
└── docs/FASE_5_PROMPT.md
```

### Conexiones a la BD:
- Host: localhost via TCP (puerto 3306)
- Usuario: root (sin contraseña)
- Base de datos: sistema_calificaciones
- Charset: utf8mb4

---

## 4. Estructura Real de la Base de Datos (Tablas Relevantes)

### Tabla: `calificaciones`
```sql
CREATE TABLE calificaciones (
    id_calificacion INT PRIMARY KEY AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_grupo INT NOT NULL,
    id_docente INT NOT NULL,
    unidad INT NOT NULL DEFAULT 1,
    descripcion_evaluacion VARCHAR(200),
    calificacion DECIMAL(5,2),
    fecha_evaluacion DATE,
    estado ENUM('borrador', 'publicada', 'editada') NOT NULL DEFAULT 'borrador',
    observaciones TEXT,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fecha_publicacion DATETIME,
    FOREIGN KEY (id_alumno) REFERENCES alumnos(id_alumno) ON DELETE CASCADE,
    FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo) ON DELETE CASCADE,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON DELETE CASCADE,
    UNIQUE KEY unique_calificacion (id_alumno, id_grupo, unidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Tabla: `grupo_alumnos` (referencia)
```sql
id_grupo_alumno, id_alumno, id_grupo, fecha_inscripcion, estado ENUM('inscrito','retirado')
```

### Tabla: `asignaciones_docente` (referencia)
```sql
id_asignacion, id_docente, id_materia, id_grupo, fecha_inicio, fecha_fin, estado ENUM('activa','inactiva')
```

### Tabla: `grupos` (referencia)
```sql
id_grupo, id_materia, codigo_grupo, nombre_grupo, semestre, horario, aula, capacidad, estado
```

### Tabla: `materias` (referencia)
```sql
id_materia, nombre_materia, codigo_materia, descripcion, creditos, semestre, estado
```

### Tabla: `alumnos` (referencia)
```sql
id_alumno, id_usuario, numero_matricula, carrera, semestre, telefono, fecha_ingreso
```

### Tabla: `docentes` (referencia)
```sql
id_docente, id_usuario, numero_empleado, departamento, especialidad, telefono, fecha_contratacion
```

### Tabla: `usuarios` (referencia)
```sql
id_usuario, nombre, apellido, email, usuario, password, rol, estado
```

---

## 5. Modulos a Implementar en Fase 6

### 5.1 CalificacionesController
**Ubicacion:** `controllers/CalificacionesController.php`
**Tabla:** `calificaciones`

Controlador principal para todas las operaciones de calificaciones.

**Metodos a crear:**
1. `obtener_lista(pagina, por_pagina, filtros)`
   - JOIN con alumnos, grupos, materias, docentes, usuarios (alumno y docente)
   - Filtros soportados: por docente, por alumno, por grupo, por materia, por estado, por unidad
   - Retorna: ['calificaciones' => [], 'total' => int, 'paginator' => Paginator]

2. `obtener_por_id(id_calificacion)`
   - Detalle completo con JOINs a todas las tablas relacionadas
   - Retorna array asociativo o null

3. `obtener_por_grupo(id_grupo, id_docente = null, unidad = null)`
   - Obtiene todas las calificaciones de un grupo, opcionalmente filtrado por docente y unidad
   - Incluye datos del alumno (nombre, apellido, numero_matricula)
   - Ordenar por apellido, nombre del alumno
   - Si se pasa id_docente, verificar que el grupo pertenezca a ese docente
   - Retorna array de calificaciones

4. `obtener_por_alumno(id_alumno, pagina, por_pagina)`
   - Calificaciones de un alumno con JOINs completos
   - Ordenar por fecha_evaluacion DESC

5. `guardar_borrador(datos)`
   - Insertar o actualizar (upsert) calificacion en estado 'borrador'
   - Validar que el alumno este inscrito en el grupo
   - Validar rango de calificacion (0.00 a 100.00)
   - Validar unidad (entero >= 1)
   - Si ya existe (id_alumno, id_grupo, unidad) y esta en 'borrador', actualizar
   - Si ya existe y esta 'publicada' o 'editada', no permitir sobrescribir con borrador (retornar error)
   - Retorna ['exito' => bool, 'mensaje' => string, 'id' => int|null]

6. `publicar(id_calificacion, id_docente = null)`
   - Cambiar estado a 'publicada' y establecer fecha_publicacion = NOW()
   - Si se pasa id_docente, verificar que la calificacion pertenezca a ese docente (o sea admin)
   - No permitir publicar si calificacion es NULL
   - Retorna ['exito' => bool, 'mensaje' => string]

7. `actualizar(datos, id_docente = null, es_admin = false)`
   - Editar campos: calificacion, descripcion_evaluacion, fecha_evaluacion, observaciones, unidad
   - Si la calificacion estaba 'publicada', cambiar estado a 'editada'
   - Si no es admin, verificar que el docente sea el propietario
   - No permitir editar id_alumno, id_grupo, id_docente
   - Retorna ['exito' => bool, 'mensaje' => string]

8. `eliminar(id_calificacion, id_docente = null, es_admin = false)`
   - Si no es admin, verificar propiedad
   - DELETE fisico permitido solo si estado es 'borrador'
   - Si estado es 'publicada' o 'editada', solo admin puede eliminar (con confirmacion)
   - Retorna ['exito' => bool, 'mensaje' => string]

9. `obtener_estadisticas_por_grupo(id_grupo)`
   - Total calificaciones, por estado, promedio general, total alumnos con calificacion, total sin calificar
   - Retorna array de estadisticas

10. `obtener_estadisticas_globales(filtros = [])`
    - Totales para dashboard admin: total calificaciones, publicadas, borradores, promedio global
    - Retorna array

11. `exportar_csv(filtros)`
    - Exportar calificaciones filtradas a CSV

12. `verificar_pertenencia_docente(id_docente, id_grupo)`
    - Verificar que el docente tenga una asignacion activa para el grupo
    - Retorna bool

13. `validar_calificacion(valor)`
    - Valida que sea numerico y este entre 0.00 y 100.00
    - Retorna bool

### 5.2 Modulo Docente - Captura Masiva de Calificaciones
**Ubicacion:** `/docente/capturar_calificaciones.php`

Pagina principal para que el docente capture calificaciones de todos los alumnos de un grupo en una unidad especifica.

**Funcionalidad:**
- Sesion + rol docente
- Parametro GET `id_grupo` (requerido) y opcional `unidad`
- Validar que el grupo pertenezca al docente logueado (via `verificar_pertenencia_docente`)
- Obtener lista de alumnos inscritos en el grupo (`estado = 'inscrito'`)
- Para cada alumno, mostrar:
  - Nombre completo, numero_matricula
  - Input para calificacion (number, step="0.01", min="0", max="100")
  - Input para descripcion_evaluacion (text, opcional)
  - Input para fecha_evaluacion (date, default hoy)
  - Textarea para observaciones (opcional)
  - Estado actual si ya existe calificacion (badge borrador/publicada/editada)
- Select para elegir la unidad (1 a 10, default 1 o el parametro GET)
- Botones:
  - "Guardar Borrador" - guarda/actualiza todas las calificaciones del formulario en estado 'borrador'
  - "Publicar Calificaciones" - cambia estado a 'publicada' para todas las calificaciones validas del grupo/unidad
- Resumen del grupo: Materia, Grupo, Total alumnos, Unidad seleccionada
- CSRF token
- Mensajes flash
- Breadcrumb: Dashboard > Mis Grupos > Alumnos del Grupo > Capturar Calificaciones

**Logica de guardado:**
- Procesar como array de calificaciones: `calificaciones[id_alumno][calificacion]`, `calificaciones[id_alumno][descripcion]`, etc.
- Para cada alumno, si se proporciono calificacion (no vacia), crear/actualizar registro
- Si calificacion esta vacia y no existe registro previo, omitir
- Si calificacion esta vacia y existe registro previo en 'borrador', eliminar ese registro (limpieza)
- Al publicar, validar que todas las calificaciones tengan valor numerico valido

### 5.3 Modulo Docente - Resumen y Gestion de Calificaciones
**Ubicacion:** `/docente/calificaciones.php`

Vista de resumen para el docente logueado.

**Funcionalidad:**
- Sesion + rol docente
- Tabla con todas las calificaciones capturadas por el docente
- Columnas: Materia, Grupo, Alumno, Unidad, Calificacion, Estado, Fecha Evaluacion, Acciones
- Filtros: por grupo (select de sus grupos asignados), por unidad, por estado
- Paginacion (10 registros)
- Estadisticas: total calificaciones, publicadas, borradores, promedio general
- Botones: Exportar CSV
- Acciones por fila: Ver, Editar (si es borrador o admin), Publicar (si es borrador)
- Breadcrumb: Dashboard > Calificaciones
- Enlace a capturar_calificaciones.php para cada grupo

**Archivos adicionales:**
- `docente/ver_calificacion.php` - Detalle completo de una calificacion especifica
- `docente/editar_calificacion.php` - Formulario para editar una calificacion existente (solo si es borrador o editada; si es publicada, mostrar advertencia)
- `docente/acciones_calificaciones.php` - Backend para publicar, eliminar, exportar CSV desde el panel docente

### 5.4 Modulo Administrador - Gestion de Calificaciones
**Ubicacion:** `/admin/calificaciones/`

CRUD completo de calificaciones para el administrador.

**Archivos a crear:**
1. `admin/calificaciones/lista.php`
   - Sesion + rol administrador
   - Tabla con TODAS las calificaciones del sistema
   - Columnas: ID, Alumno, Materia, Grupo, Docente, Unidad, Calificacion, Estado, Fecha Publicacion
   - Filtros: por alumno, por docente, por grupo, por materia, por estado, por unidad (min-max)
   - Buscador por nombre de alumno o docente
   - Paginacion (15 registros)
   - Estadisticas globales: total, publicadas, borradores, editadas, promedio general
   - Botones: Nueva Calificacion, Exportar CSV
   - Acciones: Ver, Editar, Eliminar
   - Mensajes flash
   - Breadcrumb: Dashboard > Calificaciones

2. `admin/calificaciones/crear.php`
   - Formulario para crear calificacion manualmente
   - Select Alumno (activos)
   - Select Grupo (activos) - filtrar alumnos disponibles
   - Select Docente (activos, con asignacion al grupo) - o auto-asignar si solo hay uno
   - Input Unidad (1-10)
   - Input Calificacion (0.00 - 100.00)
   - Input Descripcion Evaluacion
   - Input Fecha Evaluacion
   - Select Estado (default borrador)
   - Textarea Observaciones
   - CSRF token
   - Validaciones servidor-side

3. `admin/calificaciones/editar.php`
   - Precargar todos los campos
   - Permitir cambiar calificacion, descripcion, fecha, observaciones, estado
   - No permitir cambiar alumno, grupo, docente, unidad (eso seria eliminar y crear nueva)
   - Si cambia estado a 'publicada', actualizar fecha_publicacion
   - Validaciones

4. `admin/calificaciones/ver.php`
   - Detalles completos con nombres resueltos (JOINs)
   - Panel lateral con acciones rapidas: Editar, Eliminar, Cambiar Estado
   - Mostrar tiempo transcurrido desde creacion y desde publicacion
   - Badge de estado visual

5. `admin/calificaciones/acciones.php`
   - Backend para eliminar, cambiar estado, exportar CSV
   - Redirecciones con mensajes flash
   - El admin puede eliminar cualquier calificacion sin restriccion de estado (con confirmacion)

### 5.5 Actualizacion de Navegacion

**Modificar los siguientes archivos para enlazar los nuevos modulos:**

1. `admin/dashboard.php`
   - Agregar enlace "Calificaciones" que apunte a `calificaciones/lista.php`
   - Ubicar en el menu lateral junto a los demas modulos academicos

2. `docente/dashboard.php`
   - En el sidebar, cambiar el enlace `✍️ Calificaciones` de `#` a `calificaciones.php`
   - En la tabla de "Mis Grupos Asignados", agregar boton "Capturar Calificaciones" por cada fila que enlace a `capturar_calificaciones.php?id_grupo=X`

3. `docente/mis_grupos.php`
   - En el sidebar, cambiar el enlace `✍️ Calificaciones` de `#` a `calificaciones.php`
   - En la columna Acciones, agregar boton "Capturar Calificaciones" ademas de "Ver Alumnos"

4. `docente/alumnos_grupo.php`
   - En el sidebar, cambiar el enlace `✍️ Calificaciones` de `#` a `calificaciones.php`
   - **Habilitar** el boton "Capturar Calificaciones" que actualmente esta `disabled`
   - El boton debe apuntar a `capturar_calificaciones.php?id_grupo=<?php echo (int)$grupo_info['id_grupo']; ?>`
   - Agregar boton "Ver Calificaciones del Grupo" que apunte a `calificaciones.php?grupo=<?php echo (int)$grupo_info['id_grupo']; ?>`

5. `alumno/dashboard.php` y `alumno/mis_grupos.php`
   - Mantener el enlace `Calificaciones` como placeholder (`#`) ya que la consulta para alumnos se implementara en Fase 9
   - Solo actualizar si hay algun menu roto

---

## 6. Patrones y Estandares de Codigo (OBLIGATORIOS)

Todos los archivos deben seguir EXACTAMENTE los patrones establecidos en Fase 4 y 5:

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

### 6.2 Seguridad Base (en TODAS las vistas protegidas)
```php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'docente') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}
```

Para administrador: `$_SESSION['rol'] !== 'administrador'`

### 6.3 Includes Estandar
```php
require_once '../../config/conexion.php';
require_once '../../controllers/CalificacionesController.php';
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
- Gradiente principal docente: `linear-gradient(135deg, #17a2b8 0%, #138496 100%)`
- Gradiente principal admin: `linear-gradient(135deg, #667eea 0%, #764ba2 100%)`
- Color de acento admin: `#667eea`
- Color de acento docente: `#17a2b8`
- Fondo: `#f8f9fa`
- Bootstrap 5 como framework base

### 6.10 Nombres de Columnas de BD
Usar EXACTAMENTE los nombres reales de la base de datos:
- `fecha_creacion`, `fecha_actualizacion`, `fecha_publicacion`
- `nombre_materia`, `codigo_materia`
- `nombre_grupo`, `codigo_grupo`
- `numero_matricula`
- `numero_empleado`
- `descripcion_evaluacion`, `calificacion`, `observaciones`
- Estados validos de calificacion: `borrador`, `publicada`, `editada`
- Estados validos de usuario: `activo`/`inactivo`
- Estados validos de grupo: `activo`/`inactivo`
- Estados validos de asignacion: `activa`/`inactiva`
- Estados validos de inscripcion: `inscrito`/`retirado`

---

## 7. Reglas de Negocio Criticas

1. **Unicidad de Calificacion:** La combinacion (id_alumno, id_grupo, unidad) debe ser unica en la tabla calificaciones.

2. **Pertenencia del Docente:** Un docente solo puede capturar calificaciones para grupos donde tenga una asignacion activa (`asignaciones_docente.estado = 'activa'`).

3. **Alumno Inscrito:** Solo se pueden crear calificaciones para alumnos con estado 'inscrito' en el grupo (`grupo_alumnos.estado = 'inscrito'`).

4. **Rango de Calificacion:** El valor debe ser numerico entre 0.00 y 100.00 (inclusive). Usar `DECIMAL(5,2)`.

5. **Flujo de Estados:**
   - `borrador`: Estado inicial. El docente puede editar o eliminar libremente.
   - `publicada`: Una vez publicada, el alumno podra verla (en Fase 9). Fecha de publicacion se registra.
   - `editada`: Si una calificacion publicada se modifica, cambia a 'editada' para auditoria.
   - No se permite volver de 'publicada'/'editada' a 'borrador'.

6. **Publicacion Condicional:** No se puede publicar una calificacion si el valor es NULL. No se puede publicar si el alumno no esta inscrito.

7. **Permisos de Edicion/Eliminacion:**
   - Docente: Puede editar/eliminar solo sus calificaciones en estado 'borrador'.
   - Administrador: Puede editar/eliminar cualquier calificacion sin restriccion de estado.

8. **Auditoria:** Registrar en auditoria (via `registrar_auditoria()`) todas las operaciones de creacion, publicacion, edicion y eliminacion de calificaciones.

9. **Carga Masiva:** En la captura masiva, si un alumno ya tiene calificacion publicada/editada para esa unidad, no debe sobrescribirse con borrador; mostrar advertencia o omitir.

10. **Capacidad de Unidades:** Las unidades validas son enteros del 1 al 10 (representando unidades, parciales, evaluaciones, etc.).

---

## 8. Flujo de Datos Esperado

```
Docente entra a "Mis Grupos"
    -> Selecciona un grupo y hace clic en "Capturar Calificaciones"
    -> Sistema muestra lista de alumnos inscritos + inputs para calificaciones
    -> Docente selecciona Unidad e ingresa calificaciones
    -> Guarda como Borrador (calificaciones guardadas, estado = 'borrador')
    -> O Publica directamente (estado = 'publicada', fecha_publicacion = NOW())

Docente entra a "Calificaciones"
    -> Ve resumen de todas sus calificaciones capturadas
    -> Puede filtrar por grupo, unidad, estado
    -> Puede editar borradores o publicar desde aqui

Admin entra a "Calificaciones"
    -> Ve TODAS las calificaciones del sistema
    -> Puede crear, editar, eliminar cualquier calificacion
    -> Puede cambiar estados manualmente

(Preparacion para Fase 7: Publicacion masiva y vistas del alumno)
```

---

## 9. Definicion de Terminado (Definition of Done)

- [ ] Todos los controllers nuevos pasan `php -l` sin errores
- [ ] Todas las vistas nuevas pasan `php -l` sin errores
- [ ] El menu de admin/dashboard.php enlaza correctamente a Calificaciones
- [ ] El menu de docente enlaza correctamente a Calificaciones y Capturar Calificaciones
- [ ] Un docente puede capturar calificaciones masivamente por grupo y unidad
- [ ] Un docente puede guardar calificaciones como borrador
- [ ] Un docente puede publicar calificaciones desde la vista de captura o desde el listado
- [ ] Un docente puede editar calificaciones en estado 'borrador'
- [ ] Un docente puede eliminar calificaciones en estado 'borrador'
- [ ] Un administrador puede crear, editar, ver y eliminar cualquier calificacion
- [ ] Las validaciones de negocio funcionan (unicidad, rango 0-100, alumno inscrito, pertenencia docente)
- [ ] Los formularios incluyen proteccion CSRF
- [ ] Todas las salidas HTML estan escapadas
- [ ] La pagina de captura masiva maneja correctamente arrays de calificaciones
- [ ] Los botones deshabilitados en docente/alumnos_grupo.php quedan habilitados y enlazados
- [ ] Se genera documentacion de Fase 6 (FASE_6_PROMPT.md, FASE_6_PROGRESO.md opcional)

---

## 10. Notas para el Agente Ejecutor

1. **Prioridad de implementacion:**
   1. CalificacionesController (todos los metodos)
   2. docente/capturar_calificaciones.php (funcionalidad core)
   3. docente/calificaciones.php (resumen docente)
   4. docente/acciones_calificaciones.php
   5. admin/calificaciones/ (CRUD completo)
   6. Actualizacion de menus y navegacion

2. **Para obtener el id_docente de un usuario logueado:**
   ```php
   $sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
   $id_docente = ConexionBD::obtener_valor($sql, [$_SESSION['id_usuario']]);
   ```

3. **Para contar alumnos sin calificar en un grupo/unidad:**
   ```php
   $sql = "SELECT COUNT(*) FROM grupo_alumnos ga
           LEFT JOIN calificaciones c ON ga.id_alumno = c.id_alumno 
               AND c.id_grupo = ? AND c.unidad = ?
           WHERE ga.id_grupo = ? AND ga.estado = 'inscrito' AND c.id_calificacion IS NULL";
   ```

4. **Captura masiva - Estructura del formulario:**
   ```html
   <input type="number" name="calificaciones[<?php echo $alumno['id_alumno']; ?>][calificacion]" ...>
   <input type="text" name="calificaciones[<?php echo $alumno['id_alumno']; ?>][descripcion]" ...>
   <input type="date" name="calificaciones[<?php echo $alumno['id_alumno']; ?>][fecha_evaluacion]" ...>
   <textarea name="calificaciones[<?php echo $alumno['id_alumno']; ?>][observaciones]" ...></textarea>
   ```
   En el backend:
   ```php
   foreach ($_POST['calificaciones'] as $id_alumno => $datos) {
       if (!empty($datos['calificacion'])) {
           CalificacionesController::guardar_borrador([...]);
       }
   }
   ```

5. **Publicar desde captura masiva:** Primero guardar todas como borrador (para validar), luego actualizar estado a 'publicada' para ese grupo/unidad.

6. **Manejo de fechas:** Usar `date('Y-m-d')` para fecha_evaluacion y `date('Y-m-d H:i:s')` para fecha_publicacion.

7. **Badge de estados de calificacion:**
   - `borrador` -> `badge bg-warning text-dark`
   - `publicada` -> `badge bg-success`
   - `editada` -> `badge bg-info text-dark`

8. **Si un alumno ya tiene calificacion publicada:** En la captura masiva, mostrar el valor actual como readonly o con advertencia, y no permitir su modificacion desde esa vista (el docente debe ir a editar manualmente o contactar admin).

9. **Calificacion vacia:** Si el docente deja el campo de calificacion vacio en la captura masiva, no crear registro (a menos que ya exista un borrador, en cuyo caso eliminarlo para limpiar).

10. **Notificaciones:** NO implementar notificaciones en esta fase. La tabla `notificaciones` ya existe pero se usara en Fase 8. Solo dejar comentario tipo `// TODO Fase 8: Generar notificacion al publicar` donde corresponda.

---

## 11. Estructura de Carpetas Esperada al Finalizar

```
calificaciones/
├── admin/
│   ├── calificaciones/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   └── acciones.php
│   └── dashboard.php (actualizado)
├── docente/
│   ├── dashboard.php (actualizado)
│   ├── mis_grupos.php (actualizado)
│   ├── alumnos_grupo.php (actualizado)
│   ├── calificaciones.php
│   ├── capturar_calificaciones.php
│   ├── ver_calificacion.php
│   ├── editar_calificacion.php
│   └── acciones_calificaciones.php
├── controllers/
│   └── CalificacionesController.php
├── docs/
│   ├── FASE_5_PROMPT.md
│   └── FASE_6_PROMPT.md (este documento)
└── ... (resto de archivos existentes)
```

---

**Fin del Prompt de Fase 6**
