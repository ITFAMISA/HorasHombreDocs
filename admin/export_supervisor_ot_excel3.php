<?php
// admin/export_supervisor_ot_excel.php
require_once '../includes/functions_update.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Obtener parámetros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$supervisorIds = isset($_GET['supervisor_ids']) && is_array($_GET['supervisor_ids']) ? $_GET['supervisor_ids'] : [];

// Función para obtener reporte de tiempo por supervisor por orden de trabajo
function obtenerReporteSupervisorOT($fechaInicio, $fechaFin, $supervisorIds = []) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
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
                e.ficha AS supervisor_ficha,
                e.nombre_completo AS supervisor_nombre,
                rd.ot_codigo AS orden_trabajo,
                SUM(rd.tiempo_ordinario) AS total_tiempo_ordinario_minutos,
                SUM(rd.tiempo_extra) AS total_tiempo_extra_minutos,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) AS total_tiempo_minutos,
                ROUND(SUM(rd.tiempo_ordinario + rd.tiempo_extra) / 60.0, 2) AS total_horas,
                COUNT(DISTINCT rd.empleado_id) AS total_empleados,
                COUNT(DISTINCT r.fecha) AS dias_trabajados,
                r.area AS area_trabajo,
                MIN(r.fecha) AS fecha_inicio_trabajo,
                MAX(r.fecha) AS fecha_fin_trabajo,
                COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto
            FROM reportes r
            JOIN empleados e ON r.supervisor_id = e.id
            JOIN reporte_detalles rd ON r.id = rd.reporte_id
            LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
            WHERE $whereClause
            GROUP BY 
                r.supervisor_id, 
                rd.ot_codigo, 
                r.area,
                e.ficha,
                e.nombre_completo,
                otm.es_tiempo_muerto
            ORDER BY 
                e.nombre_completo,
                total_horas DESC,
                rd.ot_codigo";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $datos = [];
    $otsUnicas = [];
    
    // Recolectar datos y OTs únicas
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
        $otsUnicas[$row['orden_trabajo']] = true;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    // Obtener nombres de equipos para todas las OTs de una vez
    $resultadoNombres = obtenerNombresEquiposBatch(array_keys($otsUnicas), false);
    $nombresEquipos = is_array($resultadoNombres) && isset($resultadoNombres['nombres']) ? $resultadoNombres['nombres'] : $resultadoNombres;
    
    // Asignar nombres de equipos a cada registro
    foreach ($datos as &$row) {
        $row['nombre_equipo'] = isset($nombresEquipos[$row['orden_trabajo']]) ? 
                                $nombresEquipos[$row['orden_trabajo']] : null;
    }
    
    return [
        'status' => true,
        'data' => $datos
    ];
}

// Función para calcular totales por supervisor
function calcularTotalesPorSupervisor($datos) {
    $supervisores = [];
    $totalesGenerales = [
        'total_horas' => 0,
        'total_empleados' => 0,
        'total_ots' => 0,
        'total_supervisores' => 0
    ];
    
    foreach ($datos as $registro) {
        $supervisorId = $registro['supervisor_ficha'];
        
        if (!isset($supervisores[$supervisorId])) {
            $supervisores[$supervisorId] = [
                'nombre' => $registro['supervisor_nombre'],
                'total_horas' => 0,
                'total_empleados' => 0,
                'total_ots' => 0,
                'areas' => []
            ];
        }
        
        $supervisores[$supervisorId]['total_horas'] += $registro['total_horas'];
        $supervisores[$supervisorId]['total_empleados'] += $registro['total_empleados'];
        $supervisores[$supervisorId]['total_ots']++;
        $supervisores[$supervisorId]['areas'][$registro['area_trabajo']] = true;
        
        $totalesGenerales['total_horas'] += $registro['total_horas'];
        $totalesGenerales['total_empleados'] += $registro['total_empleados'];
        $totalesGenerales['total_ots']++;
    }
    
    $totalesGenerales['total_supervisores'] = count($supervisores);
    
    return [
        'supervisores' => $supervisores,
        'generales' => $totalesGenerales
    ];
}

// Función para formatear tiempo en Excel
function formatearTiempoExcel($minutos) {
    $minutos = intval($minutos);
    if ($minutos === 0) return '0';
    
    // Convertir minutos a horas decimales
    $horasDecimal = $minutos / 60;
    return number_format($horasDecimal, 1);
}

// Obtener datos
$resultado = obtenerReporteSupervisorOT($fechaInicio, $fechaFin, $supervisorIds);
$datos = $resultado['status'] ? $resultado['data'] : [];

if (empty($datos)) {
    echo "No hay datos para exportar.";
    exit;
}

