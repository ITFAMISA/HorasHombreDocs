<?php
// admin/export_horas_excel.php
require '../vendor/autoload.php';
require_once '../includes/functions.php';
require_once '../includes/excel_styles.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Función para obtener reporte de horas por empleado (misma que en el archivo anterior)
function obtenerReporteHorasEmpleados($empleadoId = null, $fechaInicio = null, $fechaFin = null) {
    global $conn;
    
    $whereConditions = [];
    $params = [];
    
    if ($empleadoId) {
        $whereConditions[] = "e.id = ?";
        $params[] = $empleadoId;
    }
    
    if ($fechaInicio) {
        $whereConditions[] = "r.fecha >= ?";
        $params[] = $fechaInicio;
    }
    
    if ($fechaFin) {
        $whereConditions[] = "r.fecha <= ?";
        $params[] = $fechaFin;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $query = "
        SELECT 
            e.id as empleado_id,
            e.ficha,
            e.nombre_completo,
            e.puesto,
            r.fecha,
            rd.ot_codigo,
            SUM(rd.tiempo_ordinario) as total_tiempo_ordinario,
            SUM(rd.tiempo_extra) as total_tiempo_extra,
            COUNT(DISTINCT r.fecha) as dias_trabajados
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        $whereClause
        GROUP BY e.id, r.fecha, rd.ot_codigo
        ORDER BY e.nombre_completo, r.fecha, rd.ot_codigo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->execute($params);
        } else {
            $stmt->execute();
        }
        
        return [
            'status' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error al obtener reporte: ' . $e->getMessage(),
            'data' => []
        ];
    }
}

// Función para formatear tiempo
function formatearTiempo($minutos) {
    $minutos = intval($minutos);
    
    if ($minutos === 0) return '0';
    
    if ($minutos < 60) {
        return $minutos . ' min';
    } else {
        $horas = floor($minutos / 60);
        $min = $minutos % 60;
        return $min > 0 ? $horas . 'h ' . $min . 'm' : $horas . 'h';
    }
}

// Obtener parámetros
$empleadoId = isset($_GET['empleado_id']) ? $_GET['empleado_id'] : null;
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$agruparPor = isset($_GET['agrupar_por']) ? $_GET['agrupar_por'] : 'empleado';

// Obtener datos
$resultadoDatos = obtenerReporteHorasEmpleados($empleadoId, $fechaInicio, $fechaFin);
$datos = $resultadoDatos['status'] ? $resultadoDatos['data'] : [];

// Preparar nombre del archivo
$nombreArchivo = 'reporte_horas_empleados_' . date('Y-m-d_H-i-s') . '.csv';

// Headers para descarga
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');

// Crear archivo CSV
$output = fopen('php://output', 'w');

// BOM para UTF-8
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Encabezados del CSV
$encabezados = [
    'Ficha',
    'Empleado',
    'Puesto',
    'Fecha',
    'Orden de Trabajo',
    'Tiempo Ordinario (min)',
    'Tiempo Extra (min)',
    'Total Minutos',
    'Tiempo Ordinario (formato)',
    'Tiempo Extra (formato)',
    'Total (formato)',
    'Días Trabajados'
];

fputcsv($output, $encabezados);

// Información del reporte
$infoReporte = [
    'REPORTE DE HORAS POR EMPLEADO',
    'Período: ' . date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)),
    'Generado: ' . date('d/m/Y H:i:s'),
    'Agrupado por: ' . ucfirst($agruparPor),
    ''
];

foreach ($infoReporte as $info) {
    fputcsv($output, [$info]);
}

