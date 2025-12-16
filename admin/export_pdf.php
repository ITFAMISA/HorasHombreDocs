<?php
// admin/export_pdf.php
//require_once '../includes/functions.php';
require_once '../includes/functions_update.php';
require '../vendor/autoload.php';
//require '../includes/db_connect.php';

// Validar parámetros
if (isset($_GET['ot_codigo']) && !empty($_GET['ot_codigo'])) {
    // Exportar reporte de tiempo por OT
    exportarTiempoPorOT($_GET['ot_codigo'], $_GET['fecha_inicio'] ?? null, $_GET['fecha_fin'] ?? null);
} elseif (isset($_GET['id'])) {
    // Exportar un reporte específico
    exportarReporteIndividual($_GET['id']);
} elseif (isset($_GET['todos']) && $_GET['todos'] == 1) {
    // Exportar múltiples reportes filtrados
    exportarReportesMultiples($_GET['supervisor_id'] ?? null, $_GET['fecha_inicio'] ?? null, $_GET['fecha_fin'] ?? null);
} else {
    echo "Parámetros incorrectos";
    exit;
}

function exportarTiempoPorOT($otCodigo, $fechaInicio = null, $fechaFin = null) {
    // Obtener datos
    $resultado = obtenerDetallesTiempoPorOT($otCodigo, $fechaInicio, $fechaFin);
    
    if (!$resultado['status'] || empty($resultado['data']['detalles'])) {
        echo "No hay datos para exportar.";
        exit;
    }
    
    $datos = $resultado['data'];
    
    // Configuración de mPDF
    $mpdf = new \Mpdf\Mpdf([
        'margin_left' => 10,
        'margin_right' => 10,
        'margin_top' => 15,
        'margin_bottom' => 15,
        'orientation' => 'L', // Landscape/horizontal
    ]);
    
    // Crear el HTML del reporte
    $html = '
    <style>
        body { font-family: Arial, sans-serif; font-size: 9pt; }
        .header { text-align: center; margin-bottom: 15px; }
        .title { font-size: 16pt; font-weight: bold; }
        .subtitle { font-size: 14pt; }
        .info-row { margin-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th { background-color: #DC3545; color: white; padding: 5px; text-align: center; }
        td { padding: 5px; border: 1px solid #dee2e6; }
        .section-title { background-color: #DC3545; color: white; padding: 5px; font-weight: bold; margin-top: 15px; }
        .centered { text-align: center; }
        /* Contenedor para los summary boxes */
        .summary-container { width: 100%; display: table; table-layout: fixed; margin-bottom: 15px; }
        /* Cada caja de resumen */
        .summary-box { 
            display: table-cell;
            border: 1px solid #dee2e6; 
            padding: 10px; 
            text-align: center;
        }
        .summary-box h3 { font-size: 16pt; margin: 5px 0; }
        .summary-box p { margin: 0; }
        .clearfix { clear: both; }
        .text-end { text-align: right; }
        .badge { display: inline-block; padding: 3px 6px; border-radius: 3px; font-size: 8pt; }
        .bg-warning { background-color: #ffc107; color: #212529; }
        .bg-dark { background-color: #343a40; color: white; }
        .footer { text-align: center; font-size: 8pt; margin-top: 20px; }
    </style>
    
    <div class="header">
        <div class="title">FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.</div>
        <div class="subtitle">REPORTE DE TIEMPOS POR ORDEN DE TRABAJO</div>
    </div>
    
    <div class="info-row">
        <table>
            <tr>
                <td><strong>OT:</strong> '.htmlspecialchars($otCodigo).
                ($datos['es_tiempo_muerto'] ? ' <span class="badge bg-warning">Tiempo Muerto</span>' : '').'</td>
                <td><strong>Período:</strong> '.
                ($fechaInicio ? date('d/m/Y', strtotime($fechaInicio)) : 'Inicio').
                ' - '.
                ($fechaFin ? date('d/m/Y', strtotime($fechaFin)) : 'Hoy').'</td>
                <td><strong>Fecha de Generación:</strong> '.date('d/m/Y H:i').'</td>
            </tr>
        </table>
    </div>
    
    <div class="section-title">Resumen</div>
    
    <div class="summary-container">
        <div class="summary-box">
            <h3>'.number_format($datos['total_general'] / 60, 1).'</h3>
            <p>Total Horas</p>
        </div>
        
        <div class="summary-box">
            <h3>'.number_format($datos['total_ordinario'] / 60, 1).'</h3>
            <p>Horas Ordinarias</p>
        </div>
        
        <div class="summary-box">
            <h3>'.number_format($datos['total_extra'] / 60, 1).'</h3>
            <p>Horas Extra</p>
        </div>
    </div>
    
    <div class="section-title">Detalle de Tiempos</div>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Ficha</th>
                <th>Nombre</th>
                <th>Puesto</th>
                <th>Tiempo Ordinario</th>
                <th>Tiempo Extra</th>
                <th>Tiempo Total</th>
                <th>Supervisor</th>
            </tr>
        </thead>
        <tbody>';
        
    foreach ($datos['detalles'] as $detalle) {
        $html .= '
            <tr>
                <td>'.date('d/m/Y', strtotime($detalle['fecha'])).'</td>
                <td>'.$detalle['ficha'].'</td>
                <td>'.htmlspecialchars($detalle['nombre_completo']).'</td>
                <td>'.htmlspecialchars($detalle['puesto']).'</td>
                <td>'.formatearTiempoPDF($detalle['tiempo_ordinario']).'</td>
                <td>'.formatearTiempoPDF($detalle['tiempo_extra']).'</td>
                <td>'.formatearTiempoPDF($detalle['tiempo_total']).'</td>
                <td>'.htmlspecialchars($detalle['supervisor_nombre']).'</td>
            </tr>';
    }
    
    $html .= '
        </tbody>
        <tfoot>
            <tr style="background-color: #343a40; color: white;">
                <th colspan="4" class="text-end">Totales:</th>
                <th>'.formatearTiempoPDF($datos['total_ordinario']).'</th>
                <th>'.formatearTiempoPDF($datos['total_extra']).'</th>
                <th>'.formatearTiempoPDF($datos['total_general']).'</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
    
    <div class="footer">
        Este documento es generado automáticamente por el Sistema de Reportes de Producción.
    </div>';
    
    // Generar PDF
    $mpdf->WriteHTML($html);
    
    // Enviar PDF al navegador
    $mpdf->Output('Tiempo_OT_'.$otCodigo.'_'.date('Ymd').'.pdf', \Mpdf\Output\Destination::INLINE);
    exit;
}

function exportarReporteIndividual($reporteId) {
    $resultado = obtenerDetalleReporteV2($reporteId);
    
    if (!$resultado['status']) {
        echo "Error: " . $resultado['message'];
        exit;
    }
    
    $reporte = $resultado['data'];
    
    // Configuración de mPDF
    $mpdf = new \Mpdf\Mpdf([
        'margin_left' => 10,
        'margin_right' => 10,
        'margin_top' => 15,
        'margin_bottom' => 15,
        'orientation' => 'L', // Landscape/horizontal
    ]);
    
    // Crear el HTML del reporte
    $html = '
    <style>
        body { font-family: Arial, sans-serif; font-size: 9pt; }
        .header { text-align: center; margin-bottom: 15px; }
        .title { font-size: 16pt; font-weight: bold; }
        .subtitle { font-size: 14pt; }
        .info-row { margin-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th { background-color: #DC3545; color: white; padding: 5px; text-align: center; }
        td { padding: 5px; border: 1px solid #dee2e6; }
        .section-title { background-color: #DC3545; color: white; padding: 5px; font-weight: bold; margin-top: 15px; }
        .centered { text-align: center; }
        .badge { display: inline-block; padding: 3px 6px; border-radius: 3px; font-size: 8pt; }
        .bg-warning { background-color: #ffc107; color: #212529; }
    </style>
    
    <div class="header">
        <div class="title">FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.</div>
        <div class="subtitle">REPORTE DIARIO DE SUPERVISIÓN DE PRODUCCIÓN</div>
    </div>
    
    <div class="info-row">
        <table>
            <tr>
                <td><strong>Folio:</strong> FO-PRO-49-'.$reporte['id'].'</td>
                <td><strong>Supervisor:</strong> '.htmlspecialchars($reporte['supervisor_nombre']).'</td>
                <td><strong>Área:</strong> '.htmlspecialchars($reporte['area']).'</td>
                <td><strong>Asistencia:</strong> '.$reporte['asistencia'].'</td>
                <td><strong>Fecha:</strong> '.date('d/m/Y', strtotime($reporte['fecha'])).'</td>
            </tr>
        </table>
    </div>
    
    <div class="section-title">Personal a Cargo</div>
    <table>
        <tr>
            <th>Ficha</th>
            <th>Nombre</th>
            <th>Cat</th>';
    
    // Extraer OTs únicas de los detalles (igual que hace la web y el Excel)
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
    if (!empty($otsCodigos)) {
        foreach ($otsCodigos as $codigo) {
            $esTiempoMuerto = isset($otsInfo[$codigo]) ? $otsInfo[$codigo]['es_tiempo_muerto'] : 0;
            $porcentaje = isset($otsInfo[$codigo]) ? $otsInfo[$codigo]['porcentaje'] : 0;

            $ots[$codigo] = [
                'codigo' => $codigo,
                'porcentaje' => $porcentaje,
                'es_tiempo_muerto' => $esTiempoMuerto
            ];

            $html .= '
            <th colspan="2">'.htmlspecialchars($codigo).
            ($esTiempoMuerto ? ' <span class="badge bg-warning">TM</span>' : '').'</th>';
        }
    }
    
    $html .= '
        </tr>
        <tr>
            <th colspan="3"></th>';
    
    // Encabezados TO/TE para cada OT
    foreach ($ots as $ot) {
        $html .= '
            <th>T.O.</th>
            <th>T.E.</th>';
    }
    
    $html .= '
        </tr>';
    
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
        foreach ($empleadosTiempos as $empleadoId => $empleado) {
            $html .= '
        <tr>
            <td>'.$empleado['ficha'].'</td>
            <td>'.htmlspecialchars($empleado['nombre']).'</td>
            <td>'.substr($empleado['puesto'], 0, 1).'</td>';
            
            // Agregar tiempos para cada OT
            foreach ($ots as $otCodigo => $ot) {
                $to = isset($empleado['tiempos'][$otCodigo]) ? $empleado['tiempos'][$otCodigo]['to'] : 0;
                $te = isset($empleado['tiempos'][$otCodigo]) ? $empleado['tiempos'][$otCodigo]['te'] : 0;
                
                $html .= '
            <td>'.formatearTiempoPDF($to).'</td>
            <td>'.formatearTiempoPDF($te).'</td>';
            }
            
            $html .= '
        </tr>';
        }
    } else {
        $columnCount = 3 + (count($ots) * 2);
        $html .= '
        <tr>
            <td colspan="'.$columnCount.'" class="centered">No hay datos de personal registrados</td>
        </tr>';
    }
    
    $html .= '
    </table>
    
    <table>
        <tr>
            <th>TOTAL DE HRS EN CADA O.T.</th>';
    
    // Calcular totales para cada OT
    foreach ($ots as $otCodigo => $ot) {
        $totalMinutos = 0;
        
        foreach ($empleadosTiempos as $empleadoId => $empleado) {
            if (isset($empleado['tiempos'][$otCodigo])) {
                $totalMinutos += intval($empleado['tiempos'][$otCodigo]['to']) + intval($empleado['tiempos'][$otCodigo]['te']);
            }
        }
        
        $totalHoras = number_format($totalMinutos / 60, 1);
        $html .= '
            <th>'.$totalHoras.'</th>';
    }
    
    $html .= '
        </tr>
        <tr>
            <th>ESTATUS DEL PROYECTO (% DE AVANCE)</th>';
    
    // Mostrar porcentajes de avance
    foreach ($ots as $otCodigo => $ot) {
        $html .= '
            <th>'.$ot['porcentaje'].'%</th>';
    }
    
    $html .= '
        </tr>
    </table>
    
    <div class="section-title">ACTIVIDADES REALIZADAS</div>
    <div style="padding: 10px; border: 1px solid #dee2e6; min-height: 60px;">
        '.nl2br(htmlspecialchars($reporte['actividades'] ?? 'No se registraron actividades')).'
    </div>
    
    <div class="section-title">DEMORAS</div>
    <table>
        <tr>
            <th style="width: 15%">TIPO DE DEMORA</th>
            <th style="width: 20%">ÁREA</th>
            <th style="width: 10%">INICIO</th>
            <th style="width: 10%">FINAL</th>
            <th style="width: 10%">T. TRANS</th>
            <th style="width: 35%">MOTIVO</th>
        </tr>';
    
    // Llenar datos de demoras
    if (isset($reporte['demoras']) && !empty($reporte['demoras'])) {
        foreach ($reporte['demoras'] as $demora) {
            $html .= '
        <tr>
            <td>'.htmlspecialchars($demora['tipo_demora']).'</td>
            <td>'.htmlspecialchars($demora['area']).'</td>
            <td>'.$demora['hora_inicio'].'</td>
            <td>'.$demora['hora_final'].'</td>
            <td>'.$demora['tiempo_transcurrido'].' min</td>
            <td>'.htmlspecialchars($demora['motivo']).'</td>
        </tr>';
        }
    } else {
        $html .= '
        <tr>
            <td colspan="6" class="centered">No hay demoras registradas</td>
        </tr>';
    }
    
    $html .= '
    </table>';
    
    // Sección de reparaciones
    $html .= '
    <div class="section-title">REPARACIONES</div>
    <table>';
    
    // Verificar si hay empleados asignados en las reparaciones
    $hayEmpleadosEnReparaciones = false;
    if (isset($reporte['reparaciones']) && !empty($reporte['reparaciones'])) {
        foreach ($reporte['reparaciones'] as $rep) {
            if (!empty($rep['empleado_nombre'])) {
                $hayEmpleadosEnReparaciones = true;
                break;
            }
        }
    }
    
    // Encabezados dinámicos
    $html .= '<tr>';
    $html .= '<th style="width: 20%">ORDEN DE TRABAJO</th>';
    $html .= '<th style="width: 15%">TIEMPO REPARACIÓN</th>';
    if ($hayEmpleadosEnReparaciones) {
        $html .= '<th style="width: 25%">EMPLEADO ASIGNADO</th>';
        $html .= '<th style="width: 40%">DESCRIPCIÓN</th>';
    } else {
        $html .= '<th style="width: 65%">DESCRIPCIÓN</th>';
    }
    $html .= '</tr>';
    
    // Llenar datos de reparaciones
    if (isset($reporte['reparaciones']) && !empty($reporte['reparaciones'])) {
        foreach ($reporte['reparaciones'] as $reparacion) {
            $html .= '<tr>';
            $html .= '<td><span class="badge bg-warning">'.htmlspecialchars($reparacion['ot_codigo']).'</span></td>';
            $html .= '<td><strong>'.formatearTiempoPDF($reparacion['tiempo_reparacion']).'</strong></td>';
            
            if ($hayEmpleadosEnReparaciones) {
                if (!empty($reparacion['empleado_nombre'])) {
                    $html .= '<td><strong>'.htmlspecialchars($reparacion['empleado_nombre']).'</strong><br><small>Ficha: '.$reparacion['empleado_ficha'].'</small></td>';
                } else {
                    $html .= '<td><em>Reparación general</em></td>';
                }
            }
            
            $html .= '<td>'.(htmlspecialchars($reparacion['descripcion']) ?: '<em>Sin descripción</em>').'</td>';
            $html .= '</tr>';
        }
    } else {
        $colspan = $hayEmpleadosEnReparaciones ? '4' : '3';
        $html .= '<tr><td colspan="'.$colspan.'" class="centered">No hay reparaciones registradas</td></tr>';
    }
    
    $html .= '
    </table>
    
    <div class="footer" style="text-align: center; margin-top: 20px; font-size: 8pt;">
        Documento generado el '.date('d/m/Y H:i').' por el Sistema de Reportes de Producción.
    </div>';
    
    // Generar PDF
    $mpdf->WriteHTML($html);
    
    // Enviar PDF al navegador
    $mpdf->Output('Reporte_'.$reporte['id'].'_'.date('Ymd').'.pdf', \Mpdf\Output\Destination::INLINE);
    exit;
}

function exportarReportesMultiples($supervisorId = null, $fechaInicio = null, $fechaFin = null) {
    $resultadoReportes = obtenerReportes($supervisorId, $fechaInicio, $fechaFin);
    
    if (!$resultadoReportes['status'] || empty($resultadoReportes['data'])) {
        echo "No hay reportes para exportar con los filtros seleccionados.";
        exit;
    }
    
    $reportes = $resultadoReportes['data'];
    
    // Configuración de mPDF
    $mpdf = new \Mpdf\Mpdf([
        'margin_left' => 10,
        'margin_right' => 10,
        'margin_top' => 15,
        'margin_bottom' => 15,
        'orientation' => 'L', // Landscape/horizontal
    ]);
    
    // Crear el HTML del listado
    $html = '
    <style>
        body { font-family: Arial, sans-serif; font-size: 9pt; }
        .header { text-align: center; margin-bottom: 15px; }
        .title { font-size: 16pt; font-weight: bold; }
        .filters { margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th { background-color: #DC3545; color: white; padding: 5px; text-align: center; }
        td { padding: 5px; border: 1px solid #dee2e6; }
    </style>
    
    <div class="header">
        <div class="title">FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.</div>
        <div class="subtitle">LISTADO DE REPORTES DIARIOS DE PRODUCCIÓN</div>
    </div>
    
    <div class="filters">
        <strong>Filtros aplicados:</strong> ';
    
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
    
    $html .= implode(' | ', $filtros) . '
    </div>
    
    <table>
        <tr>
            <th>ID</th>
            <th>Supervisor</th>
            <th>Área</th>
            <th>Fecha</th>
            <th>Asistencia</th>
            <th>Actividades</th>
            <th>Fecha Creación</th>
        </tr>';
    
    // Llenar datos
    foreach ($reportes as $reporte) {
        $html .= '
        <tr>
            <td>'.$reporte['id'].'</td>
            <td>'.htmlspecialchars($reporte['supervisor_nombre']).'</td>
            <td>'.htmlspecialchars($reporte['area']).'</td>
            <td>'.date('d/m/Y', strtotime($reporte['fecha'])).'</td>
            <td>'.$reporte['asistencia'].'</td>
            <td>'.htmlspecialchars(substr($reporte['actividades'] ?? '', 0, 100)).(strlen($reporte['actividades'] ?? '') > 100 ? '...' : '').'</td>
            <td>'.date('d/m/Y H:i', strtotime($reporte['fecha_creacion'])).'</td>
        </tr>';
    }
    
    $html .= '
    </table>
    
    <div class="footer" style="text-align: center; margin-top: 20px; font-size: 8pt;">
        Documento generado el '.date('d/m/Y H:i').' por el Sistema de Reportes de Producción.
    </div>';
    
    // Generar PDF
    $mpdf->WriteHTML($html);
    
    // Enviar PDF al navegador
    $mpdf->Output('Listado_Reportes_'.date('Ymd').'.pdf', \Mpdf\Output\Destination::INLINE);
    exit;
}

// Función auxiliar para formatear tiempo
function formatearTiempoPDF($minutos) {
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