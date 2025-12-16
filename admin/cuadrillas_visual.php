<?php
// admin/cuadrillas_visual.php - Versión con agrupación visual por supervisor
require_once '../includes/functions.php';
require_once __DIR__ . '/../includes/supervisor_duplicados_functions.php';

// Obtener cuadrillas
$resultadoCuadrillas = obtenerCuadrillas();
$cuadrillas = $resultadoCuadrillas['status'] ? $resultadoCuadrillas['data'] : [];

// Obtener supervisores
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
$supervisores = $resultadoSupervisores['status'] ? $resultadoSupervisores['data'] : [];

// Obtener operadores
$resultadoOperadores = obtenerEmpleados('', 'operador');
$operadores = $resultadoOperadores['status'] ? $resultadoOperadores['data'] : [];

// Obtener mapeo de IDs alternos
$resultadoDuplicados = obtenerSupervisoresDuplicados();
$duplicados = $resultadoDuplicados['status'] ? $resultadoDuplicados['data'] : [];

// Crear mapa de ID alterno -> ID principal
$mapaIDsPrincipales = [];
foreach ($duplicados as $dup) {
    $mapaIDsPrincipales[$dup['id_duplicado']] = [
        'id_principal' => $dup['id_principal'],
        'nombre_principal' => $dup['nombre_principal'],
        'es_principal' => ($dup['id_duplicado'] == $dup['id_principal'])
    ];
}

