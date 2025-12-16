<?php
// admin/export_excel.php
require_once '../includes/functions_update.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

// Validar parámetros
if (isset($_GET['ot_codigo']) && !empty($_GET['ot_codigo'])) {
    // Exportar reporte de tiempo por OT
    exportarTiempoPorOTExcel($_GET['ot_codigo'], $_GET['fecha_inicio'] ?? null, $_GET['fecha_fin'] ?? null);
} elseif (isset($_GET['id'])) {
    // Exportar un reporte específico
    exportarReporteIndividualExcel($_GET['id']);
} elseif (isset($_GET['todos']) && $_GET['todos'] == 1) {
    // Exportar múltiples reportes filtrados
    exportarReportesMultiplesExcel($_GET['supervisor_id'] ?? null, $_GET['fecha_inicio'] ?? null, $_GET['fecha_fin'] ?? null);
} else {
    echo "Parámetros incorrectos";
    exit;
}

function exportarTiempoPorOTExcel($otCodigo, $fechaInicio = null, $fechaFin = null) {
    // Obtener datos
    $resultado = obtenerDetallesTiempoPorOT($otCodigo, $fechaInicio, $fechaFin);
    
    if (!$resultado['status'] || empty($resultado['data']['detalles'])) {
        echo "No hay datos para exportar.";
        exit;
    }
    
    $datos = $resultado['data'];
    
    // Crear nueva hoja de cálculo
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Tiempo OT');
    
    // Estilos
    $titleStyle = [
        'font' => [
            'bold' => true,
            'size' => 16,
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
        ],
    ];
    
    $subtitleStyle = [
        'font' => [
            'bold' => true,
            'size' => 14,
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
        ],
    ];
    
    $headerStyle = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => 'DC3545'],
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
    
    $cellStyle = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
        'alignment' => [
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
    ];
    
    $summaryStyle = [
        'font' => [
            'bold' => true,
            'size' => 12,
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
    
    $footerStyle = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => '343A40'],
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_RIGHT,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
    
    // Establecer encabezado
    $sheet->setCellValue('A1', 'FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.');
    $sheet->mergeCells('A1:H1');
    $sheet->getStyle('A1')->applyFromArray($titleStyle);
    
    $sheet->setCellValue('A2', 'REPORTE DE TIEMPOS POR ORDEN DE TRABAJO');
    $sheet->mergeCells('A2:H2');
    $sheet->getStyle('A2')->applyFromArray($subtitleStyle);
    
    // Información básica
    $sheet->setCellValue('A4', 'OT:');
    $sheet->setCellValue('B4', $otCodigo . ($datos['es_tiempo_muerto'] ? ' (Tiempo Muerto)' : ''));
    $sheet->setCellValue('D4', 'Período:');
    $sheet->setCellValue('E4', ($fechaInicio ? date('d/m/Y', strtotime($fechaInicio)) : 'Inicio') . ' - ' . 
                             ($fechaFin ? date('d/m/Y', strtotime($fechaFin)) : 'Hoy'));
    $sheet->setCellValue('G4', 'Fecha de Generación:');
    $sheet->setCellValue('H4', date('d/m/Y H:i'));
    
    $sheet->getStyle('A4:H4')->applyFromArray($cellStyle);
    $sheet->getStyle('A4')->getFont()->setBold(true);
    $sheet->getStyle('D4')->getFont()->setBold(true);
    $sheet->getStyle('G4')->getFont()->setBold(true);
    
    // Resumen
    $sheet->setCellValue('A6', 'RESUMEN');
    $sheet->mergeCells('A6:H6');
    $sheet->getStyle('A6')->applyFromArray($headerStyle);
    
    $sheet->setCellValue('A7', 'Total Horas');
    $totalMostrar = isset($datos['total_con_reparaciones']) ? $datos['total_con_reparaciones'] : $datos['total_general'];
    $sheet->setCellValue('A8', number_format($totalMostrar / 60, 1) . (isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0 ? ' (inc. Rep.)' : ''));
    $sheet->mergeCells('A7:B7');
    $sheet->mergeCells('A8:B8');
    
    $sheet->setCellValue('C7', 'Horas Ordinarias');
    $sheet->setCellValue('C8', number_format($datos['total_ordinario'] / 60, 1));
    $sheet->mergeCells('C7:D7');
    $sheet->mergeCells('C8:D8');
    
    $sheet->setCellValue('E7', 'Horas Extra');
    $sheet->setCellValue('E8', number_format($datos['total_extra'] / 60, 1));
    $sheet->mergeCells('E7:F7');
    $sheet->mergeCells('E8:F8');
    
    $sheet->setCellValue('G7', 'Empleados Involucrados');
    $sheet->setCellValue('G8', $datos['total_empleados']);
    $sheet->mergeCells('G7:H7');
    $sheet->mergeCells('G8:H8');
    
    $sheet->getStyle('A7:H7')->applyFromArray($cellStyle);
    $sheet->getStyle('A7:H7')->getFont()->setBold(true);
    $sheet->getStyle('A8:H8')->applyFromArray($summaryStyle);
    
    // Detalle de tiempos
    $sheet->setCellValue('A10', 'DETALLE DE TIEMPOS');
    $sheet->mergeCells('A10:H10');
    $sheet->getStyle('A10')->applyFromArray($headerStyle);
    
    // Encabezados de la tabla
    $sheet->setCellValue('A11', 'Fecha');
    $sheet->setCellValue('B11', 'Ficha');
    $sheet->setCellValue('C11', 'Nombre');
    $sheet->setCellValue('D11', 'Puesto');
    $sheet->setCellValue('E11', 'Tiempo Ordinario');
    $sheet->setCellValue('F11', 'Tiempo Extra');
    $sheet->setCellValue('G11', 'Tiempo Total');
    $sheet->setCellValue('H11', 'Supervisor');
    $sheet->getStyle('A11:H11')->applyFromArray($headerStyle);
    
    // Datos
    $row = 12;
    foreach ($datos['detalles'] as $detalle) {
        $sheet->setCellValue('A' . $row, date('d/m/Y', strtotime($detalle['fecha'])));
        $sheet->setCellValue('B' . $row, $detalle['ficha']);
        $sheet->setCellValue('C' . $row, $detalle['nombre_completo']);
        $sheet->setCellValue('D' . $row, $detalle['puesto']);
        $sheet->setCellValue('E' . $row, formatearTiempoExcel($detalle['tiempo_ordinario']));
        $sheet->setCellValue('F' . $row, formatearTiempoExcel($detalle['tiempo_extra']));
        $sheet->setCellValue('G' . $row, formatearTiempoExcel($detalle['tiempo_total']));
        $sheet->setCellValue('H' . $row, $detalle['supervisor_nombre']);
        
        $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray($cellStyle);
        $row++;
    }
    
    // Fila de totales
    $sheet->setCellValue('A' . $row, 'Totales:');
    $sheet->mergeCells('A' . $row . ':D' . $row);
    $sheet->setCellValue('E' . $row, formatearTiempoExcel($datos['total_ordinario']));
    $sheet->setCellValue('F' . $row, formatearTiempoExcel($datos['total_extra']));
    $totalMostrar = isset($datos['total_con_reparaciones']) ? $datos['total_con_reparaciones'] : $datos['total_general'];
    $sheet->setCellValue('G' . $row, formatearTiempoExcel($totalMostrar));
    $sheet->setCellValue('H' . $row, '');
    
    $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray($footerStyle);
    $row++;
    
    // Agregar fila de reparaciones si existen
    if (isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0) {
        $sheet->setCellValue('A' . $row, '+ Reparación:');
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->setCellValue('G' . $row, formatearTiempoExcel($datos['tiempos_reparacion']['total_tiempo_minutos']));
        $sheet->setCellValue('H' . $row, '');
        
        $repairStyle = $footerStyle;
        $repairStyle['fill']['color'] = ['rgb' => 'FFC107'];
        $repairStyle['font']['color'] = ['rgb' => '000000'];
        $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray($repairStyle);
        $row++;
    }
    
    // Agregar sección de reparaciones si existen
    if (isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0) {
        $row += 2;
        $sheet->setCellValue('A' . $row, 'DETALLE DE REPARACIONES');
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
        $row++;
        
        // Verificar si hay empleados asignados en las reparaciones
        $hayEmpleadosEnReparaciones = false;
        foreach ($datos['tiempos_reparacion']['detalles'] as $rep) {
            if (!empty($rep['empleado_nombre'])) {
                $hayEmpleadosEnReparaciones = true;
                break;
            }
        }
        
        // Encabezados de reparaciones
        $sheet->setCellValue('A' . $row, 'Fecha Reporte');
        $sheet->setCellValue('B' . $row, 'Supervisor');
        $sheet->setCellValue('C' . $row, 'Área');
        $sheet->setCellValue('D' . $row, 'Tiempo Reparación');
        if ($hayEmpleadosEnReparaciones) {
            $sheet->setCellValue('E' . $row, 'Empleado Asignado');
            $sheet->setCellValue('F' . $row, 'Ficha Emp.');
            $sheet->setCellValue('G' . $row, 'Descripción');
            $sheet->setCellValue('H' . $row, 'Fecha Registro');
        } else {
            $sheet->setCellValue('E' . $row, 'Descripción');
            $sheet->setCellValue('F' . $row, 'Fecha Registro');
        }
        if ($hayEmpleadosEnReparaciones) {
            $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray($headerStyle);
        } else {
            $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($headerStyle);
        }
        $row++;
        
        // Datos de reparaciones
        foreach ($datos['tiempos_reparacion']['detalles'] as $reparacion) {
            $sheet->setCellValue('A' . $row, date('d/m/Y', strtotime($reparacion['fecha_reporte'])));
            $sheet->setCellValue('B' . $row, $reparacion['supervisor_nombre'] . ' (Ficha: ' . $reparacion['supervisor_ficha'] . ')');
            $sheet->setCellValue('C' . $row, $reparacion['area']);
            $sheet->setCellValue('D' . $row, formatearTiempoExcel($reparacion['tiempo_reparacion']));
            
            if ($hayEmpleadosEnReparaciones) {
                if (!empty($reparacion['empleado_nombre'])) {
                    $sheet->setCellValue('E' . $row, $reparacion['empleado_nombre']);
                    $sheet->setCellValue('F' . $row, $reparacion['empleado_ficha']);
                } else {
                    $sheet->setCellValue('E' . $row, 'Reparación general');
                    $sheet->setCellValue('F' . $row, '-');
                }
                $sheet->setCellValue('G' . $row, $reparacion['descripcion'] ?: 'Sin descripción');
                $sheet->setCellValue('H' . $row, date('d/m/Y H:i', strtotime($reparacion['fecha_creacion'])));
            } else {
                $sheet->setCellValue('E' . $row, $reparacion['descripcion'] ?: 'Sin descripción');
                $sheet->setCellValue('F' . $row, date('d/m/Y H:i', strtotime($reparacion['fecha_creacion'])));
            }
            
            if ($hayEmpleadosEnReparaciones) {
                $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray($cellStyle);
            } else {
                $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($cellStyle);
            }
            $row++;
        }
        
        // Total de reparaciones
        $sheet->setCellValue('A' . $row, 'Total Reparación:');
        $sheet->mergeCells('A' . $row . ':C' . $row);
        $sheet->setCellValue('D' . $row, formatearTiempoExcel($datos['tiempos_reparacion']['total_tiempo_minutos']));
        if ($hayEmpleadosEnReparaciones) {
            $sheet->mergeCells('E' . $row . ':H' . $row);
        } else {
            $sheet->mergeCells('E' . $row . ':F' . $row);
        }
        
        $repairTotalStyle = $footerStyle;
        $repairTotalStyle['fill']['color'] = ['rgb' => 'FFC107'];
        $repairTotalStyle['font']['color'] = ['rgb' => '000000'];
        if ($hayEmpleadosEnReparaciones) {
            $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray($repairTotalStyle);
        } else {
            $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($repairTotalStyle);
        }
    }
    
    // Pie de página
    $row += 2;
    $sheet->setCellValue('A' . $row, 'Este documento es generado automáticamente por el Sistema de Reportes de Producción.');
    $sheet->mergeCells('A' . $row . ':H' . $row);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Autoajustar ancho de columnas
    foreach(range('A', 'H') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Generar archivo Excel
    $writer = new Xlsx($spreadsheet);
    
    // Preparar para descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Tiempo_OT_' . $otCodigo . '_' . date('Ymd') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
}

function exportarReporteIndividualExcel($reporteId) {
    $resultado = obtenerDetalleReporteV2($reporteId);
    
    if (!$resultado['status']) {
        echo "Error: " . $resultado['message'];
        exit;
    }
    
    $reporte = $resultado['data'];
    
    // Crear nueva hoja de cálculo
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Reporte Individual');
    
    // Estilos (mantener los existentes)
    $titleStyle = [
        'font' => ['bold' => true, 'size' => 16],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ];
    
    $subtitleStyle = [
        'font' => ['bold' => true, 'size' => 14],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ];
    
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'DC3545']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ];
    
    $cellStyle = [
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
    ];
    
    $totalStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '6C757D']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ];
    
    // Establecer encabezado
    $sheet->setCellValue('A1', 'FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.');
    $sheet->mergeCells('A1:K1'); // Aumentado para incluir columna de totales
    $sheet->getStyle('A1')->applyFromArray($titleStyle);
    
    $sheet->setCellValue('A2', 'REPORTE DIARIO DE SUPERVISIÓN DE PRODUCCIÓN');
    $sheet->mergeCells('A2:K2');
    $sheet->getStyle('A2')->applyFromArray($subtitleStyle);
    
    // Información básica (misma estructura)
    $sheet->setCellValue('A4', 'Folio:');
    $sheet->setCellValue('B4', 'FO-PRO-49-' . $reporte['id']);
    $sheet->setCellValue('C4', 'Supervisor:');
    $sheet->setCellValue('D4', $reporte['supervisor_nombre']);
    $sheet->setCellValue('E4', 'Área:');
    $sheet->setCellValue('F4', $reporte['area']);
    $sheet->setCellValue('G4', 'Asistencia:');
    $sheet->setCellValue('H4', $reporte['asistencia']);
    $sheet->setCellValue('I4', 'Fecha:');
    $sheet->setCellValue('J4', date('d/m/Y', strtotime($reporte['fecha'])));
    
    $sheet->getStyle('A4:K4')->applyFromArray($cellStyle);
    foreach(['A4', 'C4', 'E4', 'G4', 'I4'] as $cell) {
        $sheet->getStyle($cell)->getFont()->setBold(true);
    }
    
    // Personal a cargo
    $sheet->setCellValue('A6', 'PERSONAL A CARGO');
    $sheet->mergeCells('A6:K6');
    $sheet->getStyle('A6')->applyFromArray($headerStyle);
    
    // Extraer OTs únicas de los detalles (igual que hace la web)
    $otsCodigosSet = [];
    if (isset($reporte['detalles']) && !empty($reporte['detalles'])) {
        foreach ($reporte['detalles'] as $detalle) {
            if (!isset($otsCodigosSet[$detalle['ot_codigo']])) {
                $otsCodigosSet[$detalle['ot_codigo']] = true;
            }
        }
    }
    $otsCodigos = array_keys($otsCodigosSet);
    sort($otsCodigos);

    // Crear estructura de OTs con información adicional de reporte_ots si existe
    $otsInfo = [];
    if (isset($reporte['ots']) && !empty($reporte['ots'])) {
        foreach ($reporte['ots'] as $ot) {
            $otsInfo[$ot['ot_codigo']] = [
                'porcentaje' => $ot['porcentaje_avance'],
                'es_tiempo_muerto' => isset($ot['es_tiempo_muerto']) ? $ot['es_tiempo_muerto'] : 0
            ];
        }
    }

    // Agrupar OTs para encabezados
    $ots = [];
    $row = 7;
    $col = 4; // Empezamos en la columna D para los datos de OTs

    if (!empty($otsCodigos)) {
        // Encabezados de ficha, nombre, cat
        $sheet->setCellValue('A' . $row, 'Ficha');
        $sheet->setCellValue('B' . $row, 'Nombre');
        $sheet->setCellValue('C' . $row, 'Cat');

        foreach ($otsCodigos as $codigo) {
            $esTiempoMuerto = isset($otsInfo[$codigo]) ? $otsInfo[$codigo]['es_tiempo_muerto'] : 0;
            $porcentaje = isset($otsInfo[$codigo]) ? $otsInfo[$codigo]['porcentaje'] : 0;

            $ots[$codigo] = [
                'codigo' => $codigo,
                'porcentaje' => $porcentaje,
                'es_tiempo_muerto' => $esTiempoMuerto,
                'col_to' => $col,
                'col_te' => $col + 1
            ];

            $sheet->setCellValue(getExcelColumn($col) . $row, $codigo .
                                ($esTiempoMuerto ? ' (TM)' : ''));
            $sheet->mergeCells(getExcelColumn($col) . $row . ':' . getExcelColumn($col + 1) . $row);

            $col += 2;
        }
        
        // Agregar columna de totales
        $sheet->setCellValue(getExcelColumn($col) . $row, 'TOTAL');
        $sheet->mergeCells(getExcelColumn($col) . $row . ':' . getExcelColumn($col + 1) . $row);
        $totalColTO = $col;
        $totalColTE = $col + 1;
        $col += 2;
        
        $sheet->getStyle('A' . $row . ':' . getExcelColumn($col - 1) . $row)->applyFromArray($headerStyle);
        
        // Segunda fila de encabezados para TO/TE
        $row++;
        $sheet->mergeCells('A' . $row . ':C' . $row);
        
        foreach ($ots as $otCodigo => $ot) {
            $sheet->setCellValue(getExcelColumn($ot['col_to']) . $row, 'T.O.');
            $sheet->setCellValue(getExcelColumn($ot['col_te']) . $row, 'T.E.');
        }
        
        // Encabezados para totales
        $sheet->setCellValue(getExcelColumn($totalColTO) . $row, 'T.O.');
        $sheet->setCellValue(getExcelColumn($totalColTE) . $row, 'T.E.');
        
        $sheet->getStyle('A' . $row . ':' . getExcelColumn($col - 1) . $row)->applyFromArray($headerStyle);
        
        // Agrupar detalles por empleado y OT
        $empleadosTiempos = [];
        
        if (isset($reporte['detalles']) && !empty($reporte['detalles'])) {
            foreach ($reporte['detalles'] as $detalle) {
                $empleadoId = $detalle['empleado_id'];
                
                if (!isset($empleadosTiempos[$empleadoId])) {
                    $empleadosTiempos[$empleadoId] = [
                        'ficha' => $detalle['ficha'],
                        'nombre' => $detalle['nombre_completo'],
                        'puesto' => $detalle['puesto'],
                        'tiempos' => []
                    ];
                }
                
                $empleadosTiempos[$empleadoId]['tiempos'][$detalle['ot_codigo']] = [
                    'to' => $detalle['tiempo_ordinario'],
                    'te' => $detalle['tiempo_extra']
                ];
            }
            
            // Crear filas para cada empleado
            $row++;
            foreach ($empleadosTiempos as $empleadoId => $empleado) {
                $sheet->setCellValue('A' . $row, $empleado['ficha']);
                $sheet->setCellValue('B' . $row, $empleado['nombre']);
                $sheet->setCellValue('C' . $row, substr($empleado['puesto'], 0, 1));
                
                $totalTO = 0;
                $totalTE = 0;
                
                // Agregar tiempos para cada OT
                foreach ($ots as $otCodigo => $ot) {
                    $to = isset($empleado['tiempos'][$otCodigo]) ? $empleado['tiempos'][$otCodigo]['to'] : 0;
                    $te = isset($empleado['tiempos'][$otCodigo]) ? $empleado['tiempos'][$otCodigo]['te'] : 0;
                    
                    $totalTO += intval($to);
                    $totalTE += intval($te);
                    
                    $sheet->setCellValue(getExcelColumn($ot['col_to']) . $row, formatearTiempoExcel($to));
                    $sheet->setCellValue(getExcelColumn($ot['col_te']) . $row, formatearTiempoExcel($te));
                }
                
                // Agregar totales del empleado
                $sheet->setCellValue(getExcelColumn($totalColTO) . $row, formatearTiempoExcel($totalTO));
                $sheet->setCellValue(getExcelColumn($totalColTE) . $row, formatearTiempoExcel($totalTE));
                $sheet->getStyle(getExcelColumn($totalColTO) . $row . ':' . getExcelColumn($totalColTE) . $row)->applyFromArray($totalStyle);
                
                $sheet->getStyle('A' . $row . ':' . getExcelColumn($col - 1) . $row)->applyFromArray($cellStyle);
                $row++;
            }
            
            // Fila de totales generales
            $row++;
            $sheet->setCellValue('A' . $row, 'TOTALES:');
            $sheet->mergeCells('A' . $row . ':C' . $row);
            
            $grandTotalTO = 0;
            $grandTotalTE = 0;
            
            // Calcular totales por OT
            foreach ($ots as $otCodigo => $ot) {
                $totalOTTO = 0;
                $totalOTTE = 0;
                
                foreach ($empleadosTiempos as $empleadoId => $empleado) {
                    if (isset($empleado['tiempos'][$otCodigo])) {
                        $totalOTTO += intval($empleado['tiempos'][$otCodigo]['to']);
                        $totalOTTE += intval($empleado['tiempos'][$otCodigo]['te']);
                    }
                }
                
                $grandTotalTO += $totalOTTO;
                $grandTotalTE += $totalOTTE;
                
                $sheet->setCellValue(getExcelColumn($ot['col_to']) . $row, formatearTiempoExcel($totalOTTO));
                $sheet->setCellValue(getExcelColumn($ot['col_te']) . $row, formatearTiempoExcel($totalOTTE));
            }
            
            // Totales generales
            $sheet->setCellValue(getExcelColumn($totalColTO) . $row, formatearTiempoExcel($grandTotalTO));
            $sheet->setCellValue(getExcelColumn($totalColTE) . $row, formatearTiempoExcel($grandTotalTE));
            
            $sheet->getStyle('A' . $row . ':' . getExcelColumn($col - 1) . $row)->applyFromArray($totalStyle);
            
        } else {
            $row++;
            $sheet->setCellValue('A' . $row, 'No hay datos de personal registrados');
            $sheet->mergeCells('A' . $row . ':' . getExcelColumn($col - 1) . $row);
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $row . ':' . getExcelColumn($col - 1) . $row)->applyFromArray($cellStyle);
            $row++;
        }
    }
    
    // Resumen de horas y avance por OT (actualizando las referencias de celdas)
    $row++;
    $sheet->setCellValue('A' . $row, 'TOTAL DE HRS EN CADA O.T.');
    
    $col = 1;
    foreach ($ots as $otCodigo => $ot) {
        $totalMinutos = 0;
        
        foreach ($empleadosTiempos as $empleadoId => $empleado) {
            if (isset($empleado['tiempos'][$otCodigo])) {
                $totalMinutos += intval($empleado['tiempos'][$otCodigo]['to']) + intval($empleado['tiempos'][$otCodigo]['te']);
            }
        }
        
        $totalHoras = number_format($totalMinutos / 60, 1);
        $sheet->setCellValue(getExcelColumn($col + 1) . $row, $totalHoras);
        $col++;
    }
    
    $sheet->getStyle('A' . $row . ':' . getExcelColumn($col) . $row)->applyFromArray($headerStyle);
    
    $row++;
    $sheet->setCellValue('A' . $row, 'ESTATUS DEL PROYECTO (% DE AVANCE)');
    
    $col = 1;
    foreach ($ots as $otCodigo => $ot) {
        $sheet->setCellValue(getExcelColumn($col + 1) . $row, $ot['porcentaje'] . '%');
        $col++;
    }
    
    $sheet->getStyle('A' . $row . ':' . getExcelColumn($col) . $row)->applyFromArray($headerStyle);
    
    // Actividades realizadas (actualizando referencias)
    $row += 2;
    $sheet->setCellValue('A' . $row, 'ACTIVIDADES REALIZADAS');
    $sheet->mergeCells('A' . $row . ':K' . $row);
    $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
    
    $row++;
    $sheet->setCellValue('A' . $row, $reporte['actividades'] ?? 'No se registraron actividades');
    $sheet->mergeCells('A' . $row . ':K' . $row);
    $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($cellStyle);
    $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
    $sheet->getRowDimension($row)->setRowHeight(60);
    
    // Demoras (actualizando referencias)
    $row += 2;
    $sheet->setCellValue('A' . $row, 'DEMORAS');
    $sheet->mergeCells('A' . $row . ':K' . $row);
    $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
    
    $row++;
    $sheet->setCellValue('A' . $row, 'TIPO DE DEMORA');
    $sheet->setCellValue('B' . $row, 'ÁREA');
    $sheet->setCellValue('C' . $row, 'INICIO');
    $sheet->setCellValue('D' . $row, 'FINAL');
    $sheet->setCellValue('E' . $row, 'T. TRANS');
    $sheet->setCellValue('F' . $row, 'MOTIVO');
    $sheet->mergeCells('F' . $row . ':K' . $row);
    $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($headerStyle);
    
    // Llenar datos de demoras
    if (isset($reporte['demoras']) && !empty($reporte['demoras'])) {
        foreach ($reporte['demoras'] as $demora) {
            $row++;
            $sheet->setCellValue('A' . $row, $demora['tipo_demora']);
            $sheet->setCellValue('B' . $row, $demora['area']);
            $sheet->setCellValue('C' . $row, $demora['hora_inicio']);
            $sheet->setCellValue('D' . $row, $demora['hora_final']);
            $sheet->setCellValue('E' . $row, $demora['tiempo_transcurrido'] . ' min');
            $sheet->setCellValue('F' . $row, $demora['motivo']);
            $sheet->mergeCells('F' . $row . ':K' . $row);
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($cellStyle);
        }
    } else {
        $row++;
        $sheet->setCellValue('A' . $row, 'No hay demoras registradas');
        $sheet->mergeCells('A' . $row . ':K' . $row);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($cellStyle);
    }
    
    // Reparaciones
    $row += 2;
    $sheet->setCellValue('A' . $row, 'REPARACIONES');
    $sheet->mergeCells('A' . $row . ':K' . $row);
    $sheet->getStyle('A' . $row)->applyFromArray($headerStyle);
    
    // Verificar si hay empleados asignados en las reparaciones del reporte
    $hayEmpleadosEnReparacionesReporte = false;
    if (isset($reporte['reparaciones']) && !empty($reporte['reparaciones'])) {
        foreach ($reporte['reparaciones'] as $rep) {
            if (!empty($rep['empleado_id'])) {
                $hayEmpleadosEnReparacionesReporte = true;
                break;
            }
        }
    }
    
    $row++;
    $sheet->setCellValue('A' . $row, 'ORDEN DE TRABAJO');
    $sheet->setCellValue('B' . $row, 'TIEMPO REPARACIÓN');
    if ($hayEmpleadosEnReparacionesReporte) {
        $sheet->setCellValue('C' . $row, 'EMPLEADO ASIGNADO');
        $sheet->setCellValue('D' . $row, 'FICHA EMP.');
        $sheet->setCellValue('E' . $row, 'DESCRIPCIÓN');
        $sheet->mergeCells('E' . $row . ':K' . $row);
    } else {
        $sheet->setCellValue('C' . $row, 'DESCRIPCIÓN');
        $sheet->mergeCells('C' . $row . ':K' . $row);
    }
    $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($headerStyle);
    
    // Llenar datos de reparaciones
    if (isset($reporte['reparaciones']) && !empty($reporte['reparaciones'])) {
        foreach ($reporte['reparaciones'] as $reparacion) {
            $row++;
            $sheet->setCellValue('A' . $row, $reparacion['ot_codigo']);
            $sheet->setCellValue('B' . $row, formatearTiempoExcel($reparacion['tiempo_reparacion']));
            
            if ($hayEmpleadosEnReparacionesReporte) {
                if (!empty($reparacion['empleado_id'])) {
                    // Necesitamos obtener el nombre del empleado
                    $empleadoInfo = obtenerEmpleadoPorId($reparacion['empleado_id']);
                    if ($empleadoInfo['status']) {
                        $sheet->setCellValue('C' . $row, $empleadoInfo['data']['nombre_completo']);
                        $sheet->setCellValue('D' . $row, $empleadoInfo['data']['ficha']);
                    } else {
                        $sheet->setCellValue('C' . $row, 'Empleado no encontrado');
                        $sheet->setCellValue('D' . $row, '-');
                    }
                } else {
                    $sheet->setCellValue('C' . $row, 'Reparación general');
                    $sheet->setCellValue('D' . $row, '-');
                }
                $sheet->setCellValue('E' . $row, $reparacion['descripcion'] ?: 'Sin descripción');
                $sheet->mergeCells('E' . $row . ':K' . $row);
            } else {
                $sheet->setCellValue('C' . $row, $reparacion['descripcion'] ?: 'Sin descripción');
                $sheet->mergeCells('C' . $row . ':K' . $row);
            }
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($cellStyle);
        }
    } else {
        $row++;
        $sheet->setCellValue('A' . $row, 'No hay reparaciones registradas');
        $sheet->mergeCells('A' . $row . ':K' . $row);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray($cellStyle);
    }
    
    // Pie de página
    $row += 2;
    $sheet->setCellValue('A' . $row, 'Documento generado el ' . date('d/m/Y H:i') . ' por el Sistema de Reportes de Producción.');
    $sheet->mergeCells('A' . $row . ':K' . $row);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Autoajustar ancho de columnas
    foreach(range('A', 'K') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Generar archivo Excel
    $writer = new Xlsx($spreadsheet);
    
    // Preparar para descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Reporte_' . $reporte['id'] . '_' . date('Ymd') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
}

