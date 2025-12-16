<?php
// supervisor/guardar_reporte.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Función auxiliar para convertir minutos a formato HH:MM (útil para mostrar en reportes)
function minutosAHorasYMinutos($totalMinutos) {
    $horas = floor($totalMinutos / 60);
    $minutos = $totalMinutos % 60;
    
    if ($horas > 0 && $minutos > 0) {
        return $horas . 'h ' . $minutos . 'm';
    } elseif ($horas > 0) {
        return $horas . 'h';
    } elseif ($minutos > 0) {
        return $minutos . 'm';
    } else {
        return '0';
    }
}

// Función para validar tiempos
function validarTiempo($minutos) {
    $minutos = intval($minutos);
    
    // Validar que no sea negativo
    if ($minutos < 0) {
        return 0;
    }
    
    // Validar que no exceda un límite razonable (ej: 24 horas = 1440 minutos)
    if ($minutos > 1440) {
        return 1440;
    }
    
    return $minutos;
}

// Función para limpiar y validar datos de entrada
function limpiarDatos($datos) {
    if (is_array($datos)) {
        return array_map('limpiarDatos', $datos);
    }
    return htmlspecialchars(strip_tags(trim($datos)));
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Si no es AJAX, redirigir con error
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
        header('Location: reporte.php?error=metodo_no_permitido');
        exit;
    }
    
    // Si es AJAX, responder con JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido. Use POST.'
    ]);
    exit;
}

// Detectar si es una petición AJAX
$esAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Configurar el tipo de contenido solo para AJAX
if ($esAjax) {
    header('Content-Type: application/json');
}

