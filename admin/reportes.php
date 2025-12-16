<?php
// admin/reportes.php
require_once '../includes/functions.php';

// Inicializar filtros
$supervisorId = isset($_GET['supervisor_id']) ? $_GET['supervisor_id'] : null;
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-d', strtotime('-30 days'));
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Obtener reportes con filtros
$resultadoReportes = obtenerReportes($supervisorId, $fechaInicio, $fechaFin);
$reportes = $resultadoReportes['status'] ? $resultadoReportes['data'] : [];

// Obtener supervisores para el filtro
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];
?>
<style>
    .modal-fullwidth {
    max-width: 95%;
    width: 95%;
    margin: 10px auto;
}

.modal-fullwidth .modal-body {
    overflow-x: auto;
}

/* Opcional: para hacer que las tablas sean más compactas */
.table-compact th, 
.table-compact td {
    padding: 0.3rem;
    font-size: 0.9rem;
}
    </style>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualización de Reportes - FAMI</title>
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
                    <h1><i class="fas fa-chart-bar me-2"></i> Visualización de Reportes</h1>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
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
                            <div class="col-md-4 mb-3">
                                <label for="supervisor_id" class="form-label">Supervisor</label>
                                <select id="supervisor_id" name="supervisor_id" class="form-select">
                                    <option value="">Todos los supervisores</option>
                                    <?php foreach ($supervisores as $supervisor): ?>
                                    <option value="<?php echo $supervisor['id']; ?>" <?php echo $supervisorId == $supervisor['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($supervisor['nombre_completo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>">
                            </div>
                            <div class="col-md-3 mb-3">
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
        <div class="row mb-5">
    <div class="col-12">
        <div class="card">
            <div class="card-header text-white">
                <i class="fas fa-list me-2"></i> Reportes
            </div>
            <div class="card-body">
                <?php if (empty($reportes)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No se encontraron reportes con los filtros seleccionados
                </div>
                <?php else: ?>
                <div class="d-flex justify-content-end mb-3">
                    <button type="button" class="btn btn-danger" id="btnExportarPDF">
                        <i class="fas fa-file-pdf me-1"></i> Exportar a PDF
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Supervisor</th>
                                <th>Área</th>
                                <th>Fecha</th>
                                <th>Asistencia</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportes as $reporte): ?>
                            <tr>
                                <td><?php echo $reporte['id']; ?></td>
                                <td><?php echo htmlspecialchars($reporte['supervisor_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($reporte['area']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($reporte['fecha'])); ?></td>
                                <td><?php echo $reporte['asistencia']; ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info ver-reporte" data-id="<?php echo $reporte['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="export_pdf.php?id=<?php echo $reporte['id']; ?>" class="btn btn-sm btn-danger">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <a href="export_excel.php?id=<?php echo $reporte['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-file-excel"></i>
                                    </a>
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

    <!-- Modal para ver reporte detallado -->
<div class="modal fade" id="modalReporte" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Detalle del Reporte</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center py-3" id="cargandoReporte">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="mt-2">Cargando datos del reporte...</p>
                </div>
                
                <div id="contenidoReporte" style="display:none;">
                    <!-- Encabezado del reporte -->
                    <div class="report-container mb-4">
                        <div class="report-header">
                            <div class="row align-items-center">
                                <div class="col-md-3 text-center">
                                    <img src="../assets/logo.png" alt="Logo FAMI" class="report-logo">
                                </div>
                                <div class="col-md-6">
                                    <h2 class="report-title">FABRICACIONES Y MAQUINADOS PARA LA INDUSTRIA S.A. DE C.V.</h2>
                                    <h3 class="report-subtitle">REPORTE DIARIO DE SUPERVISIÓN DE PRODUCCIÓN</h3>
                                </div>
                                <div class="col-md-3">
                                    <p><strong>Folio:</strong> <span id="reporte-folio">--</span></p>
                                    <p><strong>Fecha:</strong> <span id="reporte-fecha">--</span></p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <p><strong>Supervisor:</strong> <span id="reporte-supervisor">--</span></p>
                                </div>
                                <div class="col-md-4">
                                    <p><strong>Área:</strong> <span id="reporte-area">--</span></p>
                                </div>
                                <div class="col-md-4">
                                    <p><strong>Asistencia:</strong> <span id="reporte-asistencia">--</span></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tabla de personal -->
                        <h4>Personal a Cargo</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-striped table-bordered">
                                <thead id="tabla-personal-header">
                                    <!-- Se generará dinámicamente con JavaScript -->
                                </thead>
                                <tbody id="tabla-personal">
                                    <!-- Se llenará con JavaScript -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Totales y estatus -->
                        <div class="table-responsive mb-4">
                            <table class="table table-sm table-bordered">
                                <thead id="tabla-totales-header">
                                    <tr>
                                        <th>TOTAL DE HRS EN CADA O.T.</th>
                                    </tr>
                                    <tr>
                                        <th>ESTATUS DEL PROYECTO (% DE AVANCE)</th>
                                    </tr>
                                </thead>
                                <tbody id="tabla-totales-body">
                                    <!-- Se generará dinámicamente con JavaScript -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Actividades realizadas -->
                        <div class="mb-4">
                            <h4>Actividades Realizadas</h4>
                            <div class="border p-3 bg-light" id="actividades-realizadas">
                                <!-- Se llenará con JavaScript -->
                            </div>
                        </div>
                        
                        <!-- Tabla de reparaciones -->
                        <h4>Reparaciones</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-striped table-bordered">
                                <thead id="tabla-reparaciones-header">
                                    <!-- Se generará dinámicamente con JavaScript -->
                                </thead>
                                <tbody id="tabla-reparaciones">
                                    <!-- Se llenará con JavaScript -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Tabla de demoras -->
                        <h4>Demoras</h4>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Tipo de Demora</th>
                                        <th>Área</th>
                                        <th>Inicio</th>
                                        <th>Final</th>
                                        <th>T. Trans</th>
                                        <th>Motivo</th>
                                    </tr>
                                </thead>
                                <tbody id="tabla-demoras">
                                    <!-- Se llenará con JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <a href="#" class="btn btn-danger" id="btnExportarPDFReporte">
                    <i class="fas fa-file-pdf me-1"></i> Exportar a PDF
                </a>
                <a href="#" class="btn btn-success" id="btnExportarXLSReporte">
                    <i class="fas fa-file-excel me-1"></i> Exportar a EXCEL
                </a>
                
            </div>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ver reporte detallado
            document.querySelectorAll('.ver-reporte').forEach(btn => {
                btn.addEventListener('click', function() {
                    const reporteId = this.dataset.id;
                    const modal = document.getElementById('modalReporte');
                    const cargando = document.getElementById('cargandoReporte');
                    const contenido = document.getElementById('contenidoReporte');
                    const btnExportar = document.getElementById('btnExportarPDFReporte'); // <--- CORREGIDO
                    const btnExportarXSL = document.getElementById('btnExportarXLSReporte'); // <--- CORREGIDO

                    
                    // Actualizar enlace de exportación
                    
                    // Mostrar modal y estado de carga
                    const modalInstance = new bootstrap.Modal(modal);
                    modalInstance.show();
                    
                    cargando.style.display = 'block';
                    contenido.style.display = 'none';
                    
                    // Cargar datos del reporte mediante AJAX (simulado aquí)
                    fetch(`get_reporte.php?id=${reporteId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.status) {
                                renderizarReporte(data.data);
                                cargando.style.display = 'none';
                                contenido.style.display = 'block';
                            } else {
                                alert('Error al cargar el reporte: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error de conexión al cargar el reporte');
                        });
                });
            });
            
            // Exportar todos los reportes filtrados
            document.getElementById('btnExportarPDF').addEventListener('click', function() {
                // Obtener parámetros de filtro actuales
                const urlParams = new URLSearchParams(window.location.search);
                const supervisorId = urlParams.get('supervisor_id') || '';
                const fechaInicio = urlParams.get('fecha_inicio') || '';
                const fechaFin = urlParams.get('fecha_fin') || '';
                
                // Construir URL para exportar
                let exportUrl = 'export_pdf.php?todos=1';
                if (supervisorId) exportUrl += `&supervisor_id=${supervisorId}`;
                if (fechaInicio) exportUrl += `&fecha_inicio=${fechaInicio}`;
                if (fechaFin) exportUrl += `&fecha_fin=${fechaFin}`;
                
                // Redireccionar para descargar
                window.location.href = exportUrl;
            });
            
            function renderizarReporte(reporte) {
    console.log("Reporte completo:", reporte);
    console.log("OTs:", reporte.ots);
    console.log("Detalles:", reporte.detalles);
    
    // Información básica
    document.getElementById('reporte-folio').textContent = `FO-PRO-49-${reporte.id}`;
    document.getElementById('reporte-fecha').textContent = formatearFecha(reporte.fecha);
    document.getElementById('reporte-supervisor').textContent = reporte.supervisor_nombre;
    document.getElementById('reporte-area').textContent = reporte.area;
    document.getElementById('reporte-asistencia').textContent = reporte.asistencia;
    
    // Actividades realizadas
    document.getElementById('actividades-realizadas').textContent = reporte.actividades || 'No se registraron actividades';
    
    // Extraer OTs únicas de los detalles
    const otsCodigos = new Set();
    if (reporte.detalles && reporte.detalles.length > 0) {
        reporte.detalles.forEach(detalle => {
            otsCodigos.add(detalle.ot_codigo);
        });
    }
    
    // Convertir Set a Array para usar en la tabla
    const otsArray = Array.from(otsCodigos).sort();
    
    // Generar encabezados para la tabla de personal
    const tablaPersonalHeader = document.getElementById('tabla-personal-header');
    let headerHTML = '<tr><th>Ficha</th><th>Nombre</th><th>Puesto</th>';
    
    // Crear encabezados para OTs
    otsArray.forEach(codigo => {
        headerHTML += `<th colspan="2">${codigo}</th>`;
    });
    
    headerHTML += '</tr><tr><th colspan="3"></th>';
    
    // Subencabezados TO/TE
    otsArray.forEach(() => {
        headerHTML += '<th>T.O.</th><th>T.E.</th>';
    });
    
    headerHTML += '</tr>';
    tablaPersonalHeader.innerHTML = headerHTML;
    
    // Renderizar tabla de personal y tiempos
    const tablaPersonal = document.getElementById('tabla-personal');
    tablaPersonal.innerHTML = '';
    
    // Agrupar detalles por empleado
    const empleadosTiempos = {};
    
    if (reporte.detalles && reporte.detalles.length > 0) {
        reporte.detalles.forEach(detalle => {
            if (!empleadosTiempos[detalle.empleado_id]) {
                empleadosTiempos[detalle.empleado_id] = {
                    ficha: detalle.ficha,
                    nombre: detalle.nombre_completo,
                    puesto: detalle.puesto,
                    tiempos: {}
                };
            }
            
            // Guardar tiempos para esta OT
            empleadosTiempos[detalle.empleado_id].tiempos[detalle.ot_codigo] = {
                to: detalle.tiempo_ordinario,
                te: detalle.tiempo_extra
            };
        });
        
        // Crear filas para cada empleado
        Object.values(empleadosTiempos).forEach(empleado => {
            const fila = document.createElement('tr');
            
            fila.innerHTML = `
                <td>${empleado.ficha}</td>
                <td>${empleado.nombre}</td>
                <td>${empleado.puesto}</td>
            `;
            
            // Agregar celdas para tiempos
            otsArray.forEach(codigo => {
                const tiempos = empleado.tiempos[codigo] || { to: 0, te: 0 };
                
                fila.innerHTML += `
                    <td>${formatearTiempo(tiempos.to)}</td>
                    <td>${formatearTiempo(tiempos.te)}</td>
                `;
            });
            
            tablaPersonal.appendChild(fila);
        });
    }
    
   // Actualizar tabla de totales
const tablaTotalesBody = document.getElementById('tabla-totales-body');

// Crear filas para la tabla de totales
const totalRow = document.createElement('tr');
const porcentajeRow = document.createElement('tr');

// Añadir primera columna de nombres
totalRow.innerHTML = '<th>TOTAL DE HRS EN CADA O.T.</th>';
porcentajeRow.innerHTML = '<th>ESTATUS DEL PROYECTO (% DE AVANCE)</th>';

// Agregar columnas y datos intercalados
otsArray.forEach(codigo => {
    // Calcular total de horas para esta OT
    let totalMinutos = 0;
    Object.values(empleadosTiempos).forEach(empleado => {
        if (empleado.tiempos[codigo]) {
            totalMinutos += parseInt(empleado.tiempos[codigo].to || 0) + 
                          parseInt(empleado.tiempos[codigo].te || 0);
        }
    });
    
    const totalHoras = (totalMinutos / 60).toFixed(1);
    
    // Agregar columna con OT
    totalRow.innerHTML += `<th>${codigo}</th>`;
    porcentajeRow.innerHTML += `<th>${codigo}</th>`;
    
    // Agregar dato correspondiente
    totalRow.innerHTML += `<td>${totalHoras}</td>`;
    porcentajeRow.innerHTML += `<td>0%</td>`;
});

// Agregar filas a la tabla
tablaTotalesBody.innerHTML = '';
tablaTotalesBody.appendChild(totalRow);
tablaTotalesBody.appendChild(porcentajeRow);
    
    // Renderizar tabla de reparaciones
    const tablaReparaciones = document.getElementById('tabla-reparaciones');
    const tablaReparacionesHeader = document.getElementById('tabla-reparaciones-header');
    
    // Verificar si hay empleados asignados en las reparaciones
    let hayEmpleadosEnReparaciones = false;
    if (reporte.reparaciones && reporte.reparaciones.length > 0) {
        hayEmpleadosEnReparaciones = reporte.reparaciones.some(rep => rep.empleado_id);
    }
    
    // Generar encabezados dinámicamente
    let reparacionesHeaderHTML = '<tr>';
    reparacionesHeaderHTML += '<th>Orden de Trabajo</th>';
    reparacionesHeaderHTML += '<th>Tiempo Reparación</th>';
    if (hayEmpleadosEnReparaciones) {
        reparacionesHeaderHTML += '<th>Empleado Asignado</th>';
    }
    reparacionesHeaderHTML += '<th>Descripción</th>';
    reparacionesHeaderHTML += '</tr>';
    tablaReparacionesHeader.innerHTML = reparacionesHeaderHTML;
    
    tablaReparaciones.innerHTML = '';
    
    if (reporte.reparaciones && reporte.reparaciones.length > 0) {
        reporte.reparaciones.forEach(reparacion => {
            const fila = document.createElement('tr');
            
            let filaHTML = `
                <td><span class="badge bg-warning text-dark">${reparacion.ot_codigo}</span></td>
                <td><strong class="text-warning">${formatearTiempo(reparacion.tiempo_reparacion)}</strong></td>
            `;
            
            if (hayEmpleadosEnReparaciones) {
                if (reparacion.empleado_id && reparacion.empleado_nombre) {
                    filaHTML += `<td><strong>${reparacion.empleado_nombre}</strong><br><small class="text-muted">Ficha: ${reparacion.empleado_ficha}</small></td>`;
                } else {
                    filaHTML += '<td><small class="text-muted">Reparación general</small></td>';
                }
            }
            
            filaHTML += `<td>${reparacion.descripcion || '<em class="text-muted">Sin descripción</em>'}</td>`;
            
            fila.innerHTML = filaHTML;
            tablaReparaciones.appendChild(fila);
        });
    } else {
        const colspan = hayEmpleadosEnReparaciones ? '4' : '3';
        tablaReparaciones.innerHTML = `<tr><td colspan="${colspan}" class="text-center">No hay reparaciones registradas</td></tr>`;
    }

    // Renderizar tabla de demoras
    const tablaDemoras = document.getElementById('tabla-demoras');
    tablaDemoras.innerHTML = '';
    
    if (reporte.demoras && reporte.demoras.length > 0) {
        reporte.demoras.forEach(demora => {
            const fila = document.createElement('tr');
            
            fila.innerHTML = `
                <td>${demora.tipo_demora}</td>
                <td>${demora.area}</td>
                <td>${demora.hora_inicio}</td>
                <td>${demora.hora_final}</td>
                <td>${demora.tiempo_transcurrido} min</td>
                <td>${demora.motivo}</td>
            `;
            
            tablaDemoras.appendChild(fila);
        });
    } else {
        tablaDemoras.innerHTML = '<tr><td colspan="6" class="text-center">No hay demoras registradas</td></tr>';
    }
    

    // Actualizar enlace de exportación
    document.getElementById('btnExportarXLSReporte').href = `export_excel.php?id=${reporte.id}`;
    document.getElementById('btnExportarPDFReporte').href = `export_pdf.php?id=${reporte.id}`;

}
            
        function formatearFecha(fechaStr) {
    const fecha = new Date(fechaStr);
    fecha.setDate(fecha.getDate() + 1); // Sumar un día
    return fecha.toLocaleDateString('es-MX');
}

            // Formato de tiempo: convertir minutos a formato hora
            function formatearTiempo(minutos) {
                minutos = parseInt(minutos) || 0;
                
                if (minutos === 0) return '0';
                
                // Convertir minutos a horas decimales
                const horasDecimal = minutos / 60;
                return horasDecimal.toFixed(1);
            }
        });
    </script>
</body>
</html>