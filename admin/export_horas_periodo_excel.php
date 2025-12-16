<?php
// admin/export_horas_periodo_excel.php
require '../vendor/autoload.php';
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';
require_once '../includes/excel_styles.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Obtener parámetros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$supervisorIds = isset($_GET['supervisor_ids']) && is_array($_GET['supervisor_ids']) ? $_GET['supervisor_ids'] : [];

// Función para obtener reporte de horas por período con reparaciones
function obtenerReporteHorasPeriodo($fechaInicio, $fechaFin, $supervisorIds = []) {
    $conn = connectMySQL();
    if (!$conn) {
        return ['status' => false, 'message' => 'Error al conectar con la base de datos'];
    }
    
    $whereConditions = ["r.fecha BETWEEN ? AND ?"];
    $paramTypes = 'ss';
    $params = [$fechaInicio, $fechaFin];
    
    if (!empty($supervisorIds)) {
        $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
        $whereConditions[] = "r.supervisor_id IN ($placeholders)";
        
        foreach ($supervisorIds as $id) {
            $params[] = $id;
            $paramTypes .= 'i';
        }
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $sql = "SELECT 
                r.fecha,
                rd.ot_codigo,
                COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto,
                SUM(rd.tiempo_ordinario) as tiempo_ordinario,
                SUM(rd.tiempo_extra) as tiempo_extra,
                COUNT(DISTINCT rd.empleado_id) as empleados_trabajando,
                e_sup.nombre_completo as supervisor_nombre,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as tiempo_reparacion
            FROM reporte_detalles rd
            JOIN reportes r ON rd.reporte_id = r.id
            JOIN empleados e_sup ON r.supervisor_id = e_sup.id
            LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
            LEFT JOIN reporte_reparaciones rr ON (r.id = rr.reporte_id AND rd.ot_codigo = rr.ot_codigo)
            WHERE $whereClause
            GROUP BY r.fecha, rd.ot_codigo, otm.es_tiempo_muerto, e_sup.nombre_completo
            ORDER BY r.fecha DESC, rd.ot_codigo ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $datos = [];
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return ['status' => true, 'data' => $datos];
}

// Función para calcular totales con reparaciones
function calcularTotalesGenerales($datos) {
    $totales = [
        'horas_ordinarias' => 0,
        'horas_extra' => 0,
        'tiempo_muerto' => 0,
        'tiempo_reparacion' => 0,
        'total_general' => 0,
        'dias_laborados' => 0
    ];
    
    $fechasUnicas = [];
    
    foreach ($datos as $registro) {
        if ($registro['es_tiempo_muerto']) {
            $totales['tiempo_muerto'] += $registro['tiempo_ordinario'] + $registro['tiempo_extra'];
        } else {
            $totales['horas_ordinarias'] += $registro['tiempo_ordinario'];
            $totales['horas_extra'] += $registro['tiempo_extra'];
        }
        
        // Agregar tiempos de reparación
        $totales['tiempo_reparacion'] += $registro['tiempo_reparacion'];
        
        $fechasUnicas[$registro['fecha']] = true;
    }
    
    $totales['total_general'] = $totales['horas_ordinarias'] + $totales['horas_extra'] + $totales['tiempo_muerto'] + $totales['tiempo_reparacion'];
    $totales['dias_laborados'] = count($fechasUnicas);
    
    return $totales;
}

// Función para formatear tiempo
function formatearTiempoExcel($minutos) {
    $minutos = intval($minutos);
    if ($minutos === 0) return '0';
    
    // Convertir minutos a horas decimales
    $horasDecimal = $minutos / 60;
    return number_format($horasDecimal, 1);
}

// Obtener datos
$resultado = obtenerReporteHorasPeriodo($fechaInicio, $fechaFin, $supervisorIds);
$datos = $resultado['status'] ? $resultado['data'] : [];
$totales = calcularTotalesGenerales($datos);

// Obtener supervisores para mostrar nombres
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];
$nombresSupervisores = [];
if (!empty($supervisorIds)) {
    foreach ($supervisores as $supervisor) {
        if (in_array($supervisor['id'], $supervisorIds)) {
            $nombresSupervisores[] = $supervisor['nombre_completo'];
        }
    }
}

// Preparar nombre del archivo
$nombreArchivo = 'reporte_horas_periodo_' . date('Y-m-d_H-i-s') . '.xlsx';

// Configurar headers de descarga
setExcelDownloadHeaders($nombreArchivo);

// Crear nueva hoja de cálculo
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Horas por Período');
applyConsistentTheme($sheet);

// Configurar título y información del reporte
$currentRow = setDocumentTitle($sheet, 'REPORTE DE HORAS POR PERÍODO', 'M', 1);
$currentRow++; // Espacio

