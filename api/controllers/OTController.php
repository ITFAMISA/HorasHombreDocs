<?php
// controllers/OTController.php - Controlador para gestión de Órdenes de Trabajo
class OTController extends BaseController {
    private $otModel;
    
    public function __construct() {
        parent::__construct();
        $this->otModel = new OT($this->mysql, $this->getSQLServerConnection());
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
                'tipo' => 'todas', // todas, manuales, sqlserver, tiempo_muerto
                'limit' => 100
            ]);
            
            $limit = min(500, max(1, (int)$params['limit']));
            
            switch ($params['tipo']) {
                case 'manuales':
                    $ots = $this->otModel->getManuales($params['search']);
                    break;
                case 'sqlserver':
                    $ots = $this->otModel->getFromSQLServer($params['search']);
                    break;
                case 'tiempo_muerto':
                    $ots = $this->otModel->getTiempoMuerto();
                    break;
                default:
                    $ots = $this->otModel->getAll($params['search']);
            }
            
            // Limitar resultados
            $ots = array_slice($ots, 0, $limit);
            
            $response = [
                'ots' => $ots,
                'total' => count($ots),
                'filtros_aplicados' => [
                    'search' => $params['search'],
                    'tipo' => $params['tipo'],
                    'limit' => $limit
                ]
            ];
            
            return ApiResponse::success($response, "OTs obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo OTs", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo OTs");
        }
    }
    
    /**
     * Obtener OTs desde SQL Server
     * GET /ots/sqlserver
     */
    public function getFromSQLServer() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'search' => '',
                'limit' => 100
            ]);
            
            $ots = $this->otModel->getFromSQLServer($params['search']);
            
            // Limitar resultados
            $limit = min(500, max(1, (int)$params['limit']));
            $ots = array_slice($ots, 0, $limit);
            
            return ApiResponse::success($ots, "OTs de SQL Server obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo OTs de SQL Server", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo OTs de SQL Server");
        }
    }
    
    /**
     * Obtener OTs manuales
     * GET /ots/manuales
     */
    public function getManuales() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'search' => '',
                'incluir_tiempo_muerto' => true
            ]);
            
            $ots = $this->otModel->getManuales($params['search']);
            
            // Filtrar tiempo muerto si se solicita
            if (!$params['incluir_tiempo_muerto']) {
                $ots = array_filter($ots, function($ot) {
                    return !$ot['es_tiempo_muerto'];
                });
            }
            
            return ApiResponse::success($ots, "OTs manuales obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo OTs manuales", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo OTs manuales");
        }
    }
    
    /**
     * Obtener OTs de tiempo muerto
     * GET /ots/tiempo-muerto
     */
    public function getTiempoMuerto() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $ots = $this->otModel->getTiempoMuerto();
            
            return ApiResponse::success($ots, "OTs de tiempo muerto obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo OTs de tiempo muerto", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo OTs de tiempo muerto");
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
            
            $codigo = strtoupper($this->cleanInput($input['codigo']));
            $descripcion = $this->cleanInput($input['descripcion'] ?? '');
            $esTiempoMuerto = isset($input['es_tiempo_muerto']) ? (bool)$input['es_tiempo_muerto'] : false;
            
            // Validar formato del código
            if (!preg_match('/^[A-Z0-9\-_]+$/', $codigo)) {
                return ApiResponse::validationError("El código de OT solo puede contener letras, números, guiones y guiones bajos");
            }
            
            $resultado = $this->otModel->crearManual($codigo, $descripcion, $esTiempoMuerto);
            
            return ApiResponse::success(
                ['id' => $resultado['id'], 'codigo' => $codigo], 
                $resultado['message'],
                201
            );
            
        } catch (Exception $e) {
            $this->logError("Error creando OT manual", [
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            
            // Manejo específico de errores de duplicados
            if (strpos($e->getMessage(), 'ya existe') !== false) {
                return ApiResponse::validationError($e->getMessage());
            }
            
            return ApiResponse::serverError("Error creando OT manual: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar OT manual
     * PUT /ots/manual/{id}
     */
    public function actualizarOTManual($id) {
        try {
            $methodValidation = $this->validateMethod(['PUT']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de OT manual inválido");
            }
            
            $input = $this->getJsonInput();
            
            $datos = [
                'descripcion' => $this->cleanInput($input['descripcion'] ?? ''),
                'es_tiempo_muerto' => isset($input['es_tiempo_muerto']) ? (bool)$input['es_tiempo_muerto'] : false
            ];
            
            $resultado = $this->otModel->actualizarManual($id, $datos);
            
            return ApiResponse::success(null, $resultado['message']);
            
        } catch (Exception $e) {
            $this->logError("Error actualizando OT manual", [
                'ot_id' => $id,
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            
            if (strpos($e->getMessage(), 'no encontrada') !== false) {
                return ApiResponse::notFound($e->getMessage());
            }
            
            return ApiResponse::serverError("Error actualizando OT manual: " . $e->getMessage());
        }
    }
    
    /**
     * Desactivar OT manual
     * DELETE /ots/manual/{id}
     */
    public function desactivarOTManual($id) {
        try {
            $methodValidation = $this->validateMethod(['DELETE']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de OT manual inválido");
            }
            
            $resultado = $this->otModel->desactivarManual($id);
            
            return ApiResponse::success(null, $resultado['message']);
            
        } catch (Exception $e) {
            $this->logError("Error desactivando OT manual", [
                'ot_id' => $id,
                'error' => $e->getMessage()
            ]);
            
            if (strpos($e->getMessage(), 'no encontrada') !== false) {
                return ApiResponse::notFound($e->getMessage());
            }
            
            return ApiResponse::serverError("Error desactivando OT manual: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener detalle de una OT específica
     * GET /ots/{codigo}
     */
    public function getDetalleOT($codigo) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (empty($codigo)) {
                return ApiResponse::validationError("Código de OT requerido");
            }
            
            $codigo = strtoupper($this->cleanInput($codigo));
            $detalle = $this->otModel->getDetalle($codigo);
            
            if (!$detalle) {
                return ApiResponse::notFound("OT no encontrada");
            }
            
            return ApiResponse::success($detalle, "Detalle de OT obtenido exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo detalle de OT", [
                'codigo' => $codigo,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo detalle de OT");
        }
    }
    
    /**
     * Obtener estadísticas de uso de OTs
     * GET /ots/estadisticas
     */
    public function getEstadisticasUso() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'fecha_inicio' => date('Y-m-01'),
                'fecha_fin' => date('Y-m-t'),
                'limit' => 20
            ]);
            
            // Validar fechas
            try {
                $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
            } catch (InvalidArgumentException $e) {
                return ApiResponse::validationError($e->getMessage());
            }
            
            $estadisticas = $this->otModel->getEstadisticasUso(
                $params['fecha_inicio'],
                $params['fecha_fin']
            );
            
            // Limitar resultados
            $limit = min(100, max(1, (int)$params['limit']));
            $estadisticas = array_slice($estadisticas, 0, $limit);
            
            // Formatear tiempos
            foreach ($estadisticas as &$ot) {
                $ot['tiempo_total_formatted'] = $this->formatTime($ot['tiempo_total']);
                $ot['tiempo_promedio_formatted'] = $this->formatTime($ot['tiempo_promedio']);
            }
            
            $response = [
                'estadisticas' => $estadisticas,
                'periodo' => [
                    'fecha_inicio' => $params['fecha_inicio'],
                    'fecha_fin' => $params['fecha_fin']
                ],
                'total_ots' => count($estadisticas)
            ];
            
            return ApiResponse::success($response, "Estadísticas de uso obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo estadísticas de OTs", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo estadísticas de OTs");
        }
    }
    
    /**
     * Obtener OTs más utilizadas
     * GET /ots/mas-utilizadas
     */
    public function getMasUtilizadas() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'fecha_inicio' => null,
                'fecha_fin' => null,
                'limite' => 10
            ]);
            
            // Validar fechas si se proporcionan
            if ($params['fecha_inicio'] && $params['fecha_fin']) {
                try {
                    $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
                } catch (InvalidArgumentException $e) {
                    return ApiResponse::validationError($e->getMessage());
                }
            }
            
            $limite = min(50, max(1, (int)$params['limite']));
            
            $otsMasUtilizadas = $this->otModel->getMasUtilizadas(
                $limite,
                $params['fecha_inicio'],
                $params['fecha_fin']
            );
            
            // Formatear tiempos
            foreach ($otsMasUtilizadas as &$ot) {
                $ot['tiempo_total_formatted'] = $this->formatTime($ot['tiempo_total']);
            }
            
            $response = [
                'ots' => $otsMasUtilizadas,
                'periodo' => $params['fecha_inicio'] && $params['fecha_fin'] ? [
                    'fecha_inicio' => $params['fecha_inicio'],
                    'fecha_fin' => $params['fecha_fin']
                ] : null,
                'limite' => $limite
            ];
            
            return ApiResponse::success($response, "OTs más utilizadas obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo OTs más utilizadas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo OTs más utilizadas");
        }
    }
    
    /**
     * Buscar OTs
     * GET /ots/search
     */
    public function buscarOTs() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'q' => '',
                'limit' => 50
            ]);
            
            if (empty($params['q'])) {
                return ApiResponse::validationError("Parámetro de búsqueda 'q' es requerido");
            }
            
            $limite = min(100, max(1, (int)$params['limit']));
            $ots = $this->otModel->buscar($params['q'], $limite);
            
            return ApiResponse::success($ots, "Búsqueda de OTs completada exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error en búsqueda de OTs", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error en búsqueda de OTs");
        }
    }
}