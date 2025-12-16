<?php
// admin/export_ot_mensual_excel.php
require '../vendor/autoload.php';
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';
require_once '../includes/excel_styles.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Obtener parámetros
$mesInicio = isset($_GET['mes_inicio']) ? $_GET['mes_inicio'] : date('Y-m');
$mesFin = isset($_GET['mes_fin']) ? $_GET['mes_fin'] : date('Y-m');
$otCodigos = isset($_GET['ot_codigos']) && is_array($_GET['ot_codigos']) ? $_GET['ot_codigos'] : [];

// Convertir meses a fechas para la consulta
$fechaInicio = $mesInicio . '-01';
$fechaFin = date('Y-m-t', strtotime($mesFin . '-01'));

// Obtener datos del reporte
$resultado = obtenerReporteHorasPorOTMensual($fechaInicio, $fechaFin, $otCodigos);
$datos = $resultado['status'] ? $resultado['data'] : [];

// Organizar datos por OT y mes
$datosPorOT = [];
$mesesUnicos = [];
$totalesPorMes = [];

foreach ($datos as $registro) {
    $otCodigo = $registro['ot_codigo'];
    $mes = $registro['mes'];

    if (!isset($datosPorOT[$otCodigo])) {
        $datosPorOT[$otCodigo] = [
            'ot_codigo' => $otCodigo,
            'es_tiempo_muerto' => $registro['es_tiempo_muerto'],
            'meses' => [],
            'total_general' => 0
        ];
    }

    $datosPorOT[$otCodigo]['meses'][$mes] = [
        'tiempo_ordinario' => $registro['tiempo_ordinario'],
        'tiempo_extra' => $registro['tiempo_extra'],
        'tiempo_reparacion' => $registro['tiempo_reparacion'],
        'total_minutos' => $registro['total_minutos'],
        'empleados' => $registro['empleados_trabajando'],
        'reportes' => $registro['reportes_count']
    ];

    $datosPorOT[$otCodigo]['total_general'] += $registro['total_minutos'];

    if (!isset($mesesUnicos[$mes])) {
        $mesesUnicos[$mes] = [
            'anio' => $registro['anio'],
            'numero_mes' => $registro['numero_mes']
        ];
    }

    if (!isset($totalesPorMes[$mes])) {
        $totalesPorMes[$mes] = 0;
    }
    $totalesPorMes[$mes] += $registro['total_minutos'];
}

// Ordenar meses
uksort($mesesUnicos, function($a, $b) {
    return strcmp($a, $b);
});

// Calcular total general
$totalGeneral = array_sum($totalesPorMes);

// Función para formatear nombre de mes
function formatearNombreMesExcel($mesStr) {
    $meses = [
        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo',
        '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre',
        '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
    ];

    list($anio, $mes) = explode('-', $mesStr);
    return $meses[$mes] . ' ' . $anio;
}

// Preparar nombre del archivo
$nombreArchivo = 'reporte_ots_mensual_' . date('Y-m-d_H-i-s') . '.xlsx';

// Configurar headers de descarga
setExcelDownloadHeaders($nombreArchivo);

// Crear nueva hoja de cálculo
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('OTs por Mes');
applyConsistentTheme($sheet);

// Calcular la última columna (A + número de meses + 1 para el total)
$numMeses = count($mesesUnicos);
$lastColIndex = $numMeses + 1; // +1 para la columna Total
$lastColLetter = chr(65 + $lastColIndex); // 65 es 'A' en ASCII

// Configurar título y información del reporte
$currentRow = setDocumentTitle($sheet, 'REPORTE DE HORAS POR OT CON DESGLOSE MENSUAL', $lastColLetter, 1);
$currentRow++; // Espacio

