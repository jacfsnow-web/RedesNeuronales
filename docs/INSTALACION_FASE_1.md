---
title: INSTALACIÓN FASE 1 - Base de Datos
description: Guía detallada para instalar la base de datos del sistema de calificaciones
---

# 🔧 GUÍA DE INSTALACIÓN - FASE 1: BASE DE DATOS

## 📋 Requisitos Previos

✅ XAMPP instalado y ejecutándose
✅ MySQL activo en XAMPP
✅ phpMyAdmin accesible en `http://localhost/phpmyadmin`
✅ Archivo SQL: `sistema_calificaciones.sql`

---

## ⚙️ OPCIÓN 1: Instalación desde phpMyAdmin (Recomendado para principiantes)

### Paso 1: Acceder a phpMyAdmin
1. Abre tu navegador web
2. Navega a: **http://localhost/phpmyadmin**
3. Deberías ver la interfaz de phpMyAdmin

### Paso 2: Abrir la pestaña SQL
1. En la parte superior, haz clic en la pestaña **"SQL"**
2. Se abrirá un área grande para pegar comandos SQL

### Paso 3: Copiar y pegar el script SQL
1. Abre el archivo: `/Applications/XAMPP/xamppfiles/htdocs/calificaciones/database/sistema_calificaciones.sql`
2. Selecciona TODO el contenido (Ctrl+A o Cmd+A)
3. Copia el contenido (Ctrl+C o Cmd+C)
4. En phpMyAdmin, pega el contenido en el área SQL (Ctrl+V o Cmd+V)

### Paso 4: Ejecutar el script
1. Haz clic en el botón **"Enviar"** (color azul)
2. Espera a que se procese (verás un mensaje de éxito)
3. Debería aparecer un mensaje: "Se han ejecutado 1 consulta con éxito"

### Paso 5: Verificar la instalación
1. En el panel izquierdo de phpMyAdmin, haz clic en el símbolo **"+"** para actualizar
2. O refresca la página (F5)
3. Deberías ver la nueva base de datos: **"sistema_calificaciones"**
4. Expande la base de datos y verifica que aparezcan las 9 tablas

---

## ⚙️ OPCIÓN 2: Instalación desde Terminal/CMD (Para usuarios avanzados)

### Paso 1: Abre la terminal/cmd
- **Mac/Linux:** Abre Terminal
- **Windows:** Abre CMD o PowerShell

### Paso 2: Navega a la carpeta de XAMPP
```bash
cd /Applications/XAMPP/bin
```

### Paso 3: Ejecuta el script SQL
```bash
./mysql -u root < /Applications/XAMPP/xamppfiles/htdocs/calificaciones/database/sistema_calificaciones.sql
```

**Nota:** Si MySQL requiere contraseña, agrega `-p`:
```bash
./mysql -u root -p < /Applications/XAMPP/xamppfiles/htdocs/calificaciones/database/sistema_calificaciones.sql
```

### Paso 4: Verifica el resultado
Deberías ver un resultado similar a:
```
Query OK, 0 rows affected
Query OK, 0 rows affected
...
```

---

## ✅ VERIFICACIÓN DE LA INSTALACIÓN

### Verificar que la base de datos existe

En phpMyAdmin:
1. Haz clic en la base de datos **"sistema_calificaciones"**
2. Verifica que veas estas 9 tablas:
   - [ ] usuarios
   - [ ] docentes
   - [ ] alumnos
   - [ ] materias
   - [ ] grupos
   - [ ] asignaciones_docente
   - [ ] grupo_alumnos
   - [ ] calificaciones
   - [ ] notificaciones

### Verificar datos de prueba

En phpMyAdmin, ve a la pestaña SQL y ejecuta:

```sql
-- 1. Verificar usuarios
SELECT id_usuario, nombre, usuario, rol FROM usuarios;
```

Deberías ver:
- 1 administrador (admin)
- 2 docentes (docente1, docente2)
- 4 alumnos (alumno1, alumno2, alumno3, alumno4)

```sql
-- 2. Verificar docentes
SELECT u.nombre, d.numero_empleado, d.departamento 
FROM docentes d
JOIN usuarios u ON d.id_usuario = u.id_usuario;
```

Deberías ver 2 docentes con sus datos.

```sql
-- 3. Verificar alumnos
SELECT u.nombre, a.numero_matricula, a.carrera, a.semestre
FROM alumnos a
JOIN usuarios u ON a.id_usuario = u.id_usuario;
```

Deberías ver 4 alumnos inscritos en 5º semestre.

```sql
-- 4. Verificar materias
SELECT * FROM materias;
```

Deberías ver 4 materias.

