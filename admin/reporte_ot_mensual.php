<?php
// admin/reporte_ot_mensual.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Inicializar filtros
$mesInicio = isset($_GET['mes_inicio']) ? $_GET['mes_inicio'] : date('Y-m');
$mesFin = isset($_GET['mes_fin']) ? $_GET['mes_fin'] : date('Y-m');
$otCodigos = isset($_GET['ot_codigos']) && is_array($_GET['ot_codigos']) ? $_GET['ot_codigos'] : [];

// Convertir meses a fechas para la consulta
$fechaInicio = $mesInicio . '-01';
$fechaFin = date('Y-m-t', strtotime($mesFin . '-01')); // Último día del mes

// Obtener OTs disponibles
$resultadoOTs = obtenerOTsDeReportes();
$otsDisponibles = $resultadoOTs['status'] ? $resultadoOTs['data'] : [];

// Obtener datos del reporte
$resultado = obtenerReporteHorasPorOTMensual($fechaInicio, $fechaFin, $otCodigos);
$datos = $resultado['status'] ? $resultado['data'] : [];

// Organizar datos por OT y mes
$datosPorOT = [];
$mesesUnicos = [];
$totalesPorMes = [];

foreach ($datos as $registro) {
    $otCodigo = $registro['ot_codigo'];
    $mes = $registro['mes'];

    if (!isset($datosPorOT[$otCodigo])) {
        $datosPorOT[$otCodigo] = [
            'ot_codigo' => $otCodigo,
            'es_tiempo_muerto' => $registro['es_tiempo_muerto'],
            'meses' => [],
            'total_general' => 0
        ];
    }

    $datosPorOT[$otCodigo]['meses'][$mes] = [
        'tiempo_ordinario' => $registro['tiempo_ordinario'],
        'tiempo_extra' => $registro['tiempo_extra'],
        'tiempo_reparacion' => $registro['tiempo_reparacion'],
        'total_minutos' => $registro['total_minutos'],
        'empleados' => $registro['empleados_trabajando'],
        'reportes' => $registro['reportes_count']
    ];

    $datosPorOT[$otCodigo]['total_general'] += $registro['total_minutos'];

    // Registrar mes único
    if (!isset($mesesUnicos[$mes])) {
        $mesesUnicos[$mes] = [
            'anio' => $registro['anio'],
            'numero_mes' => $registro['numero_mes']
        ];
    }

    // Calcular totales por mes
    if (!isset($totalesPorMes[$mes])) {
        $totalesPorMes[$mes] = 0;
    }
    $totalesPorMes[$mes] += $registro['total_minutos'];
}

// Ordenar meses
uksort($mesesUnicos, function($a, $b) {
    return strcmp($a, $b);
});

// Calcular totales generales
$totalGeneral = array_sum($totalesPorMes);

