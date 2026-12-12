---
title: Diagrama de Base de Datos - Fase 1
description: Estructura completa de tablas y relaciones del sistema
---

# 📊 Diagrama de Base de Datos - Sistema de Calificaciones

## Visualización de Relaciones

```
┌─────────────────────┐
│     USUARIOS        │
├─────────────────────┤
│ PK id_usuario       │
│    nombre           │
│    apellido         │
│    email            │
│    usuario          │
│    password         │
│    rol ◄─┐          │
│    estado           │
│    fecha_creacion   │
│    fecha_actualizacion
└─────────────────────┘
         │ │
    ┌────┘ └────┐
    │            │
    ▼ FK         ▼ FK
┌──────────────┐  ┌──────────────┐
│  DOCENTES    │  │   ALUMNOS    │
├──────────────┤  ├──────────────┤
│PK id_docente │  │ PK id_alumno │
│ FK id_usuario│  │ FK id_usuario│
│ num_empleado │  │ num_matricula│
│ departamento │  │    carrera   │
│ especialidad │  │   semestre   │
│  telefono    │  │   telefono   │
└──────────────┘  └──────────────┘
    │ FK              │ FK
    │                 │
    │         ┌───────┴──────────┐
    │         │                  │
    │         ▼                  ▼
    │    ┌─────────────────┐  ┌──────────────────┐
    │    │ ASIGNACIONES_   │  │  GRUPO_ALUMNOS   │
    │    │   DOCENTE       │  ├──────────────────┤
    │    ├─────────────────┤  │ PK id_grupo_alumno
    │    │PK id_asignacion │  │ FK id_alumno (PK)│
    │    │ FK id_docente   │  │ FK id_grupo (PK) │
    │    │ FK id_materia   │  │ fecha_inscripcion│
    │    │ FK id_grupo     │  │    estado        │
    │    │ fecha_inicio    │  └──────────────────┘
    │    │ fecha_fin       │         │ FK
    │    │ estado          │         │
    │    └─────────────────┘         │
    │         │ FK                   │
    │         │                      │
    │         ├─────────┬────────────┤
    │         │         │            │
    │         ▼ FK      ▼ FK         ▼ FK
    │    ┌─────────────┐     ┌──────────────┐
    │    │  MATERIAS   │     │    GRUPOS    │
    │    ├─────────────┤     ├──────────────┤
    │    │PK id_materia│     │ PK id_grupo  │
    │    │ nombre      │────►│ FK id_materia│
    │    │ codigo      │ FK  │ codigo_grupo │
    │    │ descripcion │     │ nombre       │
    │    │ creditos    │     │ semestre     │
    │    │ semestre    │     │ horario      │
    │    │ estado      │     │ aula         │
    │    └─────────────┘     │ capacidad    │
    │                        │ estado       │
    │                        └──────────────┘
    │                             │ FK
    │                             │
    └─────────────────────────────┤
                                  ▼ FK
                    ┌────────────────────────┐
                    │    CALIFICACIONES      │
                    ├────────────────────────┤
                    │ PK id_calificacion     │
                    │ FK id_alumno           │
                    │ FK id_grupo            │
                    │ FK id_docente          │
                    │    unidad              │
                    │    descripcion_eval    │
                    │    calificacion        │
                    │    fecha_evaluacion    │
                    │    estado              │
                    │    observaciones       │
                    │    fecha_publicacion   │
                    │    fecha_creacion      │
                    │    fecha_actualizacion │
                    └────────────────────────┘
                             │ FK
                             ▼
                    ┌────────────────────────┐
                    │   NOTIFICACIONES       │
                    ├────────────────────────┤
                    │ PK id_notificacion     │
                    │ FK id_alumno           │
                    │ FK id_calificacion     │
                    │ FK id_docente          │
                    │    asunto              │
                    │    mensaje             │
                    │    tipo                │
                    │    leida               │
                    │    fecha_lectura       │
                    │    fecha_creacion      │
                    └────────────────────────┘
```

---

## 📋 Descripción Detallada de Tablas

