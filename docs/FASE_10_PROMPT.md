# Prompt de Desarrollo - Fase 10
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
- Frontend: Bootstrap 5, HTML5, CSS3, JavaScript, Chart.js
- Arquitectura: Patron MVC simple / Estructura modular
- Servidor local: XAMPP en `http://localhost/calificaciones/`

**Fases completadas:** 1 a 9 (BD, conexion, login, CRUDs, asignaciones, calificaciones, notificaciones, reportes, configuracion, auditoria, graficas, backup, recuperacion password, periodos academicos, rediseño visual inicial)

---

## 2. Objetivo de la Fase 10

Realizar una **auditoria visual exhaustiva** de TODAS las interfaces del sistema usando Playwright para navegar, capturar pantallas y detectar inconsistencias graficas. Posteriormente, aplicar correcciones sistematicas para lograr **uniformidad visual, coherencia de diseno y profesionalismo** en todo el sistema.

**Meta:** Todas las vistas del sistema comparten la misma paleta, tipografia, espaciado, iconografia y patrones de navegacion. No hay emojis en produccion. Los colores de fondo y texto tienen suficiente contraste. La navegacion en escritorio es intuitiva y consistente.

---

## 3. Herramientas Disponibles

### 3.1 Playwright (npx)
- Comando: `npx playwright --version` (Version 1.59.1 confirmada)
- Se usa para abrir navegador, navegar rutas, tomar capturas de pantalla
- El agente puede ejecutar scripts de Node.js con `node script.js`

### 3.2 Herramientas Nativas de Playwright en OpenCode
- `playwright_browser_navigate` - Navegar a URL
- `playwright_browser_snapshot` - Capturar snapshot estructural de la pagina
- `playwright_browser_take_screenshot` - Tomar captura de pantalla
- `playwright_browser_click` - Clic en elementos
- `playwright_browser_type` - Escribir en campos
- `playwright_browser_evaluate` - Ejecutar JS en la pagina

### 3.3 Credenciales de Prueba (para login automatizado)
| Rol | Usuario | Contrasena |
|-----|---------|-----------|
| Administrador | admin | Admin123! |
| Docente 1 | docente1 | Docente123! |
| Alumno 1 | alumno1 | Alumno123! |

---

## 4. Metodologia de Auditoria Visual

### Fase 10A: Recopilacion de Capturas (Playwright)
**No modificar codigo todavia. Solo capturar y documentar.**

### Fase 10B: Analisis de Hallazgos
**Revisar capturas y documentar problemas en `docs/AUDITORIA_VISUAL.md`.**

### Fase 10C: Correcciones Sistematicas
**Aplicar cambios de codigo basados en el analisis.**

---

## 5. Rutas a Auditar (Lista Completa)

### 5.1 Paginas Publicas (sin login)
- `http://localhost/calificaciones/index.php`
- `http://localhost/calificaciones/login.php`
- `http://localhost/calificaciones/recuperar_password.php`
- `http://localhost/calificaciones/acceso_denegado.php`
- `http://localhost/calificaciones/404.php`
- `http://localhost/calificaciones/500.php`

### 5.2 Panel Administrador (login como admin)
- Dashboard: `admin/dashboard.php`
- Usuarios: `admin/usuarios/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`
- Docentes: `admin/docentes/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`, `asignaciones.php?id=1`
- Estudiantes: `admin/estudiantes/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`, `calificaciones.php?id=1`, `inscripciones.php?id=1`
- Materias: `admin/materias/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`
- Grupos: `admin/grupos/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`, `alumnos.php?id=1`
- Asignaciones: `admin/asignaciones/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`
- Inscripciones: `admin/inscripciones/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`
- Calificaciones: `admin/calificaciones/lista.php`, `crear.php`, `editar.php?id=1`, `ver.php?id=1`
- Periodos: `admin/periodos/lista.php`, `crear.php`, `editar.php?id=1`
- Reportes: `admin/reportes/index.php`, `rendimiento.php`, `calificaciones.php`, `docentes.php`, `estadisticas.php`
- Backup: `admin/backup/index.php`
- Configuracion: `admin/configuracion.php`
- Auditoria: `admin/auditoria.php`

