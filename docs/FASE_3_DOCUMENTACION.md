# FASE 3 - LOGIN Y AUTENTICACIÓN
## Sistema de Calificaciones Universitario

---

## 📋 RESUMEN EJECUTIVO

**Fase 3** implementa el sistema completo de autenticación y autorización basado en roles para el Sistema de Calificaciones Universitario.

### Objetivos Completados:
- ✅ Sistema de sesiones seguras con PHP
- ✅ Formulario de login con validación en BD
- ✅ Gestión de logout
- ✅ Dashboards específicos por rol (Admin, Docente, Alumno)
- ✅ Control de acceso basado en roles (RBAC)
- ✅ Página de acceso denegado
- ✅ Página de inicio/índice
- ✅ Componentes compartidos reutilizables

### Estado: **COMPLETADO ✅**

---

## 🏗️ ARQUITETURA Y FLUJO DE AUTENTICACIÓN

### Flujo de Entrada al Sistema:

```
┌─────────────┐
│  index.php  │  ← Punto de entrada público
└──────┬──────┘
       │
       ├─ ¿Usuario logueado? 
       │
       ├─ SÍ → dashboard.php (redirige a dashboard por rol)
       │
       └─ NO → Mostrar página principal con link a login.php
                        ↓
                ┌───────────────┐
                │   login.php   │
                └───────┬───────┘
                        │
                ├─ POST: usuario + contraseña
                │
                ├─ Validar en BD
                │
                ├─ Verificar contraseña (password_verify)
                │
                ├─ Crear sesión con rol
                │
                └─ Redirigir a dashboard.php
                        ↓
                ┌───────────────────┐
                │  dashboard.php    │ (Router)
                └───────┬───────────┘
                        │
                   Verificar rol
                        │
        ┌───────────────┼───────────────┐
        │               │               │
        ▼               ▼               ▼
    admin/        docente/        alumno/
   dashboard.php dashboard.php   dashboard.php
```

---

## 📁 ARCHIVOS CREADOS

### 1. **GESTIÓN DE SESIONES** 

#### `includes/session_handler.php` (250+ líneas)
- **Función**: Inicialización y verificación de sesiones seguras
- **Ubicación**: `/includes/session_handler.php`
- **Funciones Principales**:
  - `iniciar_sesion()` - Inicia sesión con timeout
  - `verificar_sesion()` - Verifica que usuario esté logueado
  - `verificar_rol($rol)` - Verifica que usuario tenga rol autorizado
  - `obtener_usuario_sesion()` - Obtiene datos del usuario en sesión
  - `destruir_sesion()` - Destruye sesión de forma segura

**Variables de Sesión Utilizadas**:
```php
$_SESSION['id_usuario']      // ID del usuario
$_SESSION['usuario']         // Nombre de usuario
$_SESSION['nombre']          // Nombre completo
$_SESSION['rol']             // Rol (admin, docente, alumno)
$_SESSION['email']           // Correo electrónico
$_SESSION['estado']          // Estado (activo, inactivo)
$_SESSION['ultimo_acceso']   // Timestamp del último acceso
```

---

### 2. **AUTENTICACIÓN DE USUARIOS**

#### `login.php` (300+ líneas)
- **Función**: Formulario de login y procesamiento de autenticación
- **Ubicación**: `/login.php`
- **Características**:
  - Formulario Bootstrap responsive
  - Validación en lado del cliente
  - Consulta preparada a BD
  - Verificación de contraseña con `password_verify()`
  - Mensajes de error/éxito
  - Redirección automática a dashboard

**Proceso de Login**:
```
1. Usuario ingresa credenciales (usuario + contraseña)
2. Consulta BD: SELECT * FROM usuarios WHERE usuario = ?
3. Si existe: password_verify(contraseña_ingresada, hash_bd)
4. Si válido:
   - Obtener rol y datos
   - Crear sesión
   - Redirigir a dashboard.php
5. Si inválido: Mostrar error
```

