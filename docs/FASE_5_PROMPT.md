# Prompt de Desarrollo - Fase 5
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

---

## 2. Objetivo de la Fase 5

Implementar los **modulos de operacion academica** que conectan a los actores del sistema (docentes, alumnos) con las estructuras academicas (grupos, materias). Estos modulos son el puente obligatorio antes de poder capturar calificaciones.

**Meta:** Un administrador puede asignar docentes a grupos e inscribir alumnos. Un docente puede ver sus grupos asignados. Un alumno puede ver sus grupos inscritos.

---

## 3. Estado Actual (Infraestructura Disponible)

### Archivos existentes relevantes:
```
/calificaciones
├── config/conexion.php              # Clase ConexionBD con Singleton y obtener_conexion()
├── includes/header.php              # Layout compartido (Bootstrap 5 + Font Awesome)
├── includes/footer.php              # Layout compartido
├── includes/helpers.php             # escapar(), formatear_fecha(), tiempo_transcurrido(), campo_csrf(), verificar_csrf_token(), registrar_auditoria(), mensajes_flash(), mostrar_mensaje_flash()
├── includes/validadores.php         # es_vacio(), es_email_valido(), email_es_unico(), usuario_es_unico(), contraseña_es_fuerte(), es_longitud_valida(), etc.
├── includes/pagination.php          # Clase Paginator
├── controllers/
│   ├── UsuariosController.php
│   ├── MateriasController.php      # Usa columnas reales: nombre_materia, codigo_materia
│   ├── GruposController.php        # Usa columnas reales: nombre_grupo, codigo_grupo
│   ├── DocentesController.php      # Transacciones PDO para usuarios + docentes
│   └── EstudiantesController.php   # Transacciones PDO para usuarios + alumnos
├── admin/
│   ├── dashboard.php               # Menu lateral con enlaces a todos los modulos admin
│   ├── usuarios/                   # CRUD completo funcional
│   ├── materias/                   # CRUD completo funcional
│   ├── grupos/                     # CRUD completo funcional (incluye alumnos.php)
│   ├── docentes/                   # CRUD completo funcional (incluye asignaciones.php)
│   └── estudiantes/                # CRUD completo funcional (incluye inscripciones.php y calificaciones.php)
├── docente/dashboard.php           # Dashboard basico con estadisticas placeholder
├── alumno/dashboard.php            # Dashboard basico con estadisticas placeholder
└── database/sistema_calificaciones.sql
```

### Conexiones a la BD:
- Host: localhost via TCP (puerto 3306)
- Usuario: root (sin contraseña)
- Base de datos: sistema_calificaciones
- Charset: utf8mb4

---

## 4. Estructura Real de la Base de Datos (Tablas Relevantes)