$reportInfo = [
    'Empresa' => 'Fabricaciones y Maquinados para la Industria S.A. de C.V.',
    'Período' => date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)),
    'Supervisores' => !empty($nombresSupervisores) ? implode(', ', $nombresSupervisores) : 'Todos',
    'Fecha de generación' => date('d/m/Y H:i:s')
];

$currentRow = setReportInfo($sheet, $reportInfo, $currentRow);

// Calcular métricas adicionales
$eficiencia = $totales['total_general'] > 0 ? round((($totales['horas_ordinarias'] + $totales['horas_extra']) / $totales['total_general']) * 100, 1) : 0;
$ratioExtra = $totales['horas_ordinarias'] > 0 ? round(($totales['horas_extra'] / $totales['horas_ordinarias']) * 100, 1) : 0;
$tiempoProductivo = $totales['horas_ordinarias'] + $totales['horas_extra'];
$ratioReparacion = $tiempoProductivo > 0 ? round(($totales['tiempo_reparacion'] / $tiempoProductivo) * 100, 1) : 0;

// Configurar sección de totales generales
$summaryStats = [
    'Horas Ordinarias:' => formatTimeForExcel($totales['horas_ordinarias']) . ' (' . 
        ($totales['total_general'] > 0 ? round(($totales['horas_ordinarias'] / $totales['total_general']) * 100, 1) . '%' : '0%') . ')',
    'Horas Extra:' => formatTimeForExcel($totales['horas_extra']) . ' (' . 
        ($totales['total_general'] > 0 ? round(($totales['horas_extra'] / $totales['total_general']) * 100, 1) . '%' : '0%') . ')',
    'Tiempo Muerto:' => formatTimeForExcel($totales['tiempo_muerto']) . ' (' . 
        ($totales['total_general'] > 0 ? round(($totales['tiempo_muerto'] / $totales['total_general']) * 100, 1) . '%' : '0%') . ')',
];

if ($totales['tiempo_reparacion'] > 0) {
    $summaryStats['Tiempo Reparación:'] = formatTimeForExcel($totales['tiempo_reparacion']) . ' (' . 
        ($totales['total_general'] > 0 ? round(($totales['tiempo_reparacion'] / $totales['total_general']) * 100, 1) . '%' : '0%') . ')';
}

$summaryStats['TOTAL GENERAL:'] = formatTimeForExcel($totales['total_general']) . ' (100%)';
$summaryStats['Días Laborados:'] = $totales['dias_laborados'];
$summaryStats['Promedio Diario:'] = ($totales['dias_laborados'] > 0 ? formatTimeForExcel($totales['total_general'] / $totales['dias_laborados']) : '0') . ' hrs';

$specialFormatting = [
    'TOTAL GENERAL:' => ['bold' => true, 'color' => '2C3E50'],
    'Tiempo Reparación:' => ['color' => 'E74C3C']
];

$currentRow = setSummarySection($sheet, 'TOTALES GENERALES', $summaryStats, $currentRow, $specialFormatting);

// Métricas adicionales
$metricsStats = [
    'Eficiencia Operativa:' => $eficiencia . '%',
    'Ratio Extra/Ordinario:' => $ratioExtra . '%',
    'Tiempo Muerto/Día:' => ($totales['dias_laborados'] > 0 ? formatTimeForExcel($totales['tiempo_muerto'] / $totales['dias_laborados']) : '0') . ' hrs',
];

if ($totales['tiempo_reparacion'] > 0) {
    $metricsStats['Tiempo Reparación/Día:'] = ($totales['dias_laborados'] > 0 ? formatTimeForExcel($totales['tiempo_reparacion'] / $totales['dias_laborados']) : '0') . ' hrs';
    $metricsStats['Ratio Reparación/Productivo:'] = $ratioReparacion . '%';
}

$metricsFormatting = [
    'Eficiencia Operativa:' => ['color' => '28A745'],
    'Tiempo Reparación/Día:' => ['color' => 'E74C3C'],
    'Ratio Reparación/Productivo:' => ['color' => 'E74C3C']
];

$currentRow = setSummarySection($sheet, 'MÉTRICAS ADICIONALES', $metricsStats, $currentRow, $metricsFormatting);

// Configurar sección de detalle por fecha y OT
$sheet->setCellValue('A' . $currentRow, 'DETALLE POR FECHA Y OT');
$sheet->getStyle('A' . $currentRow)->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 14,
        'color' => ['rgb' => '2C3E50']
    ]
]);
$currentRow += 2;

// Encabezados de la tabla
$headers = [
    'Fecha',
    'Orden de Trabajo',
    'Tipo',
    'Supervisor', 
    'Empleados',
    'T. Ordinario (h)',
    'T. Extra (h)',
    'T. Reparación (h)',
    'Total (h)',
    'T. Ordinario (min)',
    'T. Extra (min)',
    'T. Reparación (min)',
    'Total (min)'
];