### 1️⃣ TABLA: usuarios
**Propósito:** Almacena los datos de login de todos los usuarios del sistema

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_usuario | INT | PK, AUTO_INCREMENT | Identificador único |
| nombre | VARCHAR(100) | NOT NULL | Nombre del usuario |
| apellido | VARCHAR(100) | NOT NULL | Apellido del usuario |
| email | VARCHAR(120) | NOT NULL, UNIQUE | Email del usuario |
| usuario | VARCHAR(50) | NOT NULL, UNIQUE | Nombre de usuario para login |
| password | VARCHAR(255) | NOT NULL | Contraseña hasheada (bcrypt) |
| rol | ENUM | NOT NULL, DEFAULT 'alumno' | Rol: administrador, docente, alumno |
| estado | ENUM | NOT NULL, DEFAULT 'activo' | Estado: activo, inactivo |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | Fecha de creación |
| fecha_actualizacion | DATETIME | AUTO UPDATE | Fecha de última actualización |

**Índices:** email, usuario, rol

---

### 2️⃣ TABLA: docentes
**Propósito:** Información específica de los docentes

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_docente | INT | PK, AUTO_INCREMENT | Identificador único |
| id_usuario | INT | FK, NOT NULL, UNIQUE | Referencia a usuario |
| numero_empleado | VARCHAR(50) | NOT NULL, UNIQUE | Número de empleado |
| departamento | VARCHAR(100) | | Departamento del docente |
| especialidad | VARCHAR(100) | | Especialidad académica |
| telefono | VARCHAR(20) | | Teléfono de contacto |
| fecha_contratacion | DATE | | Fecha de contratación |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Relación:** docentes.id_usuario ──→ usuarios.id_usuario (1:1)

---

### 3️⃣ TABLA: alumnos
**Propósito:** Información específica de los alumnos

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_alumno | INT | PK, AUTO_INCREMENT | Identificador único |
| id_usuario | INT | FK, NOT NULL, UNIQUE | Referencia a usuario |
| numero_matricula | VARCHAR(50) | NOT NULL, UNIQUE | Número de matrícula |
| carrera | VARCHAR(100) | NOT NULL | Carrera del alumno |
| semestre | INT | NOT NULL | Semestre actual |
| telefono | VARCHAR(20) | | Teléfono de contacto |
| fecha_ingreso | DATE | | Fecha de ingreso a la universidad |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Relación:** alumnos.id_usuario ──→ usuarios.id_usuario (1:1)

---

### 4️⃣ TABLA: materias
**Propósito:** Catálogo de materias o cursos del sistema

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_materia | INT | PK, AUTO_INCREMENT | Identificador único |
| nombre_materia | VARCHAR(100) | NOT NULL | Nombre de la materia |
| codigo_materia | VARCHAR(50) | NOT NULL, UNIQUE | Código único (ej: INF301) |
| descripcion | TEXT | | Descripción de la materia |
| creditos | INT | DEFAULT 3 | Créditos académicos |
| semestre | INT | | Semestre recomendado |
| estado | ENUM | NOT NULL, DEFAULT 'activa' | Estado: activa, inactiva |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Índices:** codigo_materia, semestre

---

### 5️⃣ TABLA: grupos
**Propósito:** Grupos o secciones de una materia

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_grupo | INT | PK, AUTO_INCREMENT | Identificador único |
| id_materia | INT | FK, NOT NULL | Referencia a materia |
| codigo_grupo | VARCHAR(50) | NOT NULL | Código del grupo (ej: G01) |
| nombre_grupo | VARCHAR(100) | | Nombre del grupo |
| semestre | VARCHAR(50) | | Período semestral |
| horario | VARCHAR(100) | | Horario de clases |
| aula | VARCHAR(50) | | Aula donde se imparte |
| capacidad | INT | DEFAULT 30 | Capacidad de alumnos |
| estado | ENUM | NOT NULL, DEFAULT 'activo' | Estado: activo, inactivo |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Relación:** grupos.id_materia ──→ materias.id_materia (M:1)
**Índices:** id_materia, codigo_grupo

---