### Tabla: `asignaciones_docente`
```sql
CREATE TABLE asignaciones_docente (
    id_asignacion INT PRIMARY KEY AUTO_INCREMENT,
    id_docente INT NOT NULL,
    id_materia INT NOT NULL,
    id_grupo INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    estado ENUM('activa','inactiva') NOT NULL DEFAULT 'activa',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON DELETE CASCADE,
    FOREIGN KEY (id_materia) REFERENCES materias(id_materia) ON DELETE CASCADE,
    FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo) ON DELETE CASCADE,
    UNIQUE KEY unique_asignacion (id_docente, id_materia, id_grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Tabla: `grupo_alumnos`
```sql
CREATE TABLE grupo_alumnos (
    id_grupo_alumno INT PRIMARY KEY AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_grupo INT NOT NULL,
    fecha_inscripcion DATE DEFAULT CURRENT_DATE,
    estado ENUM('inscrito','retirado') NOT NULL DEFAULT 'inscrito',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_alumno) REFERENCES alumnos(id_alumno) ON DELETE CASCADE,
    FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo) ON DELETE CASCADE,
    UNIQUE KEY unique_grupo_alumno (id_alumno, id_grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Tabla: `docentes` (referencia)
```sql
id_docente, id_usuario, numero_empleado, departamento, especialidad, telefono, fecha_contratacion, fecha_creacion, fecha_actualizacion
```

### Tabla: `alumnos` (referencia)
```sql
id_alumno, id_usuario, numero_matricula, carrera, semestre, telefono, fecha_ingreso, fecha_creacion, fecha_actualizacion
```

### Tabla: `grupos` (referencia)
```sql
id_grupo, id_materia, codigo_grupo, nombre_grupo, semestre, horario, aula, capacidad, estado, fecha_creacion, fecha_actualizacion
```

### Tabla: `materias` (referencia)
```sql
id_materia, nombre_materia, codigo_materia, descripcion, creditos, semestre, estado, fecha_creacion, fecha_actualizacion
```

### Tabla: `usuarios` (referencia)
```sql
id_usuario, nombre, apellido, email, usuario, password, rol ENUM('administrador','docente','alumno'), estado ENUM('activo','inactivo'), fecha_creacion, fecha_actualizacion
```

---

## 5. Modulos a Implementar en Fase 5

### 5.1 CRUD de Asignaciones Docente (Admin)
**Ubicacion:** `/admin/asignaciones/`
**Tabla:** `asignaciones_docente`

Permite al administrador asignar docentes a combinaciones especificas de materia + grupo.

**Archivos a crear:**
1. `controllers/AsignacionesController.php`
   - `obtener_lista(pagina, por_pagina, filtros)` - JOIN con docentes, materias, grupos, usuarios
   - `obtener_por_id(id_asignacion)`
   - `crear(datos)` - Validar unique_asignacion, verificar que docente/materia/grupo existan y esten activos
   - `actualizar(id_asignacion, datos)`
   - `cambiar_estado(id_asignacion, estado)`
   - `eliminar(id_asignacion)` - Delete fisico o cambiar a 'inactiva' (decidir segun contexto del proyecto; usar inactiva para consistencia)
   - `obtener_estadisticas()` - Total asignaciones, activas, por docente, por materia
   - `obtener_docentes_disponibles()` - Lista de docentes activos (para select)
   - `obtener_materias_disponibles()` - Lista de materias activas (para select)
   - `obtener_grupos_disponibles(id_materia = null)` - Lista de grupos activos, filtrable por materia
   - `exportar_csv(filtros)`

2. `admin/asignaciones/lista.php`
   - Sesion + rol administrador
   - Tabla con columnas: Docente (nombre completo), Materia, Grupo (codigo + nombre), Fecha Inicio, Fecha Fin, Estado
   - Filtros: por docente, por materia, por grupo, por estado
   - Buscador por nombre de docente
   - Paginacion (10 registros)
   - Estadisticas: total asignaciones, activas, inactivas
   - Botones: Nueva Asignacion, Exportar CSV
   - Acciones por fila: Ver, Editar, Cambiar Estado, Eliminar
   - Mensajes flash
   - Breadcrumb: Dashboard > Asignaciones

3. `admin/asignaciones/crear.php`
   - Formulario con selects dependientes:
     - Select Docente (cargar desde DocentesController o query directa, solo activos)
     - Select Materia (cargar desde MateriasController, solo activas)
     - Select Grupo (filtrar por materia seleccionada via AJAX o recarga, solo activos)
     - Fecha Inicio (input date, requerido)
     - Fecha Fin (input date, opcional)
     - Estado (default: activa)
   - Validacion servidor-side
   - CSRF token
   - Panel informativo con requisitos
   - Al crear, verificar que no exista la combinacion (id_docente, id_materia, id_grupo) duplicada activa

4. `admin/asignaciones/editar.php`
   - Formulario similar a crear pero precargado
   - No permitir cambiar la combinacion docente+materia+grupo a una que ya exista
   - Tabs: Datos de Asignacion, Informacion
   - Validaciones

5. `admin/asignaciones/ver.php`
   - Detalles completos de la asignacion con nombres resueltos (JOINs)
   - Panel lateral con acciones rapidas: Editar, Cambiar Estado, Eliminar
   - Mostrar tiempo transcurrido desde creacion

6. `admin/asignaciones/acciones.php`
   - Backend para eliminar, cambiar estado, exportar CSV
   - Redirecciones con mensajes flash

### 5.2 CRUD de Inscripciones de Alumnos (Admin)
**Ubicacion:** `/admin/inscripciones/`
**Tabla:** `grupo_alumnos`

Permite al administrador inscribir y retirar alumnos de grupos.

**Archivos a crear:**
1. `controllers/InscripcionesController.php`
   - `obtener_lista(pagina, por_pagina, filtros)` - JOIN con alumnos, grupos, materias, usuarios
   - `obtener_por_id(id_grupo_alumno)`
   - `crear(datos)` - Validar unique_grupo_alumno, verificar capacidad del grupo
   - `actualizar(id_grupo_alumno, datos)` - Principalmente cambio de estado (inscrito/retirado) y fecha
   - `cambiar_estado(id_grupo_alumno, estado)`
   - `eliminar(id_grupo_alumno)`
   - `obtener_estadisticas()` - Total inscripciones, inscritos, retirados, grupos con cupo
   - `obtener_alumnos_disponibles()` - Alumnos activos no inscritos en el grupo seleccionado
   - `obtener_grupos_disponibles()` - Grupos activos
   - `verificar_capacidad(id_grupo)` - Contar inscritos vs capacidad del grupo
   - `exportar_csv(filtros)`

2. `admin/inscripciones/lista.php`
   - Sesion + rol administrador
   - Tabla con: Alumno (nombre + matricula), Grupo (codigo + nombre), Materia, Fecha Inscripcion, Estado
   - Filtros: por alumno, por grupo, por materia, por estado
   - Paginacion (10 registros)
   - Estadisticas: total, inscritos, retirados, grupos llenos
   - Botones: Nueva Inscripcion, Exportar CSV
   - Acciones: Ver, Editar (cambiar estado), Eliminar

3. `admin/inscripciones/crear.php`
   - Select Alumno (solo activos, mostrar nombre + numero_matricula)
   - Select Grupo (solo activos, mostrar codigo_grupo + nombre_grupo + materia)
   - Fecha Inscripcion (default: hoy)
   - Estado (default: inscrito)
   - Validar capacidad del grupo antes de inscribir
   - Validar que el alumno no este ya inscrito en ese grupo
   - CSRF token

4. `admin/inscripciones/editar.php`
   - Permite cambiar estado (inscrito / retirado)
   - Cambiar fecha de inscripcion
   - No permitir cambiar alumno ni grupo (eso seria eliminar y crear nueva)
   - Validaciones

5. `admin/inscripciones/ver.php`
   - Detalles completos con nombres resueltos
   - Panel lateral con acciones
   - Mostrar si el grupo esta lleno o tiene cupo

6. `admin/inscripciones/acciones.php`
   - Backend para operaciones
   - Redirecciones con mensajes flash

### 5.3 Dashboard Docente Funcional
**Ubicacion:** `/docente/dashboard.php` (modificar existente)

Reemplazar el dashboard placeholder por uno funcional que muestre:
- Estadisticas reales: total de grupos asignados, total de alumnos en sus grupos, total de calificaciones capturadas (si aplica)
- Tabla de "Mis Grupos Asignados":
  - Materia, Grupo, Horario, Aula, Alumnos inscritos (conteo), Estado
  - Cada fila con enlace a ver detalle del grupo (nueva pagina o seccion)
- Menu de navegacion docente funcional
- Bienvenida con nombre del docente

**Archivos a crear/modificar:**
1. Modificar `docente/dashboard.php`
   - Obtener datos reales del docente logueado (`$_SESSION['id_usuario']` -> buscar id_docente en tabla docentes)
   - Consultar asignaciones del docente con JOIN a materias y grupos
   - Contar alumnos por grupo
   - Mostrar tabla de grupos asignados
   - Navbar con nombre y cerrar sesion

2. Crear `docente/mis_grupos.php` (opcional, si el dashboard se mantiene como landing)
   - Lista detallada de grupos asignados al docente logueado
   - Paginacion si son muchos
   - Acceso a lista de alumnos por grupo

3. Crear `docente/alumnos_grupo.php` (opcional)
   - Ver alumnos inscritos en un grupo especifico asignado al docente
   - Validar que el grupo realmente pertenezca al docente logueado
   - Preparar estructura para futura captura de calificaciones (Fase 6)

### 5.4 Dashboard Alumno Funcional
**Ubicacion:** `/alumno/dashboard.php` (modificar existente)

Reemplazar el dashboard placeholder por uno funcional que muestre:
- Estadisticas reales: total de grupos inscritos, calificaciones publicadas (si existen), notificaciones sin leer (si existen)
- Tabla de "Mis Grupos":
  - Materia, Grupo, Docente, Horario, Aula, Fecha Inscripcion, Estado
- Menu de navegacion alumno funcional

**Archivos a crear/modificar:**
1. Modificar `alumno/dashboard.php`
   - Obtener datos reales del alumno logueado
   - Consultar inscripciones con JOIN a grupos, materias, docentes y usuarios
   - Mostrar tabla de grupos inscritos
   - Navbar funcional

2. Crear `alumno/mis_grupos.php` (opcional)
   - Vista detallada si el dashboard es solo landing

### 5.5 Actualizacion de Navegacion

**Modificar los siguientes archivos para enlazar los nuevos modulos:**

1. `admin/dashboard.php`
   - Agregar enlace "Asignaciones Docente" que apunte a `asignaciones/lista.php`
   - Agregar enlace "Inscripciones" que apunte a `inscripciones/lista.php`

2. `includes/header.php` o `admin/dashboard.php` sidebar
   - Asegurar que todos los enlaces del menu admin apunten correctamente a los modulos existentes y nuevos

3. `docente/dashboard.php`
   - Menu lateral con: Mis Grupos, Calificaciones (placeholder para Fase 6), Perfil, Cerrar Sesion

4. `alumno/dashboard.php`
   - Menu lateral con: Mis Grupos, Calificaciones (placeholder para Fase 7), Notificaciones (placeholder para Fase 8), Perfil, Cerrar Sesion

---

## 6. Patrones y Estandares de Codigo (OBLIGATORIOS)

Todos los archivos deben seguir EXACTAMENTE los patrones establecidos en Fase 4:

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
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'administrador') {
    header('Location: ../../login.php?error=acceso_denegado');
    exit();
}
```

Para docente: `$_SESSION['rol'] !== 'docente'`  
Para alumno: `$_SESSION['rol'] !== 'alumno'`

### 6.3 Includes Estandar
```php
require_once '../../config/conexion.php';
require_once '../../controllers/NombreController.php';
require_once '../../includes/helpers.php';
require_once '../../includes/validadores.php';
require_once '../../includes/pagination.php';
```

### 6.4 Conexion a BD
```php
$conexion = ConexionBD::obtener_conexion();  // Devuelve instancia PDO
```
O usar metodos estaticos del controller con prepared statements.

### 6.5 Salida HTML
```php
echo escapar($variable);  // Wrapper de htmlspecialchars()
// O directamente:
echo htmlspecialchars($variable, ENT_QUOTES, 'UTF-8');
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
- Gradiente principal: `linear-gradient(135deg, #667eea 0%, #764ba2 100%)`
- Color de acento: `#667eea`
- Fondo: `#f8f9fa`
- Bootstrap 5 como framework base

