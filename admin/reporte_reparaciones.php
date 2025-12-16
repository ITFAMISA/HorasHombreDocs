<?php
// admin/reporte_reparaciones.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Inicializar filtros
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$supervisorIds = isset($_GET['supervisor_ids']) && is_array($_GET['supervisor_ids']) ? $_GET['supervisor_ids'] : [];

// La función obtenerReporteReparaciones está ahora en functions_update.php

// Función para calcular estadísticas de reparaciones
function calcularEstadisticasReparaciones($datos) {
    $estadisticas = [
        'total_reparaciones' => count($datos),
        'tiempo_total_minutos' => 0,
        'ots_unicas' => [],
        'supervisores_unicos' => [],
        'areas_unicas' => []
    ];
    
    foreach ($datos as $reparacion) {
        $estadisticas['tiempo_total_minutos'] += $reparacion['tiempo_reparacion'];
        $estadisticas['ots_unicas'][$reparacion['ot_codigo']] = true;
        $estadisticas['supervisores_unicos'][$reparacion['supervisor_nombre']] = true;
        $estadisticas['areas_unicas'][$reparacion['area']] = true;
    }
    
    $estadisticas['total_ots'] = count($estadisticas['ots_unicas']);
    $estadisticas['total_supervisores'] = count($estadisticas['supervisores_unicos']);
    $estadisticas['total_areas'] = count($estadisticas['areas_unicas']);
    $estadisticas['tiempo_total_horas'] = round($estadisticas['tiempo_total_minutos'] / 60, 2);
    
    return $estadisticas;
}

// Obtener datos
$resultado = obtenerReporteReparaciones($fechaInicio, $fechaFin, $supervisorIds);
$datos = $resultado['status'] ? $resultado['data'] : [];
$estadisticas = calcularEstadisticasReparaciones($datos);


// Verificar si hay empleados asignados para mostrar columna adicional
$hayEmpleadosAsignados = false;
foreach ($datos as $reparacion) {
    if (!empty($reparacion['empleado_id'])) {
        $hayEmpleadosAsignados = true;
        break;
    }
}

// Obtener supervisores para filtro
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Reparaciones - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .stats-card {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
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
        
        .reparacion-card {
            border-left: 4px solid #f39c12;
            margin-bottom: 1rem;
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
                    <h1><i class="fas fa-wrench me-2"></i> Reporte de Reparaciones</h1>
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

        <!-- Estadísticas Generales -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $estadisticas['total_reparaciones']; ?></div>
                    <div class="stats-label">Total Reparaciones</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo number_format($estadisticas['tiempo_total_horas'], 1); ?></div>
                    <div class="stats-label">Horas Totales</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $estadisticas['total_ots']; ?></div>
                    <div class="stats-label">OTs con Reparación</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-value"><?php echo $estadisticas['total_supervisores']; ?></div>
                    <div class="stats-label">Supervisores</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalle -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-table me-2"></i> Detalle de Reparaciones</span>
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
                            No se encontraron reparaciones en el período seleccionado.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="tablaDetalle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Fecha Reporte</th>
                                        <th>Supervisor</th>
                                        <th>Área</th>
                                        <th>Orden de Trabajo</th>
                                        <th>Equipo</th>
                                        <th>Tiempo Reparación</th>
                                        <th>Realizada por</th>
                                        <th>Descripción</th>
                                        <th>Fecha Registro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datos as $reparacion): ?>
                                    <tr class="<?php echo $reparacion['es_tiempo_muerto'] ? 'tiempo-muerto' : 'tiempo-normal'; ?>">
                                        <td><?php echo date('d/m/Y', strtotime($reparacion['fecha'])); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($reparacion['supervisor_nombre']); ?>
                                            <br><small class="text-muted">Ficha: <?php echo $reparacion['supervisor_ficha']; ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($reparacion['area']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $reparacion['es_tiempo_muerto'] ? 'bg-warning text-dark' : 'bg-primary'; ?>">
                                                <?php echo htmlspecialchars($reparacion['ot_codigo']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($reparacion['nombre_equipo']): ?>
                                                <small><?php echo htmlspecialchars($reparacion['nombre_equipo']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="text-warning"><?php echo formatearTiempo($reparacion['tiempo_reparacion']); ?></strong>
                                        </td>
                                        <td>
                                            <?php if (!empty($reparacion['empleado_nombre'])): ?>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-user text-primary me-2"></i>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($reparacion['empleado_nombre']); ?></strong>
                                                        <br><small class="text-muted">Ficha: <?php echo htmlspecialchars($reparacion['empleado_ficha']); ?></small>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-users text-secondary me-2"></i>
                                                    <small class="text-muted">Reparación general<br><em>Sin empleado específico</em></small>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($reparacion['descripcion']): ?>
                                                <?php echo htmlspecialchars($reparacion['descripcion']); ?>
                                            <?php else: ?>
                                                <small class="text-muted">Sin descripción</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo date('d/m/Y H:i', strtotime($reparacion['fecha_registro'])); ?></small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark">
                                        <th colspan="5">TOTALES:</th>
                                        <th><?php echo number_format($estadisticas['tiempo_total_horas'], 1); ?>h</th>
                                        <th colspan="3">-</th>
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
            window.location.href = 'export_reparaciones_excel.php?' + params.toString();
        }
    </script>
</body>
</html>