### 5.3 Panel Docente (login como docente1)
- Dashboard: `docente/dashboard.php`
- Mis Grupos: `docente/mis_grupos.php`
- Alumnos del Grupo: `docente/alumnos_grupo.php?id_grupo=1`
- Capturar Calificaciones: `docente/capturar_calificaciones.php?id_grupo=1&unidad=1`
- Calificaciones: `docente/calificaciones.php`
- Ver Calificacion: `docente/ver_calificacion.php?id=1`
- Editar Calificacion: `docente/editar_calificacion.php?id=1`

### 5.4 Panel Alumno (login como alumno1)
- Dashboard: `alumno/dashboard.php`
- Mis Grupos: `alumno/mis_grupos.php`
- Calificaciones: `alumno/calificaciones.php`
- Ver Calificacion: `alumno/ver_calificacion.php?id=1`
- Notificaciones: `alumno/notificaciones.php`
- Ver Notificacion: `alumno/ver_notificacion.php?id=1`

### 5.5 Paginas Compartidas (cualquier rol logueado)
- Perfil: `perfil.php`
- Cambiar Password: `cambiar_password.php`

---

## 6. Script de Playwright para Capturas Automatizadas

Crear el archivo `scripts/auditoria_visual.js` con el siguiente script. Ejecutar con `node scripts/auditoria_visual.js`.

