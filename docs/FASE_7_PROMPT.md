# Prompt de Desarrollo - Fase 7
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
- Fase 6: Modulo de captura y gestion de calificaciones (captura masiva docente, CRUD admin, publicacion borrador/publicada/editada)

---

## 2. Objetivo de la Fase 7

Implementar el **sistema de notificaciones automaticas** y el **modulo de consulta de calificaciones para alumnos**, cerrando el ciclo completo de publicacion -> notificacion -> consulta.

**Meta:** Cuando un docente publica una calificacion, el alumno recibe automaticamente una notificacion. El alumno puede consultar sus calificaciones publicadas y gestionar sus notificaciones (ver listado, marcar como leida, ver detalle). El administrador puede supervisar las notificaciones del sistema.

---

## 3. Estado Actual (Infraestructura Disponible Post-Fase 6)

### Archivos existentes relevantes:
```
/calificaciones
├── config/conexion.php              # Clase ConexionBD con Singleton
├── includes/header.php              # Layout compartido (Bootstrap 5 + Font Awesome)
├── includes/footer.php              # Layout compartido
├── includes/helpers.php             # escapar(), formatear_fecha(), tiempo_transcurrido(), campo_csrf(), verificar_csrf_token(), registrar_auditoria(), mensajes_flash(), mostrar_mensaje_flash(), redirigir_con_mensaje()
├── includes/validadores.php         # es_vacio(), es_email_valido(), etc.
├── includes/pagination.php          # Clase Paginator
├── controllers/
│   ├── UsuariosController.php
│   ├── MateriasController.php
│   ├── GruposController.php
│   ├── DocentesController.php
│   ├── EstudiantesController.php
│   ├── AsignacionesController.php
│   ├── InscripcionesController.php
│   └── CalificacionesController.php   # Completo con captura, publicar, editar, eliminar, estadisticas
│                                      # Linea 462: TODO Fase 8: Generar notificacion al publicar
├── admin/
│   ├── dashboard.php
│   ├── usuarios/, materias/, grupos/, docentes/, estudiantes/, asignaciones/, inscripciones/, calificaciones/
├── docente/
│   ├── dashboard.php                # Estadisticas reales, grupos asignados
│   ├── mis_grupos.php               # Lista grupos asignados
│   ├── alumnos_grupo.php            # Alumnos inscritos + enlaces a calificaciones
│   ├── capturar_calificaciones.php  # Captura masiva funcional
│   ├── calificaciones.php           # Resumen de calificaciones del docente
│   ├── editar_calificacion.php
│   ├── ver_calificacion.php
│   └── acciones_calificaciones.php
├── alumno/
│   ├── dashboard.php                # Estadisticas: grupos, calificaciones publicadas (conteo), notificaciones sin leer (conteo)
│   └── mis_grupos.php               # Grupos inscritos
├── database/sistema_calificaciones.sql
└── docs/
    ├── FASE_5_PROMPT.md
    └── FASE_6_PROMPT.md
```

### Conexiones a la BD:
- Host: localhost via TCP (puerto 3306)
- Usuario: root (sin contraseña)
- Base de datos: sistema_calificaciones
- Charset: utf8mb4

---

## 4. Estructura Real de la Base de Datos (Tablas Relevantes)

### Tabla: `notificaciones`
```sql
CREATE TABLE notificaciones (
    id_notificacion INT PRIMARY KEY AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_calificacion INT NOT NULL,
    id_docente INT NOT NULL,
    asunto VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    tipo ENUM('calificacion_publicada', 'recordatorio', 'otro') NOT NULL DEFAULT 'calificacion_publicada',
    leida BOOLEAN DEFAULT FALSE,
    fecha_lectura DATETIME,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_alumno) REFERENCES alumnos(id_alumno) ON DELETE CASCADE,
    FOREIGN KEY (id_calificacion) REFERENCES calificaciones(id_calificacion) ON DELETE CASCADE,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Tabla: `calificaciones` (referencia)
```sql
id_calificacion, id_alumno, id_grupo, id_docente, unidad, descripcion_evaluacion,
calificacion DECIMAL(5,2), fecha_evaluacion DATE, estado ENUM('borrador','publicada','editada'),
observaciones, fecha_creacion, fecha_actualizacion, fecha_publicacion
```

### Tabla: `grupo_alumnos` (referencia)
```sql
id_grupo_alumno, id_alumno, id_grupo, fecha_inscripcion, estado ENUM('inscrito','retirado')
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