$reportInfo = [
    'Empresa' => 'Fabricaciones y Maquinados para la Industria S.A. de C.V.',
    'Período' => formatearNombreMesExcel($mesInicio) . ' - ' . formatearNombreMesExcel($mesFin),
    'OTs Seleccionadas' => !empty($otCodigos) ? count($otCodigos) . ' OTs específicas' : 'Todas las OTs',
    'Fecha de generación' => date('d/m/Y H:i:s')
];

$currentRow = setReportInfo($sheet, $reportInfo, $currentRow);

// Totales generales
$summaryStats = [
    'OTs con Actividad:' => count($datosPorOT),
    'Meses Analizados:' => count($mesesUnicos),
    'Total de Horas:' => formatTimeForExcel($totalGeneral),
    'Promedio por Mes:' => count($mesesUnicos) > 0 ? formatTimeForExcel($totalGeneral / count($mesesUnicos)) : '0'
];

$currentRow = setSummarySection($sheet, 'RESUMEN EJECUTIVO', $summaryStats, $currentRow);

// Espacio antes de la tabla
$currentRow++;

// Encabezado de la tabla
$sheet->setCellValue('A' . $currentRow, 'Orden de Trabajo');
$colIndex = 1;
foreach ($mesesUnicos as $mes => $info) {
    $colLetter = chr(65 + $colIndex); // B, C, D, etc.
    $sheet->setCellValue($colLetter . $currentRow, formatearNombreMesExcel($mes));
    $colIndex++;
}
$totalColLetter = chr(65 + $colIndex);
$sheet->setCellValue($totalColLetter . $currentRow, 'TOTAL');

// Estilo del encabezado
$headerRange = 'A' . $currentRow . ':' . $totalColLetter . $currentRow;
$sheet->getStyle($headerRange)->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
        'size' => 11
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'DC3545']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
]);
$sheet->getRowDimension($currentRow)->setRowHeight(20);

$currentRow++;
$dataStartRow = $currentRow;

// Datos de las OTs
foreach ($datosPorOT as $otData) {
    // Columna de OT
    $sheet->setCellValue('A' . $currentRow, $otData['ot_codigo']);

    // Aplicar color de fondo según tipo
    $bgColor = $otData['es_tiempo_muerto'] ? 'FFF3CD' : 'D1ECF1';
    $sheet->getStyle('A' . $currentRow)->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => $bgColor]
        ],
        'font' => [
            'bold' => true
        ]
    ]);

    // Columnas de meses
    $colIndex = 1;
    foreach ($mesesUnicos as $mes => $info) {
        $colLetter = chr(65 + $colIndex);

        if (isset($otData['meses'][$mes])) {
            $horas = formatTimeForExcel($otData['meses'][$mes]['total_minutos']);
            $sheet->setCellValue($colLetter . $currentRow, $horas);

            // Centrar y aplicar fondo
            $sheet->getStyle($colLetter . $currentRow)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $bgColor]
                ]
            ]);
        } else {
            $sheet->setCellValue($colLetter . $currentRow, '-');
            $sheet->getStyle($colLetter . $currentRow)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $bgColor]
                ],
                'font' => [
                    'color' => ['rgb' => '999999']
                ]
            ]);
        }

        $colIndex++;
    }

    // Columna de total
    $totalHoras = formatTimeForExcel($otData['total_general']);
    $sheet->setCellValue($totalColLetter . $currentRow, $totalHoras);
    $sheet->getStyle($totalColLetter . $currentRow)->applyFromArray([
        'font' => [
            'bold' => true
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => $otData['es_tiempo_muerto'] ? 'FFC107' : '28A745']
        ]
    ]);

    // Bordes de la fila
    $rowRange = 'A' . $currentRow . ':' . $totalColLetter . $currentRow;
    $sheet->getStyle($rowRange)->applyFromArray([
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => 'CCCCCC']
            ]
        ]
    ]);

    $currentRow++;
}

$dataEndRow = $currentRow - 1;

// Fila de totales
$sheet->setCellValue('A' . $currentRow, 'TOTALES:');
$sheet->getStyle('A' . $currentRow)->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 11,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '343A40']
    ]
]);