```javascript
/**
 * ============================================================================
 * AUDITORIA VISUAL CON PLAYWRIGHT
 * ============================================================================
 * Uso: node scripts/auditoria_visual.js
 * Requiere: npx playwright install chromium
 * ============================================================================
 */

const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'http://localhost/calificaciones';
const OUTPUT_DIR = path.join(__dirname, '..', 'docs', 'capturas_auditoria');

// Crear carpeta de salida
if (!fs.existsSync(OUTPUT_DIR)) {
    fs.mkdirSync(OUTPUT_DIR, { recursive: true });
}

const rutas = {
    publicas: [
        { url: '/', nombre: '00_index' },
        { url: '/login.php', nombre: '00_login' },
        { url: '/recuperar_password.php', nombre: '00_recuperar_password' },
        { url: '/acceso_denegado.php', nombre: '00_acceso_denegado' },
        { url: '/404.php', nombre: '00_404' },
        { url: '/500.php', nombre: '00_500' },
    ],
    admin: [
        { url: '/admin/dashboard.php', nombre: 'admin_dashboard' },
        { url: '/admin/usuarios/lista.php', nombre: 'admin_usuarios_lista' },
        { url: '/admin/usuarios/crear.php', nombre: 'admin_usuarios_crear' },
        { url: '/admin/docentes/lista.php', nombre: 'admin_docentes_lista' },
        { url: '/admin/estudiantes/lista.php', nombre: 'admin_estudiantes_lista' },
        { url: '/admin/materias/lista.php', nombre: 'admin_materias_lista' },
        { url: '/admin/grupos/lista.php', nombre: 'admin_grupos_lista' },
        { url: '/admin/asignaciones/lista.php', nombre: 'admin_asignaciones_lista' },
        { url: '/admin/inscripciones/lista.php', nombre: 'admin_inscripciones_lista' },
        { url: '/admin/calificaciones/lista.php', nombre: 'admin_calificaciones_lista' },
        { url: '/admin/periodos/lista.php', nombre: 'admin_periodos_lista' },
        { url: '/admin/reportes/index.php', nombre: 'admin_reportes_index' },
        { url: '/admin/reportes/rendimiento.php', nombre: 'admin_reportes_rendimiento' },
        { url: '/admin/reportes/estadisticas.php', nombre: 'admin_reportes_estadisticas' },
        { url: '/admin/backup/index.php', nombre: 'admin_backup_index' },
        { url: '/admin/configuracion.php', nombre: 'admin_configuracion' },
        { url: '/admin/auditoria.php', nombre: 'admin_auditoria' },
    ],
    docente: [
        { url: '/docente/dashboard.php', nombre: 'docente_dashboard' },
        { url: '/docente/mis_grupos.php', nombre: 'docente_mis_grupos' },
        { url: '/docente/alumnos_grupo.php?id_grupo=1', nombre: 'docente_alumnos_grupo' },
        { url: '/docente/capturar_calificaciones.php?id_grupo=1&unidad=1', nombre: 'docente_capturar_calif' },
        { url: '/docente/calificaciones.php', nombre: 'docente_calificaciones' },
    ],
    alumno: [
        { url: '/alumno/dashboard.php', nombre: 'alumno_dashboard' },
        { url: '/alumno/mis_grupos.php', nombre: 'alumno_mis_grupos' },
        { url: '/alumno/calificaciones.php', nombre: 'alumno_calificaciones' },
        { url: '/alumno/notificaciones.php', nombre: 'alumno_notificaciones' },
    ],
    compartidas: [
        { url: '/perfil.php', nombre: 'perfil' },
        { url: '/cambiar_password.php', nombre: 'cambiar_password' },
    ]
};

const credenciales = {
    admin: { usuario: 'admin', password: 'Admin123!' },
    docente: { usuario: 'docente1', password: 'Docente123!' },
    alumno: { usuario: 'alumno1', password: 'Alumno123!' }
};

async function login(page, rol) {
    await page.goto(`${BASE_URL}/login.php`);
    await page.fill('input[name="usuario"], #usuario, [type="text"]', credenciales[rol].usuario);
    await page.fill('input[name="password"], #password, [type="password"]', credenciales[rol].password);
    await page.click('button[type="submit"], input[type="submit"]');
    await page.waitForLoadState('networkidle');
    await new Promise(r => setTimeout(r, 1000));
}

async function capturar(page, ruta, nombre, subcarpeta) {
    const dir = path.join(OUTPUT_DIR, subcarpeta);
    if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
    
    await page.goto(`${BASE_URL}${ruta}`, { waitUntil: 'networkidle' });
    await new Promise(r => setTimeout(r, 1500)); // Esperar renderizado
    
    // Captura full page
    await page.screenshot({ 
        path: path.join(dir, `${nombre}_fullpage.png`),
        fullPage: true 
    });
    
    // Captura viewport (desktop 1920x1080)
    await page.setViewportSize({ width: 1920, height: 1080 });
    await page.screenshot({ 
        path: path.join(dir, `${nombre}_desktop.png`)
    });
    
    // Captura viewport (tablet 768x1024)
    await page.setViewportSize({ width: 768, height: 1024 });
    await page.screenshot({ 
        path: path.join(dir, `${nombre}_tablet.png`)
    });
    
    console.log(`✓ Capturado: ${nombre}`);
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    
    // 1. Paginas publicas
    const pagePublic = await context.newPage();
    for (const r of rutas.publicas) {
        await capturar(pagePublic, r.url, r.nombre, 'publicas');
    }
    
    // 2. Admin
    const pageAdmin = await context.newPage();
    await login(pageAdmin, 'admin');
    for (const r of rutas.admin) {
        await capturar(pageAdmin, r.url, r.nombre, 'admin');
    }
    
    // 3. Docente
    const pageDocente = await context.newPage();
    await login(pageDocente, 'docente');
    for (const r of rutas.docente) {
        await capturar(pageDocente, r.url, r.nombre, 'docente');
    }
    
    // 4. Alumno
    const pageAlumno = await context.newPage();
    await login(pageAlumno, 'alumno');
    for (const r of rutas.alumno) {
        await capturar(pageAlumno, r.url, r.nombre, 'alumno');
    }
    
    // 5. Compartidas (probar con cada rol)
    for (const rol of ['admin', 'docente', 'alumno']) {
        const page = await context.newPage();
        await login(page, rol);
        for (const r of rutas.compartidas) {
            await capturar(page, r.url, `${r.nombre}_${rol}`, 'compartidas');
        }
    }
    
    await browser.close();
    console.log('\n✅ Auditoria visual completada. Capturas guardadas en docs/capturas_auditoria/');
})();
```

