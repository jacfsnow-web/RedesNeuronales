# FASE 3 - GUÍA DE TESTING
## Sistema de Calificaciones Universitario - Pruebas de Autenticación

---

## 🧪 PLAN DE PRUEBAS COMPLETO

### Cobertura:
- **Funcionalidad**: 10 casos de prueba
- **Seguridad**: 8 casos de prueba
- **UI/UX**: 6 casos de prueba
- **Performance**: 4 casos de prueba
- **Compatibilidad**: 3 casos de prueba
- **Total**: 31 casos de prueba

**Tiempo estimado**: 30-45 minutos

---

## ✅ PRUEBAS DE FUNCIONALIDAD

### FT-001: Acceso a Página de Inicio
**Precondición**: Ninguna (página pública)
**Pasos**:
1. Abrir navegador
2. Ir a: `http://localhost/calificaciones/index.php`
3. Esperar que cargue

**Resultado Esperado**:
- ✅ Página carga en < 2 segundos
- ✅ Se muestra título "Sistema de Calificaciones Universitario"
- ✅ Se muestran características principales
- ✅ Se muestra botón "Iniciar Sesión"
- ✅ Se muestran 3 roles (Admin, Docente, Alumno)

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-002: Botón de Login Redirige Correctamente
**Precondición**: Estar en index.php
**Pasos**:
1. Hacer clic en botón "Iniciar Sesión"
2. Observar URL

**Resultado Esperado**:
- ✅ Redirige a: `/login.php`
- ✅ URL muestra: `http://localhost/calificaciones/login.php`

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-003: Formulario de Login se Carga
**Precondición**: Ninguna
**Pasos**:
1. Ir a: `http://localhost/calificaciones/login.php`
2. Esperar carga

**Resultado Esperado**:
- ✅ Formulario visible
- ✅ Campo "Usuario" presente
- ✅ Campo "Contraseña" presente
- ✅ Botón "Iniciar Sesión" presente
- ✅ Bootstrap 5 estilos aplicados

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-004: Login Exitoso - Admin
**Precondición**: Estar en login.php
**Pasos**:
1. Ingresar Usuario: `admin`
2. Ingresar Contraseña: `Admin123!`
3. Hacer clic en "Iniciar Sesión"
4. Esperar redirección

**Resultado Esperado**:
- ✅ Redirección automática a: `/admin/dashboard.php`
- ✅ URL: `http://localhost/calificaciones/admin/dashboard.php`
- ✅ Navbar muestra: "Administrador del Sistema"
- ✅ Dashboad muestra estadísticas

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-005: Login Exitoso - Docente
**Precondición**: Logout o nueva sesión
**Pasos**:
1. Ir a: `/login.php`
2. Ingresar Usuario: `docente1`
3. Ingresar Contraseña: `Docente123!`
4. Hacer clic en "Iniciar Sesión"

**Resultado Esperado**:
- ✅ Redirección a: `/docente/dashboard.php`
- ✅ Navbar muestra: "Juan García López" o nombre del docente
- ✅ Ver estadísticas de docente
- ✅ Menú de docente visible

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-006: Login Exitoso - Alumno
**Precondición**: Logout o nueva sesión
**Pasos**:
1. Ir a: `/login.php`
2. Ingresar Usuario: `alumno1`
3. Ingresar Contraseña: `Alumno123!`
4. Hacer clic en "Iniciar Sesión"

**Resultado Esperado**:
- ✅ Redirección a: `/alumno/dashboard.php`
- ✅ Navbar muestra: "Carlos Pérez Sánchez" o nombre del alumno
- ✅ Ver calificaciones y notificaciones
- ✅ Menú de alumno visible

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-007: Login Fallido - Contraseña Incorrecta
**Precondición**: Estar en login.php
**Pasos**:
1. Ingresar Usuario: `admin`
2. Ingresar Contraseña: `incorrecta`
3. Hacer clic en "Iniciar Sesión"

**Resultado Esperado**:
- ✅ NO redirige
- ✅ Se mantiene en login.php
- ✅ Se muestra mensaje de error en rojo
- ✅ Mensaje dice: "Usuario o contraseña incorrectos"

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-008: Login Fallido - Usuario No Existe
**Precondición**: Estar en login.php
**Pasos**:
1. Ingresar Usuario: `noexiste`
2. Ingresar Contraseña: `Admin123!`
3. Hacer clic en "Iniciar Sesión"

**Resultado Esperado**:
- ✅ NO redirige
- ✅ Se mantiene en login.php
- ✅ Se muestra error
- ✅ Mensaje es claro

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-009: Logout Funciona
**Precondición**: Estar logueado
**Pasos**:
1. Estar en cualquier dashboard
2. Hacer clic en "Cerrar Sesión"

