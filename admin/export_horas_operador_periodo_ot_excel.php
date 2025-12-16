<?php
// admin/export_horas_operador_periodo_ot_excel.php
require_once '../includes/functions.php';
require_once '../includes/excelfunctions.php';

// Capturar filtros de la URL
$empleadoId = isset($_GET['empleado_id']) ? $_GET['empleado_id'] : null;
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$otCodigo = isset($_GET['ot_codigo']) ? $_GET['ot_codigo'] : null;
$vistaDetalle = isset($_GET['vista']) ? $_GET['vista'] : 'resumen';

// Incluir solo las funciones necesarias sin el HTML
// Función para obtener reporte de horas hombre por operador, período y OT
function obtenerReporteHorasOperadorPeriodoOT($empleadoId = null, $fechaInicio = null, $fechaFin = null, $otCodigo = null) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error de conexión a la base de datos',
            'data' => []
        ];
    }
    
    $whereConditions = [];
    $params = [];
    $types = '';
    
    if ($empleadoId) {
        $whereConditions[] = "e.id = ?";
        $params[] = $empleadoId;
        $types .= 'i';
    }
    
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
    
    if ($otCodigo) {
        $whereConditions[] = "rd.ot_codigo = ?";
        $params[] = $otCodigo;
        $types .= 's';
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $query = "
        SELECT 
            e.id as empleado_id,
            e.ficha,
            e.nombre_completo,
            e.puesto,
            r.fecha,
            r.area,
            rd.ot_codigo,
            rd.tiempo_ordinario,
            rd.tiempo_extra,
            (rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
            s.nombre_completo as supervisor_nombre
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        LEFT JOIN empleados s ON r.supervisor_id = s.id
        $whereClause
        ORDER BY e.nombre_completo, r.fecha, rd.ot_codigo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        return [
            'status' => true,
            'data' => $result->fetch_all(MYSQLI_ASSOC)
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error al obtener reporte: ' . $e->getMessage(),
            'data' => []
        ];
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}

// Función para procesar datos del reporte
function procesarDatosReporte($datos, $vista = 'resumen') {
    if ($vista == 'detalle') {
        return $datos; // Retornar datos sin procesar para vista detalle
    }
    
    // Vista resumen - agrupar por empleado y OT
    $resultado = [];
    
    foreach ($datos as $registro) {
        $key = $registro['empleado_id'] . '_' . $registro['ot_codigo'];
        
        if (!isset($resultado[$key])) {
            $resultado[$key] = [
                'empleado_id' => $registro['empleado_id'],
                'ficha' => $registro['ficha'],
                'nombre_completo' => $registro['nombre_completo'],
                'puesto' => $registro['puesto'],
                'ot_codigo' => $registro['ot_codigo'],
                'total_ordinario' => 0,
                'total_extra' => 0,
                'total_general' => 0,
                'dias_trabajados' => 0,
                'fechas' => [],
                'areas' => [],
                'supervisores' => []
            ];
        }
        
        $resultado[$key]['total_ordinario'] += intval($registro['tiempo_ordinario']);
        $resultado[$key]['total_extra'] += intval($registro['tiempo_extra']);
        $resultado[$key]['total_general'] += intval($registro['tiempo_total']);
        
        // Contar días únicos
        if (!in_array($registro['fecha'], $resultado[$key]['fechas'])) {
            $resultado[$key]['fechas'][] = $registro['fecha'];
            $resultado[$key]['dias_trabajados']++;
        }
        
        // Agregar áreas únicas
        if (!in_array($registro['area'], $resultado[$key]['areas'])) {
            $resultado[$key]['areas'][] = $registro['area'];
        }
        
        // Agregar supervisores únicos
        if (!in_array($registro['supervisor_nombre'], $resultado[$key]['supervisores'])) {
            $resultado[$key]['supervisores'][] = $registro['supervisor_nombre'];
        }
    }
    
    return $resultado;
}

// Obtener datos para el export
$resultadoDatos = obtenerReporteHorasOperadorPeriodoOT($empleadoId, $fechaInicio, $fechaFin, $otCodigo);
$datosOriginales = $resultadoDatos['status'] ? $resultadoDatos['data'] : [];
$datosReporte = procesarDatosReporte($datosOriginales, $vistaDetalle);

// Obtener empleados para mostrar nombres
$resultadoEmpleados = obtenerEmpleados('', '');
$empleados = $resultadoEmpleados['status'] ? $resultadoEmpleados['data'] : [];

// Calcular estadísticas
$totalOrdinario = 0;
$totalExtra = 0;
$totalGeneral = 0;
$totalEmpleados = 0;
$totalOTs = 0;

if ($vistaDetalle == 'resumen') {
    $totalOrdinario = array_sum(array_column($datosReporte, 'total_ordinario'));
    $totalExtra = array_sum(array_column($datosReporte, 'total_extra'));
    $totalGeneral = $totalOrdinario + $totalExtra;
    $totalEmpleados = count(array_unique(array_column($datosOriginales, 'empleado_id')));
    $totalOTs = count(array_unique(array_column($datosOriginales, 'ot_codigo')));
} else {
    foreach ($datosOriginales as $registro) {
        $totalOrdinario += intval($registro['tiempo_ordinario']);
        $totalExtra += intval($registro['tiempo_extra']);
        $totalGeneral += intval($registro['tiempo_total']);
    }
    $totalEmpleados = count(array_unique(array_column($datosOriginales, 'empleado_id')));
    $totalOTs = count(array_unique(array_column($datosOriginales, 'ot_codigo')));
}

// Crear nombre del archivo
$nombreArchivo = 'reporte_horas_operador_periodo_ot_' . date('Y-m-d_H-i-s') . '.xlsx';

// Configurar headers para descarga
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

// Crear nueva instancia de PhpSpreadsheet
$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Configurar título
$sheet->setCellValue('A1', 'REPORTE DE HORAS HOMBRE POR OPERADOR, PERÍODO Y ORDEN DE TRABAJO');
$sheet->mergeCells('A1:L1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

// Información del reporte
$fila = 3;
$sheet->setCellValue('A' . $fila, 'Período:');
$sheet->setCellValue('B' . $fila, date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)));
$fila++;