// Procesar datos según agrupación
if ($agruparPor == 'empleado') {
    // Agrupar por empleado
    $empleadosAgrupados = [];
    
    foreach ($datos as $registro) {
        $empleadoId = $registro['empleado_id'];
        
        if (!isset($empleadosAgrupados[$empleadoId])) {
            $empleadosAgrupados[$empleadoId] = [
                'ficha' => $registro['ficha'],
                'nombre_completo' => $registro['nombre_completo'],
                'puesto' => $registro['puesto'],
                'total_ordinario' => 0,
                'total_extra' => 0,
                'dias_trabajados' => 0,
                'detalles' => []
            ];
        }
        
        $empleadosAgrupados[$empleadoId]['total_ordinario'] += intval($registro['total_tiempo_ordinario']);
        $empleadosAgrupados[$empleadoId]['total_extra'] += intval($registro['total_tiempo_extra']);
        $empleadosAgrupados[$empleadoId]['dias_trabajados'] = max(
            $empleadosAgrupados[$empleadoId]['dias_trabajados'], 
            intval($registro['dias_trabajados'])
        );
        $empleadosAgrupados[$empleadoId]['detalles'][] = $registro;
    }
    
    // Escribir resumen por empleado
    fputcsv($output, ['=== RESUMEN POR EMPLEADO ===']);
    fputcsv($output, ['Ficha', 'Empleado', 'Puesto', 'Total Ordinario', 'Total Extra', 'Total General', 'Días Trabajados']);
    
    foreach ($empleadosAgrupados as $empleado) {
        $totalGeneral = $empleado['total_ordinario'] + $empleado['total_extra'];
        
        fputcsv($output, [
            $empleado['ficha'],
            $empleado['nombre_completo'],
            $empleado['puesto'],
            formatearTiempo($empleado['total_ordinario']),
            formatearTiempo($empleado['total_extra']),
            formatearTiempo($totalGeneral),
            $empleado['dias_trabajados']
        ]);
    }
    
    fputcsv($output, ['']);
    fputcsv($output, ['=== DETALLE POR DÍA Y OT ===']);
    fputcsv($output, $encabezados);
    
    // Escribir detalle
    foreach ($empleadosAgrupados as $empleado) {
        foreach ($empleado['detalles'] as $detalle) {
            $totalMinutos = intval($detalle['total_tiempo_ordinario']) + intval($detalle['total_tiempo_extra']);
            
            fputcsv($output, [
                $detalle['ficha'],
                $detalle['nombre_completo'],
                $detalle['puesto'],
                date('d/m/Y', strtotime($detalle['fecha'])),
                $detalle['ot_codigo'],
                $detalle['total_tiempo_ordinario'],
                $detalle['total_tiempo_extra'],
                $totalMinutos,
                formatearTiempo($detalle['total_tiempo_ordinario']),
                formatearTiempo($detalle['total_tiempo_extra']),
                formatearTiempo($totalMinutos),
                $detalle['dias_trabajados']
            ]);
        }
    }
    
} elseif ($agruparPor == 'fecha') {
    // Agrupar por fecha
    $fechasAgrupadas = [];
    
    foreach ($datos as $registro) {
        $fecha = $registro['fecha'];
        
        if (!isset($fechasAgrupadas[$fecha])) {
            $fechasAgrupadas[$fecha] = [
                'fecha' => $fecha,
                'total_ordinario' => 0,
                'total_extra' => 0,
                'empleados' => [],
                'detalles' => []
            ];
        }
        
        $fechasAgrupadas[$fecha]['total_ordinario'] += intval($registro['total_tiempo_ordinario']);
        $fechasAgrupadas[$fecha]['total_extra'] += intval($registro['total_tiempo_extra']);
        $fechasAgrupadas[$fecha]['empleados'][$registro['empleado_id']] = $registro['nombre_completo'];
        $fechasAgrupadas[$fecha]['detalles'][] = $registro;
    }
    
    // Escribir resumen por fecha
    fputcsv($output, ['=== RESUMEN POR FECHA ===']);
    fputcsv($output, ['Fecha', 'Empleados', 'Total Ordinario', 'Total Extra', 'Total General']);
    
    foreach ($fechasAgrupadas as $fechaData) {
        $totalGeneral = $fechaData['total_ordinario'] + $fechaData['total_extra'];
        
        fputcsv($output, [
            date('d/m/Y', strtotime($fechaData['fecha'])),
            count($fechaData['empleados']) . ' empleados',
            formatearTiempo($fechaData['total_ordinario']),
            formatearTiempo($fechaData['total_extra']),
            formatearTiempo($totalGeneral)
        ]);
    }
    
    fputcsv($output, ['']);
    fputcsv($output, ['=== DETALLE POR EMPLEADO Y OT ===']);
    fputcsv($output, $encabezados);
    
    // Escribir detalle
    foreach ($fechasAgrupadas as $fechaData) {
        foreach ($fechaData['detalles'] as $detalle) {
            $totalMinutos = intval($detalle['total_tiempo_ordinario']) + intval($detalle['total_tiempo_extra']);
            
            fputcsv($output, [
                $detalle['ficha'],
                $detalle['nombre_completo'],
                $detalle['puesto'],
                date('d/m/Y', strtotime($detalle['fecha'])),
                $detalle['ot_codigo'],
                $detalle['total_tiempo_ordinario'],
                $detalle['total_tiempo_extra'],
                $totalMinutos,
                formatearTiempo($detalle['total_tiempo_ordinario']),
                formatearTiempo($detalle['total_tiempo_extra']),
                formatearTiempo($totalMinutos),
                $detalle['dias_trabajados']
            ]);
        }
    }
    
} else { // Agrupar por OT
    // Agrupar por orden de trabajo
    $otsAgrupadas = [];
    
    foreach ($datos as $registro) {
        $otCodigo = $registro['ot_codigo'];
        
        if (!isset($otsAgrupadas[$otCodigo])) {
            $otsAgrupadas[$otCodigo] = [
                'ot_codigo' => $otCodigo,
                'total_ordinario' => 0,
                'total_extra' => 0,
                'empleados' => [],
                'detalles' => []
            ];
        }
        
        $otsAgrupadas[$otCodigo]['total_ordinario'] += intval($registro['total_tiempo_ordinario']);
        $otsAgrupadas[$otCodigo]['total_extra'] += intval($registro['total_tiempo_extra']);
        $otsAgrupadas[$otCodigo]['empleados'][$registro['empleado_id']] = $registro['nombre_completo'];
        $otsAgrupadas[$otCodigo]['detalles'][] = $registro;
    }
    
    // Escribir resumen por OT
    fputcsv($output, ['=== RESUMEN POR ORDEN DE TRABAJO ===']);
    fputcsv($output, ['Orden de Trabajo', 'Empleados', 'Total Ordinario', 'Total Extra', 'Total General']);
    
    foreach ($otsAgrupadas as $otData) {
        $totalGeneral = $otData['total_ordinario'] + $otData['total_extra'];
        
        fputcsv($output, [
            $otData['ot_codigo'],
            count($otData['empleados']) . ' empleados',
            formatearTiempo($otData['total_ordinario']),
            formatearTiempo($otData['total_extra']),
            formatearTiempo($totalGeneral)
        ]);
    }
    
    fputcsv($output, ['']);
    fputcsv($output, ['=== DETALLE POR EMPLEADO Y FECHA ===']);
    fputcsv($output, $encabezados);
    
    // Escribir detalle
    foreach ($otsAgrupadas as $otData) {
        foreach ($otData['detalles'] as $detalle) {
            $totalMinutos = intval($detalle['total_tiempo_ordinario']) + intval($detalle['total_tiempo_extra']);
            
            fputcsv($output, [
                $detalle['ficha'],
                $detalle['nombre_completo'],
                $detalle['puesto'],
                date('d/m/Y', strtotime($detalle['fecha'])),
                $detalle['ot_codigo'],
                $detalle['total_tiempo_ordinario'],
                $detalle['total_tiempo_extra'],
                $totalMinutos,
                formatearTiempo($detalle['total_tiempo_ordinario']),
                formatearTiempo($detalle['total_tiempo_extra']),
                formatearTiempo($totalMinutos),
                $detalle['dias_trabajados']
            ]);
        }
    }
}

// Agregar estadísticas finales
$totalOrdinario = array_sum(array_column($datos, 'total_tiempo_ordinario'));
$totalExtra = array_sum(array_column($datos, 'total_tiempo_extra'));
$totalGeneral = $totalOrdinario + $totalExtra;
$totalEmpleados = count(array_unique(array_column($datos, 'empleado_id')));

fputcsv($output, ['']);
fputcsv($output, ['=== ESTADÍSTICAS GENERALES ===']);
fputcsv($output, ['Total Tiempo Ordinario:', formatearTiempo($totalOrdinario)]);
fputcsv($output, ['Total Tiempo Extra:', formatearTiempo($totalExtra)]);
fputcsv($output, ['Total General:', formatearTiempo($totalGeneral)]);
fputcsv($output, ['Total Empleados:', $totalEmpleados]);
fputcsv($output, ['Período:', date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin))]);

fclose($output);
exit;