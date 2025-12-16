<?php
// admin/reporte_horas_empleados.php
require_once '../includes/functions.php';

// Inicializar filtros
$empleadoId = isset($_GET['empleado_id']) ? $_GET['empleado_id'] : null;
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01'); // Primer día del mes actual
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$agruparPor = isset($_GET['agrupar_por']) ? $_GET['agrupar_por'] : 'empleado'; // empleado, fecha, ot

// Función para obtener reporte de horas por empleado
function obtenerReporteHorasEmpleados($empleadoId = null, $fechaInicio = null, $fechaFin = null) {
    global $conn;
    
    $whereConditions = [];
    $params = [];
    
    if ($empleadoId) {
        $whereConditions[] = "e.id = ?";
        $params[] = $empleadoId;
    }
    
    if ($fechaInicio) {
        $whereConditions[] = "r.fecha >= ?";
        $params[] = $fechaInicio;
    }
    
    if ($fechaFin) {
        $whereConditions[] = "r.fecha <= ?";
        $params[] = $fechaFin;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $query = "
        SELECT 
            e.id as empleado_id,
            e.ficha,
            e.nombre_completo,
            e.puesto,
            r.fecha,
            rd.ot_codigo,
            SUM(rd.tiempo_ordinario) as total_tiempo_ordinario,
            SUM(rd.tiempo_extra) as total_tiempo_extra,
            COUNT(DISTINCT r.fecha) as dias_trabajados
        FROM empleados e
        INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
        INNER JOIN reportes r ON rd.reporte_id = r.id
        $whereClause
        GROUP BY e.id, r.fecha, rd.ot_codigo
        ORDER BY e.nombre_completo, r.fecha, rd.ot_codigo
    ";
    
    try {
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->execute($params);
        } else {
            $stmt->execute();
        }
        
        return [
            'status' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ];
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error al obtener reporte: ' . $e->getMessage(),
            'data' => []
        ];
    }
}

// Función para procesar datos del reporte
function procesarDatosReporte($datos, $agruparPor = 'empleado') {
    $resultado = [];
    
    foreach ($datos as $registro) {
        $key = '';
        
        switch ($agruparPor) {
            case 'empleado':
                $key = $registro['empleado_id'];
                break;
            case 'fecha':
                $key = $registro['fecha'];
                break;
            case 'ot':
                $key = $registro['ot_codigo'];
                break;
        }
        
        if (!isset($resultado[$key])) {
            $resultado[$key] = [
                'empleado_id' => $registro['empleado_id'],
                'ficha' => $registro['ficha'],
                'nombre_completo' => $registro['nombre_completo'],
                'puesto' => $registro['puesto'],
                'fecha' => $registro['fecha'],
                'ot_codigo' => $registro['ot_codigo'],
                'total_ordinario' => 0,
                'total_extra' => 0,
                'total_general' => 0,
                'dias_trabajados' => 0,
                'detalles' => []
            ];
        }
        
        $resultado[$key]['total_ordinario'] += intval($registro['total_tiempo_ordinario']);
        $resultado[$key]['total_extra'] += intval($registro['total_tiempo_extra']);
        $resultado[$key]['total_general'] += intval($registro['total_tiempo_ordinario']) + intval($registro['total_tiempo_extra']);
        $resultado[$key]['dias_trabajados'] = max($resultado[$key]['dias_trabajados'], intval($registro['dias_trabajados']));
        
        $resultado[$key]['detalles'][] = $registro;
    }
    
    return $resultado;
}

// Obtener datos
$resultadoDatos = obtenerReporteHorasEmpleados($empleadoId, $fechaInicio, $fechaFin);
$datosOriginales = $resultadoDatos['status'] ? $resultadoDatos['data'] : [];
$datosReporte = procesarDatosReporte($datosOriginales, $agruparPor);

