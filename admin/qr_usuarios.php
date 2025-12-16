<?php
// admin/qr_usuarios.php
require_once __DIR__ . '/../includes/qr_usuarios_functions.php';

// Obtener datos
$resultadoQR = obtenerCodigosQR();
$codigosQR = $resultadoQR['status'] ? $resultadoQR['data'] : [];

// Obtener estadísticas
$resultadoEstadisticas = obtenerEstadisticasQR();
$estadisticas = $resultadoEstadisticas['status'] ? $resultadoEstadisticas['data'] : ['totales' => ['total' => 0, 'activos' => 0, 'inactivos' => 0]];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Códigos QR - FAMI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        /* Estilos similares a supervisor_duplicados.php */
        .stats-row {
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
            border-top: 4px solid var(--primary-color);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, rgba(220, 53, 69, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(220, 53, 69, 0.2);
            border-top-color: #c82333;
        }

        .stat-card .icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.05) 100%);
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .stat-card:hover .icon {
            transform: scale(1.1) rotate(5deg);
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.15) 0%, rgba(220, 53, 69, 0.08) 100%);
        }

        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 15px 0 8px 0;
            color: #343a40;
            line-height: 1;
        }

        .stat-card p {
            margin: 0;
            color: #6c757d;
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Barra de búsqueda */
        .filter-bar {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
            margin-bottom: 25px;
            border: 1px solid rgba(220, 53, 69, 0.1);
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
            font-size: 1.1rem;
            z-index: 2;
        }

        .search-box input {
            padding-left: 45px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.3s ease;
            height: 45px;
        }

        .search-box input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.15);
        }

        /* Lista de códigos QR */
        .qr-list {
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
            overflow: hidden;
        }

        .qr-item {
            border-bottom: 2px solid #f1f3f5;
            padding: 25px;
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .qr-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--primary-color);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .qr-item:hover::before {
            opacity: 1;
        }

        .qr-item:hover {
            background-color: rgba(220, 53, 69, 0.03);
            padding-left: 30px;
        }

        .qr-item:last-child {
            border-bottom: none;
        }

        .qr-info {
            flex: 1;
        }

        .qr-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: #343a40;
            margin-bottom: 10px;
        }

        .qr-meta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .qr-meta span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f8f9fa;
            padding: 5px 12px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .qr-meta span:hover {
            background: #e9ecef;
            transform: translateY(-1px);
        }

        .qr-meta span i {
            color: var(--primary-color);
        }

        .qr-code-display {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #495057;
            border-left: 3px solid var(--primary-color);
        }

        .qr-actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            width: 40px;
            height: 40px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        /* Badges */
        .badge {
            padding: 6px 12px;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.bg-success {
            background: linear-gradient(135deg, #28a745 0%, #218838 100%) !important;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
            box-shadow: 0 2px 8px rgba(255, 193, 7, 0.3);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 5rem;
            margin-bottom: 25px;
            opacity: 0.2;
            color: var(--primary-color);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* Card */
        .card {
            border-radius: 12px;
            border: none;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #c82333 100%);
            padding: 18px 25px;
            font-weight: 600;
        }

        /* Botones */
        .btn {
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #c82333 100%);
            border: none;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
            border: none;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #218838 100%);
            border: none;
        }

        /* Responsive para botones de acción */
        @media (max-width: 768px) {
            .qr-actions {
                flex-wrap: wrap;
                gap: 5px;
            }

            .btn-action {
                width: 36px;
                height: 36px;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .qr-item {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .qr-actions {
                width: 100%;
                justify-content: flex-end;
            }
        }

        /* Select2 personalizado para mejor integración con Bootstrap */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            padding-left: 12px;
            padding-top: 6px;
        }

        .select2-container--bootstrap-5 .select2-dropdown {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }

        .select2-container--bootstrap-5 .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 8px 12px;
        }

        /* Asegurar que el dropdown se vea bien en el modal */
        .select2-container--open .select2-dropdown {
            z-index: 9999;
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
                        <h1><i class="fas fa-qrcode me-2"></i>Gestión de Códigos QR</h1>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success" onclick="imprimirTodosQR()" title="Imprimir todos los códigos QR activos">
                            <i class="fas fa-print me-1"></i> Imprimir Todos
                        </button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregar">
                            <i class="fas fa-plus me-1"></i> Generar Código QR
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
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <h3><?php echo $estadisticas['totales']['total']; ?></h3>
                    <p>Total Códigos QR</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3><?php echo $estadisticas['totales']['activos']; ?></h3>
                    <p>Códigos Activos</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-ban"></i>
                    </div>
                    <h3><?php echo $estadisticas['totales']['inactivos']; ?></h3>
                    <p>Códigos Inactivos</p>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" class="form-control"
                               placeholder="Buscar por nombre, ficha, ID o código QR...">
                    </div>
                </div>
                <div class="col-md-2">
                    <select id="filterStatus" class="form-select">
                        <option value="all">Todos</option>
                        <option value="active">Solo activos</option>
                        <option value="inactive">Solo inactivos</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-outline-secondary w-100" onclick="resetFilters()">
                        <i class="fas fa-redo me-1"></i> Limpiar
                    </button>
                </div>
            </div>
        </div>

        <!-- QR List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-list me-2"></i>Lista de Códigos QR</span>
                        <span class="badge bg-light text-dark"><?php echo count($codigosQR); ?> códigos</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="qr-list">
                            <?php if (empty($codigosQR)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-qrcode"></i>
                                    <h5>No hay códigos QR registrados</h5>
                                    <p>Genera el primer código QR usando el botón superior</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($codigosQR as $qr): ?>
                                    <div class="qr-item" data-nombre="<?php echo htmlspecialchars($qr['nombre_completo']); ?>"
                                         data-activo="<?php echo $qr['activo']; ?>">
                                        <div class="qr-info">
                                            <div class="qr-name">
                                                <?php if ($qr['activo'] == 1): ?>
                                                    <span class="badge bg-success me-2">ACTIVO</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark me-2">INACTIVO</span>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($qr['nombre_completo']); ?>
                                            </div>
                                            <div class="qr-meta">
                                                <span>
                                                    <i class="fas fa-fingerprint"></i>ID: <strong><?php echo $qr['empleado_id']; ?></strong>
                                                </span>
                                                <span>
                                                    <i class="fas fa-id-badge"></i>Ficha: <strong><?php echo $qr['ficha']; ?></strong>
                                                </span>
                                                <span>
                                                    <i class="fas fa-briefcase"></i><?php echo htmlspecialchars($qr['puesto']); ?>
                                                </span>
                                            </div>
                                            <div class="qr-code-display mt-2">
                                                <i class="fas fa-qrcode me-1"></i>
                                                <?php echo htmlspecialchars($qr['qr_code']); ?>
                                            </div>
                                            <?php if (!empty($qr['nota'])): ?>
                                                <div class="mt-2 text-muted small">
                                                    <i class="fas fa-sticky-note me-1"></i><?php echo htmlspecialchars($qr['nota']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="qr-actions">
                                            <button class="btn btn-secondary btn-sm btn-action"
                                                    onclick="verQR('<?php echo htmlspecialchars($qr['qr_code']); ?>', '<?php echo htmlspecialchars(addslashes($qr['nombre_completo'])); ?>')"
                                                    title="Ver código QR">
                                                <i class="fas fa-qrcode"></i>
                                            </button>

                                            <button class="btn btn-info btn-sm btn-action"
                                                    onclick="editarNota(<?php echo $qr['id']; ?>, '<?php echo htmlspecialchars(addslashes($qr['nota'])); ?>')"
                                                    title="Editar nota">
                                                <i class="fas fa-edit"></i>
                                            </button>

                                            <?php if ($qr['activo'] == 1): ?>
                                                <button class="btn btn-warning btn-sm btn-action"
                                                        onclick="toggleActivo(<?php echo $qr['id']; ?>, 0, '<?php echo htmlspecialchars(addslashes($qr['nombre_completo'])); ?>')"
                                                        title="Desactivar">
                                                    <i class="fas fa-eye-slash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-success btn-sm btn-action"
                                                        onclick="toggleActivo(<?php echo $qr['id']; ?>, 1, '<?php echo htmlspecialchars(addslashes($qr['nombre_completo'])); ?>')"
                                                        title="Activar">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            <?php endif; ?>

                                            <button class="btn btn-primary btn-sm btn-action"
                                                    onclick="regenerarQR(<?php echo $qr['id']; ?>, '<?php echo htmlspecialchars(addslashes($qr['nombre_completo'])); ?>')"
                                                    title="Regenerar código QR">
                                                <i class="fas fa-sync"></i>
                                            </button>

                                            <button class="btn btn-danger btn-sm btn-action"
                                                    onclick="confirmarEliminar(<?php echo $qr['id']; ?>, '<?php echo htmlspecialchars(addslashes($qr['nombre_completo'])); ?>')"
                                                    title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

    <!-- Modal Agregar -->
    <div class="modal fade" id="modalAgregar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Generar Código QR</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAgregar">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="empleadoId" class="form-label">
                                <i class="fas fa-user me-1"></i>Empleado *
                            </label>
                            <select class="form-select" id="empleadoId" name="empleado_id" required>
                                <option value="">Seleccione un empleado...</option>
                            </select>
                            <small class="text-muted">Solo se muestran empleados sin código QR activo</small>
                        </div>

                        <div class="mb-3">
                            <label for="nota" class="form-label">
                                <i class="fas fa-sticky-note me-1"></i>Nota (opcional)
                            </label>
                            <input type="text" class="form-control" id="nota" name="nota"
                                   placeholder="Ej: Código QR generado para app móvil">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Generar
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
                    <input type="hidden" id="editId" name="id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editNota" class="form-label">
                                <i class="fas fa-sticky-note me-1"></i>Nota
                            </label>
                            <input type="text" class="form-control" id="editNota" name="nota">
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

    <!-- Modal Ver QR -->
    <div class="modal fade" id="modalVerQR" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-qrcode me-2"></i>Código QR</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <h6 id="qrNombreUsuario" class="mb-3"></h6>
                    <div id="qrImageContainer" class="mb-3">
                        <img id="qrImage" src="" alt="Código QR" class="img-fluid" style="max-width: 350px; border: 2px solid #e9ecef; border-radius: 8px; padding: 10px; background: white;">
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>Escanea este código QR con la aplicación móvil para acceder</small>
                    </div>
                    <div class="text-muted small" style="word-break: break-all;">
                        <strong>Código:</strong> <code id="qrCodeText"></code>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" onclick="descargarQR()">
                        <i class="fas fa-download me-1"></i> Descargar PNG
                    </button>
                    <button type="button" class="btn btn-primary" onclick="imprimirQR()">
                        <i class="fas fa-print me-1"></i> Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery (requerido por Select2) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Inicializar Select2 cuando el documento esté listo
        $(document).ready(function() {
            // Inicializar Select2 en el select de empleados
            $('#empleadoId').select2({
                theme: 'bootstrap-5',
                placeholder: 'Buscar empleado por nombre o ficha...',
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });
        });

        // Cargar empleados al abrir el modal
        document.getElementById('modalAgregar').addEventListener('show.bs.modal', function() {
            cargarEmpleadosSinQR();
        });

        function cargarEmpleadosSinQR() {
            fetch('qr_usuarios_ajax.php?action=buscar_empleados_sin_qr')
                .then(response => response.json())
                .then(data => {
                    const select = $('#empleadoId');

                    // Destruir Select2 temporalmente para actualizar opciones
                    select.select2('destroy');

                    // Limpiar y llenar opciones
                    select.html('<option value="">Seleccione un empleado...</option>');

                    if (data.status && data.data) {
                        data.data.forEach(emp => {
                            const option = new Option(
                                `${emp.nombre_completo} - Ficha: ${emp.ficha}`,
                                emp.id,
                                false,
                                false
                            );
                            select.append(option);
                        });
                    }

                    // Re-inicializar Select2
                    select.select2({
                        theme: 'bootstrap-5',
                        placeholder: 'Buscar empleado por nombre o ficha...',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: $('#modalAgregar'),
                        language: {
                            noResults: function() {
                                return "No se encontraron resultados";
                            },
                            searching: function() {
                                return "Buscando...";
                            }
                        }
                    });
                })
                .catch(error => console.error('Error:', error));
        }

        // Submit agregar
        document.getElementById('formAgregar').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'agregar');

            const empleadoSelect = document.getElementById('empleadoId');
            const nombreEmpleado = empleadoSelect.options[empleadoSelect.selectedIndex].text;

            fetch('qr_usuarios_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarAlerta('success', data.message);
                    bootstrap.Modal.getInstance(document.getElementById('modalAgregar')).hide();

                    // Mostrar el QR generado
                    setTimeout(() => {
                        verQR(data.qr_code, nombreEmpleado);
                    }, 500);

                    // Recargar después de cerrar el modal de QR
                    setTimeout(() => location.reload(), 8000);
                } else {
                    mostrarAlerta('danger', data.message);
                }
            })
            .catch(error => {
                mostrarAlerta('danger', 'Error al procesar la solicitud');
                console.error('Error:', error);
            });
        });

        function toggleActivo(id, activo, nombre) {
            const accion = activo ? 'activar' : 'desactivar';

            if (!confirm(`¿Confirma que desea ${accion} el código QR de:\n\n${nombre}`)) return;

            const formData = new FormData();
            formData.append('action', 'toggle_activo');
            formData.append('id', id);
            formData.append('activo', activo);

            fetch('qr_usuarios_ajax.php', {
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

        function confirmarEliminar(id, nombre) {
            if (!confirm(`⚠️ ELIMINAR PERMANENTEMENTE\n\nCódigo QR de: ${nombre}\n\n❌ Esta acción NO se puede deshacer.\n\n¿Está COMPLETAMENTE seguro?`)) return;

            const formData = new FormData();
            formData.append('action', 'eliminar');
            formData.append('id', id);

            fetch('qr_usuarios_ajax.php', {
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

        function regenerarQR(id, nombre) {
            if (!confirm(`¿Desea regenerar el código QR para:\n\n${nombre}\n\n⚠️ El código anterior dejará de funcionar.`)) return;

            const formData = new FormData();
            formData.append('action', 'regenerar_qr');
            formData.append('id', id);

            fetch('qr_usuarios_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    mostrarAlerta('success', 'Código QR regenerado exitosamente');

                    // Mostrar el nuevo QR
                    setTimeout(() => {
                        verQR(data.qr_code, nombre);
                    }, 500);

                    // Recargar después de cerrar el modal
                    setTimeout(() => location.reload(), 8000);
                } else {
                    mostrarAlerta('danger', data.message);
                }
            })
            .catch(error => {
                mostrarAlerta('danger', 'Error al procesar la solicitud');
                console.error('Error:', error);
            });
        }

        // Variables globales para QR
        let currentQRCode = '';
        let currentQRNombre = '';

        function verQR(qrCode, nombre) {
            currentQRCode = qrCode;
            currentQRNombre = nombre;

            // Actualizar contenido del modal
            document.getElementById('qrNombreUsuario').textContent = nombre;
            document.getElementById('qrCodeText').textContent = qrCode;

            // Generar URL de imagen QR usando api.qrserver.com
            const qrImageUrl = `https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=${encodeURIComponent(qrCode)}`;
            document.getElementById('qrImage').src = qrImageUrl;

            // Mostrar modal
            new bootstrap.Modal(document.getElementById('modalVerQR')).show();
        }

        function descargarQR() {
            // Crear un enlace temporal para descargar la imagen
            const qrImageUrl = `https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=${encodeURIComponent(currentQRCode)}`;
            const nombreArchivo = `QR_${currentQRNombre.replace(/\s+/g, '_')}.png`;

            // Crear enlace temporal
            const link = document.createElement('a');
            link.href = qrImageUrl;
            link.download = nombreArchivo;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            mostrarAlerta('success', 'Descargando código QR...');
        }

        function imprimirQR() {
            const qrImageUrl = document.getElementById('qrImage').src;

            // Crear ventana de impresión
            const ventanaImpresion = window.open('', '_blank', 'width=600,height=700');

            const htmlContent = '<!DOCTYPE html>' +
                '<html>' +
                '<head>' +
                '<title>Código QR - ' + currentQRNombre + '</title>' +
                '<style>' +
                'body { font-family: Arial, sans-serif; text-align: center; padding: 30px; }' +
                'h1 { color: #dc3545; font-size: 24px; margin-bottom: 10px; }' +
                'h2 { color: #343a40; font-size: 18px; margin-bottom: 30px; }' +
                'img { border: 2px solid #dee2e6; padding: 20px; background: white; margin: 20px 0; }' +
                '.code { font-family: "Courier New", monospace; font-size: 12px; color: #6c757d; word-break: break-all; margin-top: 20px; }' +
                '.footer { margin-top: 30px; font-size: 12px; color: #6c757d; }' +
                '@media print { body { padding: 0; } button { display: none; } }' +
                '</style>' +
                '</head>' +
                '<body>' +
                '<h1>FABRICACIONES Y MAQUINADOS</h1>' +
                '<h2>Código QR de Acceso</h2>' +
                '<h3>' + currentQRNombre + '</h3>' +
                '<img src="' + qrImageUrl + '" alt="Código QR" width="350">' +
                '<div class="code"><strong>Código:</strong><br>' + currentQRCode + '</div>' +
                '<div class="footer">Escanea este código con la aplicación móvil para acceder al sistema</div>' +
                '<script>window.onload = function() { setTimeout(function() { window.print(); }, 500); }<\/script>' +
                '</body>' +
                '</html>';

            ventanaImpresion.document.write(htmlContent);
            ventanaImpresion.document.close();
        }

        function imprimirTodosQR() {
            // Recopilar todos los QR activos de la página
            const qrItems = document.querySelectorAll('.qr-item[data-activo="1"]');

            if (qrItems.length === 0) {
                mostrarAlerta('warning', 'No hay códigos QR activos para imprimir');
                return;
            }

            const qrData = [];
            qrItems.forEach(item => {
                const nombre = item.querySelector('.qr-name').textContent.trim();
                // Limpiar el nombre eliminando el badge
                const nombreLimpio = nombre.replace('ACTIVO', '').trim();
                const qrCode = item.querySelector('.qr-code-display').textContent.trim();
                const metaSpans = item.querySelectorAll('.qr-meta span');
                let empleadoId = '';
                let ficha = '';

                metaSpans.forEach(span => {
                    const text = span.textContent;
                    if (text.includes('ID:')) {
                        empleadoId = text.replace(/.*ID:\s*/, '').trim();
                    }
                    if (text.includes('Ficha:')) {
                        ficha = text.replace(/.*Ficha:\s*/, '').trim();
                    }
                });

                qrData.push({
                    nombre: nombreLimpio,
                    qrCode: qrCode,
                    empleadoId: empleadoId,
                    ficha: ficha
                });
            });

            // Generar página de impresión con diseño de tarjetas
            const ventanaImpresion = window.open('', '_blank', 'width=900,height=800');

            let cardsHtml = '';
            qrData.forEach(data => {
                const qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(data.qrCode);

                cardsHtml += '<div class="qr-card">' +
                    '<div class="card-header-print">' +
                    '<h3>FAMISA</h3>' +
                    '<p>Fabricaciones y Maquinados</p>' +
                    '</div>' +
                    '<div class="card-body-print">' +
                    '<img src="' + qrImageUrl + '" alt="QR Code" class="qr-image">' +
                    '<div class="employee-name">' + data.nombre + '</div>' +
                    '<div class="employee-info">' +
                    '<span>Ficha: <strong>' + data.ficha + '</strong></span>' +
                    '</div>' +
                    '</div>' +
                    '<div class="card-footer-print">' +
                    '<small>Escanea para acceder</small>' +
                    '</div>' +
                    '</div>';
            });

            const htmlContent = '<!DOCTYPE html>' +
                '<html>' +
                '<head>' +
                '<meta charset="UTF-8">' +
                '<title>Tarjetas QR - Impresión Masiva</title>' +
                '<style>' +
                '@page { size: letter; margin: 0.5cm; }' +
                'body { margin: 0; padding: 10px; font-family: Arial, sans-serif; background: #f0f0f0; }' +
                '.container { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; max-width: 100%; }' +
                '.qr-card { background: white; border: 2px solid #dc3545; border-radius: 10px; padding: 15px; text-align: center; page-break-inside: avoid; box-shadow: 0 2px 8px rgba(0,0,0,0.1); position: relative; }' +
                '.qr-card::before { content: "✂"; position: absolute; top: -15px; left: 50%; transform: translateX(-50%); font-size: 20px; color: #999; }' +
                '.card-header-print { border-bottom: 2px solid #dc3545; padding-bottom: 10px; margin-bottom: 15px; }' +
                '.card-header-print h3 { margin: 0; color: #dc3545; font-size: 22px; font-weight: bold; }' +
                '.card-header-print p { margin: 5px 0 0 0; color: #6c757d; font-size: 12px; }' +
                '.card-body-print { padding: 10px 0; }' +
                '.qr-image { width: 200px; height: 200px; margin: 10px auto; display: block; border: 3px solid #f0f0f0; border-radius: 8px; }' +
                '.employee-name { font-size: 16px; font-weight: bold; color: #343a40; margin: 15px 0 10px 0; min-height: 40px; display: flex; align-items: center; justify-content: center; }' +
                '.employee-info { font-size: 13px; color: #6c757d; margin: 10px 0; }' +
                '.employee-info strong { color: #343a40; }' +
                '.card-footer-print { border-top: 1px solid #dee2e6; padding-top: 10px; margin-top: 10px; }' +
                '.card-footer-print small { color: #6c757d; font-size: 11px; }' +
                '@media print { ' +
                'body { background: white; padding: 0; } ' +
                '.qr-card::before { display: none; } ' +
                '.container { gap: 10px; } ' +
                '}' +
                '</style>' +
                '</head>' +
                '<body>' +
                '<div class="container">' +
                cardsHtml +
                '</div>' +
                '<script>window.onload = function() { setTimeout(function() { window.print(); }, 1000); }<\/script>' +
                '</body>' +
                '</html>';

            ventanaImpresion.document.write(htmlContent);
            ventanaImpresion.document.close();

            mostrarAlerta('success', 'Generando ' + qrData.length + ' tarjetas QR para imprimir...');
        }

        function editarNota(id, notaActual) {
            document.getElementById('editId').value = id;
            document.getElementById('editNota').value = notaActual;

            new bootstrap.Modal(document.getElementById('modalEditarNota')).show();
        }

        document.getElementById('formEditarNota').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'actualizar_nota');

            fetch('qr_usuarios_ajax.php', {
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

        // Búsqueda
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const items = document.querySelectorAll('.qr-item');

            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filtro de estado
        document.getElementById('filterStatus').addEventListener('change', function(e) {
            const status = e.target.value;
            const items = document.querySelectorAll('.qr-item');

            items.forEach(item => {
                const activo = item.dataset.activo;

                if (status === 'all') {
                    item.style.display = '';
                } else if (status === 'active' && activo == '1') {
                    item.style.display = '';
                } else if (status === 'inactive' && activo == '0') {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('filterStatus').value = 'all';
            document.querySelectorAll('.qr-item').forEach(item => item.style.display = '');
        }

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
