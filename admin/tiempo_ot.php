<?php
// admin/tiempo_ot.php
require '../vendor/autoload.php'; // This loads functions.php
require_once '../includes/functions_update.php';

// Validar parámetros
if (!isset($_GET['ot_codigo']) || empty($_GET['ot_codigo'])) {
    header('Location: ots.php');
    exit;
}

$otCodigo = $_GET['ot_codigo'];
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-d', strtotime('-30 days'));
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Obtener datos del tiempo por OT
$resultado = obtenerDetallesTiempoPorOT($otCodigo, $fechaInicio, $fechaFin);
$datos = $resultado['status'] ? $resultado['data'] : null;

// Obtener info de la OT (para verificar si es tiempo muerto)
$esOtManual = false;
$resultadoOtsManuales = obtenerOTsManuales();
if ($resultadoOtsManuales['status']) {
    foreach ($resultadoOtsManuales['data'] as $ot) {
        if ($ot['codigo'] === $otCodigo) {
            $esOtManual = true;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Tiempo por OT - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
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
                        <a class="nav-link" href="../supervisor/reporte.php">
                            <i class="fas fa-clipboard-list me-1"></i> Crear Reporte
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
                    <h1>
                        <i class="fas fa-chart-bar me-2"></i> 
                        Reporte de Tiempo: 
                        <span class="text-danger">
                            <?php echo $otCodigo; ?>
                            <?php if ($datos && $datos['es_tiempo_muerto']): ?>
                            <span class="badge bg-warning text-dark">Tiempo Muerto</span>
                            <?php endif; ?>
                        </span>
                    </h1>
                    <div>
                        <a href="ots.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i> Volver
                        </a>
                        <a href="export_pdf.php?ot_codigo=<?php echo urlencode($otCodigo); ?>&fecha_inicio=<?php echo $fechaInicio; ?>&fecha_fin=<?php echo $fechaFin; ?>" class="btn btn-danger me-2">
                            <i class="fas fa-file-pdf me-1"></i> Exportar a PDF
                        </a>
                        <a href="export_excel.php?ot_codigo=<?php echo urlencode($otCodigo); ?>&fecha_inicio=<?php echo $fechaInicio; ?>&fecha_fin=<?php echo $fechaFin; ?>" class="btn btn-success">
                            <i class="fas fa-file-excel me-1"></i> Exportar a Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-filter me-2"></i> Filtros
                    </div>
                    <div class="card-body">
                        <form method="get" action="" class="row">
                            <input type="hidden" name="ot_codigo" value="<?php echo $otCodigo; ?>">
                            
                            <div class="col-md-5 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>">
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?php echo $fechaFin; ?>">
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

        <?php if (!$resultado['status']): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Error al obtener datos: <?php echo $resultado['message']; ?>
        </div>
        <?php elseif (empty($datos['detalles'])): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            No se encontraron registros de tiempo para la OT "<?php echo $otCodigo; ?>" en el período seleccionado.
        </div>
        <?php else: ?>
        
            <div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header text-white">
                <i class="fas fa-chart-pie me-2"></i> Resumen
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 text-center h-100">
                            <h3 class="text-danger">
                                <?php 
                                $totalMostrar = isset($datos['total_con_reparaciones']) ? $datos['total_con_reparaciones'] : $datos['total_general'];
                                echo number_format($totalMostrar / 60, 1); 
                                ?>
                            </h3>
                            <p class="mb-0">Total Horas <?php echo isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0 ? '(inc. Reparación)' : ''; ?></p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 text-center h-100">
                            <h3 class="text-primary">
                                <?php echo number_format($datos['total_ordinario'] / 60, 1); ?>
                            </h3>
                            <p class="mb-0">Horas Ordinarias</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 text-center h-100">
                            <h3 class="text-success">
                                <?php echo number_format($datos['total_extra'] / 60, 1); ?>
                            </h3>
                            <p class="mb-0">Horas Extra</p>
                        </div>
                    </div>
                </div>
                <?php if (isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0): ?>
                <div class="row mt-3">
                    <div class="col-md-6 mb-3">
                        <div class="border rounded p-3 text-center h-100 bg-warning text-dark">
                            <h3 class="text-dark">
                                <?php echo number_format($datos['tiempos_reparacion']['total_tiempo_horas'], 1); ?>
                            </h3>
                            <p class="mb-0">Horas Reparación</p>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="border rounded p-3 text-center h-100 bg-info text-white">
                            <h3 class="text-white">
                                <?php echo $datos['tiempos_reparacion']['total_registros']; ?>
                            </h3>
                            <p class="mb-0">Registros de Reparación</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


        <div class="row mb-5">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-list me-2"></i> Detalle de Tiempos
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Ficha</th>
                                        <th>Nombre</th>
                                        <th>Puesto</th>
                                        <th>Tiempo Ordinario</th>
                                        <th>Tiempo Extra</th>
                                        <th>Tiempo Total</th>
                                        <th>Supervisor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datos['detalles'] as $detalle): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($detalle['fecha'])); ?></td>
                                        <td><?php echo $detalle['ficha']; ?></td>
                                        <td><?php echo htmlspecialchars($detalle['nombre_completo']); ?></td>
                                        <td><?php echo htmlspecialchars($detalle['puesto']); ?></td>
                                        <td>
                                            <?php 
                                                $to = $detalle['tiempo_ordinario'];
                                                echo formatearTiempo($to);
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $te = $detalle['tiempo_extra'];
                                                echo formatearTiempo($te);
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $total = $detalle['tiempo_total'];
                                                echo formatearTiempo($total);
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($detalle['supervisor_nombre']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark">
                                        <th colspan="4" class="text-end">Totales:</th>
                                        <th><?php echo formatearTiempo($datos['total_ordinario']); ?></th>
                                        <th><?php echo formatearTiempo($datos['total_extra']); ?></th>
                                        <th><?php 
                                        $totalMostrar = isset($datos['total_con_reparaciones']) ? $datos['total_con_reparaciones'] : $datos['total_general'];
                                        echo formatearTiempo($totalMostrar); 
                                        ?></th>
                                        <th></th>
                                    </tr>
                                    <?php if (isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0): ?>
                                    <tr class="table-warning">
                                        <th colspan="4" class="text-end">+ Reparación:</th>
                                        <th colspan="2">-</th>
                                        <th><?php echo formatearTiempo($datos['tiempos_reparacion']['total_tiempo_minutos']); ?></th>
                                        <th></th>
                                    </tr>
                                    <?php endif; ?>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($datos['tiempos_reparacion']) && $datos['tiempos_reparacion']['total_registros'] > 0): ?>
        <div class="row mb-5">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-wrench me-2"></i> Detalle de Reparaciones
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha Reporte</th>
                                        <th>Supervisor</th>
                                        <th>Área</th>
                                        <th>Tiempo Reparación</th>
                                        <?php 
                                        // Verificar si hay empleados asignados en las reparaciones
                                        $hayEmpleadosEnReparaciones = false;
                                        if (isset($datos['tiempos_reparacion']['detalles'])) {
                                            foreach ($datos['tiempos_reparacion']['detalles'] as $rep) {
                                                if (!empty($rep['empleado_nombre'])) {
                                                    $hayEmpleadosEnReparaciones = true;
                                                    break;
                                                }
                                            }
                                        }
                                        ?>
                                        <?php if ($hayEmpleadosEnReparaciones): ?>
                                        <th>Empleado Asignado</th>
                                        <?php endif; ?>
                                        <th>Descripción</th>
                                        <th>Fecha Registro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datos['tiempos_reparacion']['detalles'] as $reparacion): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($reparacion['fecha_reporte'])); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($reparacion['supervisor_nombre']); ?>
                                            <br><small class="text-muted">Ficha: <?php echo $reparacion['supervisor_ficha']; ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($reparacion['area']); ?></td>
                                        <td>
                                            <strong class="text-warning"><?php echo formatearTiempo($reparacion['tiempo_reparacion']); ?></strong>
                                        </td>
                                        <?php if ($hayEmpleadosEnReparaciones): ?>
                                        <td>
                                            <?php if (!empty($reparacion['empleado_nombre'])): ?>
                                                <strong><?php echo htmlspecialchars($reparacion['empleado_nombre']); ?></strong>
                                                <br><small class="text-muted">Ficha: <?php echo htmlspecialchars($reparacion['empleado_ficha']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">Reparación general</small>
                                            <?php endif; ?>
                                        </td>
                                        <?php endif; ?>
                                        <td>
                                            <?php if ($reparacion['descripcion']): ?>
                                                <?php echo htmlspecialchars($reparacion['descripcion']); ?>
                                            <?php else: ?>
                                                <small class="text-muted">Sin descripción</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo date('d/m/Y H:i', strtotime($reparacion['fecha_creacion'])); ?></small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark">
                                        <th colspan="3" class="text-end">Total Reparación:</th>
                                        <th><?php echo number_format($datos['tiempos_reparacion']['total_tiempo_horas'], 1); ?>h</th>
                                        <th colspan="<?php echo $hayEmpleadosEnReparaciones ? '3' : '2'; ?>">-</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>