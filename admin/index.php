<?php
// admin/index.php
require_once '../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - FAMI</title>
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
                <div class="page-header">
                    <h1><i class="fas fa-cog me-2"></i> Panel de Administración</h1>
                </div>
            </div>
        </div>

        <div class="row mb-5">
            <!-- Gestión de Personal -->
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header text-white">
                        <i class="fas fa-users me-2"></i> Personal
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">Gestión de Personal</h5>
                        <p class="card-text">Administra empleados, cuadrillas, configuraciones de supervisores y accesos.</p>
                        <div class="mt-auto">
                            <a href="empleados.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-user-cog me-1"></i> Empleados
                            </a>
                            <a href="cuadrillas.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-user-friends me-1"></i> Cuadrillas
                            </a>
                            <a href="supervisor_duplicados.php" class="btn btn-danger w-100 mb-2">
                                <i class="fas fa-users-cog me-1"></i> Supervisores Duplicados
                            </a>
                            <a href="qr_usuarios.php" class="btn btn-info w-100">
                                <i class="fas fa-qrcode me-1"></i> Códigos QR
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gestión de OTs -->
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header text-white">
                        <i class="fas fa-tasks me-2"></i> Órdenes de Trabajo
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">Gestión de OTs</h5>
                        <p class="card-text">Consulta órdenes de trabajo y agrega nuevas órdenes manuales al sistema.</p>
                        <a href="ots.php" class="btn btn-primary mt-3">
                            <i class="fas fa-clipboard-check me-1"></i> Administrar OTs
                        </a>
                    </div>
                </div>
            </div>

            <!-- Visualización de Reportes -->
            <div class="col-md-12 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header text-white">
                        <i class="fas fa-chart-bar me-2"></i> Reportes
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">Visualización de Reportes</h5>
                        <p class="card-text">Consulta, filtra y exporta reportes de producción por supervisor o fecha.</p>
                        <div class="mt-auto">
                            <a href="reportes.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-file-export me-1"></i> Ver Reportes
                            </a>
                            <a href="reporte_horas_periodo.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-calendar-alt me-1"></i> Horas por Período
                            </a>
                            <a href="reporte_supervisor_ot.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-user-tie me-1"></i> Supervisor/OT
                            </a>
                            <a href="reporte_reparaciones.php" class="btn btn-warning w-100 mb-2">
                                <i class="fas fa-wrench me-1"></i> Reparaciones
                            </a>
                            <a href="reporte_horas_operador_periodo_ot_nuevo.php" class="btn btn-success w-100 mb-2">
                                <i class="fas fa-chart-line me-1"></i> Concentrado Operadores
                            </a>
                            <a href="reporte_ot_mensual.php" class="btn btn-info w-100">
                                <i class="fas fa-calendar-check me-1"></i> OTs por Mes
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-chart-line me-2"></i> Resumen de Actividad
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            // Obtener datos para el resumen (podrían ser llamadas a funciones reales)
                            $totalReportes = count(obtenerReportes()['data'] ?? []);
                            $totalEmpleados = count(obtenerEmpleados()['data'] ?? []);
                            $totalCuadrillas = count(obtenerCuadrillas()['data'] ?? []);
                            
                            // Reportes de últimos 7 días
                            $fechaInicio = date('Y-m-d', strtotime('-7 days'));
                            $fechaFin = date('Y-m-d');
                            $reportesRecientes = count(obtenerReportes(null, $fechaInicio, $fechaFin)['data'] ?? []);
                            ?>
                            
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center">
                                    <h3 class="text-danger"><?php echo $totalEmpleados; ?></h3>
                                    <p class="mb-0">Empleados Registrados</p>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center">
                                    <h3 class="text-danger"><?php echo $totalCuadrillas; ?></h3>
                                    <p class="mb-0">Cuadrillas Activas</p>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center">
                                    <h3 class="text-danger"><?php echo $totalReportes; ?></h3>
                                    <p class="mb-0">Reportes Totales</p>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center">
                                    <h3 class="text-danger"><?php echo $reportesRecientes; ?></h3>
                                    <p class="mb-0">Reportes (7 días)</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <footer class="my-5 text-center text-muted">
            <hr>
            <p class="mb-1">Fabricaciones y Maquinados para la Industria S.A. de C.V.</p>
            <p class="small">Sistema de Reportes de Producción © <?php echo date('Y'); ?></p>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>