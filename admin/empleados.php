<?php
// admin/empleados.php
require_once '../includes/functions.php';

// Inicializar variables
$mensaje = '';
$tipoMensaje = '';

// Procesar formulario de importación
if (isset($_POST['importar_json'])) {
    $resultado = importarEmpleadosDesdeJSON('C:\Auths\DatosEmpleados.json');
    
    if ($resultado['status']) {
        $tipoMensaje = 'success';
        $mensaje = "Se importaron {$resultado['total']} empleados correctamente.";
        
        if (!empty($resultado['errores'])) {
            $mensaje .= " Hubo " . count($resultado['errores']) . " errores.";
        }
    } else {
        $tipoMensaje = 'danger';
        $mensaje = "Error al importar: " . $resultado['message'];
    }
}

// Filtrar empleados
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
$resultadoEmpleados = obtenerEmpleados($filtro);
$empleados = $resultadoEmpleados['status'] ? $resultadoEmpleados['data'] : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Empleados - FAMI</title>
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
                    <h1><i class="fas fa-users me-2"></i> Gestión de Empleados</h1>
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
                        <i class="fas fa-file-import me-2"></i> Importar Empleados
                    </div>
                    <div class="card-body">
                        <form method="post" action="">
                            <p>Importar empleados desde el archivo JSON ubicado en:</p>
                            <p class="text-muted"><code>C:\Auths\DatosEmpleados.json</code></p>
                            
                            <button type="submit" name="importar_json" class="btn btn-primary">
                                <i class="fas fa-file-import me-1"></i> Importar Datos
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-user-plus me-2"></i> Agregar Empleado
                    </div>
                    <div class="card-body">
                        <p>Agregar un nuevo empleado manualmente al sistema:</p>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalEmpleado">
                            <i class="fas fa-user-plus me-1"></i> Nuevo Empleado
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-white">
                        <i class="fas fa-list me-2"></i> Lista de Empleados
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <form method="get" action="" class="d-flex">
                                    <input type="text" name="filtro" class="form-control me-2" placeholder="Buscar por ficha o nombre" value="<?php echo htmlspecialchars($filtro); ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Ficha</th>
                                        <th>Nombre</th>
                                        <th>Puesto</th>
                                        <th>Estatus</th>
                                        <th>Tipo</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($empleados)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No se encontraron empleados</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($empleados as $empleado): ?>
                                        <tr>
                                            <td><?php echo $empleado['ficha']; ?></td>
                                            <td><?php echo htmlspecialchars($empleado['nombre_completo']); ?></td>
                                            <td><?php echo htmlspecialchars($empleado['puesto']); ?></td>
                                            <td>
                                                <?php if ($empleado['estatus'] == 'A'): ?>
                                                <span class="badge bg-success">Activo</span>
                                                <?php else: ?>
                                                <span class="badge bg-danger">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($empleado['tipo'] == 'supervisor'): ?>
                                                <span class="badge bg-primary">Supervisor</span>
                                                <?php else: ?>
                                                <span class="badge bg-secondary">Operador</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info editar-empleado" 
                                                        data-id="<?php echo $empleado['id']; ?>"
                                                        data-ficha="<?php echo $empleado['ficha']; ?>"
                                                        data-nombres="<?php echo htmlspecialchars($empleado['nombres']); ?>"
                                                        data-apellido-paterno="<?php echo htmlspecialchars($empleado['apellido_paterno']); ?>"
                                                        data-apellido-materno="<?php echo htmlspecialchars($empleado['apellido_materno']); ?>"
                                                        data-fecha-ingreso="<?php echo $empleado['fecha_ingreso']; ?>"
                                                        data-estatus="<?php echo $empleado['estatus']; ?>"
                                                        data-puesto="<?php echo htmlspecialchars($empleado['puesto']); ?>"
                                                        data-tipo="<?php echo $empleado['tipo']; ?>">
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

    <!-- Modal para agregar/editar empleado -->
    <div class="modal fade" id="modalEmpleado" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="tituloModal">Nuevo Empleado</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEmpleado" method="post" action="guardar_empleado.php">
                    <div class="modal-body">
                        <input type="hidden" id="empleado_id" name="id">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="ficha" class="form-label">Ficha</label>
                                <input type="number" id="ficha" name="ficha" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="fecha_ingreso" class="form-label">Fecha Ingreso</label>
                                <input type="date" id="fecha_ingreso" name="fecha_ingreso" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nombres" class="form-label">Nombres</label>
                            <input type="text" id="nombres" name="nombres" class="form-control" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="apellido_paterno" class="form-label">Apellido Paterno</label>
                                <input type="text" id="apellido_paterno" name="apellido_paterno" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="apellido_materno" class="form-label">Apellido Materno</label>
                                <input type="text" id="apellido_materno" name="apellido_materno" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="puesto" class="form-label">Puesto</label>
                                <input type="text" id="puesto" name="puesto" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="estatus" class="form-label">Estatus</label>
                                <select id="estatus" name="estatus" class="form-select">
                                    <option value="A">Activo</option>
                                    <option value="I">Inactivo</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="tipo" class="form-label">Tipo</label>
                            <select id="tipo" name="tipo" class="form-select">
                                <option value="operador">Operador</option>
                                <option value="supervisor">Supervisor</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Manejar botones de editar
            document.querySelectorAll('.editar-empleado').forEach(btn => {
                btn.addEventListener('click', function() {
                    const modal = document.getElementById('modalEmpleado');
                    const titulo = modal.querySelector('.modal-title');
                    
                    // Cambiar título del modal
                    titulo.textContent = 'Editar Empleado';
                    
                    // Llenar el formulario con los datos del empleado
                    document.getElementById('empleado_id').value = this.dataset.id;
                    document.getElementById('ficha').value = this.dataset.ficha;
                    document.getElementById('nombres').value = this.dataset.nombres;
                    document.getElementById('apellido_paterno').value = this.dataset.apellidoPaterno;
                    document.getElementById('apellido_materno').value = this.dataset.apellidoMaterno;
                    document.getElementById('fecha_ingreso').value = this.dataset.fechaIngreso;
                    document.getElementById('estatus').value = this.dataset.estatus;
                    document.getElementById('puesto').value = this.dataset.puesto;
                    document.getElementById('tipo').value = this.dataset.tipo;
                    
                    // Mostrar el modal
                    const modalInstance = new bootstrap.Modal(modal);
                    modalInstance.show();
                });
            });
            
            // Resetear el formulario cuando se cierra el modal
            const modalEmpleado = document.getElementById('modalEmpleado');
            modalEmpleado.addEventListener('hidden.bs.modal', function() {
                document.getElementById('formEmpleado').reset();
                document.getElementById('empleado_id').value = '';
                document.querySelector('.modal-title').textContent = 'Nuevo Empleado';
            });
        });
    </script>
</body>
</html>