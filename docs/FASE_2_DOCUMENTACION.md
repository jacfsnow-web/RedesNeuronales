---
title: FASE 2 - Conexión a Base de Datos usando PDO
description: Configuración de conexión segura a MySQL con PDO
---

# 🔌 FASE 2: CONEXIÓN A BASE DE DATOS USANDO PDO

## 📌 Objetivo de la Fase

Crear una **conexión segura y reutilizable** a la base de datos MySQL usando **PDO (PHP Data Objects)** con consultas preparadas para prevenir inyección SQL.

---

## ✨ Características Principales

✅ **PDO (PHP Data Objects)** - Abstracción de base de datos
✅ **Consultas Preparadas** - Previene inyección SQL
✅ **Singleton Pattern** - Una sola instancia de conexión
✅ **Manejo de Errores** - Try/catch con excepciones
✅ **Métodos Reutilizables** - obtener_fila(), obtener_filas(), ejecutar()
✅ **UTF8MB4** - Soporta caracteres especiales
✅ **Transacciones** - Manejo de múltiples operaciones atómicas

---

## 📂 Archivos Creados en Fase 2

### 1. config/conexion.php
**Propósito:** Archivo principal de configuración y clase ConexionBD

**Tamaño:** ~8 KB
**Líneas:** 350+

**Contenido:**
- Configuración de credenciales BD
- Clase `ConexionBD` con métodos estáticos
- Métodos de consulta seguros
- Manejo de errores
- Soporte para transacciones

### 2. test_conexion.php
**Propósito:** Archivo de prueba de conexión

**Tamaño:** ~12 KB
**Líneas:** 450+

**Contenido:**
- 6 pruebas automáticas
- Interfaz Bootstrap 5
- Verificación de tablas
- Conteo de registros
- Visualización de usuarios
- Información del sistema

---

## 🔧 CONFIGURACIÓN

### Credenciales de Base de Datos

Archivo: [config/conexion.php](config/conexion.php)

```php
define('DB_HOST', 'localhost');              // Host
define('DB_USER', 'root');                   // Usuario
define('DB_PASS', '');                       // Contraseña (vacía en XAMPP)
define('DB_NAME', 'sistema_calificaciones'); // BD
define('DB_CHARSET', 'utf8mb4');             // Charset
define('DB_PORT', 3306);                     // Puerto
```

### Notas sobre Configuración

⚠️ **Para XAMPP Local:**
- Usuario: `root`
- Contraseña: vacía (`''`)
- Host: `localhost`

⚠️ **Para Producción (cambiar después):**
- Usar credenciales seguras
- Almacenar en archivo `.env` (no en GitHub)
- Usar SSL/TLS para conexión

---

## 📚 CLASE ConexionBD

### Métodos Disponibles

#### 1. conectar()
**Descripción:** Obtener instancia de conexión (Singleton)

```php
// Obtener conexión
$pdo = ConexionBD::conectar();

// Devuelve: PDO object
// Usa Singleton - solo crea una instancia
```

#### 2. ejecutar($sql, $parametros)
**Descripción:** Ejecutar consulta preparada

```php
// Ejemplo: INSERT
$sql = "INSERT INTO usuarios (nombre, usuario, email) VALUES (?, ?, ?)";
$parametros = array('Juan', 'juan123', 'juan@ejemplo.com');
$resultado = ConexionBD::ejecutar($sql, $parametros);

// Ejemplo: UPDATE con parámetros nombrados
$sql = "UPDATE usuarios SET email = :email WHERE id_usuario = :id";
$parametros = array(':email' => 'nuevo@ejemplo.com', ':id' => 1);
ConexionBD::ejecutar($sql, $parametros);

// Devuelve: PDOStatement
```

#### 3. obtener_fila($sql, $parametros)
**Descripción:** Obtener una sola fila

```php
$sql = "SELECT * FROM usuarios WHERE usuario = ?";
$usuario = ConexionBD::obtener_fila($sql, array('admin'));

// Resultado:
// array(
//     'id_usuario' => 1,
//     'nombre' => 'Admin',
//     'usuario' => 'admin',
//     ...
// )
```

#### 4. obtener_filas($sql, $parametros)
**Descripción:** Obtener múltiples filas