**Instrucciones de ejecucion:**
1. Asegurar que XAMPP esta corriendo (Apache + MySQL)
2. Crear carpeta `scripts/` en la raiz del proyecto
3. Guardar el script como `scripts/auditoria_visual.js`
4. Si `playwright` no esta instalado localmente:
   ```bash
   cd /Applications/XAMPP/xamppfiles/htdocs/calificaciones
   npm install playwright
   npx playwright install chromium
   ```
5. Ejecutar: `node scripts/auditoria_visual.js`
6. Las capturas se guardaran en `docs/capturas_auditoria/` organizadas por rol y tamano.

---

## 7. Checklist de Analisis Visual (Que Buscar)

Revisar cada captura y documentar hallazgos en `docs/AUDITORIA_VISUAL.md`.

### 7.1 Emojis y Caracteres Especiales (CRITICO)
- [ ] **NO debe haber emojis** (ej: 🎓, 📊, 👤, 🔔, ⭐, ✍️, 📝, 👥, 🚪, 🏠, 📚, 🎯) en NINGUNA vista de produccion.
- [ ] Reemplazar emojis por **iconos de Font Awesome** o **Bootstrap Icons** (ej: `<i class="fas fa-user"></i>`, `<i class="fas fa-chart-bar"></i>`, `<i class="fas fa-bell"></i>`, `<i class="fas fa-star"></i>`, `<i class="fas fa-pen"></i>`, `<i class="fas fa-home"></i>`, `<i class="fas fa-book"></i>`, `<i class="fas fa-bullseye"></i>`, `<i class="fas fa-door-open"></i>`)
- [ ] Revisar especialmente sidebars de admin, docente, alumno y el navbar
- [ ] Revisar titulos de pagina, breadcrumbs, botones, badges, mensajes flash
- [ ] Asegurar que los iconos usados sean consistentes (misma biblioteca, mismo estilo)

### 7.2 Paleta de Colores (CRITICO)
- [ ] **Admin:** Debe usar consistentemente el gradiente `linear-gradient(135deg, #667eea 0%, #764ba2 100%)` y acento `#667eea`
- [ ] **Docente:** Debe usar consistentemente el gradiente `linear-gradient(135deg, #17a2b8 0%, #138496 100%)` y acento `#17a2b8`
- [ ] **Alumno:** Debe usar consistentemente el gradiente `linear-gradient(135deg, #28a745 0%, #218838 100%)` y acento `#28a745`
- [ ] **Publicas (login/index):** Deben usar una paleta unificada que no sea igual a ningun rol especifico. Sugerido: azul profesional `#0d6efd` o indigo `#6610f2`
- [ ] **Fondo:** `#f8f9fa` en todas las vistas internas. Blanco `#ffffff` para cards y tablas.
- [ ] **Texto:** `#212529` para titulos, `#6c757d` para subtitulos/metas, `#495057` para sidebar links
- [ ] **Estados de badges:** Verde para activo/aprobado/publicada, rojo para inactivo/reprobado, amarillo para borrador/pendiente, azul para info/editada
- [ ] **Sin colores hardcodeados inconsistentes:** Revisar que no haya `#000`, `#fff`, `red`, `blue` como strings sueltas. Todo debe usar la paleta definida o clases Bootstrap.

### 7.3 Tipografia y Jerarquia (ALTO)
- [ ] **Familia:** `'Segoe UI', Tahoma, Geneva, Verdana, sans-serif` o similar. Consistente en TODAS las vistas.
- [ ] **Titulos H1:** `font-weight: bold`, tamaño apropiado (~28-32px), color del acento del rol
- [ ] **Titulos H2/H3:** `font-weight: 600`, tamaño jerarquico claro
- [ ] **Texto body:** `font-size: 14-16px`, `line-height: 1.5`
- [ ] **Tablas:** `font-size: 14px`, encabezados con fondo `#f8f9fa` o `#e9ecef`, texto `#495057`
- [ ] **Formularios:** Labels en `font-weight: 500`, inputs con bordes redondeados (`border-radius: 6-8px`)
- [ ] **Sin mezcla de fuentes:** No combinar `Arial` con `Helvetica` con `Roboto` sin intencion

