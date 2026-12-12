# FASE 3 - INICIO RÁPIDO
## Sistema de Calificaciones - Login y Autenticación

---

## ⚡ INICIO RÁPIDO (5 MINUTOS)

### 1️⃣ INICIAR XAMPP
```bash
sudo /Applications/XAMPP/xamppfiles/bin/xampp start
```

### 2️⃣ IMPORTAR BASE DE DATOS
1. Abrir phpMyAdmin: `http://localhost/phpmyadmin`
2. Crear BD: `sistema_calificaciones`
3. Importar: `/database/sistema_calificaciones.sql`
4. ✅ Base de datos lista

### 3️⃣ ACCEDER AL SISTEMA
**URL**: `http://localhost/calificaciones/index.php`

### 4️⃣ PROBAR LOGIN

#### 👨‍💼 Admin
```
Usuario: admin
Contraseña: Admin123!
Destino: Admin Dashboard
```

#### 👨‍🏫 Docente
```
Usuario: docente1
Contraseña: Docente123!
Destino: Teacher Dashboard
```

#### 👨‍🎓 Estudiante
```
Usuario: alumno1
Contraseña: Alumno123!
Destino: Student Dashboard
```

---

## 📁 ARCHIVOS PRINCIPALES

| Archivo | Descripción | Acceso |
|---------|-------------|--------|
| `index.php` | Página de inicio | Público |
| `login.php` | Formulario de login | Público |
| `logout.php` | Cierre de sesión | Logueado |
| `dashboard.php` | Router por rol | Logueado |
| `acceso_denegado.php` | Error de acceso | Logueado |
| `admin/dashboard.php` | Panel admin | Admin |
| `docente/dashboard.php` | Panel docente | Docente |
| `alumno/dashboard.php` | Panel alumno | Alumno |
| `includes/session_handler.php` | Manejo de sesiones | Sistema |
| `includes/header.php` | Encabezado compartido | Sistema |
| `includes/footer.php` | Pie de página compartido | Sistema |

---

## 🔍 PRUEBAS MANUALES

### Test 1: Página de Inicio
- [ ] Acceder a `http://localhost/calificaciones/index.php`
- [ ] Ver descripción del sistema
- [ ] Ver botón "Iniciar Sesión"
- [ ] Clic en "Iniciar Sesión" → va a `login.php`

### Test 2: Login Exitoso (Admin)
- [ ] Acceder a `http://localhost/calificaciones/login.php`
- [ ] Ingresar: Usuario `admin`, Contraseña `Admin123!`
- [ ] Clic en "Iniciar Sesión"
- [ ] ✅ Redirige a `/admin/dashboard.php`
- [ ] Ver datos del admin en navbar

### Test 3: Login Exitoso (Docente)
- [ ] Acceder a `http://localhost/calificaciones/login.php`
- [ ] Ingresar: Usuario `docente1`, Contraseña `Docente123!`
- [ ] Clic en "Iniciar Sesión"
- [ ] ✅ Redirige a `/docente/dashboard.php`
- [ ] Ver estadísticas de docente

### Test 4: Login Exitoso (Alumno)
- [ ] Acceder a `http://localhost/calificaciones/login.php`
- [ ] Ingresar: Usuario `alumno1`, Contraseña `Alumno123!`
- [ ] Clic en "Iniciar Sesión"
- [ ] ✅ Redirige a `/alumno/dashboard.php`
- [ ] Ver calificaciones y notificaciones

### Test 5: Login Fallido (Credenciales Incorrectas)
- [ ] Acceder a `http://localhost/calificaciones/login.php`
- [ ] Ingresar: Usuario `admin`, Contraseña `incorrecta`
- [ ] Clic en "Iniciar Sesión"
- [ ] ✅ Mostrar error: "Usuario o contraseña incorrectos"

### Test 6: Login Fallido (Usuario No Existe)
- [ ] Acceder a `http://localhost/calificaciones/login.php`
- [ ] Ingresar: Usuario `noexiste`, Contraseña `Admin123!`
- [ ] Clic en "Iniciar Sesión"
- [ ] ✅ Mostrar error

### Test 7: Logout
- [ ] Estar logueado en cualquier dashboard
- [ ] Clic en "Cerrar Sesión"
- [ ] ✅ Redirige a `/login.php`
- [ ] Intentar acceder a dashboard sin login → redirige a login

### Test 8: Acceso No Autorizado
- [ ] Logueado como docente
- [ ] Intentar acceder a `/admin/dashboard.php` directamente
- [ ] ✅ Redirige a `acceso_denegado.php`

### Test 9: Acceso sin Sesión
- [ ] Salir del navegador/limpiar cookies
- [ ] Intentar acceder a `/admin/dashboard.php` directamente
- [ ] ✅ Redirige a `login.php`

### Test 10: Router de Dashboard
- [ ] Logueado como admin
- [ ] Acceder a `/dashboard.php`
- [ ] ✅ Redirige automáticamente a `/admin/dashboard.php`

---

## 🎨 CREDENCIALES DE PRUEBA

### Usuarios Disponibles:

