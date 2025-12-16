<?php
// includes/functions.php
require_once __DIR__ . '/db_connect.php';

// Función para importar empleados desde JSON
function importarEmpleadosDesdeJSON($filepath) {
    try {
        // Verificar que el archivo existe
        if (!file_exists($filepath)) {
            return [
                'status' => false,
                'message' => 'El archivo no existe: ' . $filepath
            ];
        }

        // Leer y corregir el archivo JSON
        $jsonContent = file_get_contents($filepath);
        
        // Intentar diferentes estrategias de corrección
        // 1. Forzar UTF-8
        $jsonContent = utf8_encode($jsonContent);
        
        // 2. Eliminar BOM si existe
        $bom = pack('H*', 'EFBBBF');
        $jsonContent = preg_replace("/^$bom/", '', $jsonContent);
        
        $empleados = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Si aún hay error, intentar estrategia alternativa
            $jsonContent = mb_convert_encoding($jsonContent, 'UTF-8', 'AUTO');
            $empleados = json_decode($jsonContent, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'status' => false,
                    'message' => 'Error al decodificar JSON: ' . json_last_error_msg()
                ];
            }
        }
        

        // Conectar a la base de datos
        $conn = connectMySQL();
        if (!$conn) {
            return [
                'status' => false,
                'message' => 'Error al conectar con la base de datos'
            ];
        }

        $totalImportados = 0;
        $errores = [];

        // Procesar cada empleado
        foreach ($empleados as $empleado) {
            // Verificar campos requeridos
            if (!isset($empleado['NUMERO']) || !isset($empleado['NOMBRES']) || 
                !isset($empleado['APELLIDO_PATERNO']) || !isset($empleado['APELLIDO_MATERNO'])) {
                $errores[] = 'Empleado con datos incompletos: ' . json_encode($empleado);
                continue;
            }

            // Crear nombre completo
            $nombreCompleto = trim(ucfirst(strtolower($empleado['NOMBRES'])) . ' ' . 
                              ucfirst(strtolower($empleado['APELLIDO_PATERNO'])) . ' ' . 
                              ucfirst(strtolower($empleado['APELLIDO_MATERNO'])));

            // Preparar consulta
            $stmt = $conn->prepare("INSERT INTO empleados 
                                    (ficha, nombres, apellido_paterno, apellido_materno, nombre_completo, 
                                     fecha_ingreso, estatus, puesto) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                    ON DUPLICATE KEY UPDATE 
                                    nombres=VALUES(nombres), 
                                    apellido_paterno=VALUES(apellido_paterno),
                                    apellido_materno=VALUES(apellido_materno),
                                    nombre_completo=VALUES(nombre_completo),
                                    fecha_ingreso=VALUES(fecha_ingreso),
                                    estatus=VALUES(estatus),
                                    puesto=VALUES(puesto)");

            if (!$stmt) {
                $errores[] = 'Error al preparar la consulta: ' . $conn->error;
                continue;
            }

            $ficha = $empleado['NUMERO'];
            $nombres = $empleado['NOMBRES'];
            $apellidoPaterno = $empleado['APELLIDO_PATERNO'];
            $apellidoMaterno = $empleado['APELLIDO_MATERNO'];
            $fechaIngreso = isset($empleado['FECHA_INGRESO']) ? $empleado['FECHA_INGRESO'] : date('Y-m-d');
            $estatus = isset($empleado['ESTATUS']) ? $empleado['ESTATUS'] : 'A';
            $puesto = isset($empleado['NOMBRE_PUESTO']) ? $empleado['NOMBRE_PUESTO'] : '';

            $stmt->bind_param('isssssss', 
                $ficha, $nombres, $apellidoPaterno, $apellidoMaterno, 
                $nombreCompleto, $fechaIngreso, $estatus, $puesto);

            if ($stmt->execute()) {
                $totalImportados++;
            } else {
                $errores[] = "Error al insertar empleado {$ficha}: " . $stmt->error;
            }

            $stmt->close();
        }

        closeMySQL($conn);

        return [
            'status' => true,
            'total' => $totalImportados,
            'errores' => $errores
        ];

    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

// Función para obtener empleados
function obtenerEmpleados($filtro = '', $tipo = '') {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }

    $sql = "SELECT * FROM empleados WHERE 1=1";
    
    // Aplicar filtro si existe
    if (!empty($filtro)) {
        $sql .= " AND (ficha LIKE ? OR nombre_completo LIKE ?)";
    }
    
    // Filtrar por tipo si se especifica
    if ($tipo === 'supervisor' || $tipo === 'operador') {
        $sql .= " AND tipo = ?";
    }
    
    $sql .= " ORDER BY nombre_completo ASC";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        closeMySQL($conn);
        return [
            'status' => false,
            'message' => 'Error al preparar la consulta: ' . $conn->error
        ];
    }
    
    // Enlazar parámetros según los filtros aplicados
    if (!empty($filtro) && ($tipo === 'supervisor' || $tipo === 'operador')) {
        $filtroParam = "%$filtro%";
        $stmt->bind_param("sss", $filtroParam, $filtroParam, $tipo);
    } elseif (!empty($filtro)) {
        $filtroParam = "%$filtro%";
        $stmt->bind_param("ss", $filtroParam, $filtroParam);
    } elseif ($tipo === 'supervisor' || $tipo === 'operador') {
        $stmt->bind_param("s", $tipo);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $empleados = [];
    while ($row = $result->fetch_assoc()) {
        $empleados[] = $row;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $empleados
    ];
}