### 7.4 Espaciado y Layout (ALTO)
- [ ] **Padding consistente:** Cards con `padding: 20px`, containers con `padding: 30px 0`
- [ ] **Margenes:** Separacion consistente entre secciones (`margin-bottom: 20-30px`)
- [ ] **Bordes redondeados:** Cards y botones con `border-radius: 8px` (no mezclar 4px, 8px, 12px sin razon)
- [ ] **Sombras:** Cards con `box-shadow: 0 2px 10px rgba(0,0,0,0.05)` o similar. Consistente.
- [ ] **Sidebar:** Ancho consistente (`col-lg-3` en todos los dashboards), mismo padding y estilo
- [ ] **Navbar:** Misma altura y estilo en todos los roles
- [ ] **Tablas:** `table-responsive` en todas las tablas. Bordes suaves. Sin dobles bordes.
- [ ] **Formularios:** Alineacion de labels e inputs consistente. Mismas clases de Bootstrap.

### 7.5 Componentes UI (MEDIO)
- [ ] **Botones:** Mismo `border-radius`, mismo padding, mismas clases de Bootstrap. Primary para acciones principales, Outline para secundarias, Danger para destructivas.
- [ ] **Badges:** Mismo padding, mismo `border-radius` (`.rounded-pill` o `.rounded` consistentemente)
- [ ] **Alertas/Mensajes Flash:** Mismo estilo en todas las vistas. Dismissible con animacion.
- [ ] **Breadcrumbs:** Mismo fondo, mismo padding, mismo `border-radius` en todas las vistas.
- [ ] **Paginacion:** Mismo estilo en todas las vistas (usar la clase Paginator existente)
- [ ] **Cards:** Mismo estilo base (fondo blanco, bordes redondeados, sombra suave)
- [ ] **Selects/Inputs:** Mismo `border-radius`, mismo foco (`:focus` con `box-shadow` del color acento)
- [ ] **Modales:** Si existen, mismo estilo y animacion.

### 7.6 Navegacion y UX (MEDIO)
- [ ] **Sidebar:** Items en orden logico y consistente. Icono + texto en cada item. Hover con transicion suave.
- [ ] **Enlaces activos:** El item actual del sidebar debe tener estilo distintivo (fondo del color acento al 10%, texto del acento)
- [ ] **Breadcrumb:** Presente en TODAS las vistas internas. No en login/publicas.
- [ ] **Boton de volver:** Presente en vistas de detalle, crear y editar.
- [ ] **Titulos descriptivos:** Cada pagina debe tener `<title>` unico y descriptivo.
- [ ] **Favicon:** Revisar si existe. Si no, crear uno simple o usar un icono generico.
- [ ] **Scroll:** No debe haber scroll horizontal en desktop (1920px). Tablas grandes deben usar `table-responsive`.

### 7.7 Accesibilidad y Contraste (MEDIO)
- [ ] **Contraste texto/fondo:** Texto oscuro sobre fondo claro. Si hay texto blanco sobre gradiente, asegurar legibilidad.
- [ ] **Form labels:** Todos los inputs deben tener `<label>` asociado (atributo `for`).
- [ ] **Alt en imagenes:** Si hay imagenes, deben tener `alt` descriptivo.
- [ ] **Focus visible:** Los elementos interactivos deben tener outline visible al navegar con teclado.
- [ ] **Tamanos de click:** Botones y enlaces deben ser lo suficientemente grandes (minimo 44x44px en touch, pero en desktop tambien comodos)

### 7.8 Consistencia Entre Roles (ALTO)
- [ ] Mismo patron de layout en los 3 dashboards (sidebar izquierda + contenido derecha)
- [ ] Mismo estilo de stat-cards en los 3 dashboards
- [ ] Mismo estilo de tablas en admin, docente y alumno
- [ ] Mismo estilo de formularios en crear/editar de todos los modulos
- [ ] Mismo estilo de vista de detalle (ver.php) en todos los modulos
- [ ] Mismo footer en todas las vistas (si aplica)

---

## 8. Proceso de Correccion Sistematica

