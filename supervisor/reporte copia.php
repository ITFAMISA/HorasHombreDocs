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
$todasOTs = $otsSQL;
foreach ($otsManuales as $ot) {
    $todasOTs[] = $ot['codigo'];
}
sort($todasOTs);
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
                            <i class="fas fa-users me-2"></i> Personal a Cargo
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-12">
                                    <button type="button" id="btnAgregarOperador" class="btn btn-success">
                                        <i class="fas fa-user-plus me-1"></i> Agregar Operador
                                    </button>
                                </div>
                            </div>
<div class="table-container">
                                <table id="tablaCuadrilla" class="table table-striped table-hover">
                                    <thead id="cuadrilla-header">
                                        <tr class='rowcuadrilla'>
                                            <th style="width: 10%">Ficha</th>
                                            <th style="width: 30%">Nombre</th>
                                            <th style="width: 10%">Cat</th>
                                            <th style="width: 5%">Acción</th>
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
        // Obtener todos los selects de tiempo
        const selectsTiempo = document.querySelectorAll('.tiempo-select');
        
        // Añadir eventos a cada select
        selectsTiempo.forEach(select => {
            // Ajustar tamaño inicial
            ajustarAnchoSelect(select);
            
            // Añadir evento para cuando cambie la selección
            select.addEventListener('change', function() {
                ajustarAnchoSelect(this);
                // Mantener la llamada original a calcularTotales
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
    let tiemposManuales = <?php 
        $tiemposManuales = [];
        foreach ($otsManuales as $ot) {
            if ($ot['es_tiempo_muerto']) {
                $tiemposManuales[] = $ot['codigo'];
            }
        }
        echo json_encode($tiemposManuales); 
    ?>;
    const tiemposOptions = generarOpcionesTiempo();
    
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
    
    // Event Listeners
    supervisorSelect.addEventListener('change', cargarCuadrilla);
    btnAgregarOperador.addEventListener('click', mostrarModalOperador);
    btnAgregarOT.addEventListener('click', mostrarModalOT);
    empleadoBuscar.addEventListener('input', filtrarEmpleados);
    btnGuardarOperador.addEventListener('click', agregarOperador);
    btnGuardarOTs.addEventListener('click', agregarMultiplesOTs);
    btnAgregarDemora.addEventListener('click', agregarFilaDemora);
    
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
        fetch('../admin/get_empleados.php?tipo=operador')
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
                        agregarFilaOperador(miembro.empleado_id, miembro.ficha, miembro.nombre_completo, miembro.puesto.charAt(0));
                    });
                    
                    // Inicializar los selects después de cargar la cuadrilla
                    inicializarSelectsTiempo();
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
            const coincideBusqueda = filtro === '' || ot.toLowerCase().includes(filtro.toLowerCase());
            // Excluir las ya agregadas
            const noEstaAgregada = !otsAgregadas.some(otAgregada => otAgregada.codigo === ot);
            
            return coincideBusqueda && noEstaAgregada;
        });
        
        if (otsFiltradas.length === 0) {
            listaOTs.innerHTML = '<div class="alert alert-info">No hay OTs disponibles</div>';
            return;
        }
        
        otsFiltradas.forEach(ot => {
            const esTiempoMuerto = tiemposManuales.includes(ot);
            const otItem = document.createElement('div');
            otItem.className = 'card mb-2';
            otItem.innerHTML = `
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-1">
                            <input class="form-check-input ot-checkbox" type="checkbox" value="${ot}" id="ot_${ot}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-check-label" for="ot_${ot}">
                                <strong>${ot}</strong>
                                ${esTiempoMuerto ? '<span class="badge bg-warning text-dark ms-1">Tiempo Muerto</span>' : ''}
                            </label>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">%</span>
                                <input type="number" class="form-control porcentaje-individual" 
                                       min="0" max="100" value="0" data-ot="${ot}">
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
            
            // Verificar que no esté ya agregada
            if (!otsAgregadas.some(ot => ot.codigo === codigo)) {
                otsParaAgregar.push({
                    codigo,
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
        
        const empleadosFiltrados = empleados.filter(e => {
            // Excluir los que ya están agregados
            if (operadoresAgregados.includes(e.id)) {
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
            option.textContent = `${e.ficha} - ${e.nombre_completo}`;
            empleadoSelect.appendChild(option);
        });
    }
    
    function agregarOperador() {
        const empleadoId = empleadoSelect.value;
        if (!empleadoId) return;
        
        const empleado = empleados.find(e => e.id == empleadoId);
        const categoria = categoriaSelect.value;
        
        agregarFilaOperador(empleadoId, empleado.ficha, empleado.nombre_completo, categoria);
        modalOperador.hide();
    }
    
    function agregarFilaOperador(empleadoId, ficha, nombre, categoria) {
        // Evitar duplicados
        if (operadoresAgregados.includes(empleadoId)) return;
        
        operadoresAgregados.push(empleadoId);
        
        const fila = document.createElement('tr');
        fila.dataset.empleadoId = empleadoId;
        
        // Celdas de información del empleado
        fila.innerHTML = `
            <td>${ficha}<input type="hidden" name="empleado_id[]" value="${empleadoId}"></td>
            <td>${nombre}</td>
            <td>${categoria}</td>
            <td>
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
        operadoresAgregados = operadoresAgregados.filter(id => id != empleadoId);
        
        // Eliminar la fila de la tabla
        fila.remove();
        
        // Recalcular totales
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
            
            html += `
                <div class="col-md-4 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>
                                    <span class="badge ${badgeClass}">${index + 1}</span>
                                    ${ot.codigo}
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
            cuadrillaHeader.querySelector('tr').innerHTML = `
                <th style="width: 10%">Ficha</th>
                <th style="width: 30%">Nombre</th>
                <th style="width: 10%">Cat</th>
                <th style="width: 5%">Acción</th>
            `;
            
            Array.from(cuerpoCuadrilla.querySelectorAll('tr')).forEach(fila => {
                fila.innerHTML = `
                    <td>${fila.cells[0].innerHTML}</td>
                    <td>${fila.cells[1].innerHTML}</td>
                    <td>${fila.cells[2].innerHTML}</td>
                    <td>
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
        
        // Crear filas de encabezado
        const headerRow1 = document.createElement('tr');
        const headerRow2 = document.createElement('tr');
        
        // Celdas básicas en primera fila
        headerRow1.innerHTML = `
            <th style="width: 10%">Ficha</th>
            <th style="width: 30%">Nombre</th>
            <th style="width: 10%">Cat</th>
        `;
        
        // Agregar columnas para cada OT (TO/TE)
        otsAgregadas.forEach((ot, index) => {
            const thOT = document.createElement('th');
            thOT.setAttribute('colspan', '2');
            thOT.innerHTML = ot.codigo;
            if (ot.esTiempoMuerto) {
                thOT.innerHTML += '<span class="badge bg-danger ms-1">Tiempo Muerto</span>';
            }
            headerRow1.appendChild(thOT);
        });
        
        // Agregar celda de acción
        const thAccion = document.createElement('th');
        thAccion.style.width = '5%';
        thAccion.textContent = 'Acción';
        headerRow1.appendChild(thAccion);
        
        // Segunda fila (TO/TE)
        headerRow2.innerHTML = '<th colspan="3"></th>';
        
        // Agregar subencabezados TO/TE
        otsAgregadas.forEach(() => {
            const thTO = document.createElement('th');
            thTO.textContent = 'T.O.';
            headerRow2.appendChild(thTO);
            
            const thTE = document.createElement('th');
            thTE.textContent = 'T.E.';
            headerRow2.appendChild(thTE);
        });
        
        // Agregar celda vacía al final de la segunda fila
        const thEmpty = document.createElement('th');
        headerRow2.appendChild(thEmpty);
        
        // Agregar filas al encabezado
        cuadrillaHeader.appendChild(headerRow1);
        cuadrillaHeader.appendChild(headerRow2);
        
        // Actualizar todas las filas existentes
        Array.from(cuerpoCuadrilla.querySelectorAll('tr')).forEach(fila => {
            actualizarFilaOperador(fila);
        });
    }
    
    function actualizarFilaOperador(fila) {
        const empleadoId = fila.dataset.empleadoId;
        
        // Guardar las celdas básicas (ficha, nombre, categoría)
        const fichaCell = fila.cells[0].innerHTML;
        const nombreCell = fila.cells[1].innerHTML;
        const catCell = fila.cells[2].innerHTML;
        
        // Guardar valores actuales de los selectores antes de eliminarlos
        const valoresActuales = {};
        Array.from(fila.querySelectorAll('select[data-ot-codigo]')).forEach(select => {
            const otCodigo = select.dataset.otCodigo;
            const tipo = select.classList.contains('select-tiempo-to') ? 'to' : 'te';
            if (!valoresActuales[otCodigo]) valoresActuales[otCodigo] = {};
            valoresActuales[otCodigo][tipo] = select.value;
        });
        
        // Eliminar todas las celdas de tiempo (mantener solo las 3 primeras columnas)
        while (fila.cells.length > 4) {
            fila.deleteCell(3);
        }
        
        // Restaurar celdas básicas
        fila.cells[0].innerHTML = fichaCell;
        fila.cells[1].innerHTML = nombreCell;
        fila.cells[2].innerHTML = catCell;
        
        // Agregar celdas para cada OT
        otsAgregadas.forEach((ot, index) => {
            // Tiempo ordinario
            const tdTO = document.createElement('td');
            const selectTO = crearSelectTiempo(`to_${index}_${empleadoId}`);
            selectTO.name = `to[${empleadoId}][${ot.codigo}]`;
            selectTO.dataset.otCodigo = ot.codigo;
            selectTO.dataset.empleadoId = empleadoId;
            selectTO.classList.add('select-tiempo-to');
            
            // Restaurar valor previo si existe
            if (valoresActuales[ot.codigo] && valoresActuales[ot.codigo]['to']) {
                selectTO.value = valoresActuales[ot.codigo]['to'];
            }
            
            tdTO.appendChild(selectTO);
            fila.insertBefore(tdTO, fila.cells[fila.cells.length - 1]);
            
            // Tiempo extra
            const tdTE = document.createElement('td');
            const selectTE = crearSelectTiempo(`te_${index}_${empleadoId}`);
            selectTE.name = `te[${empleadoId}][${ot.codigo}]`;
            selectTE.dataset.otCodigo = ot.codigo;
            selectTE.dataset.empleadoId = empleadoId;
            selectTE.classList.add('select-tiempo-te');
            
            // Restaurar valor previo si existe
            if (valoresActuales[ot.codigo] && valoresActuales[ot.codigo]['te']) {
                selectTE.value = valoresActuales[ot.codigo]['te'];
            }
            
            tdTE.appendChild(selectTE);
            fila.insertBefore(tdTE, fila.cells[fila.cells.length - 1]);
            
            // Añadir eventos a los select
            selectTO.addEventListener('change', calcularTotales);
            selectTE.addEventListener('change', calcularTotales);
        });
        
        // Recrear el botón eliminar
        const tdAccion = fila.cells[fila.cells.length - 1];
        tdAccion.innerHTML = '<button type="button" class="btn btn-sm btn-danger btn-eliminar-operador"><i class="fas fa-trash"></i></button>';
        
        // Volver a agregar el evento
        tdAccion.querySelector('.btn-eliminar-operador').addEventListener('click', function() {
            eliminarOperador(empleadoId, fila);
        });
        
        // Inicializar los selects de tiempo para esta fila
        inicializarSelectsTiempo();
    }
    
    function crearSelectTiempo(id) {
        const select = document.createElement('select');
        select.id = id;
        select.className = 'form-select form-select-sm tiempo-select';
        select.innerHTML = tiemposOptions;
        return select;
    }
    
function generarOpcionesTiempo() {
    let options = '<option value="0">0</option>';
    
    // Minutos
    const minutos = [5, 10, 15, 20, 30, 40];
    minutos.forEach(min => {
        options += `<option value="${min}">${min} min</option>`;
    });
    
// Horas desde 1 hr en incrementos de 30 minutos
for (let i = 60; i <= 480; i += 30) {
    const horas = Math.floor(i / 60);
    const mins = i % 60;

    if (mins === 0) {
        options += `<option value="${i}">${horas} hr</option>`;
    } else {
        options += `<option value="${i}">${horas}:${mins} hr</option>`;
    }

    // Insertar opciones especiales después de 6:00 hr (360 minutos)
    if (i === 360) {
        options += `<option value="370">6:10 hr</option>`;
        options += `<option value="375">6:15 hr</option>`;
    }

    // Insertar opción especial de 6:40 hr (400 minutos) después de 6:30 hr (390 minutos)
    if (i === 390) {
        options += `<option value="400">6:40 hr</option>`;
        options += `<option value="410">6:50 hr</option>`; // Nueva opción agregada
    }
}
    
    return options;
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
        
        // Sumar todos los tiempos ordinarios y extras para esta OT
        document.querySelectorAll(`select[data-ot-codigo="${otCodigo}"]`).forEach(select => {
            totalMinutos += parseInt(select.value || 0);
        });
        
        return totalMinutos;
    }
    
    function calcularTotales() {
        // Actualizar tabla resumen con los nuevos totales
        actualizarTablaResumen();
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
    
    // Inicializar los selects de tiempo después de cargar todo el DOM
    setTimeout(inicializarSelectsTiempo, 500);
});
</script>
</body>
</html>