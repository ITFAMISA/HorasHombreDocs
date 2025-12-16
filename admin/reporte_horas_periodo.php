<?php
// admin/reporte_horas_periodo.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Inicializar filtros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
// Ahora supervisorIds es un array
$supervisorIds = isset($_GET['supervisor_ids']) && is_array($_GET['supervisor_ids']) ? $_GET['supervisor_ids'] : [];
$agruparPor = isset($_GET['agrupar_por']) ? $_GET['agrupar_por'] : 'general';

// Función para obtener reporte de horas por período
function obtenerReporteHorasPeriodo($fechaInicio, $fechaFin, $supervisorIds = []) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $whereConditions = ["r.fecha BETWEEN ? AND ?"];
    // Tipos de parámetros para bind_param, comenzando con las fechas (ss)
    $paramTypes = 'ss';
    $params = [$fechaInicio, $fechaFin];
    
    // Si se seleccionaron supervisores, se agregan a la consulta
    if (!empty($supervisorIds)) {
        // Crear placeholders (?) para cada ID de supervisor
        $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
        $whereConditions[] = "r.supervisor_id IN ($placeholders)";
        
        // Agregar los IDs de supervisor a los parámetros
        foreach ($supervisorIds as $id) {
            $params[] = $id;
            $paramTypes .= 'i'; // 'i' para integer
        }
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Verificar si existe la columna empleado_id en reporte_reparaciones
    $empleadoIdExists = false;
    $checkColumn = $conn->query("SHOW COLUMNS FROM reporte_reparaciones LIKE 'empleado_id'");
    if ($checkColumn && $checkColumn->num_rows > 0) {
        $empleadoIdExists = true;
    }
    
    $sql = "SELECT 
                r.fecha,
                rd.ot_codigo,
                COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto,
                SUM(rd.tiempo_ordinario) as tiempo_ordinario,
                SUM(rd.tiempo_extra) as tiempo_extra,
                COUNT(DISTINCT rd.empleado_id) as empleados_trabajando,
                e_sup.nombre_completo as supervisor_nombre,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as tiempo_reparacion
            FROM reporte_detalles rd
            JOIN reportes r ON rd.reporte_id = r.id
            JOIN empleados e_sup ON r.supervisor_id = e_sup.id
            LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
            LEFT JOIN reporte_reparaciones rr ON (r.id = rr.reporte_id AND rd.ot_codigo = rr.ot_codigo)
            WHERE $whereClause
            GROUP BY r.fecha, rd.ot_codigo, otm.es_tiempo_muerto, e_sup.nombre_completo
            ORDER BY r.fecha DESC, rd.ot_codigo ASC";
    
    $stmt = $conn->prepare($sql);
    // Vincular los parámetros dinámicamente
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

// Función para calcular totales generales
function calcularTotalesGenerales($datos) {
    $totales = [
        'horas_ordinarias' => 0,
        'horas_extra' => 0,
        'tiempo_muerto' => 0,
        'tiempo_reparacion' => 0,
        'total_general' => 0,
        'dias_laborados' => 0,
        'empleados_unicos' => []
    ];
    
    $fechasUnicas = [];
    
    foreach ($datos as $registro) {
        if ($registro['es_tiempo_muerto']) {
            $totales['tiempo_muerto'] += $registro['tiempo_ordinario'] + $registro['tiempo_extra'];
        } else {
            $totales['horas_ordinarias'] += $registro['tiempo_ordinario'];
            $totales['horas_extra'] += $registro['tiempo_extra'];
        }
        
        // Agregar tiempos de reparación
        $totales['tiempo_reparacion'] += $registro['tiempo_reparacion'];
        
        $fechasUnicas[$registro['fecha']] = true;
    }
    
    $totales['total_general'] = $totales['horas_ordinarias'] + $totales['horas_extra'] + $totales['tiempo_muerto'] + $totales['tiempo_reparacion'];
    $totales['dias_laborados'] = count($fechasUnicas);
    
    return $totales;
}

// Obtener datos
$resultado = obtenerReporteHorasPeriodo($fechaInicio, $fechaFin, $supervisorIds);
$datos = $resultado['status'] ? $resultado['data'] : [];
$totales = calcularTotalesGenerales($datos);

// Obtener supervisores para filtro
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];

