<?php
// admin/reporte_supervisor_ot.php
require '../vendor/autoload.php'; // This loads functions.php
require_once '../includes/functions_update.php';

// Inicializar filtros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$supervisorIds = isset($_GET['supervisor_ids']) && is_array($_GET['supervisor_ids']) ? $_GET['supervisor_ids'] : [];

// Función para obtener reporte de tiempo por supervisor por orden de trabajo con reparaciones
function obtenerReporteSupervisorOT($fechaInicio, $fechaFin, $supervisorIds = []) {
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
    
    $sql = "SELECT 
                e.ficha AS supervisor_ficha,
                e.nombre_completo AS supervisor_nombre,
                rd.ot_codigo AS orden_trabajo,
                SUM(rd.tiempo_ordinario) AS total_tiempo_ordinario_minutos,
                SUM(rd.tiempo_extra) AS total_tiempo_extra_minutos,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) AS total_tiempo_minutos,
                ROUND(SUM(rd.tiempo_ordinario + rd.tiempo_extra) / 60.0, 2) AS total_horas,
                COUNT(DISTINCT rd.empleado_id) AS total_empleados,
                COUNT(DISTINCT r.fecha) AS dias_trabajados,
                r.area AS area_trabajo,
                MIN(r.fecha) AS fecha_inicio_trabajo,
                MAX(r.fecha) AS fecha_fin_trabajo,
                COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto
            FROM reportes r
            JOIN empleados e ON r.supervisor_id = e.id
            JOIN reporte_detalles rd ON r.id = rd.reporte_id
            LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
            WHERE $whereClause
            GROUP BY 
                r.supervisor_id, 
                rd.ot_codigo, 
                r.area,
                e.ficha,
                e.nombre_completo,
                otm.es_tiempo_muerto
            ORDER BY 
                e.nombre_completo,
                total_horas DESC,
                rd.ot_codigo";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $datos = [];
    $otsUnicas = [];
    
    // Recolectar datos y OTs únicas
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
        $otsUnicas[$row['orden_trabajo']] = true;
    }
    
    $stmt->close();
    
    // Obtener reparaciones para el mismo período y supervisores
    $resultadoReparaciones = obtenerReporteReparaciones($fechaInicio, $fechaFin, $supervisorIds);
    $reparaciones = $resultadoReparaciones['status'] ? $resultadoReparaciones['data'] : [];
    
    // Agrupar reparaciones por supervisor y OT
    $reparacionesPorSupervisorOT = [];
    foreach ($reparaciones as $rep) {
        $key = $rep['supervisor_ficha'] . '_' . $rep['ot_codigo'];
        if (!isset($reparacionesPorSupervisorOT[$key])) {
            $reparacionesPorSupervisorOT[$key] = [
                'total_tiempo_reparacion' => 0,
                'total_reparaciones' => 0,
                'empleados_reparacion' => [],
                'detalles' => []
            ];
        }
        
        $reparacionesPorSupervisorOT[$key]['total_tiempo_reparacion'] += $rep['tiempo_reparacion'];
        $reparacionesPorSupervisorOT[$key]['total_reparaciones']++;
        
        if (!empty($rep['empleado_id'])) {
            $empleadoKey = $rep['empleado_id'];
            if (!isset($reparacionesPorSupervisorOT[$key]['empleados_reparacion'][$empleadoKey])) {
                $reparacionesPorSupervisorOT[$key]['empleados_reparacion'][$empleadoKey] = [
                    'nombre' => $rep['empleado_nombre'],
                    'ficha' => $rep['empleado_ficha'],
                    'tiempo_total' => 0,
                    'cantidad' => 0
                ];
            }
            $reparacionesPorSupervisorOT[$key]['empleados_reparacion'][$empleadoKey]['tiempo_total'] += $rep['tiempo_reparacion'];
            $reparacionesPorSupervisorOT[$key]['empleados_reparacion'][$empleadoKey]['cantidad']++;
        }
        
        $reparacionesPorSupervisorOT[$key]['detalles'][] = [
            'descripcion' => $rep['descripcion'],
            'tiempo' => $rep['tiempo_reparacion'],
            'empleado_nombre' => $rep['empleado_nombre'],
            'empleado_ficha' => $rep['empleado_ficha'],
            'fecha' => $rep['fecha']
        ];
    }
    
    closeMySQL($conn);
    
    // Obtener nombres de equipos para todas las OTs de una vez
    $resultadoNombres = obtenerNombresEquiposBatch(array_keys($otsUnicas), false);
    
    // Manejar tanto formato de debug como directo
    if (is_array($resultadoNombres) && isset($resultadoNombres['nombres'])) {
        $nombresEquipos = $resultadoNombres['nombres'];
        $debugInfo = $resultadoNombres['debug'] ?? [];
    } else {
        $nombresEquipos = $resultadoNombres;
        $debugInfo = [];
    }
    
    // Asignar nombres de equipos y reparaciones a cada registro
    foreach ($datos as &$row) {
        $row['nombre_equipo'] = isset($nombresEquipos[$row['orden_trabajo']]) ? 
                                $nombresEquipos[$row['orden_trabajo']] : null;
        
        // Agregar información de reparaciones
        $keyReparacion = $row['supervisor_ficha'] . '_' . $row['orden_trabajo'];
        if (isset($reparacionesPorSupervisorOT[$keyReparacion])) {
            $row['reparaciones'] = $reparacionesPorSupervisorOT[$keyReparacion];
            $row['tiempo_reparacion_horas'] = round($reparacionesPorSupervisorOT[$keyReparacion]['total_tiempo_reparacion'] / 60, 2);
        } else {
            $row['reparaciones'] = null;
            $row['tiempo_reparacion_horas'] = 0;
        }
    }
    
    return [
        'status' => true,
        'data' => $datos,
        'debug' => $debugInfo ?? []
    ];
}

