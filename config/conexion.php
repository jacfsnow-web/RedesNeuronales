<?php
/**
 * ============================================================================
 * CONFIGURACIÓN DE CONEXIÓN A BASE DE DATOS
 * ============================================================================
 * Archivo: config/conexion.php
 * Descripción: Configuración de conexión PDO a MySQL
 * Seguridad: Utiliza consultas preparadas para prevenir inyección SQL
 * ============================================================================
 */

// ============================================================================
// CONFIGURACIÓN DE BASE DE DATOS
// ============================================================================

// Datos de conexión
define('DB_HOST', 'localhost');           // Host del servidor MySQL
define('DB_USER', 'root');                // Usuario MySQL
define('DB_PASS', '');                    // Contraseña MySQL (vacía en XAMPP)
define('DB_NAME', 'sistema_calificaciones'); // Nombre de la base de datos
define('DB_CHARSET', 'utf8mb4');          // Charset para caracteres especiales
define('DB_PORT', 3306);                  // Puerto MySQL

// ============================================================================
// OPCIONES DE CONFIGURACIÓN
// ============================================================================

// Modo de error para PDO (mostrar errores detallados en desarrollo)
define('DB_ERROR_MODE', PDO::ERRMODE_EXCEPTION);

// Opciones de conexión PDO
$opciones_pdo = array(
    PDO::ATTR_ERRMODE => DB_ERROR_MODE,           // Mostrar errores como excepciones
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Retornar datos como array asociativo
    PDO::ATTR_EMULATE_PREPARES => false,          // Usar consultas preparadas reales
    PDO::ATTR_PERSISTENT => false,                // No usar conexiones persistentes
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET // Charset UTF8MB4
);

// ============================================================================
// CLASE CONEXIÓN A BASE DE DATOS
// ============================================================================

class ConexionBD {
    
    /**
     * Instancia de la conexión PDO
     * @var PDO
     */
    private static $instancia = null;
    
    /**
     * Última consulta ejecutada (para debugging)
     * @var string
     */
    private static $ultima_consulta = null;
    
    /**
     * Obtener instancia de conexión (Singleton)
     * Alias de conectar() para compatibilidad con controllers existentes
     * 
     * @return PDO Instancia de conexión a la base de datos
     * @throws Exception Si hay error en la conexión
     */
    public static function obtener_conexion() {
        return self::conectar();
    }
    
