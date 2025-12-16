<?php
// admin/get_reporte.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode([
        'status' => false,
        'message' => 'ID de reporte no proporcionado'
    ]);
    exit;
}

try {
    $reporteId = $_GET['id'];
    
    // Verificar si la función V2 existe, si no, usar la original
    if (function_exists('obtenerDetalleReporteV2')) {
        $resultado = obtenerDetalleReporteV2($reporteId);
    } else {
        $resultado = obtenerDetalleReporte($reporteId);
        // Si usamos la versión original, agregar campos faltantes para compatibilidad
        if ($resultado['status'] && isset($resultado['data']['reparaciones'])) {
            foreach ($resultado['data']['reparaciones'] as &$reparacion) {
                if (!isset($reparacion['empleado_nombre'])) {
                    $reparacion['empleado_nombre'] = null;
                    $reparacion['empleado_ficha'] = null;
                }
            }
        }
    }
    
    echo json_encode($resultado);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'message' => 'Error interno del servidor: ' . $e->getMessage(),
        'error_details' => $e->getTraceAsString()
    ]);
}