// Función para calcular totales por supervisor
function calcularTotalesPorSupervisor($datos) {
    $supervisores = [];
    $totalesGenerales = [
        'total_horas' => 0,
        'total_empleados' => 0,
        'total_ots' => 0,
        'total_supervisores' => 0
    ];
    
    foreach ($datos as $registro) {
        $supervisorId = $registro['supervisor_ficha'];
        
        if (!isset($supervisores[$supervisorId])) {
            $supervisores[$supervisorId] = [
                'nombre' => $registro['supervisor_nombre'],
                'total_horas' => 0,
                'total_empleados' => 0,
                'total_ots' => 0,
                'areas' => []
            ];
        }
        
        $supervisores[$supervisorId]['total_horas'] += $registro['total_horas'];
        $supervisores[$supervisorId]['total_empleados'] += $registro['total_empleados'];
        $supervisores[$supervisorId]['total_ots']++;
        $supervisores[$supervisorId]['areas'][$registro['area_trabajo']] = true;
        
        $totalesGenerales['total_horas'] += $registro['total_horas'];
        $totalesGenerales['total_empleados'] += $registro['total_empleados'];
        $totalesGenerales['total_ots']++;
    }
    
    $totalesGenerales['total_supervisores'] = count($supervisores);
    
    return [
        'supervisores' => $supervisores,
        'generales' => $totalesGenerales
    ];
}

// Obtener datos
$resultado = obtenerReporteSupervisorOT($fechaInicio, $fechaFin, $supervisorIds);
$datos = $resultado['status'] ? $resultado['data'] : [];
$debugInfo = $resultado['debug'] ?? [];
$totales = calcularTotalesPorSupervisor($datos);

