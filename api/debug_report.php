<?php
// debug_report.php - Script para debuggear errores de creación de reportes
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/functions.php';
require_once '../api/config/Database.php';
require_once '../api/models/Reporte.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    // Conectar a base de datos
    $db = new Database();
    $mysql = $db->getMySQLConnection();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Conexión a BD exitosa',
        'mysql_connected' => true
    ]);
    
    // Testear creación de reporte simple
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            throw new Exception('No se recibieron datos JSON válidos');
        }
        
        $reporteModel = new Reporte($mysql);
        
        // Log de datos recibidos
        error_log("Datos recibidos para crear reporte: " . json_encode($input));
        
        $resultado = $reporteModel->crear($input);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Reporte creado exitosamente',
            'data' => $resultado
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error en debug_report.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'line' => $e->getLine(),
        'file' => $e->getFile(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>