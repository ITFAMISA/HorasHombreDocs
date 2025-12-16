<?php
// admin/supervisor_duplicados.php
require_once __DIR__ . '/../includes/supervisor_duplicados_functions.php';

// Obtener resumen de supervisores
$resultadoResumen = obtenerResumenSupervisores();
$resumen = $resultadoResumen['status'] ? $resultadoResumen['data'] : [];

// Obtener detalle completo
$resultadoDuplicados = obtenerSupervisoresDuplicados();
$duplicados = $resultadoDuplicados['status'] ? $resultadoDuplicados['data'] : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisores Duplicados - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        /* Estilos específicos para supervisor duplicados */
        .stats-row {
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
            border-left: 4px solid var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .stat-card .icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0 5px 0;
            color: #343a40;
        }

        .stat-card p {
            margin: 0;
            color: #6c757d;
            font-size: 0.9rem;
        }

        /* Barra de búsqueda y filtros */
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .search-box input {
            padding-left: 40px;
        }

        /* Lista de supervisores */
        .supervisor-list {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .supervisor-row {
            border-bottom: 1px solid #dee2e6;
        }

        .supervisor-row:last-child {
            border-bottom: none;
        }

        .supervisor-header {
            padding: 20px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .supervisor-header:hover {
            background-color: rgba(220, 53, 69, 0.05);
        }

        .supervisor-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #343a40;
            margin-bottom: 8px;
        }

        .supervisor-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .supervisor-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .collapse-icon {
            transition: transform 0.3s;
        }

        .supervisor-header[aria-expanded="true"] .collapse-icon {
            transform: rotate(180deg);
        }

        /* Duplicados */
        .duplicados-container {
            padding: 15px 20px 20px 20px;
            background-color: #f8f9fa;
        }

        .duplicado-item {
            background: white;
            border-left: 3px solid #6c757d;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s;
        }

        .duplicado-item:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .duplicado-item.principal {
            border-left-color: var(--primary-color);
            background-color: #fff5f5;
        }

        .duplicado-item.inactivo {
            opacity: 0.6;
            background-color: #f8f9fa;
        }

        .duplicado-info {
            flex: 1;
        }

        .duplicado-id {
            font-weight: 600;
            color: #343a40;
            margin-bottom: 5px;
        }

        .duplicado-details {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .duplicado-actions {
            display: flex;
            gap: 5px;
        }

        .btn-action {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .supervisor-header {
                flex-direction: column;
                gap: 15px;
            }

            .supervisor-meta {
                flex-direction: column;
                gap: 8px;
            }

            .duplicado-item {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .duplicado-actions {
                width: 100%;
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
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
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="page-header d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h1><i class="fas fa-users-cog me-2"></i>Supervisores Duplicados</h1>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregar">
                            <i class="fas fa-plus me-1"></i> Agregar Duplicado
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Volver
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alert Container -->
        <div id="alertContainer"></div>

        <!-- Stats Cards -->
        <div class="row stats-row">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3><?php echo count($resumen); ?></h3>
                    <p>Supervisores con Duplicados</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-copy"></i>
                    </div>
                    <h3>
                        <?php
                        $totalDuplicados = 0;
                        foreach ($resumen as $sup) {
                            $totalDuplicados += $sup['total_duplicados'];
                        }
                        echo $totalDuplicados;
                        ?>
                    </h3>
                    <p>Total de Registros</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>
                        <?php
                        $totalActivos = 0;
                        foreach ($resumen as $sup) {
                            $totalActivos += $sup['duplicados_activos'];
                        }
                        echo $totalActivos;
                        ?>
                    </h3>
                    <p>Registros Activos</p>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" class="form-control"
                               placeholder="Buscar por nombre, ID o ficha...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select id="filterStatus" class="form-select">
                        <option value="all">Todos los estados</option>
                        <option value="active">Solo activos</option>
                        <option value="inactive">Solo inactivos</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-secondary w-100" onclick="resetFilters()">
                        <i class="fas fa-redo me-1"></i> Limpiar filtros
                    </button>
                </div>
            </div>
        </div>

        <!-- Supervisores List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-list me-2"></i>Lista de Supervisores</span>
                        <span class="badge bg-light text-dark"><?php echo count($resumen); ?> supervisores</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="supervisor-list">
                            <?php if (empty($resumen)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <h5>No hay supervisores con duplicados</h5>
                                    <p>Agrega tu primer duplicado usando el botón superior</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($resumen as $index => $supervisor): ?>
                                    <div class="supervisor-row" data-supervisor-name="<?php echo htmlspecialchars($supervisor['nombre_principal']); ?>"
                                         data-supervisor-id="<?php echo $supervisor['id_principal']; ?>"
                                         data-supervisor-ficha="<?php echo $supervisor['ficha_principal']; ?>">
                                        <div class="supervisor-header d-flex justify-content-between align-items-center"
                                             data-bs-toggle="collapse"
                                             data-bs-target="#collapse<?php echo $index; ?>"
                                             aria-expanded="false">
                                            <div class="flex-grow-1">
                                                <div class="supervisor-name">
                                                    <span class="badge bg-danger me-2">PRINCIPAL</span>
                                                    <?php echo htmlspecialchars($supervisor['nombre_principal']); ?>
                                                </div>
                                                <div class="supervisor-meta">
                                                    <span><i class="fas fa-fingerprint"></i> ID: <strong><?php echo $supervisor['id_principal']; ?></strong></span>
                                                    <span><i class="fas fa-id-badge"></i> Ficha: <strong><?php echo $supervisor['ficha_principal']; ?></strong></span>
                                                    <span><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($supervisor['puesto_principal']); ?></span>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-secondary"><?php echo $supervisor['total_duplicados']; ?> registros</span>
                                                <span class="badge bg-success"><?php echo $supervisor['duplicados_activos']; ?> activos</span>
                                                <i class="fas fa-chevron-down collapse-icon"></i>
                                            </div>
                                        </div>

                                        <div id="collapse<?php echo $index; ?>" class="collapse">
                                            <div class="duplicados-container">
                                                <?php
                                                $duplicadosSupervisor = array_filter($duplicados, function($d) use ($supervisor) {
                                                    return $d['id_principal'] == $supervisor['id_principal'];
                                                });

                                                foreach ($duplicadosSupervisor as $dup):
                                                    $esPrincipal = $dup['id_duplicado'] == $dup['id_principal'];
                                                    $claseEstado = $dup['activo'] == 0 ? 'inactivo' : '';
                                                    $clasePrincipal = $esPrincipal ? 'principal' : '';
                                                ?>
                                                    <div class="duplicado-item <?php echo $clasePrincipal . ' ' . $claseEstado; ?>">
                                                        <div class="duplicado-info">
                                                            <div class="duplicado-id">
                                                                <?php if ($esPrincipal): ?>
                                                                    <span class="badge bg-danger me-2">PRINCIPAL</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary me-2">DUPLICADO</span>
                                                                <?php endif; ?>
                                                                <?php echo htmlspecialchars($dup['nombre_duplicado']); ?>
                                                                <?php if ($dup['activo'] == 0): ?>
                                                                    <span class="badge bg-warning text-dark ms-2">INACTIVO</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="duplicado-details">
                                                                <i class="fas fa-fingerprint me-1"></i>ID: <?php echo $dup['id_duplicado']; ?> |
                                                                <i class="fas fa-id-badge ms-2 me-1"></i>Ficha: <?php echo $dup['ficha_duplicado']; ?>
                                                                <?php if (!empty($dup['cuadrillas_duplicado'])): ?>
                                                                    | <i class="fas fa-users ms-2 me-1"></i>Cuadrilla: <?php echo htmlspecialchars($dup['cuadrillas_duplicado']); ?>
                                                                <?php endif; ?>
                                                                <?php if (!empty($dup['nota'])): ?>
                                                                    | <i class="fas fa-sticky-note ms-2 me-1"></i><?php echo htmlspecialchars($dup['nota']); ?>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>

                                                        <?php if (!$esPrincipal): ?>
                                                            <div class="duplicado-actions">
                                                                <button class="btn btn-info btn-sm btn-action"
                                                                        onclick="editarNota(<?php echo $dup['id_principal']; ?>, <?php echo $dup['id_duplicado']; ?>, '<?php echo htmlspecialchars(addslashes($dup['nota'])); ?>')"
                                                                        title="Editar nota">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>

                                                                <?php if ($dup['activo'] == 1): ?>
                                                                    <button class="btn btn-warning btn-sm btn-action"
                                                                            onclick="toggleActivo(<?php echo $dup['id_principal']; ?>, <?php echo $dup['id_duplicado']; ?>, 0, '<?php echo htmlspecialchars(addslashes($dup['nombre_duplicado'])); ?>')"
                                                                            title="Desactivar (ocultar temporalmente)">
                                                                        <i class="fas fa-eye-slash"></i>
                                                                    </button>
                                                                <?php else: ?>
                                                                    <button class="btn btn-success btn-sm btn-action"
                                                                            onclick="toggleActivo(<?php echo $dup['id_principal']; ?>, <?php echo $dup['id_duplicado']; ?>, 1, '<?php echo htmlspecialchars(addslashes($dup['nombre_duplicado'])); ?>')"
                                                                            title="Activar (volver a usar)">
                                                                        <i class="fas fa-eye"></i>
                                                                    </button>
                                                                <?php endif; ?>

                                                                <button class="btn btn-danger btn-sm btn-action"
                                                                        onclick="confirmarEliminar(<?php echo $dup['id_principal']; ?>, <?php echo $dup['id_duplicado']; ?>, '<?php echo htmlspecialchars(addslashes($dup['nombre_duplicado'])); ?>')"
                                                                        title="Eliminar permanentemente">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Agregar Duplicado -->
    <div class="modal fade" id="modalAgregar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Agregar Duplicado</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAgregar">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="idPrincipal" class="form-label">
                                <i class="fas fa-user-tie me-1"></i>Supervisor Principal *
                            </label>
                            <select class="form-select" id="idPrincipal" name="id_principal" required>
                                <option value="">Seleccione un supervisor...</option>
                            </select>
                            <small class="text-muted">Supervisor que ya existe en el sistema</small>
                            <div id="infoPrincipal" class="mt-2 p-2 bg-light rounded" style="display: none;">
                                <small><strong>ID:</strong> <span id="infoPrincipalId"></span> | <strong>Tipo:</strong> <span id="infoPrincipalTipo"></span></small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="idDuplicado" class="form-label">
                                <i class="fas fa-copy me-1"></i>ID Duplicado *
                            </label>
                            <select class="form-select" id="idDuplicado" name="id_duplicado" required>
                                <option value="">Seleccione el empleado duplicado...</option>
                            </select>
                            <small class="text-muted">Empleado que será considerado duplicado del principal</small>
                            <div id="infoDuplicado" class="mt-2 p-2 bg-light rounded" style="display: none;">
                                <small><strong>ID:</strong> <span id="infoDuplicadoId"></span> | <strong>Tipo:</strong> <span id="infoDuplicadoTipo"></span></small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="nota" class="form-label">
                                <i class="fas fa-sticky-note me-1"></i>Nota (opcional)
                            </label>
                            <input type="text" class="form-control" id="nota" name="nota"
                                   placeholder="Ej: Duplicado - Ficha 9999">
                            <small class="text-muted">Descripción opcional del duplicado</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Nota -->
    <div class="modal fade" id="modalEditarNota" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Nota</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditarNota">
                    <input type="hidden" id="editIdPrincipal" name="id_principal">
                    <input type="hidden" id="editIdDuplicado" name="id_duplicado">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editNota" class="form-label">
                                <i class="fas fa-sticky-note me-1"></i>Nota
                            </label>
                            <input type="text" class="form-control" id="editNota" name="nota"
                                   placeholder="Ej: Duplicado - Ficha 9999">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info text-white">
                            <i class="fas fa-save me-1"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.supervisor-row');

            rows.forEach(row => {
                const name = row.dataset.supervisorName.toLowerCase();
                const id = row.dataset.supervisorId.toLowerCase();
                const ficha = row.dataset.supervisorFicha.toLowerCase();

                if (name.includes(searchTerm) || id.includes(searchTerm) || ficha.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Filter by status
        document.getElementById('filterStatus').addEventListener('change', function(e) {
            const status = e.target.value;
            const cards = document.querySelectorAll('.duplicado-item');

            cards.forEach(card => {
                if (status === 'all') {
                    card.style.display = '';
                } else if (status === 'active' && !card.classList.contains('inactivo')) {
                    card.style.display = '';
                } else if (status === 'inactive' && card.classList.contains('inactivo')) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Reset filters
        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('filterStatus').value = 'all';
            document.querySelectorAll('.supervisor-row').forEach(row => row.style.display = '');
            document.querySelectorAll('.duplicado-item').forEach(card => card.style.display = '');
        }

        // Load modal data
        document.getElementById('modalAgregar').addEventListener('show.bs.modal', function() {
            cargarSupervisores();
            cargarEmpleados();
        });

        // Mostrar info del supervisor seleccionado
        document.getElementById('idPrincipal').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const infoDiv = document.getElementById('infoPrincipal');

            if (this.value) {
                document.getElementById('infoPrincipalId').textContent = selectedOption.getAttribute('data-id');
                document.getElementById('infoPrincipalTipo').textContent = selectedOption.getAttribute('data-tipo');
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        });

        // Mostrar info del duplicado seleccionado
        document.getElementById('idDuplicado').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const infoDiv = document.getElementById('infoDuplicado');

            if (this.value) {
                document.getElementById('infoDuplicadoId').textContent = selectedOption.getAttribute('data-id');
                document.getElementById('infoDuplicadoTipo').textContent = selectedOption.getAttribute('data-tipo');
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        });

        function cargarSupervisores() {
            fetch('supervisor_duplicados_ajax.php?action=buscar_supervisores')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('idPrincipal');
                    select.innerHTML = '<option value="">Seleccione un supervisor...</option>';

                    if (data.status && data.data) {
                        data.data.forEach(sup => {
                            const option = document.createElement('option');
                            option.value = sup.id;
                            option.textContent = `${sup.nombre} - Ficha: ${sup.ficha}`;
                            // Agregar atributos data para mostrar info adicional
                            option.setAttribute('data-id', sup.id);
                            option.setAttribute('data-tipo', sup.tipo);
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function cargarEmpleados() {
            fetch('supervisor_duplicados_ajax.php?action=buscar_empleados')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('idDuplicado');
                    select.innerHTML = '<option value="">Seleccione el empleado duplicado...</option>';

                    if (data.status && data.data) {
                        data.data.forEach(emp => {
                            const option = document.createElement('option');
                            option.value = emp.id;
                            option.textContent = `${emp.nombre} - Ficha: ${emp.ficha}`;
                            // Agregar atributos data para mostrar info adicional
                            option.setAttribute('data-id', emp.id);
                            option.setAttribute('data-tipo', emp.tipo);
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Form submit handlers
        document.getElementById('formAgregar').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'agregar');

            fetch('supervisor_duplicados_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarAlerta('success', data.message);
                    bootstrap.Modal.getInstance(document.getElementById('modalAgregar')).hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    mostrarAlerta('danger', data.message);
                }
            })
            .catch(error => {
                mostrarAlerta('danger', 'Error al procesar la solicitud');
                console.error('Error:', error);
            });
        });

        function toggleActivo(idPrincipal, idDuplicado, activo, nombre) {
            const accion = activo ? 'activar' : 'desactivar';
            const explicacion = activo
                ? '(El duplicado volverá a usarse en la API)'
                : '(El duplicado se ocultará temporalmente. Puede reactivarlo cuando quiera)';

            if (!confirm(`¿Confirma que desea ${accion} el duplicado:\n\n${nombre} (ID: ${idDuplicado})\n\n${explicacion}`)) return;

            const formData = new FormData();
            formData.append('action', 'toggle_activo');
            formData.append('id_principal', idPrincipal);
            formData.append('id_duplicado', idDuplicado);
            formData.append('activo', activo);

            fetch('supervisor_duplicados_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarAlerta('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    mostrarAlerta('danger', data.message);
                }
            })
            .catch(error => {
                mostrarAlerta('danger', 'Error al procesar la solicitud');
                console.error('Error:', error);
            });
        }

        function confirmarEliminar(idPrincipal, idDuplicado, nombre) {
            if (!confirm(`⚠️ ELIMINAR PERMANENTEMENTE\n\n${nombre} (ID: ${idDuplicado})\n\n❌ Esta acción NO se puede deshacer.\n✅ Si no está seguro, mejor use "Desactivar" (botón amarillo)\n\n¿Está COMPLETAMENTE seguro de eliminar este duplicado?`)) return;

            const formData = new FormData();
            formData.append('action', 'eliminar');
            formData.append('id_principal', idPrincipal);
            formData.append('id_duplicado', idDuplicado);

            fetch('supervisor_duplicados_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarAlerta('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    mostrarAlerta('danger', data.message);
                }
            })
            .catch(error => {
                mostrarAlerta('danger', 'Error al procesar la solicitud');
                console.error('Error:', error);
            });
        }

        function editarNota(idPrincipal, idDuplicado, notaActual) {
            document.getElementById('editIdPrincipal').value = idPrincipal;
            document.getElementById('editIdDuplicado').value = idDuplicado;
            document.getElementById('editNota').value = notaActual;

            new bootstrap.Modal(document.getElementById('modalEditarNota')).show();
        }

        document.getElementById('formEditarNota').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'actualizar_nota');

            fetch('supervisor_duplicados_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarAlerta('success', data.message);
                    bootstrap.Modal.getInstance(document.getElementById('modalEditarNota')).hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    mostrarAlerta('danger', data.message);
                }
            })
            .catch(error => {
                mostrarAlerta('danger', 'Error al procesar la solicitud');
                console.error('Error:', error);
            });
        });

        function mostrarAlerta(tipo, mensaje) {
            const alertContainer = document.getElementById('alertContainer');
            const iconMap = {
                'success': 'check-circle',
                'danger': 'exclamation-triangle',
                'warning': 'exclamation-circle',
                'info': 'info-circle'
            };

            const alert = document.createElement('div');
            alert.className = `alert alert-${tipo} alert-dismissible fade show`;
            alert.innerHTML = `
                <i class="fas fa-${iconMap[tipo]} me-2"></i>${mensaje}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            alertContainer.appendChild(alert);

            setTimeout(() => {
                alert.remove();
            }, 5000);
        }
    </script>
</body>
</html>