// Función para crear o actualizar empleado
function guardarEmpleado($datos) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    // Verificar si es actualización o nuevo registro
    if (isset($datos['id']) && !empty($datos['id'])) {
        // Actualización
        $stmt = $conn->prepare("UPDATE empleados SET 
                                ficha = ?, 
                                nombres = ?, 
                                apellido_paterno = ?, 
                                apellido_materno = ?, 
                                nombre_completo = ?,
                                fecha_ingreso = ?, 
                                estatus = ?, 
                                puesto = ?, 
                                tipo = ?
                                WHERE id = ?");
        
        // Crear nombre completo
        $nombreCompleto = trim($datos['nombres'] . ' ' . $datos['apellido_paterno'] . ' ' . $datos['apellido_materno']);
        
        $stmt->bind_param('issssssssi', 
            $datos['ficha'],
            $datos['nombres'],
            $datos['apellido_paterno'],
            $datos['apellido_materno'],
            $nombreCompleto,
            $datos['fecha_ingreso'],
            $datos['estatus'],
            $datos['puesto'],
            $datos['tipo'],
            $datos['id']
        );
        
    } else {
        // Nuevo registro
        $stmt = $conn->prepare("INSERT INTO empleados 
                                (ficha, nombres, apellido_paterno, apellido_materno, nombre_completo, 
                                 fecha_ingreso, estatus, puesto, tipo) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        // Crear nombre completo
        $nombreCompleto = trim($datos['nombres'] . ' ' . $datos['apellido_paterno'] . ' ' . $datos['apellido_materno']);
        
        $stmt->bind_param('issssssss', 
            $datos['ficha'],
            $datos['nombres'],
            $datos['apellido_paterno'],
            $datos['apellido_materno'],
            $nombreCompleto,
            $datos['fecha_ingreso'],
            $datos['estatus'],
            $datos['puesto'],
            $datos['tipo']
        );
    }
    
    $result = $stmt->execute();
    $error = $stmt->error;
    $insertId = $stmt->insert_id;
    
    $stmt->close();
    closeMySQL($conn);
    
    if ($result) {
        return [
            'status' => true,
            'message' => isset($datos['id']) ? 'Empleado actualizado correctamente' : 'Empleado creado correctamente',
            'id' => isset($datos['id']) ? $datos['id'] : $insertId
        ];
    } else {
        return [
            'status' => false,
            'message' => 'Error al guardar: ' . $error
        ];
    }
}

// Función para obtener OTs desde SQL Server
function obtenerOTsDesdeSQL() {
    $conn = connectSQLServer();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con SQL Server'
        ];
    }
    
    $sql = "SELECT op.idordenprod, p.DescripcionLarga as nombre_equipo 
            FROM tb_OrdenProduccion op 
            LEFT JOIN tb_Productos p ON op.idproducto = p.idproducto";
    $stmt = sqlsrv_query($conn, $sql);
    
    if ($stmt === false) {
        closeSQLServer($conn);
        return [
            'status' => false,
            'message' => 'Error al ejecutar consulta: ' . print_r(sqlsrv_errors(), true)
        ];
    }
    
    $ots = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $ots[] = [
            'codigo' => $row['idordenprod'],
            'nombre_equipo' => $row['nombre_equipo']
        ];
    }
    
    closeSQLServer($conn);
    
    return [
        'status' => true,
        'data' => $ots
    ];
}