## 5. Modulos a Implementar en Fase 7

### 5.1 NotificacionesController
**Ubicacion:** `controllers/NotificacionesController.php`
**Tabla:** `notificaciones`

Controlador para gestionar notificaciones del sistema.

**Metodos a crear:**
1. `crear(datos)`
   - Inserta una nueva notificacion
   - Validar que id_alumno, id_calificacion, id_docente existan
   - Validar que la calificacion este en estado 'publicada' o 'editada' (no crear notificacion para borradores)
   - Retorna ['exito' => bool, 'mensaje' => string, 'id' => int|null]

2. `crear_desde_calificacion(id_calificacion)`
   - Metodo especifico para generar notificacion automatica al publicar una calificacion
   - Obtener datos de la calificacion con JOINs a alumnos, grupos, materias, docentes, usuarios
   - Asunto: "Nueva calificacion publicada: [nombre_materia] - Unidad [unidad]"
   - Mensaje: "El docente [nombre_docente] ha publicado tu calificacion para [nombre_materia] ([codigo_grupo]) en la unidad [unidad]. Calificacion obtenida: [calificacion]."
   - Tipo: 'calificacion_publicada'
   - No crear duplicados: si ya existe una notificacion para la misma calificacion con tipo 'calificacion_publicada', no crear otra
   - Retorna ['exito' => bool, 'mensaje' => string, 'id' => int|null]

3. `obtener_lista(id_alumno = null, pagina, por_pagina, filtros = [])`
   - Si se pasa id_alumno, filtrar solo sus notificaciones
   - Filtros: por tipo, por leida (true/false)
   - JOIN con alumnos, calificaciones, grupos, materias, docentes, usuarios (para resolver nombres)
   - Ordenar por fecha_creacion DESC
   - Retorna ['notificaciones' => [], 'total' => int, 'paginator' => Paginator]

4. `obtener_por_id(id_notificacion)`
   - Detalle completo con JOINs
   - Retorna array o null

5. `marcar_como_leida(id_notificacion, id_alumno = null)`
   - Actualizar leida = TRUE y fecha_lectura = NOW()
   - Si se pasa id_alumno, verificar que la notificacion pertenezca a ese alumno (seguridad)
   - Retorna ['exito' => bool, 'mensaje' => string]

6. `marcar_todas_como_leidas(id_alumno)`
   - Actualizar todas las notificaciones no leidas del alumno a leidas
   - Retorna ['exito' => bool, 'mensaje' => string, 'afectadas' => int]

7. `eliminar(id_notificacion, id_alumno = null, es_admin = false)`
   - Si no es admin y se pasa id_alumno, verificar pertenencia
   - Admin puede eliminar cualquier notificacion
   - DELETE fisico (las notificaciones no requieren soft delete)
   - Retorna ['exito' => bool, 'mensaje' => string]

8. `contar_sin_leer(id_alumno)`
   - Retorna int con el total de notificaciones no leidas del alumno

9. `obtener_estadisticas(id_alumno = null)`
   - Totales: total, leidas, sin_leer, por tipo
   - Si se pasa id_alumno, estadisticas solo de ese alumno
   - Retorna array

10. `exportar_csv(id_alumno = null, filtros = [])`
    - Exportar notificaciones filtradas a CSV

### 5.2 Integracion Automatica con Publicacion de Calificaciones
**Archivo a modificar:** `controllers/CalificacionesController.php`

