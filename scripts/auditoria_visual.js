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
        { url: '/index.php', nombre: '00_index' },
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
    await page.fill('input[name="usuario"]', credenciales[rol].usuario);
    await page.fill('input[name="password"]', credenciales[rol].password);
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
    await new Promise(r => setTimeout(r, 1000));
}

async function capturar(page, ruta, nombre, subcarpeta) {
    const dir = path.join(OUTPUT_DIR, subcarpeta);
    if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
    
    try {
        await page.goto(`${BASE_URL}${ruta}`, { waitUntil: 'networkidle', timeout: 15000 });
        await new Promise(r => setTimeout(r, 1500));
        
        await page.setViewportSize({ width: 1920, height: 1080 });
        await page.screenshot({ 
            path: path.join(dir, `${nombre}_desktop.png`),
            fullPage: true 
        });
        
        console.log(`  [OK] ${nombre}`);
    } catch (e) {
        console.log(`  [ERROR] ${nombre}: ${e.message}`);
    }
}

(async () => {
    console.log('=== AUDITORIA VISUAL - FASE 10 ===\n');
    
    const browser = await chromium.launch({ headless: true });
    
    // 1. Paginas publicas
    console.log('[1/5] Paginas publicas...');
    const pagePublic = await browser.newPage();
    for (const r of rutas.publicas) {
        await capturar(pagePublic, r.url, r.nombre, 'publicas');
    }
    await pagePublic.close();
    
    // 2. Admin
    console.log('[2/5] Panel Administrador...');
    const pageAdmin = await browser.newPage();
    await login(pageAdmin, 'admin');
    for (const r of rutas.admin) {
        await capturar(pageAdmin, r.url, r.nombre, 'admin');
    }
    await pageAdmin.close();
    
    // 3. Docente
    console.log('[3/5] Panel Docente...');
    const pageDocente = await browser.newPage();
    await login(pageDocente, 'docente');
    for (const r of rutas.docente) {
        await capturar(pageDocente, r.url, r.nombre, 'docente');
    }
    await pageDocente.close();
    
    // 4. Alumno
    console.log('[4/5] Panel Alumno...');
    const pageAlumno = await browser.newPage();
    await login(pageAlumno, 'alumno');
    for (const r of rutas.alumno) {
        await capturar(pageAlumno, r.url, r.nombre, 'alumno');
    }
    await pageAlumno.close();
    
    // 5. Compartidas (con rol admin)
    console.log('[5/5] Paginas compartidas...');
    const pageShared = await browser.newPage();
    await login(pageShared, 'admin');
    for (const r of rutas.compartidas) {
        await capturar(pageShared, r.url, `${r.nombre}_admin`, 'compartidas');
    }
    await pageShared.close();
    
    await browser.close();
    console.log('\n=== Auditoria visual completada ===');
    console.log(`Capturas guardadas en: ${OUTPUT_DIR}/`);
})();