**Test de Credenciales**:
```
Usuario: admin          | Contraseña: Admin123!
Usuario: docente1       | Contraseña: Docente123!
Usuario: docente2       | Contraseña: Docente123!
Usuario: alumno1        | Contraseña: Alumno123!
Usuario: alumno2        | Contraseña: Alumno123!
Usuario: alumno3        | Contraseña: Alumno123!
Usuario: alumno4        | Contraseña: Alumno123!
```

---

#### `logout.php` (100+ líneas)
- **Función**: Termina la sesión del usuario
- **Ubicación**: `/logout.php`
- **Características**:
  - Destruye sesión completamente
  - Limpia todas variables de sesión
  - Redirige a login.php
  - Muestra mensaje de confirmación

---

### 3. **ENRUTAMIENTO Y CONTROL DE ACCESO**

#### `dashboard.php` (150+ líneas)
- **Función**: Router que redirige según rol del usuario
- **Ubicación**: `/dashboard.php`
- **Lógica**:
  ```php
  verificar_sesion();  // ¿Está logueado?
  
  $rol = $_SESSION['rol'];
  
  switch($rol) {
      case 'admin':
          header('Location: admin/dashboard.php');
          break;
      case 'docente':
          header('Location: docente/dashboard.php');
          break;
      case 'alumno':
          header('Location: alumno/dashboard.php');
          break;
      default:
          header('Location: acceso_denegado.php');
  }
  ```

---

#### `acceso_denegado.php` (120+ líneas)
- **Función**: Página de error cuando acceso es denegado
- **Ubicación**: `/acceso_denegado.php`
- **Muestra**:
  - Mensaje de error profesional
  - Razón del acceso denegado
  - Link para volver a login
  - Opción de logout

---

### 4. **DASHBOARDS POR ROL**

#### `admin/dashboard.php` (250+ líneas)
- **Función**: Panel administrativo
- **Acceso**: Solo rol `admin`
- **Componentes**:
  - Bienvenida personalizada
  - Estadísticas (usuarios, docentes, estudiantes, materias, grupos)
  - Menú de opciones:
    - Gestionar Usuarios
    - Gestionar Docentes
    - Gestionar Estudiantes
    - Gestionar Materias
    - Gestionar Grupos
    - Asignaciones de Docentes
    - Reportes Generales
    - Activar/Desactivar Usuarios
  - Botón de logout

---

#### `docente/dashboard.php` (250+ líneas)
- **Función**: Panel para docentes
- **Acceso**: Solo rol `docente`
- **Componentes**:
  - Bienvenida personalizada
  - Materias asignadas (conteo)
  - Grupos a cargo (conteo)
  - Calificaciones capturadas
  - Menú de opciones:
    - Ver Materias Asignadas
    - Ver Grupos
    - Capturar Calificaciones
    - Publicar Calificaciones
    - Ver Historial de Notificaciones
    - Consultar Historial de Publicaciones
  - Botón de logout

---

#### `alumno/dashboard.php` (250+ líneas) ✨ NUEVO
- **Función**: Panel para estudiantes
- **Acceso**: Solo rol `alumno`
- **Componentes**:
  - Bienvenida personalizada
  - Materias inscritas (conteo)
  - Grupos enrollado (conteo)
  - Calificaciones publicadas (conteo)
  - Calificaciones pendientes (conteo)
  - Notificaciones no leídas (con badge)
  - Menú de opciones:
    - Mis Materias
    - Mis Calificaciones
    - Notificaciones
    - Mi Perfil
  - Botón de logout

---

### 5. **PÁGINAS COMPARTIDAS**

#### `index.php` (150+ líneas) ✨ NUEVO
- **Función**: Página de inicio/landing page
- **Acceso**: Público
- **Características**:
  - Si usuario logueado → redirige a dashboard
  - Si no logueado → muestra página principal
  - Descripción del sistema
  - Características principales (lista con checkmarks)
  - Descripción de roles
  - Link a login
  - Información de contacto
  - Diseño responsive con Bootstrap 5

---

