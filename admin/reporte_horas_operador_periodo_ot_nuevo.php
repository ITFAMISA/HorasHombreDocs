<?php
// admin/reporte_horas_operador_periodo_ot_nuevo.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Inicializar filtros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$area = isset($_GET['area']) ? $_GET['area'] : null;
$operadorIds = isset($_GET['operador_ids']) && is_array($_GET['operador_ids']) ? $_GET['operador_ids'] : [];

// Función para obtener reporte consolidado por operador
function obtenerReporteConsolidadoOperadores($fechaInicio = null, $fechaFin = null, $area = null, $operadorIds = []) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error de conexión a la base de datos',
            'data' => []
        ];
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
            COUNT(DISTINCT r.fecha) as dias_trabajados,
            COUNT(DISTINCT rd.ot_codigo) as ots_trabajadas,
            GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        $whereClause
        GROUP BY e.id, e.ficha, e.nombre_completo, e.puesto
        ORDER BY total_general DESC, e.nombre_completo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $datos = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Agregar información de reparaciones por separado
        foreach ($datos as &$operador) {
            $operador['total_reparacion'] = 0;
            $operador['reparaciones_realizadas'] = 0;
            $operador['total_con_reparacion'] = $operador['total_general'];
            
            // Obtener reparaciones para este empleado
            // Solo aplicar filtros de fecha y área, NO el filtro de empleado (ya lo tenemos)
            $repWhereConditions = [];
            $repParams = [$operador['empleado_id']];
            $repTypes = 'i';
            
            if ($fechaInicio) {
                $repWhereConditions[] = "r.fecha >= ?";
                $repParams[] = $fechaInicio;
                $repTypes .= 's';
            }
            
            if ($fechaFin) {
                $repWhereConditions[] = "r.fecha <= ?";
                $repParams[] = $fechaFin;
                $repTypes .= 's';
            }
            
            if ($area) {
                $repWhereConditions[] = "r.area = ?";
                $repParams[] = $area;
                $repTypes .= 's';
            }
            
            $repWhereClause = !empty($repWhereConditions) ? " AND " . implode(' AND ', $repWhereConditions) : '';
            
            $stmtRep = $conn->prepare("
                SELECT SUM(rr.tiempo_reparacion) as tiempo_reparacion,
                       COUNT(DISTINCT rr.ot_codigo) as cantidad_reparaciones
                FROM reporte_reparaciones rr
                JOIN reportes r ON rr.reporte_id = r.id
                WHERE rr.empleado_id = ? $repWhereClause
            ");
            
            $stmtRep->bind_param($repTypes, ...$repParams);
            
            $stmtRep->execute();
            $resultRep = $stmtRep->get_result();
            $reparaciones = $resultRep->fetch_assoc();
            $stmtRep->close();
            
            if ($reparaciones && $reparaciones['tiempo_reparacion'] > 0) {
                $operador['total_reparacion'] = $reparaciones['tiempo_reparacion'];
                $operador['reparaciones_realizadas'] = $reparaciones['cantidad_reparaciones'];
                $operador['total_con_reparacion'] = $operador['total_general'] + $operador['total_reparacion'];
            }
        }
        
        // Obtener empleados que SOLO tienen reparaciones (sin tiempo productivo)
        $empleadosExistentes = array_column($datos, 'empleado_id');
        
        // Construir consulta para empleados solo-reparación
        $soloRepWhereConditions = [];
        $soloRepParams = [];
        $soloRepTypes = '';
        
        // Aplicar los mismos filtros originales (fecha, área, operador)
        if ($fechaInicio) {
            $soloRepWhereConditions[] = "r.fecha >= ?";
            $soloRepParams[] = $fechaInicio;
            $soloRepTypes .= 's';
        }
        
        if ($fechaFin) {
            $soloRepWhereConditions[] = "r.fecha <= ?";
            $soloRepParams[] = $fechaFin;
            $soloRepTypes .= 's';
        }
        
        if ($area) {
            $soloRepWhereConditions[] = "r.area = ?";
            $soloRepParams[] = $area;
            $soloRepTypes .= 's';
        }
        
        if (!empty($operadorIds)) {
            $placeholders = implode(',', array_fill(0, count($operadorIds), '?'));
            $soloRepWhereConditions[] = "e.id IN ($placeholders)";
            foreach ($operadorIds as $id) {
                $soloRepParams[] = $id;
                $soloRepTypes .= 'i';
            }
        }
        
        // Excluir empleados que ya aparecieron en la primera consulta
        if (!empty($empleadosExistentes)) {
            $placeholdersExistentes = implode(',', array_fill(0, count($empleadosExistentes), '?'));
            $soloRepWhereConditions[] = "e.id NOT IN ($placeholdersExistentes)";
            foreach ($empleadosExistentes as $id) {
                $soloRepParams[] = $id;
                $soloRepTypes .= 'i';
            }
        }
        
        $soloRepWhereClause = !empty($soloRepWhereConditions) ? 'WHERE ' . implode(' AND ', $soloRepWhereConditions) : '';
        
        $querySoloReparaciones = "
            SELECT DISTINCT
                e.id as empleado_id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                0 as total_ordinario,
                0 as total_extra,
                0 as total_general,
                COUNT(DISTINCT r.fecha) as dias_trabajados,
                COUNT(DISTINCT rr.ot_codigo) as ots_trabajadas,
                GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas
            FROM empleados e
            INNER JOIN reporte_reparaciones rr ON e.id = rr.empleado_id
            INNER JOIN reportes r ON rr.reporte_id = r.id
            $soloRepWhereClause
            GROUP BY e.id, e.ficha, e.nombre_completo, e.puesto
        ";
        
        $stmtSolo = $conn->prepare($querySoloReparaciones);
        if (!empty($soloRepParams)) {
            $stmtSolo->bind_param($soloRepTypes, ...$soloRepParams);
        }
        
        $stmtSolo->execute();
        $resultSolo = $stmtSolo->get_result();
        $empleadosSoloReparaciones = $resultSolo->fetch_all(MYSQLI_ASSOC);
        $stmtSolo->close();
        
        // Agregar información de reparaciones para empleados solo-reparación
        foreach ($empleadosSoloReparaciones as &$operador) {
            // Obtener reparaciones para este empleado
            // Solo aplicar filtros de fecha y área, NO el filtro de empleado (ya lo tenemos)
            $repWhereConditions = [];
            $repParams = [$operador['empleado_id']];
            $repTypes = 'i';
            
            if ($fechaInicio) {
                $repWhereConditions[] = "r.fecha >= ?";
                $repParams[] = $fechaInicio;
                $repTypes .= 's';
            }
            
            if ($fechaFin) {
                $repWhereConditions[] = "r.fecha <= ?";
                $repParams[] = $fechaFin;
                $repTypes .= 's';
            }
            
            if ($area) {
                $repWhereConditions[] = "r.area = ?";
                $repParams[] = $area;
                $repTypes .= 's';
            }
            
            $repWhereClause = !empty($repWhereConditions) ? " AND " . implode(' AND ', $repWhereConditions) : '';
            
            $stmtRep = $conn->prepare("
                SELECT SUM(rr.tiempo_reparacion) as tiempo_reparacion,
                       COUNT(DISTINCT rr.ot_codigo) as cantidad_reparaciones
                FROM reporte_reparaciones rr
                JOIN reportes r ON rr.reporte_id = r.id
                WHERE rr.empleado_id = ? $repWhereClause
            ");
            
            $stmtRep->bind_param($repTypes, ...$repParams);
            
            $stmtRep->execute();
            $resultRep = $stmtRep->get_result();
            $reparaciones = $resultRep->fetch_assoc();
            $stmtRep->close();
            
            $operador['total_reparacion'] = $reparaciones['tiempo_reparacion'] ?? 0;
            $operador['reparaciones_realizadas'] = $reparaciones['cantidad_reparaciones'] ?? 0;
            $operador['total_con_reparacion'] = $operador['total_reparacion'];
        }
        
        // Combinar ambos arrays
        $datos = array_merge($datos, $empleadosSoloReparaciones);
        
        // Reordenar por total con reparaciones
        usort($datos, function($a, $b) {
            if ($b['total_con_reparacion'] == $a['total_con_reparacion']) {
                return strcmp($a['nombre_completo'], $b['nombre_completo']);
            }
            return $b['total_con_reparacion'] - $a['total_con_reparacion'];
        });
        
        return [
            'status' => true,
            'data' => $datos
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error al obtener reporte: ' . $e->getMessage(),
            'data' => []
        ];
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}

// Función para obtener detalle de un operador específico
function obtenerDetalleOperador($empleadoId, $fechaInicio = null, $fechaFin = null) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error de conexión a la base de datos',
            'data' => []
        ];
    }
    
    $whereConditions = ["e.id = ?"];
    $params = [$empleadoId];
    $types = 'i';
    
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
    
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Obtener desglose por OT con reparaciones
    $query = "
        SELECT 
            rd.ot_codigo,
            SUM(rd.tiempo_ordinario) as total_ordinario,
            SUM(rd.tiempo_extra) as total_extra,
            SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_general,
            COALESCE(SUM(rr.tiempo_reparacion), 0) as total_reparacion,
            SUM(rd.tiempo_ordinario + rd.tiempo_extra) + COALESCE(SUM(rr.tiempo_reparacion), 0) as total_con_reparacion,
            COUNT(DISTINCT r.fecha) as dias_trabajados,
            COUNT(DISTINCT CASE WHEN rr.id IS NOT NULL THEN r.fecha END) as dias_con_reparacion,
            GROUP_CONCAT(DISTINCT r.area ORDER BY r.area SEPARATOR ', ') as areas,
            GROUP_CONCAT(DISTINCT DATE_FORMAT(r.fecha, '%d/%m/%Y') ORDER BY r.fecha SEPARATOR ', ') as fechas_trabajadas,
            -- Verificar si es tiempo muerto
            CASE WHEN om.es_tiempo_muerto = 1 THEN 'Sí' ELSE 'No' END as es_tiempo_muerto
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        LEFT JOIN reporte_reparaciones rr ON (e.id = rr.empleado_id AND r.id = rr.reporte_id AND rd.ot_codigo = rr.ot_codigo)
        LEFT JOIN ots_manuales om ON rd.ot_codigo = om.codigo
        $whereClause
        GROUP BY rd.ot_codigo, om.es_tiempo_muerto
        ORDER BY total_con_reparacion DESC, rd.ot_codigo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $desglose = $result->fetch_all(MYSQLI_ASSOC);
        $otsUnicas = [];
        
        // Recolectar OTs únicas para obtener nombres de equipos
        foreach ($desglose as $registro) {
            $otsUnicas[$registro['ot_codigo']] = true;
        }
        
        $stmt->close();
        $conn->close();
        
        // Obtener nombres de equipos para todas las OTs de una vez
        $resultadoNombres = obtenerNombresEquiposBatch(array_keys($otsUnicas), false); // Debug desactivado
        
        // Manejar tanto formato de debug como directo
        if (is_array($resultadoNombres) && isset($resultadoNombres['nombres'])) {
            $nombresEquipos = $resultadoNombres['nombres'];
        } else {
            $nombresEquipos = $resultadoNombres;
        }
        
        // Asignar nombres de equipos a cada registro
        foreach ($desglose as &$registro) {
            $registro['nombre_equipo'] = isset($nombresEquipos[$registro['ot_codigo']]) ? 
                                        $nombresEquipos[$registro['ot_codigo']] : null;
        }
        
        // Obtener información del empleado
        $conn = connectMySQL();
        if ($conn) {
            $queryEmpleado = "SELECT ficha, nombre_completo, puesto FROM empleados WHERE id = ?";
            $stmt = $conn->prepare($queryEmpleado);
            $stmt->bind_param('i', $empleadoId);
            $stmt->execute();
            $resultEmpleado = $stmt->get_result();
            $empleado = $resultEmpleado->fetch_assoc();
            $conn->close();
        } else {
            $empleado = null;
        }
        
        return [
            'status' => true,
            'data' => [
                'empleado' => $empleado,
                'desglose' => $desglose
            ]
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error al obtener detalle: ' . $e->getMessage(),
            'data' => []
        ];
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}

