<?php
// includes/db_connect.php
require_once __DIR__ . '/../config/db_config.php';

// Función para conectar a MySQL
function connectMySQL() {
    // Cargar configuración dentro del ámbito de la función
    require __DIR__ . '/../config/db_config.php';
    
    try {
        $conn = new mysqli(
            $mysql_config['host'],
            $mysql_config['user'],
            $mysql_config['password'],
            $mysql_config['database']
        );
        
        if ($conn->connect_error) {
            throw new Exception("Error de conexión MySQL: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        error_log($e->getMessage());
        return false;
    }
}

// Función para conectar a SQL Server
function connectSQLServer() {
    // Cargar configuración dentro del ámbito de la función
    require __DIR__ . '/../config/db_config.php';
    
    // Verificar que la configuración de SQL Server existe
    if (!isset($sqlserver_config) || !is_array($sqlserver_config)) {
        error_log("Configuración de SQL Server no encontrada o inválida");
        return false;
    }
    
    try {
        $connectionInfo = array(
            "Database" => $sqlserver_config['database'],
            "UID" => $sqlserver_config['username'],
            "PWD" => $sqlserver_config['password'],
            "CharacterSet" => "UTF-8"
        );
        
        $conn = sqlsrv_connect($sqlserver_config['server'], $connectionInfo);
        
        if (!$conn) {
            throw new Exception("Error de conexión SQL Server: " . print_r(sqlsrv_errors(), true));
        }
        
        return $conn;
    } catch (Exception $e) {
        error_log($e->getMessage());
        return false;
    }
}

// Cerrar conexión MySQL
function closeMySQL($conn) {
    if ($conn instanceof mysqli) {
        $conn->close();
    }
}

// Cerrar conexión SQL Server
function closeSQLServer($conn) {
    if ($conn) {
        sqlsrv_close($conn);
    }
}