```
═══════════════════════════════════════════════════════════
ROL: ADMINISTRADOR
═══════════════════════════════════════════════════════════
Usuario: admin
Contraseña: Admin123!
Email: admin@universidad.edu
Nombre: Administrador del Sistema

═══════════════════════════════════════════════════════════
ROL: DOCENTE (Profesor 1)
═══════════════════════════════════════════════════════════
Usuario: docente1
Contraseña: Docente123!
Email: docente1@universidad.edu
Nombre: Juan García López

═══════════════════════════════════════════════════════════
ROL: DOCENTE (Profesor 2)
═══════════════════════════════════════════════════════════
Usuario: docente2
Contraseña: Docente123!
Email: docente2@universidad.edu
Nombre: María Rodríguez Martínez

═══════════════════════════════════════════════════════════
ROL: ALUMNO (Estudiante 1)
═══════════════════════════════════════════════════════════
Usuario: alumno1
Contraseña: Alumno123!
Email: alumno1@universidad.edu
Nombre: Carlos Pérez Sánchez

═══════════════════════════════════════════════════════════
ROL: ALUMNO (Estudiante 2)
═══════════════════════════════════════════════════════════
Usuario: alumno2
Contraseña: Alumno123!
Email: alumno2@universidad.edu
Nombre: Laura Martínez González

═══════════════════════════════════════════════════════════
ROL: ALUMNO (Estudiante 3)
═══════════════════════════════════════════════════════════
Usuario: alumno3
Contraseña: Alumno123!
Email: alumno3@universidad.edu
Nombre: Roberto López Fernández

═══════════════════════════════════════════════════════════
ROL: ALUMNO (Estudiante 4)
═══════════════════════════════════════════════════════════
Usuario: alumno4
Contraseña: Alumno123!
Email: alumno4@universidad.edu
Nombre: Ana Torres Ruiz
```

---

## 🛠️ SOLUCIÓN DE PROBLEMAS

### Problema: "Conexión rechazada"
**Solución**: Verificar que XAMPP esté iniciado
```bash
sudo /Applications/XAMPP/xamppfiles/bin/xampp status
```

### Problema: "Base de datos no encontrada"
**Solución**: Importar la BD
1. Abrir phpMyAdmin: `http://localhost/phpmyadmin`
2. Crear BD: `sistema_calificaciones`
3. Importar archivo SQL

### Problema: "Error 404 - Página no encontrada"
**Solución**: Verificar rutas
- Carpeta debe estar en: `/Applications/XAMPP/xamppfiles/htdocs/calificaciones/`
- URL debe ser: `http://localhost/calificaciones/`

### Problema: Login no funciona después de cambiar contraseña
**Solución**: Asegurarse de usar `password_hash()` al guardar
```php
$contraseña_hash = password_hash('nuevaContraseña123!', PASSWORD_DEFAULT);
```

### Problema: Sesión se cierra inesperadamente
**Solución**: Verificar timeout de sesión en `session_handler.php`
```php
ini_set('session.gc_maxlifetime', 3600); // 1 hora
session_set_cookie_params(3600);
```

---

## 📊 FLUJO DE LA APLICACIÓN

```
START
  │
  ├─→ ¿Usuario logueado?
  │    │
  │    ├─ SÍ → Redirigir a dashboard.php
  │    │          │
  │    │          ├─ ¿Rol = admin? → /admin/dashboard.php
  │    │          ├─ ¿Rol = docente? → /docente/dashboard.php
  │    │          └─ ¿Rol = alumno? → /alumno/dashboard.php
  │    │
  │    └─ NO → Mostrar index.php
  │           │
  │           └─ ¿Clic en "Iniciar Sesión"?
  │               │
  │               └─ Ir a login.php
  │                   │
  │                   ├─ POST credenciales
  │                   │
  │                   ├─ ¿Credenciales válidas?
  │                   │
  │                   ├─ SÍ → Crear sesión → Redirigir a dashboard
  │                   │
  │                   └─ NO → Mostrar error
  │
  ├─→ En Dashboard
  │    │
  │    ├─ ¿Clic en "Cerrar Sesión"?
  │    │    │
  │    │    └─ Ir a logout.php
  │    │        │
  │    │        ├─ Destruir sesión
  │    │        │
  │    │        └─ Redirigir a login.php
  │    │
  │    └─ ¿Cambiar rol sin logout?
  │         │
  │         └─ Redirigir a acceso_denegado.php
  │
  └─ END
```

---

## 💡 TIPS Y MEJORES PRÁCTICAS

### ✅ Buenas Prácticas Implementadas:
1. **Prepared Statements**: Protección contra SQL injection
2. **Password Hashing**: Contraseñas seguras con bcrypt
3. **Sesiones Seguras**: Timeout y regeneración de ID
4. **RBAC**: Control de acceso basado en roles
5. **Componentes Reutilizables**: Header y footer compartidos
6. **Bootstrap 5**: Diseño responsive y profesional
7. **Validación en BD**: Datos verificados antes de procesar
8. **Error Handling**: Mensajes de error claros al usuario

### 📋 Checklist Antes de Producción:
- [ ] Cambiar contraseñas de test
- [ ] Configurar HTTPS en servidor
- [ ] Establecer timeout de sesión apropiaddo
- [ ] Revisar logs de errores
- [ ] Hacer backup de BD
- [ ] Pruebas de carga
- [ ] Auditoria de seguridad
- [ ] Documentación completa para usuarios

---

## 📚 RECURSOS

- **Bootstrap 5 Docs**: https://getbootstrap.com/docs/5.0/
- **PHP Sessions**: https://www.php.net/manual/es/book.session.php
- **PDO Security**: https://www.php.net/manual/es/pdo.prepared-statements.php
- **Password Hashing**: https://www.php.net/manual/es/function.password-verify.php

---

## ✨ PRÓXIMOS PASOS

Fase 3 está **COMPLETADA** ✅

### Próxima: Fase 4 - Paneles Principales y CRUD
Se implementarán módulos para:
- Gestión de usuarios
- Gestión de materias
- Gestión de grupos
- Operaciones CRUD completas

---

**FIN DEL INICIO RÁPIDO**