$specialColumns = [
    'repairs' => [7, 11], // T. Reparación (h) y (min)
    'warning' => [2], // Tipo
    'success' => [8, 12] // Total (h) y (min)
];

$columns = setTableHeaders($sheet, $headers, $currentRow, $specialColumns);
$dataStartRow = $currentRow + 1;

// Escribir datos
if (!empty($datos)) {
    foreach ($datos as $registro) {
        $tipoTrabajo = $registro['es_tiempo_muerto'] ? 'Tiempo Muerto' : 'Normal';
        $tiempoOrdinario = !$registro['es_tiempo_muerto'] ? $registro['tiempo_ordinario'] : 0;
        $tiempoExtra = !$registro['es_tiempo_muerto'] ? $registro['tiempo_extra'] : 0;
        $tiempoMuerto = $registro['es_tiempo_muerto'] ? ($registro['tiempo_ordinario'] + $registro['tiempo_extra']) : 0;
        $tiempoReparacion = $registro['tiempo_reparacion'];
        
        $total = $tiempoOrdinario + $tiempoExtra + $tiempoMuerto + $tiempoReparacion;
        
        $rowData = [
            date('d/m/Y', strtotime($registro['fecha'])),
            $registro['ot_codigo'],
            $tipoTrabajo,
            $registro['supervisor_nombre'],
            $registro['empleados_trabajando'],
            $registro['es_tiempo_muerto'] ? '-' : formatTimeForExcel($tiempoOrdinario),
            $registro['es_tiempo_muerto'] ? '-' : formatTimeForExcel($tiempoExtra),
            $tiempoReparacion > 0 ? formatTimeForExcel($tiempoReparacion) : '-',
            $registro['es_tiempo_muerto'] ? formatTimeForExcel($tiempoMuerto) : formatTimeForExcel($total),
            $registro['es_tiempo_muerto'] ? 0 : $tiempoOrdinario,
            $registro['es_tiempo_muerto'] ? 0 : $tiempoExtra,
            $tiempoReparacion,
            $total
        ];
        
        // Formato especial para filas con reparaciones
        $specialFormatting = [];
        if ($tiempoReparacion > 0) {
            $specialFormatting = [
                'bold' => [7, 11], // Columnas de reparación en negrita
                'background' => [7, 11],
                'backgroundColor' => 'FDE7E7'
            ];
        }
        
        // Formato especial para tiempo muerto
        if ($registro['es_tiempo_muerto']) {
            $specialFormatting['color'] = [2]; // Tipo en color especial
            $specialFormatting['textColor'] = 'E74C3C';
        }
        
        formatDataRow($sheet, $rowData, $columns, $dataStartRow, $specialFormatting);
        $dataStartRow++;
    }
} else {
    $sheet->setCellValue('A' . $dataStartRow, 'No se encontraron datos para el período seleccionado');
    $sheet->mergeCells('A' . $dataStartRow . ':M' . $dataStartRow);
    $dataStartRow++;
}

// Fila de totales
$totalesRow = [
    'TOTALES:',
    '',
    '',
    '',
    '',
    formatTimeForExcel($totales['horas_ordinarias']),
    formatTimeForExcel($totales['horas_extra']),
    formatTimeForExcel($totales['tiempo_reparacion']),
    formatTimeForExcel($totales['total_general']),
    $totales['horas_ordinarias'],
    $totales['horas_extra'],
    $totales['tiempo_reparacion'],
    $totales['total_general']
];

$specialFormatting = [
    'bold' => [0, 5, 6, 7, 8, 9, 10, 11, 12], // Toda la fila en negrita
    'background' => [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
    'backgroundColor' => 'E9ECEF'
];

formatDataRow($sheet, $totalesRow, $columns, $dataStartRow, $specialFormatting);

// Aplicar bordes a la tabla
$lastRow = $dataStartRow;
$specialBorders = [];
if ($totales['tiempo_reparacion'] > 0) {
    $specialBorders['H' . ($currentRow) . ':H' . $lastRow] = ['style' => 'medium', 'color' => 'E74C3C'];
    $specialBorders['L' . ($currentRow) . ':L' . $lastRow] = ['style' => 'medium', 'color' => 'E74C3C'];
}

applyTableBorders($sheet, $currentRow, $lastRow, 'M', $specialBorders);

// Generar y enviar el archivo
try {
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
} catch (Exception $e) {
    header_remove();
    header('Content-Type: text/html; charset=utf-8');
    echo "Error al generar el archivo Excel: " . $e->getMessage();
}
exit;