```php
$sql = "SELECT * FROM usuarios WHERE rol = ? ORDER BY nombre";
$usuarios = ConexionBD::obtener_filas($sql, array('alumno'));

// Resultado: array de arrays
// array(
//     array('id_usuario' => 4, 'nombre' => 'Carlos', ...),
//     array('id_usuario' => 5, 'nombre' => 'Ana', ...),
//     ...
// )
```

#### 5. obtener_valor($sql, $parametros)
**Descripción:** Obtener un valor único

```php
$sql = "SELECT COUNT(*) FROM usuarios";
$total = ConexionBD::obtener_valor($sql);

// Resultado: 7

$sql = "SELECT email FROM usuarios WHERE id_usuario = ?";
$email = ConexionBD::obtener_valor($sql, array(1));

// Resultado: 'admin@universidad.edu'
```

#### 6. obtener_columna($sql, $parametros, $columna)
**Descripción:** Obtener una columna completa

```php
$sql = "SELECT usuario FROM usuarios ORDER BY usuario";
$usuarios = ConexionBD::obtener_columna($sql);

// Resultado: array('admin', 'alumno1', 'alumno2', ...)
```

#### 7. ultimo_id()
**Descripción:** Obtener ID de última inserción

```php
$sql = "INSERT INTO usuarios (nombre, usuario, email) VALUES (?, ?, ?)";
ConexionBD::ejecutar($sql, array('Nuevo', 'nuevo123', 'nuevo@test.com'));
$id = ConexionBD::ultimo_id();

// Resultado: 8 (siguiente ID disponible)
```

#### 8. Transacciones

```php
// Iniciar transacción
ConexionBD::iniciar_transaccion();

try {
    // Operación 1
    $sql1 = "INSERT INTO usuarios ...";
    ConexionBD::ejecutar($sql1, $parametros1);
    
    // Operación 2
    $sql2 = "UPDATE usuarios ...";
    ConexionBD::ejecutar($sql2, $parametros2);
    
    // Si todo OK, confirmar
    ConexionBD::confirmar_transaccion();
    
} catch (Exception $e) {
    // Si hay error, revertir
    ConexionBD::revertir_transaccion();
    echo "Error: " . $e->getMessage();
}
```

---

## 🛡️ SEGURIDAD

### Prevención de Inyección SQL

✅ **CORRECTO - Usar parámetros:**
```php
// Seguro: parámetros con ?
$sql = "SELECT * FROM usuarios WHERE usuario = ?";
$resultado = ConexionBD::obtener_fila($sql, array($_POST['usuario']));

// Seguro: parámetros nombrados
$sql = "SELECT * FROM usuarios WHERE usuario = :usuario";
$resultado = ConexionBD::obtener_fila($sql, array(':usuario' => $_POST['usuario']));
```

❌ **INCORRECTO - No usar concatenación:**
```php
// INSEGURO - Evitar esto!
$usuario = $_POST['usuario'];
$sql = "SELECT * FROM usuarios WHERE usuario = '$usuario'";
$resultado = ConexionBD::obtener_fila($sql);
```

### Validación de Entrada

```php
// 1. Recibir entrada
$usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';

// 2. Validar
if (empty($usuario) || strlen($usuario) < 3) {
    die('Usuario inválido');
}

// 3. Usar con parámetros
$sql = "SELECT * FROM usuarios WHERE usuario = ?";
$resultado = ConexionBD::obtener_fila($sql, array($usuario));
```

---

## 🧪 PRUEBA DE CONEXIÓN

### Ejecutar Pruebas Automáticas

**URL:** `http://localhost/calificaciones/test_conexion.php`

#### Archivo: test_conexion.php

**6 Pruebas Automáticas:**
1. ✅ Verificar configuración
2. ✅ Conectar a BD
3. ✅ Verificar 9 tablas
4. ✅ Contar registros
5. ✅ Obtener usuarios
6. ✅ Información del sistema

**Características:**
- Interfaz Bootstrap 5
- Colores según resultado (verde/rojo)
- Estadísticas visuales
- Tabla de usuarios

---

## 💡 EJEMPLOS DE USO

### Ejemplo 1: Validar Login

