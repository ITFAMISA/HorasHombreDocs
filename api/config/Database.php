<?php
// config/Database.php - Configuración y conexiones de base de datos
class Database {
    // Configuración MySQL
    private $mysql_host = "127.0.0.1";
    private $mysql_db = "sistema_produccion";
    private $mysql_user = "root";
    private $mysql_pass = "fami123.";
    private $mysql_charset = "utf8";
    
    // Configuración SQL Server (misma config que la web)
    private $sqlserver_host = "SERV_SYSTEM";
    private $sqlserver_db = "dbProyectManagement";
    private $sqlserver_user = "sa";
    private $sqlserver_pass = "fami123.";
    
    // Instancias de conexión (singleton)
    private static $mysql_instance = null;
    private static $sqlserver_instance = null;
    
    /**
     * Obtener conexión MySQL usando PDO
     */
    public function getMySQLConnection() {
        if (self::$mysql_instance === null) {
            try {
                $dsn = "mysql:host={$this->mysql_host};dbname={$this->mysql_db};charset={$this->mysql_charset}";
                self::$mysql_instance = new PDO($dsn, $this->mysql_user, $this->mysql_pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->mysql_charset}"
                ]);
            } catch(PDOException $e) {
                error_log("Error conexión MySQL: " . $e->getMessage());
                throw new Exception("Error de conexión a MySQL: " . $e->getMessage());
            }
        }
        return self::$mysql_instance;
    }
    
    /**
     * Obtener conexión SQL Server usando PDO con autenticación SQL
     */
    public function getSQLServerConnection() {
        if (self::$sqlserver_instance === null) {
            try {
                // DSN para SQL Server con autenticación SQL
                $dsn = "sqlsrv:Server={$this->sqlserver_host};Database={$this->sqlserver_db};TrustServerCertificate=true";

                self::$sqlserver_instance = new PDO($dsn, $this->sqlserver_user, $this->sqlserver_pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8
                ]);
                
            } catch(PDOException $e) {
                error_log("Error conexión SQL Server: " . $e->getMessage());
                throw new Exception("Error de conexión a SQL Server: " . $e->getMessage());
            }
        }
        return self::$sqlserver_instance;
    }
    
    /**
     * Cerrar conexión MySQL
     */
    public static function closeMySQLConnection() {
        self::$mysql_instance = null;
    }
    
    /**
     * Cerrar conexión SQL Server
     */
    public static function closeSQLServerConnection() {
        self::$sqlserver_instance = null;
    }
    
    /**
     * Cerrar todas las conexiones
     */
    public static function closeAllConnections() {
        self::closeMySQLConnection();
        self::closeSQLServerConnection();
    }
    
    /**
     * Test de conexión MySQL
     */
    public function testMySQLConnection() {
        try {
            $conn = $this->getMySQLConnection();
            $stmt = $conn->query("SELECT 1");
            return [
                'success' => true,
                'message' => 'Conexión MySQL exitosa'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error MySQL: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Test de conexión SQL Server
     */
    public function testSQLServerConnection() {
        try {
            $conn = $this->getSQLServerConnection();
            $stmt = $conn->query("SELECT 1 as test");
            $result = $stmt->fetch();
            
            return [
                'success' => true,
                'message' => 'Conexión SQL Server exitosa',
                'server_info' => [
                    'host' => $this->sqlserver_host,
                    'database' => $this->sqlserver_db,
                    'auth' => 'SQL Authentication'
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error SQL Server: ' . $e->getMessage()
            ];
        }
    }
}