**Cambios requeridos:**
1. En el metodo `publicar(id_calificacion, id_docente = null)`:
   - Reemplazar el comentario `// TODO Fase 8: Generar notificacion al publicar` (linea ~462) con la llamada real:
   ```php
   require_once __DIR__ . '/NotificacionesController.php';
   NotificacionesController::crear_desde_calificacion($id_calificacion);
   ```
   - La notificacion debe generarse DESPUES de confirmar la transaccion/actualizacion exitosa
   - No hacer que falle la publicacion si la notificacion falla (try-catch separado, solo loggear error)

2. En el metodo `actualizar(datos, id_docente, es_admin)`:
   - Si la calificacion estaba en estado 'publicada' o 'editada' y se modifica, generar una notificacion adicional de tipo 'otro' o 'calificacion_publicada' indicando que fue editada
   - Asunto: "Calificacion actualizada: [materia] - Unidad [unidad]"
   - Mensaje: "Tu calificacion para [materia] ([grupo]) en la unidad [unidad] ha sido actualizada. Nueva calificacion: [valor]."
   - Opcional pero recomendado para transparencia

### 5.3 Modulo Alumno - Consulta de Calificaciones
**Ubicacion:** `/alumno/calificaciones.php`

Vista para que el alumno consulte UNICAMENTE sus calificaciones en estado 'publicada' o 'editada'.

**Funcionalidad:**
- Sesion + rol alumno
- Obtener id_alumno desde `$_SESSION['id_usuario']`
- Obtener calificaciones del alumno logueado filtrando `estado IN ('publicada', 'editada')`
- JOIN con grupos, materias, docentes, usuarios para mostrar nombres completos
- Tabla con columnas: Materia, Grupo, Unidad, Descripcion, Calificacion, Estado, Fecha Evaluacion, Docente, Observaciones
- Filtros: por grupo (select de sus grupos inscritos), por materia, por unidad
- Buscador por materia
- Paginacion (10 registros)
- Estadisticas: total calificaciones publicadas, promedio general, mejor calificacion, grupos con calificaciones
- Boton: Exportar CSV
- Breadcrumb: Dashboard > Calificaciones
- Si no hay calificaciones publicadas, mostrar mensaje informativo amigable
- No permitir acciones de edicion/eliminacion (solo lectura para el alumno)
- Mostrar badge de estado: publicada (verde), editada (azul)
- Enlace a ver detalle de calificacion (nueva pagina `alumno/ver_calificacion.php` o modal)

**Archivos adicionales:**
- `alumno/ver_calificacion.php`
  - Detalle completo de una calificacion especifica
  - Verificar que la calificacion pertenezca al alumno logueado
  - Mostrar todos los datos: materia, grupo, unidad, calificacion, descripcion, fecha evaluacion, fecha publicacion, docente, observaciones
  - Mostrar si fue editada despues de publicada (comparar fecha_actualizacion vs fecha_publicacion)
  - Boton "Volver a Calificaciones"
  - Breadcrumb: Dashboard > Calificaciones > Detalle

- `alumno/acciones_calificaciones.php`
  - Backend para exportar CSV de calificaciones del alumno
  - Redireccion con mensaje flash

### 5.4 Modulo Alumno - Centro de Notificaciones
**Ubicacion:** `/alumno/notificaciones.php`

Vista para que el alumno gestione sus notificaciones.

**Funcionalidad:**
- Sesion + rol alumno
- Obtener id_alumno desde `$_SESSION['id_usuario']`
- Listado paginado de notificaciones del alumno logueado
- Tabla/Tarjetas con: Asunto, Mensaje (truncado), Tipo, Estado (leida/sin leer), Fecha, Acciones
- Filtros: por tipo, por estado (leida/sin leer)
- Paginacion (10 registros)
- Estadisticas: total notificaciones, sin leer, leidas
- Boton "Marcar todas como leidas" (solo si hay sin leer)
- Acciones por fila:
  - Ver detalle (modal o pagina separada)
  - Marcar como leida (solo si esta sin leer)
  - Eliminar (con confirmacion)