if ($empleadoId) {
    $empleadoSeleccionado = array_filter($empleados, function($emp) use ($empleadoId) {
        return $emp['id'] == $empleadoId;
    });
    if (!empty($empleadoSeleccionado)) {
        $empleadoSeleccionado = reset($empleadoSeleccionado);
        $sheet->setCellValue('A' . $fila, 'Operador:');
        $sheet->setCellValue('B' . $fila, $empleadoSeleccionado['ficha'] . ' - ' . $empleadoSeleccionado['nombre_completo']);
        $fila++;
    }
}

if ($otCodigo) {
    $sheet->setCellValue('A' . $fila, 'Orden de Trabajo:');
    $sheet->setCellValue('B' . $fila, $otCodigo);
    $fila++;
}

$sheet->setCellValue('A' . $fila, 'Vista:');
$sheet->setCellValue('B' . $fila, ucfirst($vistaDetalle));
$fila++;

$sheet->setCellValue('A' . $fila, 'Fecha de generación:');
$sheet->setCellValue('B' . $fila, date('d/m/Y H:i:s'));
$fila += 2;

// Estadísticas generales
if (!empty($datosReporte)) {
    $sheet->setCellValue('A' . $fila, 'RESUMEN GENERAL');
    $sheet->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(14);
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Horas Ordinarias:');
    $sheet->setCellValue('B' . $fila, formatearTiempo($totalOrdinario));
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Horas Extra:');
    $sheet->setCellValue('B' . $fila, formatearTiempo($totalExtra));
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Horas:');
    $sheet->setCellValue('B' . $fila, formatearTiempo($totalGeneral));
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Operadores:');
    $sheet->setCellValue('B' . $fila, $totalEmpleados);
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total OTs:');
    $sheet->setCellValue('B' . $fila, $totalOTs);
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Registros:');
    $sheet->setCellValue('B' . $fila, count($datosOriginales));
    $fila += 2;
}

// Configurar encabezados de la tabla
$sheet->setCellValue('A' . $fila, 'DETALLE DE REGISTROS');
$sheet->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(14);
$fila++;

$columnas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];
$encabezados = ['Ficha', 'Operador', 'Puesto'];

if ($vistaDetalle == 'detalle') {
    $encabezados = array_merge($encabezados, ['Fecha', 'Área', 'Supervisor', 'OT', 'T. Ordinario', 'T. Extra', 'Total Horas']);
} else {
    $encabezados = array_merge($encabezados, ['OT', 'T. Ordinario', 'T. Extra', 'Total Horas', 'Días Trab.', 'Áreas']);
}

// Escribir encabezados
for ($i = 0; $i < count($encabezados); $i++) {
    $sheet->setCellValue($columnas[$i] . $fila, $encabezados[$i]);
    $sheet->getStyle($columnas[$i] . $fila)->getFont()->setBold(true);
    $sheet->getStyle($columnas[$i] . $fila)->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF4472C4');
    $sheet->getStyle($columnas[$i] . $fila)->getFont()->getColor()->setARGB('FFFFFFFF');
}
$fila++;

// Escribir datos
if (!empty($datosReporte)) {
    if ($vistaDetalle == 'resumen') {
        foreach ($datosReporte as $registro) {
            $col = 0;
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['ficha']);
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['nombre_completo']);
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['puesto']);
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['ot_codigo']);
            $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($registro['total_ordinario']));
            $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($registro['total_extra']));
            $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($registro['total_general']));
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['dias_trabajados']);
            $sheet->setCellValue($columnas[$col++] . $fila, implode(', ', $registro['areas']));
            $fila++;
        }
    } else {
        foreach ($datosReporte as $registro) {
            $col = 0;
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['ficha']);
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['nombre_completo']);
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['puesto']);
            $sheet->setCellValue($columnas[$col++] . $fila, date('d/m/Y', strtotime($registro['fecha'])));
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['area']);
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['supervisor_nombre'] ?: 'N/A');
            $sheet->setCellValue($columnas[$col++] . $fila, $registro['ot_codigo']);
            $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($registro['tiempo_ordinario']));
            $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($registro['tiempo_extra']));
            $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($registro['tiempo_total']));
            $fila++;
        }
    }
}

// Ajustar ancho de columnas
for ($i = 0; $i < count($encabezados); $i++) {
    $sheet->getColumnDimension($columnas[$i])->setAutoSize(true);
}

// Aplicar bordes a toda la tabla
$ultimaColumna = $columnas[count($encabezados) - 1];
$rangoTabla = 'A' . ($fila - count($datosReporte) - 1) . ':' . $ultimaColumna . ($fila - 1);
$sheet->getStyle($rangoTabla)->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

// Generar y enviar el archivo
$writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
$writer->save('php://output');
exit;