# Auditoria Visual - Informe de Hallazgos
## Sistema de Calificaciones Universitario

**Fecha:** 28 de abril de 2026  
**Fase:** 10B  
**Metodo:** Analisis de codigo + Capturas Playwright (34 vistas)

---

## 1. Resumen Ejecutivo

Se identificaron **4 categorias de problemas visuales** que afectan la uniformidad y profesionalismo del sistema:

| Categoria | Severidad | Archivos Afectados | Problemas |
|-----------|-----------|-------------------|-----------|
| Emojis en produccion | CRITICO | 22 archivos | ~120 emojis que deben ser iconos Font Awesome |
| Estilos duplicados | ALTO | 15+ archivos | CSS inline repetido en cada vista |
| Inconsistencia de paleta | ALTO | 8 archivos | Colores hardcodeados fuera de la paleta definida |
| Falta de iconos en sidebars | MEDIO | 10 archivos | Sidebars sin iconos Font Awesome |

---

## 2. Hallazgos Detallados

### 2.1 Emojis y Caracteres Especiales (CRITICO)

**Total de emojis encontrados: ~120 en 22 archivos**

#### Paginas Publicas
| Archivo | Linea | Emoji | Contexto |
|---------|-------|-------|----------|
| `index.php` | 53 | `&#9997;` (✍️) | Feature icon - Captura Inteligente |
| `index.php` | 60 | `&#128276;` (🔔) | Feature icon - Notificaciones |
| `index.php` | 67 | `&#128202;` (📊) | Feature icon - Reportes |
| `index.php` | 77 | ` ` (espacio antes de texto) | Footer copyright |
| `login.php` | 100 | `&#128218;` (📚) | Login icon |
| `404.php` | 25 | `&#128269;` (🔍) | Error icon |
| `500.php` | 25 | `&#9888;&#65039;` (⚠️) | Error icon |
| `acceso_denegado.php` | 26 | `&#128683;` (🚫) | Error icon |
| `recuperar_password.php` | 74 | `🔐` | Page icon |
| `restablecer_password.php` | 77 | `🔑` | Page icon |

#### Header/Footer Compartidos
| Archivo | Linea | Emoji | Contexto |
|---------|-------|-------|----------|
| `includes/footer.php` | 23 | `📊` | Footer titulo |
| `includes/footer.php` | 32 | `🔗` | Footer accesos rapidos |
| `includes/footer.php` | 54 | `⚖️` | Footer legal |

#### Admin
| Archivo | Linea | Emoji | Contexto |
|---------|-------|-------|----------|
| `admin/dashboard.php` | 81 | `📊` | Navbar brand |
| `admin/dashboard.php` | 83 | `👤` | Usuario logueado |

#### Docente (10 archivos con mismo patron)
| Archivos | Emojis en sidebar/navbar |
|----------|-------------------------|
| `docente/dashboard.php` | Sin emojis en navbar (OK) |
| `docente/mis_grupos.php` | 📊👤🎯🏠📚✍️👤🔒🚪 (navbar + sidebar) |
| `docente/alumnos_grupo.php` | 📊👤🎯🏠📚✍️👤🚪👨‍🎓✍️ |
| `docente/capturar_calificaciones.php` | 📊👤🎯🏠📚✍️👤🚪💾📢 |
| `docente/calificaciones.php` | 📊👤🎯🏠📚✍️👤🔒🚪✍️📥 |
| `docente/ver_calificacion.php` | 📊👤🎯🏠📚✍️👤🚪✏️📢🗑️ |
| `docente/editar_calificacion.php` | 📊👤🎯🏠📚✍️👤🚪 |

