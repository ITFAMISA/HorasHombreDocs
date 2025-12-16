<?php
// controllers/EmpleadoController.php - Controlador para gestión de empleados
class EmpleadoController extends BaseController {
    private $empleadoModel;
    
    public function __construct() {
        parent::__construct();
        $this->empleadoModel = new Empleado($this->mysql);
    }
    
    /**
     * Obtener lista de empleados
     * GET /empleados
     */
    public function getEmpleados() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'tipo' => null,           // supervisor, operador
                'search' => '',           // búsqueda por nombre o ficha
                'puesto' => null,         // filtro por puesto
                'page' => 1,
                'limit' => 50
            ]);
            
            // Preparar filtros
            $filters = array_filter([
                'tipo' => $params['tipo'],
                'search' => $params['search'],
                'puesto' => $params['puesto']
            ]);
            
            $empleados = $this->empleadoModel->getAll($filters);
            
            // Si se solicita paginación
            if (isset($params['page']) && $params['page'] > 1) {
                $page = max(1, (int)$params['page']);
                $limit = min(100, max(1, (int)$params['limit']));
                $offset = ($page - 1) * $limit;
                
                $empleadosPaginados = array_slice($empleados, $offset, $limit);
                $total = count($empleados);
                
                return ApiResponse::paginated(
                    $empleadosPaginados,
                    $total,
                    $page,
                    $limit,
                    "Empleados obtenidos exitosamente"
                );
            }
            
            return ApiResponse::success($empleados, "Empleados obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo empleados", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo empleados");
        }
    }
    
    /**
     * Obtener empleado específico por ID
     * GET /empleados/{id}
     */
    public function getEmpleado($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de empleado inválido");
            }
            
            $empleado = $this->empleadoModel->getById($id);
            
            if (!$empleado) {
                return ApiResponse::notFound("Empleado no encontrado");
            }
            
            // Agregar información adicional si es supervisor
            if ($empleado['tipo'] === 'supervisor') {
                $empleado['cuadrilla'] = $this->getCuadrillaInfo($id);
            }
            
            return ApiResponse::success($empleado, "Empleado obtenido exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo empleado", [
                'empleado_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo empleado");
        }
    }
    
    /**
     * Buscar empleados
     * GET /empleados/search
     */
    public function buscarEmpleados() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'q' => '',               // término de búsqueda
                'tipo' => null,          // filtro por tipo
                'limit' => 20
            ]);
            
            if (empty($params['q'])) {
                return ApiResponse::validationError("Parámetro de búsqueda 'q' es requerido");
            }
            
            $empleados = $this->empleadoModel->search($params['q'], $params['tipo']);
            
            // Limitar resultados
            $limit = min(50, max(1, (int)$params['limit']));
            $empleados = array_slice($empleados, 0, $limit);
            
            return ApiResponse::success($empleados, "Búsqueda completada exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error en búsqueda de empleados", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error en búsqueda de empleados");
        }
    }
    
    /**
     * Obtener estadísticas de un empleado
     * GET /empleados/{id}/estadisticas
     */
    public function getEstadisticasEmpleado($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de empleado inválido");
            }
            
            // Verificar que el empleado existe
            $empleado = $this->empleadoModel->getById($id);
            if (!$empleado) {
                return ApiResponse::notFound("Empleado no encontrado");
            }
            
            $params = $this->getQueryParams([
                'fecha_inicio' => date('Y-m-01'), // Primer día del mes actual
                'fecha_fin' => date('Y-m-t')      // Último día del mes actual
            ]);
            
            // Validar fechas
            try {
                $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
            } catch (InvalidArgumentException $e) {
                return ApiResponse::validationError($e->getMessage());
            }
            
            $estadisticas = $this->empleadoModel->getHorasEstadisticas(
                $id,
                $params['fecha_inicio'],
                $params['fecha_fin']
            );
            
            if (!$estadisticas) {
                $estadisticas = [
                    'empleado' => $empleado,
                    'total_ordinario' => 0,
                    'total_extra' => 0,
                    'total_general' => 0,
                    'dias_trabajados' => 0,
                    'ots_trabajadas' => 0,
                    'promedio_diario' => 0,
                    'porcentaje_extra' => 0
                ];
            }
            
            $response = [
                'empleado' => $empleado,
                'estadisticas' => $estadisticas,
                'periodo' => [
                    'fecha_inicio' => $params['fecha_inicio'],
                    'fecha_fin' => $params['fecha_fin']
                ]
            ];
            
            return ApiResponse::success($response, "Estadísticas obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo estadísticas del empleado", [
                'empleado_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo estadísticas");
        }
    }
    
    /**
     * Obtener top empleados por horas trabajadas
     * GET /empleados/top-horas
     */
    public function getTopEmpleadosPorHoras() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'fecha_inicio' => date('Y-m-01'),
                'fecha_fin' => date('Y-m-t'),
                'limite' => 10
            ]);
            
            // Validar fechas
            try {
                $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
            } catch (InvalidArgumentException $e) {
                return ApiResponse::validationError($e->getMessage());
            }
            
            $limite = min(50, max(1, (int)$params['limite']));
            
            $topEmpleados = $this->empleadoModel->getTopEmpleadosPorHoras(
                $params['fecha_inicio'],
                $params['fecha_fin'],
                $limite
            );
            
            $response = [
                'empleados' => $topEmpleados,
                'periodo' => [
                    'fecha_inicio' => $params['fecha_inicio'],
                    'fecha_fin' => $params['fecha_fin']
                ],
                'limite' => $limite
            ];
            
            return ApiResponse::success($response, "Top empleados obtenido exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo top empleados", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo top empleados");
        }
    }
    
    /**
     * Obtener empleados disponibles para asignar a cuadrilla
     * GET /empleados/disponibles
     */
    public function getEmpleadosDisponibles() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'cuadrilla_id' => null,
                'tipo' => 'operador'
            ]);
            
            $empleados = $this->empleadoModel->getDisponibles(
                $params['cuadrilla_id'],
                $params['tipo']
            );
            
            return ApiResponse::success($empleados, "Empleados disponibles obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo empleados disponibles", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo empleados disponibles");
        }
    }
    
    /**
     * Obtener información de cuadrilla para un supervisor
     */
    private function getCuadrillaInfo($supervisorId) {
        try {
            $stmt = $this->mysql->prepare("
                SELECT 
                    c.id,
                    c.nombre,
                    COUNT(cm.empleado_id) as total_miembros
                FROM cuadrillas c
                LEFT JOIN cuadrilla_miembros cm ON c.id = cm.cuadrilla_id
                WHERE c.supervisor_id = ?
                GROUP BY c.id, c.nombre
            ");
            
            $stmt->execute([$supervisorId]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo info de cuadrilla", [
                'supervisor_id' => $supervisorId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
}