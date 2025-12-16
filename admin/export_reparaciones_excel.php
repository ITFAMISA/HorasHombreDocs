<?php
// admin/export_reparaciones_excel.php
require '../vendor/autoload.php'; // This loads functions.php
require_once '../includes/functions_update.php';
require_once '../includes/excel_styles.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

// Obtener parámetros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$supervisorIds = isset($_GET['supervisor_ids']) && is_array($_GET['supervisor_ids']) ? $_GET['supervisor_ids'] : [];

// La función obtenerReporteReparaciones está ahora en functions_update.php

// Obtener datos
$resultado = obtenerReporteReparaciones($fechaInicio, $fechaFin, $supervisorIds);
$datos = $resultado['status'] ? $resultado['data'] : [];

if (empty($datos)) {
    echo "No hay datos de reparaciones para exportar.";
    exit;
}

// Verificar si hay datos con empleados asignados
$hayEmpleadosAsignados = false;
foreach ($datos as $reparacion) {
    if (!empty($reparacion['empleado_id'])) {
        $hayEmpleadosAsignados = true;
        break;
    }
}

// Crear nueva hoja de cálculo
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Reporte Reparaciones');
applyConsistentTheme($sheet);

// Configurar nombre del archivo
$nombreArchivo = 'reporte_reparaciones_' . date('Y-m-d_H-i-s') . '.xlsx';

// Configurar título y información del reporte
$tituloColumnas = $hayEmpleadosAsignados ? 'L' : 'I';
$titulo = 'REPORTE DE REPARACIONES' . ($hayEmpleadosAsignados ? ' CON EMPLEADOS ASIGNADOS' : '');
$currentRow = setDocumentTitle($sheet, $titulo, $tituloColumnas, 1);
$currentRow++; // Espacio

$reportInfo = [
    'Período' => date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)),
    'Fecha de generación' => date('d/m/Y H:i:s'),
    'Total de reparaciones' => count($datos)
];

$currentRow = setReportInfo($sheet, $reportInfo, $currentRow);

// Obtener estilos estándar
$styles = getStandardStyles();
$headerStyle = $styles['table_header_primary'];
$totalStyle = [
    'font' => [
        'bold' => true,
        'size' => 11,
        'color' => ['rgb' => '2C3E50']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E3F2FD']
    ]
];
$cellStyle = [
    'font' => [
        'size' => 10
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'DEE2E6']
        ]
    ]
];

// Encabezados (dinámicos según si hay empleados asignados)
$row = 5;
if ($hayEmpleadosAsignados) {
    $headers = [
        'A' => 'FECHA REPORTE',
        'B' => 'SUPERVISOR',
        'C' => 'FICHA SUP.',
        'D' => 'ÁREA',
        'E' => 'ORDEN DE TRABAJO',
        'F' => 'EQUIPO',
        'G' => 'TIEMPO TOTAL (MIN)',
        'H' => 'TIEMPO TOTAL (HORAS)',
        'I' => 'EMPLEADO ASIGNADO',
        'J' => 'FICHA EMP.',
        'K' => 'TIEMPO ASIGNADO (MIN)',
        'L' => 'DESCRIPCIÓN'
    ];
} else {
    $headers = [
        'A' => 'FECHA REPORTE',
        'B' => 'SUPERVISOR',
        'C' => 'FICHA',
        'D' => 'ÁREA',
        'E' => 'ORDEN DE TRABAJO',
        'F' => 'EQUIPO',
        'G' => 'TIEMPO REPARACIÓN (MIN)',
        'H' => 'TIEMPO REPARACIÓN (HORAS)',
        'I' => 'DESCRIPCIÓN'
    ];
}

foreach ($headers as $col => $header) {
    $sheet->setCellValue($col . $row, $header);
}

// Aplicar estilo a encabezados
$headerRange = 'A' . $row . ':' . ($hayEmpleadosAsignados ? 'L' : 'I') . $row;
$sheet->getStyle($headerRange)->applyFromArray($headerStyle);

// Datos
$row++;
$totalMinutos = 0;
$reparacionesContadas = [];