// Función para obtener el nombre del equipo por código de OT
function obtenerNombreEquipoPorOT($codigoOT) {
    // Cache estático para evitar consultas repetidas
    static $cache = [];
    
    if (isset($cache[$codigoOT])) {
        return $cache[$codigoOT];
    }
    
    // Primero buscar en OTs manuales (más rápido)
    try {
        $connMySQL = connectMySQL();
        if ($connMySQL) {
            $stmt = $connMySQL->prepare("SELECT descripcion FROM ots_manuales WHERE codigo = ?");
            $stmt->bind_param("s", $codigoOT);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $stmt->close();
                closeMySQL($connMySQL);
                $cache[$codigoOT] = $row['descripcion'];
                return $cache[$codigoOT];
            }
            
            $stmt->close();
            closeMySQL($connMySQL);
        }
    } catch (Exception $e) {
        error_log("Error al buscar OT manual: " . $e->getMessage());
    }
    
    // Si no se encuentra en OTs manuales, buscar en SQL Server
    try {
        $conn = connectSQLServer();
        if ($conn) {
            $sql = "SELECT p.DescripcionLarga as nombre_equipo 
                    FROM tb_OrdenProduccion op 
                    LEFT JOIN tb_Productos p ON op.idproducto = p.idproducto 
                    WHERE op.idordenprod = ?";
            $stmt = sqlsrv_query($conn, $sql, array($codigoOT));
            
            if ($stmt && $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                closeSQLServer($conn);
                $cache[$codigoOT] = $row['nombre_equipo'];
                return $cache[$codigoOT];
            }
            closeSQLServer($conn);
        }
    } catch (Exception $e) {
        error_log("Error al conectar con SQL Server para obtener nombre de equipo: " . $e->getMessage());
    }
    
    // Cache el resultado negativo también para evitar consultas repetidas
    $cache[$codigoOT] = null;
    return null; // No se encontró
}