### 6.10 Nombres de Columnas de BD
Usar EXACTAMENTE los nombres reales de la base de datos:
- `fecha_creacion`, `fecha_actualizacion` (NO created_at/updated_at)
- `nombre_materia`, `codigo_materia` (NO nombre/codigo para materias)
- `nombre_grupo`, `codigo_grupo` (NO nombre/codigo para grupos)
- `numero_matricula` (NO matricula)
- `numero_empleado`
- Estados validos: `activo`/`inactivo` (usuarios), `activa`/`inactiva` (materias, asignaciones), `activo`/`inactivo` (grupos), `inscrito`/`retirado` (inscripciones)

---

## 7. Reglas de Negocio Criticas

1. **Unicidad de Asignacion:** No puede existir una asignacion duplicada (id_docente, id_materia, id_grupo) con estado 'activa'.

2. **Entidades Activas:** Solo se pueden crear asignaciones con docentes, materias y grupos que tengan estado activo. Los joins deben filtrar esto.

3. **Capacidad de Grupo:** Al inscribir un alumno, verificar que `COUNT(inscritos activos en el grupo) < grupos.capacidad`.

4. **Unicidad de Inscripcion:** Un alumno no puede estar inscrito dos veces en el mismo grupo. La combinacion (id_alumno, id_grupo) debe ser unica.