### Paso 1: Consolidar Paleta y Variables CSS
Crear `assets/css/variables.css` (opcional) o definir CSS base en `assets/css/global.css`:

```css
:root {
  --admin-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  --admin-accent: #667eea;
  --docente-gradient: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
  --docente-accent: #17a2b8;
  --alumno-gradient: linear-gradient(135deg, #28a745 0%, #218838 100%);
  --alumno-accent: #28a745;
  --bg-body: #f8f9fa;
  --bg-card: #ffffff;
  --text-primary: #212529;
  --text-secondary: #6c757d;
  --border-radius: 8px;
  --shadow-card: 0 2px 10px rgba(0,0,0,0.05);
}
```

Incluir este CSS en todas las vistas via `<link>` o definir las variables inline en cada `<style>` si no se quiere archivo separado.

### Paso 2: Crear Archivo CSS Global (Recomendado)
Crear `assets/css/global.css` con estilos base compartidos:
- Reset de margenes consistente
- Estilos de sidebar unificados
- Estilos de navbar unificados
- Estilos de cards, tablas, formularios
- Estilos de breadcrumbs
- Utilidades comunes

Incluir en todas las vistas protegidas:
```html
<link rel="stylesheet" href="../../assets/css/global.css">
```

### Paso 3: Reemplazo Masivo de Emojis
Usar busqueda y reemplazo (`grep` + `sed` o edicion manual) para reemplazar todos los emojis por iconos de Font Awesome.

**Lista de reemplazos comunes:**
| Emoji | Reemplazo Font Awesome |
|-------|----------------------|
| 🎓 | `<i class="fas fa-graduation-cap"></i>` |
| 📊 | `<i class="fas fa-chart-bar"></i>` |
| 👤 | `<i class="fas fa-user"></i>` |
| 🔔 | `<i class="fas fa-bell"></i>` |
| ⭐ | `<i class="fas fa-star"></i>` |
| ✍️ | `<i class="fas fa-pen"></i>` |
| 📝 | `<i class="fas fa-file-alt"></i>` |
| 👥 | `<i class="fas fa-users"></i>` |
| 🚪 | `<i class="fas fa-door-open"></i>` |
| 🏠 | `<i class="fas fa-home"></i>` |
| 📚 | `<i class="fas fa-book"></i>` |
| 🎯 | `<i class="fas fa-bullseye"></i>` |
| 👨‍🏫 | `<i class="fas fa-chalkboard-teacher"></i>` |
| 👨‍🎓 | `<i class="fas fa-user-graduate"></i>` |
| ⚙️ | `<i class="fas fa-cog"></i>` |
| 🔍 | `<i class="fas fa-search"></i>` |
| 🔒 | `<i class="fas fa-lock"></i>` |
| 📋 | `<i class="fas fa-clipboard-list"></i>` |
| 👨‍🏫 | `<i class="fas fa-chalkboard-teacher"></i>` |
| 👨‍🎓 | `<i class="fas fa-user-graduate"></i>` |
| 📅 | `<i class="fas fa-calendar"></i>` |
| 📈 | `<i class="fas fa-chart-line"></i>` |

**Nota:** Revisar tambien emojis en `index.php`, `login.php`, `dashboard.php`, `recuperar_password.php`, `404.php`, `500.php`.

### Paso 4: Unificar Sidebars
- Extraer el sidebar de cada rol en un include si es posible, o al menos asegurar que todos compartan:
  - Mismas clases CSS
  - Mismo padding
  - Mismo hover effect
  - Mismo icono + texto pattern
  - Mismo badge de notificaciones sin leer (alumno)
  - Active state consistente

### Paso 5: Unificar Navbars
- Misma altura
- Mismo gradiente por rol
- Mismo estilo de texto de usuario logueado
- Mismo boton de cerrar sesion

### Paso 6: Unificar Cards y Tablas
- Revisar que todas las cards usen las mismas propiedades de CSS
- Revisar que todas las tablas tengan `table-hover`, encabezados consistentes, y responsive