// Función para obtener nombres de equipos de múltiples OTs de una vez (más eficiente)
function obtenerNombresEquiposBatch($codigosOT, $debug = false) {
    $nombresEquipos = [];
    $debugInfo = [];
    
    if (empty($codigosOT)) {
        return $debug ? ['nombres' => $nombresEquipos, 'debug' => ['No hay códigos OT para buscar']] : $nombresEquipos;
    }
    
    if ($debug) {
        $debugInfo[] = "🔍 Buscando " . count($codigosOT) . " OTs: " . implode(', ', array_slice($codigosOT, 0, 10)) . (count($codigosOT) > 10 ? '...' : '');
    }
    
    // Primero buscar todas las OTs manuales
    try {
        $connMySQL = connectMySQL();
        if ($connMySQL) {
            $placeholders = str_repeat('?,', count($codigosOT) - 1) . '?';
            $sql = "SELECT codigo, descripcion FROM ots_manuales WHERE codigo IN ($placeholders)";
            $stmt = $connMySQL->prepare($sql);
            $stmt->bind_param(str_repeat('s', count($codigosOT)), ...$codigosOT);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $encontradasMySQL = 0;
            while ($row = $result->fetch_assoc()) {
                $nombresEquipos[$row['codigo']] = $row['descripcion'];
                $encontradasMySQL++;
            }
            
            if ($debug) {
                $debugInfo[] = "📋 MySQL: Encontradas $encontradasMySQL OTs manuales con nombres";
            }
            
            $stmt->close();
            closeMySQL($connMySQL);
        }
    } catch (Exception $e) {
        if ($debug) {
            $debugInfo[] = "❌ Error MySQL: " . $e->getMessage();
        }
    }
    
    // Buscar las OTs restantes en SQL Server
    $otsPendientes = array_diff($codigosOT, array_keys($nombresEquipos));
    
    if ($debug) {
        $debugInfo[] = "🔄 Buscando " . count($otsPendientes) . " OTs restantes en SQL Server";
    }
    
    if (!empty($otsPendientes)) {
        if ($debug) {
            $debugInfo[] = "📝 Enviando TODOS los códigos a SQL Server tal como están: " . implode(', ', array_slice($otsPendientes, 0, 10)) . (count($otsPendientes) > 10 ? '...' : '');
        }
        
        try {
            $conn = connectSQLServer();
            if ($conn) {
                // Construir consulta dinámicamente para evitar problemas de parámetros
                $quotedOTs = array_map(function($ot) {
                    return "N'" . str_replace("'", "''", $ot) . "'";
                }, $otsPendientes);
                
                $otList = implode(', ', $quotedOTs);
                $sql = "SELECT op.idordenprod, p.DescripcionLarga as nombre_equipo 
                        FROM tb_OrdenProduccion op 
                        LEFT JOIN tb_Productos p ON op.idproducto = p.idproducto 
                        WHERE op.idordenprod IN ($otList)";
                
                if ($debug) {
                    $debugInfo[] = "🗄️ SQL Query Final: " . substr($sql, 0, 200) . "...";
                }
                
                $stmt = sqlsrv_query($conn, $sql);
                
                if ($stmt) {
                    $encontradasSQLServer = 0;
                    $conNombreSQLServer = 0;
                    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                        $encontradasSQLServer++;
                        if ($row['nombre_equipo'] !== null && trim($row['nombre_equipo']) !== '') {
                            $nombresEquipos[$row['idordenprod']] = $row['nombre_equipo'];
                            $conNombreSQLServer++;
                        }
                    }
                    if ($debug) {
                        $debugInfo[] = "🗄️ SQL Server: Encontradas $encontradasSQLServer OTs, $conNombreSQLServer con nombres de equipo";
                    }
                } else {
                    if ($debug) {
                        $debugInfo[] = "❌ Error consulta SQL Server: " . print_r(sqlsrv_errors(), true);
                    }
                }
                closeSQLServer($conn);
            } else {
                if ($debug) {
                    $debugInfo[] = "❌ No se pudo conectar a SQL Server";
                }
            }
        } catch (Exception $e) {
            if ($debug) {
                $debugInfo[] = "❌ Error SQL Server: " . $e->getMessage();
            }
        }
    }
    
    if ($debug) {
        $debugInfo[] = "✅ Resultado final: " . count($nombresEquipos) . " nombres de equipos encontrados de " . count($codigosOT) . " OTs";
        return ['nombres' => $nombresEquipos, 'debug' => $debugInfo];
    }
    
    return $nombresEquipos;
}

// Función para obtener OTs manuales