```php
<?php
require_once 'config/conexion.php';

// Obtener datos del formulario
$usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Validar que no estén vacíos
if (empty($usuario) || empty($password)) {
    $error = "Usuario y contraseña requeridos";
} else {
    // Consultar usuario en BD
    $sql = "SELECT id_usuario, password, rol, estado FROM usuarios WHERE usuario = ?";
    $datos = ConexionBD::obtener_fila($sql, array($usuario));
    
    if ($datos) {
        // Verificar contraseña
        if (password_verify($password, $datos['password'])) {
            // Verificar que esté activo
            if ($datos['estado'] === 'activo') {
                $_SESSION['id_usuario'] = $datos['id_usuario'];
                $_SESSION['rol'] = $datos['rol'];
                header('Location: dashboard.php');
            } else {
                $error = "Usuario inactivo";
            }
        } else {
            $error = "Contraseña incorrecta";
        }
    } else {
        $error = "Usuario no encontrado";
    }
}
?>
```

### Ejemplo 2: Obtener Lista de Alumnos

```php
<?php
require_once 'config/conexion.php';

// Obtener ID de grupo desde GET
$id_grupo = isset($_GET['id_grupo']) ? (int)$_GET['id_grupo'] : 0;

if ($id_grupo > 0) {
    // Consulta con JOIN
    $sql = "SELECT a.id_alumno, u.nombre, u.apellido, a.numero_matricula, a.carrera
            FROM alumnos a
            JOIN usuarios u ON a.id_usuario = u.id_usuario
            JOIN grupo_alumnos ga ON a.id_alumno = ga.id_alumno
            WHERE ga.id_grupo = ? AND ga.estado = 'inscrito'
            ORDER BY u.nombre, u.apellido";
    
    $alumnos = ConexionBD::obtener_filas($sql, array($id_grupo));
    
    echo "Total de alumnos: " . count($alumnos);
    
    foreach ($alumnos as $alumno) {
        echo "- " . $alumno['nombre'] . " " . $alumno['apellido'];
    }
}
?>
```

### Ejemplo 3: Insertar Calificación

```php
<?php
require_once 'config/conexion.php';

// Datos del formulario
$id_alumno = isset($_POST['id_alumno']) ? (int)$_POST['id_alumno'] : 0;
$id_grupo = isset($_POST['id_grupo']) ? (int)$_POST['id_grupo'] : 0;
$calificacion = isset($_POST['calificacion']) ? (float)$_POST['calificacion'] : 0;
$unidad = isset($_POST['unidad']) ? (int)$_POST['unidad'] : 1;
$id_docente = $_SESSION['id_docente']; // Asumiendo que está en sesión

// Validar
if ($id_alumno <= 0 || $id_grupo <= 0 || $calificacion < 0 || $calificacion > 100) {
    $error = "Datos inválidos";
} else {
    try {
        // Insertar calificación
        $sql = "INSERT INTO calificaciones 
                (id_alumno, id_grupo, id_docente, unidad, calificacion, estado, fecha_evaluacion)
                VALUES (?, ?, ?, ?, ?, 'borrador', NOW())";
        
        ConexionBD::ejecutar($sql, array($id_alumno, $id_grupo, $id_docente, $unidad, $calificacion));
        
        $id_calificacion = ConexionBD::ultimo_id();
        $exito = "Calificación guardada como borrador (ID: $id_calificacion)";
        
    } catch (Exception $e) {
        $error = "Error al guardar: " . $e->getMessage();
    }
}
?>
```

### Ejemplo 4: Publicar Calificaciones