function exportarReportesMultiplesExcel($supervisorId = null, $fechaInicio = null, $fechaFin = null) {
    $resultadoReportes = obtenerReportes($supervisorId, $fechaInicio, $fechaFin);
    
    if (!$resultadoReportes['status'] || empty($resultadoReportes['data'])) {
        echo "No hay reportes para exportar con los filtros seleccionados.";
        exit;
    }
    
    $reportes = $resultadoReportes['data'];
    
    // Crear nueva hoja de cálculo
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Listado Reportes');
    
    // Estilos
    $titleStyle = [
        'font' => [
            'bold' => true,
            'size' => 16,
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
        ],
    ];
    
    $subtitleStyle = [
        'font' => [
            'bold' => true,
            'size' => 14,
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
        ],
    ];
    
    $headerStyle = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => 'DC3545'],
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
    
    $cellStyle = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
        'alignment' => [
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
    ];
    
    // Establecer encabezado
    $sheet->setCellValue('A1', 'FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.');
    $sheet->mergeCells('A1:G1');
    $sheet->getStyle('A1')->applyFromArray($titleStyle);
    
    $sheet->setCellValue('A2', 'LISTADO DE REPORTES DIARIOS DE PRODUCCIÓN');
    $sheet->mergeCells('A2:G2');
    $sheet->getStyle('A2')->applyFromArray($subtitleStyle);
    
    // Filtros aplicados
    $filtros = [];
    if ($supervisorId) {
        $supervisorInfo = obtenerEmpleados('', 'supervisor')['data'];
        $supervisorNombre = '';
        foreach ($supervisorInfo as $supervisor) {
            if ($supervisor['id'] == $supervisorId) {
                $supervisorNombre = $supervisor['nombre_completo'];
                break;
            }
        }
        $filtros[] = "Supervisor: " . $supervisorNombre;
    }
    if ($fechaInicio) {
        $filtros[] = "Fecha inicio: " . date('d/m/Y', strtotime($fechaInicio));
    }
    
    if ($fechaFin) {
        $filtros[] = "Fecha fin: " . date('d/m/Y', strtotime($fechaFin));
    }
    
    $sheet->setCellValue('A4', 'Filtros aplicados:');
    $sheet->setCellValue('B4', implode(' | ', $filtros));
    $sheet->mergeCells('B4:G4');
    $sheet->getStyle('A4')->getFont()->setBold(true);
    
    // Encabezados de tabla
    $sheet->setCellValue('A6', 'ID');
    $sheet->setCellValue('B6', 'Supervisor');
    $sheet->setCellValue('C6', 'Área');
    $sheet->setCellValue('D6', 'Fecha');
    $sheet->setCellValue('E6', 'Asistencia');
    $sheet->setCellValue('F6', 'Actividades');
    $sheet->setCellValue('G6', 'Fecha Creación');
    $sheet->getStyle('A6:G6')->applyFromArray($headerStyle);
    
    // Llenar datos
    $row = 7;
    foreach ($reportes as $reporte) {
        $sheet->setCellValue('A' . $row, $reporte['id']);
        $sheet->setCellValue('B' . $row, $reporte['supervisor_nombre']);
        $sheet->setCellValue('C' . $row, $reporte['area']);
        $sheet->setCellValue('D' . $row, date('d/m/Y', strtotime($reporte['fecha'])));
        $sheet->setCellValue('E' . $row, $reporte['asistencia']);
        $sheet->setCellValue('F' . $row, substr($reporte['actividades'] ?? '', 0, 100) . (strlen($reporte['actividades'] ?? '') > 100 ? '...' : ''));
        $sheet->setCellValue('G' . $row, date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])));
        
        $sheet->getStyle('A' . $row . ':G' . $row)->applyFromArray($cellStyle);
        $row++;
    }
    
    // Pie de página
    $row++;
    $sheet->setCellValue('A' . $row, 'Documento generado el ' . date('d/m/Y H:i') . ' por el Sistema de Reportes de Producción.');
    $sheet->mergeCells('A' . $row . ':G' . $row);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Autoajustar ancho de columnas
    foreach(range('A', 'G') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Generar archivo Excel
    $writer = new Xlsx($spreadsheet);
    
    // Preparar para descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Listado_Reportes_' . date('Ymd') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
}

// Función auxiliar para formatear tiempo
function formatearTiempoExcel($minutos) {
    $minutos = intval($minutos);
    
    if ($minutos === 0) return '0';
    
    // Convertir minutos a horas decimales
    $horasDecimal = $minutos / 60;
    return number_format($horasDecimal, 1);
}

// Función auxiliar para obtener la letra de columna en Excel
function getExcelColumn($colNumber) {
    $dividend = $colNumber;
    $columnName = '';
    
    while ($dividend > 0) {
        $modulo = ($dividend - 1) % 26;
        $columnName = chr(65 + $modulo) . $columnName;
        $dividend = floor(($dividend - $modulo) / 26);
    }
    
    return $columnName;
}