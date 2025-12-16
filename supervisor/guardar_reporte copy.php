<?php
// supervisor/guardar_reporte.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar datos
    if (empty($_POST['supervisor_id']) || empty($_POST['fecha'])) {
        header('Location: reporte.php?error=1');
        exit;
    }
    
    // Datos básicos del reporte
    $datosReporte = [
        'supervisor_id' => $_POST['supervisor_id'],
        'area' => $_POST['area'] ?? '',
        'asistencia' => $_POST['asistencia'] ?? 0,
        'fecha' => $_POST['fecha'],
        'actividades' => $_POST['actividades'] ?? ''
    ];
    
    // Procesar OTs del reporte
    $ots = [];
    
    if (isset($_POST['ot_codigo']) && is_array($_POST['ot_codigo'])) {
        $otCodigos = $_POST['ot_codigo'];
        $otPorcentajes = $_POST['ot_porcentaje'] ?? [];
        $otOrdenes = $_POST['ot_orden'] ?? [];
        $otTiempoMuerto = $_POST['ot_tiempo_muerto'] ?? [];
        
        foreach ($otCodigos as $index => $codigo) {
            if (!empty($codigo)) {
                $ots[] = [
                    'ot_codigo' => $codigo,
                    'porcentaje_avance' => $otPorcentajes[$index] ?? 0,
                    'orden' => $otOrdenes[$index] ?? $index,
                    'es_tiempo_muerto' => isset($otTiempoMuerto[$index]) ? (int)$otTiempoMuerto[$index] : 0
                ];
            }
        }
    }
    
    $datosReporte['ots'] = $ots;
    
    // Procesar detalles (horas trabajadas)
    $detalles = [];
    
    if (isset($_POST['empleado_id']) && is_array($_POST['empleado_id'])) {
        $empleadoIds = $_POST['empleado_id'];
        $tiemposOrdinarios = $_POST['to'] ?? [];
        $tiemposExtra = $_POST['te'] ?? [];
        
        foreach ($empleadoIds as $empleadoId) {
            // Procesar cada OT para este empleado
            if (isset($tiemposOrdinarios[$empleadoId]) && is_array($tiemposOrdinarios[$empleadoId])) {
                foreach ($tiemposOrdinarios[$empleadoId] as $otCodigo => $to) {
                    $te = $tiemposExtra[$empleadoId][$otCodigo] ?? 0;
                    
                    // Solo agregar si hay tiempo registrado
                    if ($to > 0 || $te > 0) {
                        $detalles[] = [
                            'empleado_id' => $empleadoId,
                            'ot_codigo' => $otCodigo,
                            'tiempo_ordinario' => $to,
                            'tiempo_extra' => $te
                        ];
                    }
                }
            }
        }
    }
    
    $datosReporte['detalles'] = $detalles;
    
    // Procesar demoras
    $demoras = [];
    
    if (isset($_POST['demora_tipo']) && is_array($_POST['demora_tipo'])) {
        $tiposDemora = $_POST['demora_tipo'];
        $areasDemora = $_POST['demora_area'] ?? [];
        $iniciosDemora = $_POST['demora_inicio'] ?? [];
        $finalesDemora = $_POST['demora_final'] ?? [];
        $tiemposDemora = $_POST['demora_tiempo'] ?? [];
        $motivosDemora = $_POST['demora_motivo'] ?? [];
        
        foreach ($tiposDemora as $index => $tipo) {
            if (!empty($tipo) && isset($areasDemora[$index])) {
                $demoras[] = [
                    'tipo_demora' => $tipo,
                    'area' => $areasDemora[$index],
                    'hora_inicio' => $iniciosDemora[$index],
                    'hora_final' => $finalesDemora[$index],
                    'tiempo_transcurrido' => $tiemposDemora[$index] ?? 0,
                    'motivo' => $motivosDemora[$index] ?? ''
                ];
            }
        }
    }
    
    $datosReporte['demoras'] = $demoras;
    
    // Guardar reporte con la función actualizada
    $resultado = crearReporteV2($datosReporte);
    
    if ($resultado['status']) {
        header('Location: reporte.php?success=1&id=' . $resultado['id']);
        exit;
    } else {
        header('Location: reporte.php?error=2&msg=' . urlencode($resultado['message']));
        exit;
    }
    
} else {
    // Si no es POST, redireccionar
    header('Location: reporte.php');
    exit;
}