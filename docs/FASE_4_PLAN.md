# FASE 4 - PLAN DE DESARROLLO
## Paneles Principales y CRUD

**Estado**: 🟡 EN DESARROLLO

---

## 📋 MÓDULOS A IMPLEMENTAR

### 1️⃣ CRUD DE USUARIOS (Prioridad 1)
**Ubicación**: `/admin/usuarios/`
- **Listar**: `lista.php` - Tabla de todos los usuarios
- **Crear**: `crear.php` - Formulario de nuevo usuario
- **Editar**: `editar.php` - Modificar usuario existente
- **Eliminar**: `eliminar.php` - Procesar eliminación
- **Ver**: `ver.php` - Detalles del usuario
- **Acciones**: `acciones.php` - Backend de operaciones

**Funcionalidades**:
- Listar usuarios con paginación
- Buscar/filtrar por nombre, correo, rol, estado
- Crear usuario con validación
- Editar datos del usuario
- Cambiar contraseña
- Activar/desactivar usuario
- Eliminar usuario (soft delete)
- Exportar a CSV
- Auditoría de cambios

---

### 2️⃣ CRUD DE MATERIAS (Prioridad 1)
**Ubicación**: `/admin/materias/`
- **Listar**: `lista.php` - Tabla de materias
- **Crear**: `crear.php` - Nueva materia
- **Editar**: `editar.php` - Modificar materia
- **Eliminar**: `eliminar.php` - Eliminar materia
- **Ver**: `ver.php` - Detalles
- **Acciones**: `acciones.php` - Backend

**Funcionalidades**:
- Listar materias con código, nombre, créditos
- Búsqueda y filtrado
- Crear materia con validación
- Editar información
- Desactivar/activar
- Ver grupos asociados
- Ver docentes asignados

---

### 3️⃣ CRUD DE GRUPOS (Prioridad 1)
**Ubicación**: `/admin/grupos/`
- **Listar**: `lista.php` - Tabla de grupos
- **Crear**: `crear.php` - Nuevo grupo
- **Editar**: `editar.php` - Modificar grupo
- **Eliminar**: `eliminar.php` - Eliminar grupo
- **Ver**: `ver.php` - Detalles
- **Alumnos**: `alumnos.php` - Gestionar alumnos del grupo
- **Acciones**: `acciones.php` - Backend

**Funcionalidades**:
- Listar grupos por materia
- Crear grupo para materia (código, semestre, año)
- Editar información del grupo
- Ver alumnos inscritos
- Agregar/remover alumnos
- Asignar docente
- Horario del grupo

---

### 4️⃣ CRUD DE DOCENTES (Prioridad 2)
**Ubicación**: `/admin/docentes/`
- **Listar**: `lista.php` - Tabla de docentes
- **Crear**: `crear.php` - Nuevo docente
- **Editar**: `editar.php` - Modificar docente
- **Ver**: `ver.php` - Detalles
- **Asignaciones**: `asignaciones.php` - Materias/grupos asignados
- **Acciones**: `acciones.php` - Backend

**Funcionalidades**:
- Listar docentes
- Crear usuario docente automáticamente
- Ver datos académicos
- Asignar materias/grupos
- Ver calificaciones capturadas
- Estado laboral

---

### 5️⃣ CRUD DE ESTUDIANTES (Prioridad 2)
**Ubicación**: `/admin/estudiantes/`
- **Listar**: `lista.php` - Tabla de estudiantes
- **Crear**: `crear.php` - Nuevo estudiante
- **Editar**: `editar.php` - Modificar estudiante
- **Ver**: `ver.php` - Detalles
- **Inscripciones**: `inscripciones.php` - Grupos inscritos
- **Calificaciones**: `calificaciones.php` - Notas del estudiante
- **Acciones**: `acciones.php` - Backend

**Funcionalidades**:
- Listar estudiantes
- Crear usuario estudiante automáticamente
- Ver datos académicos
- Inscribir en grupos
- Ver calificaciones publicadas
- Historial académico

---

## 🛠️ COMPONENTES TÉCNICOS A CREAR

### Funciones Comunes
- `controllers/UsuariosController.php` - Lógica de usuarios
- `controllers/MateriasController.php` - Lógica de materias
- `controllers/GruposController.php` - Lógica de grupos
- `controllers/DocentesController.php` - Lógica de docentes
- `controllers/EstudiantesController.php` - Lógica de estudiantes

### Validadores
- `includes/validadores.php` - Funciones de validación

### Funciones Auxiliares
- `includes/helpers.php` - Funciones auxiliares

### Componentes UI
- `includes/pagination.php` - Paginación
- `includes/search_form.php` - Formulario de búsqueda
- `includes/table_toolbar.php` - Barra de herramientas

---

## 📊 ESTRUCTURA DE CARPETAS