5. **Rol Correcto:** Solo usuarios con rol 'docente' pueden aparecer en asignaciones. Solo usuarios con rol 'alumno' pueden aparecer en inscripciones.

6. **Auditoria:** Registrar en auditoria (via `registrar_auditoria()`) todas las operaciones de creacion, actualizacion y eliminacion de asignaciones e inscripciones.

7. **Soft Delete:** Para asignaciones e inscripciones, usar cambio de estado a 'inactiva'/'retirado' en lugar de DELETE fisico, salvo que el usuario/admin lo solicite explicitamente.

---

## 8. Flujo de Datos Esperado

```
Admin crea Asignacion Docente
    -> Docente X + Materia Y + Grupo Z
    -> Docente X ve el grupo en su dashboard

Admin crea Inscripcion
    -> Alumno A + Grupo Z
    -> Alumno A ve el grupo en su dashboard
    -> Docente X ve a Alumno A en la lista de su grupo

(Preparacion para Fase 6: Captura de Calificaciones)
```

---

## 9. Definicion de Terminado (Definition of Done)

- [ ] Todos los controllers nuevos pasan `php -l` sin errores
- [ ] Todas las vistas nuevas pasan `php -l` sin errores
- [ ] Los controllers existentes modificados siguen funcionando
- [ ] El menu de admin/dashboard.php enlaza correctamente a Asignaciones e Inscripciones
- [ ] Un administrador puede crear, editar, ver y eliminar asignaciones docente
- [ ] Un administrador puede crear, editar, ver y eliminar inscripciones de alumnos
- [ ] Un docente logueado ve sus grupos asignados en su dashboard
- [ ] Un alumno logueado ve sus grupos inscritos en su dashboard
- [ ] Las validaciones de negocio funcionan (unicidad, capacidad, entidades activas)
- [ ] Las queries devuelven datos correctos al consultar la BD real
- [ ] Los formularios incluyen proteccion CSRF
- [ ] Todas las salidas HTML estan escapadas
- [ ] Se genera documentacion de Fase 5 (FASE_5.md, FASE_5_PROGRESO.md)

