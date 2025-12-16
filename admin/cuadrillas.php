<?php
// admin/cuadrillas.php
require_once '../includes/functions.php';

// Obtener cuadrillas
$resultadoCuadrillas = obtenerCuadrillas();
$cuadrillas = $resultadoCuadrillas['status'] ? $resultadoCuadrillas['data'] : [];

// Obtener supervisores para el formulario
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];

// Obtener operadores para el formulario
$resultadoOperadores = obtenerEmpleados('', 'operador');
$operadores = $resultadoOperadores['status'] ? $resultadoOperadores['data'] : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cuadrillas - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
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
                    <h1><i class="fas fa-user-friends me-2"></i> Gestión de Cuadrillas</h1>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'Operación realizada con éxito'; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'Ha ocurrido un error'; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-plus-circle me-2"></i> Nueva Cuadrilla
                    </div>
                    <div class="card-body">
                        <form id="formCuadrilla" method="post" action="guardar_cuadrilla.php">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nombre_cuadrilla" class="form-label">Nombre de la Cuadrilla</label>
                                    <input type="text" id="nombre_cuadrilla" name="nombre" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="supervisor_id" class="form-label">Supervisor</label>
                                    <select id="supervisor_id" name="supervisor_id" class="form-select" required>
                                        <option value="">Seleccionar supervisor...</option>
                                        <?php foreach ($supervisores as $supervisor): ?>
                                        <option value="<?php echo $supervisor['id']; ?>"><?php echo htmlspecialchars($supervisor['nombre_completo']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="miembros" class="form-label">Operadores</label>
                                <select id="miembros" name="miembros[]" class="form-select" multiple>
                                    <?php foreach ($operadores as $operador): ?>
                                    <option value="<?php echo $operador['id']; ?>"><?php echo $operador['ficha'] . ' - ' . htmlspecialchars($operador['nombre_completo']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Puede seleccionar múltiples operadores para esta cuadrilla.</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Guardar Cuadrilla
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-list me-2"></i> Cuadrillas Existentes
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Supervisor</th>
                                        <th>Operadores</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($cuadrillas)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No hay cuadrillas registradas</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($cuadrillas as $cuadrilla): ?>
                                        <tr>
                                            <td><?php echo $cuadrilla['id']; ?></td>
                                            <td><?php echo htmlspecialchars($cuadrilla['nombre']); ?></td>
                                            <td><?php echo htmlspecialchars($cuadrilla['supervisor_nombre']); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-info ver-miembros" data-id="<?php echo $cuadrilla['id']; ?>">
                                                    Ver Miembros
                                                </button>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary editar-cuadrilla" data-id="<?php echo $cuadrilla['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para mostrar miembros de cuadrilla -->
    <div class="modal fade" id="modalMiembros" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Miembros de la Cuadrilla</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center py-3" id="cargando">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="mt-2">Cargando miembros...</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Ficha</th>
                                    <th>Nombre</th>
                                    <th>Puesto</th>
                                </tr>
                            </thead>
                            <tbody id="listaMiembros">
                                <!-- Se llenará con JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar cuadrilla -->
    <div class="modal fade" id="modalEditarCuadrilla" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Editar Cuadrilla</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditarCuadrilla" method="post" action="guardar_cuadrilla.php">
                    <div class="modal-body">
                        <input type="hidden" id="editar_cuadrilla_id" name="id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="editar_nombre_cuadrilla" class="form-label">Nombre de la Cuadrilla</label>
                                <input type="text" id="editar_nombre_cuadrilla" name="nombre" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="editar_supervisor_id" class="form-label">Supervisor</label>
                                <select id="editar_supervisor_id" name="supervisor_id" class="form-select" required>
                                    <option value="">Seleccionar supervisor...</option>
                                    <?php foreach ($supervisores as $supervisor): ?>
                                    <option value="<?php echo $supervisor['id']; ?>"><?php echo htmlspecialchars($supervisor['nombre_completo']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editar_miembros" class="form-label">Operadores</label>
                            <select id="editar_miembros" name="miembros[]" class="form-select" multiple>
                                <?php foreach ($operadores as $operador): ?>
                                <option value="<?php echo $operador['id']; ?>"><?php echo $operador['ficha'] . ' - ' . htmlspecialchars($operador['nombre_completo']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Puede seleccionar múltiples operadores para esta cuadrilla.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar Select2
            $('#miembros').select2({
                theme: 'bootstrap-5',
                placeholder: 'Seleccionar operadores',
                allowClear: true
            });
            
            $('#editar_miembros').select2({
                theme: 'bootstrap-5',
                placeholder: 'Seleccionar operadores',
                allowClear: true,
                dropdownParent: $('#modalEditarCuadrilla')
            });
            
            // Ver miembros de cuadrilla
            $('.ver-miembros').click(function() {
                const cuadrillaId = $(this).data('id');
                const modal = $('#modalMiembros');
                const listaMiembros = $('#listaMiembros');
                const cargando = $('#cargando');
                
                // Mostrar modal y estado de carga
                modal.modal('show');
                listaMiembros.empty();
                cargando.show();
                
                // Cargar miembros mediante AJAX
                $.ajax({
                    url: 'get_miembros_cuadrilla.php',
                    type: 'GET',
                    data: { cuadrilla_id: cuadrillaId },
                    dataType: 'json',
                    success: function(response) {
                        cargando.hide();
                        
                        if (response.status && response.data.length > 0) {
                            response.data.forEach(function(miembro) {
                                listaMiembros.append(`
                                    <tr>
                                        <td>${miembro.ficha}</td>
                                        <td>${miembro.nombre_completo}</td>
                                        <td>${miembro.puesto}</td>
                                    </tr>
                                `);
                            });
                        } else {
                            listaMiembros.append(`
                                <tr>
                                    <td colspan="3" class="text-center">No hay miembros en esta cuadrilla</td>
                                </tr>
                            `);
                        }
                    },
                    error: function() {
                        cargando.hide();
                        listaMiembros.append(`
                            <tr>
                                <td colspan="3" class="text-center text-danger">Error al cargar miembros</td>
                            </tr>
                        `);
                    }
                });
            });
            
            // Editar cuadrilla
            $('.editar-cuadrilla').click(function() {
                const cuadrillaId = $(this).data('id');
                const modal = $('#modalEditarCuadrilla');
                
                // Cargar datos de la cuadrilla mediante AJAX
                $.ajax({
                    url: 'get_cuadrilla.php',
                    type: 'GET',
                    data: { cuadrilla_id: cuadrillaId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status) {
                            const cuadrilla = response.data.cuadrilla;
                            const miembros = response.data.miembros;
                            
                            // Llenar formulario
                            $('#editar_cuadrilla_id').val(cuadrilla.id);
                            $('#editar_nombre_cuadrilla').val(cuadrilla.nombre);
                            $('#editar_supervisor_id').val(cuadrilla.supervisor_id);
                            
                            // Seleccionar miembros
                            const miembrosIds = miembros.map(m => m.empleado_id);
                            $('#editar_miembros').val(miembrosIds).trigger('change');
                            
                            // Mostrar modal
                            modal.modal('show');
                        } else {
                            alert('Error al cargar datos de la cuadrilla');
                        }
                    },
                    error: function() {
                        alert('Error de conexión al cargar la cuadrilla');
                    }
                });
            });
        });
    </script>
</body>
</html>