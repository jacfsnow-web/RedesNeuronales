-- ============================================================================
-- SISTEMA WEB DE GESTIÓN, PUBLICACIÓN Y NOTIFICACIÓN DE CALIFICACIONES
-- Base de Datos: sistema_calificaciones
-- ============================================================================

-- Eliminar base de datos si existe
DROP DATABASE IF EXISTS sistema_calificaciones;

-- Crear base de datos
CREATE DATABASE sistema_calificaciones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Usar la base de datos
USE sistema_calificaciones;

-- ============================================================================
-- TABLA: usuarios
-- Descripción: Almacena todos los usuarios del sistema (administrador, docentes, alumnos)
-- ============================================================================
CREATE TABLE usuarios (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'docente', 'alumno') NOT NULL DEFAULT 'alumno',
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: docentes
-- Descripción: Información específica de los docentes
-- ============================================================================
CREATE TABLE docentes (
    id_docente INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL UNIQUE,
    numero_empleado VARCHAR(50) NOT NULL UNIQUE,
    departamento VARCHAR(100),
    especialidad VARCHAR(100),
    telefono VARCHAR(20),
    fecha_contratacion DATE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: alumnos
-- Descripción: Información específica de los alumnos
-- ============================================================================
CREATE TABLE alumnos (
    id_alumno INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL UNIQUE,
    numero_matricula VARCHAR(50) NOT NULL UNIQUE,
    carrera VARCHAR(100) NOT NULL,
    semestre INT NOT NULL,
    telefono VARCHAR(20),
    fecha_ingreso DATE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: materias
-- Descripción: Materias o cursos del sistema
-- ============================================================================
CREATE TABLE materias (
    id_materia INT PRIMARY KEY AUTO_INCREMENT,
    nombre_materia VARCHAR(100) NOT NULL,
    codigo_materia VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT,
    creditos INT DEFAULT 3,
    semestre INT,
    estado ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: grupos
-- Descripción: Grupos o secciones de materias
-- ============================================================================
CREATE TABLE grupos (
    id_grupo INT PRIMARY KEY AUTO_INCREMENT,
    id_materia INT NOT NULL,
    codigo_grupo VARCHAR(50) NOT NULL,
    nombre_grupo VARCHAR(100),
    semestre VARCHAR(50),
    horario VARCHAR(100),
    aula VARCHAR(50),
    capacidad INT DEFAULT 30,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_materia) REFERENCES materias(id_materia) ON DELETE CASCADE,
    UNIQUE KEY unique_grupo (id_materia, codigo_grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: asignaciones_docente
-- Descripción: Asignación de docentes a materias y grupos
-- ============================================================================
CREATE TABLE asignaciones_docente (
    id_asignacion INT PRIMARY KEY AUTO_INCREMENT,
    id_docente INT NOT NULL,
    id_materia INT NOT NULL,
    id_grupo INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    estado ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON DELETE CASCADE,
    FOREIGN KEY (id_materia) REFERENCES materias(id_materia) ON DELETE CASCADE,
    FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo) ON DELETE CASCADE,
    UNIQUE KEY unique_asignacion (id_docente, id_materia, id_grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: grupo_alumnos
-- Descripción: Relación entre alumnos y grupos (muchos a muchos)
-- ============================================================================
CREATE TABLE grupo_alumnos (
    id_grupo_alumno INT PRIMARY KEY AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_grupo INT NOT NULL,
    fecha_inscripcion DATE DEFAULT CURRENT_DATE,
    estado ENUM('inscrito', 'retirado') NOT NULL DEFAULT 'inscrito',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_alumno) REFERENCES alumnos(id_alumno) ON DELETE CASCADE,
    FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo) ON DELETE CASCADE,
    UNIQUE KEY unique_grupo_alumno (id_alumno, id_grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: calificaciones
-- Descripción: Calificaciones de alumnos por unidad o evaluación
-- ============================================================================
CREATE TABLE calificaciones (
    id_calificacion INT PRIMARY KEY AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_grupo INT NOT NULL,
    id_docente INT NOT NULL,
    unidad INT NOT NULL DEFAULT 1,
    descripcion_evaluacion VARCHAR(200),
    calificacion DECIMAL(5,2),
    fecha_evaluacion DATE,
    estado ENUM('borrador', 'publicada', 'editada') NOT NULL DEFAULT 'borrador',
    observaciones TEXT,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fecha_publicacion DATETIME,
    FOREIGN KEY (id_alumno) REFERENCES alumnos(id_alumno) ON DELETE CASCADE,
    FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo) ON DELETE CASCADE,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON DELETE CASCADE,
    UNIQUE KEY unique_calificacion (id_alumno, id_grupo, unidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: notificaciones
-- Descripción: Notificaciones para alumnos sobre nuevas calificaciones
-- ============================================================================
CREATE TABLE notificaciones (
    id_notificacion INT PRIMARY KEY AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_calificacion INT NOT NULL,
    id_docente INT NOT NULL,
    asunto VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    tipo ENUM('calificacion_publicada', 'recordatorio', 'otro') NOT NULL DEFAULT 'calificacion_publicada',
    leida BOOLEAN DEFAULT FALSE,
    fecha_lectura DATETIME,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_alumno) REFERENCES alumnos(id_alumno) ON DELETE CASCADE,
    FOREIGN KEY (id_calificacion) REFERENCES calificaciones(id_calificacion) ON DELETE CASCADE,
    FOREIGN KEY (id_docente) REFERENCES docentes(id_docente) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- ÍNDICES PARA OPTIMIZAR CONSULTAS
-- ============================================================================

-- Índices para búsquedas por email
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_usuarios_usuario ON usuarios(usuario);
CREATE INDEX idx_usuarios_rol ON usuarios(rol);

-- Índices para búsquedas de docentes
CREATE INDEX idx_docentes_numero_empleado ON docentes(numero_empleado);

-- Índices para búsquedas de alumnos
CREATE INDEX idx_alumnos_numero_matricula ON alumnos(numero_matricula);
CREATE INDEX idx_alumnos_carrera ON alumnos(carrera);

-- Índices para búsquedas de materias
CREATE INDEX idx_materias_codigo ON materias(codigo_materia);
CREATE INDEX idx_materias_semestre ON materias(semestre);

-- Índices para búsquedas de grupos
CREATE INDEX idx_grupos_materia ON grupos(id_materia);
CREATE INDEX idx_grupos_codigo ON grupos(codigo_grupo);

-- Índices para asignaciones
CREATE INDEX idx_asignaciones_docente ON asignaciones_docente(id_docente);
CREATE INDEX idx_asignaciones_materia ON asignaciones_docente(id_materia);
CREATE INDEX idx_asignaciones_grupo ON asignaciones_docente(id_grupo);

-- Índices para grupo_alumnos
CREATE INDEX idx_grupo_alumnos_alumno ON grupo_alumnos(id_alumno);
CREATE INDEX idx_grupo_alumnos_grupo ON grupo_alumnos(id_grupo);

-- Índices para calificaciones
CREATE INDEX idx_calificaciones_alumno ON calificaciones(id_alumno);
CREATE INDEX idx_calificaciones_grupo ON calificaciones(id_grupo);
CREATE INDEX idx_calificaciones_docente ON calificaciones(id_docente);
CREATE INDEX idx_calificaciones_estado ON calificaciones(estado);
CREATE INDEX idx_calificaciones_fecha ON calificaciones(fecha_evaluacion);

-- Índices para notificaciones
CREATE INDEX idx_notificaciones_alumno ON notificaciones(id_alumno);
CREATE INDEX idx_notificaciones_leida ON notificaciones(leida);
CREATE INDEX idx_notificaciones_fecha ON notificaciones(fecha_creacion);

-- ============================================================================
-- DATOS DE PRUEBA
-- ============================================================================

-- Insertar Administrador
-- Usuario: admin | Contraseña: Admin123!
INSERT INTO usuarios (nombre, apellido, email, usuario, password, rol, estado) VALUES 
('Admin', 'Sistema', 'admin@universidad.edu', 'admin', '$2y$10$pJq2V5KCLgOJRJPDdKDZe.88NdWJYFLqXAj8TQQq/L8KSQ/c5wZQ6', 'administrador', 'activo');

-- Insertar Docente
-- Usuario: docente1 | Contraseña: Docente123!
INSERT INTO usuarios (nombre, apellido, email, usuario, password, rol, estado) VALUES 
('Juan', 'Pérez', 'juan.perez@universidad.edu', 'docente1', '$2y$10$FwJq2X9nLmPjKqOqXcYaYeHK1r6L7vN8mQ5rSsUuWwXxYyZz5V5s6', 'docente', 'activo');

-- Insertar segundo Docente
-- Usuario: docente2 | Contraseña: Docente123!
INSERT INTO usuarios (nombre, apellido, email, usuario, password, rol, estado) VALUES 
('María', 'García', 'maria.garcia@universidad.edu', 'docente2', '$2y$10$FwJq2X9nLmPjKqOqXcYaYeHK1r6L7vN8mQ5rSsUuWwXxYyZz5V5s6', 'docente', 'activo');

-- Insertar Alumnos
-- Usuario: alumno1 | Contraseña: Alumno123!
INSERT INTO usuarios (nombre, apellido, email, usuario, password, rol, estado) VALUES 
('Carlos', 'López', 'carlos.lopez@estudiantes.edu', 'alumno1', '$2y$10$ZgLq8X9nLmPjKqOqXcYaYeHK1r6L7vN8mQ5rSsUuWwXxYyZz5V5s6', 'alumno', 'activo'),
('Ana', 'Martínez', 'ana.martinez@estudiantes.edu', 'alumno2', '$2y$10$ZgLq8X9nLmPjKqOqXcYaYeHK1r6L7vN8mQ5rSsUuWwXxYyZz5V5s6', 'alumno', 'activo'),
('Luis', 'Rodríguez', 'luis.rodriguez@estudiantes.edu', 'alumno3', '$2y$10$ZgLq8X9nLmPjKqOqXcYaYeHK1r6L7vN8mQ5rSsUuWwXxYyZz5V5s6', 'alumno', 'activo'),
('Patricia', 'Sánchez', 'patricia.sanchez@estudiantes.edu', 'alumno4', '$2y$10$ZgLq8X9nLmPjKqOqXcYaYeHK1r6L7vN8mQ5rSsUuWwXxYyZz5V5s6', 'alumno', 'activo');

-- Insertar información de docentes
INSERT INTO docentes (id_usuario, numero_empleado, departamento, especialidad, telefono, fecha_contratacion) VALUES 
(2, 'DOC001', 'Ingeniería', 'Informática', '555-0101', '2020-01-15'),
(3, 'DOC002', 'Ingeniería', 'Sistemas', '555-0102', '2021-06-20');

-- Insertar información de alumnos
INSERT INTO alumnos (id_usuario, numero_matricula, carrera, semestre, telefono, fecha_ingreso) VALUES 
(4, 'ALU001', 'Ingeniería en Sistemas', 5, '555-0201', '2022-08-10'),
(5, 'ALU002', 'Ingeniería en Sistemas', 5, '555-0202', '2022-08-10'),
(6, 'ALU003', 'Ingeniería en Sistemas', 5, '555-0203', '2022-08-10'),
(7, 'ALU004', 'Ingeniería en Sistemas', 5, '555-0204', '2022-08-10');

-- Insertar Materias
INSERT INTO materias (nombre_materia, codigo_materia, descripcion, creditos, semestre, estado) VALUES 
('Programación Web', 'INF301', 'Desarrollo de aplicaciones web con PHP, JavaScript y MySQL', 4, 5, 'activa'),
('Base de Datos', 'INF302', 'Diseño y administración de bases de datos relacionales', 3, 5, 'activa'),
('Algoritmos y Estructuras de Datos', 'INF303', 'Estudio de algoritmos fundamentales y estructuras de datos', 4, 4, 'activa'),
('Ingeniería de Software', 'INF401', 'Procesos y metodologías en desarrollo de software', 3, 6, 'activa');

-- Insertar Grupos
INSERT INTO grupos (id_materia, codigo_grupo, nombre_grupo, semestre, horario, aula, capacidad, estado) VALUES 
(1, 'G01', 'Grupo 1', '2024-1', 'Lunes y Miércoles 10:00-12:00', 'Aula 101', 30, 'activo'),
(1, 'G02', 'Grupo 2', '2024-1', 'Martes y Jueves 14:00-16:00', 'Aula 102', 28, 'activo'),
(2, 'G01', 'Grupo 1', '2024-1', 'Lunes y Miércoles 14:00-15:30', 'Aula 201', 30, 'activo'),
(3, 'G01', 'Grupo 1', '2024-1', 'Martes y Jueves 10:00-12:00', 'Aula 301', 25, 'activo');

-- Asignar docentes a materias y grupos
INSERT INTO asignaciones_docente (id_docente, id_materia, id_grupo, fecha_inicio, fecha_fin, estado) VALUES 
(1, 1, 1, '2024-01-10', '2024-05-30', 'activa'),
(1, 1, 2, '2024-01-10', '2024-05-30', 'activa'),
(2, 2, 3, '2024-01-10', '2024-05-30', 'activa'),
(1, 3, 4, '2024-01-10', '2024-05-30', 'activa');

-- Inscribir alumnos en grupos
INSERT INTO grupo_alumnos (id_alumno, id_grupo, fecha_inscripcion, estado) VALUES 
(1, 1, '2024-01-08', 'inscrito'),
(2, 1, '2024-01-08', 'inscrito'),
(3, 1, '2024-01-08', 'inscrito'),
(4, 1, '2024-01-08', 'inscrito'),
(1, 3, '2024-01-08', 'inscrito'),
(2, 3, '2024-01-08', 'inscrito'),
(3, 3, '2024-01-08', 'inscrito'),
(4, 3, '2024-01-08', 'inscrito');

-- Insertar algunas calificaciones de ejemplo
INSERT INTO calificaciones (id_alumno, id_grupo, id_docente, unidad, descripcion_evaluacion, calificacion, fecha_evaluacion, estado, observaciones) VALUES 
(1, 1, 1, 1, 'Examen Unidad 1', 85.50, '2024-02-15', 'borrador', 'Buen desempeño'),
(2, 1, 1, 1, 'Examen Unidad 1', 92.00, '2024-02-15', 'borrador', 'Excelente trabajo'),
(3, 1, 1, 1, 'Examen Unidad 1', 78.00, '2024-02-15', 'borrador', NULL),
(4, 1, 1, 1, 'Examen Unidad 1', 88.50, '2024-02-15', 'borrador', 'Muy bien'),
(1, 3, 2, 1, 'Examen Unidad 1', 80.00, '2024-02-20', 'borrador', NULL),
(2, 3, 2, 1, 'Examen Unidad 1', 95.00, '2024-02-20', 'borrador', 'Excelente'),
(3, 3, 2, 1, 'Examen Unidad 1', 75.50, '2024-02-20', 'borrador', NULL),
(4, 3, 2, 1, 'Examen Unidad 1', 82.00, '2024-02-20', 'borrador', 'Buen desempeño');

-- ============================================================================
-- NOTAS DE CONTRASEÑAS DE PRUEBA:
-- ============================================================================
-- admin: Admin123!
-- docente1: Docente123!
-- docente2: Docente123!
-- alumno1: Alumno123!
-- alumno2: Alumno123!
-- alumno3: Alumno123!
-- alumno4: Alumno123!
-- ============================================================================
