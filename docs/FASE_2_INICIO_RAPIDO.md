---
title: INICIO RÁPIDO - Fase 2
description: Pasos rápidos para probar la conexión PDO
---

# 🚀 INICIO RÁPIDO - FASE 2

## ✅ LO QUE YA TIENES

Desde Fase 1:
- ✅ Base de datos `sistema_calificaciones` creada
- ✅ 9 tablas con datos de prueba
- ✅ 7 usuarios de prueba
- ✅ Credenciales de conexión

## 📦 LO QUE NUEVO EN FASE 2

Nuevos archivos:
- ✅ `config/conexion.php` - Clase ConexionBD
- ✅ `test_conexion.php` - Pruebas automáticas
- ✅ Documentación completa

---

## 🎯 3 PASOS PARA VERIFICAR FASE 2

### PASO 1: Abre el Test de Conexión
```
http://localhost/calificaciones/test_conexion.php
```

### PASO 2: Verifica las Pruebas
Deberías ver 6 pruebas con ✓:
1. ✓ Configuración OK
2. ✓ Conectado a BD
3. ✓ 9 tablas encontradas
4. ✓ Registros contados
5. ✓ Usuarios obtenidos
6. ✓ Sistema OK

### PASO 3: Confirma el Resultado
Deberías ver:
```
🎉 ¡TODAS LAS PRUEBAS EXITOSAS!
```

---

## 🔍 ¿QUÉ DEBE VERSE?

### En test_conexion.php

1. **Configuración**
   - Host: localhost
   - Base de datos: sistema_calificaciones
   - Usuario: root
   - Charset: utf8mb4

2. **Conexión**
   - "✓ Conexión PDO activa"
   - "✓ Estructura de BD correcta"

3. **Tablas**
   - ✓ usuarios
   - ✓ docentes
   - ✓ alumnos
   - ✓ materias
   - ✓ grupos
   - ✓ asignaciones_docente
   - ✓ grupo_alumnos
   - ✓ calificaciones
   - ✓ notificaciones

4. **Estadísticas**
   ```
   7   usuarios
   2   docentes
   4   alumnos
   4   materias
   4   grupos
   4   asignaciones_docente
   8   grupo_alumnos
   8   calificaciones
   ```

5. **Usuarios en Tabla**
   - admin (administrador)
   - docente1 (docente)
   - docente2 (docente)
   - alumno1 (alumno)
   - alumno2 (alumno)
   - alumno3 (alumno)
   - alumno4 (alumno)

---

## 🔧 SI ALGO FALLA

### Error: "No such file or directory"
❌ Problema: `config/conexion.php` no existe
✓ Solución: Verifica que esté en la carpeta config/

### Error: "Connection refused"
❌ Problema: MySQL no está corriendo
✓ Solución: Inicia XAMPP, activa MySQL

### Error: "Unknown database"
❌ Problema: No ejecutaste el script SQL de Fase 1
✓ Solución: Crea la BD con `database/sistema_calificaciones.sql`

### Error: "Access denied"
❌ Problema: Usuario/contraseña incorrectos
✓ Solución: Verifica credenciales en `config/conexion.php`

### Veo tablas pero sin datos
❌ Problema: SQL ejecutado pero sin datos
✓ Solución: Re-ejecuta el script SQL completo (incluye datos)

---

## 📚 ARCHIVOS GENERADOS EN FASE 2

```
calificaciones/
├── config/
│   └── conexion.php              (350+ líneas, Clase ConexionBD)
├── test_conexion.php             (450+ líneas, 6 pruebas)
├── FASE_2_DOCUMENTACION.md       (15 KB, Docs técnicas)
└── FASE_2_RESUMEN.md             (10 KB, Resumen Fase 2)
```

---

## 💡 ¿PARA QUÉ SIRVE?

### config/conexion.php

Proporciona la clase `ConexionBD` con métodos para:

```php
// Obtener datos
ConexionBD::obtener_fila($sql, $params);
ConexionBD::obtener_filas($sql, $params);
ConexionBD::obtener_valor($sql, $params);

// Ejecutar
ConexionBD::ejecutar($sql, $params);

// Transacciones
ConexionBD::iniciar_transaccion();
ConexionBD::confirmar_transaccion();
ConexionBD::revertir_transaccion();
```

**Beneficios:**
- ✅ Consultas preparadas (seguridad)
- ✅ Previene inyección SQL
- ✅ Código limpio y reutilizable
- ✅ Fácil de usar

### test_conexion.php

Archivo de prueba que verifica:
- ✓ Conexión a BD
- ✓ Tablas existen
- ✓ Datos están presentes
- ✓ Sistema es funcional

**Uso:** Solo para desarrollo/debugging

---

## 🎓 EJEMPLO DE USO

### Obtener un usuario

```php
<?php
require_once 'config/conexion.php';

// Obtener usuario por nombre de usuario
$sql = "SELECT * FROM usuarios WHERE usuario = ?";
$usuario = ConexionBD::obtener_fila($sql, array('admin'));

if ($usuario) {
    echo "Hola " . $usuario['nombre'];
} else {
    echo "Usuario no encontrado";
}
?>
```

### Listar todos los alumnos

```php
<?php
require_once 'config/conexion.php';

$sql = "SELECT u.nombre, a.numero_matricula 
        FROM alumnos a
        JOIN usuarios u ON a.id_usuario = u.id_usuario
        ORDER BY u.nombre";

$alumnos = ConexionBD::obtener_filas($sql);

foreach ($alumnos as $alumno) {
    echo $alumno['nombre'] . " - " . $alumno['numero_matricula'] . "\n";
}
?>
```

---

## ✅ CHECKLIST RÁPIDO

- [ ] Visité `test_conexion.php`
- [ ] Veo "Prueba de Conexión" en el título
- [ ] Puedo ver 6 pruebas (verdes con ✓)
- [ ] Se muestra "¡TODAS LAS PRUEBAS EXITOSAS!"
- [ ] Veo tabla con 7 usuarios
- [ ] Se cuentan registros correctamente (7, 2, 4, 4, etc)
- [ ] No hay colores rojos o errores
- [ ] Información de MySQL se muestra

Si todo está ✓, **Fase 2 está funcionando perfecto** 🎉

---

## 🚀 PRÓXIMA FASE: Fase 3

**Tema:** Login y Autenticación

**Lo que viene:**
- Formulario de login
- Validación de credenciales
- Sesiones de usuario
- Protección de páginas
- Dashboard por rol

**Tiempo:** 60 minutos

**Requisitos:** Fase 1 y 2 completadas ✅

---

## 📞 ¿LISTO PARA FASE 3?

Confirma que:
1. ✓ Accediste a `test_conexion.php`
2. ✓ Viste todas las pruebas en verde
3. ✓ Se muestra "¡TODAS LAS PRUEBAS EXITOSAS!"
4. ✓ Puedes ver tabla con 7 usuarios
5. ✓ No hay errores

Si todo está correcto, **¡solicita Fase 3!**

---

## 🎯 RESUMEN FASE 2

| Aspecto | Estado |
|---------|--------|
| Clase ConexionBD | ✅ Creada |
| Métodos de consulta | ✅ Funcionales |
| Pruebas automáticas | ✅ 6 pruebas |
| Documentación | ✅ Completa |
| Seguridad SQL | ✅ Implementada |
| Test de conexión | ✅ Verde |

---

**FASE 2 - COMPLETADA ✅**

→ Próxima: Fase 3 - Login y Autenticación

*Sistema Web de Gestión de Calificaciones*
*Última actualización: 26 de abril de 2024*