- Notificaciones sin leer destacadas visualmente (fondo diferente o borde izquierdo coloreado)
- Breadcrumb: Dashboard > Notificaciones
- Si no hay notificaciones, mostrar mensaje informativo

**Archivos adicionales:**
- `alumno/ver_notificacion.php`
  - Detalle completo de una notificacion
  - Al cargar, marcar automaticamente como leida si no lo estaba
  - Mostrar: Asunto, Mensaje completo, Tipo, Fecha de creacion, Fecha de lectura, Docente relacionado, Calificacion relacionada
  - Enlace a la calificacion si aplica (`calificaciones.php` con anchor o filtro)
  - Breadcrumb: Dashboard > Notificaciones > Detalle

- `alumno/acciones_notificaciones.php`
  - Backend para: marcar como leida, marcar todas como leidas, eliminar, exportar CSV
  - Redirecciones con mensajes flash
  - CSRF token obligatorio en todas las acciones POST

### 5.5 Actualizacion de Navegacion y Dashboards

**Modificar los siguientes archivos:**

1. `alumno/dashboard.php`
   - En el sidebar, cambiar el enlace `⭐ Calificaciones` de `#` a `calificaciones.php`
   - En el sidebar, cambiar el enlace `🔔 Notificaciones` de `#` a `notificaciones.php`
   - Mantener el badge de notificaciones sin leer ya funcional
   - Agregar seccion "Calificaciones Recientes" debajo de la tabla de grupos (ultimas 5 calificaciones publicadas/editadas del alumno)
   - Agregar seccion "Notificaciones Recientes" (ultimas 3 notificaciones sin leer, o las mas recientes)
   - En la tabla de grupos, agregar columna "Acciones" con enlace "Ver Calificaciones" que filtre `calificaciones.php?grupo=X`

2. `alumno/mis_grupos.php`
   - En el sidebar, cambiar enlaces de `⭐ Calificaciones` y `🔔 Notificaciones` de `#` a sus respectivas paginas
   - En la tabla de grupos, agregar boton/enlace "Ver Calificaciones" por cada fila que apunte a `calificaciones.php?grupo=X`

3. `docente/dashboard.php`
   - Opcional: Agregar widget "Actividad Reciente" con ultimas calificaciones publicadas por el docente (5 registros)
   - Esto es valor agregado, no critico

4. `admin/dashboard.php`
   - Agregar tarjeta de estadistica: "Total Notificaciones" (conteo de tabla notificaciones)
   - Agregar tarjeta de estadistica: "Calificaciones Publicadas" (conteo where estado = 'publicada')
   - Enlace rapido al modulo de Calificaciones ya deberia existir; verificar que funcione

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

### 6.2 Seguridad Base (en TODAS las vistas protegidas)
```php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}
```

Para administrador: `$_SESSION['rol'] !== 'administrador'`  
Para docente: `$_SESSION['rol'] !== 'docente'`