#### Alumno (5 archivos con mismo patron)
| Archivos | Emojis en sidebar/navbar |
|----------|-------------------------|
| `alumno/dashboard.php` | Sin emojis en navbar (OK) |
| `alumno/mis_grupos.php` | 📊👤🎯🏠📚🔔👤🔒🚪📚 |
| `alumno/calificaciones.php` | 📊👤🎯🏠📚🔔👤🔒🚪📥 |
| `alumno/notificaciones.php` | 📊👤🎯🏠📚🔔👤🔒🚪🔔📥✉️🔔 |
| `alumno/ver_calificacion.php` | 📊👤🎯🏠📚🔔👤🚪📋 |
| `alumno/ver_notificacion.php` | 📊👤🎯🏠📚🔔👤🚪🔔 |

#### Test (no produccion, pero limpiar)
| Archivo | Emojis |
|---------|--------|
| `test_conexion.php` | 🧪📋✅✓❌✗🔌📊⚠️📈👥🎉 |

---

### 2.2 Estilos Duplicados (ALTO)

**Problema:** Cada dashboard y vista tiene su propio bloque `<style>` con CSS repetido.

#### Patrones Duplicados
| Estilo | Archivos con duplicacion |
|--------|-------------------------|
| Navbar gradient | `admin/dashboard.php`, `docente/dashboard.php`, `alumno/dashboard.php` |
| Sidebar styles | Todos los archivos de admin/, docente/, alumno/ |
| Stat-card styles | Los 3 dashboards |
| Welcome-card styles | Los 3 dashboards |
| Chart-container styles | Los 3 dashboards |
| btn-logout styles | Los 3 dashboards |

**Impacto:** Si se quiere cambiar el border-radius de cards de 12px a 8px, hay que modificar 30+ archivos.

---

### 2.3 Inconsistencia de Paleta (ALTO)

#### Problemas Identificados
1. **`includes/header.php`:** Usa gradiente admin (`#667eea` → `#764ba2`) para TODOS los roles cuando se incluye
2. **`includes/footer.php`:** Usa gradiente admin para TODOS los roles
3. **`index.php`:** Gradiente correcto pero sin Font Awesome
4. **`login.php`:** Gradiente correcto pero sin Font Awesome, usa HTML entity en vez de icono
5. **Tablas en header.php:** Header de tabla usa gradiente admin, no respeta rol actual

#### Colores Hardcodeados Fuera de Paleta
| Archivo | Color | Deberia ser |
|---------|-------|-------------|
| `index.php:29` | `#1a1a2e` (footer) | Coherente con gradiente |
| `header.php:134` | `#e7f3ff` (alert-info bg) | Bootstrap default |
| `header.php:135` | `#004085` (alert-info text) | Bootstrap default |

---

### 2.4 Sidebars Sin Iconos (MEDIO)

**Problema:** Los sidebars de docente y alumno no tienen iconos Font Awesome en los items de navegacion. Solo texto plano.

#### Sidebars Actuales
| Rol | Iconos | Ejemplo |
|-----|--------|---------|
| Admin dashboard | ❌ Sin iconos | "Gestion de Usuarios" (solo texto) |
| Docente dashboard | ❌ Sin iconos | "Mis Grupos" (solo texto) |
| Alumno dashboard | ❌ Sin iconos | "Mis Grupos" (solo texto) |
| Docente vistas internas | ✅ Con emojis | `🏠 Inicio`, `📚 Mis Grupos` |
| Alumno vistas internas | ✅ Con emojis | `🏠 Inicio`, `📚 Mis Grupos` |

**Inconsistencia:** Las vistas internas de docente/alumno usan emojis como iconos, pero los dashboards no tienen nada.

---

### 2.5 Otros Problemas Visuales (MEDIO)

| Problema | Archivos | Descripcion |
|----------|----------|-------------|
| Navbar sin icono graduacion | `docente/dashboard.php`, `alumno/dashboard.php` | Admin tiene `📊`, los otros no tienen icono |
| Titulo navbar inconsistente | Todos | Admin: "📊 Sistema...", Docente: "Sistema...", Alumno: "Sistema..." |
| Breadcrumbs ausentes | Dashboards | Los dashboards no tienen breadcrumb |
| HTML entities en paginas publicas | `index.php`, `login.php`, `404.php`, `500.php`, `acceso_denegado.php` | Usan `&#NNNN;` en vez de Font Awesome |
| Font Awesome ausente | `index.php`, `login.php`, `404.php`, `500.php`, `acceso_denegado.php`, `recuperar_password.php`, `restablecer_password.php` | No incluyen CDN de Font Awesome |