// Función para crear OT manual
function crearOTManual($codigo, $descripcion = '') {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $stmt = $conn->prepare("INSERT INTO ots_manuales (codigo, descripcion) VALUES (?, ?)");
    $stmt->bind_param('ss', $codigo, $descripcion);
    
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

// Función para crear cuadrilla
function crearCuadrilla($nombre, $supervisorId, $miembros = []) {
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
        // Insertar cuadrilla
        $stmt = $conn->prepare("INSERT INTO cuadrillas (nombre, supervisor_id) VALUES (?, ?)");
        $stmt->bind_param('si', $nombre, $supervisorId);
        
        if (!$stmt->execute()) {
            throw new Exception('Error al crear cuadrilla: ' . $stmt->error);
        }
        
        $cuadrillaId = $stmt->insert_id;
        $stmt->close();
        
        // Añadir miembros
        if (!empty($miembros)) {
            $stmt = $conn->prepare("INSERT INTO cuadrilla_miembros (cuadrilla_id, empleado_id) VALUES (?, ?)");
            
            foreach ($miembros as $miembroId) {
                $stmt->bind_param('ii', $cuadrillaId, $miembroId);
                
                if (!$stmt->execute()) {
                    throw new Exception('Error al añadir miembro: ' . $stmt->error);
                }
            }
            
            $stmt->close();
        }
        
        // Confirmar transacción
        $conn->commit();
        
        closeMySQL($conn);
        
        return [
            'status' => true,
            'message' => 'Cuadrilla creada correctamente',
            'id' => $cuadrillaId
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

// Función para obtener cuadrillas
function obtenerCuadrillas() {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $sql = "SELECT c.*, e.nombre_completo as supervisor_nombre
            FROM cuadrillas c
            JOIN empleados e ON c.supervisor_id = e.id
            WHERE c.estatus = 'A'
            ORDER BY c.nombre ASC";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        closeMySQL($conn);
        return [
            'status' => false,
            'message' => 'Error al ejecutar consulta: ' . $conn->error
        ];
    }
    
    $cuadrillas = [];
    while ($row = $result->fetch_assoc()) {
        $cuadrillas[] = $row;
    }
    
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $cuadrillas
    ];
}

// Función para obtener todas las cuadrillas (incluyendo inactivas) para gestión
function obtenerTodasLasCuadrillas() {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }

    $sql = "SELECT c.*, e.nombre_completo as supervisor_nombre
            FROM cuadrillas c
            JOIN empleados e ON c.supervisor_id = e.id
            ORDER BY c.estatus DESC, c.nombre ASC";

    $result = $conn->query($sql);

    if (!$result) {
        closeMySQL($conn);
        return [
            'status' => false,
            'message' => 'Error al ejecutar consulta: ' . $conn->error
        ];
    }

    $cuadrillas = [];
    while ($row = $result->fetch_assoc()) {
        $cuadrillas[] = $row;
    }

    closeMySQL($conn);

    return [
        'status' => true,
        'data' => $cuadrillas
    ];
}