---

## 10. Notas para el Agente Ejecutor

1. **Prioridad de implementacion:**
   1. AsignacionesController + vistas (prioridad mas alta)
   2. InscripcionesController + vistas
   3. Dashboard Docente funcional
   4. Dashboard Alumno funcional
   5. Actualizacion de menus y documentacion

2. **Para obtener el id_docente de un usuario logueado:**
   ```php
   $sql = "SELECT id_docente FROM docentes WHERE id_usuario = ?";
   $id_docente = ConexionBD::obtener_valor($sql, [$_SESSION['id_usuario']]);
   ```

3. **Para obtener el id_alumno de un usuario logueado:**
   ```php
   $sql = "SELECT id_alumno FROM alumnos WHERE id_usuario = ?";
   $id_alumno = ConexionBD::obtener_valor($sql, [$_SESSION['id_usuario']]);
   ```

4. **Para contar alumnos inscritos en un grupo:**
   ```php
   $sql = "SELECT COUNT(*) FROM grupo_alumnos WHERE id_grupo = ? AND estado = 'inscrito'";
   ```

5. **Selects dependientes (Materia -> Grupo):** Puedes implementar via recarga de pagina con parametro GET, o via peticion AJAX simple con fetch/JavaScript. La recarga de pagina es acceptable y mas simple.

6. **Si la capacidad del grupo es NULL o 0:** Tomar como capacidad ilimitada o usar el default (30).

7. **Mensajes de error amigables:** Si un alumno ya esta inscrito, mostrar "Este alumno ya esta inscrito en este grupo". Si el grupo esta lleno, mostrar "El grupo ha alcanzado su capacidad maxima de X alumnos".

---

## 11. Estructura de Carpetas Esperada al Finalizar

```
calificaciones/
├── admin/
│   ├── asignaciones/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   └── acciones.php
│   ├── inscripciones/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   └── acciones.php
│   └── dashboard.php (actualizado)
├── docente/
│   ├── dashboard.php (actualizado)
│   ├── mis_grupos.php (opcional)
│   └── alumnos_grupo.php (opcional)
├── alumno/
│   ├── dashboard.php (actualizado)
│   └── mis_grupos.php (opcional)
├── controllers/
│   ├── AsignacionesController.php
│   └── InscripcionesController.php
├── docs/
│   └── FASE_5_PROMPT.md (este documento)
└── ... (resto de archivos existentes)
```

---

**Fin del Prompt de Fase 5**
