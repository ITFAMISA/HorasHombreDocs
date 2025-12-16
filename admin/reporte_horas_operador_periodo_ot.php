<?php
// admin/reporte_horas_operador_periodo_ot.php
require_once '../includes/functions.php';

// Inicializar filtros
$empleadoId = isset($_GET['empleado_id']) ? $_GET['empleado_id'] : null;
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01'); // Primer día del mes actual
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$otCodigo = isset($_GET['ot_codigo']) ? $_GET['ot_codigo'] : null;
$vistaDetalle = isset($_GET['vista']) ? $_GET['vista'] : 'resumen'; // resumen o detalle

// Función para obtener reporte de horas hombre por operador, período y OT
function obtenerReporteHorasOperadorPeriodoOT($empleadoId = null, $fechaInicio = null, $fechaFin = null, $otCodigo = null) {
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
    
    if ($empleadoId) {
        $whereConditions[] = "e.id = ?";
        $params[] = $empleadoId;
        $types .= 'i';
    }
    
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
    
    if ($otCodigo) {
        $whereConditions[] = "rd.ot_codigo = ?";
        $params[] = $otCodigo;
        $types .= 's';
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $query = "
        SELECT 
            e.id as empleado_id,
            e.ficha,
            e.nombre_completo,
            e.puesto,
            r.fecha,
            r.area,
            rd.ot_codigo,
            rd.tiempo_ordinario,
            rd.tiempo_extra,
            (rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
            s.nombre_completo as supervisor_nombre
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        LEFT JOIN empleados s ON r.supervisor_id = s.id
        $whereClause
        ORDER BY e.nombre_completo, r.fecha, rd.ot_codigo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        return [
            'status' => true,
            'data' => $result->fetch_all(MYSQLI_ASSOC)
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

// Función para obtener OTs únicas
function obtenerOTsUnicas() {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error de conexión a la base de datos',
            'data' => []
        ];
    }
    
    $query = "
        SELECT DISTINCT rd.ot_codigo
        FROM reporte_detalles rd
        ORDER BY rd.ot_codigo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return [
            'status' => true,
            'data' => $result->fetch_all(MYSQLI_ASSOC)
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error al obtener OTs: ' . $e->getMessage(),
            'data' => []
        ];
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}

// Función para procesar datos del reporte
function procesarDatosReporte($datos, $vista = 'resumen') {
    if ($vista == 'detalle') {
        return $datos; // Retornar datos sin procesar para vista detalle
    }
    
    // Vista resumen - agrupar por empleado y OT
    $resultado = [];
    
    foreach ($datos as $registro) {
        $key = $registro['empleado_id'] . '_' . $registro['ot_codigo'];
        
        if (!isset($resultado[$key])) {
            $resultado[$key] = [
                'empleado_id' => $registro['empleado_id'],
                'ficha' => $registro['ficha'],
                'nombre_completo' => $registro['nombre_completo'],
                'puesto' => $registro['puesto'],
                'ot_codigo' => $registro['ot_codigo'],
                'total_ordinario' => 0,
                'total_extra' => 0,
                'total_general' => 0,
                'dias_trabajados' => 0,
                'fechas' => [],
                'areas' => [],
                'supervisores' => []
            ];
        }
        
        $resultado[$key]['total_ordinario'] += intval($registro['tiempo_ordinario']);
        $resultado[$key]['total_extra'] += intval($registro['tiempo_extra']);
        $resultado[$key]['total_general'] += intval($registro['tiempo_total']);
        
        // Contar días únicos
        if (!in_array($registro['fecha'], $resultado[$key]['fechas'])) {
            $resultado[$key]['fechas'][] = $registro['fecha'];
            $resultado[$key]['dias_trabajados']++;
        }
        
        // Agregar áreas únicas
        if (!in_array($registro['area'], $resultado[$key]['areas'])) {
            $resultado[$key]['areas'][] = $registro['area'];
        }
        
        // Agregar supervisores únicos
        if (!in_array($registro['supervisor_nombre'], $resultado[$key]['supervisores'])) {
            $resultado[$key]['supervisores'][] = $registro['supervisor_nombre'];
        }
    }
    
    return $resultado;
}

// Obtener datos
$resultadoDatos = obtenerReporteHorasOperadorPeriodoOT($empleadoId, $fechaInicio, $fechaFin, $otCodigo);
$datosOriginales = $resultadoDatos['status'] ? $resultadoDatos['data'] : [];
$datosReporte = procesarDatosReporte($datosOriginales, $vistaDetalle);

// Obtener empleados y OTs para filtros
$resultadoEmpleados = obtenerEmpleados('', '');
$empleados = $resultadoEmpleados['status'] ? $resultadoEmpleados['data'] : [];

$resultadoOTs = obtenerOTsUnicas();
$ots = $resultadoOTs['status'] ? $resultadoOTs['data'] : [];

// Calcular estadísticas
$totalOrdinario = 0;
$totalExtra = 0;
$totalGeneral = 0;
$totalEmpleados = 0;
$totalOTs = 0;

if ($vistaDetalle == 'resumen') {
    $totalOrdinario = array_sum(array_column($datosReporte, 'total_ordinario'));
    $totalExtra = array_sum(array_column($datosReporte, 'total_extra'));
    $totalGeneral = $totalOrdinario + $totalExtra;
    $totalEmpleados = count(array_unique(array_column($datosOriginales, 'empleado_id')));
    $totalOTs = count(array_unique(array_column($datosOriginales, 'ot_codigo')));
} else {
    foreach ($datosOriginales as $registro) {
        $totalOrdinario += intval($registro['tiempo_ordinario']);
        $totalExtra += intval($registro['tiempo_extra']);
        $totalGeneral += intval($registro['tiempo_total']);
    }
    $totalEmpleados = count(array_unique(array_column($datosOriginales, 'empleado_id')));
    $totalOTs = count(array_unique(array_column($datosOriginales, 'ot_codigo')));
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Horas Hombre por Operador, Período y OT - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stats-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,.075);
        }
        
        .badge-tiempo {
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin: 2rem 0;
        }
        
        .empleado-card {
            border-left: 4px solid #007bff;
            margin-bottom: 1rem;
        }
        
        .ot-badge {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #6c757d;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-family: monospace;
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
                    <h1><i class="fas fa-users-cog me-2"></i> Horas Hombre por Operador, Período y OT</h1>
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
                            <div class="col-md-2 mb-3">
                                <label for="empleado_id" class="form-label">Operador</label>
                                <select id="empleado_id" name="empleado_id" class="form-select">
                                    <option value="">Todos los operadores</option>
                                    <?php foreach ($empleados as $empleado): ?>
                                    <option value="<?php echo $empleado['id']; ?>" <?php echo $empleadoId == $empleado['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($empleado['ficha'] . ' - ' . $empleado['nombre_completo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?php echo $fechaFin; ?>">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="ot_codigo" class="form-label">Orden de Trabajo</label>
                                <select id="ot_codigo" name="ot_codigo" class="form-select">
                                    <option value="">Todas las OTs</option>
                                    <?php foreach ($ots as $ot): ?>
                                    <option value="<?php echo $ot['ot_codigo']; ?>" <?php echo $otCodigo == $ot['ot_codigo'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($ot['ot_codigo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="vista" class="form-label">Vista</label>
                                <select id="vista" name="vista" class="form-select">
                                    <option value="resumen" <?php echo $vistaDetalle == 'resumen' ? 'selected' : ''; ?>>Resumen</option>
                                    <option value="detalle" <?php echo $vistaDetalle == 'detalle' ? 'selected' : ''; ?>>Detalle</option>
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

        <!-- Estadísticas Generales -->
        <?php if (!empty($datosReporte)): ?>
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalOrdinario); ?></div>
                    <div class="stats-label">Horas Ordinarias</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalExtra); ?></div>
                    <div class="stats-label">Horas Extra</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalGeneral); ?></div>
                    <div class="stats-label">Total Horas</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $totalEmpleados; ?></div>
                    <div class="stats-label">Operadores</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $totalOTs; ?></div>
                    <div class="stats-label">OTs</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-value"><?php echo count($datosOriginales); ?></div>
                    <div class="stats-label">Registros</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabla de Resultados -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-table me-2"></i> 
                            <?php echo $vistaDetalle == 'resumen' ? 'Resumen de Horas' : 'Detalle de Horas'; ?>
                        </span>
                        <?php if (!empty($datosReporte)): ?>
                        <div>
                            <button type="button" class="btn btn-success btn-sm" onclick="exportarExcel()">
                                <i class="fas fa-file-excel me-1"></i> Excel
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="exportarPDF()">
                                <i class="fas fa-file-pdf me-1"></i> PDF
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($datosReporte)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No se encontraron registros con los filtros seleccionados
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="tablaReporte">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Ficha</th>
                                        <th>Operador</th>
                                        <th>Puesto</th>
                                        <?php if ($vistaDetalle == 'detalle'): ?>
                                        <th>Fecha</th>
                                        <th>Área</th>
                                        <th>Supervisor</th>
                                        <?php endif; ?>
                                        <th>OT</th>
                                        <th>T. Ordinario</th>
                                        <th>T. Extra</th>
                                        <th>Total Horas</th>
                                        <?php if ($vistaDetalle == 'resumen'): ?>
                                        <th>Días Trab.</th>
                                        <th>Áreas</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($vistaDetalle == 'resumen'): ?>
                                        <?php foreach ($datosReporte as $registro): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($registro['ficha']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($registro['nombre_completo']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($registro['puesto']); ?></span></td>
                                            <td><span class="ot-badge"><?php echo htmlspecialchars($registro['ot_codigo']); ?></span></td>
                                            <td>
                                                <span class="badge badge-tiempo bg-primary">
                                                    <?php echo formatearTiempo($registro['total_ordinario']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-tiempo bg-warning text-dark">
                                                    <?php echo formatearTiempo($registro['total_extra']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-tiempo bg-success">
                                                    <?php echo formatearTiempo($registro['total_general']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $registro['dias_trabajados']; ?></td>
                                            <td>
                                                <?php foreach ($registro['areas'] as $area): ?>
                                                    <span class="badge bg-info me-1"><?php echo htmlspecialchars($area); ?></span>
                                                <?php endforeach; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?php foreach ($datosReporte as $registro): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($registro['ficha']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($registro['nombre_completo']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($registro['puesto']); ?></span></td>
                                            <td><?php echo date('d/m/Y', strtotime($registro['fecha'])); ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($registro['area']); ?></span></td>
                                            <td><?php echo htmlspecialchars($registro['supervisor_nombre'] ?: 'N/A'); ?></td>
                                            <td><span class="ot-badge"><?php echo htmlspecialchars($registro['ot_codigo']); ?></span></td>
                                            <td>
                                                <span class="badge badge-tiempo bg-primary">
                                                    <?php echo formatearTiempo($registro['tiempo_ordinario']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-tiempo bg-warning text-dark">
                                                    <?php echo formatearTiempo($registro['tiempo_extra']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-tiempo bg-success">
                                                    <?php echo formatearTiempo($registro['tiempo_total']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportarExcel() {
            const urlParams = new URLSearchParams(window.location.search);
            let exportUrl = 'export_horas_operador_periodo_ot_excel.php?' + urlParams.toString();
            window.location.href = exportUrl;
        }

        function exportarPDF() {
            const urlParams = new URLSearchParams(window.location.search);
            let exportUrl = 'export_horas_operador_periodo_ot_pdf.php?' + urlParams.toString();
            window.location.href = exportUrl;
        }
    </script>
</body>
</html>