---

## 3. Plan de Correccion

### Paso 1: Crear `assets/css/global.css`
- Variables CSS por rol (gradientes, acentos)
- Estilos base de sidebar, navbar, cards, tablas, formularios
- Estilos de breadcrumbs, badges, botones
- Utilidades comunes

### Paso 2: Reemplazar TODOS los emojis por Font Awesome
- ~120 emojis en 22 archivos
- Tabla de mapeo definida en FASE_10_PROMPT.md

### Paso 3: Agregar Font Awesome a paginas publicas
- `index.php`, `login.php`, `404.php`, `500.php`, `acceso_denegado.php`, `recuperar_password.php`, `restablecer_password.php`

### Paso 4: Agregar iconos a sidebars
- Todos los sidebars deben tener `<i class="fas fa-..."></i>` antes del texto

### Paso 5: Unificar navbar y footer
- Navbar: icono `fa-graduation-cap` + "Sistema de Calificaciones" en todos los roles
- Footer: reemplazar emojis por iconos

### Paso 6: Re-verificar con Playwright

---

## 4. Capturas Generadas

### Antes de correcciones (docs/capturas_auditoria/antes/)
Total: **34 capturas** organizadas en:
- `antes/publicas/` - 6 capturas
- `antes/admin/` - 17 capturas
- `antes/docente/` - 5 capturas
- `antes/alumno/` - 4 capturas
- `antes/compartidas/` - 2 capturas

### Despues de correcciones (docs/capturas_auditoria/)
Total: **34 capturas** organizadas en:
- `publicas/` - 6 capturas
- `admin/` - 17 capturas
- `docente/` - 5 capturas
- `alumno/` - 4 capturas
- `compartidas/` - 2 capturas

---

## 5. Resultados de Correcciones

### Emojis Reemplazados
- **Total de emojis eliminados:** ~120 en 22 archivos
- **Archivos de produccion limpios:** 0 emojis restantes
- **Iconos Font Awesome usados:** fa-graduation-cap, fa-chart-bar, fa-user, fa-user-circle, fa-home, fa-layer-group, fa-star, fa-bell, fa-key, fa-sign-out-alt, fa-book, fa-chalkboard-teacher, fa-user-graduate, fa-clipboard-list, fa-file-signature, fa-calendar-alt, fa-database, fa-cog, fa-history, fa-bars, fa-pen, fa-save, fa-bullhorn, fa-edit, fa-trash, fa-download, fa-envelope, fa-search, fa-exclamation-triangle, fa-ban, fa-lock, fa-link, fa-balance-scale, fa-bullseye

### Archivos Modificados
| Categoria | Archivos |
|-----------|----------|
| Dashboards | admin/dashboard.php, docente/dashboard.php, alumno/dashboard.php |
| Docente | mis_grupos.php, alumnos_grupo.php, capturar_calificaciones.php, calificaciones.php, ver_calificacion.php, editar_calificacion.php |
| Alumno | mis_grupos.php, calificaciones.php, notificaciones.php, ver_calificacion.php, ver_notificacion.php |
| Publicas | index.php, login.php, 404.php, 500.php, acceso_denegado.php, recuperar_password.php, restablecer_password.php |
| Compartidos | includes/footer.php |

### CSS Global Creado
- **Archivo:** assets/css/global.css
- **Variables CSS por rol:** rol-admin, rol-docente, rol-alumno
- **Componentes unificados:** navbar, sidebar, cards, tablas, formularios, botones, badges, breadcrumbs, footer

### Verificacion de Sintaxis
- **Todos los archivos PHP:** `php -l` sin errores
- **Estructura HTML:** Validada en todas las vistas

---

**Fin del informe**