```php
<?php
require_once 'config/conexion.php';

// Datos
$id_calificacion = isset($_POST['id_calificacion']) ? (int)$_POST['id_calificacion'] : 0;

if ($id_calificacion > 0) {
    try {
        // Iniciar transacción
        ConexionBD::iniciar_transaccion();
        
        // 1. Actualizar calificación a publicada
        $sql1 = "UPDATE calificaciones 
                SET estado = 'publicada', fecha_publicacion = NOW()
                WHERE id_calificacion = ?";
        ConexionBD::ejecutar($sql1, array($id_calificacion));
        
        // 2. Obtener datos de la calificación
        $sql2 = "SELECT id_alumno, id_grupo, id_docente FROM calificaciones WHERE id_calificacion = ?";
        $datos = ConexionBD::obtener_fila($sql2, array($id_calificacion));
        
        // 3. Crear notificación para el alumno
        $sql3 = "INSERT INTO notificaciones 
                (id_alumno, id_calificacion, id_docente, asunto, mensaje, tipo, leida)
                VALUES (?, ?, ?, 'Nueva calificación publicada', 
                        'Tu calificación ha sido publicada. Puedes consultarla ahora.',
                        'calificacion_publicada', FALSE)";
        ConexionBD::ejecutar($sql3, array($datos['id_alumno'], $id_calificacion, $datos['id_docente']));
        
        // 4. Confirmar transacción
        ConexionBD::confirmar_transaccion();
        
        $exito = "Calificación publicada y notificación enviada";
        
    } catch (Exception $e) {
        ConexionBD::revertir_transaccion();
        $error = "Error: " . $e->getMessage();
    }
}
?>
```

---

## 📊 ESTADÍSTICAS

| Métrica | Valor |
|---------|-------|
| Archivos creados | 2 |
| Líneas de código | 800+ |
| Métodos en ConexionBD | 10+ |
| Pruebas automáticas | 6 |
| Documentación | 100% |

---

## ✅ VERIFICACIÓN DE FASE 2

### Checklist

- [ ] Archivo `config/conexion.php` creado
- [ ] Archivo `test_conexion.php` creado
- [ ] Accediste a `http://localhost/calificaciones/test_conexion.php`
- [ ] Todas las 6 pruebas mostraron ✓
- [ ] Se muestra "¡TODAS LAS PRUEBAS EXITOSAS!"
- [ ] Puedes ver los 7 usuarios de prueba
- [ ] Puedes ver conteo de registros por tabla
- [ ] No hay errores de conexión

---

## 🔍 SOLUCIÓN DE PROBLEMAS

### Problema: Error "No such file"
**Solución:** Verificar que `config/conexion.php` esté en la ruta correcta

### Problema: "SQLSTATE[HY000]"
**Solución:** Verificar que MySQL esté corriendo en XAMPP

### Problema: "Access denied for user"
**Solución:** Verificar credenciales en `config/conexion.php` (usuario y contraseña)

### Problema: "Unknown database"
**Solución:** Ejecutar el script SQL de Fase 1 para crear la BD

### Problema: "PDO not installed"
**Solución:** PDO viene por defecto con XAMPP. Reinicia Apache.

---

## 🚀 Próxima Fase: Fase 3

**Tema:** Login con PHP, Sesiones y Validación de Roles

**Qué se creará:**
- `login.php` - Formulario de login
- `logout.php` - Cerrar sesión
- `session_handler.php` - Manejo de sesiones
- `dashboard.php` - Panel principal
- Validación de roles

**Tiempo estimado:** 45-60 minutos

---

## 📚 Referencia de Métodos

```php
// Conectar
$pdo = ConexionBD::conectar();

// SELECT una fila
$fila = ConexionBD::obtener_fila($sql, $params);

// SELECT múltiples filas
$filas = ConexionBD::obtener_filas($sql, $params);

// SELECT un valor
$valor = ConexionBD::obtener_valor($sql, $params);

// SELECT una columna
$columna = ConexionBD::obtener_columna($sql, $params);

// INSERT, UPDATE, DELETE
$resultado = ConexionBD::ejecutar($sql, $params);

// Obtener ID última inserción
$id = ConexionBD::ultimo_id();

// Transacciones
ConexionBD::iniciar_transaccion();
ConexionBD::confirmar_transaccion();
ConexionBD::revertir_transaccion();

// Obtener última consulta (debugging)
$sql = ConexionBD::obtener_ultima_consulta();
```

---

## 📝 Notas Importantes

✅ PDO previene inyección SQL automáticamente
✅ Usar siempre parámetros (?  o :nombre)
✅ Singleton patrón = conexión única
✅ Excepciones manejan errores
✅ UTF8MB4 soporta caracteres especiales
✅ Transacciones para operaciones críticas

---

**FASE 2 - COMPLETADA ✅**

*Sistema Web de Gestión de Calificaciones*
*Última actualización: 26 de abril de 2024*