foreach ($datos as $reparacion) {
    // Evitar contar el mismo tiempo múltiples veces si hay múltiples empleados
    $reparacionKey = $reparacion['reporte_id'] . '_' . $reparacion['ot_codigo'] . '_' . $reparacion['tiempo_reparacion'];
    if (!isset($reparacionesContadas[$reparacionKey])) {
        $totalMinutos += $reparacion['tiempo_reparacion'];
        $reparacionesContadas[$reparacionKey] = true;
    }
    
    $horas = round($reparacion['tiempo_reparacion'] / 60, 2);
    
    $sheet->setCellValue('A' . $row, date('d/m/Y', strtotime($reparacion['fecha'])));
    $sheet->setCellValue('B' . $row, $reparacion['supervisor_nombre']);
    $sheet->setCellValue('C' . $row, $reparacion['supervisor_ficha']);
    $sheet->setCellValue('D' . $row, $reparacion['area']);
    $sheet->setCellValue('E' . $row, $reparacion['ot_codigo']);
    $sheet->setCellValue('F' . $row, $reparacion['nombre_equipo'] ?: 'Sin especificar');
    $sheet->setCellValue('G' . $row, $reparacion['tiempo_reparacion']);
    $sheet->setCellValue('H' . $row, number_format($horas, 2));
    
    if ($hayEmpleadosAsignados) {
        // Información del empleado asignado
        if (!empty($reparacion['empleado_id'])) {
            $sheet->setCellValue('I' . $row, $reparacion['empleado_nombre']);
            $sheet->setCellValue('J' . $row, $reparacion['empleado_ficha']);
            $sheet->setCellValue('K' . $row, $reparacion['tiempo_asignado'] ?: 0);
        } else {
            $sheet->setCellValue('I' . $row, 'Reparación general');
            $sheet->setCellValue('J' . $row, '-');
            $sheet->setCellValue('K' . $row, '-');
        }
        $sheet->setCellValue('L' . $row, $reparacion['descripcion'] ?: 'Sin descripción');
    } else {
        $sheet->setCellValue('I' . $row, $reparacion['descripcion'] ?: 'Sin descripción');
    }
    
    $row++;
}

// Fila de totales
$totalHoras = round($totalMinutos / 60, 2);
$sheet->setCellValue('A' . $row, 'TOTALES:');
$sheet->setCellValue('G' . $row, $totalMinutos);
$sheet->setCellValue('H' . $row, number_format($totalHoras, 2));

// Aplicar estilos a la fila de totales
$totalRange = 'A' . $row . ':' . ($hayEmpleadosAsignados ? 'L' : 'I') . $row;
$sheet->getStyle($totalRange)->applyFromArray($totalStyle);

// Aplicar estilos a los datos
$dataRange = 'A6:' . ($hayEmpleadosAsignados ? 'L' : 'I') . ($row - 1);
$sheet->getStyle($dataRange)->applyFromArray($cellStyle);

// Ajustar ancho de columnas
$sheet->getColumnDimension('A')->setWidth(12);  // Fecha
$sheet->getColumnDimension('B')->setWidth(25);  // Supervisor
$sheet->getColumnDimension('C')->setWidth(8);   // Ficha
$sheet->getColumnDimension('D')->setWidth(15);  // Área
$sheet->getColumnDimension('E')->setWidth(15);  // OT
$sheet->getColumnDimension('F')->setWidth(30);  // Equipo
$sheet->getColumnDimension('G')->setWidth(12);  // Minutos
$sheet->getColumnDimension('H')->setWidth(12);  // Horas

if ($hayEmpleadosAsignados) {
    $sheet->getColumnDimension('I')->setWidth(25);  // Empleado
    $sheet->getColumnDimension('J')->setWidth(8);   // Ficha empleado
    $sheet->getColumnDimension('K')->setWidth(12);  // Tiempo asignado
    $sheet->getColumnDimension('L')->setWidth(40);  // Descripción
} else {
    $sheet->getColumnDimension('I')->setWidth(40);  // Descripción
}

// Preparar descarga
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>