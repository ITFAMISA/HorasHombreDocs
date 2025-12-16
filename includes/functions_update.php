<?php
// includes/functions_update.php
// Este archivo agrega funciones adicionales a functions.php (cargado por Composer)

// Función actualizada para crear un reporte con OTs variables
function crearReporteV2($datos) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    // Comenzar transacción
    $conn->begin_transaction();
    
    try {
        // Insertar reporte
        $stmt = $conn->prepare("INSERT INTO reportes 
                               (supervisor_id, area, asistencia, fecha, actividades) 
                               VALUES (?, ?, ?, ?, ?)");
        
        $stmt->bind_param('isiss', 
            $datos['supervisor_id'],
            $datos['area'],
            $datos['asistencia'],
            $datos['fecha'],
            $datos['actividades']
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Error al crear reporte: ' . $stmt->error);
        }
        
        $reporteId = $stmt->insert_id;
        $stmt->close();
        
        // Insertar OTs
        if (isset($datos['ots']) && !empty($datos['ots'])) {
            $stmt = $conn->prepare("INSERT INTO reporte_ots 
                                  (reporte_id, ot_codigo, porcentaje_avance, orden) 
                                  VALUES (?, ?, ?, ?)");
            
            foreach ($datos['ots'] as $ot) {
                $stmt->bind_param('isii', 
                    $reporteId,
                    $ot['ot_codigo'],
                    $ot['porcentaje_avance'],
                    $ot['orden']
                );
                
                if (!$stmt->execute()) {
                    throw new Exception('Error al insertar OT: ' . $stmt->error);
                }
            }
            
            $stmt->close();
        }
        
        // Insertar detalles (horas trabajadas)
        if (isset($datos['detalles']) && !empty($datos['detalles'])) {
            $stmt = $conn->prepare("INSERT INTO reporte_detalles 
                                   (reporte_id, empleado_id, ot_codigo, tiempo_ordinario, tiempo_extra) 
                                   VALUES (?, ?, ?, ?, ?)");
            
            foreach ($datos['detalles'] as $detalle) {
                $stmt->bind_param('iisii', 
                    $reporteId,
                    $detalle['empleado_id'],
                    $detalle['ot_codigo'],
                    $detalle['tiempo_ordinario'],
                    $detalle['tiempo_extra']
                );
                
                if (!$stmt->execute()) {
                    throw new Exception('Error al insertar detalle: ' . $stmt->error);
                }
            }
            
            $stmt->close();
        }
        
        // Insertar demoras
        if (isset($datos['demoras']) && !empty($datos['demoras'])) {
            $stmt = $conn->prepare("INSERT INTO demoras 
                                   (reporte_id, tipo_demora, area, hora_inicio, hora_final, tiempo_transcurrido, motivo) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            foreach ($datos['demoras'] as $demora) {
                $stmt->bind_param('issssis', 
                    $reporteId,
                    $demora['tipo_demora'],
                    $demora['area'],
                    $demora['hora_inicio'],
                    $demora['hora_final'],
                    $demora['tiempo_transcurrido'],
                    $demora['motivo']
                );
                
                if (!$stmt->execute()) {
                    throw new Exception('Error al insertar demora: ' . $stmt->error);
                }
            }
            
            $stmt->close();
        }
        
        // Insertar reparaciones (ACTUALIZADO CON EMPLEADOS)
        if (isset($datos['reparaciones']) && !empty($datos['reparaciones'])) {
            // Verificar si la columna empleado_id existe en reporte_reparaciones
            $columnCheck = $conn->query("SHOW COLUMNS FROM reporte_reparaciones LIKE 'empleado_id'");
            $empleadoIdExists = $columnCheck && $columnCheck->num_rows > 0;
            
            if ($empleadoIdExists) {
                // Usar la tabla actualizada con empleado_id
                $stmtReparacion = $conn->prepare("INSERT INTO reporte_reparaciones 
                                                 (reporte_id, ot_codigo, tiempo_reparacion, descripcion, empleado_id) 
                                                 VALUES (?, ?, ?, ?, ?)");
            } else {
                // Usar la tabla original sin empleado_id
                $stmtReparacion = $conn->prepare("INSERT INTO reporte_reparaciones 
                                                 (reporte_id, ot_codigo, tiempo_reparacion, descripcion) 
                                                 VALUES (?, ?, ?, ?)");
            }
            
            foreach ($datos['reparaciones'] as $reparacion) {
                if ($empleadoIdExists) {
                    // Insertar con empleado_id
                    $stmtReparacion->bind_param('isisi', 
                        $reporteId,
                        $reparacion['ot_codigo'],
                        $reparacion['tiempo_reparacion'],
                        $reparacion['descripcion'],
                        $reparacion['empleado_id']
                    );
                } else {
                    // Insertar sin empleado_id (compatibilidad)
                    $stmtReparacion->bind_param('isis', 
                        $reporteId,
                        $reparacion['ot_codigo'],
                        $reparacion['tiempo_reparacion'],
                        $reparacion['descripcion']
                    );
                }
                
                if (!$stmtReparacion->execute()) {
                    throw new Exception('Error al insertar reparación: ' . $stmtReparacion->error);
                }
            }
            
        }
        
        // Confirmar transacción
        $conn->commit();
        
        closeMySQL($conn);
        
        return [
            'status' => true,
            'message' => 'Reporte creado correctamente',
            'id' => $reporteId
        ];
        
    } catch (Exception $e) {
        // Rollback en caso de error
        $conn->rollback();
        closeMySQL($conn);
        
        return [
            'status' => false,
            'message' => $e->getMessage()
        ];
    }
}

// Función para obtener reportes de reparaciones
function obtenerReporteReparaciones($fechaInicio, $fechaFin, $supervisorIds = []) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $whereConditions = ["r.fecha BETWEEN ? AND ?"];
    $paramTypes = 'ss';
    $params = [$fechaInicio, $fechaFin];
    
    if (!empty($supervisorIds)) {
        $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
        $whereConditions[] = "r.supervisor_id IN ($placeholders)";
        
        foreach ($supervisorIds as $id) {
            $params[] = $id;
            $paramTypes .= 'i';
        }
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Verificar si existe la columna empleado_id en reporte_reparaciones
    $empleadoIdExiste = false;
    $checkColumn = $conn->query("SHOW COLUMNS FROM reporte_reparaciones LIKE 'empleado_id'");
    if ($checkColumn && $checkColumn->num_rows > 0) {
        $empleadoIdExiste = true;
    }
    
    if ($empleadoIdExiste) {
        // Query con información de empleados asignados (usando columna empleado_id directamente)
        $sql = "SELECT 
                    r.id as reporte_id,
                    r.fecha,
                    r.area,
                    es.ficha AS supervisor_ficha,
                    es.nombre_completo AS supervisor_nombre,
                    rr.ot_codigo,
                    rr.tiempo_reparacion,
                    rr.descripcion,
                    rr.fecha_creacion as fecha_registro,
                    rr.empleado_id,
                    COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto,
                    ee.ficha as empleado_ficha,
                    ee.nombre_completo as empleado_nombre,
                    ee.puesto as empleado_puesto,
                    rr.tiempo_reparacion as tiempo_asignado
                FROM reportes r
                JOIN empleados es ON r.supervisor_id = es.id
                JOIN reporte_reparaciones rr ON r.id = rr.reporte_id
                LEFT JOIN empleados ee ON rr.empleado_id = ee.id
                LEFT JOIN ots_manuales otm ON rr.ot_codigo = otm.codigo
                WHERE $whereClause
                ORDER BY 
                    rr.fecha_creacion DESC,
                    r.fecha DESC,
                    rr.ot_codigo";
    } else {
        // Query original sin información de empleados
        $sql = "SELECT 
                    r.id as reporte_id,
                    r.fecha,
                    r.area,
                    es.ficha AS supervisor_ficha,
                    es.nombre_completo AS supervisor_nombre,
                    rr.ot_codigo,
                    rr.tiempo_reparacion,
                    rr.descripcion,
                    rr.fecha_creacion as fecha_registro,
                    COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto,
                    NULL as empleado_id,
                    NULL as tiempo_asignado,
                    NULL as empleado_ficha,
                    NULL as empleado_nombre,
                    NULL as empleado_puesto
                FROM reportes r
                JOIN empleados es ON r.supervisor_id = es.id
                JOIN reporte_reparaciones rr ON r.id = rr.reporte_id
                LEFT JOIN ots_manuales otm ON rr.ot_codigo = otm.codigo
                WHERE $whereClause
                ORDER BY 
                    rr.fecha_creacion DESC,
                    r.fecha DESC,
                    rr.ot_codigo";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $datos = [];
    $otsUnicas = [];
    
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
        $otsUnicas[$row['ot_codigo']] = true;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    // Obtener nombres de equipos
    $resultadoNombres = obtenerNombresEquiposBatch(array_keys($otsUnicas), false);
    
    // Manejar tanto formato de debug como directo
    if (is_array($resultadoNombres) && isset($resultadoNombres['nombres'])) {
        $nombresEquipos = $resultadoNombres['nombres'];
    } else {
        $nombresEquipos = $resultadoNombres;
    }
    
    // Asignar nombres de equipos
    foreach ($datos as &$row) {
        $row['nombre_equipo'] = isset($nombresEquipos[$row['ot_codigo']]) ? 
                                $nombresEquipos[$row['ot_codigo']] : null;
    }
    
    return [
        'status' => true,
        'data' => $datos
    ];
}

// Función actualizada para obtener detalle completo de un reporte
function obtenerDetalleReporteV2($reporteId) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    // Obtener información básica del reporte
    $stmt = $conn->prepare("SELECT r.*, e.nombre_completo as supervisor_nombre 
                           FROM reportes r
                           JOIN empleados e ON r.supervisor_id = e.id
                           WHERE r.id = ?");
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        closeMySQL($conn);
        return [
            'status' => false,
            'message' => 'Reporte no encontrado'
        ];
    }
    
    $reporte = $result->fetch_assoc();
    $stmt->close();
    
    // Obtener OTs del reporte
    $stmt = $conn->prepare("SELECT ro.*, otm.es_tiempo_muerto
                           FROM reporte_ots ro
                           LEFT JOIN ots_manuales otm ON ro.ot_codigo = otm.codigo
                           WHERE ro.reporte_id = ?
                           ORDER BY ro.orden ASC");
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $ots = [];
    while ($row = $result->fetch_assoc()) {
        $ots[] = $row;
    }
    
    $reporte['ots'] = $ots;
    $stmt->close();
    
    // Obtener detalles de horas trabajadas
    $stmt = $conn->prepare("SELECT rd.*, e.ficha, e.nombre_completo, e.puesto 
                           FROM reporte_detalles rd
                           JOIN empleados e ON rd.empleado_id = e.id
                           WHERE rd.reporte_id = ?
                           ORDER BY e.nombre_completo ASC, rd.ot_codigo ASC");
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $detalles = [];
    while ($row = $result->fetch_assoc()) {
        $detalles[] = $row;
    }
    
    $reporte['detalles'] = $detalles;
    $stmt->close();
    
    // Obtener demoras
    $stmt = $conn->prepare("SELECT * FROM demoras 
                           WHERE reporte_id = ?
                           ORDER BY hora_inicio ASC");
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $demoras = [];
    while ($row = $result->fetch_assoc()) {
        $demoras[] = $row;
    }
    
    $reporte['demoras'] = $demoras;
    $stmt->close();
    
    // Verificar si la columna empleado_id existe en reporte_reparaciones
    $columnCheck = $conn->query("SHOW COLUMNS FROM reporte_reparaciones LIKE 'empleado_id'");
    $empleadoIdExists = $columnCheck && $columnCheck->num_rows > 0;
    
    // Obtener reparaciones con información de empleados asignados (si la columna existe)
    if ($empleadoIdExists) {
        $stmt = $conn->prepare("SELECT rr.*, 
                                       e.nombre_completo as empleado_nombre, 
                                       e.ficha as empleado_ficha
                               FROM reporte_reparaciones rr
                               LEFT JOIN empleados e ON rr.empleado_id = e.id
                               WHERE rr.reporte_id = ?
                               ORDER BY rr.ot_codigo ASC");
    } else {
        // Versión sin empleado_id para compatibilidad
        $stmt = $conn->prepare("SELECT *, 
                                       NULL as empleado_id,
                                       NULL as empleado_nombre, 
                                       NULL as empleado_ficha
                               FROM reporte_reparaciones
                               WHERE reporte_id = ?
                               ORDER BY ot_codigo ASC");
    }
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reparaciones = [];
    while ($row = $result->fetch_assoc()) {
        $reparaciones[] = $row;
    }
    
    $reporte['reparaciones'] = $reparaciones;
    $stmt->close();
    
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $reporte
    ];
}

// Función para obtener OTs manuales con información de tiempo muerto
function obtenerOTsManuales() {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $sql = "SELECT * FROM ots_manuales ORDER BY codigo ASC";
    $result = $conn->query($sql);
    
    if (!$result) {
        closeMySQL($conn);
        return [
            'status' => false,
            'message' => 'Error al ejecutar consulta: ' . $conn->error
        ];
    }
    
    $ots = [];
    while ($row = $result->fetch_assoc()) {
        $ots[] = $row;
    }
    
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $ots
    ];
}

// Función para crear OT manual
function crearOTManualV2($codigo, $descripcion = '', $esTiempoMuerto = false) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $stmt = $conn->prepare("INSERT INTO ots_manuales (codigo, descripcion, es_tiempo_muerto) VALUES (?, ?, ?)");
    $tiempoMuerto = $esTiempoMuerto ? 1 : 0;
    $stmt->bind_param('ssi', $codigo, $descripcion, $tiempoMuerto);
    
    $result = $stmt->execute();
    $error = $stmt->error;
    
    $stmt->close();
    closeMySQL($conn);
    
    if ($result) {
        return [
            'status' => true,
            'message' => 'OT manual creada correctamente'
        ];
    } else {
        return [
            'status' => false,
            'message' => 'Error al crear OT manual: ' . $error
        ];
    }
}

// Función para actualizar OT manual
function actualizarOTManual($id, $codigo, $descripcion = '', $esTiempoMuerto = false) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $stmt = $conn->prepare("UPDATE ots_manuales SET codigo = ?, descripcion = ?, es_tiempo_muerto = ? WHERE id = ?");
    $tiempoMuerto = $esTiempoMuerto ? 1 : 0;
    $stmt->bind_param('ssii', $codigo, $descripcion, $tiempoMuerto, $id);
    
    $result = $stmt->execute();
    $error = $stmt->error;
    
    $stmt->close();
    closeMySQL($conn);
    
    if ($result) {
        return [
            'status' => true,
            'message' => 'OT manual actualizada correctamente'
        ];
    } else {
        return [
            'status' => false,
            'message' => 'Error al actualizar OT manual: ' . $error
        ];
    }
}

// Función para obtener el reporte de tiempo por OT
function obtenerTiemposPorOT($otCodigo = null, $fechaInicio = null, $fechaFin = null) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $sql = "SELECT 
                rd.ot_codigo,
                r.fecha,
                SUM(rd.tiempo_ordinario) AS total_tiempo_ordinario,
                SUM(rd.tiempo_extra) AS total_tiempo_extra,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) AS total_tiempo,
                COUNT(DISTINCT rd.empleado_id) AS total_empleados,
                COUNT(DISTINCT r.id) AS total_reportes,
                otm.es_tiempo_muerto
            FROM 
                reporte_detalles rd
            JOIN 
                reportes r ON rd.reporte_id = r.id
            LEFT JOIN
                ots_manuales otm ON rd.ot_codigo = otm.codigo
            WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if ($otCodigo !== null) {
        $sql .= " AND rd.ot_codigo = ?";
        $params[] = $otCodigo;
        $types .= "s";
    }
    
    if ($fechaInicio !== null) {
        $sql .= " AND r.fecha >= ?";
        $params[] = $fechaInicio;
        $types .= "s";
    }
    
    if ($fechaFin !== null) {
        $sql .= " AND r.fecha <= ?";
        $params[] = $fechaFin;
        $types .= "s";
    }
    
    $sql .= " GROUP BY rd.ot_codigo, r.fecha, otm.es_tiempo_muerto
             ORDER BY r.fecha DESC, rd.ot_codigo ASC";
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tiempos = [];
    while ($row = $result->fetch_assoc()) {
        $tiempos[] = $row;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $tiempos
    ];
}

// Función para obtener detalles de tiempo por OT
function obtenerDetallesTiempoPorOT($otCodigo, $fechaInicio = null, $fechaFin = null) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $sql = "SELECT 
                rd.id,
                r.id as reporte_id,
                r.fecha,
                r.area,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                rd.tiempo_ordinario,
                rd.tiempo_extra,
                (rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
                em_sup.nombre_completo as supervisor_nombre
            FROM 
                reporte_detalles rd
            JOIN 
                reportes r ON rd.reporte_id = r.id
            JOIN 
                empleados e ON rd.empleado_id = e.id
            JOIN
                empleados em_sup ON r.supervisor_id = em_sup.id
            WHERE 
                rd.ot_codigo = ?";
    
    $params = [$otCodigo];
    $types = "s";
    
    if ($fechaInicio !== null) {
        $sql .= " AND r.fecha >= ?";
        $params[] = $fechaInicio;
        $types .= "s";
    }
    
    if ($fechaFin !== null) {
        $sql .= " AND r.fecha <= ?";
        $params[] = $fechaFin;
        $types .= "s";
    }
    
    $sql .= " ORDER BY r.fecha DESC, e.nombre_completo ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $detalles = [];
    while ($row = $result->fetch_assoc()) {
        $detalles[] = $row;
    }
    
    $stmt->close();
    
    // Obtener info de tiempo muerto para esta OT
    $stmt = $conn->prepare("SELECT es_tiempo_muerto FROM ots_manuales WHERE codigo = ?");
    $stmt->bind_param('s', $otCodigo);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $esTiempoMuerto = false;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $esTiempoMuerto = (bool)$row['es_tiempo_muerto'];
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    // Calcular totales
    $totalOrdinario = 0;
    $totalExtra = 0;
    $totalGeneral = 0;
    $totalEmpleados = [];
    
    foreach ($detalles as $detalle) {
        $totalOrdinario += $detalle['tiempo_ordinario'];
        $totalExtra += $detalle['tiempo_extra'];
        $totalGeneral += $detalle['tiempo_total'];
        //$totalEmpleados[$detalle['empleado_id']] = true;
    }
    
    // Obtener tiempos de reparación para esta OT
    $tiemposReparacion = obtenerTiemposReparacionPorOT($otCodigo, $fechaInicio, $fechaFin);
    
    // Calcular total general incluyendo reparaciones
    $totalConReparaciones = $totalGeneral + $tiemposReparacion['total_tiempo_minutos'];
    
    return [
        'status' => true,
        'data' => [
            'detalles' => $detalles,
            'ot_codigo' => $otCodigo,
            'es_tiempo_muerto' => $esTiempoMuerto,
            'total_ordinario' => $totalOrdinario,
            'total_extra' => $totalExtra,
            'total_general' => $totalGeneral,
            'total_con_reparaciones' => $totalConReparaciones,
            'total_empleados' => count($totalEmpleados),
            'total_registros' => count($detalles),
            'tiempos_reparacion' => $tiemposReparacion
        ]
    ];
}

// Función para obtener tiempos de reparación por OT
function obtenerTiemposReparacionPorOT($otCodigo, $fechaInicio = null, $fechaFin = null) {
    $conn = connectMySQL();
    if (!$conn) {
        return [];
    }
    
    // Verificar si existe la tabla de detalle de empleados
    $tablaEmpleadosExiste = false;
    $checkTable = $conn->query("SHOW TABLES LIKE 'reporte_reparaciones_detalle'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $tablaEmpleadosExiste = true;
    }
    
    if ($tablaEmpleadosExiste) {
        $sql = "SELECT 
                    rr.id,
                    rr.tiempo_reparacion,
                    rr.descripcion,
                    rr.fecha_creacion,
                    r.fecha as fecha_reporte,
                    em_sup.nombre_completo as supervisor_nombre,
                    em_sup.ficha as supervisor_ficha,
                    r.area,
                    rrd.empleado_id,
                    rrd.tiempo_asignado,
                    ee.ficha as empleado_ficha,
                    ee.nombre_completo as empleado_nombre,
                    ee.puesto as empleado_puesto
                FROM 
                    reporte_reparaciones rr
                JOIN 
                    reportes r ON rr.reporte_id = r.id
                JOIN
                    empleados em_sup ON r.supervisor_id = em_sup.id
                LEFT JOIN
                    reporte_reparaciones_detalle rrd ON rr.id = rrd.reparacion_id
                LEFT JOIN
                    empleados ee ON rrd.empleado_id = ee.id
                WHERE 
                    rr.ot_codigo = ?";
    } else {
        $sql = "SELECT 
                    rr.id,
                    rr.tiempo_reparacion,
                    rr.descripcion,
                    rr.fecha_creacion,
                    r.fecha as fecha_reporte,
                    em_sup.nombre_completo as supervisor_nombre,
                    em_sup.ficha as supervisor_ficha,
                    r.area,
                    NULL as empleado_id,
                    NULL as tiempo_asignado,
                    NULL as empleado_ficha,
                    NULL as empleado_nombre,
                    NULL as empleado_puesto
                FROM 
                    reporte_reparaciones rr
                JOIN 
                    reportes r ON rr.reporte_id = r.id
                JOIN
                    empleados em_sup ON r.supervisor_id = em_sup.id
                WHERE 
                    rr.ot_codigo = ?";
    }
    
    $params = [$otCodigo];
    $types = "s";
    
    if ($fechaInicio !== null) {
        $sql .= " AND r.fecha >= ?";
        $params[] = $fechaInicio;
        $types .= "s";
    }
    
    if ($fechaFin !== null) {
        $sql .= " AND r.fecha <= ?";
        $params[] = $fechaFin;
        $types .= "s";
    }
    
    $sql .= " ORDER BY r.fecha DESC, rr.fecha_creacion DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reparaciones = [];
    $totalTiempo = 0;
    
    while ($row = $result->fetch_assoc()) {
        $reparaciones[] = $row;
        $totalTiempo += $row['tiempo_reparacion'];
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'detalles' => $reparaciones,
        'total_tiempo_minutos' => $totalTiempo,
        'total_tiempo_horas' => round($totalTiempo / 60, 2),
        'total_registros' => count($reparaciones)
    ];
}

function obtenerOTsConTiempo() {
    global $conn;
    
    $resultado = [
        'status' => false,
        'message' => '',
        'data' => []
    ];
    
    try {
        // Consulta que obtiene solo OTs con tiempo registrado
        $sql = "SELECT DISTINCT ot_codigo FROM reporte_detalle 
                WHERE ot_codigo IS NOT NULL AND ot_codigo != '' 
                ORDER BY ot_codigo ASC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        
        $ots = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $ots[] = $row['ot_codigo'];
        }
        
        $resultado['status'] = true;
        $resultado['data'] = $ots;
    } catch (PDOException $e) {
        $resultado['message'] = "Error al obtener OTs con tiempo: " . $e->getMessage();
    }
    
    return $resultado;
}

// Función para obtener información de un empleado por ID
function obtenerEmpleadoPorId($empleadoId) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $stmt = $conn->prepare("SELECT id, nombre_completo, ficha, puesto 
                           FROM empleados 
                           WHERE id = ?");
    
    $stmt->bind_param('i', $empleadoId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        closeMySQL($conn);
        return [
            'status' => false,
            'message' => 'Empleado no encontrado'
        ];
    }
    
    $empleado = $result->fetch_assoc();
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $empleado
    ];
}