// Función para obtener miembros de una cuadrilla
function obtenerMiembrosCuadrilla($cuadrillaId) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $stmt = $conn->prepare("SELECT cm.*, e.ficha, e.nombre_completo, e.tipo, e.puesto 
                           FROM cuadrilla_miembros cm
                           JOIN empleados e ON cm.empleado_id = e.id
                           WHERE cm.cuadrilla_id = ?
                           ORDER BY e.nombre_completo ASC");
    
    $stmt->bind_param('i', $cuadrillaId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $miembros = [];
    while ($row = $result->fetch_assoc()) {
        $miembros[] = $row;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $miembros
    ];
}

// Función para crear reporte
function crearReporte($datos) {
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
        
        // Insertar estatus de OTs
        if (isset($datos['estatus_ot']) && !empty($datos['estatus_ot'])) {
            $stmt = $conn->prepare("INSERT INTO reporte_estatus_ot 
                                   (reporte_id, ot_codigo, porcentaje_avance) 
                                   VALUES (?, ?, ?)");
            
            foreach ($datos['estatus_ot'] as $estatus) {
                $stmt->bind_param('isi', 
                    $reporteId,
                    $estatus['ot_codigo'],
                    $estatus['porcentaje_avance']
                );
                
                if (!$stmt->execute()) {
                    throw new Exception('Error al insertar estatus: ' . $stmt->error);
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

// Función para obtener reportes
function obtenerReportes($supervisorId = null, $fechaInicio = null, $fechaFin = null) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $sql = "SELECT r.*, e.nombre_completo as supervisor_nombre 
            FROM reportes r
            JOIN empleados e ON r.supervisor_id = e.id
            WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if ($supervisorId !== null) {
        $sql .= " AND r.supervisor_id = ?";
        $params[] = $supervisorId;
        $types .= "i";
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
    
    $sql .= " ORDER BY r.fecha DESC, r.id DESC";
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reportes = [];
    while ($row = $result->fetch_assoc()) {
        $reportes[] = $row;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $reportes
    ];
}

// Función para obtener detalle completo de un reporte
function obtenerDetalleReporte($reporteId) {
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
    
    // Obtener detalles de horas trabajadas
    $stmt = $conn->prepare("SELECT rd.*, e.ficha, e.nombre_completo, e.puesto 
                           FROM reporte_detalles rd
                           JOIN empleados e ON rd.empleado_id = e.id
                           WHERE rd.reporte_id = ?
                           ORDER BY e.nombre_completo ASC");
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $detalles = [];
    while ($row = $result->fetch_assoc()) {
        $detalles[] = $row;
    }
    
    $reporte['detalles'] = $detalles;
    $stmt->close();
    
    // Obtener estatus de OTs
    $stmt = $conn->prepare("SELECT * FROM reporte_estatus_ot 
                           WHERE reporte_id = ?");
    
    $stmt->bind_param('i', $reporteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $estatusOts = [];
    while ($row = $result->fetch_assoc()) {
        $estatusOts[] = $row;
    }
    
    $reporte['estatus_ot'] = $estatusOts;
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
    
    // Obtener reparaciones
    $stmt = $conn->prepare("SELECT * FROM reporte_reparaciones 
                           WHERE reporte_id = ?
                           ORDER BY ot_codigo ASC");
    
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
// Agregar esta función al archivo includes/functions.php

/**
 * Obtener lista de empleados con filtros opcionales
 */
function obtenerEmpleados2($busqueda = '', $puesto = '') {
    global $conn;
    
    $whereConditions = [];
    $params = [];
    
    // Filtro por búsqueda (nombre o ficha)
    if (!empty($busqueda)) {
        $whereConditions[] = "(nombre_completo LIKE ? OR ficha LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    // Filtro por puesto
    if (!empty($puesto)) {
        $whereConditions[] = "puesto = ?";
        $params[] = $puesto;
    }
    
    // Construir consulta
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $query = "
        SELECT 
            id,
            ficha,
            nombre_completo,
            puesto,
            activo,
            fecha_ingreso
        FROM empleados 
        $whereClause
        ORDER BY nombre_completo ASC
    ";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        
        return [
            'status' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'message' => 'Empleados obtenidos correctamente'
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'data' => [],
            'message' => 'Error al obtener empleados: ' . $e->getMessage()
        ];
    }
}

/**
 * Obtener estadísticas de horas por empleado en un período
 */
function obtenerEstadisticasHorasEmpleado($empleadoId, $fechaInicio, $fechaFin) {
    global $conn;
    
    $query = "
        SELECT 
            e.nombre_completo,
            e.ficha,
            e.puesto,
            SUM(rd.tiempo_ordinario) as total_ordinario,
            SUM(rd.tiempo_extra) as total_extra,
            COUNT(DISTINCT r.fecha) as dias_trabajados,
            COUNT(DISTINCT rd.ot_codigo) as ots_trabajadas,
            AVG(rd.tiempo_ordinario + rd.tiempo_extra) as promedio_diario
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        WHERE e.id = ? AND r.fecha BETWEEN ? AND ?
        GROUP BY e.id
    ";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute([$empleadoId, $fechaInicio, $fechaFin]);
        
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($resultado) {
            // Calcular métricas adicionales
            $resultado['total_general'] = $resultado['total_ordinario'] + $resultado['total_extra'];
            $resultado['porcentaje_extra'] = $resultado['total_general'] > 0 ? 
                round(($resultado['total_extra'] / $resultado['total_general']) * 100, 2) : 0;
            $resultado['promedio_diario'] = round($resultado['promedio_diario'], 1);
        }
        
        return [
            'status' => true,
            'data' => $resultado,
            'message' => 'Estadísticas obtenidas correctamente'
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'data' => null,
            'message' => 'Error al obtener estadísticas: ' . $e->getMessage()
        ];
    }
}

/**
 * Obtener top empleados por horas trabajadas
 */
function obtenerTopEmpleadosPorHoras($fechaInicio, $fechaFin, $limite = 10) {
    global $conn;
    
    $query = "
        SELECT 
            e.id,
            e.ficha,
            e.nombre_completo,
            e.puesto,
            SUM(rd.tiempo_ordinario) as total_ordinario,
            SUM(rd.tiempo_extra) as total_extra,
            SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_general,
            COUNT(DISTINCT r.fecha) as dias_trabajados
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        WHERE r.fecha BETWEEN ? AND ?
        GROUP BY e.id
        ORDER BY total_general DESC
        LIMIT ?
    ";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute([$fechaInicio, $fechaFin, $limite]);
        
        return [
            'status' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'message' => 'Top empleados obtenido correctamente'
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'data' => [],
            'message' => 'Error al obtener top empleados: ' . $e->getMessage()
        ];
    }
}

/**
 * Formatear tiempo de minutos a horas y minutos
 */
function formatearTiempo($minutos) {
    $minutos = intval($minutos);
    
    if ($minutos === 0) return '0';
    
    // Convertir minutos a horas decimales
    $horasDecimal = $minutos / 60;
    
    // Si es menos de 1 hora, mostrar en minutos con decimal
    if ($minutos < 60) {
        return number_format($horasDecimal, 1);
    } else {
        // Mostrar como horas decimales (ej: 5.5 para 5 horas y 30 minutos)
        return number_format($horasDecimal, 1);
    }
}

/**
 * Convertir horas a minutos
 */
function horasAMinutos($horas) {
    return intval($horas * 60);
}

/**
 * Validar formato de tiempo (HH:MM)
 */
function validarFormatoTiempo($tiempo) {
    return preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $tiempo);
}

/**
 * Convertir tiempo HH:MM a minutos
 */
function tiempoAMinutos($tiempo) {
    if (!validarFormatoTiempo($tiempo)) {
        return 0;
    }
    
    list($horas, $minutos) = explode(':', $tiempo);
    return (intval($horas) * 60) + intval($minutos);
}

/**
 * Convertir minutos a formato HH:MM
 */
function minutosATiempo($minutos) {
    $minutos = intval($minutos);
    $horas = floor($minutos / 60);
    $min = $minutos % 60;

    return sprintf('%02d:%02d', $horas, $min);
}

/**
 * Obtener todas las OTs únicas de los reportes
 */
function obtenerOTsDeReportes() {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }

    $sql = "SELECT DISTINCT rd.ot_codigo
            FROM reporte_detalles rd
            ORDER BY rd.ot_codigo ASC";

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
        $ots[] = $row['ot_codigo'];
    }

    closeMySQL($conn);

    return [
        'status' => true,
        'data' => $ots
    ];
}

/**
 * Obtener reporte de horas por OT con desglose mensual
 */
function obtenerReporteHorasPorOTMensual($fechaInicio, $fechaFin, $otCodigos = []) {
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

    // Si se seleccionaron OTs específicas
    if (!empty($otCodigos)) {
        $placeholders = implode(',', array_fill(0, count($otCodigos), '?'));
        $whereConditions[] = "rd.ot_codigo IN ($placeholders)";

        foreach ($otCodigos as $codigo) {
            $params[] = $codigo;
            $paramTypes .= 's';
        }
    }

    $whereClause = implode(' AND ', $whereConditions);

    $sql = "SELECT
                rd.ot_codigo,
                DATE_FORMAT(r.fecha, '%Y-%m') as mes,
                YEAR(r.fecha) as anio,
                MONTH(r.fecha) as numero_mes,
                SUM(rd.tiempo_ordinario) as tiempo_ordinario,
                SUM(rd.tiempo_extra) as tiempo_extra,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as tiempo_reparacion,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) + COALESCE(SUM(rr.tiempo_reparacion), 0) as total_minutos,
                COUNT(DISTINCT rd.empleado_id) as empleados_trabajando,
                COUNT(DISTINCT r.id) as reportes_count,
                COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto
            FROM reporte_detalles rd
            JOIN reportes r ON rd.reporte_id = r.id
            LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
            LEFT JOIN reporte_reparaciones rr ON (r.id = rr.reporte_id AND rd.ot_codigo = rr.ot_codigo)
            WHERE $whereClause
            GROUP BY rd.ot_codigo, DATE_FORMAT(r.fecha, '%Y-%m'), YEAR(r.fecha), MONTH(r.fecha), otm.es_tiempo_muerto
            ORDER BY rd.ot_codigo ASC, anio ASC, numero_mes ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $datos = [];
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
    }

    $stmt->close();
    closeMySQL($conn);

    return [
        'status' => true,
        'data' => $datos
    ];
}