#### `includes/header.php` (250+ líneas) ✨ NUEVO
- **Función**: Encabezado HTML compartido para todas las páginas
- **Ubicación**: `/includes/header.php`
- **Uso**: `<?php include 'includes/header.php'; ?>`
- **Incluye**:
  - DOCTYPE y meta tags
  - Bootstrap 5 CSS
  - Font Awesome iconos
  - CSS global personalizado
  - Navbar con logo y datos del usuario
  - Breadcrumbs
  - Estilos para alerts, cards, buttons, tables, formularios
  - Validación responsive

---

#### `includes/footer.php` (150+ líneas) ✨ NUEVO
- **Función**: Pie de página compartido para todas las páginas
- **Ubicación**: `/includes/footer.php`
- **Uso**: `<?php include 'includes/footer.php'; ?>`
- **Incluye**:
  - Bootstrap 5 JS
  - JavaScript global (funciones útiles)
  - Footer con información legal
  - Links rápidos
  - Copyright
  - Funciones JavaScript:
    - `confirmar(mensaje)` - Confirmación
    - `mostrarNotificacion(titulo, msg, tipo)` - Notificaciones
    - `validarFormulario(idForm)` - Validación de formularios
    - `formatearFecha(fecha)` - Formateo de fechas
    - Inicialización de tooltips y popovers

---

## 🔒 MEDIDAS DE SEGURIDAD

### Autenticación:
1. ✅ **Prepared Statements**: Todas las consultas usan parámetros vinculados
   ```php
   $sql = "SELECT * FROM usuarios WHERE usuario = ?";
   $usuario = ConexionBD::obtener_fila($sql, array($_POST['usuario']));
   ```

2. ✅ **Password Hashing**: Contraseñas verificadas con `password_verify()`
   ```php
   password_verify($_POST['contraseña'], $usuario['contraseña'])
   ```

3. ✅ **Sesiones Seguras**: 
   - Timeout de inactividad
   - Regeneración de ID de sesión
   - Destrucción completa al logout

4. ✅ **Control de Acceso Basado en Roles (RBAC)**:
   - Verificación de rol en cada página protegida
   - Redirección a acceso denegado si rol inválido
   - Datos filtrados por rol

### Datos:
1. ✅ **Escapado HTML**: `htmlspecialchars()` en todas las salidas
2. ✅ **Validación en BD**: Preparación de datos antes de insertar
3. ✅ **Transacciones ACID**: Para operaciones críticas
4. ✅ **Registros de Auditoria**: Timestamps en todas las tablas

---

## 🧪 INSTRUCCIONES DE PRUEBA

### Prueba Rápida de Login:

1. **Iniciar XAMPP**:
   ```bash
   sudo /Applications/XAMPP/xamppfiles/bin/xampp start
   ```

2. **Acceder a Índice**:
   - URL: `http://localhost/calificaciones/index.php`

3. **Probar Login Admin**:
   - Usuario: `admin`
   - Contraseña: `Admin123!`
   - Debe redirigir a: `/admin/dashboard.php`

4. **Probar Login Docente**:
   - Usuario: `docente1`
   - Contraseña: `Docente123!`
   - Debe redirigir a: `/docente/dashboard.php`

5. **Probar Login Alumno**:
   - Usuario: `alumno1`
   - Contraseña: `Alumno123!`
   - Debe redirigir a: `/alumno/dashboard.php`

6. **Probar Logout**:
   - Hacer clic en "Cerrar Sesión" en cualquier dashboard
   - Debe redirigir a `/login.php`

---

## 📊 ESTRUCTURA DE ARCHIVOS FASE 3