// Función para obtener áreas disponibles
function obtenerAreas() {
    $areas = [
        'Pintura',
        'Subensambles Nave 1',
        'Torres PV',
        'Mainframe',
        'Torres 30/40',
        'Subensambles Nave 3',
        'DM45',
        'Decking',
        'Habilitado',
        'Derrick',
        'Almacen',
        'Maquinados',
        'Materiales',
        'Mantenimiento'
    ];
    return $areas;
}

// Función para obtener operadores disponibles
function obtenerOperadores() {
    $conn = connectMySQL();
    if (!$conn) {
        return [];
    }
    
    $query = "
        SELECT DISTINCT e.id, e.ficha, e.nombre_completo, e.puesto, e.tipo
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        WHERE e.tipo = 'operador'
        ORDER BY e.nombre_completo
    ";
    
    try {
        $result = $conn->query($query);
        $operadores = $result->fetch_all(MYSQLI_ASSOC);
        return $operadores;
    } catch (Exception $e) {
        return [];
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}


// Obtener datos del reporte
$resultadoDatos = obtenerReporteConsolidadoOperadores($fechaInicio, $fechaFin, $area, $operadorIds);
$datosReporte = $resultadoDatos['status'] ? $resultadoDatos['data'] : [];

// Calcular estadísticas generales
$totalOrdinario = array_sum(array_column($datosReporte, 'total_ordinario'));
$totalExtra = array_sum(array_column($datosReporte, 'total_extra'));
$totalGeneral = array_sum(array_column($datosReporte, 'total_general'));
$totalReparacion = array_sum(array_column($datosReporte, 'total_reparacion'));
$totalConReparacion = array_sum(array_column($datosReporte, 'total_con_reparacion'));
$totalOperadores = count($datosReporte);
$totalOTs = array_sum(array_column($datosReporte, 'ots_trabajadas'));
$totalReparaciones = array_sum(array_column($datosReporte, 'reparaciones_realizadas'));

// Obtener áreas y operadores para filtros
$areas = obtenerAreas();
$operadores = obtenerOperadores();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concentrado de Horas Hombre por Operador - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .stats-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-1px);
        }
        
        .stats-card.stats-primary {
            border-left: 4px solid #007bff;
            background-color: #f8f9ff;
        }
        
        .stats-card.stats-success {
            border-left: 4px solid #28a745;
            background-color: #f8fff9;
        }
        
        .stats-card.stats-warning {
            border-left: 4px solid #ffc107;
            background-color: #fffdf8;
        }
        
        .stats-card.stats-danger {
            border-left: 4px solid #dc3545;
            background-color: #fff8f8;
        }
        
        .stats-card.stats-secondary {
            border-left: 4px solid #6c757d;
            background-color: #f8f9fa;
        }
        
        .stats-card.stats-purple {
            border-left: 4px solid #9b59b6;
            background-color: #fdf8ff;
        }
        
        .stats-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .stats-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
        }
        
        .operador-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
            cursor: pointer;
            margin-bottom: 1rem;
        }
        
        .operador-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .operador-card:nth-child(3n+1) {
            border-left-color: #007bff;
        }
        
        .operador-card:nth-child(3n+2) {
            border-left-color: #28a745;
        }
        
        .operador-card:nth-child(3n+3) {
            border-left-color: #dc3545;
        }
        
        .operador-card:nth-child(3n+1):hover {
            border-left-color: #0056b3;
        }
        
        .operador-card:nth-child(3n+2):hover {
            border-left-color: #1e7e34;
        }
        
        .operador-card:nth-child(3n+3):hover {
            border-left-color: #bd2130;
        }
        
        .badge-tiempo {
            font-size: 0.85rem;
            padding: 0.4rem 0.6rem;
            font-weight: 500;
            border-radius: 6px;
        }
        
        .operador-card .card-title {
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
        }
        
        .operador-card .card-text {
            margin-bottom: 1rem;
        }
        
        .operador-card .text-center .col-3 {
            padding: 0 0.25rem;
        }
        
        .tiempo-muerto {
            background-color: #dc3545 !important;
            color: white;
        }
        
        .tiempo-productivo {
            background-color: #28a745 !important;
            color: white;
        }
        
        .ts-control {
            padding: .5rem 1rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-danger mb-4">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-industry me-2"></i>
                FABRICACIONES Y MAQUINADOS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="reportes.php">
                            <i class="fas fa-chart-bar me-1"></i> Visualización Reportes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-cog me-1"></i> Administración
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container fade-in">
        <div class="row mb-4">
            <div class="col-12">
                <div class="page-header d-flex justify-content-between align-items-center">
                    <h1><i class="fas fa-users-cog me-2"></i> Concentrado de Horas Hombre por Operador</h1>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-filter me-2"></i> Filtros de Período
                    </div>
                    <div class="card-body">
                        <form method="get" action="" class="row">
                            <div class="col-md-2 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?php echo $fechaFin; ?>">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="area" class="form-label">Área (Opcional)</label>
                                <select id="area" name="area" class="form-select">
                                    <option value="">Todas las áreas</option>
                                    <?php foreach ($areas as $areaOption): ?>
                                    <option value="<?php echo $areaOption; ?>" <?php echo $area == $areaOption ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($areaOption); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="operador_ids" class="form-label">Operadores (Opcional)</label>
                                <select id="operador_ids" name="operador_ids[]" multiple placeholder="Seleccione operadores...">
                                    <?php foreach ($operadores as $operador): ?>
                                    <option value="<?php echo $operador['id']; ?>" <?php echo in_array($operador['id'], $operadorIds) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($operador['nombre_completo'] . ' (' . $operador['ficha'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end mb-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-1"></i> Filtrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas Generales -->
        <?php if (!empty($datosReporte)): ?>
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card stats-primary">
                    <div class="stats-value"><?php echo formatearTiempo($totalOrdinario); ?></div>
                    <div class="stats-label">Horas Ordinarias</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card stats-success">
                    <div class="stats-value"><?php echo formatearTiempo($totalExtra); ?></div>
                    <div class="stats-label">Horas Extra</div>
                </div>
            </div>
            <?php if ($totalReparacion > 0): ?>
            <div class="col-md-2">
                <div class="stats-card stats-warning">
                    <div class="stats-value"><?php echo formatearTiempo($totalReparacion); ?></div>
                    <div class="stats-label"><i class="fas fa-wrench me-1"></i>Reparaciones</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card stats-secondary">
                    <div class="stats-value"><?php echo formatearTiempo($totalConReparacion); ?></div>
                    <div class="stats-label">Total con Reparaciones</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card stats-secondary">
                    <div class="stats-value"><?php echo $totalOperadores; ?></div>
                    <div class="stats-label">Operadores</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card stats-danger">
                    <div class="stats-value"><?php echo $totalReparaciones; ?></div>
                    <div class="stats-label"><i class="fas fa-tools me-1"></i>Reparaciones Hechas</div>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-3">
                <div class="stats-card stats-primary">
                    <div class="stats-value"><?php echo formatearTiempo($totalGeneral); ?></div>
                    <div class="stats-label">Total Horas</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card stats-secondary">
                    <div class="stats-value"><?php echo $totalOperadores; ?></div>
                    <div class="stats-label">Operadores</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card stats-success">
                    <div class="stats-value"><?php echo $totalOTs; ?></div>
                    <div class="stats-label">OTs Trabajadas</div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Fila adicional para OTs cuando hay reparaciones -->
        <?php if ($totalReparacion > 0): ?>
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="stats-card stats-success">
                    <div class="stats-value"><?php echo $totalOTs; ?></div>
                    <div class="stats-label">OTs Trabajadas</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stats-card stats-purple">
                    <div class="stats-value"><?php echo $totalReparacion > 0 ? round(($totalReparacion / $totalConReparacion) * 100, 1) . '%' : '0%'; ?></div>
                    <div class="stats-label">% Tiempo en Reparaciones</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Lista de Operadores -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-users me-2"></i> Concentrado por Operador</span>
                        <?php if (!empty($datosReporte)): ?>
                        <div>
                            <button type="button" class="btn btn-success btn-sm" onclick="exportarExcel()">
                                <i class="fas fa-file-excel me-1"></i> Excel
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($datosReporte)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No se encontraron registros para el período seleccionado
                        </div>
                        <?php else: ?>
                        <div class="row">
                            <?php foreach ($datosReporte as $operador): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card operador-card h-100" data-empleado-id="<?php echo $operador['empleado_id']; ?>">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0 text-primary">
                                                <strong><?php echo htmlspecialchars($operador['nombre_completo'] ?? ''); ?></strong>
                                            </h6>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($operador['ficha'] ?? ''); ?></span>
                                        </div>
                                        
                                        <p class="card-text small text-muted mb-2">
                                            <?php echo htmlspecialchars($operador['puesto'] ?? ''); ?>
                                        </p>
                                        
                                        <div class="row text-center mb-2">
                                            <div class="col-3">
                                                <div class="badge badge-tiempo bg-primary w-100">
                                                    <?php echo formatearTiempo($operador['total_ordinario']); ?>
                                                </div>
                                                <small class="text-muted">T. Ordinario</small>
                                            </div>
                                            <div class="col-3">
                                                <div class="badge badge-tiempo bg-warning text-dark w-100">
                                                    <?php echo formatearTiempo($operador['total_extra']); ?>
                                                </div>
                                                <small class="text-muted">T. Extra</small>
                                            </div>
                                            <div class="col-3">
                                                <?php if ($operador['total_reparacion'] > 0): ?>
                                                <div class="badge badge-tiempo bg-secondary w-100">
                                                    <?php echo formatearTiempo($operador['total_reparacion']); ?>
                                                </div>
                                                <small class="text-muted"><i class="fas fa-wrench"></i> Reparación</small>
                                                <?php else: ?>
                                                <div class="badge badge-tiempo bg-light text-muted w-100">
                                                    -
                                                </div>
                                                <small class="text-muted"><i class="fas fa-wrench"></i> Reparación</small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-3">
                                                <div class="badge badge-tiempo bg-success w-100">
                                                    <?php echo formatearTiempo($operador['total_con_reparacion'] > 0 ? $operador['total_con_reparacion'] : $operador['total_general']); ?>
                                                </div>
                                                <small class="text-muted">Total</small>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between small text-muted">
                                            <span><i class="fas fa-calendar-days me-1"></i> <?php echo $operador['dias_trabajados']; ?> días</span>
                                            <span><i class="fas fa-tasks me-1"></i> <?php echo $operador['ots_trabajadas']; ?> OTs</span>
                                            <?php if ($operador['reparaciones_realizadas'] > 0): ?>
                                            <span><i class="fas fa-tools me-1"></i> <?php echo $operador['reparaciones_realizadas']; ?> reparaciones</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="mt-2">
                                            <small class="text-muted">Áreas: <?php echo htmlspecialchars($operador['areas'] ?? 'Sin área especificada'); ?></small>
                                        </div>
                                        
                                        <div class="text-center mt-2">
                                            <small class="text-primary"><i class="fas fa-eye me-1"></i> Click para ver detalle</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para detalle del operador -->
    <div class="modal fade" id="modalDetalle" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-cog me-2"></i> Detalle de Horas por OT</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="contenidoDetalle">
                        <div class="text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar TomSelect para filtro de operadores
            new TomSelect('#operador_ids', {
                plugins: ['remove_button'],
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            });
            
            // Agregar eventos a las tarjetas de operadores
            document.querySelectorAll('.operador-card').forEach(card => {
                card.addEventListener('click', function() {
                    const empleadoId = this.dataset.empleadoId;
                    mostrarDetalleOperador(empleadoId);
                });
            });
        });

        function mostrarDetalleOperador(empleadoId) {
            const modal = new bootstrap.Modal(document.getElementById('modalDetalle'));
            const contenido = document.getElementById('contenidoDetalle');
            
            // Mostrar spinner
            contenido.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Hacer petición AJAX
            const formData = new FormData();
            formData.append('empleado_id', empleadoId);
            
            // Agregar filtros de fecha si están disponibles
            const fechaInicio = document.getElementById('fecha_inicio')?.value;
            const fechaFin = document.getElementById('fecha_fin')?.value;
            if (fechaInicio) formData.append('fecha_inicio', fechaInicio);
            if (fechaFin) formData.append('fecha_fin', fechaFin);
            
            fetch('ajax_detalle_operador.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarDetalleEnModal(data.data);
                } else {
                    contenido.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error al cargar el detalle: ${data.message}
                        </div>
                    `;
                }
            })
            .catch(error => {
                contenido.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error de conexión: ${error.message}
                    </div>
                `;
            });
        }

        function mostrarDetalleEnModal(data) {
            const empleado = data.empleado;
            const desglose = data.desglose;
            
            let html = `
                <div class="mb-4">
                    <div class="row">
                        <div class="col-md-8">
                            <h4>${empleado.nombre_completo}</h4>
                            <p class="text-muted mb-0">Ficha: ${empleado.ficha} | Puesto: ${empleado.puesto}</p>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Orden de Trabajo</th>
                                <th>Equipo</th>
                                <th>Tipo</th>
                                <th>T. Ordinario</th>
                                <th>T. Extra</th>
                                <th>T. Reparación</th>
                                <th>Total Horas</th>
                                <th>Días Trabajados</th>
                                <th>Áreas</th>
                                <th>Fechas</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            if (desglose.length === 0) {
                html += `
                    <tr>
                        <td colspan="10" class="text-center text-muted">
                            <i class="fas fa-info-circle me-2"></i>
                            No se encontraron registros para este operador
                        </td>
                    </tr>
                `;
            } else {
                desglose.forEach(registro => {
                    const esTiempoMuerto = registro.es_tiempo_muerto === 'Sí';
                    const badgeClass = esTiempoMuerto ? 'tiempo-muerto' : 'tiempo-productivo';
                    const tipoTexto = esTiempoMuerto ? 'Tiempo Muerto' : 'Productivo';
                    const nombreEquipo = registro.nombre_equipo ? registro.nombre_equipo : '-';
                    const tiempoReparacion = registro.total_reparacion || 0;
                    const totalConReparacion = registro.total_con_reparacion || registro.total_general;
                    
                    html += `
                        <tr>
                            <td><strong>${registro.ot_codigo}</strong></td>
                            <td><small class="text-muted">${nombreEquipo}</small></td>
                            <td><span class="badge ${badgeClass}">${tipoTexto}</span></td>
                            <td><span class="badge bg-primary">${formatearTiempo(registro.total_ordinario)}</span></td>
                            <td><span class="badge bg-warning text-dark">${formatearTiempo(registro.total_extra)}</span></td>
                            <td>${tiempoReparacion > 0 ? 
                                `<span class="badge bg-secondary"><i class="fas fa-wrench me-1"></i>${formatearTiempo(tiempoReparacion)}</span>` : 
                                '<span class="text-muted">-</span>'
                            }</td>
                            <td><span class="badge bg-success">${formatearTiempo(totalConReparacion)}</span></td>
                            <td>${registro.dias_trabajados}</td>
                            <td><small>${registro.areas}</small></td>
                            <td><small>${registro.fechas_trabajadas}</small></td>
                        </tr>
                    `;
                });
            }
            
            html += `
                        </tbody>
                    </table>
                </div>
            `;
            
            document.getElementById('contenidoDetalle').innerHTML = html;
        }

        function formatearTiempo(minutos) {
            minutos = parseInt(minutos) || 0;
            
            if (minutos === 0) return '0';
            
            if (minutos < 60) {
                return `${minutos}m`;
            } else {
                const horas = Math.floor(minutos / 60);
                const min = minutos % 60;
                return min > 0 ? `${horas}h ${min}m` : `${horas}h`;
            }
        }

        function exportarExcel() {
            const form = document.querySelector('form');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            window.location.href = 'export_concentrado_excel_simple.php?' + params.toString();
        }
    </script>
</body>
</html>