### Paso 7: Re-verificar con Playwright
Despues de las correcciones, ejecutar de nuevo el script de capturas:
```bash
node scripts/auditoria_visual.js
```
Comparar visualmente las nuevas capturas con las anteriores para confirmar mejoras.

---

## 9. Estructura de Archivos Esperada

```
calificaciones/
├── scripts/
│   └── auditoria_visual.js          (nuevo - script Playwright)
├── docs/
│   ├── capturas_auditoria/          (generado por script)
│   │   ├── publicas/
│   │   ├── admin/
│   │   ├── docente/
│   │   ├── alumno/
│   │   └── compartidas/
│   ├── AUDITORIA_VISUAL.md          (nuevo - informe de hallazgos)
│   ├── FASE_5_PROMPT.md
│   ├── FASE_6_PROMPT.md
│   ├── FASE_7_PROMPT.md
│   ├── FASE_8_PROMPT.md
│   ├── FASE_9_PROMPT.md
│   └── FASE_10_PROMPT.md            (este documento)
├── assets/
│   ├── css/
│   │   ├── print.css
│   │   ├── global.css               (nuevo - estilos compartidos)
│   │   └── variables.css            (nuevo - opcional)
│   └── ...
└── ... (resto del proyecto)
```

---

## 10. Definition of Done

- [ ] Script `scripts/auditoria_visual.js` creado y funcional
- [ ] Capturas tomadas para TODAS las vistas del sistema (publicas, admin, docente, alumno, compartidas)
- [ ] Informe `docs/AUDITORIA_VISUAL.md` generado con hallazgos documentados
- [ ] **Cero emojis** en el codigo fuente del proyecto (verificar con `grep -r '[\x{1F300}-\x{1F9FF}]' --include='*.php'` o similar)
- [ ] Todos los emojis reemplazados por iconos Font Awesome consistentes
- [ ] Paleta de colores unificada y consistente por rol
- [ ] Tipografia consistente en todas las vistas
- [ ] Espaciado y bordes redondeados consistentes
- [ ] Sidebars y navbars unificados visualmente
- [ ] Tablas, cards, formularios, breadcrumbs con estilo consistente
- [ ] Titulos de pagina (`<title>`) presentes y descriptivos en todas las vistas
- [ ] Segunda pasada de capturas de Playwright confirma mejoras visuales
- [ ] Todas las vistas pasan `php -l` sin errores

---

## 11. Notas para el Agente Ejecutor

1. **Orden de trabajo:**
   - Fase 10A: Crear script, ejecutar capturas
   - Fase 10B: Revisar capturas, documentar hallazgos en AUDITORIA_VISUAL.md
   - Fase 10C: Aplicar correcciones sistematicas
   - Fase 10D: Re-ejecutar capturas y comparar

2. **Busqueda de emojis:** Usar este comando para encontrar todos los emojis en PHP:
   ```bash
   grep -rPn '[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F1E0}-\x{1F1FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]' /Applications/XAMPP/xamppfiles/htdocs/calificaciones --include='*.php' --include='*.css' --include='*.js'
   ```
   O mas simple: revisar manualmente sidebars, navbars, dashboards, login, index.

3. **Font Awesome:** El proyecto ya usa Bootstrap 5. Font Awesome puede cargarse via CDN:
   ```html
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   ```
   Verificar si ya esta incluido en `includes/header.php`. Si no, agregarlo.

4. **No modificar logica funcional:** Esta fase es EXCLUSIVAMENTE visual. No cambiar queries, validaciones, reglas de negocio, ni flujos de datos.

5. **Minimalismo:** Si un estilo inline se repite en 10 archivos, considerar moverlo a `assets/css/global.css`. Pero no refactorizar todo a CSS externo si eso rompe algo. Priorizar consistencia sobre arquitectura perfecta.

6. **Responsive:** Esta fase se enfoca en **escritorio**. Las capturas tablet son para referencia. No es necesario arreglar problemas moviles especificos a menos que sean obvios y faciles.

7. **Capturas comparativas:** Guardar las capturas "antes" y "despues" para demostrar la mejora. Usar carpetas separadas o fechas en nombres de archivo.

---

**Fin del Prompt de Fase 10**
