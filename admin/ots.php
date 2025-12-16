<?php
// admin/ots.php
require_once '../includes/functions.php';
require_once '../includes/functions_update.php';

// Obtener OTs desde SQL Server
$resultadoOtsSQL = obtenerOTsDesdeSQL();
$otsSQL = $resultadoOtsSQL['status'] ? $resultadoOtsSQL['data'] : [];

// Obtener OTs manuales
$resultadoOtsManuales = obtenerOTsManuales();
$otsManuales = $resultadoOtsManuales['status'] ? $resultadoOtsManuales['data'] : [];

// Procesar formulario para agregar OT manual
$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['crear_ot'])) {
        if (!empty($_POST['codigo'])) {
            $codigo = $_POST['codigo'];
            $descripcion = $_POST['descripcion'] ?? '';
            $esTiempoMuerto = isset($_POST['es_tiempo_muerto']) ? true : false;
            
            $resultado = crearOTManualV2($codigo, $descripcion, $esTiempoMuerto);
            
            if ($resultado['status']) {
                $tipoMensaje = 'success';
                $mensaje = $resultado['message'];
                
                // Actualizar la lista después de agregar
                $resultadoOtsManuales = obtenerOTsManuales();
                $otsManuales = $resultadoOtsManuales['status'] ? $resultadoOtsManuales['data'] : [];
            } else {
                $tipoMensaje = 'danger';
                $mensaje = $resultado['message'];
            }
        } else {
            $tipoMensaje = 'danger';
            $mensaje = 'El código de OT es obligatorio';
        }
    } elseif (isset($_POST['actualizar_ot'])) {
        if (!empty($_POST['id']) && !empty($_POST['codigo'])) {
            $id = $_POST['id'];
            $codigo = $_POST['codigo'];
            $descripcion = $_POST['descripcion'] ?? '';
            $esTiempoMuerto = isset($_POST['es_tiempo_muerto']) ? true : false;
            
            $resultado = actualizarOTManual($id, $codigo, $descripcion, $esTiempoMuerto);
            
            if ($resultado['status']) {
                $tipoMensaje = 'success';
                $mensaje = $resultado['message'];
                
                // Actualizar la lista después de modificar
                $resultadoOtsManuales = obtenerOTsManuales();
                $otsManuales = $resultadoOtsManuales['status'] ? $resultadoOtsManuales['data'] : [];
            } else {
                $tipoMensaje = 'danger';
                $mensaje = $resultado['message'];
            }
        } else {
            $tipoMensaje = 'danger';
            $mensaje = 'ID y código de OT son obligatorios';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Órdenes de Trabajo - FAMI</title>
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
                    <h1><i class="fas fa-tasks me-2"></i> Gestión de Órdenes de Trabajo</h1>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
            <?php echo $mensaje; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-database me-2"></i> OTs desde SQL Server
                    </div>
                    <div class="card-body">
                        <?php if (!$resultadoOtsSQL['status']): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error al conectar con SQL Server: <?php echo $resultadoOtsSQL['message']; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <h5>Total: <?php echo count($otsSQL); ?> órdenes</h5>
                            <button type="button" class="btn btn-primary btn-sm" id="btnActualizarOTS">
                                <i class="fas fa-sync-alt me-1"></i> Actualizar
                            </button>
                        </div>
                        
                        <div class="ots-container border rounded p-2" style="max-height: 300px; overflow-y: auto;">
                            <?php if (empty($otsSQL)): ?>
                            <p class="text-muted">No hay órdenes de trabajo disponibles</p>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($otsSQL as $ot): ?>
                                    <div class="col-md-6 mb-2">
                                        <div class="border rounded p-2 bg-light">
                                            <i class="fas fa-file-alt me-1 text-primary"></i>
                                            <strong><?php echo htmlspecialchars($ot['codigo']); ?></strong>
                                            <?php if (!empty($ot['nombre_equipo'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($ot['nombre_equipo']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-plus-circle me-2"></i> Agregar OT Manual
                    </div>
                    <div class="card-body">
                        <form method="post" action="">
                            <div class="mb-3">
                                <label for="codigo" class="form-label">Código de OT</label>
                                <input type="text" id="codigo" name="codigo" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción (opcional)</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="es_tiempo_muerto" name="es_tiempo_muerto">
                                <label class="form-check-label" for="es_tiempo_muerto">
                                    Marcar como tiempo muerto
                                </label>
                                <div class="form-text text-muted">
                                    Las OTs marcadas como tiempo muerto se mostrarán con un indicador especial en los reportes.
                                </div>
                            </div>
                            <button type="submit" name="crear_ot" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Guardar OT
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-list me-2"></i> OTs Manuales
                    </div>
                    <div class="card-body">
                        <?php if (empty($otsManuales)): ?>
                        <p class="text-muted">No hay órdenes de trabajo manuales registradas</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Descripción</th>
                                        <th>Tipo</th>
                                        <th>Fecha Creación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($otsManuales as $ot): ?>
                                    <tr>
                                        <td><?php echo $ot['codigo']; ?></td>
                                        <td><?php echo empty($ot['descripcion']) ? '<em class="text-muted">Sin descripción</em>' : htmlspecialchars($ot['descripcion']); ?></td>
                                        <td>
                                            <?php if ($ot['es_tiempo_muerto']): ?>
                                            <span class="badge bg-warning text-dark">Tiempo Muerto</span>
                                            <?php else: ?>
                                            <span class="badge bg-primary">Normal</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($ot['fecha_creacion'])); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info editar-ot" 
                                                    data-id="<?php echo $ot['id']; ?>"
                                                    data-codigo="<?php echo $ot['codigo']; ?>"
                                                    data-descripcion="<?php echo htmlspecialchars($ot['descripcion']); ?>"
                                                    data-tiempo-muerto="<?php echo $ot['es_tiempo_muerto']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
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

        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-chart-bar me-2"></i> Reporte de Tiempo por OT
                    </div>
                    <div class="card-body">
                        <form method="get" action="tiempo_ot.php" class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label for="ot_codigo" class="form-label">Seleccionar OT</label>
                                <select id="ot_codigo" name="ot_codigo" class="form-select" required>
                                    <option value="">Seleccionar OT...</option>
                                    <?php 
                                    // Combinar todas las OTs
                                    $todasOTs = [];
                                    
                                    // Agregar OTs de SQL Server
                                    foreach ($otsSQL as $ot) {
                                        $todasOTs[] = [
                                            'codigo' => $ot['codigo'],
                                            'nombre_equipo' => $ot['nombre_equipo'] ?? '',
                                            'es_tiempo_muerto' => false
                                        ];
                                    }
                                    
                                    // Agregar OTs manuales
                                    foreach ($otsManuales as $ot) {
                                        $todasOTs[] = [
                                            'codigo' => $ot['codigo'],
                                            'nombre_equipo' => $ot['descripcion'] ?? '',
                                            'es_tiempo_muerto' => $ot['es_tiempo_muerto']
                                        ];
                                    }
                                    
                                    // Ordenar por código
                                    usort($todasOTs, function($a, $b) {
                                        return strcmp($a['codigo'], $b['codigo']);
                                    });
                                    
                                    foreach ($todasOTs as $ot): 
                                    ?>
                                    <option value="<?php echo $ot['codigo']; ?>">
                                        <?php echo $ot['codigo']; ?>
                                        <?php if (!empty($ot['nombre_equipo'])): ?>
                                            - <?php echo htmlspecialchars($ot['nombre_equipo']); ?>
                                        <?php endif; ?>
                                        <?php echo $ot['es_tiempo_muerto'] ? ' (Tiempo Muerto)' : ''; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> Ver Reporte
                                </button>
                            </div>
                        </form>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Seleccione una OT para ver un reporte detallado del tiempo utilizado en ella.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar OT -->
    <div class="modal fade" id="modalEditarOT" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Editar Orden de Trabajo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" id="editar_id" name="id">
                        
                        <div class="mb-3">
                            <label for="editar_codigo" class="form-label">Código de OT</label>
                            <input type="text" id="editar_codigo" name="codigo" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="editar_descripcion" class="form-label">Descripción (opcional)</label>
                            <textarea id="editar_descripcion" name="descripcion" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="editar_es_tiempo_muerto" name="es_tiempo_muerto">
                            <label class="form-check-label" for="editar_es_tiempo_muerto">
                                Marcar como tiempo muerto
                            </label>
                            <div class="form-text text-muted">
                                Las OTs marcadas como tiempo muerto se mostrarán con un indicador especial en los reportes.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="actualizar_ot" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Botón para actualizar OTs desde SQL Server
            document.getElementById('btnActualizarOTS').addEventListener('click', function() {
                location.reload();
            });

            // Botones para editar OT manual
            document.querySelectorAll('.editar-ot').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const codigo = this.dataset.codigo;
                    const descripcion = this.dataset.descripcion;
                    const tiempoMuerto = this.dataset.tiempoMuerto === '1';
                    
                    document.getElementById('editar_id').value = id;
                    document.getElementById('editar_codigo').value = codigo;
                    document.getElementById('editar_descripcion').value = descripcion;
                    document.getElementById('editar_es_tiempo_muerto').checked = tiempoMuerto;
                    
                    const modal = new bootstrap.Modal(document.getElementById('modalEditarOT'));
                    modal.show();
                });
            });
        });
    </script>
</body>
</html>