**Resultado Esperado**:
- ✅ Redirige a: `/login.php`
- ✅ URL: `http://localhost/calificaciones/login.php`
- ✅ Sesión destruida (cookies borradas)
- ✅ Mensaje: "Sesión cerrada exitosamente"

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### FT-010: Router de Dashboard
**Precondición**: Estar logueado
**Pasos**:
1. Loguearse como admin
2. Ir a: `/dashboard.php` directamente
3. Observar redirección

**Resultado Esperado**:
- ✅ Redirige automáticamente a: `/admin/dashboard.php`
- ✅ No hay error
- ✅ Dashboard correcto se carga

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

## 🔒 PRUEBAS DE SEGURIDAD

### SEC-001: SQL Injection en Login
**Precondición**: Estar en login.php
**Pasos**:
1. Ingresar Usuario: `admin' OR '1'='1`
2. Ingresar Contraseña: cualquiera
3. Hacer clic en "Iniciar Sesión"

**Resultado Esperado**:
- ✅ NO loguea
- ✅ Muestra error
- ✅ No accede a BD peligrosamente
- ✅ Sistema sigue funcionando

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-002: Acceso Directo Sin Sesión
**Precondición**: Ninguna (sin login)
**Pasos**:
1. Cerrar todas las pestañas o limpiar cookies
2. Ir directamente a: `/admin/dashboard.php`

**Resultado Esperado**:
- ✅ NO permite acceso
- ✅ Redirige a: `/login.php`
- ✅ Se ve mensaje indicando acceso requerido

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-003: Cambio de Rol Sin Autorización
**Precondición**: Logueado como docente
**Pasos**:
1. Loguearse como docente
2. Intenta acceder a: `/admin/dashboard.php`
3. Observar qué sucede

**Resultado Esperado**:
- ✅ NO permite acceso
- ✅ Redirige a: `/acceso_denegado.php`
- ✅ Muestra error: "Acceso denegado"
- ✅ Opción de logout disponible

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-004: Modificación de Cookies de Sesión
**Precondición**: Logueado
**Pasos**:
1. Loguearse como alumno
2. Abrir Developer Tools (F12)
3. Ir a Storage → Cookies
4. Modificar el ID de sesión
5. Recargar página

**Resultado Esperado**:
- ✅ Sesión se invalida
- ✅ Redirige a login
- ✅ No permite acceso con cookie modificada

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-005: Acceso a Páginas Protegidas
**Precondición**: Logout completado
**Pasos**:
1. Hacer logout
2. Usar botón atrás del navegador
3. Intentar acceder a dashboard

**Resultado Esperado**:
- ✅ NO muestra contenido de dashboard
- ✅ Redirige a login
- ✅ No hay caché visible

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-006: XSS en Formulario
**Precondición**: Estar en login.php
**Pasos**:
1. Ingresar en Usuario: `<script>alert('XSS')</script>`
2. Ingresar contraseña: cualquiera
3. Hacer clic en "Iniciar Sesión"

**Resultado Esperado**:
- ✅ NO ejecuta script
- ✅ Muestra error de credenciales
- ✅ No hay alerts o comportamiento anómalo

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-007: Password Encryption
**Precondición**: Acceso a phpMyAdmin
**Pasos**:
1. Ir a: `http://localhost/phpmyadmin`
2. Ir a: Base de datos → Tabla `usuarios`
3. Ver campo `contraseña` de admin

**Resultado Esperado**:
- ✅ Contraseña está hasheada (no legible)
- ✅ Formato: `$2y$10$...` (bcrypt)
- ✅ NO está en texto plano
- ✅ Diferente cada vez que se ve

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### SEC-008: CSRF Protection
**Precondición**: Estar en login.php
**Pasos**:
1. Abrir formulario de login en navegador A
2. No llenar nada
3. Ir a otra pestaña
4. Volver a pestaña del login
5. Rellenar y enviar

**Resultado Esperado**:
- ✅ Funciona normalmente
- ✅ No hay problemas de CSRF
- ✅ Sesión válida se crea

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

## 🎨 PRUEBAS DE UI/UX

### UX-001: Formulario Responsive en Mobile
**Precondición**: Ninguna
**Pasos**:
1. Abrir login.php
2. Presionar F12 → Toggle Device Toolbar
3. Seleccionar iPhone 12
4. Observar formulario

**Resultado Esperado**:
- ✅ Formulario se ajusta al ancho
- ✅ Campos son legibles
- ✅ Botón es clickeable
- ✅ Sin scroll horizontal

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### UX-002: Mensajes de Error Claros
**Precondición**: Estar en login.php
**Pasos**:
1. Ingresar credenciales incorrectas
2. Ver mensaje de error

**Resultado Esperado**:
- ✅ Error es visible en rojo
- ✅ Mensaje es claro en español
- ✅ No hay jerga técnica
- ✅ Sugiere acción correctiva

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### UX-003: Botón de Logout Visible
**Precondición**: Logueado
**Pasos**:
1. Loguearse
2. Buscar botón de logout

