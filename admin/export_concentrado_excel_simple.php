<?php
// admin/export_concentrado_excel_simple.php
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Función para conectar a MySQL directamente
function connectMySQLExport() {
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

// Función para formatear tiempo como decimal para Excel (sin sufijos)
function formatearTiempoExport($minutos) {
    $minutos = intval($minutos);
    
    if ($minutos === 0) return 0;
    
    // Retornar como decimal de horas para facilitar cálculos
    return round($minutos / 60, 2);
}

// Capturar filtros de la URL
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$area = isset($_GET['area']) ? $_GET['area'] : null;
$operadorIds = isset($_GET['operador_ids']) && is_array($_GET['operador_ids']) ? $_GET['operador_ids'] : [];

// Obtener datos del reporte directamente
$conn = connectMySQLExport();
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

if (!empty($operadorIds)) {
    $placeholders = implode(',', array_fill(0, count($operadorIds), '?'));
    $whereConditions[] = "e.id IN ($placeholders)";
    
    foreach ($operadorIds as $id) {
        $params[] = $id;
        $types .= 'i';
    }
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
        COALESCE(SUM(rr.tiempo_reparacion), 0) as total_reparacion,
        COUNT(DISTINCT CASE WHEN rr.id IS NOT NULL THEN rr.ot_codigo END) as reparaciones_realizadas,
        SUM(rd.tiempo_ordinario + rd.tiempo_extra) + COALESCE(SUM(rr.tiempo_reparacion), 0) as total_con_reparacion,
        COUNT(DISTINCT r.fecha) as dias_trabajados,
        COUNT(DISTINCT rd.ot_codigo) as ots_trabajadas,
        GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas
    FROM empleados e
    INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
    INNER JOIN reportes r ON rd.reporte_id = r.id
    LEFT JOIN reporte_reparaciones rr ON (e.id = rr.empleado_id AND r.id = rr.reporte_id)
    $whereClause
    GROUP BY e.id, e.ficha, e.nombre_completo, e.puesto
    ORDER BY total_con_reparacion DESC, e.nombre_completo
";

try {
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $datosReporte = $result->fetch_all(MYSQLI_ASSOC);
    
    // Obtener empleados que SOLO tienen reparaciones (sin tiempo productivo)
    $empleadosExistentes = array_column($datosReporte, 'empleado_id');
    
    if (!empty($empleadosExistentes)) {
        $placeholdersExistentes = implode(',', array_fill(0, count($empleadosExistentes), '?'));
        $whereClauseRep = $whereClause;
        
        // Agregar condición para excluir empleados ya procesados
        if (empty($whereConditions)) {
            $whereClauseRep = "WHERE e.id NOT IN ($placeholdersExistentes)";
        } else {
            $whereClauseRep .= " AND e.id NOT IN ($placeholdersExistentes)";
        }
        
        $querySoloReparaciones = "
            SELECT DISTINCT
                e.id as empleado_id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                0 as total_ordinario,
                0 as total_extra,
                0 as total_general,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as total_reparacion,
                COUNT(DISTINCT rr.ot_codigo) as reparaciones_realizadas,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as total_con_reparacion,
                COUNT(DISTINCT r.fecha) as dias_trabajados,
                COUNT(DISTINCT rr.ot_codigo) as ots_trabajadas,
                GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas
            FROM empleados e
            INNER JOIN reporte_reparaciones rr ON e.id = rr.empleado_id
            INNER JOIN reportes r ON rr.reporte_id = r.id
            $whereClauseRep
            GROUP BY e.id, e.ficha, e.nombre_completo, e.puesto
        ";
        
        $paramsRep = array_merge($params, $empleadosExistentes);
        $typesRep = $types . str_repeat('i', count($empleadosExistentes));
        
        $stmtRep = $conn->prepare($querySoloReparaciones);
        if (!empty($paramsRep)) {
            $stmtRep->bind_param($typesRep, ...$paramsRep);
        }
        $stmtRep->execute();
        $resultRep = $stmtRep->get_result();
        $empleadosSoloReparaciones = $resultRep->fetch_all(MYSQLI_ASSOC);
        
        // Combinar ambos resultados
        $datosReporte = array_merge($datosReporte, $empleadosSoloReparaciones);
        
        // Ordenar por total con reparaciones
        usort($datosReporte, function($a, $b) {
            if ($b['total_con_reparacion'] == $a['total_con_reparacion']) {
                return strcmp($a['nombre_completo'], $b['nombre_completo']);
            }
            return $b['total_con_reparacion'] - $a['total_con_reparacion'];
        });
        
        $stmtRep->close();
    }
    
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
$totalReparacion = array_sum(array_column($datosReporte, 'total_reparacion'));
$totalConReparacion = array_sum(array_column($datosReporte, 'total_con_reparacion'));
$totalReparaciones = array_sum(array_column($datosReporte, 'reparaciones_realizadas'));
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
$sheet->mergeCells('A1:L1');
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
    $sheet->setCellValue('B' . $fila, formatearTiempoExport($totalOrdinario));
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Horas Extra:');
    $sheet->setCellValue('B' . $fila, formatearTiempoExport($totalExtra));
    $fila++;
    
    $sheet->setCellValue('A' . $fila, 'Total Horas Productivas:');
    $sheet->setCellValue('B' . $fila, formatearTiempoExport($totalGeneral));
    $fila++;
    
    if ($totalReparacion > 0) {
        $sheet->setCellValue('A' . $fila, 'Total Tiempo Reparaciones:');
        $sheet->setCellValue('B' . $fila, formatearTiempoExport($totalReparacion));
        $sheet->getStyle('A' . $fila)->getFont()->getColor()->setARGB('FFE74C3C');
        $fila++;
        
        $sheet->setCellValue('A' . $fila, 'Total Horas con Reparaciones:');
        $sheet->setCellValue('B' . $fila, formatearTiempoExport($totalConReparacion));
        $sheet->getStyle('A' . $fila)->getFont()->setBold(true);
        $fila++;
        
        $sheet->setCellValue('A' . $fila, 'Total Reparaciones Realizadas:');
        $sheet->setCellValue('B' . $fila, $totalReparaciones);
        $fila++;
        
        // Calcular métricas adicionales
        $eficiencia = $totalConReparacion > 0 ? round(($totalGeneral / $totalConReparacion) * 100, 1) : 100;
        $ratioReparacion = $totalGeneral > 0 ? round(($totalReparacion / $totalGeneral) * 100, 1) : 0;
        
        $sheet->setCellValue('A' . $fila, 'Eficiencia (Productivo/Total):');
        $sheet->setCellValue('B' . $fila, $eficiencia . '%');
        $fila++;
        
        $sheet->setCellValue('A' . $fila, 'Ratio Reparaciones/Productivo:');
        $sheet->setCellValue('B' . $fila, $ratioReparacion . '%');
        $sheet->getStyle('A' . $fila)->getFont()->getColor()->setARGB('FFE74C3C');
        $fila++;
    } else {
        $sheet->setCellValue('A' . $fila, 'Total Horas:');
        $sheet->setCellValue('B' . $fila, formatearTiempoExport($totalGeneral));
        $sheet->getStyle('A' . $fila)->getFont()->setBold(true);
        $fila++;
    }
    
    $sheet->setCellValue('A' . $fila, 'Total Operadores:');
    $sheet->setCellValue('B' . $fila, $totalOperadores);
    $fila += 2;
}

// Configurar encabezados de la tabla
$sheet->setCellValue('A' . $fila, 'DETALLE POR OPERADOR');
$sheet->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(14);
$fila++;

$columnas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];
$encabezados = ['Ficha', 'Operador', 'Puesto', 'T. Ordinario (h)', 'T. Extra (h)', 'T. Productivo (h)', 'T. Reparación (h)', 'Cant. Reparaciones', 'Total c/Rep. (h)', 'Días Trabajados', 'OTs Trabajadas', 'Áreas'];

// Escribir encabezados
for ($i = 0; $i < count($encabezados); $i++) {
    $sheet->setCellValue($columnas[$i] . $fila, $encabezados[$i]);
    $sheet->getStyle($columnas[$i] . $fila)->getFont()->setBold(true);
    
    // Colores especiales para columnas de reparaciones
    if (in_array($i, [6, 7, 8])) { // T. Reparación, Cant. Reparaciones, Total c/Rep.
        $sheet->getStyle($columnas[$i] . $fila)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE74C3C');
    } else {
        $sheet->getStyle($columnas[$i] . $fila)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4472C4');
    }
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
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempoExport($operador['total_ordinario'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempoExport($operador['total_extra'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempoExport($operador['total_general'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempoExport($operador['total_reparacion'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['reparaciones_realizadas'] ?? 0);
        $sheet->setCellValue($columnas[$col++] . $fila, formatearTiempoExport($operador['total_con_reparacion'] ?? 0));
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['dias_trabajados'] ?? 0);
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['ots_trabajadas'] ?? 0);
        $sheet->setCellValue($columnas[$col++] . $fila, $operador['areas'] ?? '');
        
        // Aplicar formato especial a filas con reparaciones
        if (($operador['total_reparacion'] ?? 0) > 0) {
            // Destacar las columnas de reparaciones
            $sheet->getStyle('G' . $fila)->getFont()->setBold(true);
            $sheet->getStyle('H' . $fila)->getFont()->setBold(true);
            $sheet->getStyle('I' . $fila)->getFont()->setBold(true);
            
            // Color de fondo sutil para filas con reparaciones
            $sheet->getStyle('G' . $fila . ':I' . $fila)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFDE7E7');
        }
        
        $fila++;
    }
} else {
    // Si no hay datos, agregar una fila indicándolo
    $sheet->setCellValue('A' . $fila, 'No se encontraron datos para el período seleccionado');
    $sheet->mergeCells('A' . $fila . ':L' . $fila);
    $fila++;
}

// Ajustar ancho de columnas
for ($i = 0; $i < count($encabezados); $i++) {
    $sheet->getColumnDimension($columnas[$i])->setAutoSize(true);
}

// Aplicar bordes a toda la tabla
$ultimaColumna = $columnas[count($encabezados) - 1]; // Columna L
$filaInicial = $fila - (empty($datosReporte) ? 2 : count($datosReporte) + 1);
$filaFinal = $fila - 1;
if ($filaFinal >= $filaInicial) {
    $rangoTabla = 'A' . $filaInicial . ':' . $ultimaColumna . $filaFinal;
    $sheet->getStyle($rangoTabla)->getBorders()->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);
    
    // Aplicar bordes más gruesos a las columnas de reparaciones
    if (!empty($datosReporte) && array_sum(array_column($datosReporte, 'total_reparacion')) > 0) {
        $rangoReparaciones = 'G' . $filaInicial . ':I' . $filaFinal;
        $sheet->getStyle($rangoReparaciones)->getBorders()->getOutline()
            ->setBorderStyle(Border::BORDER_MEDIUM);
    }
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