// Agrupar cuadrillas por supervisor REAL (usando ID principal)
$cuadrillasPorSupervisor = [];
foreach ($cuadrillas as $cuadrilla) {
    $supervisorId = $cuadrilla['supervisor_id'];

    // Determinar el ID principal real
    if (isset($mapaIDsPrincipales[$supervisorId])) {
        $idPrincipalReal = $mapaIDsPrincipales[$supervisorId]['id_principal'];
        $nombreReal = $mapaIDsPrincipales[$supervisorId]['nombre_principal'];
        $esPrincipal = $mapaIDsPrincipales[$supervisorId]['es_principal'];
    } else {
        $idPrincipalReal = $supervisorId;
        $nombreReal = $cuadrilla['supervisor_nombre'];
        $esPrincipal = true;
    }

    if (!isset($cuadrillasPorSupervisor[$idPrincipalReal])) {
        $cuadrillasPorSupervisor[$idPrincipalReal] = [
            'nombre_supervisor' => $nombreReal,
            'cuadrillas' => []
        ];
    }

    $cuadrilla['usa_id_principal'] = $esPrincipal;
    $cuadrilla['id_usado'] = $supervisorId;
    $cuadrillasPorSupervisor[$idPrincipalReal]['cuadrillas'][] = $cuadrilla;
}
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
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/css/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <style>
        /* Diseño tipo cuadros/cards */
        .supervisor-group {
            margin-bottom: 30px;
        }

        .supervisor-header-box {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .supervisor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: white;
            color: #dc3545;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            font-weight: bold;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .supervisor-info {
            flex: 1;
        }

        .supervisor-name {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .supervisor-count {
            background: rgba(255,255,255,0.2);
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Grid de cuadrillas en cuadros */
        .cuadrillas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            padding: 0 10px;
        }

        /* Cuadros de cuadrilla */
        .cuadrilla-box {
            background: white;
            border-radius: 12px;
            padding: 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s;
            overflow: hidden;
            border: 3px solid transparent;
        }

        .cuadrilla-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        /* ID Principal - Borde y header rojo */
        .cuadrilla-box.principal {
            border-color: #dc3545;
        }

        .cuadrilla-box.principal .cuadrilla-box-header {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }

        /* ID Alterno - Borde y header azul */
        .cuadrilla-box.alterno {
            border-color: #17a2b8;
        }

        .cuadrilla-box.alterno .cuadrilla-box-header {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }

        .cuadrilla-box-header {
            padding: 20px;
            color: white;
            position: relative;
        }

        .cuadrilla-type-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.2);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            backdrop-filter: blur(10px);
        }

        .cuadrilla-icon-large {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 12px;
        }

        .cuadrilla-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin: 0;
        }

        .cuadrilla-box-body {
            padding: 20px;
        }

        .cuadrilla-id-info {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cuadrilla-id-info i {
            font-size: 1.2rem;
        }

        .cuadrilla-box.principal .cuadrilla-id-info {
            color: #dc3545;
            background: #fff5f5;
        }

        .cuadrilla-box.alterno .cuadrilla-id-info {
            color: #17a2b8;
            background: #e7f7f9;
        }

        .cuadrilla-id-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            opacity: 0.7;
        }

        .cuadrilla-id-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .cuadrilla-box-footer {
            padding: 15px 20px;
            background: #f8f9fa;
            display: flex;
            gap: 10px;
            justify-content: space-between;
        }

        .btn-action-box {
            flex: 1;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-action-box:hover {
            transform: translateY(-2px);
        }

        /* Empty state */
        .empty-supervisor {
            padding: 60px 20px;
            text-align: center;
            color: #6c757d;
        }

        .empty-supervisor i {
            font-size: 5rem;
            opacity: 0.2;
            margin-bottom: 20px;
        }

        /* Tabs */
        .nav-tabs .nav-link {
            color: #6c757d;
            font-weight: 500;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .cuadrillas-grid {
                grid-template-columns: 1fr;
            }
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
                    <div class="d-flex gap-2">
                        <a href="cuadrillas.php" class="btn btn-outline-secondary">
                            <i class="fas fa-th-list me-1"></i> Vista Clásica
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Volver
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="vista-tab" data-bs-toggle="tab" data-bs-target="#vista" type="button" role="tab">
                    <i class="fas fa-users me-1"></i> Cuadrillas por Supervisor
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="crear-tab" data-bs-toggle="tab" data-bs-target="#crear" type="button" role="tab">
                    <i class="fas fa-plus me-1"></i> Crear Nueva
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="ids-tab" data-bs-toggle="tab" data-bs-target="#ids" type="button" role="tab">
                    <i class="fas fa-link me-1"></i> IDs Alternos
                </button>
            </li>
        </ul>

        <div class="tab-content" id="myTabContent">
            <!-- Tab 1: Vista Agrupada -->
            <div class="tab-pane fade show active" id="vista" role="tabpanel">
                <?php if (empty($cuadrillasPorSupervisor)): ?>
                    <div class="empty-supervisor">
                        <i class="fas fa-users" style="font-size: 4rem; opacity: 0.3;"></i>
                        <h5 class="mt-3">No hay cuadrillas registradas</h5>
                        <p>Comienza creando una nueva cuadrilla</p>
                        <button class="btn btn-primary mt-3" data-bs-toggle="tab" data-bs-target="#crear">
                            <i class="fas fa-plus me-1"></i> Crear Cuadrilla
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($cuadrillasPorSupervisor as $idSupervisor => $grupo): ?>
                        <div class="supervisor-group">
                            <!-- Header del supervisor -->
                            <div class="supervisor-header-box">
                                <div class="supervisor-avatar">
                                    <?php echo strtoupper(substr($grupo['nombre_supervisor'], 0, 1)); ?>
                                </div>
                                <div class="supervisor-info">
                                    <div class="supervisor-name"><?php echo htmlspecialchars($grupo['nombre_supervisor']); ?></div>
                                    <div class="supervisor-count">
                                        <i class="fas fa-layer-group"></i>
                                        <span><?php echo count($grupo['cuadrillas']); ?> cuadrilla<?php echo count($grupo['cuadrillas']) > 1 ? 's' : ''; ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Grid de cuadrillas en cuadros -->
                            <div class="cuadrillas-grid">
                                <?php foreach ($grupo['cuadrillas'] as $cuadrilla): ?>
                                    <div class="cuadrilla-box <?php echo $cuadrilla['usa_id_principal'] ? 'principal' : 'alterno'; ?>">
                                        <!-- Header del cuadro -->
                                        <div class="cuadrilla-box-header">
                                            <div class="cuadrilla-type-badge">
                                                <?php if ($cuadrilla['usa_id_principal']): ?>
                                                    <i class="fas fa-key"></i> PRINCIPAL
                                                <?php else: ?>
                                                    <i class="fas fa-link"></i> ALTERNO
                                                <?php endif; ?>
                                            </div>

                                            <div class="cuadrilla-icon-large">
                                                <?php if ($cuadrilla['usa_id_principal']): ?>
                                                    <i class="fas fa-key"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-link"></i>
                                                <?php endif; ?>
                                            </div>

                                            <h3 class="cuadrilla-title">
                                                <?php echo htmlspecialchars($cuadrilla['nombre']); ?>
                                            </h3>
                                        </div>

                                        <!-- Body del cuadro -->
                                        <div class="cuadrilla-box-body">
                                            <div class="cuadrilla-id-info">
                                                <div>
                                                    <i class="fas fa-fingerprint"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="cuadrilla-id-label">
                                                        <?php echo $cuadrilla['usa_id_principal'] ? 'ID Principal' : 'ID Alterno'; ?>
                                                    </div>
                                                    <div class="cuadrilla-id-value">
                                                        <?php echo $cuadrilla['id_usado']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Footer con acciones -->
                                        <div class="cuadrilla-box-footer">
                                            <button type="button" class="btn btn-info btn-action-box ver-miembros" data-id="<?php echo $cuadrilla['id']; ?>">
                                                <i class="fas fa-users me-1"></i> Miembros
                                            </button>
                                            <button type="button" class="btn btn-primary btn-action-box editar-cuadrilla" data-id="<?php echo $cuadrilla['id']; ?>">
                                                <i class="fas fa-edit me-1"></i> Editar
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Tab 2: Crear Cuadrilla -->
            <div class="tab-pane fade" id="crear" role="tabpanel">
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
                                        <option value="<?php echo $supervisor['id']; ?>">
                                            <?php echo htmlspecialchars($supervisor['nombre_completo']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="miembros" class="form-label">Operadores</label>
                                <select id="miembros" name="miembros[]" class="form-select" multiple>
                                    <?php foreach ($operadores as $operador): ?>
                                    <option value="<?php echo $operador['id']; ?>">
                                        <?php echo $operador['ficha'] . ' - ' . htmlspecialchars($operador['nombre_completo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Guardar Cuadrilla
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab 3: IDs Alternos -->
            <div class="tab-pane fade" id="ids" role="tabpanel">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>IDs Alternos:</strong> Permite asignar múltiples cuadrillas al mismo supervisor.
                </div>
                <iframe src="supervisor_duplicados.php" style="width: 100%; height: 600px; border: none; border-radius: 8px;"></iframe>
            </div>
        </div>
    </div>

    <!-- Modal Ver Miembros -->
    <div class="modal fade" id="modalMiembros" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-users me-2"></i>Miembros de la Cuadrilla</h5>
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
                            <tbody id="listaMiembros"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Cuadrilla -->
    <div class="modal fade" id="modalEditarCuadrilla" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Cuadrilla</h5>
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
                                    <option value="<?php echo $supervisor['id']; ?>">
                                        <?php echo htmlspecialchars($supervisor['nombre_completo']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="editar_miembros" class="form-label">Operadores</label>
                            <select id="editar_miembros" name="miembros[]" class="form-select" multiple>
                                <?php foreach ($operadores as $operador): ?>
                                <option value="<?php echo $operador['id']; ?>">
                                    <?php echo $operador['ficha'] . ' - ' . htmlspecialchars($operador['nombre_completo']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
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

                modal.modal('show');
                listaMiembros.empty();
                cargando.show();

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

                $.ajax({
                    url: 'get_cuadrilla.php',
                    type: 'GET',
                    data: { cuadrilla_id: cuadrillaId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status) {
                            const cuadrilla = response.data.cuadrilla;
                            const miembros = response.data.miembros;

                            $('#editar_cuadrilla_id').val(cuadrilla.id);
                            $('#editar_nombre_cuadrilla').val(cuadrilla.nombre);
                            $('#editar_supervisor_id').val(cuadrilla.supervisor_id);

                            const miembrosIds = miembros.map(m => m.empleado_id);
                            $('#editar_miembros').val(miembrosIds).trigger('change');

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