**Resultado Esperado**:
- ✅ Botón "Cerrar Sesión" es visible
- ✅ Está en navbar
- ✅ Contraste suficiente
- ✅ Fácil de encontrar

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### UX-004: Dashboard Muestra Info del Usuario
**Precondición**: Logueado
**Pasos**:
1. Loguearse como cualquier rol
2. Ver navbar

**Resultado Esperado**:
- ✅ Nombre del usuario es visible
- ✅ Ícono de usuario presente
- ✅ Rol está claro (admin/docente/alumno)
- ✅ Información legible

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### UX-005: Links de Navegación Funcionan
**Precondición**: Logueado
**Pasos**:
1. Loguearse
2. Hacer clic en "Logo" o "Inicio"

**Resultado Esperado**:
- ✅ Redirige a index.php
- ✅ Si es admin, se queda logueado
- ✅ Links funcionan correctamente

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### UX-006: Bootstrap 5 Estilos Aplicados
**Precondición**: Cualquier página
**Pasos**:
1. Abrir cualquier página
2. Inspeccionar elementos (F12)
3. Ver estilos aplicados

**Resultado Esperado**:
- ✅ Bootstrap 5 está siendo usado
- ✅ Colores consistentes
- ✅ Espaciado correcto
- ✅ Responsivo y moderno

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

## ⚡ PRUEBAS DE PERFORMANCE

### PERF-001: Tiempo de Carga de Index
**Precondición**: Ninguna
**Pasos**:
1. Abrir F12 → Network
2. Ir a: `/index.php`
3. Ver tiempo de carga total

**Resultado Esperado**:
- ✅ Tiempo < 2 segundos
- ✅ Resources < 500KB
- ✅ No hay 404 errors

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### PERF-002: Tiempo de Login
**Precondición**: Estar en login.php
**Pasos**:
1. Abrir F12 → Console
2. Ejecutar: `console.time('login'); `
3. Hacer login
4. Ver tiempo en console

**Resultado Esperado**:
- ✅ Login < 1 segundo
- ✅ Redirección rápida
- ✅ Sin bloqueos

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### PERF-003: Queries BD Optimizadas
**Precondición**: Logueado como admin
**Pasos**:
1. Abrir dashboard admin
2. F12 → Network → XHR
3. Contar requests BD

**Resultado Esperado**:
- ✅ Máximo 5 queries por página
- ✅ No hay queries duplicadas
- ✅ Tiempo total < 200ms

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### PERF-004: Tamaño de Página
**Precondición**: Ninguna
**Pasos**:
1. F12 → Network
2. Cargar cualquier página
3. Ver tamaño en KB

**Resultado Esperado**:
- ✅ HTML < 100KB
- ✅ CSS+JS < 150KB
- ✅ Total < 300KB sin assets

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

## 🌐 PRUEBAS DE COMPATIBILIDAD

### COMPAT-001: Chrome
**Precondición**: Ninguna
**Pasos**:
1. Abrir Chrome (última versión)
2. Ejecutar todos los test de funcionalidad

**Resultado Esperado**:
- ✅ Todas las pruebas pasan
- ✅ Sin warnings en consola
- ✅ Responsive funciona

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### COMPAT-002: Firefox
**Precondición**: Ninguna
**Pasos**:
1. Abrir Firefox (última versión)
2. Ejecutar pruebas clave (login, logout, dashboards)

**Resultado Esperado**:
- ✅ Funciona igual que Chrome
- ✅ Sin errores específicos de FF
- ✅ Estilos correctos

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

### COMPAT-003: Safari
**Precondición**: Ninguna (macOS)
**Pasos**:
1. Abrir Safari
2. Ejecutar pruebas clave

**Resultado Esperado**:
- ✅ Login funciona
- ✅ Dashboards visibles
- ✅ Logout funciona

**Resultado Real**: ____________________
**Estado**: [ ] Pasado [ ] Fallido [ ] No aplica

---

## 📊 RESUMEN DE RESULTADOS

### Total de Pruebas: 31
```
Funcionalidad:  10 pruebas [ ] ✅ [ ] ❌
Seguridad:       8 pruebas [ ] ✅ [ ] ❌
UI/UX:           6 pruebas [ ] ✅ [ ] ❌
Performance:     4 pruebas [ ] ✅ [ ] ❌
Compatibilidad:  3 pruebas [ ] ✅ [ ] ❌
```

### Tasa de Aprobación: ______ / 31 (______)

### Observaciones:
```
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________
```

### Recomendaciones:
```
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________
```

---

## 👤 INFORMACIÓN DEL TESTADOR

**Nombre**: _____________________________
**Fecha**: ______________________________
**Hora**: _______________________________
**Navegador(es)**: ______________________________
**Sistema Operativo**: ______________________________
**Notas Adicionales**: 
```
_________________________________________________________________
_________________________________________________________________
```

---

**FIN DE LA GUÍA DE TESTING**