// Obtener empleados para filtro
$resultadoEmpleados = obtenerEmpleados2('', '');
$empleados = $resultadoEmpleados['status'] ? $resultadoEmpleados['data'] : [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Horas por Empleado - FAMI</title>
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
                    <h1><i class="fas fa-clock me-2"></i> Reporte de Horas por Empleado</h1>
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
                                <label for="empleado_id" class="form-label">Empleado</label>
                                <select id="empleado_id" name="empleado_id" class="form-select">
                                    <option value="">Todos los empleados</option>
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
                            <div class="col-md-3 mb-3">
                                <label for="agrupar_por" class="form-label">Agrupar Por</label>
                                <select id="agrupar_por" name="agrupar_por" class="form-select">
                                    <option value="empleado" <?php echo $agruparPor == 'empleado' ? 'selected' : ''; ?>>Empleado</option>
                                    <option value="fecha" <?php echo $agruparPor == 'fecha' ? 'selected' : ''; ?>>Fecha</option>
                                    <option value="ot" <?php echo $agruparPor == 'ot' ? 'selected' : ''; ?>>Orden de Trabajo</option>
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
        <?php
        $totalOrdinario = array_sum(array_column($datosReporte, 'total_ordinario'));
        $totalExtra = array_sum(array_column($datosReporte, 'total_extra'));
        $totalGeneral = $totalOrdinario + $totalExtra;
        $totalEmpleados = count(array_unique(array_column($datosOriginales, 'empleado_id')));
        ?>
        
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalOrdinario); ?></div>
                    <div class="stats-label">Horas Ordinarias</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalExtra); ?></div>
                    <div class="stats-label">Horas Extra</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalGeneral); ?></div>
                    <div class="stats-label">Total de Horas</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $totalEmpleados; ?></div>
                    <div class="stats-label">Empleados</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabla de Resultados -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-table me-2"></i> Detalle de Horas</span>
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
                                        <?php if ($agruparPor == 'empleado'): ?>
                                        <th>Ficha</th>
                                        <th>Empleado</th>
                                        <th>Puesto</th>
                                        <?php elseif ($agruparPor == 'fecha'): ?>
                                        <th>Fecha</th>
                                        <th>Empleados</th>
                                        <?php else: ?>
                                        <th>Orden de Trabajo</th>
                                        <th>Empleados</th>
                                        <?php endif; ?>
                                        <th>Tiempo Ordinario</th>
                                        <th>Tiempo Extra</th>
                                        <th>Total Horas</th>
                                        <th>Días Trabajados</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datosReporte as $registro): ?>
                                    <tr>
                                        <?php if ($agruparPor == 'empleado'): ?>
                                        <td><strong><?php echo htmlspecialchars($registro['ficha']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($registro['nombre_completo']); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($registro['puesto']); ?></span></td>
                                        <?php elseif ($agruparPor == 'fecha'): ?>
                                        <td><strong><?php echo date('d/m/Y', strtotime($registro['fecha'])); ?></strong></td>
                                        <td><?php echo count($registro['detalles']); ?> empleados</td>
                                        <?php else: ?>
                                        <td><strong><?php echo htmlspecialchars($registro['ot_codigo']); ?></strong></td>
                                        <td><?php echo count($registro['detalles']); ?> empleados</td>
                                        <?php endif; ?>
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
                                            <button type="button" class="btn btn-sm btn-info ver-detalle" 
                                                    data-bs-toggle="modal" data-bs-target="#modalDetalle"
                                                    data-registro='<?php echo json_encode($registro); ?>'>
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver detalle -->
    <div class="modal fade" id="modalDetalle" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Detalle de Registros</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="contenidoDetalle">
                        <!-- Se llenará con JavaScript -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ver detalle
            document.querySelectorAll('.ver-detalle').forEach(btn => {
                btn.addEventListener('click', function() {
                    const registro = JSON.parse(this.dataset.registro);
                    mostrarDetalle(registro);
                });
            });
        });

        function mostrarDetalle(registro) {
            const contenido = document.getElementById('contenidoDetalle');
            
            let html = `
                <div class="mb-3">
                    <h6>Información General</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Empleado:</strong> ${registro.nombre_completo || 'N/A'}</p>
                            <p><strong>Ficha:</strong> ${registro.ficha || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Puesto:</strong> ${registro.puesto || 'N/A'}</p>
                            <p><strong>Fecha:</strong> ${registro.fecha ? formatearFecha(registro.fecha) : 'N/A'}</p>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h6>Resumen de Horas</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="alert alert-primary">
                                <strong>Tiempo Ordinario:</strong><br>
                                ${formatearTiempo(registro.total_ordinario)}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="alert alert-warning">
                                <strong>Tiempo Extra:</strong><br>
                                ${formatearTiempo(registro.total_extra)}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="alert alert-success">
                                <strong>Total:</strong><br>
                                ${formatearTiempo(registro.total_general)}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            if (registro.detalles && registro.detalles.length > 0) {
                html += `
                    <div class="mb-3">
                        <h6>Detalle por Día/OT</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>OT</th>
                                        <th>Tiempo Ordinario</th>
                                        <th>Tiempo Extra</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                `;
                
                registro.detalles.forEach(detalle => {
                    const totalDetalle = parseInt(detalle.total_tiempo_ordinario || 0) + parseInt(detalle.total_tiempo_extra || 0);
                    html += `
                        <tr>
                            <td>${formatearFecha(detalle.fecha)}</td>
                            <td>${detalle.ot_codigo}</td>
                            <td>${formatearTiempo(detalle.total_tiempo_ordinario)}</td>
                            <td>${formatearTiempo(detalle.total_tiempo_extra)}</td>
                            <td><strong>${formatearTiempo(totalDetalle)}</strong></td>
                        </tr>
                    `;
                });
                
                html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
            }
            
            contenido.innerHTML = html;
        }

        function formatearFecha(fechaStr) {
            const fecha = new Date(fechaStr);
            return fecha.toLocaleDateString('es-MX');
        }

        function formatearTiempo(minutos) {
            minutos = parseInt(minutos) || 0;
            
            if (minutos === 0) return '0';
            
            if (minutos < 60) {
                return `${minutos} min`;
            } else {
                const horas = Math.floor(minutos / 60);
                const min = minutos % 60;
                return min > 0 ? `${horas}h ${min}m` : `${horas}h`;
            }
        }

        function exportarExcel() {
            const urlParams = new URLSearchParams(window.location.search);
            let exportUrl = 'export_horas_excel.php?' + urlParams.toString();
            window.location.href = exportUrl;
        }

        function exportarPDF() {
            const urlParams = new URLSearchParams(window.location.search);
            let exportUrl = 'export_horas_pdf.php?' + urlParams.toString();
            window.location.href = exportUrl;
        }
    </script>

 
</body>
</html>