try {
    // Validar datos básicos requeridos
    $camposRequeridos = ['supervisor_id', 'area', 'asistencia', 'fecha'];
    foreach ($camposRequeridos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            throw new Exception("El campo '$campo' es requerido.");
        }
    }

    // Datos básicos del reporte
    $datos = [
        'supervisor_id' => intval($_POST['supervisor_id']),
        'area' => limpiarDatos($_POST['area']),
        'asistencia' => intval($_POST['asistencia']),
        'fecha' => limpiarDatos($_POST['fecha']),
        'actividades' => limpiarDatos($_POST['actividades'] ?? '')
    ];

    // Validar supervisor_id
    if ($datos['supervisor_id'] <= 0) {
        throw new Exception("ID de supervisor inválido.");
    }

    // Validar asistencia
    if ($datos['asistencia'] < 0) {
        throw new Exception("La asistencia no puede ser negativa.");
    }

    // Validar fecha
    if (!DateTime::createFromFormat('Y-m-d', $datos['fecha'])) {
        throw new Exception("Formato de fecha inválido.");
    }

    // Procesar OTs
    $ots = [];
    if (isset($_POST['ot_codigo']) && is_array($_POST['ot_codigo'])) {
        foreach ($_POST['ot_codigo'] as $index => $otCodigo) {
            if (!empty($otCodigo)) {
                $porcentaje = isset($_POST['ot_porcentaje'][$index]) ? 
                             floatval($_POST['ot_porcentaje'][$index]) : 0;
                $orden = isset($_POST['ot_orden'][$index]) ? 
                        intval($_POST['ot_orden'][$index]) : $index;

                // Validar porcentaje
                if ($porcentaje < 0 || $porcentaje > 100) {
                    $porcentaje = 0;
                }

                $ots[] = [
                    'ot_codigo' => limpiarDatos($otCodigo),
                    'porcentaje_avance' => $porcentaje,
                    'orden' => $orden
                ];
            }
        }
    }
    $datos['ots'] = $ots;

    // Procesar detalles de tiempo (PARTE IMPORTANTE - CORREGIDA)
    $detalles = [];
    
    // Procesar tiempos ordinarios
    if (isset($_POST['to']) && is_array($_POST['to'])) {
        foreach ($_POST['to'] as $empleadoId => $tiemposOT) {
            $empleadoId = intval($empleadoId);
            if ($empleadoId <= 0) continue;

            foreach ($tiemposOT as $otCodigo => $tiempoMinutos) {
                if (empty($otCodigo)) continue;
                
                // Los tiempos ya vienen en minutos totales desde el JavaScript
                $tiempoMinutos = validarTiempo($tiempoMinutos);
                
                if ($tiempoMinutos > 0) {
                    // Buscar si ya existe un registro para este empleado y OT
                    $key = $empleadoId . '_' . $otCodigo;
                    if (!isset($detalles[$key])) {
                        $detalles[$key] = [
                            'empleado_id' => $empleadoId,
                            'ot_codigo' => limpiarDatos($otCodigo),
                            'tiempo_ordinario' => 0,
                            'tiempo_extra' => 0
                        ];
                    }
                    $detalles[$key]['tiempo_ordinario'] = $tiempoMinutos;
                }
            }
        }
    }
    
    // Procesar tiempos extra
    if (isset($_POST['te']) && is_array($_POST['te'])) {
        foreach ($_POST['te'] as $empleadoId => $tiemposOT) {
            $empleadoId = intval($empleadoId);
            if ($empleadoId <= 0) continue;

            foreach ($tiemposOT as $otCodigo => $tiempoMinutos) {
                if (empty($otCodigo)) continue;
                
                // Los tiempos ya vienen en minutos totales desde el JavaScript
                $tiempoMinutos = validarTiempo($tiempoMinutos);
                
                if ($tiempoMinutos > 0) {
                    // Buscar si ya existe un registro para este empleado y OT
                    $key = $empleadoId . '_' . $otCodigo;
                    if (!isset($detalles[$key])) {
                        $detalles[$key] = [
                            'empleado_id' => $empleadoId,
                            'ot_codigo' => limpiarDatos($otCodigo),
                            'tiempo_ordinario' => 0,
                            'tiempo_extra' => 0
                        ];
                    }
                    $detalles[$key]['tiempo_extra'] = $tiempoMinutos;
                }
            }
        }
    }
    
    // Convertir detalles a array indexado
    $datos['detalles'] = array_values($detalles);
    
    // Procesar demoras
    $demoras = [];
    if (isset($_POST['demora_tipo']) && is_array($_POST['demora_tipo'])) {
        foreach ($_POST['demora_tipo'] as $index => $tipo) {
            if (!empty($tipo)) {
                $horaInicio = isset($_POST['demora_inicio'][$index]) ? 
                             limpiarDatos($_POST['demora_inicio'][$index]) : '';
                $horaFinal = isset($_POST['demora_final'][$index]) ? 
                            limpiarDatos($_POST['demora_final'][$index]) : '';
                $tiempoTranscurrido = isset($_POST['demora_tiempo'][$index]) ? 
                                     intval($_POST['demora_tiempo'][$index]) : 0;

                // Validar formato de hora (HH:MM)
                if (!empty($horaInicio) && !preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $horaInicio)) {
                    throw new Exception("Formato de hora de inicio inválido en demora " . ($index + 1));
                }
                if (!empty($horaFinal) && !preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $horaFinal)) {
                    throw new Exception("Formato de hora final inválido en demora " . ($index + 1));
                }

                $demoras[] = [
                    'tipo_demora' => limpiarDatos($tipo),
                    'area' => limpiarDatos($_POST['demora_area'][$index] ?? ''),
                    'hora_inicio' => $horaInicio,
                    'hora_final' => $horaFinal,
                    'tiempo_transcurrido' => max(0, $tiempoTranscurrido), // No permitir negativos
                    'motivo' => limpiarDatos($_POST['demora_motivo'][$index] ?? '')
                ];
            }
        }
    }
    $datos['demoras'] = $demoras;

    // Procesar reparaciones (ACTUALIZADO PARA INCLUIR EMPLEADOS)
    $reparaciones = [];
    if (isset($_POST['reparacion_ot']) && is_array($_POST['reparacion_ot'])) {
        foreach ($_POST['reparacion_ot'] as $index => $otCodigo) {
            if (!empty($otCodigo)) {
                $tiempoMinutos = isset($_POST['reparacion_tiempo'][$index]) ? 
                               validarTiempo($_POST['reparacion_tiempo'][$index]) : 0;
                $descripcion = isset($_POST['reparacion_descripcion'][$index]) ? 
                             limpiarDatos($_POST['reparacion_descripcion'][$index]) : '';
                $empleadoId = isset($_POST['reparacion_empleado_id'][$index]) && !empty($_POST['reparacion_empleado_id'][$index]) ? 
                            intval($_POST['reparacion_empleado_id'][$index]) : null;

                if ($tiempoMinutos > 0) {
                    $reparaciones[] = [
                        'ot_codigo' => limpiarDatos($otCodigo),
                        'tiempo_reparacion' => $tiempoMinutos,
                        'descripcion' => $descripcion,
                        'empleado_id' => $empleadoId
                    ];
                }
            }
        }
    }
    $datos['reparaciones'] = $reparaciones;

    // Validar que al menos hay algo que guardar
    if (empty($datos['ots']) && empty($datos['detalles']) && empty($datos['demoras']) && empty($datos['actividades'])) {
        throw new Exception("El reporte debe contener al menos una OT, tiempo trabajado, demora o actividad.");
    }

    // Log para debug (opcional - remover en producción)
    error_log("POST reparacion_empleado_id: " . json_encode($_POST['reparacion_empleado_id'] ?? 'NO_SET'));
    error_log("Datos del reporte a guardar: " . json_encode($datos));

    // Crear el reporte usando la versión actualizada
    $resultado = crearReporteV2($datos);
    
    // Manejar respuesta exitosa
    if ($esAjax) {
        echo json_encode([
            'success' => true,
            'message' => 'Reporte guardado exitosamente.',
            'data' => $resultado
        ]);
    } else {
        // Redirigir con mensaje de éxito
        header('Location: reporte.php?success=1&message=' . urlencode('Reporte guardado exitosamente'));
        exit;
    }

} catch (Exception $e) {
    // Manejo de errores
    error_log("Error al guardar reporte: " . $e->getMessage());
    
    if ($esAjax) {
        echo json_encode([
            'success' => false,
            'message' => 'Error al guardar el reporte: ' . $e->getMessage(),
            'error_code' => $e->getCode()
        ]);
    } else {
        // Redirigir con mensaje de error
        header('Location: reporte.php?error=1&message=' . urlencode('Error al guardar el reporte: ' . $e->getMessage()));
        exit;
    }
}

// Llamar debug si está en modo desarrollo
// debugPost();
?>