// Obtener supervisores para filtro
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Tiempo por Supervisor por OT - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .stats-card {
            position: relative;
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #dc3545, #c82333);
            border-radius: 12px 12px 0 0;
        }
        
        .stats-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }
        
        .stats-value {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #dc3545, #c82333);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stats-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .supervisor-card {
            border-left: 4px solid #007bff;
            margin-bottom: 1rem;
        }
        
        .supervisor-card:nth-child(even) {
            border-left-color: #28a745;
        }
        
        .supervisor-card:nth-child(3n) {
            border-left-color: #dc3545;
        }
        
        .tiempo-muerto { 
            background-color: #fff3cd !important; 
        }
        
        .tiempo-normal { 
            background-color: #d1ecf1 !important; 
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
                            <i class="fas fa-chart-bar me-1"></i> Reportes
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
                    <h1><i class="fas fa-user-tie me-2"></i> Reporte de Tiempo por Supervisor por OT</h1>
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
                        <i class="fas fa-filter me-2"></i> Filtros de Búsqueda
                    </div>
                    <div class="card-body">
                        <form method="get" action="" class="row">
                            <div class="col-md-3 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?php echo $fechaFin; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="supervisor_ids" class="form-label">Supervisores (Opcional)</label>
                                <select id="supervisor_ids" name="supervisor_ids[]" multiple placeholder="Seleccione supervisores...">
                                    <?php foreach ($supervisores as $supervisor): ?>
                                    <option value="<?php echo $supervisor['id']; ?>" <?php echo in_array($supervisor['id'], $supervisorIds) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($supervisor['nombre_completo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end mb-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-1"></i> Filtrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Debug Info (temporal para diagnóstico) -->
        <?php if (!empty($debugInfo)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark">
                        <i class="fas fa-bug me-2"></i> Información de Debug - Búsqueda de Nombres de Equipos
                    </div>
                    <div class="card-body">
                        <?php foreach ($debugInfo as $info): ?>
                        <div class="mb-1"><?php echo htmlspecialchars($info); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Totales Generales -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo number_format($totales['generales']['total_horas'], 2); ?></div>
                    <div class="stats-label">Total Horas</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $totales['generales']['total_supervisores']; ?></div>
                    <div class="stats-label">Supervisores</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $totales['generales']['total_ots']; ?></div>
                    <div class="stats-label">Órdenes de Trabajo</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $totales['generales']['total_empleados']; ?></div>
                    <div class="stats-label">Total Empleados</div>
                </div>
            </div>
        </div>

        <!-- Resumen por Supervisor -->
        <?php if (!empty($totales['supervisores'])): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-users me-2"></i> Resumen por Supervisor
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($totales['supervisores'] as $ficha => $supervisor): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card supervisor-card">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <i class="fas fa-user-tie me-2"></i>
                                            <?php echo htmlspecialchars($supervisor['nombre']); ?>
                                            <span class="badge bg-secondary ms-2">Ficha: <?php echo $ficha; ?></span>
                                        </h5>
                                        <div class="row">
                                            <div class="col-6">
                                                <strong><?php echo number_format($supervisor['total_horas'], 2); ?></strong> horas
                                            </div>
                                            <div class="col-6">
                                                <strong><?php echo $supervisor['total_ots']; ?></strong> OTs
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-6">
                                                <strong><?php echo $supervisor['total_empleados']; ?></strong> empleados
                                            </div>
                                            <div class="col-6">
                                                <strong><?php echo count($supervisor['areas']); ?></strong> áreas
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                Áreas: <?php echo implode(', ', array_keys($supervisor['areas'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabla de Detalle -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-table me-2"></i> Detalle por Supervisor y Orden de Trabajo</span>
                        <?php if (!empty($datos)): ?>
                        <div>
                            <button type="button" class="btn btn-success btn-sm" onclick="exportarExcel()">
                                <i class="fas fa-file-excel me-1"></i> Excel
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($datos)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No se encontraron registros en el período seleccionado.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="tablaDetalle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Supervisor</th>
                                        <th>Ficha</th>
                                        <th>Orden de Trabajo</th>
                                        <th>Equipo</th>
                                        <th>Área</th>
                                        <th>Tipo</th>
                                        <th>Total Horas</th>
                                        <th>Horas Reparación</th>
                                        <th>Empleados</th>
                                        <th>Días Trabajados</th>
                                        <th>Período</th>
                                        <th>Promedio Horas/Día</th>
                                        <th>Reparaciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datos as $registro): ?>
                                    <tr class="<?php echo $registro['es_tiempo_muerto'] ? 'tiempo-muerto' : 'tiempo-normal'; ?>">
                                        <td><?php echo htmlspecialchars($registro['supervisor_nombre']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo $registro['supervisor_ficha']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $registro['es_tiempo_muerto'] ? 'bg-warning text-dark' : 'bg-primary'; ?>">
                                                <?php echo htmlspecialchars($registro['orden_trabajo']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($registro['nombre_equipo']): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($registro['nombre_equipo']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($registro['area_trabajo']); ?></td>
                                        <td>
                                            <?php if ($registro['es_tiempo_muerto']): ?>
                                            <span class="badge bg-warning text-dark">Tiempo Muerto</span>
                                            <?php else: ?>
                                            <span class="badge bg-success">Normal</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo number_format($registro['total_horas'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($registro['tiempo_reparacion_horas'] > 0): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <?php echo number_format($registro['tiempo_reparacion_horas'], 2); ?>h
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $registro['total_empleados']; ?></td>
                                        <td><?php echo $registro['dias_trabajados']; ?></td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($registro['fecha_inicio_trabajo'])); ?> - 
                                                <?php echo date('d/m/Y', strtotime($registro['fecha_fin_trabajo'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php echo number_format($registro['total_horas'] / max(1, $registro['dias_trabajados']), 2); ?>
                                        </td>
                                        <td>
                                            <?php if ($registro['reparaciones']): ?>
                                                <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalReparaciones<?php echo $registro['supervisor_ficha'] . '_' . str_replace(['-', ' ', '/'], '_', $registro['orden_trabajo']); ?>">
                                                    <i class="fas fa-wrench me-1"></i>
                                                    <?php echo $registro['reparaciones']['total_reparaciones']; ?> 
                                                    <?php echo $registro['reparaciones']['total_reparaciones'] == 1 ? 'reparación' : 'reparaciones'; ?>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">Sin reparaciones</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark">
                                        <th colspan="6">TOTALES:</th>
                                        <th><?php echo number_format($totales['generales']['total_horas'], 2); ?></th>
                                        <th><?php 
                                            $totalReparacionHoras = 0;
                                            foreach ($datos as $reg) {
                                                $totalReparacionHoras += $reg['tiempo_reparacion_horas'];
                                            }
                                            echo number_format($totalReparacionHoras, 2);
                                        ?>h</th>
                                        <th><?php echo $totales['generales']['total_empleados']; ?></th>
                                        <th>-</th>
                                        <th>-</th>
                                        <th>-</th>
                                        <th>-</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modales para detalles de reparaciones -->
    <?php foreach ($datos as $registro): ?>
        <?php if ($registro['reparaciones']): ?>
            <?php $modalId = $registro['supervisor_ficha'] . '_' . str_replace(['-', ' ', '/'], '_', $registro['orden_trabajo']); ?>
            <div class="modal fade" id="modalReparaciones<?php echo $modalId; ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-warning text-dark">
                            <h5 class="modal-title">
                                <i class="fas fa-wrench me-2"></i>
                                Reparaciones - <?php echo htmlspecialchars($registro['orden_trabajo']); ?>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Supervisor:</strong> <?php echo htmlspecialchars($registro['supervisor_nombre']); ?>
                                    <br><small class="text-muted">Ficha: <?php echo $registro['supervisor_ficha']; ?></small>
                                </div>
                                <div class="col-md-6">
                                    <strong>Equipo:</strong> 
                                    <?php echo $registro['nombre_equipo'] ? htmlspecialchars($registro['nombre_equipo']) : 'Sin especificar'; ?>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="text-warning"><?php echo $registro['reparaciones']['total_reparaciones']; ?></h4>
                                            <small>Total Reparaciones</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="text-warning"><?php echo number_format($registro['tiempo_reparacion_horas'], 2); ?>h</h4>
                                            <small>Tiempo Total</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="text-warning"><?php echo count($registro['reparaciones']['empleados_reparacion']); ?></h4>
                                            <small>Empleados Involucrados</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($registro['reparaciones']['empleados_reparacion'])): ?>
                            <h6 class="mt-4 mb-3"><i class="fas fa-users me-2"></i>Empleados que realizaron reparaciones:</h6>
                            <div class="row mb-4">
                                <?php foreach ($registro['reparaciones']['empleados_reparacion'] as $empleadoId => $empleado): ?>
                                <div class="col-md-6 mb-2">
                                    <div class="card border-warning">
                                        <div class="card-body py-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($empleado['nombre']); ?></strong>
                                                    <br><small class="text-muted">Ficha: <?php echo $empleado['ficha']; ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-warning text-dark">
                                                        <?php echo number_format($empleado['tiempo_total'] / 60, 2); ?>h
                                                    </span>
                                                    <br><small class="text-muted"><?php echo $empleado['cantidad']; ?> reparaciones</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            
                            <h6 class="mt-4 mb-3"><i class="fas fa-list me-2"></i>Detalle de reparaciones:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Empleado</th>
                                            <th>Tiempo</th>
                                            <th>Descripción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($registro['reparaciones']['detalles'] as $detalle): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($detalle['fecha'])); ?></td>
                                            <td>
                                                <?php if ($detalle['empleado_nombre']): ?>
                                                    <strong><?php echo htmlspecialchars($detalle['empleado_nombre']); ?></strong>
                                                    <br><small class="text-muted">Ficha: <?php echo $detalle['empleado_ficha']; ?></small>
                                                <?php else: ?>
                                                    <em class="text-muted">Sin asignar</em>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning text-dark">
                                                    <?php echo formatearTiempo($detalle['tiempo']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo $detalle['descripcion'] ? htmlspecialchars($detalle['descripcion']) : '<em class="text-muted">Sin descripción</em>'; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            new TomSelect('#supervisor_ids', {
                plugins: ['remove_button'],
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            });
        });

        function exportarExcel() {
            const form = document.querySelector('form');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            window.location.href = 'export_supervisor_ot_excel.php?' + params.toString();
        }
    </script>
</body>
</html>