    /**
     * Obtener instancia de conexión (Singleton)
     * 
     * @return PDO Instancia de conexión a la base de datos
     * @throws Exception Si hay error en la conexión
     */
    public static function conectar() {
        
        // Si ya existe una instancia, retornarla
        if (self::$instancia !== null) {
            return self::$instancia;
        }
        
        try {
            
            // DSN (Data Source Name)
            $dsn = 'mysql:host=' . DB_HOST . 
                   ';port=' . DB_PORT . 
                   ';dbname=' . DB_NAME;
            
            // Crear conexión PDO
            self::$instancia = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                $GLOBALS['opciones_pdo']
            );
            
            return self::$instancia;
            
        } catch (PDOException $e) {
            
            // Capturar error de conexión
            self::manejar_error($e);
            
        }
    }
    
    /**
     * Ejecutar una consulta preparada
     * 
     * @param string $sql Consulta SQL con placeholders
     * @param array $parametros Parámetros para la consulta
     * @return PDOStatement Objeto con resultado de la consulta
     * @throws Exception Si hay error en la ejecución
     */
    public static function ejecutar($sql, $parametros = array()) {
        
        try {
            
            // Obtener conexión
            $pdo = self::conectar();
            
            // Guardar última consulta (para debugging)
            self::$ultima_consulta = $sql;
            
            // Preparar consulta
            $sentencia = $pdo->prepare($sql);
            
            // Ejecutar con parámetros
            $sentencia->execute($parametros);
            
            return $sentencia;
            
        } catch (PDOException $e) {
            
            self::manejar_error($e);
            
        }
    }
    
    /**
     * Obtener una fila de resultado
     * 
     * @param string $sql Consulta SQL
     * @param array $parametros Parámetros de la consulta
     * @return array|false Fila como array asociativo, o false si no hay resultados
     */
    public static function obtener_fila($sql, $parametros = array()) {
        
        $sentencia = self::ejecutar($sql, $parametros);
        return $sentencia->fetch();
        
    }
    
    /**
     * Obtener todas las filas de resultado
     * 
     * @param string $sql Consulta SQL
     * @param array $parametros Parámetros de la consulta
     * @return array Array de filas como arrays asociativos
     */
    public static function obtener_filas($sql, $parametros = array()) {
        
        $sentencia = self::ejecutar($sql, $parametros);
        return $sentencia->fetchAll();
        
    }
    
    /**
     * Obtener una columna específica
     * 
     * @param string $sql Consulta SQL
     * @param array $parametros Parámetros de la consulta
     * @param int $columna Índice de la columna (default 0)
     * @return array Array con valores de la columna
     */
    public static function obtener_columna($sql, $parametros = array(), $columna = 0) {
        
        $sentencia = self::ejecutar($sql, $parametros);
        return $sentencia->fetchAll(PDO::FETCH_COLUMN, $columna);
        
    }
    
    /**
     * Obtener un valor único
     * 
     * @param string $sql Consulta SQL
     * @param array $parametros Parámetros de la consulta
     * @return mixed Valor de la primera celda, o false si no hay resultado
     */
    public static function obtener_valor($sql, $parametros = array()) {
        
        $sentencia = self::ejecutar($sql, $parametros);
        $fila = $sentencia->fetch();
        
        if ($fila) {
            // Retornar primer valor de la fila
            return reset($fila);
        }
        
        return false;
        
    }
    
    /**
     * Contar filas afectadas por última consulta INSERT, UPDATE, DELETE
     * 
     * @return int Número de filas afectadas
     */
    public static function filas_afectadas() {
        
        // Obtener última consulta ejecutada
        $pdo = self::conectar();
        // Se usa mediante propiedades de PDOStatement
        return self::$filas_afectadas_ultimo ?? 0;
        
    }
    
    /**
     * Obtener el ID de la última fila insertada
     * 
     * @return string ID de la última inserción
     */
    public static function ultimo_id() {
        
        $pdo = self::conectar();
        return $pdo->lastInsertId();
        
    }
    
    /**
     * Iniciar una transacción
     * 
     * @return bool True si se inició correctamente
     */
    public static function iniciar_transaccion() {
        
        try {
            $pdo = self::conectar();
            return $pdo->beginTransaction();
        } catch (PDOException $e) {
            self::manejar_error($e);
            return false;
        }
        
    }
    
    /**
     * Confirmar una transacción
     * 
     * @return bool True si se confirmó correctamente
     */
    public static function confirmar_transaccion() {
        
        try {
            $pdo = self::conectar();
            return $pdo->commit();
        } catch (PDOException $e) {
            self::manejar_error($e);
            return false;
        }
        
    }
    
    /**
     * Revertir una transacción
     * 
     * @return bool True si se revirtió correctamente
     */
    public static function revertir_transaccion() {
        
        try {
            $pdo = self::conectar();
            return $pdo->rollBack();
        } catch (PDOException $e) {
            self::manejar_error($e);
            return false;
        }
        
    }
    
    /**
     * Manejar errores de base de datos
     * 
     * @param PDOException $e Excepción de PDO
     * @throws Exception Lanzar excepción con mensaje de error
     */
    private static function manejar_error(PDOException $e) {
        
        // En desarrollo, mostrar error detallado
        $error = array(
            'mensaje' => 'Error de Base de Datos',
            'detalle' => $e->getMessage(),
            'codigo' => $e->getCode(),
            'archivo' => $e->getFile(),
            'linea' => $e->getLine()
        );
        
        // En producción, registrar error sin mostrar detalles
        if (defined('AMBIENTE') && AMBIENTE === 'produccion') {
            error_log(json_encode($error));
            throw new Exception('Error en la base de datos. Por favor, intenta más tarde.');
        } else {
            // En desarrollo, mostrar detalles
            throw new Exception(
                'Error BD: ' . $e->getMessage() . 
                ' [Código: ' . $e->getCode() . ']'
            );
        }
        
    }
    
    /**
     * Obtener última consulta ejecutada (para debugging)
     * 
     * @return string Última consulta SQL
     */
    public static function obtener_ultima_consulta() {
        return self::$ultima_consulta;
    }
    
    /**
     * Cerrar la conexión
     * 
     * @return void
     */
    public static function desconectar() {
        self::$instancia = null;
    }
    
}

// ============================================================================
// VARIABLES GLOBALES PARA MÉTODOS PDO
// ============================================================================
$opciones_pdo = $opciones_pdo; // Hacer disponible globalmente

?>