```
calificaciones/
├── index.php                    ← Página de inicio
├── login.php                    ← Formulario de login
├── logout.php                   ← Cierre de sesión
├── dashboard.php                ← Router por rol
├── acceso_denegado.php          ← Página de error de acceso
│
├── admin/
│   └── dashboard.php            ← Panel administrativo
│
├── docente/
│   └── dashboard.php            ← Panel de docente
│
├── alumno/
│   └── dashboard.php            ← Panel de alumno
│
├── includes/
│   ├── session_handler.php      ← Manejo de sesiones
│   ├── header.php               ← Encabezado compartido
│   └── footer.php               ← Pie de página compartido
│
├── config/
│   └── conexion.php             ← Conexión BD (de Fase 2)
│
├── database/
│   └── sistema_calificaciones.sql   ← Schema BD (de Fase 1)
│
└── assets/
    ├── css/                     ← CSS personalizado (future)
    ├── js/                      ← JavaScript personalizado (future)
    └── img/                     ← Imágenes y logos (future)
```

---

## 🔐 VARIABLES DE SESIÓN Y DATOS

### En BD (tabla usuarios):
```php
$usuario_datos = array(
    'id_usuario' => 1,
    'usuario' => 'admin',
    'email' => 'admin@universidad.edu',
    'contraseña' => hash_bcrypt('Admin123!'),
    'rol' => 'admin',
    'nombre' => 'Administrador del Sistema',
    'estado' => 'activo',
    'created_at' => '2024-01-01 08:00:00',
    'updated_at' => '2024-01-01 08:00:00'
);
```

### En Sesión (después de login):
```php
$_SESSION = array(
    'id_usuario' => 1,
    'usuario' => 'admin',
    'nombre' => 'Administrador del Sistema',
    'email' => 'admin@universidad.edu',
    'rol' => 'admin',
    'estado' => 'activo',
    'ultimo_acceso' => 1706745600
);
```

---

## 🚀 PRÓXIMAS FASES

### Fase 4: Paneles Principales y CRUD
- Implementar módulos CRUD para:
  - Gestión de usuarios
  - Gestión de docentes
  - Gestión de estudiantes
  - Gestión de materias
  - Gestión de grupos

### Fase 5: Captura de Calificaciones
- Implementar captura de notas
- Validaciones académicas
- Guardado en borrador
- Edición de calificaciones

### Fase 6: Publicación de Calificaciones
- Sistema de publicación
- Control de cambios
- Historial de publicaciones
- Auditoría de cambios

### Fase 7: Notificaciones a Estudiantes
- Sistema de notificaciones
- Email a estudiantes
- Panel de notificaciones
- Marca como leído

### Y más...

---

## ✅ CHECKLIST DE VALIDACIÓN FASE 3

### Funcionalidad:
- [x] Login con usuario y contraseña
- [x] Verificación de credenciales en BD
- [x] Redirección según rol
- [x] Logout y destrucción de sesión
- [x] Páginas protegidas por rol
- [x] Dashboards específicos por rol
- [x] Página de inicio/índice
- [x] Página de acceso denegado

### Seguridad:
- [x] Prepared statements en todas las consultas
- [x] Password verify con hashing
- [x] Sesiones con timeout
- [x] HTML escapado en todas las salidas
- [x] RBAC implementado
- [x] Logout seguro

### UI/UX:
- [x] Bootstrap 5 responsive
- [x] Navbar con usuario y logout
- [x] Mensajes de error/éxito
- [x] Formularios validados
- [x] Estadísticas en dashboards
- [x] Componentes reutilizables (header, footer)

### Documentación:
- [x] Comentarios en código
- [x] Documentación de fase
- [x] Instrucciones de prueba
- [x] Diagrama de flujo
- [x] Credenciales de test

---

## 📞 SOPORTE Y CONTACTO

Para reportar problemas o sugerencias sobre la Fase 3:
- Contactar al administrador del sistema
- Email: admin@universidad.edu
- Teléfono: +1-234-567-8900

---

## 📝 REGISTRO DE CAMBIOS

**Versión 1.0** (2024-01-15)
- ✅ Fase 3 completada
- ✅ Sistema de autenticación implementado
- ✅ Dashboards por rol creados
- ✅ Componentes compartidos listos
- ✅ Documentación completa

---

**FIN DE LA DOCUMENTACIÓN FASE 3**