// Función para formatear nombre de mes
function formatearNombreMes($mesStr) {
    $meses = [
        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo',
        '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre',
        '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
    ];

    list($anio, $mes) = explode('-', $mesStr);
    return $meses[$mes] . ' ' . $anio;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de OTs por Mes - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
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

        .stats-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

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
            position: sticky;
            top: 0;
            background-color: #343a40;
            color: white;
            z-index: 10;
        }

        .table-responsive {
            max-height: 600px;
            overflow-y: auto;
        }

        .tiempo-muerto { background-color: #fff3cd !important; }
        .tiempo-normal { background-color: #d1ecf1 !important; }

        .mes-column {
            min-width: 120px;
        }

        .ot-column {
            position: sticky;
            left: 0;
            background-color: white;
            z-index: 5;
            min-width: 150px;
        }

        .table-dark .ot-column {
            background-color: #343a40;
        }

        .ot-selector {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            background-color: #f8f9fa;
        }

        .ot-checkbox-item {
            padding: 0.5rem;
            border-bottom: 1px solid #e9ecef;
            transition: background-color 0.2s;
        }

        .ot-checkbox-item:hover {
            background-color: #e9ecef;
        }

        .ot-checkbox-item:last-child {
            border-bottom: none;
        }

        .ot-checkbox-item label {
            cursor: pointer;
            margin-bottom: 0;
            width: 100%;
        }

        .ot-search {
            margin-bottom: 1rem;
        }

        .selection-buttons {
            margin-bottom: 1rem;
        }

        .flatpickr-input {
            background-color: white;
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
                    <h1><i class="fas fa-calendar-alt me-2"></i> Reporte de OTs por Mes</h1>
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
                        <form method="get" action="" class="row" id="filtrosForm">
                            <div class="col-md-3 mb-3">
                                <label for="mes_inicio" class="form-label">
                                    <i class="fas fa-calendar-alt me-1"></i> Mes Inicio
                                </label>
                                <input type="text" id="mes_inicio" name="mes_inicio" class="form-control" value="<?php echo $mesInicio; ?>" placeholder="Seleccione mes..." required readonly>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="mes_fin" class="form-label">
                                    <i class="fas fa-calendar-alt me-1"></i> Mes Fin
                                </label>
                                <input type="text" id="mes_fin" name="mes_fin" class="form-control" value="<?php echo $mesFin; ?>" placeholder="Seleccione mes..." required readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-tasks me-1"></i> Órdenes de Trabajo
                                    <span class="badge bg-secondary" id="ot-counter"><?php echo !empty($otCodigos) ? count($otCodigos) : 0; ?> seleccionadas</span>
                                </label>

                                <!-- Botones de selección masiva -->
                                <div class="selection-buttons">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="seleccionarTodas()">
                                        <i class="fas fa-check-double me-1"></i> Todas
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deseleccionarTodas()">
                                        <i class="fas fa-times me-1"></i> Ninguna
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="invertirSeleccion()">
                                        <i class="fas fa-exchange-alt me-1"></i> Invertir
                                    </button>
                                </div>

                                <!-- Buscador de OTs -->
                                <div class="ot-search">
                                    <input type="text" id="ot-search" class="form-control form-control-sm" placeholder="Buscar OT...">
                                </div>

                                <!-- Lista de checkboxes -->
                                <div class="ot-selector" id="ot-selector">
                                    <?php if (empty($otsDisponibles)): ?>
                                        <div class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> No hay OTs disponibles
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($otsDisponibles as $ot): ?>
                                        <div class="ot-checkbox-item" data-ot="<?php echo htmlspecialchars($ot); ?>">
                                            <label>
                                                <input type="checkbox" name="ot_codigos[]" value="<?php echo htmlspecialchars($ot); ?>"
                                                    <?php echo in_array($ot, $otCodigos) ? 'checked' : ''; ?>
                                                    onchange="actualizarContador()">
                                                <span class="ms-2"><?php echo htmlspecialchars($ot); ?></span>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <small class="form-text text-muted mt-2 d-block">
                                    <i class="fas fa-info-circle"></i> Si no selecciona ninguna OT, se mostrarán todas
                                </small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> Generar Reporte
                                </button>
                                <button type="reset" class="btn btn-outline-secondary" onclick="resetearFiltros()">
                                    <i class="fas fa-redo me-1"></i> Limpiar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <?php if (!empty($datos)): ?>
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-value"><?php echo count($datosPorOT); ?></div>
                    <div class="stats-label">OTs con Actividad</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-value"><?php echo count($mesesUnicos); ?></div>
                    <div class="stats-label">Meses Analizados</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-value"><?php echo formatearTiempo($totalGeneral); ?></div>
                    <div class="stats-label">Total de Horas</div>
                </div>
            </div>
        </div>

        <!-- Información del Período -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-info-circle me-2"></i> Información del Período
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <h5>Período Analizado</h5>
                                <p class="mb-0"><?php echo formatearNombreMes($mesInicio); ?> - <?php echo formatearNombreMes($mesFin); ?></p>
                            </div>
                            <div class="col-md-4">
                                <h5>OTs Seleccionadas</h5>
                                <p class="mb-0"><?php echo !empty($otCodigos) ? count($otCodigos) . ' OTs específicas' : 'Todas las OTs'; ?></p>
                            </div>
                            <div class="col-md-4">
                                <h5>Promedio por Mes</h5>
                                <p class="mb-0"><?php echo count($mesesUnicos) > 0 ? formatearTiempo($totalGeneral / count($mesesUnicos)) : '0'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabla de Desglose -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-table me-2"></i> Desglose de Horas por OT y Mes</span>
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
                            No se encontraron registros en el período seleccionado<?php echo !empty($otCodigos) ? ' para las OTs seleccionadas' : ''; ?>.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered" id="tablaDesglose">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="ot-column">Orden de Trabajo</th>
                                        <?php foreach ($mesesUnicos as $mes => $info): ?>
                                        <th class="text-center mes-column"><?php echo formatearNombreMes($mes); ?></th>
                                        <?php endforeach; ?>
                                        <th class="text-center">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datosPorOT as $otData): ?>
                                    <tr class="<?php echo $otData['es_tiempo_muerto'] ? 'tiempo-muerto' : 'tiempo-normal'; ?>">
                                        <td class="ot-column">
                                            <span class="badge <?php echo $otData['es_tiempo_muerto'] ? 'bg-warning text-dark' : 'bg-primary'; ?>">
                                                <?php echo htmlspecialchars($otData['ot_codigo']); ?>
                                            </span>
                                            <?php if ($otData['es_tiempo_muerto']): ?>
                                            <small class="text-muted d-block">Tiempo Muerto</small>
                                            <?php endif; ?>
                                        </td>
                                        <?php foreach ($mesesUnicos as $mes => $info): ?>
                                        <td class="text-center">
                                            <?php if (isset($otData['meses'][$mes])): ?>
                                                <strong><?php echo formatearTiempo($otData['meses'][$mes]['total_minutos']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-users"></i> <?php echo $otData['meses'][$mes]['empleados']; ?> emp.
                                                    | <i class="fas fa-file-alt"></i> <?php echo $otData['meses'][$mes]['reportes']; ?> rep.
                                                </small>
                                                <?php if ($otData['meses'][$mes]['tiempo_reparacion'] > 0): ?>
                                                <br>
                                                <small class="text-warning">
                                                    <i class="fas fa-wrench"></i> Rep: <?php echo formatearTiempo($otData['meses'][$mes]['tiempo_reparacion']); ?>
                                                </small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php endforeach; ?>
                                        <td class="text-center">
                                            <strong class="badge <?php echo $otData['es_tiempo_muerto'] ? 'bg-warning text-dark' : 'bg-success'; ?>">
                                                <?php echo formatearTiempo($otData['total_general']); ?>
                                            </strong>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-dark">
                                    <tr>
                                        <th class="ot-column">TOTALES:</th>
                                        <?php foreach ($mesesUnicos as $mes => $info): ?>
                                        <th class="text-center"><?php echo formatearTiempo($totalesPorMes[$mes]); ?></th>
                                        <?php endforeach; ?>
                                        <th class="text-center"><?php echo formatearTiempo($totalGeneral); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfica de distribución por mes -->
        <?php if (!empty($datos) && count($mesesUnicos) > 1): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-chart-bar me-2"></i> Distribución de Horas por Mes
                    </div>
                    <div class="card-body">
                        <canvas id="chartMeses" height="80"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // Inicializar Flatpickr para selección de meses
        document.addEventListener('DOMContentLoaded', function() {
            flatpickr("#mes_inicio", {
                locale: "es",
                plugins: [
                    new monthSelectPlugin({
                        shorthand: true,
                        dateFormat: "Y-m",
                        altFormat: "F Y"
                    })
                ],
                defaultDate: "<?php echo $mesInicio; ?>",
                onChange: function(selectedDates, dateStr, instance) {
                    // Asegurar que el valor sea el correcto
                    instance.input.value = dateStr;
                }
            });

            flatpickr("#mes_fin", {
                locale: "es",
                plugins: [
                    new monthSelectPlugin({
                        shorthand: true,
                        dateFormat: "Y-m",
                        altFormat: "F Y"
                    })
                ],
                defaultDate: "<?php echo $mesFin; ?>",
                onChange: function(selectedDates, dateStr, instance) {
                    // Asegurar que el valor sea el correcto
                    instance.input.value = dateStr;
                }
            });

            // Actualizar contador inicial
            actualizarContador();

            // Crear gráfica si hay datos
            <?php if (!empty($datos) && count($mesesUnicos) > 1): ?>
            const ctx = document.getElementById('chartMeses');
            if (ctx) {
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: [<?php foreach ($mesesUnicos as $mes => $info): ?>'<?php echo formatearNombreMes($mes); ?>',<?php endforeach; ?>],
                        datasets: [{
                            label: 'Horas Totales',
                            data: [<?php foreach ($mesesUnicos as $mes => $info): ?><?php echo round($totalesPorMes[$mes] / 60, 2); ?>,<?php endforeach; ?>],
                            backgroundColor: 'rgba(220, 53, 69, 0.7)',
                            borderColor: 'rgba(220, 53, 69, 1)',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Horas'
                                }
                            }
                        }
                    }
                });
            }
            <?php endif; ?>

            // Funcionalidad de búsqueda de OTs
            const searchInput = document.getElementById('ot-search');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    const searchTerm = e.target.value.toLowerCase();
                    const items = document.querySelectorAll('.ot-checkbox-item');

                    items.forEach(item => {
                        const otCode = item.getAttribute('data-ot').toLowerCase();
                        if (otCode.includes(searchTerm)) {
                            item.style.display = '';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            }
        });

        // Función para actualizar contador de OTs seleccionadas
        function actualizarContador() {
            const checkboxes = document.querySelectorAll('input[name="ot_codigos[]"]:checked');
            const counter = document.getElementById('ot-counter');
            const count = checkboxes.length;

            counter.textContent = count + (count === 1 ? ' seleccionada' : ' seleccionadas');

            if (count === 0) {
                counter.classList.remove('bg-primary', 'bg-success');
                counter.classList.add('bg-secondary');
            } else {
                counter.classList.remove('bg-secondary');
                counter.classList.add('bg-primary');
            }
        }

        // Función para seleccionar todas las OTs
        function seleccionarTodas() {
            const checkboxes = document.querySelectorAll('input[name="ot_codigos[]"]');
            checkboxes.forEach(checkbox => {
                const item = checkbox.closest('.ot-checkbox-item');
                if (item.style.display !== 'none') {
                    checkbox.checked = true;
                }
            });
            actualizarContador();
        }

        // Función para deseleccionar todas las OTs
        function deseleccionarTodas() {
            const checkboxes = document.querySelectorAll('input[name="ot_codigos[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            actualizarContador();
        }

        // Función para invertir selección
        function invertirSeleccion() {
            const checkboxes = document.querySelectorAll('input[name="ot_codigos[]"]');
            checkboxes.forEach(checkbox => {
                const item = checkbox.closest('.ot-checkbox-item');
                if (item.style.display !== 'none') {
                    checkbox.checked = !checkbox.checked;
                }
            });
            actualizarContador();
        }

        // Función para resetear filtros
        function resetearFiltros() {
            deseleccionarTodas();
            document.getElementById('ot-search').value = '';
            const items = document.querySelectorAll('.ot-checkbox-item');
            items.forEach(item => {
                item.style.display = '';
            });
        }

        function exportarExcel() {
            const form = document.querySelector('form');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            window.location.href = 'export_ot_mensual_excel.php?' + params.toString();
        }
    </script>
</body>
</html>
