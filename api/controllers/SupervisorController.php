<?php
// controllers/SupervisorController.php - Controlador específico para funcionalidades de supervisor
class SupervisorController extends BaseController {
    private $empleadoModel;
    private $reporteModel;
    private $otModel;
    
    public function __construct() {
        parent::__construct();
        $this->empleadoModel = new Empleado($this->mysql);
        $this->reporteModel = new Reporte($this->mysql);
        $this->otModel = new OT($this->mysql, $this->getSQLServerConnection());
    }
    
    /**
     * Obtener lista de supervisores
     * GET /supervisores
     */
    public function getSupervisores() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            // Obtener solo supervisores con cuadrillas activas
            $stmt = $this->mysql->prepare("
                SELECT DISTINCT
                    e.id,
                    e.ficha,
                    e.nombres,
                    e.apellido_paterno,
                    e.apellido_materno,
                    e.nombre_completo,
                    e.puesto,
                    e.tipo,
                    e.fecha_ingreso,
                    e.estatus,
                    c.id as cuadrilla_id,
                    c.nombre as cuadrilla_nombre
                FROM empleados e
                INNER JOIN cuadrillas c ON e.id = c.supervisor_id
                WHERE e.tipo = 'supervisor'
                    AND e.estatus = 'A'
                    AND c.estatus = 'A'
                ORDER BY e.nombre_completo ASC
            ");

            $stmt->execute();
            $supervisores = $stmt->fetchAll();

            return ApiResponse::success($supervisores, "Supervisores obtenidos exitosamente");

        } catch (Exception $e) {
            $this->logError("Error obteniendo supervisores", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo supervisores");
        }
    }
    
