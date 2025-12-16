<?php
// controllers/ReporteController.php - Controlador para gestión de reportes
require_once __DIR__ . '/../utils/SupervisorMapping.php';

class ReporteController extends BaseController {
    private $reporteModel;
    private $empleadoModel;
    
    public function __construct() {
        parent::__construct();
        $this->reporteModel = new Reporte($this->mysql);
        $this->empleadoModel = new Empleado($this->mysql);
    }
    
    /**
     * Obtener lista de reportes
     * GET /reportes
     */
    public function getReportes() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'supervisor_id' => null,
                'area' => null,
                'fecha' => null,
                'fecha_inicio' => null,
                'fecha_fin' => null,
                'page' => 1,
                'limit' => 50
            ]);
            
            // Validar rango de fechas
            if ($params['fecha_inicio'] && $params['fecha_fin']) {
                try {
                    $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
                } catch (InvalidArgumentException $e) {
                    return ApiResponse::validationError($e->getMessage());
                }
            }
            
            // ⭐ Expandir supervisor_id con duplicados si viene
            $supervisorIds = null;
            if (!empty($params['supervisor_id'])) {
                $supervisorIds = SupervisorMapping::getRelatedIds($this->mysql, (int)$params['supervisor_id']);
                error_log("SupervisorMapping (getReportes): ID={$params['supervisor_id']}, expandido=" . implode(',', $supervisorIds));
            }

            // Preparar filtros
            $filters = array_filter([
                'supervisor_ids' => $supervisorIds, // Cambio de singular a plural
                'area' => $params['area'],
                'fecha' => $params['fecha'],
                'fecha_inicio' => $params['fecha_inicio'],
                'fecha_fin' => $params['fecha_fin'],
                'limit' => min(100, max(1, (int)$params['limit'])),
                'offset' => (max(1, (int)$params['page']) - 1) * min(100, max(1, (int)$params['limit']))
            ]);

            $reportes = $this->reporteModel->getAll($filters);
            
            return ApiResponse::success($reportes, "Reportes obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo reportes", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo reportes");
        }
    }
    
    /**
     * Obtener reporte específico por ID
     * GET /reportes/{id}
     */
    public function getReporte($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de reporte inválido");
            }
            
            $reporte = $this->reporteModel->getById($id);
            
            if (!$reporte) {
                return ApiResponse::notFound("Reporte no encontrado");
            }
            
            return ApiResponse::success($reporte, "Reporte obtenido exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo reporte", [
                'reporte_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo reporte");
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
            
            // Limpiar datos
            $datos = $this->cleanInput($input);
            
            // Validaciones específicas del negocio
            $validationResult = $this->validateReporteBusinessRules($datos);
            if ($validationResult !== true) {
                return $validationResult;
            }
            
            // Crear reporte
            $resultado = $this->reporteModel->crear($datos);
            
            if ($resultado['success']) {
                // Obtener el reporte completo para retornarlo
                $reporteCompleto = $this->reporteModel->getById($resultado['id']);
                
                return ApiResponse::success(
                    $reporteCompleto, 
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
            return ApiResponse::serverError("Error interno al crear reporte: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar reporte existente
     * PUT /reportes/{id}
     */
    public function actualizarReporte($id) {
        try {
            $methodValidation = $this->validateMethod(['PUT']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de reporte inválido");
            }
            
            // Verificar que el reporte existe
            $reporteExistente = $this->reporteModel->getById($id);
            if (!$reporteExistente) {
                return ApiResponse::notFound("Reporte no encontrado");
            }
            
            $input = $this->getJsonInput();
            
            // Validar estructura del reporte
            if (!$this->validator->validateReporte($input)) {
                return ApiResponse::validationError(
                    "Datos del reporte inválidos", 
                    $this->validator->getErrors()
                );
            }
            
            // Limpiar datos
            $datos = $this->cleanInput($input);
            
            // Validaciones específicas del negocio
            $validationResult = $this->validateReporteBusinessRules($datos);
            if ($validationResult !== true) {
                return $validationResult;
            }
            
            // Actualizar reporte
            $resultado = $this->reporteModel->actualizar($id, $datos);
            
            if ($resultado['success']) {
                // Obtener el reporte actualizado
                $reporteActualizado = $this->reporteModel->getById($id);
                
                return ApiResponse::success(
                    $reporteActualizado,
                    "Reporte actualizado exitosamente"
                );
            } else {
                return ApiResponse::error("Error al actualizar reporte");
            }
            
        } catch (Exception $e) {
            $this->logError("Error actualizando reporte", [
                'reporte_id' => $id,
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error interno al actualizar reporte");
        }
    }
    
    /**
     * Eliminar reporte
     * DELETE /reportes/{id}
     */
    public function eliminarReporte($id) {
        try {
            $methodValidation = $this->validateMethod(['DELETE']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de reporte inválido");
            }
            
            // Verificar que el reporte existe
            $reporte = $this->reporteModel->getById($id);
            if (!$reporte) {
                return ApiResponse::notFound("Reporte no encontrado");
            }
            
            // Eliminar reporte
            $resultado = $this->reporteModel->eliminar($id);
            
            if ($resultado['success']) {
                return ApiResponse::success(
                    null,
                    "Reporte eliminado exitosamente"
                );
            } else {
                return ApiResponse::error("Error al eliminar reporte");
            }
            
        } catch (Exception $e) {
            $this->logError("Error eliminando reporte", [
                'reporte_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error interno al eliminar reporte");
        }
    }
    
    /**
     * Obtener resumen de reportes por período
     * GET /reportes/resumen
     */
    public function getResumen() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'fecha_inicio' => date('Y-m-01'), // Primer día del mes actual
                'fecha_fin' => date('Y-m-t'),     // Último día del mes actual
                'supervisor_id' => null,
                'area' => null
            ]);
            
            // Validar fechas
            try {
                $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
            } catch (InvalidArgumentException $e) {
                return ApiResponse::validationError($e->getMessage());
            }
            
            $resumen = $this->getResumenPorPeriodo(
                $params['fecha_inicio'],
                $params['fecha_fin'],
                $params['supervisor_id'],
                $params['area']
            );
            
            return ApiResponse::success($resumen, "Resumen obtenido exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo resumen", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo resumen");
        }
    }
    
    /**
     * Obtener reportes completos por múltiples supervisores
     * GET /reportes/completos?supervisor_ids=15,20,21
     */
    public function getReportesCompletos() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // Obtener parámetros
            $params = $this->getQueryParams([
                'supervisor_ids' => null,
                'fecha_inicio' => null,
                'fecha_fin' => null,
                'area' => null
            ]);
            
            // Validar que supervisor_ids sea obligatorio
            if (empty($params['supervisor_ids'])) {
                return ApiResponse::validationError("Parámetro supervisor_ids es obligatorio");
            }
            
            // Convertir string de IDs a array
            $supervisorIds = array_map('trim', explode(',', $params['supervisor_ids']));
            
            // Validar que todos los IDs sean numéricos
            foreach ($supervisorIds as $id) {
                if (!is_numeric($id) || intval($id) <= 0) {
                    return ApiResponse::validationError("Los supervisor_ids deben ser números válidos positivos");
                }
            }
            
            // Limitar a máximo 10 supervisores para evitar abuso
            if (count($supervisorIds) > 10) {
                return ApiResponse::validationError("Máximo 10 supervisor_ids permitidos por consulta");
            }
            
            // Convertir a enteros
            $supervisorIds = array_map('intval', $supervisorIds);

            // ⭐ EXPANSIÓN DINÁMICA: Interceptar y expandir IDs desde BD
            // Tomar el primer ID (siempre es el principal) y obtener duplicados
            $firstId = $supervisorIds[0];
            $supervisorIds = SupervisorMapping::getRelatedIds($this->mysql, $firstId);

            // Log para debugging (remover en producción)
            error_log("SupervisorMapping: ID recibido={$firstId}, IDs expandidos=" . implode(',', $supervisorIds));

            // Validar rango de fechas si se proporcionan
            if ($params['fecha_inicio'] && $params['fecha_fin']) {
                try {
                    $this->validateDateRange($params['fecha_inicio'], $params['fecha_fin']);
                } catch (InvalidArgumentException $e) {
                    return ApiResponse::validationError($e->getMessage());
                }
            }
            
            // Preparar filtros
            $filters = array_filter([
                'supervisor_ids' => $supervisorIds,
                'fecha_inicio' => $params['fecha_inicio'],
                'fecha_fin' => $params['fecha_fin'],
                'area' => $params['area']
            ], function($value) {
                return $value !== null && $value !== '';
            });
            
            // Obtener reportes completos
            $reportes = $this->reporteModel->getByMultipleSupervisores($filters);
            
            // Preparar respuesta
            $response = [
                'reportes' => $reportes,
                'total' => count($reportes),
                'supervisor_ids_consultados' => $supervisorIds,
                'filtros_aplicados' => $filters,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            return ApiResponse::success($response, "Reportes completos obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo reportes completos", [
                'params' => $params ?? null,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error interno del servidor al obtener reportes");
        }
    }
    
    /**
     * Validar reglas de negocio del reporte
     */
    private function validateReporteBusinessRules($datos) {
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
                
                // Validar tiempos razonables
                $tiempoTotal = ($detalle['tiempo_ordinario'] ?? 0) + ($detalle['tiempo_extra'] ?? 0);
                if ($tiempoTotal > 1440) { // 24 horas en minutos
                    return ApiResponse::validationError(
                        "El tiempo total por empleado no puede exceder 24 horas"
                    );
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
        
        // Validar demoras
        if (!empty($datos['demoras'])) {
            foreach ($datos['demoras'] as $demora) {
                if (!empty($demora['hora_inicio']) && !empty($demora['hora_final'])) {
                    if (!$this->validator->isValidTime($demora['hora_inicio']) || 
                        !$this->validator->isValidTime($demora['hora_final'])) {
                        return ApiResponse::validationError("Formato de hora inválido en demoras");
                    }
                }
            }
        }
        
        // Validar reparaciones
        if (!empty($datos['reparaciones'])) {
            $validationResult = $this->validateReparaciones($datos['reparaciones'], $datos['ots'] ?? []);
            if ($validationResult !== true) {
                return $validationResult;
            }
        }
        
        return true;
    }
    
    /**
     * Obtener resumen estadístico por período
     */
    private function getResumenPorPeriodo($fechaInicio, $fechaFin, $supervisorId = null, $area = null) {
        $whereConditions = ['r.fecha BETWEEN ? AND ?'];
        $params = [$fechaInicio, $fechaFin];
        
        if ($supervisorId) {
            $whereConditions[] = 'r.supervisor_id = ?';
            $params[] = $supervisorId;
        }
        
        if ($area) {
            $whereConditions[] = 'r.area = ?';
            $params[] = $area;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Resumen general
        $stmt = $this->mysql->prepare("
            SELECT 
                COUNT(DISTINCT r.id) as total_reportes,
                COUNT(DISTINCT r.supervisor_id) as supervisores_activos,
                COUNT(DISTINCT r.area) as areas_trabajadas,
                AVG(r.asistencia) as promedio_asistencia,
                SUM(r.asistencia) as total_asistencia
            FROM reportes r
            WHERE {$whereClause}
        ");
        
        $stmt->execute($params);
        $resumenGeneral = $stmt->fetch();
        
        // Resumen de horas
        $stmt = $this->mysql->prepare("
            SELECT 
                SUM(rd.tiempo_ordinario) as total_horas_ordinarias,
                SUM(rd.tiempo_extra) as total_horas_extra,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_horas,
                COUNT(DISTINCT rd.empleado_id) as empleados_trabajaron,
                COUNT(DISTINCT rd.ot_codigo) as ots_trabajadas
            FROM reporte_detalles rd
            INNER JOIN reportes r ON rd.reporte_id = r.id
            WHERE {$whereClause}
        ");
        
        $stmt->execute($params);
        $resumenHoras = $stmt->fetch();
        
        // Top áreas por reportes
        $stmt = $this->mysql->prepare("
            SELECT 
                r.area,
                COUNT(*) as total_reportes,
                AVG(r.asistencia) as promedio_asistencia
            FROM reportes r
            WHERE {$whereClause}
            GROUP BY r.area
            ORDER BY total_reportes DESC
            LIMIT 5
        ");
        
        $stmt->execute($params);
        $topAreas = $stmt->fetchAll();
        
        // Top supervisores por reportes
        $stmt = $this->mysql->prepare("
            SELECT 
                e.nombre_completo,
                e.ficha,
                COUNT(r.id) as total_reportes,
                AVG(r.asistencia) as promedio_asistencia
            FROM reportes r
            INNER JOIN empleados e ON r.supervisor_id = e.id
            WHERE {$whereClause}
            GROUP BY e.id, e.nombre_completo, e.ficha
            ORDER BY total_reportes DESC
            LIMIT 5
        ");
        
        $stmt->execute($params);
        $topSupervisores = $stmt->fetchAll();
        
        return [
            'periodo' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin
            ],
            'resumen_general' => $resumenGeneral,
            'resumen_horas' => $resumenHoras,
            'top_areas' => $topAreas,
            'top_supervisores' => $topSupervisores
        ];
    }
    
    /**
     * Validar reparaciones del reporte
     */
    private function validateReparaciones($reparaciones, $ots) {
        // Obtener códigos de OTs válidas para el reporte
        $codigosOTsValidas = [];
        if (!empty($ots)) {
            $codigosOTsValidas = array_column($ots, 'ot_codigo');
        }
        
        foreach ($reparaciones as $index => $reparacion) {
            // Validar que ot_codigo esté presente
            if (empty($reparacion['ot_codigo'])) {
                return ApiResponse::validationError("La reparación en posición {$index} debe tener un código de OT");
            }
            
            // Validar que la OT exista en el reporte
            if (!empty($codigosOTsValidas) && !in_array($reparacion['ot_codigo'], $codigosOTsValidas)) {
                return ApiResponse::validationError(
                    "La OT '{$reparacion['ot_codigo']}' en reparaciones no existe en las OTs del reporte"
                );
            }
            
            // Validar tiempo_reparacion
            if (!isset($reparacion['tiempo_reparacion']) || !is_numeric($reparacion['tiempo_reparacion'])) {
                return ApiResponse::validationError(
                    "La reparación para OT '{$reparacion['ot_codigo']}' debe tener un tiempo_reparacion numérico"
                );
            }
            
            $tiempoReparacion = (int)$reparacion['tiempo_reparacion'];
            if ($tiempoReparacion <= 0) {
                return ApiResponse::validationError(
                    "El tiempo_reparacion debe ser mayor a 0 para la OT '{$reparacion['ot_codigo']}'"
                );
            }
            
            if ($tiempoReparacion > 1440) { // 24 horas en minutos
                return ApiResponse::validationError(
                    "El tiempo_reparacion no puede exceder 1440 minutos (24 horas) para la OT '{$reparacion['ot_codigo']}'"
                );
            }
            
            // Validar descripción (opcional, pero si existe debe tener longitud válida)
            if (isset($reparacion['descripcion']) && strlen($reparacion['descripcion']) > 1000) {
                return ApiResponse::validationError(
                    "La descripción de la reparación para OT '{$reparacion['ot_codigo']}' no puede exceder 1000 caracteres"
                );
            }
        }
        
        return true;
    }
}