```
calificaciones/
├── admin/
│   ├── usuarios/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   ├── eliminar.php
│   │   └── acciones.php
│   ├── materias/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   ├── eliminar.php
│   │   └── acciones.php
│   ├── grupos/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   ├── alumnos.php
│   │   ├── eliminar.php
│   │   └── acciones.php
│   ├── docentes/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   ├── asignaciones.php
│   │   ├── eliminar.php
│   │   └── acciones.php
│   ├── estudiantes/
│   │   ├── lista.php
│   │   ├── crear.php
│   │   ├── editar.php
│   │   ├── ver.php
│   │   ├── inscripciones.php
│   │   ├── calificaciones.php
│   │   ├── eliminar.php
│   │   └── acciones.php
│   └── dashboard.php (actualizado)
├── controllers/
│   ├── UsuariosController.php ← NUEVO
│   ├── MateriasController.php ← NUEVO
│   ├── GruposController.php ← NUEVO
│   ├── DocentesController.php ← NUEVO
│   └── EstudiantesController.php ← NUEVO
├── includes/
│   ├── validadores.php ← NUEVO
│   ├── helpers.php ← NUEVO
│   ├── pagination.php ← NUEVO
│   └── ... (existentes)
└── ... (resto de archivos)
```

---

## ✅ CARACTERÍSTICAS DE CADA CRUD

### Todas incluirán:
- ✅ Listar con tabla Bootstrap
- ✅ Búsqueda y filtrado
- ✅ Paginación (10 registros por página)
- ✅ Crear con validación
- ✅ Editar existentes
- ✅ Eliminar (soft delete)
- ✅ Ver detalles
- ✅ Alertas de éxito/error
- ✅ Confirmación de acciones peligrosas
- ✅ Auditoría de cambios
- ✅ Exportar a CSV
- ✅ Acceso solo para admin

### Validaciones:
- ✅ Campos requeridos
- ✅ Longitud de campos
- ✅ Email válido
- ✅ Contraseña fuerte
- ✅ Código único (no duplicados)
- ✅ Integridad referencial

### Seguridad:
- ✅ Verificación de rol (admin)
- ✅ Prepared statements
- ✅ HTML escapado
- ✅ CSRF tokens
- ✅ Auditoría de cambios
- ✅ Logs de operaciones

---

## 🎯 SECUENCIA DE IMPLEMENTACIÓN

### Fase 4.1: Infraestructura Base
1. Crear controllers (vacío)
2. Crear validadores
3. Crear helpers
4. Crear componentes UI (pagination, search, toolbar)

### Fase 4.2: CRUD de Usuarios
1. Crear lista de usuarios
2. Crear formulario de crear usuario
3. Crear funcionalidad de editar
4. Crear funcionalidad de eliminar
5. Integrar búsqueda y filtrado

### Fase 4.3: CRUD de Materias
1. Crear lista de materias
2. Formularios de CRUD
3. Integrar con grupos

### Fase 4.4: CRUD de Grupos
1. Crear lista de grupos
2. Formularios de CRUD
3. Gestión de alumnos en grupo

### Fase 4.5: CRUD de Docentes
1. Crear lista de docentes
2. Formularios de CRUD
3. Asignaciones de materias

### Fase 4.6: CRUD de Estudiantes
1. Crear lista de estudiantes
2. Formularios de CRUD
3. Inscripciones

### Fase 4.7: Integración y Testing
1. Actualizar dashboard admin
2. Agregar menú de navegación
3. Testing completo
4. Documentación

---

## 📈 PRIORIDADES

**Críticas** (Fase 4.2):
- CRUD de Usuarios - Necesario para administración
- Validadores y helpers - Base para todo

**Altas** (Fase 4.3 - 4.4):
- CRUD de Materias
- CRUD de Grupos

**Medias** (Fase 4.5 - 4.6):
- CRUD de Docentes
- CRUD de Estudiantes

**Finales** (Fase 4.7):
- Integración
- Testing
- Documentación

---

## ⏱️ ESTIMACIÓN DE TIEMPO

- **Fase 4.1**: 30 minutos
- **Fase 4.2**: 1-2 horas
- **Fase 4.3**: 1 hora
- **Fase 4.4**: 1 hora
- **Fase 4.5**: 45 minutos
- **Fase 4.6**: 45 minutos
- **Fase 4.7**: 1 hora

**Total estimado**: 6-8 horas

---

## 📚 DOCUMENTACIÓN A CREAR

1. `FASE_4_DOCUMENTACION.md` - Referencia técnica
2. `FASE_4_INICIO_RAPIDO.md` - Tutorial rápido
3. `FASE_4_CRUD_USUARIOS.md` - Guía específica de usuarios
4. `FASE_4_TESTING.md` - Plan de pruebas
5. `FASE_4_RESUMEN.md` - Resumen ejecutivo

---

## 🚀 INICIANDO...

Comenzaré con:
1. Crear la infraestructura base
2. Implementar CRUD de Usuarios
3. Seguir con Materias y Grupos

¿Listo? ✅

---