// Crear matriz de datos para formato cruzado (OTs en filas, Supervisores en columnas)
function crearMatrizCruzada($datos) {
    $matriz = [];
    $supervisores = [];
    $ots = [];
    $otsInfo = []; // Para almacenar información adicional de las OTs
    
    // Recopilar supervisores únicos y OTs únicas
    foreach ($datos as $registro) {
        $supervisores[$registro['supervisor_nombre']] = true;
        $ots[$registro['orden_trabajo']] = true;
        // Almacenar información adicional de la OT
        $otsInfo[$registro['orden_trabajo']] = [
            'codigo' => $registro['orden_trabajo'],
            'nombre_equipo' => $registro['nombre_equipo']
        ];
    }
    
    // Ordenar
    $supervisores = array_keys($supervisores);
    $ots = array_keys($ots);
    sort($supervisores);
    sort($ots);
    
    // Inicializar matriz
    foreach ($ots as $ot) {
        $matriz[$ot] = [];
        foreach ($supervisores as $supervisor) {
            $matriz[$ot][$supervisor] = 0;
        }
    }
    
    // Llenar matriz con datos (SUMANDO para casos donde hay múltiples registros por OT+Supervisor)
    foreach ($datos as $registro) {
        $matriz[$registro['orden_trabajo']][$registro['supervisor_nombre']] += $registro['total_horas'];
    }
    
    return [
        'matriz' => $matriz,
        'supervisores' => $supervisores,
        'ots' => $ots,
        'ots_info' => $otsInfo
    ];
}

$matrizDatos = crearMatrizCruzada($datos);

// Crear nueva hoja de cálculo
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Tiempo por Supervisor OT');

// Estilos
$titleStyle = [
    'font' => ['bold' => true, 'size' => 16],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
];

$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'color' => ['rgb' => 'DC3545'],
    ],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
];

$cellStyle = [
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
];

$totalStyle = [
    'font' => ['bold' => true],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'color' => ['rgb' => 'F8F9FA'],
    ],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
];

// Título
$sheet->setCellValue('A1', 'REPORTE DE TIEMPO POR SUPERVISOR POR ORDEN DE TRABAJO');
$lastCol = Coordinate::stringFromColumnIndex(count($matrizDatos['supervisores']) + 3); // A, B, supervisores, TOTAL
$sheet->mergeCells('A1:' . $lastCol . '1');
$sheet->getStyle('A1')->applyFromArray($titleStyle);

// Información del período
$sheet->setCellValue('A2', 'Período: ' . date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)));
$sheet->setCellValue('A3', 'Generado: ' . date('d/m/Y H:i:s'));

// Encabezados
$row = 5;
$sheet->setCellValue('A' . $row, 'ORDEN DE TRABAJO');
$sheet->setCellValue('B' . $row, 'EQUIPO');
$col = 3; // Empezamos en columna 3 (C) porque A y B ya están usadas
foreach ($matrizDatos['supervisores'] as $supervisor) {
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . $row, $supervisor);
    $col++;
}
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . $row, 'TOTAL');

// Aplicar estilo a encabezados
$lastHeaderCol = Coordinate::stringFromColumnIndex($col);
$headerRange = 'A' . $row . ':' . $lastHeaderCol . $row;
$sheet->getStyle($headerRange)->applyFromArray($headerStyle);

// Datos de la matriz
$row++;
$totalesPorSupervisor = array_fill_keys($matrizDatos['supervisores'], 0);

foreach ($matrizDatos['ots'] as $ot) {
    $sheet->setCellValue('A' . $row, $ot);
    // Agregar el nombre del equipo
    $nombreEquipo = isset($matrizDatos['ots_info'][$ot]['nombre_equipo']) ? $matrizDatos['ots_info'][$ot]['nombre_equipo'] : '';
    $sheet->setCellValue('B' . $row, $nombreEquipo);

    $col = 3; // Empezamos en columna 3 (C)
    $totalOT = 0;

    foreach ($matrizDatos['supervisores'] as $supervisor) {
        $horas = $matrizDatos['matriz'][$ot][$supervisor];
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . $row, $horas > 0 ? number_format($horas, 2) : '');
        $totalesPorSupervisor[$supervisor] += $horas;
        $totalOT += $horas;
        $col++;
    }

    // Total por OT
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . $row, number_format($totalOT, 2));

    $row++;
}

// Fila de totales
$sheet->setCellValue('A' . $row, 'TOTAL');
$sheet->setCellValue('B' . $row, ''); // Celda vacía para el equipo
$col = 3; // Empezamos en columna 3 (C)
$granTotal = 0;

foreach ($matrizDatos['supervisores'] as $supervisor) {
    $total = $totalesPorSupervisor[$supervisor];
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . $row, number_format($total, 2));
    $granTotal += $total;
    $col++;
}

$sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . $row, number_format($granTotal, 2));

// Aplicar estilos a la fila de totales
$lastTotalCol = Coordinate::stringFromColumnIndex($col);
$totalRange = 'A' . $row . ':' . $lastTotalCol . $row;
$sheet->getStyle($totalRange)->applyFromArray($totalStyle);

// Aplicar estilos a los datos
$dataRange = 'A6:' . $lastTotalCol . ($row - 1);
$sheet->getStyle($dataRange)->applyFromArray($cellStyle);

// Ajustar ancho de columnas
$sheet->getColumnDimension('A')->setWidth(20); // Orden de trabajo
$sheet->getColumnDimension('B')->setWidth(30); // Equipo
for ($i = 3; $i <= $col; $i++) {
    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(15);
}

// Preparar descarga
$filename = 'reporte_supervisor_ot_' . date('Y-m-d_H-i-s') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>