// La función formatearTiempo() ya está declarada en functions.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Horas por Período - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .stats-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #dc3545, #c82333);
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
        }
        
        .stats-card.bg-warning::before {
            background: linear-gradient(90deg, #ffc107, #e0a800);
        }
        
        .stats-value {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            background: linear-gradient(135deg, #dc3545, #c82333);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stats-card.bg-warning .stats-value {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stats-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stats-card.bg-warning .stats-label {
            color: #8b5a00;
        }
        
        .stats-icon {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 1.2rem;
            color: #e9ecef;
        }
        
        .stats-card.bg-warning .stats-icon {
            color: #fff2cc;
        }
        
        .tiempo-muerto { background-color: #fff3cd !important; }
        .tiempo-normal { background-color: #d1ecf1 !important; }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin: 2rem 0;
        }
        .ts-control {
            padding: .5rem 1rem;
        }
        
        /* Cards de información del período también mejoradas */
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            border-radius: 12px;
        }
        
        .card-header {
            background: linear-gradient(135deg, #dc3545, #c82333) !important;
            border-radius: 12px 12px 0 0 !important;
            border: none;
            padding: 1rem 1.25rem;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            border-top: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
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
                    <h1><i class="fas fa-clock me-2"></i> Reporte de Horas por Período</h1>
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
                                <label for="supervisor_ids" class="form-label">Supervisor (Opcional)</label>
                                <!-- Se agrega 'multiple' y el nombre cambia a 'supervisor_ids[]' -->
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

        <!-- Totales Generales -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totales['horas_ordinarias']); ?></div>
                    <div class="stats-label">Horas Ordinarias</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totales['horas_extra']); ?></div>
                    <div class="stats-label">Horas Extra</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totales['tiempo_muerto']); ?></div>
                    <div class="stats-label">Tiempo Muerto</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totales['total_general']); ?></div>
                    <div class="stats-label">Total General</div>
                </div>
            </div>
        </div>
        
        <!-- Tiempo de Reparación si existe -->
        <?php if ($totales['tiempo_reparacion'] > 0): ?>
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="stats-card" style="border-left: 4px solid #6c757d;">
                    <div class="stats-icon">
                        <i class="fas fa-wrench"></i>
                    </div>
                    <div class="stats-value text-secondary"><?php echo formatearTiempo($totales['tiempo_reparacion']); ?></div>
                    <div class="stats-label">Tiempo Total en Reparaciones</div>
                    <small class="text-muted mt-2 d-block">
                        Incluido en el total general • 
                        <?php echo $totales['total_general'] > 0 ? round(($totales['tiempo_reparacion'] / $totales['total_general']) * 100, 1) : 0; ?>% del tiempo total
                    </small>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Información del Período -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-info-circle me-2"></i> Información del Período
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <h5>Período Analizado</h5>
                                <p class="mb-0"><?php echo date('d/m/Y', strtotime($fechaInicio)); ?> - <?php echo date('d/m/Y', strtotime($fechaFin)); ?></p>
                            </div>
                            <div class="col-md-3">
                                <h5>Días Laborados</h5>
                                <p class="mb-0"><?php echo $totales['dias_laborados']; ?> días</p>
                            </div>
                            <div class="col-md-3">
                                <h5>Promedio Diario</h5>
                                <p class="mb-0"><?php echo $totales['dias_laborados'] > 0 ? formatearTiempo($totales['total_general'] / $totales['dias_laborados']) : '0'; ?></p>
                            </div>
                            <div class="col-md-3">
                                <h5>Supervisor(es)</h5>
                                <p class="mb-0">
                                    <?php 
                                    if (!empty($supervisorIds)) {
                                        $nombresSupervisores = [];
                                        foreach ($supervisores as $supervisor) {
                                            if (in_array($supervisor['id'], $supervisorIds)) {
                                                $nombresSupervisores[] = htmlspecialchars($supervisor['nombre_completo']);
                                            }
                                        }
                                        echo implode(', ', $nombresSupervisores);
                                    } else {
                                        echo 'Todos';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalle -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-table me-2"></i> Detalle por Fecha y OT</span>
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
                            No se encontraron registros en el período y para los supervisores seleccionados.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="tablaDetalle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>OT</th>
                                        <th>Tipo</th>
                                        <th>Supervisor</th>
                                        <th>Empleados</th>
                                        <th>Tiempo Ordinario</th>
                                        <th>Tiempo Extra</th>
                                        <th>Tiempo Reparación</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datos as $registro): ?>
                                    <tr class="<?php echo $registro['es_tiempo_muerto'] ? 'tiempo-muerto' : 'tiempo-normal'; ?>">
                                        <td><strong><?php echo date('d/m/Y', strtotime($registro['fecha'])); ?></strong></td>
                                        <td>
                                            <span class="badge <?php echo $registro['es_tiempo_muerto'] ? 'bg-warning text-dark' : 'bg-primary'; ?>">
                                                <?php echo htmlspecialchars($registro['ot_codigo']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($registro['es_tiempo_muerto']): ?>
                                            <span class="badge bg-warning text-dark">Tiempo Muerto</span>
                                            <?php else: ?>
                                            <span class="badge bg-success">Normal</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($registro['supervisor_nombre']); ?></td>
                                        <td><?php echo $registro['empleados_trabajando']; ?></td>
                                        <td>
                                            <?php if (!$registro['es_tiempo_muerto']): ?>
                                            <span class="badge bg-primary"><?php echo formatearTiempo($registro['tiempo_ordinario']); ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$registro['es_tiempo_muerto']): ?>
                                            <span class="badge bg-info"><?php echo formatearTiempo($registro['tiempo_extra']); ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($registro['tiempo_reparacion'] > 0): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-wrench me-1"></i><?php echo formatearTiempo($registro['tiempo_reparacion']); ?>
                                            </span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($registro['es_tiempo_muerto']): ?>
                                            <span class="badge bg-warning text-dark"><?php echo formatearTiempo($registro['tiempo_ordinario'] + $registro['tiempo_extra'] + $registro['tiempo_reparacion']); ?></span>
                                            <?php else: ?>
                                            <span class="badge bg-success"><?php echo formatearTiempo($registro['tiempo_ordinario'] + $registro['tiempo_extra'] + $registro['tiempo_reparacion']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark">
                                        <th colspan="5">TOTALES:</th>
                                        <th><?php echo formatearTiempo($totales['horas_ordinarias']); ?></th>
                                        <th><?php echo formatearTiempo($totales['horas_extra']); ?></th>
                                        <th><?php echo formatearTiempo($totales['tiempo_reparacion']); ?></th>
                                        <th><?php echo formatearTiempo($totales['total_general']); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumen por Tipo -->
        <?php if (!empty($datos)): ?>
        <div class="row mb-5">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-chart-pie me-2"></i> Distribución de Horas
                    </div>
                    <div class="card-body">
                        <?php
                        $porcentajeOrdinario = $totales['total_general'] > 0 ? round(($totales['horas_ordinarias'] / $totales['total_general']) * 100, 1) : 0;
                        $porcentajeExtra = $totales['total_general'] > 0 ? round(($totales['horas_extra'] / $totales['total_general']) * 100, 1) : 0;
                        $porcentajeMuerto = $totales['total_general'] > 0 ? round(($totales['tiempo_muerto'] / $totales['total_general']) * 100, 1) : 0;
                        $porcentajeReparacion = $totales['total_general'] > 0 ? round(($totales['tiempo_reparacion'] / $totales['total_general']) * 100, 1) : 0;
                        ?>
                        <div class="progress mb-3" style="height: 30px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $porcentajeOrdinario; ?>%" aria-valuenow="<?php echo $porcentajeOrdinario; ?>" aria-valuemin="0" aria-valuemax="100">
                                Ordinario <?php echo $porcentajeOrdinario; ?>%
                            </div>
                            <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo $porcentajeExtra; ?>%" aria-valuenow="<?php echo $porcentajeExtra; ?>" aria-valuemin="0" aria-valuemax="100">
                                Extra <?php echo $porcentajeExtra; ?>%
                            </div>
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $porcentajeMuerto; ?>%" aria-valuenow="<?php echo $porcentajeMuerto; ?>" aria-valuemin="0" aria-valuemax="100">
                                T. Muerto <?php echo $porcentajeMuerto; ?>%
                            </div>
                            <?php if ($totales['tiempo_reparacion'] > 0): ?>
                            <div class="progress-bar bg-secondary" role="progressbar" style="width: <?php echo $porcentajeReparacion; ?>%" aria-valuenow="<?php echo $porcentajeReparacion; ?>" aria-valuemin="0" aria-valuemax="100">
                                Reparación <?php echo $porcentajeReparacion; ?>%
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-circle text-primary me-2"></i>Horas Ordinarias</span>
                                <strong><?php echo formatearTiempo($totales['horas_ordinarias']); ?> (<?php echo $porcentajeOrdinario; ?>%)</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-circle text-info me-2"></i>Horas Extra</span>
                                <strong><?php echo formatearTiempo($totales['horas_extra']); ?> (<?php echo $porcentajeExtra; ?>%)</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-circle text-warning me-2"></i>Tiempo Muerto</span>
                                <strong><?php echo formatearTiempo($totales['tiempo_muerto']); ?> (<?php echo $porcentajeMuerto; ?>%)</strong>
                            </li>
                            <?php if ($totales['tiempo_reparacion'] > 0): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-circle text-secondary me-2"></i><i class="fas fa-wrench me-1"></i>Tiempo Reparación</span>
                                <strong><?php echo formatearTiempo($totales['tiempo_reparacion']); ?> (<?php echo $porcentajeReparacion; ?>%)</strong>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-calculator me-2"></i> Métricas Adicionales
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 mb-3">
                                <div class="border rounded p-3">
                                    <h6 class="text-muted mb-1">Eficiencia Operativa</h6>
                                    <h4 class="text-success mb-0">
                                        <?php 
                                        $eficiencia = $totales['total_general'] > 0 ? round((($totales['horas_ordinarias'] + $totales['horas_extra']) / $totales['total_general']) * 100, 1) : 0;
                                        echo $eficiencia; 
                                        ?>%
                                    </h4>
                                    <small class="text-muted">Tiempo productivo vs total (excluyendo reparaciones y tiempo muerto)</small>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="border rounded p-3">
                                    <h6 class="text-muted mb-1">Ratio Extra/Ordinario</h6>
                                    <h4 class="text-warning mb-0">
                                        <?php 
                                        $ratioExtra = $totales['horas_ordinarias'] > 0 ? round(($totales['horas_extra'] / $totales['horas_ordinarias']) * 100, 1) : 0;
                                        echo $ratioExtra; 
                                        ?>%
                                    </h4>
                                    <small class="text-muted">Horas extra sobre ordinarias</small>
                                </div>
                            </div>
                            <?php if ($totales['tiempo_reparacion'] > 0): ?>
                            <div class="col-12 mb-3">
                                <div class="border rounded p-3 bg-light">
                                    <h6 class="text-muted mb-1"><i class="fas fa-wrench me-1"></i>Tiempo Reparación/Día</h6>
                                    <h4 class="text-secondary mb-0">
                                        <?php echo $totales['dias_laborados'] > 0 ? formatearTiempo($totales['tiempo_reparacion'] / $totales['dias_laborados']) : '0'; ?>
                                    </h4>
                                    <small class="text-muted">Promedio diario de tiempo en reparaciones</small>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="border rounded p-3 bg-light">
                                    <h6 class="text-muted mb-1">Ratio Reparación/Productivo</h6>
                                    <h4 class="text-secondary mb-0">
                                        <?php 
                                        $tiempoProductivo = $totales['horas_ordinarias'] + $totales['horas_extra'];
                                        $ratioReparacion = $tiempoProductivo > 0 ? round(($totales['tiempo_reparacion'] / $tiempoProductivo) * 100, 1) : 0;
                                        echo $ratioReparacion; 
                                        ?>%
                                    </h4>
                                    <small class="text-muted">Tiempo de reparación vs tiempo productivo</small>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="col-12">
                                <div class="border rounded p-3">
                                    <h6 class="text-muted mb-1">Tiempo Muerto/Día</h6>
                                    <h4 class="text-danger mb-0">
                                        <?php echo $totales['dias_laborados'] > 0 ? formatearTiempo($totales['tiempo_muerto'] / $totales['dias_laborados']) : '0'; ?>
                                    </h4>
                                    <small class="text-muted">Promedio diario de tiempo muerto</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        // Inicializar TomSelect para el campo de supervisores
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
            const urlParams = new URLSearchParams(window.location.search);
            // Asegurarse de que los IDs de supervisor se pasen correctamente
            const form = document.querySelector('form');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            window.location.href = 'export_horas_periodo_excel.php?' + params.toString();
        }
    </script>
</body>
</html>
