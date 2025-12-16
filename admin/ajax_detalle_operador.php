<?php
// admin/ajax_detalle_operador.php
// Endpoint AJAX para obtener detalle de operador

// Evitar cualquier salida antes del JSON
error_reporting(0);
ini_set('display_errors', 0);

// Limpiar buffer de salida
if (ob_get_level()) {
    ob_end_clean();
}

// Headers para JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

try {
    // Incluir archivos necesarios
    require_once '../includes/functions.php';
    require_once '../includes/functions_update.php';
    
    // Verificar que es una petición POST con los datos necesarios
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['empleado_id'])) {
        throw new Exception('Petición inválida');
    }
    
    // Obtener parámetros
    $empleadoId = intval($_POST['empleado_id']);
    $fechaInicio = isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : null;
    $fechaFin = isset($_POST['fecha_fin']) ? $_POST['fecha_fin'] : null;
    
    if ($empleadoId <= 0) {
        throw new Exception('ID de empleado inválido');
    }
    
    // Función para obtener detalle simplificada
    function obtenerDetalleOperadorSimple($empleadoId, $fechaInicio = null, $fechaFin = null) {
        $conn = connectMySQL();
        if (!$conn) {
            throw new Exception('Error de conexión a la base de datos');
        }
        
        $whereConditions = ["e.id = ?"];
        $params = [$empleadoId];
        $types = 'i';
        
        if ($fechaInicio) {
            $whereConditions[] = "r.fecha >= ?";
            $params[] = $fechaInicio;
            $types .= 's';
        }
        
        if ($fechaFin) {
            $whereConditions[] = "r.fecha <= ?";
            $params[] = $fechaFin;
            $types .= 's';
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        
        // Obtener desglose por OT con reparaciones
        $query = "
            SELECT 
                rd.ot_codigo,
                SUM(rd.tiempo_ordinario) as total_ordinario,
                SUM(rd.tiempo_extra) as total_extra,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_general,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as total_reparacion,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) + COALESCE(SUM(rr.tiempo_reparacion), 0) as total_con_reparacion,
                COUNT(DISTINCT r.fecha) as dias_trabajados,
                COUNT(DISTINCT CASE WHEN rr.id IS NOT NULL THEN r.fecha END) as dias_con_reparacion,
                GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas,
                GROUP_CONCAT(DISTINCT DATE_FORMAT(r.fecha, '%d/%m/%Y') ORDER BY r.fecha SEPARATOR ', ') as fechas_trabajadas,
                CASE WHEN om.es_tiempo_muerto = 1 THEN 'Sí' ELSE 'No' END as es_tiempo_muerto
            FROM empleados e
            INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
            INNER JOIN reportes r ON rd.reporte_id = r.id
            LEFT JOIN reporte_reparaciones rr ON (e.id = rr.empleado_id AND r.id = rr.reporte_id AND rd.ot_codigo = rr.ot_codigo)
            LEFT JOIN ots_manuales om ON rd.ot_codigo = om.codigo
            $whereClause
            GROUP BY rd.ot_codigo, om.es_tiempo_muerto
            ORDER BY total_con_reparacion DESC, rd.ot_codigo
        ";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $desglose = $result->fetch_all(MYSQLI_ASSOC);
        $otsUnicas = [];
        
        // Recolectar OTs únicas para obtener nombres de equipos
        foreach ($desglose as $registro) {
            $otsUnicas[$registro['ot_codigo']] = true;
        }
        
        $stmt->close();
        
        // Intentar obtener nombres de equipos
        $nombresEquipos = [];
        if (!empty($otsUnicas) && function_exists('obtenerNombresEquiposBatch')) {
            try {
                $resultadoNombres = obtenerNombresEquiposBatch(array_keys($otsUnicas), false);
                
                if (is_array($resultadoNombres) && isset($resultadoNombres['nombres'])) {
                    $nombresEquipos = $resultadoNombres['nombres'];
                } else if (is_array($resultadoNombres)) {
                    $nombresEquipos = $resultadoNombres;
                }
            } catch (Exception $e) {
                // Si hay error obteniendo nombres, continuar sin ellos
                error_log("Error obteniendo nombres de equipos: " . $e->getMessage());
            }
        }
        
        // Asignar nombres de equipos a cada registro
        foreach ($desglose as &$registro) {
            $registro['nombre_equipo'] = isset($nombresEquipos[$registro['ot_codigo']]) ? 
                                        $nombresEquipos[$registro['ot_codigo']] : null;
        }
        
        // Obtener información del empleado
        $queryEmpleado = "SELECT ficha, nombre_completo, puesto FROM empleados WHERE id = ?";
        $stmt = $conn->prepare($queryEmpleado);
        $stmt->bind_param('i', $empleadoId);
        $stmt->execute();
        $resultEmpleado = $stmt->get_result();
        $empleado = $resultEmpleado->fetch_assoc();
        
        $conn->close();
        
        return [
            'empleado' => $empleado,
            'desglose' => $desglose
        ];
    }
    
    // Obtener los datos
    $data = obtenerDetalleOperadorSimple($empleadoId, $fechaInicio, $fechaFin);
    
    // Enviar respuesta exitosa
    echo json_encode([
        'status' => true,
        'data' => $data
    ]);
    
} catch (Exception $e) {
    // Enviar respuesta de error
    echo json_encode([
        'status' => false,
        'message' => $e->getMessage(),
        'data' => []
    ]);
}

exit;