### 6️⃣ TABLA: asignaciones_docente
**Propósito:** Asignación de docentes a materias y grupos específicos

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_asignacion | INT | PK, AUTO_INCREMENT | Identificador único |
| id_docente | INT | FK, NOT NULL | Referencia a docente |
| id_materia | INT | FK, NOT NULL | Referencia a materia |
| id_grupo | INT | FK, NOT NULL | Referencia a grupo |
| fecha_inicio | DATE | NOT NULL | Fecha de inicio de asignación |
| fecha_fin | DATE | | Fecha de fin de asignación |
| estado | ENUM | NOT NULL, DEFAULT 'activa' | Estado: activa, inactiva |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Relaciones:** 
- asignaciones_docente.id_docente ──→ docentes.id_docente (M:1)
- asignaciones_docente.id_materia ──→ materias.id_materia (M:1)
- asignaciones_docente.id_grupo ──→ grupos.id_grupo (M:1)

**Índices:** id_docente, id_materia, id_grupo
**UNIQUE:** (id_docente, id_materia, id_grupo)

---

### 7️⃣ TABLA: grupo_alumnos
**Propósito:** Relación muchos a muchos entre alumnos y grupos

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_grupo_alumno | INT | PK, AUTO_INCREMENT | Identificador único |
| id_alumno | INT | FK, NOT NULL | Referencia a alumno |
| id_grupo | INT | FK, NOT NULL | Referencia a grupo |
| fecha_inscripcion | DATE | DEFAULT CURRENT_DATE | Fecha de inscripción |
| estado | ENUM | NOT NULL, DEFAULT 'inscrito' | Estado: inscrito, retirado |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Relaciones:**
- grupo_alumnos.id_alumno ──→ alumnos.id_alumno (M:1)
- grupo_alumnos.id_grupo ──→ grupos.id_grupo (M:1)

**Índices:** id_alumno, id_grupo
**UNIQUE:** (id_alumno, id_grupo)

---

### 8️⃣ TABLA: calificaciones
**Propósito:** Calificaciones de alumnos en cada grupo, por unidad o evaluación

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_calificacion | INT | PK, AUTO_INCREMENT | Identificador único |
| id_alumno | INT | FK, NOT NULL | Referencia a alumno |
| id_grupo | INT | FK, NOT NULL | Referencia a grupo |
| id_docente | INT | FK, NOT NULL | Referencia a docente |
| unidad | INT | NOT NULL, DEFAULT 1 | Número de unidad (1, 2, 3...) |
| descripcion_evaluacion | VARCHAR(200) | | Descripción de la evaluación |
| calificacion | DECIMAL(5,2) | | Calificación (100.00 máx) |
| fecha_evaluacion | DATE | | Fecha de la evaluación |
| estado | ENUM | NOT NULL, DEFAULT 'borrador' | Estado: borrador, publicada, editada |
| observaciones | TEXT | | Observaciones sobre la calificación |
| fecha_publicacion | DATETIME | | Fecha cuando se publicó |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |
| fecha_actualizacion | DATETIME | AUTO UPDATE | |

**Relaciones:**
- calificaciones.id_alumno ──→ alumnos.id_alumno (M:1)
- calificaciones.id_grupo ──→ grupos.id_grupo (M:1)
- calificaciones.id_docente ──→ docentes.id_docente (M:1)

**Índices:** id_alumno, id_grupo, id_docente, estado, fecha_evaluacion
**UNIQUE:** (id_alumno, id_grupo, unidad)

---

### 9️⃣ TABLA: notificaciones
**Propósito:** Notificaciones para alumnos sobre nuevas calificaciones

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| id_notificacion | INT | PK, AUTO_INCREMENT | Identificador único |
| id_alumno | INT | FK, NOT NULL | Referencia a alumno |
| id_calificacion | INT | FK, NOT NULL | Referencia a calificación |
| id_docente | INT | FK, NOT NULL | Referencia a docente |
| asunto | VARCHAR(200) | NOT NULL | Asunto de la notificación |
| mensaje | TEXT | NOT NULL | Mensaje completo |
| tipo | ENUM | NOT NULL, DEFAULT 'calificacion_publicada' | Tipo: calificacion_publicada, recordatorio, otro |
| leida | BOOLEAN | DEFAULT FALSE | Estado de lectura |
| fecha_lectura | DATETIME | | Fecha cuando fue leída |
| fecha_creacion | DATETIME | DEFAULT CURRENT_TIMESTAMP | |