    /**
     * Obtener cuadrilla de un supervisor
     * GET /supervisores/{id}/cuadrilla
     */
    public function getCuadrilla($supervisorId) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$supervisorId || !is_numeric($supervisorId)) {
                return ApiResponse::validationError("ID de supervisor inválido");
            }
            
            // Verificar que el supervisor existe
            $supervisor = $this->empleadoModel->getById($supervisorId);
            if (!$supervisor) {
                return ApiResponse::notFound("Supervisor no encontrado");
            }
            
            if ($supervisor['tipo'] !== 'supervisor') {
                return ApiResponse::validationError("El empleado especificado no es supervisor");
            }
            
            // Obtener miembros de la cuadrilla
            $cuadrilla = $this->empleadoModel->getByCuadrilla($supervisorId);
            
            $response = [
                'supervisor' => $supervisor,
                'miembros' => $cuadrilla,
                'total_miembros' => count($cuadrilla)
            ];
            
            return ApiResponse::success($response, "Cuadrilla obtenida exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo cuadrilla", [
                'supervisor_id' => $supervisorId,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo cuadrilla");
        }
    }
    
    /**
     * Crear nuevo reporte
     * POST /reportes
     */
    public function crearReporte() {
        try {
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $input = $this->getJsonInput();
            
            // Validar estructura del reporte
            if (!$this->validator->validateReporte($input)) {
                return ApiResponse::validationError(
                    "Datos del reporte inválidos", 
                    $this->validator->getErrors()
                );
            }
            
            // Limpiar datos de entrada
            $datos = $this->cleanInput($input);
            
            // Validaciones adicionales específicas del negocio
            $validationResult = $this->validateReporteData($datos);
            if ($validationResult !== true) {
                return $validationResult;
            }
            
            // Crear reporte
            $resultado = $this->reporteModel->crear($datos);
            
            if ($resultado['success']) {
                return ApiResponse::success(
                    ['id' => $resultado['id']], 
                    "Reporte creado exitosamente",
                    201
                );
            } else {
                return ApiResponse::error("Error al crear reporte");
            }
            
        } catch (Exception $e) {
            $this->logError("Error creando reporte", [
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error interno al crear reporte");
        }
    }
    
    /**
     * Obtener reportes de un supervisor
     * GET /supervisores/{id}/reportes
     */
    public function getReportesSupervisor($supervisorId) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$supervisorId || !is_numeric($supervisorId)) {
                return ApiResponse::validationError("ID de supervisor inválido");
            }
            
            // Parámetros de consulta
            $params = $this->getQueryParams([
                'fecha_inicio' => null,
                'fecha_fin' => null,
                'page' => 1,
                'limit' => 50
            ]);
            
            // Validar rango de fechas si se proporciona
            if ($params['fecha_inicio'] && $params['fecha_fin']) {
                try {
                    $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
                } catch (InvalidArgumentException $e) {
                    return ApiResponse::validationError($e->getMessage());
                }
            }
            
            // Obtener reportes
            $reportes = $this->reporteModel->getBySupervisor(
                $supervisorId,
                $params['fecha_inicio'],
                $params['fecha_fin']
            );
            
            // Agregar información adicional a cada reporte
            foreach ($reportes as &$reporte) {
                $reporte['totales'] = $this->reporteModel->calcularTotales($reporte['id']);
            }
            
            return ApiResponse::success($reportes, "Reportes obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo reportes del supervisor", [
                'supervisor_id' => $supervisorId,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo reportes");
        }
    }
    
    /**
     * Obtener empleados operadores para la cuadrilla
     * GET /operadores
     */
    public function getOperadores() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'search' => '',
                'cuadrilla_id' => null,
                'disponibles_solo' => false
            ]);
            
            if ($params['disponibles_solo'] && $params['cuadrilla_id']) {
                $operadores = $this->empleadoModel->getDisponibles($params['cuadrilla_id'], 'operador');
            } else {
                $operadores = $this->empleadoModel->search($params['search'], 'operador');
            }
            
            return ApiResponse::success($operadores, "Operadores obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo operadores", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo operadores");
        }
    }
    
    /**
     * Obtener todas las OTs disponibles
     * GET /ots
     */
    public function getOTs() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'search' => '',
                'solo_tiempo_muerto' => false
            ]);
            
            if ($params['solo_tiempo_muerto']) {
                $ots = $this->otModel->getTiempoMuerto();
            } else {
                $ots = $this->otModel->getAll($params['search']);
            }
            
            return ApiResponse::success($ots, "OTs obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo OTs", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo OTs");
        }
    }
    
    /**
     * Crear OT manual
     * POST /ots/manual
     */
    public function crearOTManual() {
        try {
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $input = $this->getJsonInput();
            
            // Validar campos requeridos
            $this->validateRequired($input, ['codigo']);
            
            $codigo = $this->cleanInput($input['codigo']);
            $descripcion = $this->cleanInput($input['descripcion'] ?? '');
            $esTiempoMuerto = isset($input['es_tiempo_muerto']) ? (bool)$input['es_tiempo_muerto'] : false;
            
            $resultado = $this->otModel->crearManual($codigo, $descripcion, $esTiempoMuerto);
            
            return ApiResponse::success(
                ['id' => $resultado['id']], 
                $resultado['message'],
                201
            );
            
        } catch (Exception $e) {
            $this->logError("Error creando OT manual", [
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error creando OT manual: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener áreas de trabajo disponibles
     * GET /config/areas
     */
    public function getAreas() {
        try {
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
            
            return ApiResponse::success($areas, "Áreas obtenidas exitosamente");
            
        } catch (Exception $e) {
            return ApiResponse::serverError("Error obteniendo áreas");
        }
    }
    
    /**
     * Obtener tipos de demora disponibles
     * GET /config/tipos-demora
     */
    public function getTiposDemora() {
        try {
            $tipos = [
                'Máquina',
                'Herramienta',
                'Material',
                'Dibujo',
                'Servicio',
                'Otro'
            ];
            
            return ApiResponse::success($tipos, "Tipos de demora obtenidos exitosamente");
            
        } catch (Exception $e) {
            return ApiResponse::serverError("Error obteniendo tipos de demora");
        }
    }
    
    /**
     * Validar datos específicos del reporte
     */
    private function validateReporteData($datos) {
        // Validar que el supervisor existe y es del tipo correcto
        $supervisor = $this->empleadoModel->getById($datos['supervisor_id']);
        if (!$supervisor) {
            return ApiResponse::validationError("Supervisor no encontrado");
        }
        
        if ($supervisor['tipo'] !== 'supervisor') {
            return ApiResponse::validationError("El empleado especificado no es supervisor");
        }
        
        // Validar empleados en los detalles
        if (!empty($datos['detalles'])) {
            foreach ($datos['detalles'] as $detalle) {
                if (!$this->empleadoModel->exists($detalle['empleado_id'])) {
                    return ApiResponse::validationError(
                        "Empleado ID {$detalle['empleado_id']} no existe o no está activo"
                    );
                }
                
                // Validar tiempos
                if ($detalle['tiempo_ordinario'] < 0 || $detalle['tiempo_extra'] < 0) {
                    return ApiResponse::validationError("Los tiempos no pueden ser negativos");
                }
                
                if (($detalle['tiempo_ordinario'] + $detalle['tiempo_extra']) > 1440) { // 24 horas
                    return ApiResponse::validationError("El tiempo total por empleado no puede exceder 24 horas");
                }
            }
        }
        
        // Validar porcentajes de OTs
        if (!empty($datos['ots'])) {
            foreach ($datos['ots'] as $ot) {
                if ($ot['porcentaje_avance'] < 0 || $ot['porcentaje_avance'] > 100) {
                    return ApiResponse::validationError(
                        "El porcentaje de avance debe estar entre 0 y 100"
                    );
                }
            }
        }
        
        return true;
    }
}