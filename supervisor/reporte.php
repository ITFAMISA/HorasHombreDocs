<?php
// supervisor/reporte.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Obtener supervisores para el select
$resultSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultSupervisores['status'] ? $resultSupervisores['data'] : [];

// Obtener OTs desde SQL Server y las manuales
$resultOtsSQL = obtenerOTsDesdeSQL();
$otsSQL = $resultOtsSQL['status'] ? $resultOtsSQL['data'] : [];

$resultOtsManuales = obtenerOTsManuales();
$otsManuales = $resultOtsManuales['status'] ? $resultOtsManuales['data'] : [];

// Combinar todas las OTs
$todasOTs = [];
foreach ($otsSQL as $ot) {
    $todasOTs[] = [
        'codigo' => $ot['codigo'],
        'nombre_equipo' => $ot['nombre_equipo'],
        'es_manual' => false
    ];
}
foreach ($otsManuales as $ot) {
    $todasOTs[] = [
        'codigo' => $ot['codigo'],
        'nombre_equipo' => $ot['descripcion'] ?? '',
        'es_manual' => true
    ];
}

// Ordenar por código
usort($todasOTs, function($a, $b) {
    return strcmp($a['codigo'], $b['codigo']);
});
// Definir las áreas disponibles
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Diario de Producción - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        /* Estilos para supervisores */
        .supervisor-row {
            border-left: 3px solid #dc3545 !important;
        }
        
        .supervisor-row:hover {
            background-color: #fff5f5 !important;
        }
        
        /* Estilos para el select de empleados */
        #empleadoSelect option[style*="color: #dc3545"] {
            background-color: #fff5f5;
            font-weight: bold;
        }
        
        /* Mejora visual para el icono de supervisor */
        .supervisor-icon {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="container-fluid fade-in">
        <div class="row mb-4">
            <div class="col-12">
                <div class="page-header">
                    <h1><i class="fas fa-clipboard-list me-2"></i> Reporte Diario de Producción</h1>
                </div>
            </div>
        </div>

        <!-- Formulario principal -->
        <form id="reporteForm" method="post" action="guardar_reporte.php">
            <!-- Sección de encabezado -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-info-circle me-2"></i> Información General
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="supervisor" class="form-label">Supervisor</label>
                                    <select id="supervisor" name="supervisor_id" class="form-select" required>
                                        <option value="">Seleccionar supervisor...</option>
                                        <?php foreach ($supervisores as $supervisor): ?>
                                        <option value="<?php echo $supervisor['id']; ?>"><?php echo $supervisor['nombre_completo']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                               <div class="col-md-3 mb-3">
                                    <label for="area" class="form-label">Área</label>
                                    <select id="area" name="area" class="form-select" required>
                                        <option value="">Seleccionar área...</option>
                                        <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area; ?>"><?php echo $area; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label for="asistencia" class="form-label">Asistencia</label>
                                    <input type="number" id="asistencia" name="asistencia" class="form-control" min="0" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="fecha" class="form-label">Fecha</label>
                                    <input type="date" id="fecha" name="fecha" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sección de personal a cargo (cuadrilla) -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-users me-2"></i> Personal a Cargo
                                    <span class="badge bg-info ms-2" id="contador-empleados" style="font-size: 0.7em;">0 empleados</span>
                                </div>
                                <div class="d-flex gap-2" id="contadores-resumen">
                                    <div class="badge bg-primary px-2 py-1" id="total-tiempo-general" style="font-size: 0.8em;">
                                        <i class="fas fa-clock me-1"></i>0h 0m
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-12">
                                    <button type="button" id="btnAgregarOperador" class="btn btn-success">
                                        <i class="fas fa-user-plus me-1"></i> Agregar Operador
                                    </button>
                                </div>
                            </div>
<div class="table-container" style="max-height: 400px; overflow-y: auto;">
                                <table id="tablaCuadrilla" class="table table-striped table-hover">
                                    <thead id="cuadrilla-header" style="position: sticky; top: 0; z-index: 15; background-color: white;">
                                        <tr class='rowcuadrilla'>
                                            <th style="width: 80px; min-width: 80px; position: sticky; left: 0px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">Ficha</th>
                                            <th style="width: 200px; min-width: 200px; position: sticky; left: 80px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">Nombre</th>
                                            <th style="width: 60px; min-width: 60px; position: sticky; left: 280px; background-color: white; z-index: 15; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 white;">Cat</th>
                                            <!-- Las columnas de OT se insertan dinámicamente aquí -->
                                            <th style="width: 80px; min-width: 80px; position: sticky; right: 0px; background-color: white; z-index: 15; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 white;">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="cuerpoCuadrilla">
                                        <!-- Se llenará con JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sección de OTs y porcentajes -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-tasks me-2"></i> Órdenes de Trabajo
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h5>Seleccionar OTs para este reporte</h5>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" id="btnAgregarOT" class="btn btn-success">
                                        <i class="fas fa-plus-circle me-1"></i> Agregar OT
                                    </button>
                                </div>
                            </div>
                            <div id="contenedorOTs">
                                <!-- Se llenará con JavaScript -->
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Agregue OTs usando el botón "Agregar OT" para comenzar a registrar tiempos.
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>TOTAL DE HRS EN CADA O.T.</th>
                                                </tr>
                                                <tr>
                                                    <th>ESTATUS DEL PROYECTO (% DE AVANCE)</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tablaResumen">
                                                <!-- Se llenará con JavaScript -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Sección de tiempo de reparación -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">¿Alguna OT llevó reparación?</h6>
                                        <button type="button" id="btnReparaciones" class="btn btn-warning btn-sm">
                                            <i class="fas fa-wrench me-1"></i> Registrar Reparación
                                        </button>
                                    </div>
                                    <div id="reparacionesRegistradas" class="mt-3">
                                        <!-- Se mostrará la lista de reparaciones registradas -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sección de actividades realizadas -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-clipboard-check me-2"></i> Actividades Realizadas
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <textarea id="actividades" name="actividades" class="form-control" rows="4"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sección de demoras -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-clock me-2"></i> Demoras
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-12">
                                    <button type="button" id="btnAgregarDemora" class="btn btn-warning">
                                        <i class="fas fa-plus-circle me-1"></i> Agregar Demora
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table id="tablaDemoras" class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width: 20%">Tipo de Demora</th>
                                            <th style="width: 20%">Área</th>
                                            <th style="width: 15%">Inicio</th>
                                            <th style="width: 15%">Final</th>
                                            <th style="width: 10%">T. Trans</th>
                                            <th style="width: 15%">Motivo</th>
                                            <th style="width: 5%">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="cuerpoDemoras">
                                        <!-- Se llenará con JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botones del formulario -->
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <button type="submit" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-save me-1"></i> Guardar Reporte
                    </button>
                    <button type="reset" class="btn btn-secondary btn-lg">
                        <i class="fas fa-undo me-1"></i> Limpiar
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Modal para agregar operador temporal -->
    <div class="modal fade" id="modalOperador" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Agregar Operador</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="empleadoBuscar" class="form-label">Buscar Empleado</label>
                        <input type="text" id="empleadoBuscar" class="form-control" placeholder="Ingrese ficha o nombre">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Seleccionar Empleado</label>
                        <select id="empleadoSelect" class="form-select">
                            <option value="">Cargando empleados...</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="categoriaSelect" class="form-label">Categoría</label>
                        <select id="categoriaSelect" class="form-select">
                            <option value="P">P</option>
                            <option value="A">A</option>
                            <option value="S">S</option>
                            <option value="AG">AG</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="btnGuardarOperador" class="btn btn-primary">Agregar</button>
                </div>
            </div>
        </div>
    </div>

<!-- Modal para agregar múltiples OTs -->
<div class="modal fade" id="modalOT" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Agregar Órdenes de Trabajo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Buscador -->
                <div class="mb-3">
                    <label for="otBuscar" class="form-label">Buscar OT</label>
                    <input type="text" id="otBuscar" class="form-control" placeholder="Buscar por código...">
                </div>
                
                <!-- Seleccionar todas -->
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAllOTs">
                        <label class="form-check-label" for="selectAllOTs">
                            <strong>Seleccionar todas las OTs visibles</strong>
                        </label>
                    </div>
                </div>
                
                <!-- Lista de OTs -->
                <div id="listaOTs" style="max-height: 400px; overflow-y: auto;">
                    <!-- Se generará dinámicamente -->
                </div>
                
                <!-- Porcentaje global -->
                <div class="mt-3">
                    <label for="porcentajeGlobal" class="form-label">Aplicar porcentaje a todas las seleccionadas</label>
                    <div class="input-group">
                        <input type="number" id="porcentajeGlobal" class="form-control" min="0" max="100" value="0">
                        <span class="input-group-text">%</span>
                        <button type="button" id="btnAplicarPorcentaje" class="btn btn-outline-secondary">Aplicar</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnGuardarOTs" class="btn btn-primary">Agregar Seleccionadas</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para agregar tiempo de reparación -->
<div class="modal fade" id="modalReparacion" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="fas fa-wrench me-2"></i>
                    Registrar Tiempo de Reparación
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="otReparacionSelect" class="form-label">Seleccionar OT</label>
                            <select id="otReparacionSelect" class="form-select">
                                <option value="">Seleccionar OT...</option>
                            </select>
                            <div class="form-text">Solo se muestran las OTs agregadas al reporte</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="tiempoReparacion" class="form-label">Tiempo de Reparación</label>
                            <div id="tiempoReparacion"></div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="empleadoReparacionSelect" class="form-label">Empleado que realizó la reparación <span class="text-danger">*</span></label>
                            <select id="empleadoReparacionSelect" class="form-select" required>
                                <option value="">Seleccionar empleado...</option>
                            </select>
                            <div class="form-text">Solo se muestran empleados de la cuadrilla actual. <strong>La selección es obligatoria.</strong></div>
                        </div>
                    
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="descripcionReparacion" class="form-label">Descripción (Opcional)</label>
                    <textarea id="descripcionReparacion" class="form-control" rows="3" placeholder="Describe brevemente la reparación realizada..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnGuardarReparacion" class="btn btn-warning">
                    <i class="fas fa-save me-1"></i> Guardar Reparación
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Función para ajustar el ancho de un select basado en el texto seleccionado
    function ajustarAnchoSelect(select) {
        // Crear un elemento temporal para medir el texto
        const tempSpan = document.createElement('span');
        tempSpan.style.visibility = 'hidden';
        tempSpan.style.position = 'absolute';
        tempSpan.style.whiteSpace = 'nowrap';
        tempSpan.style.font = window.getComputedStyle(select).font;
        
        // Obtener el texto completo de la opción seleccionada
        const selectedOption = select.options[select.selectedIndex];
        tempSpan.textContent = selectedOption.textContent;
        
        // Añadir al DOM para medir
        document.body.appendChild(tempSpan);
        
        // Calcular el ancho necesario con un margen más amplio
        // El +60 da espacio suficiente para el texto completo y el ícono de flecha
        const width = tempSpan.offsetWidth + 60;
        
        // Establecer un ancho mínimo para asegurar que elementos cortos también se vean bien
        const minWidth = 90; // Ancho mínimo en píxeles
        
        // Aplicar el mayor entre el ancho calculado y el mínimo
        select.style.width = Math.max(width, minWidth) + 'px';
        
        // Eliminar el elemento temporal
        document.body.removeChild(tempSpan);
    }

    // Función para inicializar todos los selects de tiempo
    function inicializarSelectsTiempo() {
    // Obtener todos los contenedores de tiempo
    const contenedoresTiempo = document.querySelectorAll('[data-tiempo-container]');
    
    // Añadir eventos a cada contenedor
    contenedoresTiempo.forEach(container => {
        // Obtener los selects dentro del contenedor
        const selectHoras = container.querySelector('.tiempo-horas');
        const selectMinutos = container.querySelector('.tiempo-minutos');
        
        if (selectHoras) {
            ajustarAnchoSelect(selectHoras);
        }
        if (selectMinutos) {
            ajustarAnchoSelect(selectMinutos);
        }
        
        // Mantener la llamada original a calcularTotales
        container.addEventListener('change', function() {
            calcularTotales();
        });
    });
}
    // Variables globales
    let empleados = [];
    let operadoresAgregados = [];
    let otsAgregadas = [];
    let otsDisponibles = <?php echo json_encode($todasOTs); ?>;
    let otsSeleccionadas = [];
    let reparacionesAgregadas = [];
    let tiemposManuales = <?php 
        $tiemposManuales = [];
        foreach ($otsManuales as $ot) {
            if ($ot['es_tiempo_muerto']) {
                $tiemposManuales[] = $ot['codigo'];
            }
        }
        echo json_encode($tiemposManuales); 
    ?>;
    
    // Elementos DOM
    const supervisorSelect = document.getElementById('supervisor');
    const cuerpoCuadrilla = document.getElementById('cuerpoCuadrilla');
    const cuadrillaHeader = document.getElementById('cuadrilla-header');
    const contenedorOTs = document.getElementById('contenedorOTs');
    const tablaResumen = document.getElementById('tablaResumen');
    const btnAgregarOperador = document.getElementById('btnAgregarOperador');
    const btnAgregarOT = document.getElementById('btnAgregarOT');
    const modalOperador = new bootstrap.Modal(document.getElementById('modalOperador'));
    const modalOT = new bootstrap.Modal(document.getElementById('modalOT'));
    const empleadoBuscar = document.getElementById('empleadoBuscar');
    const empleadoSelect = document.getElementById('empleadoSelect');
    const categoriaSelect = document.getElementById('categoriaSelect');
    const btnGuardarOperador = document.getElementById('btnGuardarOperador');
    const btnGuardarOTs = document.getElementById('btnGuardarOTs');
    const btnAgregarDemora = document.getElementById('btnAgregarDemora');
    const cuerpoDemoras = document.getElementById('cuerpoDemoras');
    const btnReparaciones = document.getElementById('btnReparaciones');
    const modalReparacion = new bootstrap.Modal(document.getElementById('modalReparacion'));
    const btnGuardarReparacion = document.getElementById('btnGuardarReparacion');
    const reparacionesRegistradas = document.getElementById('reparacionesRegistradas');
    
    // Event Listeners
    supervisorSelect.addEventListener('change', cargarCuadrilla);
    btnAgregarOperador.addEventListener('click', mostrarModalOperador);
    btnAgregarOT.addEventListener('click', mostrarModalOT);
    empleadoBuscar.addEventListener('input', filtrarEmpleados);
    btnGuardarOperador.addEventListener('click', agregarOperador);
    btnGuardarOTs.addEventListener('click', agregarMultiplesOTs);
    btnAgregarDemora.addEventListener('click', agregarFilaDemora);
    btnReparaciones.addEventListener('click', mostrarModalReparacion);
    btnGuardarReparacion.addEventListener('click', agregarReparacion);
    
    // Eventos para el nuevo modal múltiple
    document.getElementById('otBuscar').addEventListener('input', function() {
        generarListaOTs(this.value);
    });
    
    document.getElementById('selectAllOTs').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.ot-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
            checkbox.dispatchEvent(new Event('change'));
        });
    });
    
    document.getElementById('btnAplicarPorcentaje').addEventListener('click', function() {
        const porcentaje = document.getElementById('porcentajeGlobal').value;
        document.querySelectorAll('.ot-checkbox:checked').forEach(checkbox => {
            const input = document.querySelector(`[data-ot="${checkbox.value}"]`);
            input.value = porcentaje;
            input.dispatchEvent(new Event('change'));
        });
    });
    
    // Inicialización
    cargarEmpleados();
    
    // Funciones
    function cargarEmpleados() {
        fetch('../admin/get_empleados.php')
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    empleados = data.data;
                    actualizarSelectEmpleados();
                }
            })
            .catch(error => console.error('Error:', error));
    }
    
    function cargarCuadrilla() {
        const supervisorId = supervisorSelect.value;
        if (!supervisorId) {
            cuerpoCuadrilla.innerHTML = '';
            return;
        }
        
        fetch(`../admin/get_cuadrilla.php?supervisor_id=${supervisorId}`)
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    operadoresAgregados = [];
                    cuerpoCuadrilla.innerHTML = '';
                    
                    data.data.forEach(miembro => {
                        agregarFilaOperador(miembro.empleado_id, miembro.ficha, miembro.nombre_completo, miembro.puesto.charAt(0), miembro.puesto, miembro.tipo);
                    });
                    
                    // Inicializar los selects después de cargar la cuadrilla
                    inicializarSelectsTiempo();
                    
                    // Actualizar la lista de empleados disponibles para excluir al supervisor actual
                    actualizarSelectEmpleados();
                }
            })
            .catch(error => console.error('Error:', error));
    }
    
    function mostrarModalOperador() {
        empleadoBuscar.value = '';
        actualizarSelectEmpleados();
        categoriaSelect.value = 'P';
        modalOperador.show();
    }
    
    function mostrarModalOT() {
        otsSeleccionadas = [];
        document.getElementById('otBuscar').value = '';
        document.getElementById('porcentajeGlobal').value = '0';
        document.getElementById('selectAllOTs').checked = false;
        
        generarListaOTs();
        modalOT.show();
    }
    
    function generarListaOTs(filtro = '') {
        const listaOTs = document.getElementById('listaOTs');
        listaOTs.innerHTML = '';
        
        const otsFiltradas = otsDisponibles.filter(ot => {
            // Filtrar por búsqueda
            const coincideBusqueda = filtro === '' || 
                ot.codigo.toLowerCase().includes(filtro.toLowerCase()) ||
                (ot.nombre_equipo && ot.nombre_equipo.toLowerCase().includes(filtro.toLowerCase()));
            // Excluir las ya agregadas
            const noEstaAgregada = !otsAgregadas.some(otAgregada => otAgregada.codigo === ot.codigo);
            
            return coincideBusqueda && noEstaAgregada;
        });
        
        if (otsFiltradas.length === 0) {
            listaOTs.innerHTML = '<div class="alert alert-info">No hay OTs disponibles</div>';
            return;
        }
        
        otsFiltradas.forEach(ot => {
            const esTiempoMuerto = tiemposManuales.includes(ot.codigo);
            const nombreEquipo = ot.nombre_equipo ? `<br><small class="text-muted">${ot.nombre_equipo}</small>` : '';
            const otItem = document.createElement('div');
            otItem.className = 'card mb-2';
            otItem.innerHTML = `
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-1">
                            <input class="form-check-input ot-checkbox" type="checkbox" value="${ot.codigo}" id="ot_${ot.codigo}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-check-label" for="ot_${ot.codigo}">
                                <strong>${ot.codigo}</strong>
                                ${nombreEquipo}
                                ${esTiempoMuerto ? '<span class="badge bg-warning text-dark ms-1">Tiempo Muerto</span>' : ''}
                            </label>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">%</span>
                                <input type="number" class="form-control porcentaje-individual" 
                                       min="0" max="100" value="0" data-ot="${ot.codigo}">
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            listaOTs.appendChild(otItem);
        });
        
        // Agregar eventos a los checkboxes
        document.querySelectorAll('.ot-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    otsSeleccionadas.push({
                        codigo: this.value,
                        porcentaje: document.querySelector(`[data-ot="${this.value}"]`).value || 0
                    });
                } else {
                    otsSeleccionadas = otsSeleccionadas.filter(ot => ot.codigo !== this.value);
                }
                
                // Actualizar el checkbox "Seleccionar todas"
                actualizarSelectAll();
            });
        });
        
        // Eventos para los inputs de porcentaje
        document.querySelectorAll('.porcentaje-individual').forEach(input => {
            input.addEventListener('change', function() {
                const otCodigo = this.dataset.ot;
                const otSeleccionada = otsSeleccionadas.find(ot => ot.codigo === otCodigo);
                if (otSeleccionada) {
                    otSeleccionada.porcentaje = this.value;
                }
            });
        });
    }
    
    function actualizarSelectAll() {
        const checkboxes = document.querySelectorAll('.ot-checkbox');
        const selectAllCheckbox = document.getElementById('selectAllOTs');
        const checkedBoxes = document.querySelectorAll('.ot-checkbox:checked');
        
        if (checkedBoxes.length === 0) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = false;
        } else if (checkedBoxes.length === checkboxes.length) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = true;
        } else {
            selectAllCheckbox.indeterminate = true;
        }
    }
    
    function agregarMultiplesOTs() {
        const otsParaAgregar = [];
        
        // Recopilar todas las OTs seleccionadas con sus porcentajes actuales
        document.querySelectorAll('.ot-checkbox:checked').forEach(checkbox => {
            const codigo = checkbox.value;
            const porcentaje = document.querySelector(`[data-ot="${codigo}"]`).value || 0;
            const esTiempoMuerto = tiemposManuales.includes(codigo);
            
            // Buscar la OT completa en la lista disponible para obtener el nombre del equipo
            const otCompleta = otsDisponibles.find(ot => ot.codigo === codigo);
            const nombreEquipo = otCompleta ? otCompleta.nombre_equipo : '';
            
            // Verificar que no esté ya agregada
            if (!otsAgregadas.some(ot => ot.codigo === codigo)) {
                otsParaAgregar.push({
                    codigo,
                    nombre_equipo: nombreEquipo,
                    porcentaje,
                    esTiempoMuerto,
                    orden: otsAgregadas.length + otsParaAgregar.length
                });
            }
        });
        
        if (otsParaAgregar.length === 0) {
            alert('Seleccione al menos una OT');
            return;
        }
        
        // Agregar todas las OTs seleccionadas
        otsParaAgregar.forEach(ot => {
            otsAgregadas.push(ot);
        });
        
        // Actualizar la interfaz
        actualizarInterfazOTs();
        actualizarCabecerasCuadrilla();
        
        modalOT.hide();
    }
    
    function filtrarEmpleados() {
        const filtro = empleadoBuscar.value.toLowerCase();
        actualizarSelectEmpleados(filtro);
    }
    
    function actualizarSelectEmpleados(filtro = '') {
        empleadoSelect.innerHTML = '';
        
        // Obtener ID del supervisor actual
        const supervisorActualId = supervisorSelect.value;
        
        const empleadosFiltrados = empleados.filter(e => {
            // Excluir los que ya están agregados
            if (operadoresAgregados.find(op => op.empleado_id == e.id)) {
                return false;
            }
            
            // Excluir al supervisor actual para evitar que se agregue a sí mismo
            if (supervisorActualId && e.id == supervisorActualId) {
                return false;
            }
            
            // Aplicar filtro si existe
            if (filtro) {
                return e.nombre_completo.toLowerCase().includes(filtro) || 
                       e.ficha.toString().includes(filtro);
            }
            
            return true;
        });
        
        if (empleadosFiltrados.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'No hay empleados disponibles';
            empleadoSelect.appendChild(option);
            return;
        }
        
        empleadosFiltrados.forEach(e => {
            const option = document.createElement('option');
            option.value = e.id;
            
            // Determinar si es supervisor basado en el puesto o tipo
            const esSupervisor = (e.puesto && e.puesto.toLowerCase().includes('supervisor')) || 
                                (e.tipo && e.tipo === 'supervisor');
            
            if (esSupervisor) {
                option.textContent = `👤 ${e.ficha} - ${e.nombre_completo} [SUPERVISOR]`;
                option.style.fontWeight = 'bold';
                option.style.color = '#dc3545'; // Color rojo para destacar
            } else {
                option.textContent = `${e.ficha} - ${e.nombre_completo}`;
            }
            
            empleadoSelect.appendChild(option);
        });
    }
    
    function agregarOperador() {
        const empleadoId = empleadoSelect.value;
        if (!empleadoId) return;
        
        const empleado = empleados.find(e => e.id == empleadoId);
        const categoria = categoriaSelect.value;
        
        agregarFilaOperador(empleadoId, empleado.ficha, empleado.nombre_completo, categoria, empleado.puesto, empleado.tipo);
        modalOperador.hide();
    }
    
    function agregarFilaOperador(empleadoId, ficha, nombre, categoria, puesto = '', tipo = '') {
        // Evitar duplicados
        if (operadoresAgregados.find(op => op.empleado_id == empleadoId)) return;
        
        // Determinar si es supervisor
        const esSupervisor = (puesto && puesto.toLowerCase().includes('supervisor')) || 
                            (tipo && tipo === 'supervisor');
        
        operadoresAgregados.push({
            empleado_id: empleadoId,
            ficha: ficha,
            nombre_completo: nombre,
            categoria: categoria,
            es_supervisor: esSupervisor
        });
        
        // Definir anchos consistentes
        const fichaWidth = '80px';
        const nombreWidth = '200px'; 
        const catWidth = '60px';
        const accionWidth = '80px';
        
        const fila = document.createElement('tr');
        fila.dataset.empleadoId = empleadoId;
        
        // Si es supervisor, agregar clase especial para styling
        if (esSupervisor) {
            fila.classList.add('supervisor-row');
        }
        
        // Preparar el nombre con indicador visual si es supervisor
        const nombreDisplay = esSupervisor ? `👤 ${nombre} <small class="text-danger fw-bold">[SUP]</small>` : nombre;
        
        // Celdas de información del empleado con posicionamiento fijo y anchos exactos
        fila.innerHTML = `
            <td style="width: ${fichaWidth}; min-width: ${fichaWidth}; position: sticky; left: 0px; background-color: ${esSupervisor ? '#fff5f5' : 'white'}; z-index: 10; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 ${esSupervisor ? '#fff5f5' : 'white'};">${ficha}<input type="hidden" name="empleado_id[]" value="${empleadoId}"></td>
            <td style="width: ${nombreWidth}; min-width: ${nombreWidth}; position: sticky; left: 80px; background-color: ${esSupervisor ? '#fff5f5' : 'white'}; z-index: 10; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 ${esSupervisor ? '#fff5f5' : 'white'};">${nombreDisplay}</td>
            <td style="width: ${catWidth}; min-width: ${catWidth}; position: sticky; left: 280px; background-color: ${esSupervisor ? '#fff5f5' : 'white'}; z-index: 10; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 ${esSupervisor ? '#fff5f5' : 'white'};">${categoria}</td>
            <td style="width: ${accionWidth}; min-width: ${accionWidth}; position: sticky; right: 0px; background-color: ${esSupervisor ? '#fff5f5' : 'white'}; z-index: 10; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 ${esSupervisor ? '#fff5f5' : 'white'};">
                <button type="button" class="btn btn-sm btn-danger btn-eliminar-operador">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        
        // Agregar evento al botón eliminar
        fila.querySelector('.btn-eliminar-operador').addEventListener('click', function() {
            eliminarOperador(empleadoId, fila);
        });
        
        // Agregar celdas para OTs existentes
        actualizarFilaOperador(fila);
        
        cuerpoCuadrilla.appendChild(fila);
        
        // Actualizar los cálculos
        calcularTotales();
    }
    
    function eliminarOperador(empleadoId, fila) {
        // Eliminar del array de operadores agregados
        operadoresAgregados = operadoresAgregados.filter(op => op.empleado_id != empleadoId);
        
        // Eliminar la fila de la tabla
        fila.remove();
        
        // Recalcular totales (incluyendo fila de totales)
        calcularTotales();
    }
    
    function actualizarInterfazOTs() {
        // Limpiar contenedor
        contenedorOTs.innerHTML = '';
        
        // Si no hay OTs, mostrar mensaje
        if (otsAgregadas.length === 0) {
            contenedorOTs.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Agregue OTs usando el botón "Agregar OT" para comenzar a registrar tiempos.
                </div>
            `;
            return;
        }
        
        // Crear fila para OTs
        let html = '<div class="row">';
        
        otsAgregadas.forEach((ot, index) => {
            const badgeClass = ot.esTiempoMuerto ? 'bg-warning text-dark' : 'bg-primary';
            const tiempoMuertoText = ot.esTiempoMuerto ? '<span class="badge bg-danger ms-1">Tiempo Muerto</span>' : '';
            const nombreEquipo = ot.nombre_equipo ? `<br><small class="text-muted">${ot.nombre_equipo}</small>` : '';
            
            html += `
                <div class="col-md-4 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>
                                    <span class="badge ${badgeClass}">${index + 1}</span>
                                    ${ot.codigo}
                                    ${nombreEquipo}
                                    ${tiempoMuertoText}
                                </span>
                                <button type="button" class="btn btn-sm btn-danger btn-eliminar-ot" data-index="${index}">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label">Porcentaje de Avance</label>
                                <div class="input-group">
                                    <input type="number" name="ot_porcentaje[]" class="form-control porcentaje-ot" 
                                            value="${ot.porcentaje}" min="0" max="100" data-index="${index}">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <input type="hidden" name="ot_codigo[]" value="${ot.codigo}">
                            <input type="hidden" name="ot_orden[]" value="${index}">
                            <input type="hidden" name="ot_tiempo_muerto[]" value="${ot.esTiempoMuerto ? 1 : 0}">
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        contenedorOTs.innerHTML = html;
        
        // Agregar eventos a los botones de eliminar
        document.querySelectorAll('.btn-eliminar-ot').forEach(btn => {
            btn.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                eliminarOT(index);
            });
        });
        
        // Agregar eventos a los inputs de porcentaje
        document.querySelectorAll('.porcentaje-ot').forEach(input => {
            input.addEventListener('change', function() {
                const index = parseInt(this.dataset.index);
                otsAgregadas[index].porcentaje = this.value;
                actualizarTablaResumen();
            });
        });
        
        // Actualizar tabla resumen
        actualizarTablaResumen();
    }
    
    function eliminarOT(index) {
        // Eliminar OT del array
        otsAgregadas.splice(index, 1);
        
        // Actualizar órdenes
        otsAgregadas.forEach((ot, i) => {
            ot.orden = i;
        });
        
        // Actualizar UI
        actualizarInterfazOTs();
        actualizarCabecerasCuadrilla();
        
        // Si no quedan OTs, reiniciar la tabla
        if (otsAgregadas.length === 0) {
            const fichaWidth = '80px';
            const nombreWidth = '200px'; 
            const catWidth = '60px';
            const accionWidth = '80px';
            
            cuadrillaHeader.querySelector('tr').innerHTML = `
                <th style="width: ${fichaWidth}; min-width: ${fichaWidth}; position: sticky; left: 0px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">Ficha</th>
                <th style="width: ${nombreWidth}; min-width: ${nombreWidth}; position: sticky; left: 80px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">Nombre</th>
                <th style="width: ${catWidth}; min-width: ${catWidth}; position: sticky; left: 280px; background-color: white; z-index: 15; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 white;">Cat</th>
                <th style="width: ${accionWidth}; min-width: ${accionWidth}; position: sticky; right: 0px; background-color: white; z-index: 15; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 white;">Acción</th>
            `;
            
            Array.from(cuerpoCuadrilla.querySelectorAll('tr')).forEach(fila => {
                const fichaContent = fila.cells[0].innerHTML;
                const nombreContent = fila.cells[1].innerHTML;
                const catContent = fila.cells[2].innerHTML;
                
                fila.innerHTML = `
                    <td style="width: ${fichaWidth}; min-width: ${fichaWidth}; position: sticky; left: 0px; background-color: white; z-index: 10; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">${fichaContent}</td>
                    <td style="width: ${nombreWidth}; min-width: ${nombreWidth}; position: sticky; left: 80px; background-color: white; z-index: 10; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">${nombreContent}</td>
                    <td style="width: ${catWidth}; min-width: ${catWidth}; position: sticky; left: 280px; background-color: white; z-index: 10; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 white;">${catContent}</td>
                    <td style="width: ${accionWidth}; min-width: ${accionWidth}; position: sticky; right: 0px; background-color: white; z-index: 10; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 white;">
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-operador">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                
                // Restaurar evento al botón eliminar
                fila.querySelector('.btn-eliminar-operador').addEventListener('click', function() {
                    const empleadoId = fila.dataset.empleadoId;
                    eliminarOperador(empleadoId, fila);
                });
            });
            
            tablaResumen.innerHTML = '';
        }
    }
    
    function actualizarCabecerasCuadrilla() {
        // Vaciar completamente el encabezado
        cuadrillaHeader.innerHTML = '';
        
        // Definir anchos fijos para las columnas sticky
        const fichaWidth = '80px';
        const nombreWidth = '200px'; 
        const catWidth = '60px';
        const accionWidth = '80px';
        const stickyWidth = '340px'; // 80 + 200 + 60 = 340px total para las 3 columnas fijas
        
        // Crear filas de encabezado
        const headerRow1 = document.createElement('tr');
        const headerRow2 = document.createElement('tr');
        
        // Celdas básicas en primera fila con anchos fijos y z-index más alto
        headerRow1.innerHTML = `
            <th style="width: ${fichaWidth}; min-width: ${fichaWidth}; position: sticky; left: 0px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">Ficha</th>
            <th style="width: ${nombreWidth}; min-width: ${nombreWidth}; position: sticky; left: 80px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;">Nombre</th>
            <th style="width: ${catWidth}; min-width: ${catWidth}; position: sticky; left: 280px; background-color: white; z-index: 15; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 white;">Cat</th>
        `;
        
        // Agregar columnas para cada OT (TO/TE) - estas NO son sticky
        otsAgregadas.forEach((ot, index) => {
            const thOT = document.createElement('th');
            thOT.id = `header-ot-${index}`; // Agregar ID para poder encontrarlo
            thOT.setAttribute('colspan', '2');
            thOT.style.cssText = 'background-color: #f8f9fa; border: 1px solid #dee2e6; min-width: 120px; position: relative;';
            
            // Construir el HTML con el badge de tiempo
            let innerHTML = `
                <div class="d-flex flex-column align-items-center" style="line-height: 1.2;">
                    <div style="font-weight: bold;">${ot.codigo}</div>
                    ${ot.nombre_equipo ? `<small class="text-muted">${ot.nombre_equipo}</small>` : ''}
                    <div class="badge badge-total-ot bg-secondary mt-1" style="font-size: 0.7em;">0m</div>
                    ${ot.esTiempoMuerto ? '<span class="badge bg-danger ms-1">Tiempo Muerto</span>' : ''}
                </div>
            `;
            
            thOT.innerHTML = innerHTML;
            headerRow1.appendChild(thOT);
        });
        
        // Agregar celda de acción (también sticky)
        const thAccion = document.createElement('th');
        thAccion.style.cssText = `width: ${accionWidth}; min-width: ${accionWidth}; position: sticky; right: 0px; background-color: white; z-index: 15; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 white;`;
        thAccion.textContent = 'Acción';
        headerRow1.appendChild(thAccion);
        
        // Segunda fila (TO/TE) 
        headerRow2.innerHTML = `
            <th style="position: sticky; left: 0px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;"></th>
            <th style="position: sticky; left: 80px; background-color: white; z-index: 15; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;"></th>
            <th style="position: sticky; left: 280px; background-color: white; z-index: 15; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 white;"></th>
        `;
        
        // Agregar subencabezados TO/TE (no sticky)
        otsAgregadas.forEach(() => {
            const thTO = document.createElement('th');
            thTO.textContent = 'T.O.';
            thTO.style.cssText = 'background-color: #f8f9fa; border: 1px solid #dee2e6; min-width: 60px;';
            headerRow2.appendChild(thTO);
            
            const thTE = document.createElement('th');
            thTE.textContent = 'T.E.';
            thTE.style.cssText = 'background-color: #f8f9fa; border: 1px solid #dee2e6; min-width: 60px;';
            headerRow2.appendChild(thTE);
        });
        
        // Agregar celda vacía al final de la segunda fila (sticky)
        const thEmpty = document.createElement('th');
        thEmpty.style.cssText = `position: sticky; right: 0px; background-color: white; z-index: 15; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 white;`;
        headerRow2.appendChild(thEmpty);
        
        // Agregar filas al encabezado
        cuadrillaHeader.appendChild(headerRow1);
        cuadrillaHeader.appendChild(headerRow2);
        
        // Actualizar todas las filas existentes
        Array.from(cuerpoCuadrilla.querySelectorAll('tr')).forEach(fila => {
            if (fila.id !== 'fila-totales-ots') { // No actualizar la fila de totales
                actualizarFilaOperador(fila);
            }
        });
        
        // Recalcular totales 
        calcularTotales();
    }
    
    function actualizarFilaOperador(fila) {
    const empleadoId = fila.dataset.empleadoId;
    
    // Definir los mismos anchos que en el header
    const fichaWidth = '80px';
    const nombreWidth = '200px'; 
    const catWidth = '60px';
    const accionWidth = '80px';
    
    // Guardar las celdas básicas (ficha, nombre, categoría)
    const fichaCell = fila.cells[0].innerHTML;
    const nombreCell = fila.cells[1].innerHTML;
    const catCell = fila.cells[2].innerHTML;
    
    // Guardar valores actuales CORRECTAMENTE
    const valoresActuales = {};
    Array.from(fila.querySelectorAll('.tiempo-total-minutos')).forEach(hiddenInput => {
        const container = hiddenInput.parentElement;
        const otCodigo = container.dataset.otCodigo;
        const tipo = container.classList.contains('select-tiempo-to') ? 'to' : 'te';
        if (!valoresActuales[otCodigo]) valoresActuales[otCodigo] = {};
        valoresActuales[otCodigo][tipo] = parseInt(hiddenInput.value || 0);
    });
    
    // Eliminar todas las celdas de tiempo (mantener solo las 3 primeras columnas)
    while (fila.cells.length > 4) {
        fila.deleteCell(3);
    }
    
    // Restaurar celdas básicas con posicionamiento fijo y anchos exactos
    fila.cells[0].innerHTML = fichaCell;
    fila.cells[0].style.cssText = `width: ${fichaWidth}; min-width: ${fichaWidth}; position: sticky; left: 0px; background-color: white; z-index: 10; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white;`;
    
    // Extraer el nombre desde el array de operadores para evitar problemas con el DOM
    const empleado = operadoresAgregados.find(op => op.empleado_id == fila.dataset.empleadoId);
    const nombreTexto = empleado ? empleado.nombre_completo : 'Empleado desconocido';
    fila.cells[1].innerHTML = `
        <div style="line-height: 1.2;">
            <div style="font-weight: 500;">${nombreTexto}</div>
            <div class="badge bg-secondary mt-1" id="total-badge-${empleadoId}" style="font-size: 0.7em;">0h 0m</div>
        </div>
    `;
    fila.cells[1].style.cssText = `width: ${nombreWidth}; min-width: ${nombreWidth}; position: sticky; left: 80px; background-color: white; z-index: 10; border-right: 1px solid #dee2e6; box-shadow: 1px 0 0 0 white; vertical-align: middle;`;
    
    fila.cells[2].innerHTML = catCell;
    fila.cells[2].style.cssText = `width: ${catWidth}; min-width: ${catWidth}; position: sticky; left: 280px; background-color: white; z-index: 10; border-right: 2px solid #6c757d; box-shadow: 2px 0 0 0 white;`;
    
    // Agregar celdas para cada OT (NO sticky)
    otsAgregadas.forEach((ot, index) => {
        // Tiempo ordinario
        const tdTO = document.createElement('td');
        tdTO.style.cssText = 'min-width: 60px; border: 1px solid #dee2e6;';
        
        const containerTO = crearSelectTiempo(`to_${index}_${empleadoId}`);
        containerTO.name = `to[${empleadoId}][${ot.codigo}]`;
        containerTO.dataset.otCodigo = ot.codigo;
        containerTO.dataset.empleadoId = empleadoId;
        containerTO.classList.add('select-tiempo-to');
        
        // Restaurar valor previo si existe
        if (valoresActuales[ot.codigo] && valoresActuales[ot.codigo]['to']) {
            containerTO.value = valoresActuales[ot.codigo]['to'];
        }
        
        tdTO.appendChild(containerTO);
        fila.insertBefore(tdTO, fila.cells[fila.cells.length - 1]);
        
        // Tiempo extra
        const tdTE = document.createElement('td');
        tdTE.style.cssText = 'min-width: 60px; border: 1px solid #dee2e6;';
        
        const containerTE = crearSelectTiempo(`te_${index}_${empleadoId}`);
        containerTE.name = `te[${empleadoId}][${ot.codigo}]`;
        containerTE.dataset.otCodigo = ot.codigo;
        containerTE.dataset.empleadoId = empleadoId;
        containerTE.classList.add('select-tiempo-te');
        
        // Restaurar valor previo si existe
        if (valoresActuales[ot.codigo] && valoresActuales[ot.codigo]['te']) {
            containerTE.value = valoresActuales[ot.codigo]['te'];
        }
        
        tdTE.appendChild(containerTE);
        fila.insertBefore(tdTE, fila.cells[fila.cells.length - 1]);
        
        // Añadir eventos a los contenedores
        containerTO.addEventListener('change', calcularTotales);
        containerTE.addEventListener('change', calcularTotales);
    });
    
    // Recrear el botón eliminar con sticky a la derecha
    const tdAccion = fila.cells[fila.cells.length - 1];
    tdAccion.style.cssText = `width: ${accionWidth}; min-width: ${accionWidth}; position: sticky; right: 0px; background-color: white; z-index: 10; border-left: 2px solid #6c757d; box-shadow: -2px 0 0 0 white;`;
    tdAccion.innerHTML = '<button type="button" class="btn btn-sm btn-danger btn-eliminar-operador"><i class="fas fa-trash"></i></button>';
    
    // Volver a agregar el evento
    tdAccion.querySelector('.btn-eliminar-operador').addEventListener('click', function() {
        eliminarOperador(empleadoId, fila);
    });
    
    // Inicializar los selects de tiempo para esta fila
    inicializarSelectsTiempo();
}

    
 function crearSelectTiempo(id) {
    const container = document.createElement('div');
    container.className = 'd-flex gap-1';
    container.dataset.tiempoContainer = id;
    
    // Select para horas
    const selectHoras = document.createElement('select');
    selectHoras.className = 'form-select form-select-sm tiempo-horas';
    selectHoras.innerHTML = '<option value="0">0</option>';
    for (let i = 1; i <= 9; i++) {
        selectHoras.innerHTML += `<option value="${i}">${i}h</option>`;
    }
    
    // Select para minutos
    const selectMinutos = document.createElement('select');
    selectMinutos.className = 'form-select form-select-sm tiempo-minutos';
    selectMinutos.innerHTML = '<option value="0">0</option>';
    for (let i = 1; i <= 59; i++) {
        selectMinutos.innerHTML += `<option value="${i}">${i}m</option>`;
    }
    
    // Input oculto para almacenar el total en minutos
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.className = 'tiempo-total-minutos';
    
    container.appendChild(selectHoras);
    container.appendChild(selectMinutos);
    container.appendChild(hiddenInput);
    
    // Función para calcular minutos totales
    function calcularMinutosTotales() {
        const horas = parseInt(selectHoras.value || 0);
        const minutos = parseInt(selectMinutos.value || 0);
        const totalMinutos = (horas * 60) + minutos;
        
        // Actualizar el input oculto
        hiddenInput.value = totalMinutos;
        
        // Simular el evento change del container
        const evento = new Event('change');
        container.value = totalMinutos;
        container.dispatchEvent(evento);
        
        return totalMinutos;
    }
    
    // Agregar eventos
    selectHoras.addEventListener('change', function() {
        ajustarAnchoSelect(this);
        calcularMinutosTotales();
    });
    
    selectMinutos.addEventListener('change', function() {
        ajustarAnchoSelect(this);
        calcularMinutosTotales();
    });
    
    // Ajustar tamaño inicial
    setTimeout(() => {
        ajustarAnchoSelect(selectHoras);
        ajustarAnchoSelect(selectMinutos);
    }, 100);
    
    // Propiedades para mantener compatibilidad
    Object.defineProperty(container, 'value', {
        get: function() {
            return parseInt(hiddenInput.value || 0);
        },
        set: function(totalMinutos) {
            const horas = Math.floor(totalMinutos / 60);
            const mins = totalMinutos % 60;
            selectHoras.value = horas;
            selectMinutos.value = mins;
            hiddenInput.value = totalMinutos;
            // Ajustar tamaños después de establecer valores
            ajustarAnchoSelect(selectHoras);
            ajustarAnchoSelect(selectMinutos);
        }
    });
    
    // Propiedades name para formulario
    Object.defineProperty(container, 'name', {
        get: function() {
            return hiddenInput.name;
        },
        set: function(name) {
            hiddenInput.name = name;
            // También establecer nombres únicos para debug si es necesario
            selectHoras.dataset.name = name + '_horas';
            selectMinutos.dataset.name = name + '_minutos';
        }
    });
    
    // Propiedades dataset
    Object.defineProperty(container, 'dataset', {
        get: function() {
            return hiddenInput.dataset;
        }
    });
    
    // Inicializar con valor 0
    calcularMinutosTotales();
    
    return container;
}
    
    function actualizarTablaResumen() {
        if (otsAgregadas.length === 0) {
            tablaResumen.innerHTML = '';
            return;
        }
        
        // Crear filas para los totales
        let htmlTotales = '<tr><td>TOTAL DE HRS EN CADA O.T.</td>';
        let htmlPorcentajes = '<tr><td>ESTATUS DEL PROYECTO (% DE AVANCE)</td>';
        
        // Calcular totales para cada OT
        otsAgregadas.forEach((ot, index) => {
            const totalMinutos = calcularTotalMinutosOT(ot.codigo);
            const totalHoras = (totalMinutos / 60).toFixed(1);
            
            htmlTotales += `<td id="total-horas-ot${index}">${totalHoras}</td>`;
            htmlPorcentajes += `<td id="estatus-ot${index}">${ot.porcentaje}%</td>`;
        });
        
        htmlTotales += '</tr>';
        htmlPorcentajes += '</tr>';
        
        tablaResumen.innerHTML = htmlTotales + htmlPorcentajes;
    }
    
  function calcularTotalMinutosOT(otCodigo) {
    let totalMinutos = 0;
    
    // Estrategia más confiable: recorrer filas y buscar por posición de OT
    const indexOT = otsAgregadas.findIndex(ot => ot.codigo === otCodigo);
    if (indexOT === -1) return 0;
    
    // Recorrer todas las filas de empleados
    const filas = document.querySelectorAll('#cuerpoCuadrilla tr:not(#fila-totales-ots)');
    filas.forEach(fila => {
        // Para cada fila, buscar las celdas de esta OT específica
        // Las OTs empiezan después de las 3 columnas fijas (Ficha, Nombre, Cat)
        // Cada OT tiene 2 columnas (TO, TE), entonces:
        const indiceCeldaTO = 3 + (indexOT * 2); // T.O.
        const indiceCeldaTE = 3 + (indexOT * 2) + 1; // T.E.
        
        // Obtener las celdas
        const celdaTO = fila.cells[indiceCeldaTO];
        const celdaTE = fila.cells[indiceCeldaTE];
        
        if (celdaTO && celdaTE) {
            // Buscar el input oculto en cada celda
            const inputTO = celdaTO.querySelector('.tiempo-total-minutos');
            const inputTE = celdaTE.querySelector('.tiempo-total-minutos');
            
            if (inputTO) totalMinutos += parseInt(inputTO.value || 0);
            if (inputTE) totalMinutos += parseInt(inputTE.value || 0);
        }
    });
    
    // Sumar tiempo de reparaciones para esta OT
    reparacionesAgregadas.forEach(reparacion => {
        if (reparacion.otCodigo === otCodigo) {
            totalMinutos += reparacion.tiempoMinutos;
        }
    });
    
    return totalMinutos;
}

    function calcularTiempoReparacionEmpleado(empleadoId) {
        let totalMinutos = 0;
        
        // Recorrer todas las reparaciones registradas
        reparacionesAgregadas.forEach(reparacion => {
            // Si esta reparación fue hecha por este empleado, sumar el tiempo
            if (reparacion.empleado && parseInt(reparacion.empleado.empleado_id) === parseInt(empleadoId)) {
                totalMinutos += reparacion.tiempoMinutos;
            }
        });
        
        return totalMinutos;
    }
    
    function calcularTotales() {
        // Actualizar tabla resumen con los nuevos totales
        actualizarTablaResumen();
        
        // Actualizar totales por empleado en tiempo real
        actualizarTotalesPorEmpleado();
        
        // Actualizar totales en headers de OT
        actualizarTotalesEnHeaders();
        
        // Actualizar contadores del header
        actualizarContadoresHeader();
    }
    
    function actualizarContadoresHeader() {
        // Actualizar contador de empleados
        const contadorEmpleados = document.getElementById('contador-empleados');
        if (contadorEmpleados) {
            const numEmpleados = operadoresAgregados.length;
            contadorEmpleados.textContent = `${numEmpleados} empleado${numEmpleados !== 1 ? 's' : ''}`;
            contadorEmpleados.className = `badge ms-2`;
            contadorEmpleados.classList.add(numEmpleados > 0 ? 'bg-success' : 'bg-secondary');
            contadorEmpleados.style.fontSize = '0.7em';
        }
        
        // Calcular tiempo total general
        let totalGeneralMinutos = 0;
        document.querySelectorAll('.tiempo-total-minutos').forEach(hiddenInput => {
            totalGeneralMinutos += parseInt(hiddenInput.value || 0);
        });
        
        // Actualizar badge de tiempo total
        const totalTiempoGeneral = document.getElementById('total-tiempo-general');
        if (totalTiempoGeneral) {
            const horas = Math.floor(totalGeneralMinutos / 60);
            const minutos = totalGeneralMinutos % 60;
            
            let textoTotal = '';
            if (horas > 0) textoTotal += `${horas}h `;
            if (minutos > 0 || horas === 0) textoTotal += `${minutos}m`;
            
            totalTiempoGeneral.innerHTML = `<i class="fas fa-clock me-1"></i>${textoTotal.trim()}`;
            totalTiempoGeneral.className = 'badge px-2 py-1';
            totalTiempoGeneral.classList.add(totalGeneralMinutos > 0 ? 'bg-success' : 'bg-secondary');
            totalTiempoGeneral.style.fontSize = '0.8em';
        }
    }
    
    function actualizarTotalesPorEmpleado() {
        // Recorrer todas las filas de empleados para calcular sus totales
        const filas = document.querySelectorAll('#cuerpoCuadrilla tr:not(#fila-totales-ots)');
        
        filas.forEach(fila => {
            const empleadoId = fila.dataset.empleadoId;
            if (!empleadoId) return;
            
            let totalMinutos = 0;
            
            // Sumar tiempo productivo (TO + TE)
            fila.querySelectorAll('.tiempo-total-minutos').forEach(hiddenInput => {
                totalMinutos += parseInt(hiddenInput.value || 0);
            });
            
            // Sumar tiempo de reparaciones para este empleado
            totalMinutos += calcularTiempoReparacionEmpleado(empleadoId);
            
            // Convertir a horas y minutos
            const horas = Math.floor(totalMinutos / 60);
            const minutos = totalMinutos % 60;
            
            // Actualizar el badge visual
            const badge = document.getElementById(`total-badge-${empleadoId}`);
            if (badge) {
                let textoTotal = '';
                if (horas > 0) textoTotal += `${horas}h `;
                if (minutos > 0 || horas === 0) textoTotal += `${minutos}m`;
                
                badge.textContent = textoTotal.trim();
                
                // Cambiar color según la cantidad de tiempo total (productivo + reparaciones)
                badge.className = 'badge mt-1';
                if (totalMinutos === 0) {
                    badge.classList.add('bg-secondary');
                } else if (totalMinutos < 240) { // < 4 horas
                    badge.classList.add('bg-warning', 'text-dark');
                } else if (totalMinutos < 480) { // < 8 horas
                    badge.classList.add('bg-info');
                } else { // >= 8 horas
                    badge.classList.add('bg-success');
                }
                badge.style.fontSize = '0.7em';
            }
        });
    }
    
    function actualizarTotalesEnHeaders() {
        // Actualizar cada total de OT en su header
        otsAgregadas.forEach((ot, index) => {
            const totalMinutos = calcularTotalMinutosOT(ot.codigo);
            const horas = Math.floor(totalMinutos / 60);
            const minutos = totalMinutos % 60;
            
            // Buscar el header de esta OT
            const headerCell = document.getElementById(`header-ot-${index}`);
            if (headerCell) {
                let textoTotal = '';
                if (horas > 0) textoTotal += `${horas}h `;
                if (minutos > 0 || horas === 0) textoTotal += `${minutos}m`;
                
                // Actualizar solo el badge, manteniendo el resto del contenido
                const badge = headerCell.querySelector('.badge-total-ot');
                if (badge) {
                    badge.textContent = textoTotal.trim();
                    badge.className = `badge badge-total-ot ${totalMinutos > 0 ? 'bg-success' : 'bg-secondary'}`;
                    badge.style.cssText = 'font-size: 0.7em; margin-left: 8px;';
                }
            }
        });
    }
    
    
    function agregarFilaDemora() {
        const fila = document.createElement('tr');
        const timestamp = new Date().getTime();
        
        fila.innerHTML = `
            <td>
                <select name="demora_tipo[]" class="form-select form-select-sm" required>
                    <option value="">Seleccionar...</option>
                    <option value="Máquina">Máquina</option>
                    <option value="Herramienta">Herramienta</option>
                    <option value="Material">Material</option>
                    <option value="Dibujo">Dibujo</option>
                    <option value="Servicio">Servicio</option>
                    <option value="Otro">Otro</option>
                </select>
            </td>
            <td>
                <input type="text" name="demora_area[]" class="form-control form-control-sm" required>
            </td>
            <td>
                <input type="time" name="demora_inicio[]" class="form-control form-control-sm" required>
            </td>
            <td>
                <input type="time" name="demora_final[]" class="form-control form-control-sm" required>
            </td>
            <td>
                <input type="number" name="demora_tiempo[]" class="form-control form-control-sm" min="0" required>
            </td>
            <td>
                <input type="text" name="demora_motivo[]" class="form-control form-control-sm" required>
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-danger btn-eliminar-demora">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        
        // Agregar evento al botón eliminar
        fila.querySelector('.btn-eliminar-demora').addEventListener('click', function() {
            fila.remove();
        });
        
        // Eventos para calcular tiempo transcurrido
        const inputInicio = fila.querySelector('[name="demora_inicio[]"]');
        const inputFinal = fila.querySelector('[name="demora_final[]"]');
        const inputTiempo = fila.querySelector('[name="demora_tiempo[]"]');
        
        inputInicio.addEventListener('change', function() {
            calcularTiempoTranscurrido(inputInicio, inputFinal, inputTiempo);
        });
        
        inputFinal.addEventListener('change', function() {
            calcularTiempoTranscurrido(inputInicio, inputFinal, inputTiempo);
        });
        
        cuerpoDemoras.appendChild(fila);
    }
    
    function calcularTiempoTranscurrido(inputInicio, inputFinal, inputTiempo) {
        if (inputInicio.value && inputFinal.value) {
            const inicio = new Date(`2000-01-01T${inputInicio.value}:00`);
            const final = new Date(`2000-01-01T${inputFinal.value}:00`);
            
            // Si es del día siguiente
            let tiempo = (final - inicio) / 1000 / 60;
            if (tiempo < 0) {
                tiempo += 24 * 60; // Añadir 24 horas en minutos
            }
            
            inputTiempo.value = Math.round(tiempo);
        }
    }
    
    // Funciones para manejo de reparaciones
    function mostrarModalReparacion() {
        if (otsAgregadas.length === 0) {
            alert('Debe agregar OTs al reporte antes de registrar reparaciones');
            return;
        }
        
        if (operadoresAgregados.length === 0) {
            alert('Debe agregar empleados a la cuadrilla antes de registrar reparaciones');
            return;
        }
        
        // Limpiar modal
        document.getElementById('otReparacionSelect').innerHTML = '<option value="">Seleccionar OT...</option>';
        document.getElementById('empleadoReparacionSelect').innerHTML = '<option value="">Seleccionar empleado...</option>';
        document.getElementById('descripcionReparacion').value = '';
        
        // Llenar select con todas las OTs agregadas (sin restricción)
        otsAgregadas.forEach(ot => {
            const option = document.createElement('option');
            option.value = ot.codigo;
            const nombreEquipo = ot.nombre_equipo ? ` - ${ot.nombre_equipo}` : '';
            option.textContent = `${ot.codigo}${nombreEquipo}`;
            document.getElementById('otReparacionSelect').appendChild(option);
        });
        
        // Llenar select con empleados de la cuadrilla actual
        cargarEmpleadosReparacion();
        
        // Crear selector de tiempo para reparación
        const containerTiempo = document.getElementById('tiempoReparacion');
        containerTiempo.innerHTML = '';
        const selectorTiempo = crearSelectTiempo('tiempo_reparacion');
        containerTiempo.appendChild(selectorTiempo);
        
        modalReparacion.show();
    }
    
    function cargarEmpleadosReparacion() {
        const empleadoSelect = document.getElementById('empleadoReparacionSelect');
        
        // Solo agregar empleados de la cuadrilla actual (sin opción general)
        operadoresAgregados.forEach(operador => {
            const option = document.createElement('option');
            option.value = operador.empleado_id;
            option.textContent = `${operador.nombre_completo} (Ficha: ${operador.ficha})`;
            empleadoSelect.appendChild(option);
        });
        
        // Si no hay empleados en la cuadrilla, mostrar mensaje y deshabilitar
        if (operadoresAgregados.length === 0) {
            const opcionNoEmpleados = document.createElement('option');
            opcionNoEmpleados.value = '';
            opcionNoEmpleados.textContent = 'No hay empleados en la cuadrilla - Agregue empleados primero';
            opcionNoEmpleados.disabled = true;
            empleadoSelect.appendChild(opcionNoEmpleados);
        }
    }
    
    function agregarReparacion() {
        const otCodigo = document.getElementById('otReparacionSelect').value;
        const empleadoId = document.getElementById('empleadoReparacionSelect').value;
        const descripcion = document.getElementById('descripcionReparacion').value;
        const tiempoContainer = document.getElementById('tiempoReparacion').firstChild;
        
        if (!otCodigo) {
            alert('Seleccione una OT');
            return;
        }
        
        if (!empleadoId) {
            alert('Debe seleccionar un empleado responsable de la reparación');
            return;
        }
        
        const tiempoMinutos = tiempoContainer.value;
        if (tiempoMinutos === 0) {
            alert('Ingrese el tiempo de reparación');
            return;
        }
        
        // Buscar información de la OT
        const ot = otsAgregadas.find(o => o.codigo === otCodigo);
        
        // Buscar información del empleado (siempre debe existir ahora)
        const empleado = operadoresAgregados.find(op => op.empleado_id == empleadoId);
        if (!empleado) {
            alert('Error: No se encontró información del empleado seleccionado');
            return;
        }
        
        const empleadoInfo = {
            empleado_id: empleadoId,
            nombre_completo: empleado.nombre_completo,
            ficha: empleado.ficha
        };
        
        // Agregar a la lista
        reparacionesAgregadas.push({
            otCodigo: otCodigo,
            nombreEquipo: ot.nombre_equipo || '',
            tiempoMinutos: tiempoMinutos,
            descripcion: descripcion,
            empleado: empleadoInfo
        });
        
        // Actualizar interfaz
        actualizarListaReparaciones();
        
        // Recalcular totales para incluir la nueva reparación
        calcularTotales();
        
        modalReparacion.hide();
    }
    
    function actualizarListaReparaciones() {
        if (reparacionesAgregadas.length === 0) {
            reparacionesRegistradas.innerHTML = '';
            return;
        }
        
        let html = '<div class="alert alert-warning">';
        html += '<h6 class="mb-2"><i class="fas fa-wrench me-2"></i>Reparaciones Registradas:</h6>';
        
        // Agrupar por OT para mostrar mejor cuando hay múltiples registros
        const reparacionesPorOT = {};
        reparacionesAgregadas.forEach((rep, index) => {
            if (!reparacionesPorOT[rep.otCodigo]) {
                reparacionesPorOT[rep.otCodigo] = [];
            }
            reparacionesPorOT[rep.otCodigo].push({...rep, index});
        });
        
        Object.keys(reparacionesPorOT).forEach(otCodigo => {
            const reparacionesOT = reparacionesPorOT[otCodigo];
            const totalMinutos = reparacionesOT.reduce((sum, rep) => sum + rep.tiempoMinutos, 0);
            const totalHoras = Math.floor(totalMinutos / 60);
            const totalMins = totalMinutos % 60;
            let tiempoTotalTexto = '';
            if (totalHoras > 0) tiempoTotalTexto += `${totalHoras}h `;
            if (totalMins > 0) tiempoTotalTexto += `${totalMins}m`;
            if (tiempoTotalTexto === '') tiempoTotalTexto = '0m';
            
            const nombreEquipo = reparacionesOT[0].nombreEquipo ? ` - ${reparacionesOT[0].nombreEquipo}` : '';
            
            html += `<div class="border rounded p-2 mb-2">`;
            html += `<div class="d-flex justify-content-between align-items-center mb-1">`;
            html += `<strong>${otCodigo}${nombreEquipo}</strong>`;
            html += `<span class="badge bg-warning text-dark">Total: ${tiempoTotalTexto}</span>`;
            html += `</div>`;
            
            reparacionesOT.forEach((rep) => {
                const horas = Math.floor(rep.tiempoMinutos / 60);
                const minutos = rep.tiempoMinutos % 60;
                let tiempoTexto = '';
                if (horas > 0) tiempoTexto += `${horas}h `;
                if (minutos > 0) tiempoTexto += `${minutos}m`;
                if (tiempoTexto === '') tiempoTexto = '0m';
                
                // Información del empleado asignado (siempre debe existir ahora)
                const empleadoTexto = `<br><small class="text-success ms-2"><i class="fas fa-user me-1"></i>${rep.empleado.nombre_completo} (Ficha: ${rep.empleado.ficha})</small>`;
                
                html += `
                    <div class="d-flex justify-content-between align-items-start ms-3 mt-1">
                        <div class="flex-grow-1">
                            <span class="text-muted">• ${tiempoTexto}</span>
                            ${empleadoTexto}
                            ${rep.descripcion ? `<br><small class="text-muted ms-2"><i class="fas fa-comment me-1"></i>${rep.descripcion}</small>` : ''}
                            <input type="hidden" name="reparacion_ot[]" value="${rep.otCodigo}">
                            <input type="hidden" name="reparacion_tiempo[]" value="${rep.tiempoMinutos}">
                            <input type="hidden" name="reparacion_descripcion[]" value="${rep.descripcion}">
                            <input type="hidden" name="reparacion_empleado_id[]" value="${rep.empleado ? rep.empleado.empleado_id : ''}">
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarReparacion(${rep.index})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            });
            
            html += `</div>`;
        });
        
        html += '</div>';
        reparacionesRegistradas.innerHTML = html;
    }
    
    // Función global para eliminar reparación (necesaria para onclick)
    window.eliminarReparacion = function(index) {
        reparacionesAgregadas.splice(index, 1);
        actualizarListaReparaciones();
        
        // Recalcular totales después de eliminar la reparación
        calcularTotales();
    }
    
    // Inicializar los selects de tiempo después de cargar todo el DOM
    setTimeout(inicializarSelectsTiempo, 500);
});
</script>
</body>
</html>