**Relaciones:**
- notificaciones.id_alumno ──→ alumnos.id_alumno (M:1)
- notificaciones.id_calificacion ──→ calificaciones.id_calificacion (M:1)
- notificaciones.id_docente ──→ docentes.id_docente (M:1)

**Índices:** id_alumno, leida, fecha_creacion

---

## 🔗 Relaciones Principales

### 1. Usuario ──→ Docente (1:1)
- Un usuario con rol 'docente' tiene exactamente un registro en docentes
- Esto permite tener datos específicos de docentes

### 2. Usuario ──→ Alumno (1:1)
- Un usuario con rol 'alumno' tiene exactamente un registro en alumnos
- Esto permite tener datos específicos de alumnos

### 3. Materia ──→ Grupos (1:M)
- Una materia puede tener múltiples grupos
- Ejemplo: Programación Web puede tener G01, G02, G03

### 4. Grupo ──→ Alumnos (M:M)
- Muchos alumnos pueden estar en un grupo
- Muchos alumnos pueden estar en varios grupos
- Tabla intermedia: grupo_alumnos

### 5. Docente ──→ Materias-Grupos (M:M)
- Un docente puede enseñar múltiples materias y grupos
- Una materia-grupo puede tener un docente
- Tabla intermedia: asignaciones_docente

### 6. Alumno ──→ Calificaciones (1:M)
- Un alumno puede tener muchas calificaciones (una por grupo y unidad)
- Relaciona qué calificaciones tiene cada alumno

### 7. Calificación ──→ Notificación (1:M)
- Una calificación genera una notificación para el alumno
- Un alumno puede tener muchas notificaciones

---

## 🎯 Casos de Uso en la Base de Datos

### Caso 1: Registrar calificación
```
Docente selecciona:
- Materia (INF301)
- Grupo (G01)
- Alumno (Carlosbis)
- Unidad (1)
- Calificación (85.50)

Se inserta en calificaciones:
id_alumno = 1 (Carlos)
id_grupo = 1 (Programación Web, G01)
id_docente = 1 (Juan Pérez)
unidad = 1
calificacion = 85.50
estado = 'borrador'
```

### Caso 2: Publicar calificación
```
Docente publica la calificación anterior

Se actualiza calificaciones:
estado = 'publicada'
fecha_publicacion = NOW()

Se crea notificación:
id_alumno = 1
id_calificacion = 1
asunto = "Nueva calificación publicada"
mensaje = "Tu calificación de Programación Web Unidad 1 está disponible"
tipo = 'calificacion_publicada'
leida = FALSE
```

### Caso 3: Alumno consulta calificaciones
```
Alumno inicia sesión (alumno1)

Se consulta:
SELECT * FROM calificaciones 
WHERE id_alumno = 1 AND estado = 'publicada'

Se obtienen todas sus calificaciones publicadas
```

---

## 📊 Estadísticas de la Base de Datos

| Elemento | Cantidad |
|----------|----------|
| Tablas | 9 |
| Relaciones de FK | 12 |
| Índices | 20+ |
| Usuarios de Prueba | 7 |
| Docentes de Prueba | 2 |
| Alumnos de Prueba | 4 |
| Materias | 4 |
| Grupos | 4 |
| Registros Iniciales | 50+ |

---

## ✅ Validaciones de Integridad

✅ **Integridad Referencial:** Todas las FK tienen ON DELETE CASCADE
✅ **Unicidad:** Campos UNIQUE correctamente definidos
✅ **Tipos de Datos:** Optimizados para cada tipo de información
✅ **Índices:** Creados en campos de búsqueda frecuentes
✅ **Timestamps:** Campos de fecha de creación y actualización
✅ **Estados:** Campos ENUM para controlar estados válidos

---

**Diagrama de Base de Datos - Fase 1 Completada ✅**

*Sistema Web de Gestión de Calificaciones - Universidad*
*Última actualización: 26 de abril de 2024*