```sql
-- 5. Verificar grupos
SELECT g.codigo_grupo, m.nombre_materia, g.horario, g.aula
FROM grupos g
JOIN materias m ON g.id_materia = m.id_materia;
```

Deberías ver 4 grupos.

```sql
-- 6. Verificar asignaciones de docentes
SELECT u.nombre, m.nombre_materia, g.codigo_grupo
FROM asignaciones_docente a
JOIN docentes d ON a.id_docente = d.id_docente
JOIN usuarios u ON d.id_usuario = u.id_usuario
JOIN materias m ON a.id_materia = m.id_materia
JOIN grupos g ON a.id_grupo = g.id_grupo;
```

Deberías ver 4 asignaciones.

```sql
-- 7. Verificar calificaciones de prueba
SELECT u_alumno.nombre, m.nombre_materia, c.calificacion
FROM calificaciones c
JOIN alumnos a ON c.id_alumno = a.id_alumno
JOIN usuarios u_alumno ON a.id_usuario = u_alumno.id_usuario
JOIN grupos g ON c.id_grupo = g.id_grupo
JOIN materias m ON g.id_materia = m.id_materia;
```

Deberías ver 8 calificaciones de prueba.

---

## 🔐 Credenciales de Prueba

Ahora puedes iniciar sesión con estos usuarios:

### Administrador
- **Usuario:** `admin`
- **Contraseña:** `Admin123!`
- **Acceso:** Panel completo de administración

### Docente 1
- **Usuario:** `docente1`
- **Contraseña:** `Docente123!`
- **Acceso:** Captura y publicación de calificaciones

### Docente 2
- **Usuario:** `docente2`
- **Contraseña:** `Docente123!`
- **Acceso:** Captura y publicación de calificaciones

### Alumnos
- **Usuario:** `alumno1`, `alumno2`, `alumno3`, `alumno4`
- **Contraseña:** `Alumno123!` (igual para todos)
- **Acceso:** Consulta de calificaciones y notificaciones

---

## 🐛 Solución de Problemas

### Problema: "Error en línea X del archivo SQL"

**Solución:**
1. Verifica que el archivo SQL esté completo
2. Asegúrate de copiar TODO el contenido del archivo
3. Intenta nuevamente con la Opción 2 (Terminal)

### Problema: "Base de datos no se crea"

**Solución:**
1. Verifica que MySQL esté ejecutándose en XAMPP
2. En el panel de control de XAMPP, haz clic en "Start" junto a MySQL
3. Espera a que esté completamente iniciado

### Problema: "Acceso denegado a MySQL"

**Solución:**
1. Reinicia XAMPP
2. Asegúrate de que MySQL no esté usando una contraseña (por defecto es vacía)
3. Si tiene contraseña, modifica el comando agregando `-p`

### Problema: "No veo la base de datos en phpMyAdmin"

**Solución:**
1. Refresca la página (F5)
2. Haz clic en el símbolo "+" en el panel izquierdo
3. Cierra y reabre phpMyAdmin

---

## 📊 Estructura de Datos Creada

### Relaciones de Tablas

```
usuarios (1) ──→ (1) docentes
usuarios (1) ──→ (1) alumnos

materias (1) ──→ (M) grupos
grupos (1) ──→ (M) grupo_alumnos
alumnos (1) ──→ (M) grupo_alumnos

docentes (1) ──→ (M) asignaciones_docente
materias (1) ──→ (M) asignaciones_docente
grupos (1) ──→ (M) asignaciones_docente

alumnos (1) ──→ (M) calificaciones
grupos (1) ──→ (M) calificaciones
docentes (1) ──→ (M) calificaciones

alumnos (1) ──→ (M) notificaciones
calificaciones (1) ──→ (M) notificaciones
docentes (1) ──→ (M) notificaciones
```

---

## 📈 Próximos Pasos

Una vez completada la Fase 1:

1. ✅ **Fase 1 completada:** Base de datos creada
2. ⏳ **Fase 2:** Conexión a BD usando PDO
3. ⏳ **Fase 3:** Login y autenticación
4. ⏳ **Fase 4:** Panel principal
5. ⏳ Y más...

---

## 📞 Verificación Final

Marca los ítems que has completado:

- [ ] Base de datos `sistema_calificaciones` creada
- [ ] 9 tablas visibles en phpMyAdmin
- [ ] Datos de prueba insertados (7 usuarios)
- [ ] Puedes ejecutar consultas SELECT sin errores
- [ ] Todas las relaciones de llaves foráneas funcionan
- [ ] Índices creados correctamente

---

**Si todo está marcado ✅, ¡la Fase 1 está lista!**

**Espera la confirmación para continuar con la Fase 2: Conexión PDO**

---

*Documentación Fase 1 - Sistema de Calificaciones Universitarias*
*Última actualización: 26 de abril de 2024*
