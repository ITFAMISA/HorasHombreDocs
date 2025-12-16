<?php
// admin/export_horas_operador_concentrado_excel.php
require_once '../includes/functions.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Capturar filtros de la URL
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$area = isset($_GET['area']) ? $_GET['area'] : null;

// Obtener datos del reporte directamente
$conn = connectMySQL();
if (!$conn) {
    die('Error de conexión a la base de datos');
}

$whereConditions = [];
$params = [];
$types = '';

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

if ($area) {
    $whereConditions[] = "r.area = ?";
    $params[] = $area;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$query = "
    SELECT 
        e.id as empleado_id,
        e.ficha,
        e.nombre_completo,
        e.puesto,
        SUM(rd.tiempo_ordinario) as total_ordinario,
        SUM(rd.tiempo_extra) as total_extra,
        SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_general,
        COUNT(DISTINCT r.fecha) as dias_trabajados,
        COUNT(DISTINCT rd.ot_codigo) as ots_trabajadas,
        GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas
    FROM empleados e
    INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
    INNER JOIN reportes r ON rd.reporte_id = r.id
    $whereClause
    GROUP BY e.id, e.ficha, e.nombre_completo, e.puesto
    ORDER BY total_general DESC, e.nombre_completo
";

try {
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $datosReporte = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    die('Error al obtener reporte: ' . $e->getMessage());
} finally {
    if ($conn) {
        $conn->close();
    }
}

// Calcular estadísticas generales
$totalOrdinario = array_sum(array_column($datosReporte, 'total_ordinario'));
$totalExtra = array_sum(array_column($datosReporte, 'total_extra'));
$totalGeneral = array_sum(array_column($datosReporte, 'total_general'));
$totalOperadores = count($datosReporte);

// Limpiar cualquier salida previa
if (ob_get_contents()) {
    ob_end_clean();
}

// Crear nombre del archivo
$nombreArchivo = 'concentrado_horas_operadores_' . date('Y-m-d_H-i-s') . '.xlsx';

// Configurar headers para descarga
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');
header('Expires: 0');

// Crear nueva instancia de PhpSpreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Configurar título
$sheet->setCellValue('A1', 'CONCENTRADO DE HORAS HOMBRE POR OPERADOR');
$sheet->mergeCells('A1:J1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Información del reporte
$fila = 3;
$sheet->setCellValue('A' . $fila, 'Período:');
$sheet->setCellValue('B' . $fila, date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)));
$fila++;

if ($area) {
    $sheet->setCellValue('A' . $fila, 'Área:');
    $sheet->setCellValue('B' . $fila, $area);
    $fila++;
}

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
    $sheet->setCellValue('B' . $fila, $totalOperadores);
    $fila += 2;
}

// Configurar encabezados de la tabla
$sheet->setCellValue('A' . $fila, 'DETALLE POR OPERADOR');
$sheet->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(14);
$fila++;

$columnas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
$encabezados = ['Ficha', 'Operador', 'Puesto', 'T. Ordinario', 'T. Extra', 'Total Horas', 'Días Trabajados', 'OTs Trabajadas', 'Áreas'];

// Escribir encabezados
for ($i = 0; $i < count($encabezados); $i++) {
    $sheet->setCellValue($columnas[$i] . $fila, $encabezados[$i]);
    $sheet->getStyle($columnas[$i] . $fila)->getFont()->setBold(true);
    $sheet->getStyle($columnas[$i] . $fila)->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF4472C4');
    $sheet->getStyle($columnas[$i] . $fila)->getFont()->getColor()->setARGB('FFFFFFFF');
}
$fila++;

// Escribir datos
if (!empty($datosReporte)) {
    foreach ($datosReporte as $operador) {
        $col = 0;
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['ficha'] ?? '');
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['nombre_completo'] ?? '');
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['puesto'] ?? '');
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($operador['total_ordinario'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($operador['total_extra'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempo($operador['total_general'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['dias_trabajados'] ?? 0);
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['ots_trabajadas'] ?? 0);
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['areas'] ?? '');
        $fila++;
    }
} else {
    // Si no hay datos, agregar una fila indicándolo
    $sheet->setCellValue('A' . $fila, 'No se encontraron datos para el período seleccionado');
    $sheet->mergeCells('A' . $fila . ':I' . $fila);
    $fila++;
}

// Ajustar ancho de columnas
for ($i = 0; $i < count($encabezados); $i++) {
    $sheet->getColumnDimension($columnas[$i])->setAutoSize(true);
}

// Aplicar bordes a toda la tabla
$ultimaColumna = $columnas[count($encabezados) - 1];
$filaInicial = $fila - (empty($datosReporte) ? 2 : count($datosReporte) + 1);
$filaFinal = $fila - 1;
if ($filaFinal >= $filaInicial) {
    $rangoTabla = 'A' . $filaInicial . ':' . $ultimaColumna . $filaFinal;
    $sheet->getStyle($rangoTabla)->getBorders()->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);
}

// Generar y enviar el archivo
try {
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
} catch (Exception $e) {
    // En caso de error, limpiar headers y mostrar error
    header_remove();
    header('Content-Type: text/html; charset=utf-8');
    echo "Error al generar el archivo Excel: " . $e->getMessage();
}
exit;