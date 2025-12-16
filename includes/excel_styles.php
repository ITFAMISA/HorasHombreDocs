<?php
// includes/excel_styles.php
// Funciones y estilos estandarizados para exportaciones Excel en todo el sistema

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

/**
 * Configurar título principal del documento
 */
function setDocumentTitle($sheet, $title, $lastColumn = 'L', $row = 1) {
    $range = 'A' . $row . ':' . $lastColumn . $row;
    $sheet->setCellValue('A' . $row, $title);
    $sheet->mergeCells($range);
    $sheet->getStyle('A' . $row)->applyFromArray([
        'font' => [
            'bold' => true,
            'size' => 16,
            'color' => ['rgb' => '2C3E50']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'F8F9FA']
        ]
    ]);
    $sheet->getRowDimension($row)->setRowHeight(25);
    return $row + 1;
}

/**
 * Configurar información del reporte (período, fecha generación, etc.)
 */
function setReportInfo($sheet, $info, $startRow = 3) {
    $currentRow = $startRow;
    foreach ($info as $label => $value) {
        $sheet->setCellValue('A' . $currentRow, $label . ':');
        $sheet->setCellValue('B' . $currentRow, $value);
        $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A' . $currentRow)->getFont()->getColor()->setRGB('495057');
        $sheet->getStyle('B' . $currentRow)->getFont()->setSize(10);
        $currentRow++;
    }
    return $currentRow + 1;
}

/**
 * Configurar sección de resumen con estadísticas
 */
function setSummarySection($sheet, $title, $stats, $startRow, $specialFormatting = []) {
    $currentRow = $startRow;
    
    // Título de la sección
    $sheet->setCellValue('A' . $currentRow, $title);
    $sheet->getStyle('A' . $currentRow)->applyFromArray([
        'font' => [
            'bold' => true,
            'size' => 14,
            'color' => ['rgb' => '2C3E50']
        ]
    ]);
    $currentRow++;
    
    // Estadísticas
    foreach ($stats as $label => $value) {
        $sheet->setCellValue('A' . $currentRow, $label);
        $sheet->setCellValue('B' . $currentRow, $value);
        $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true)->setSize(10);
        
        // Aplicar formato especial si está definido
        if (isset($specialFormatting[$label])) {
            $format = $specialFormatting[$label];
            if (isset($format['color'])) {
                $sheet->getStyle('A' . $currentRow)->getFont()->getColor()->setRGB($format['color']);
            }
            if (isset($format['bold']) && $format['bold']) {
                $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
                $sheet->getStyle('B' . $currentRow)->getFont()->setBold(true);
            }
        }
        $currentRow++;
    }
    
    return $currentRow + 1;
}

/**
 * Configurar encabezados de tabla con colores personalizados
 */
function setTableHeaders($sheet, $headers, $row, $specialColumns = []) {
    $columns = range('A', chr(64 + count($headers)));
    
    for ($i = 0; $i < count($headers); $i++) {
        $sheet->setCellValue($columns[$i] . $row, $headers[$i]);
        $sheet->getStyle($columns[$i] . $row)->getFont()
            ->setBold(true)
            ->setSize(10)
            ->getColor()->setRGB('FFFFFF');
        
        // Color de fondo según tipo de columna
        $backgroundColor = '4472C4'; // Azul por defecto
        if (in_array($i, $specialColumns['repairs'] ?? [])) {
            $backgroundColor = 'E74C3C'; // Rojo para reparaciones
        } elseif (in_array($i, $specialColumns['success'] ?? [])) {
            $backgroundColor = '28A745'; // Verde para éxito/completado
        } elseif (in_array($i, $specialColumns['warning'] ?? [])) {
            $backgroundColor = 'FFC107'; // Amarillo para advertencia
        }
        
        $sheet->getStyle($columns[$i] . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB($backgroundColor);
        
        // Autoajustar ancho
        $sheet->getColumnDimension($columns[$i])->setAutoSize(true);
    }
    
    // Ajustar altura de fila
    $sheet->getRowDimension($row)->setRowHeight(20);
    
    return $columns;
}

/**
 * Aplicar formato a fila de datos con destacados especiales
 */
function formatDataRow($sheet, $data, $columns, $row, $specialFormatting = []) {
    for ($i = 0; $i < count($data); $i++) {
        $sheet->setCellValue($columns[$i] . $row, $data[$i]);
        
        // Aplicar formatos especiales
        if (isset($specialFormatting['bold']) && in_array($i, $specialFormatting['bold'])) {
            $sheet->getStyle($columns[$i] . $row)->getFont()->setBold(true);
        }
        
        if (isset($specialFormatting['background']) && in_array($i, $specialFormatting['background'])) {
            $sheet->getStyle($columns[$i] . $row)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB($specialFormatting['backgroundColor'] ?? 'FDE7E7');
        }
        
        if (isset($specialFormatting['color']) && in_array($i, $specialFormatting['color'])) {
            $sheet->getStyle($columns[$i] . $row)->getFont()
                ->getColor()->setRGB($specialFormatting['textColor'] ?? 'E74C3C');
        }
    }
}

/**
 * Aplicar bordes a tabla completa
 */
function applyTableBorders($sheet, $startRow, $endRow, $lastColumn, $specialBorders = []) {
    $range = 'A' . $startRow . ':' . $lastColumn . $endRow;
    
    // Bordes básicos
    $sheet->getStyle($range)->getBorders()->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN)
        ->getColor()->setRGB('DEE2E6');
    
    // Bordes especiales para secciones destacadas
    foreach ($specialBorders as $specialRange => $borderStyle) {
        $sheet->getStyle($specialRange)->getBorders()->getOutline()
            ->setBorderStyle($borderStyle['style'] ?? Border::BORDER_MEDIUM)
            ->getColor()->setRGB($borderStyle['color'] ?? '007BFF');
    }
}

/**
 * Función utilitaria para formatear tiempo en horas decimales
 */
function formatTimeForExcel($minutes) {
    $minutes = intval($minutes);
    return $minutes === 0 ? 0 : round($minutes / 60, 2);
}

/**
 * Configurar encabezados de descarga Excel
 */
function setExcelDownloadHeaders($filename) {
    // Limpiar cualquier salida previa
    if (ob_get_contents()) {
        ob_end_clean();
    }
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    header('Expires: 0');
}

/**
 * Aplicar tema consistente a toda la hoja
 */
function applyConsistentTheme($sheet) {
    // Configurar fuente por defecto
    $sheet->getParent()->getDefaultStyle()->getFont()
        ->setName('Arial')
        ->setSize(10);
    
    // Configurar colores de tema
    $sheet->getTabColor()->setRGB('4472C4');
}

/**
 * Configuración de estilos predefinidos
 */
function getStandardStyles() {
    return [
        'title' => [
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => '2C3E50']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F8F9FA']
            ]
        ],
        'section_header' => [
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '2C3E50']
            ]
        ],
        'table_header_primary' => [
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ]
        ],
        'table_header_repair' => [
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E74C3C']
            ]
        ],
        'repair_highlight' => [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FDE7E7']
            ],
            'font' => [
                'bold' => true
            ]
        ]
    ];
}
?>