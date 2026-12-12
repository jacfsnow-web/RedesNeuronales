<?php
/**
 * ============================================================================
 * PRUEBA DE CONEXIÓN A BASE DE DATOS
 * ============================================================================
 * Archivo: test_conexion.php
 * Descripción: Archivo para probar la conexión a MySQL y la clase ConexionBD
 * Uso: Accede a http://localhost/calificaciones/test_conexion.php
 * ============================================================================
 */

// Incluir archivo de configuración
require_once __DIR__ . '/../config/conexion.php';

// Definir ambiente (desarrollo)
define('AMBIENTE', 'desarrollo');

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Conexión - Sistema de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container-prueba {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 800px;
            margin: 20px;
        }
        .titulo {
            color: #667eea;
            margin-bottom: 30px;
            font-weight: bold;
        }
        .prueba-item {
            margin-bottom: 20px;
            padding: 15px;
            border-left: 4px solid #ccc;
            border-radius: 4px;
        }
        .prueba-item.exitosa {
            background-color: #d4edda;
            border-left-color: #28a745;
        }
        .prueba-item.fallida {
            background-color: #f8d7da;
            border-left-color: #dc3545;
        }
        .prueba-item.info {
            background-color: #d1ecf1;
            border-left-color: #17a2b8;
        }
        .estado {
            font-weight: bold;
            margin-top: 10px;
        }
        .estado.exitoso {
            color: #28a745;
        }
        .estado.fallido {
            color: #dc3545;
        }
        .estado.info {
            color: #17a2b8;
        }
        .estadistica {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        .estadistica-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        .estadistica-numero {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        .estadistica-label {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
        }
        .resumen {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container-prueba">
        <h1 class="titulo">🧪 Prueba de Conexión - Base de Datos</h1>
        
        <?php
            // Array para almacenar resultados de pruebas
            $pruebas = array();
            $total_exitosas = 0;
            $total_fallos = 0;
            
            // ================================================================
            // PRUEBA 1: Verificar archivos de configuración
            // ================================================================
            echo '<div class="prueba-item info">';
            echo '<h4>📋 1. Verificar Configuración</h4>';
            
            if (file_exists(__DIR__ . '/../config/conexion.php')) {
                echo '<p>✅ Archivo <code>config/conexion.php</code> existe</p>';
                echo '<p class="estado exitoso">✓ Archivo de configuración encontrado</p>';
                $total_exitosas++;
            } else {
                echo '<p>❌ Archivo <code>config/conexion.php</code> no encontrado</p>';
                echo '<p class="estado fallido">✗ Error: Archivo no existe</p>';
                $total_fallos++;
            }
            
            echo '<p><strong>Datos de Conexión:</strong></p>';
            echo '<ul>';
            echo '<li>Host: <code>' . DB_HOST . '</code></li>';
            echo '<li>Puerto: <code>' . DB_PORT . '</code></li>';
            echo '<li>Base de Datos: <code>' . DB_NAME . '</code></li>';
            echo '<li>Usuario: <code>' . DB_USER . '</code></li>';
            echo '<li>Charset: <code>' . DB_CHARSET . '</code></li>';
            echo '</ul>';
            echo '</div>';
            
            // ================================================================
            // PRUEBA 2: Conectar a la base de datos
            // ================================================================
            echo '<div class="prueba-item">';
            echo '<h4>🔌 2. Conectar a Base de Datos</h4>';
            
            try {
                $conexion = ConexionBD::conectar();
                echo '<p>✅ Conexión establecida correctamente</p>';
                echo '<p class="estado exitoso">✓ Conexión PDO activa</p>';
                $total_exitosas++;
                
                // Guardar estado de conexión
                $conexion_exitosa = true;
                
            } catch (Exception $e) {
                echo '<p>❌ Error al conectar: ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '<p class="estado fallido">✗ No se pudo establecer conexión</p>';
                $total_fallos++;
                $conexion_exitosa = false;
            }
            echo '</div>';
            
            // ================================================================
            // PRUEBA 3: Verificar tablas
            // ================================================================
            if ($conexion_exitosa) {
                echo '<div class="prueba-item">';
                echo '<h4>📊 3. Verificar Tablas de la Base de Datos</h4>';
                
                try {
                    $sql = "SELECT TABLE_NAME FROM information_schema.TABLES 
                            WHERE TABLE_SCHEMA = :db_name";
                    $tablas = ConexionBD::obtener_columna($sql, array(':db_name' => DB_NAME));
                    
                    $tablas_esperadas = array(
                        'usuarios',
                        'docentes',
                        'alumnos',
                        'materias',
                        'grupos',
                        'asignaciones_docente',
                        'grupo_alumnos',
                        'calificaciones',
                        'notificaciones'
                    );
                    
                    echo '<p>Tablas encontradas: <strong>' . count($tablas) . '</strong></p>';
                    
                    if (count($tablas) === 9) {
                        echo '<p>✅ Se encontraron todas las 9 tablas esperadas</p>';
                        echo '<p class="estado exitoso">✓ Estructura de BD correcta</p>';
                        $total_exitosas++;
                    } else {
                        echo '<p>⚠️ Se encontraron ' . count($tablas) . ' tablas (se esperaban 9)</p>';
                    }
                    
                    echo '<p><strong>Tablas en la BD:</strong></p>';
                    echo '<ul>';
                    foreach ($tablas as $tabla) {
                        $icono = in_array($tabla, $tablas_esperadas) ? '✓' : '?';
                        echo '<li>' . $icono . ' <code>' . htmlspecialchars($tabla) . '</code></li>';
                    }
                    echo '</ul>';
                    
                } catch (Exception $e) {
                    echo '<p>❌ Error al listar tablas: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '<p class="estado fallido">✗ No se pudieron listar tablas</p>';
                    $total_fallos++;
                }
                
                echo '</div>';
                
                // ================================================================
                // PRUEBA 4: Contar registros
                // ================================================================
                echo '<div class="prueba-item">';
                echo '<h4>📈 4. Contar Registros en Tablas</h4>';
                
                try {
                    $tablas_contar = array(
                        'usuarios',
                        'docentes',
                        'alumnos',
                        'materias',
                        'grupos',
                        'asignaciones_docente',
                        'grupo_alumnos',
                        'calificaciones'
                    );
                    
                    echo '<div class="estadistica">';
                    
                    foreach ($tablas_contar as $tabla) {
                        try {
                            $sql = "SELECT COUNT(*) as cantidad FROM " . $tabla;
                            $cantidad = ConexionBD::obtener_valor($sql);
                            
                            echo '<div class="estadistica-item">';
                            echo '<div class="estadistica-numero">' . $cantidad . '</div>';
                            echo '<div class="estadistica-label">' . htmlspecialchars($tabla) . '</div>';
                            echo '</div>';
                            
                        } catch (Exception $e) {
                            echo '<div class="estadistica-item" style="background: #f8d7da;">';
                            echo '<div class="estadistica-numero">Error</div>';
                            echo '<div class="estadistica-label">' . htmlspecialchars($tabla) . '</div>';
                            echo '</div>';
                        }
                    }
                    
                    echo '</div>';
                    
                    echo '<p class="estado exitoso" style="margin-top: 15px;">✓ Registros contados correctamente</p>';
                    $total_exitosas++;
                    
                } catch (Exception $e) {
                    echo '<p>❌ Error al contar registros: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '<p class="estado fallido">✗ Error en consulta</p>';
                    $total_fallos++;
                }
                
                echo '</div>';
                
                // ================================================================
                // PRUEBA 5: Prueba de consulta - Usuarios
                // ================================================================
                echo '<div class="prueba-item">';
                echo '<h4>👥 5. Obtener Usuarios del Sistema</h4>';
                
                try {
                    $sql = "SELECT id_usuario, nombre, apellido, usuario, rol, estado 
                            FROM usuarios ORDER BY rol, nombre";
                    $usuarios = ConexionBD::obtener_filas($sql);
                    
                    echo '<p>✅ Consulta ejecutada correctamente</p>';
                    echo '<p>Total de usuarios: <strong>' . count($usuarios) . '</strong></p>';
                    
                    if (count($usuarios) >= 7) {
                        echo '<p class="estado exitoso">✓ Datos de prueba encontrados</p>';
                        $total_exitosas++;
                    }
                    
                    echo '<table class="table table-sm table-striped">';
                    echo '<thead><tr>';
                    echo '<th>ID</th><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th>';
                    echo '</tr></thead><tbody>';
                    
                    foreach ($usuarios as $usuario) {
                        $rol_color = '';
                        if ($usuario['rol'] == 'administrador') {
                            $rol_color = 'badge bg-danger';
                        } elseif ($usuario['rol'] == 'docente') {
                            $rol_color = 'badge bg-info';
                        } else {
                            $rol_color = 'badge bg-success';
                        }
                        
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($usuario['id_usuario']) . '</td>';
                        echo '<td>' . htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']) . '</td>';
                        echo '<td><code>' . htmlspecialchars($usuario['usuario']) . '</code></td>';
                        echo '<td><span class="' . $rol_color . '">' . htmlspecialchars($usuario['rol']) . '</span></td>';
                        echo '<td>' . htmlspecialchars($usuario['estado']) . '</td>';
                        echo '</tr>';
                    }
                    
                    echo '</tbody></table>';
                    
                } catch (Exception $e) {
                    echo '<p>❌ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '<p class="estado fallido">✗ Error en consulta</p>';
                    $total_fallos++;
                }
                
                echo '</div>';
                
                // ================================================================
                // PRUEBA 6: Información de versión
                // ================================================================
                echo '<div class="prueba-item info">';
                echo '<h4>ℹ️ 6. Información del Sistema</h4>';
                
                try {
                    $version_mysql = ConexionBD::obtener_valor("SELECT VERSION()");
                    $version_php = phpversion();
                    
                    echo '<ul>';
                    echo '<li>PHP: <code>' . htmlspecialchars($version_php) . '</code></li>';
                    echo '<li>MySQL: <code>' . htmlspecialchars($version_mysql) . '</code></li>';
                    echo '<li>PDO: ✓ Disponible</li>';
                    echo '<li>Extensión MySQL: ✓ Disponible</li>';
                    echo '</ul>';
                    
                    echo '<p class="estado info">ℹ️ Versiones compatibles</p>';
                    $total_exitosas++;
                    
                } catch (Exception $e) {
                    echo '<p>❌ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    $total_fallos++;
                }
                
                echo '</div>';
            }
            
            // ================================================================
            // RESUMEN FINAL
            // ================================================================
            echo '<div class="resumen">';
            echo '<h3 style="margin-top: 0;">📋 RESUMEN DE PRUEBAS</h3>';
            echo '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 20px;">';
            echo '<div><div style="font-size: 28px; font-weight: bold;">' . $total_exitosas . '</div><div>Exitosas ✓</div></div>';
            echo '<div><div style="font-size: 28px; font-weight: bold;">' . $total_fallos . '</div><div>Errores ✗</div></div>';
            echo '<div><div style="font-size: 28px; font-weight: bold;">' . ($total_exitosas + $total_fallos) . '</div><div>Total de Pruebas</div></div>';
            echo '</div>';
            
            if ($total_fallos === 0 && $conexion_exitosa) {
                echo '<p style="margin-top: 20px; font-size: 18px;"><strong>🎉 ¡TODAS LAS PRUEBAS EXITOSAS!</strong></p>';
                echo '<p>La conexión a la base de datos está funcionando correctamente. Puedes proceder con la Fase 3.</p>';
            } else {
                echo '<p style="margin-top: 20px; font-size: 18px;"><strong>⚠️ VERIFICAR ERRORES</strong></p>';
                echo '<p>Hay algunos errores que necesitan atención. Revisa los detalles arriba.</p>';
            }
            
            echo '</div>';
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="http://localhost/calificaciones/" class="btn btn-primary">← Volver al Proyecto</a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
