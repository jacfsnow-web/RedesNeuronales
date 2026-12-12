# 📚 Sistema Web de Gestión, Publicación y Notificación de Calificaciones

## Descripción del Proyecto

Sistema web desarrollado para docentes universitarios que permite capturar, guardar, publicar y consultar calificaciones de alumnos, además de notificar automáticamente cuando sus calificaciones estén disponibles.

---

## 🛠️ Tecnologías Utilizadas

- **Backend:** PHP 7.4+ (sin framework)
- **Base de Datos:** MySQL 5.7+
- **Frontend:** Bootstrap 5, HTML5, CSS3, JavaScript
- **Arquitectura:** Patrón MVC simple / Estructura modular

---

## 👥 Roles del Sistema

1. **Administrador:** Gestión completa del sistema
2. **Docente:** Captura y publicación de calificaciones
3. **Alumno:** Consulta de calificaciones y notificaciones

---

## 📂 Estructura del Proyecto

```
/calificaciones
├── index.php                      # Página de inicio
├── login.php                      # Página de login
├── logout.php                     # Cierre de sesión
├── config/
│   └── conexion.php              # Configuración PDO para MySQL
├── assets/
│   ├── css/                       # Estilos personalizados
│   ├── js/                        # Scripts JavaScript
│   └── img/                       # Imágenes
├── includes/
│   ├── header.php                # Encabezado común
│   ├── navbar.php                # Barra de navegación
│   └── footer.php                # Pie de página
├── admin/                        # Módulo de administrador
├── docente/                      # Módulo de docente
├── alumno/                       # Módulo de alumno
├── controllers/                  # Controladores
├── models/                       # Modelos de datos
└── database/
    └── sistema_calificaciones.sql # Script SQL completo
```

---

## 🔧 FASE 1: Base de Datos Completa ✅ COMPLETADA

### Descripción
Se ha creado el script SQL completo con todas las tablas necesarias, relaciones y datos de prueba.

### Tablas Creadas

#### 1. **usuarios**
- Almacena todos los usuarios del sistema (admin, docentes, alumnos)
- Campos: id_usuario, nombre, apellido, email, usuario, password, rol, estado, fechas

#### 2. **docentes**
- Información específica de docentes
- Campos: id_docente, id_usuario, número de empleado, departamento, especialidad

#### 3. **alumnos**
- Información específica de alumnos
- Campos: id_alumno, id_usuario, número de matrícula, carrera, semestre

#### 4. **materias**
- Materias o cursos del sistema
- Campos: id_materia, nombre, código, descripción, créditos, semestre

#### 5. **grupos**
- Secciones o grupos de materias
- Campos: id_grupo, id_materia, código, nombre, horario, aula, capacidad

#### 6. **asignaciones_docente**
- Relación docente-materia-grupo
- Permite asignar docentes a materias y grupos específicos

#### 7. **grupo_alumnos**
- Relación muchos a muchos entre alumnos y grupos
- Controla la inscripción de alumnos en grupos

#### 8. **calificaciones**
- Calificaciones de alumnos por unidad o evaluación
- Campos: id_calificacion, id_alumno, id_grupo, id_docente, unidad, calificación, estado

#### 9. **notificaciones**
- Notificaciones para alumnos sobre nuevas calificaciones
- Campos: id_notificacion, id_alumno, id_calificacion, asunto, mensaje, leida

### Características Principales

✅ **Llaves primarias** en todas las tablas
✅ **Llaves foráneas** con restricciones ON DELETE CASCADE
✅ **Tipos de datos** correctamente definidos
✅ **Campos de timestamps** (fecha_creacion, fecha_actualizacion)
✅ **Campos estado** donde es necesario
✅ **Índices** para optimizar consultas
✅ **Datos de prueba** completos:
   - 1 Administrador
   - 2 Docentes
   - 4 Alumnos
   - 4 Materias
   - 4 Grupos
   - Asignaciones y calificaciones de prueba

### Credenciales de Prueba

| Rol | Usuario | Contraseña |
|-----|---------|-----------|
| Administrador | admin | Admin123! |
| Docente 1 | docente1 | Docente123! |
| Docente 2 | docente2 | Docente123! |
| Alumno 1 | alumno1 | Alumno123! |
| Alumno 2 | alumno2 | Alumno123! |
| Alumno 3 | alumno3 | Alumno123! |
| Alumno 4 | alumno4 | Alumno123! |

---

## 📥 Instalación - FASE 1

### Paso 1: Crear la Base de Datos

1. Abre **phpMyAdmin** en `http://localhost/phpmyadmin`
2. En la pestaña SQL, copia el contenido completo del archivo:
   ```
   /calificaciones/database/sistema_calificaciones.sql
   ```
3. Pega el script y ejecuta
4. Verifica que se haya creado la base de datos `sistema_calificaciones`

**Alternativa por línea de comandos:**
```bash
mysql -u root -p < /Applications/XAMPP/xamppfiles/htdocs/calificaciones/database/sistema_calificaciones.sql
```

### Paso 2: Verificar la Base de Datos

En phpMyAdmin, verifica que existan las siguientes tablas:
- usuarios
- docentes
- alumnos
- materias
- grupos
- grupo_alumnos
- asignaciones_docente
- calificaciones
- notificaciones

### Paso 3: Verificar Datos de Prueba

Ejecuta estas consultas para verificar que los datos se insertaron correctamente:

```sql
-- Ver todos los usuarios
SELECT * FROM usuarios;

-- Ver docentes
SELECT u.nombre, d.numero_empleado FROM docentes d
JOIN usuarios u ON d.id_usuario = u.id_usuario;

-- Ver alumnos
SELECT u.nombre, a.numero_matricula FROM alumnos a
JOIN usuarios u ON a.id_usuario = u.id_usuario;

-- Ver materias
SELECT * FROM materias;

-- Ver grupos
SELECT g.nombre_grupo, m.nombre_materia FROM grupos g
JOIN materias m ON g.id_materia = m.id_materia;
```

---

## ✅ Checklist de Fase 1

- [x] Estructura de carpetas creada
- [x] Base de datos diseñada y creada
- [x] 9 tablas con relaciones correctas
- [x] Índices para optimización
- [x] Datos de prueba insertados
- [x] Credenciales de prueba documentadas
- [x] Script SQL completo y funcional

---

## 🚀 Próximas Fases

- **Fase 2:** Conexión a la base de datos usando PDO
- **Fase 3:** Login con PHP, sesiones y validación de roles
- **Fase 4:** Panel principal para cada rol
- **Fase 5:** CRUD de usuarios, docentes, alumnos, materias y grupos
- **Fase 6:** Módulo de asignación de docentes
- **Fase 7:** Captura de calificaciones
- **Fase 8:** Publicación de calificaciones y notificaciones
- **Fase 9:** Consulta de calificaciones y notificaciones para alumnos
- **Fase 10:** Reportes y mejoras

---

## 📝 Notas Importantes

- Las contraseñas están hasheadas usando `password_hash()` con algoritmo bcrypt
- Se utiliza `$2y$10$` (10 rondas de bcrypt) para seguridad
- Todas las contraseñas de prueba están documentadas en el script SQL
- La base de datos usa UTF8MB4 para soportar caracteres especiales
- Se incluyen ON DELETE CASCADE para mantener integridad referencial

---

## 📞 Soporte

Para más información sobre cada fase, revisa la documentación en el archivo README.md

---

**Última actualización:** 26 de abril de 2024
**Estado:** Fase 1 Completada ✅