### 6.3 Includes Estandar
```php
require_once '../../config/conexion.php';
require_once '../../controllers/NotificacionesController.php';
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
- Gradiente principal alumno: `linear-gradient(135deg, #28a745 0%, #218838 100%)`
- Color de acento alumno: `#28a745`
- Gradiente principal docente: `linear-gradient(135deg, #17a2b8 0%, #138496 100%)`
- Gradiente principal admin: `linear-gradient(135deg, #667eea 0%, #764ba2 100%)`
- Fondo: `#f8f9fa`
- Bootstrap 5 como framework base

### 6.10 Nombres de Columnas de BD
Usar EXACTAMENTE los nombres reales de la base de datos:
- `fecha_creacion`, `fecha_actualizacion`, `fecha_publicacion`, `fecha_lectura`
- `nombre_materia`, `codigo_materia`
- `nombre_grupo`, `codigo_grupo`
- `numero_matricula`
- Estados calificacion: `borrador`, `publicada`, `editada`
- Estados notificacion: `leida` (BOOLEAN column, not estado)
- Tipos notificacion: `calificacion_publicada`, `recordatorio`, `otro`

---

## 7. Reglas de Negocio Criticas

1. **Privacidad del Alumno:** Un alumno SOLO puede ver sus propias calificaciones y notificaciones. Cada query debe incluir `id_alumno = ?` con el ID del alumno logueado.

2. **Calificaciones Visibles:** El alumno solo puede ver calificaciones con estado 'publicada' o 'editada'. Las calificaciones en 'borrador' son invisibles para el alumno.

3. **Generacion Automatica de Notificaciones:**
   - Se genera automaticamente al publicar una calificacion (estado cambia a 'publicada')
   - Se genera automaticamente al editar una calificacion ya publicada (opcional pero recomendado)
   - No se generan notificaciones para calificaciones en estado 'borrador'

4. **Sin Duplicados:** No crear mas de una notificacion de tipo 'calificacion_publicada' para la misma calificacion. Si ya existe, omitir.

5. **Marcado como Leida:**
   - Solo el alumno destinatario puede marcar sus notificaciones como leidas
   - Al abrir el detalle de una notificacion, marcarla automaticamente como leida
   - Registrar `fecha_lectura` al marcar como leida

6. **Auditoria:** Registrar en auditoria (via `registrar_auditoria()`) las operaciones de eliminacion de notificaciones (solo admin y alumno propietario).

7. **Exportacion:** El alumno puede exportar UNICAMENTE sus propias calificaciones y notificaciones a CSV.

8. **Ordenamiento:** Las notificaciones y calificaciones se ordenan por fecha descendente (mas recientes primero).

---

## 8. Flujo de Datos Esperado

```
Docente publica calificacion (Fase 6 existente)
    -> CalificacionesController::publicar() ejecuta con exito
    -> NotificacionesController::crear_desde_calificacion() se invoca automaticamente
    -> Se inserta notificacion en tabla notificaciones para el alumno
    -> Alumno recibe notificacion en su centro de notificaciones

Alumno inicia sesion
    -> Dashboard muestra conteo de notificaciones sin leer
    -> Alumno entra a Notificaciones
    -> Ve listado con notificaciones destacadas (sin leer)
    -> Abre una notificacion -> se marca como leida automaticamente
    -> Desde la notificacion puede ir a ver su calificacion

Alumno entra a Calificaciones
    -> Ve SOLO calificaciones publicadas/editadas
    -> Puede filtrar por grupo, materia, unidad
    -> Puede exportar a CSV
    -> Puede ver detalle de cada calificacion
```

---

## 9. Definicion de Terminado (Definition of Done)

- [ ] Todos los controllers nuevos pasan `php -l` sin errores
- [ ] Todas las vistas nuevas pasan `php -l` sin errores
- [ ] El archivo modificado `CalificacionesController.php` pasa `php -l`
- [ ] Un docente publica una calificacion y se genera automaticamente una notificacion para el alumno
- [ ] No se generan notificaciones duplicadas para la misma calificacion
- [ ] El alumno puede ver su listado de calificaciones publicadas (solo lectura)
- [ ] El alumno puede ver el detalle de una calificacion publicada
- [ ] El alumno puede ver su centro de notificaciones
- [ ] El alumno puede marcar una notificacion como leida
- [ ] El alumno puede marcar todas sus notificaciones como leidas
- [ ] El alumno puede eliminar una notificacion propia
- [ ] Al abrir el detalle de una notificacion, se marca automaticamente como leida
- [ ] Los menus del alumno (sidebar) enlazan correctamente a Calificaciones y Notificaciones
- [ ] El dashboard del alumno muestra calificaciones recientes y notificaciones recientes
- [ ] Los formularios incluyen proteccion CSRF
- [ ] Todas las salidas HTML estan escapadas
- [ ] Las queries de alumno filtran siempre por `id_alumno` del usuario logueado
- [ ] Se genera documentacion de Fase 7 (FASE_7_PROMPT.md, FASE_7_PROGRESO.md opcional)

---

## 10. Notas para el Agente Ejecutor

1. **Prioridad de implementacion:**
   1. NotificacionesController (todos los metodos)
   2. Modificar `CalificacionesController::publicar()` para generar notificacion
   3. `alumno/calificaciones.php` y `alumno/ver_calificacion.php`
   4. `alumno/notificaciones.php`, `alumno/ver_notificacion.php`, `alumno/acciones_notificaciones.php`
   5. Actualizacion de navegacion y dashboards

2. **Para obtener el id_alumno de un usuario logueado:**
   ```php
   $sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
   $id_alumno = ConexionBD::obtener_valor($sql, [$_SESSION['id_usuario']]);
   ```

3. **Para verificar si ya existe notificacion para una calificacion:**
   ```php
   $sql = "SELECT COUNT(*) FROM notificaciones WHERE id_calificacion = ? AND tipo = 'calificacion_publicada'";
   ```

4. **Manejo de errores en notificacion automatica:** La generacion de notificacion al publicar debe ir dentro de un try-catch separado para que NO interfiera con la publicacion de la calificacion. Si la notificacion falla, la calificacion igual debe quedar publicada.

5. **Mensajes amigables:**
   - Si no hay calificaciones publicadas: "Aun no tienes calificaciones publicadas. Tu docente las publicara pronto."
   - Si no hay notificaciones: "No tienes notificaciones. Te avisaremos cuando publiquen tus calificaciones."
   - Al marcar como leida: "Notificacion marcada como leida"
   - Al marcar todas: "Todas las notificaciones marcadas como leidas"

6. **Badge de notificaciones sin leer:** El dashboard del alumno ya tiene el conteo funcional (`$notificaciones_sin_leer`). Solo asegurar que el enlace del menu apunte a `notificaciones.php`.

7. **Colores de badges para notificaciones:**
   - Sin leer: `badge bg-danger` o fondo destacado en la fila
   - Leida: `badge bg-secondary`
   - Tipo calificacion_publicada: `badge bg-success`
   - Tipo recordatorio: `badge bg-warning text-dark`
   - Tipo otro: `badge bg-info text-dark`

8. **Exportacion CSV alumno:** El CSV debe contener solo los datos del alumno logueado. Nunca exportar datos de otros alumnos.

9. **Calificaciones del alumno - Filtro de estado:** Recordar que el alumno NO debe ver calificaciones en estado 'borrador'. El WHERE debe ser `c.estado IN ('publicada', 'editada')`.

10. **Vista de detalle de calificacion para alumno:** Mostrar un indicador visual si la calificacion fue editada despues de publicada:
    ```php
    if ($cal['fecha_actualizacion'] > $cal['fecha_publicacion']) {
        echo '<span class="badge bg-info">Editada despues de publicacion</span>';
    }
    ```

---

## 11. Estructura de Carpetas Esperada al Finalizar

```
calificaciones/
├── admin/
│   └── dashboard.php (actualizado con nuevas estadisticas)
├── docente/
│   └── dashboard.php (actualizado opcional con actividad reciente)
├── alumno/
│   ├── dashboard.php (actualizado con calificaciones recientes y enlaces)
│   ├── mis_grupos.php (actualizado con enlaces a calificaciones)
│   ├── calificaciones.php
│   ├── ver_calificacion.php
│   ├── acciones_calificaciones.php
│   ├── notificaciones.php
│   ├── ver_notificacion.php
│   └── acciones_notificaciones.php
├── controllers/
│   ├── CalificacionesController.php (modificado - publicar ahora genera notificacion)
│   └── NotificacionesController.php (nuevo)
├── docs/
│   ├── FASE_5_PROMPT.md
│   ├── FASE_6_PROMPT.md
│   └── FASE_7_PROMPT.md (este documento)
└── ... (resto de archivos existentes)
```

---

**Fin del Prompt de Fase 7**