$colIndex = 1;
foreach ($mesesUnicos as $mes => $info) {
    $colLetter = chr(65 + $colIndex);
    $totalMes = formatTimeForExcel($totalesPorMes[$mes]);
    $sheet->setCellValue($colLetter . $currentRow, $totalMes);
    $sheet->getStyle($colLetter . $currentRow)->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '343A40']
        ]
    ]);
    $colIndex++;
}

$sheet->setCellValue($totalColLetter . $currentRow, formatTimeForExcel($totalGeneral));
$sheet->getStyle($totalColLetter . $currentRow)->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '343A40']
    ]
]);

// Bordes de la fila de totales
$totalRowRange = 'A' . $currentRow . ':' . $totalColLetter . $currentRow;
$sheet->getStyle($totalRowRange)->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_MEDIUM,
            'color' => ['rgb' => '000000']
        ]
    ]
]);
$sheet->getRowDimension($currentRow)->setRowHeight(22);

// Ajustar anchos de columna
$sheet->getColumnDimension('A')->setWidth(25);
for ($i = 1; $i <= $numMeses; $i++) {
    $colLetter = chr(65 + $i);
    $sheet->getColumnDimension($colLetter)->setWidth(18);
}
$sheet->getColumnDimension($totalColLetter)->setWidth(18);

// Congelar paneles (primera fila y primera columna)
$sheet->freezePane('B' . ($dataStartRow));

// Crear segunda hoja con detalle adicional
$detailSheet = $spreadsheet->createSheet();
$detailSheet->setTitle('Detalle por OT y Mes');
applyConsistentTheme($detailSheet);

$detailRow = 1;
$detailSheet->setCellValue('A' . $detailRow, 'DETALLE COMPLETO POR OT Y MES');
$detailSheet->mergeCells('A' . $detailRow . ':G' . $detailRow);
$detailSheet->getStyle('A' . $detailRow)->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 14,
        'color' => ['rgb' => '2C3E50']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
]);
$detailRow += 2;

// Encabezados de la tabla de detalle
$headers = ['OT', 'Mes', 'T. Ordinario', 'T. Extra', 'T. Reparación', 'Total Horas', 'Empleados'];
$detailSheet->fromArray($headers, null, 'A' . $detailRow);
$detailSheet->getStyle('A' . $detailRow . ':G' . $detailRow)->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '495057']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
]);
$detailRow++;

// Datos detallados
foreach ($datosPorOT as $otData) {
    foreach ($mesesUnicos as $mes => $info) {
        if (isset($otData['meses'][$mes])) {
            $mesData = $otData['meses'][$mes];
            $detailSheet->fromArray([
                $otData['ot_codigo'],
                formatearNombreMesExcel($mes),
                formatTimeForExcel($mesData['tiempo_ordinario']),
                formatTimeForExcel($mesData['tiempo_extra']),
                formatTimeForExcel($mesData['tiempo_reparacion']),
                formatTimeForExcel($mesData['total_minutos']),
                $mesData['empleados']
            ], null, 'A' . $detailRow);

            // Centrar columnas de datos numéricos
            $detailSheet->getStyle('C' . $detailRow . ':G' . $detailRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $detailRow++;
        }
    }
}

// Ajustar anchos de columnas en la hoja de detalle
$detailSheet->getColumnDimension('A')->setWidth(25);
$detailSheet->getColumnDimension('B')->setWidth(20);
$detailSheet->getColumnDimension('C')->setWidth(18);
$detailSheet->getColumnDimension('D')->setWidth(18);
$detailSheet->getColumnDimension('E')->setWidth(18);
$detailSheet->getColumnDimension('F')->setWidth(18);
$detailSheet->getColumnDimension('G')->setWidth(15);

// Volver a la primera hoja
$spreadsheet->setActiveSheetIndex(0);

// Generar y descargar el archivo
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
