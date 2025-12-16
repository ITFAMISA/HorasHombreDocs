<?php
// controllers/CuadrillaController.php - Controlador para gestión de cuadrillas
class CuadrillaController extends BaseController {
    private $empleadoModel;
    
    public function __construct() {
        parent::__construct();
        $this->empleadoModel = new Empleado($this->mysql);
    }
    
    /**
     * Obtener todas las cuadrillas
     * GET /cuadrillas
     */
    public function getCuadrillas() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $params = $this->getQueryParams([
                'supervisor_id' => null,
                'incluir_miembros' => false
            ]);
            
            $query = "
                SELECT 
                    c.id,
                    c.nombre,
                    c.supervisor_id,
                    c.fecha_creacion,
                    e.nombre_completo as supervisor_nombre,
                    e.ficha as supervisor_ficha,
                    COUNT(cm.empleado_id) as total_miembros
                FROM cuadrillas c
                INNER JOIN empleados e ON c.supervisor_id = e.id
                LEFT JOIN cuadrilla_miembros cm ON c.id = cm.cuadrilla_id
            ";
            
            $whereConditions = ["e.estatus = 'A'", "c.estatus = 'A'"];
            $queryParams = [];

            if ($params['supervisor_id']) {
                $whereConditions[] = "c.supervisor_id = ?";
                $queryParams[] = $params['supervisor_id'];
            }
            
            $query .= " WHERE " . implode(' AND ', $whereConditions);
            $query .= " GROUP BY c.id, c.nombre, c.supervisor_id, c.fecha_creacion, e.nombre_completo, e.ficha";
            $query .= " ORDER BY c.nombre ASC";
            
            $stmt = $this->mysql->prepare($query);
            $stmt->execute($queryParams);
            $cuadrillas = $stmt->fetchAll();
            
            // Incluir miembros si se solicita
            if ($params['incluir_miembros']) {
                foreach ($cuadrillas as &$cuadrilla) {
                    $cuadrilla['miembros'] = $this->getMiembrosCuadrilla($cuadrilla['id']);
                }
            }
            
            return ApiResponse::success($cuadrillas, "Cuadrillas obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo cuadrillas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo cuadrillas");
        }
    }
    
    /**
     * Obtener empleados de la cuadrilla activa de un supervisor
     * GET /cuadrillas/supervisor/{supervisor_id}/empleados
     */
    public function getEmpleadosCuadrillaSupervisor($supervisorId) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$supervisorId || !is_numeric($supervisorId)) {
                return ApiResponse::validationError("ID de supervisor inválido");
            }
            
            // Obtener empleados de la cuadrilla del supervisor
            $stmt = $this->mysql->prepare("
                SELECT DISTINCT
                    e.id,
                    e.ficha,
                    e.nombre_completo,
                    e.puesto,
                    e.categoria,
                    c.nombre as cuadrilla_nombre
                FROM empleados e
                INNER JOIN cuadrilla_miembros cm ON e.id = cm.empleado_id
                INNER JOIN cuadrillas c ON cm.cuadrilla_id = c.id
                WHERE c.supervisor_id = ?
                    AND e.estatus = 'A'
                    AND c.estatus = 'A'
                    AND e.categoria IN ('operador', 'ayudante')
                ORDER BY e.categoria DESC, e.nombre_completo ASC
            ");
            
            $stmt->execute([$supervisorId]);
            $empleados = $stmt->fetchAll();
            
            if (empty($empleados)) {
                return ApiResponse::success([], "No se encontraron empleados en la cuadrilla del supervisor");
            }
            
            return ApiResponse::success($empleados, "Empleados de cuadrilla obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo empleados de cuadrilla", [
                'supervisor_id' => $supervisorId,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo empleados de cuadrilla");
        }
    }
    
    /**
     * Obtener cuadrilla específica por ID
     * GET /cuadrillas/{id}
     */
    public function getCuadrilla($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de cuadrilla inválido");
            }
            
            // Obtener información de la cuadrilla
            $stmt = $this->mysql->prepare("
                SELECT
                    c.id,
                    c.nombre,
                    c.supervisor_id,
                    c.fecha_creacion,
                    e.nombre_completo as supervisor_nombre,
                    e.ficha as supervisor_ficha,
                    e.puesto as supervisor_puesto
                FROM cuadrillas c
                INNER JOIN empleados e ON c.supervisor_id = e.id
                WHERE c.id = ? AND e.estatus = 'A' AND c.estatus = 'A'
            ");
            
            $stmt->execute([$id]);
            $cuadrilla = $stmt->fetch();
            
            if (!$cuadrilla) {
                return ApiResponse::notFound("Cuadrilla no encontrada");
            }
            
            // Obtener miembros de la cuadrilla
            $cuadrilla['miembros'] = $this->getMiembrosCuadrilla($id);
            $cuadrilla['total_miembros'] = count($cuadrilla['miembros']);
            
            return ApiResponse::success($cuadrilla, "Cuadrilla obtenida exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo cuadrilla", [
                'cuadrilla_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo cuadrilla");
        }
    }
    
    /**
     * Obtener miembros de una cuadrilla
     * GET /cuadrillas/{id}/miembros
     */
    public function getMiembros($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de cuadrilla inválido");
            }
            
            // Verificar que la cuadrilla existe
            if (!$this->cuadrillaExiste($id)) {
                return ApiResponse::notFound("Cuadrilla no encontrada");
            }
            
            $miembros = $this->getMiembrosCuadrilla($id);
            
            return ApiResponse::success($miembros, "Miembros de cuadrilla obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo miembros de cuadrilla", [
                'cuadrilla_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo miembros de cuadrilla");
        }
    }
    
    /**
     * Crear nueva cuadrilla
     * POST /cuadrillas
     */
    public function crearCuadrilla() {
        try {
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $input = $this->getJsonInput();
            
            // Validar campos requeridos
            $this->validateRequired($input, ['nombre', 'supervisor_id']);
            
            $nombre = $this->cleanInput($input['nombre']);
            $supervisorId = (int)$input['supervisor_id'];
            $miembros = $input['miembros'] ?? [];
            
            // Validar supervisor
            $supervisor = $this->empleadoModel->getById($supervisorId);
            if (!$supervisor) {
                return ApiResponse::validationError("Supervisor no encontrado");
            }
            
            if ($supervisor['tipo'] !== 'supervisor') {
                return ApiResponse::validationError("El empleado especificado no es supervisor");
            }
            
            // Validar que el nombre no esté duplicado
            if ($this->nombreCuadrillaExiste($nombre)) {
                return ApiResponse::validationError("Ya existe una cuadrilla con ese nombre");
            }
            
            // Validar miembros si se proporcionan
            if (!empty($miembros)) {
                foreach ($miembros as $miembroId) {
                    if (!$this->empleadoModel->exists($miembroId)) {
                        return ApiResponse::validationError("Empleado ID {$miembroId} no existe o no está activo");
                    }
                }
            }
            
            $this->mysql->beginTransaction();
            
            try {
                // Crear cuadrilla
                $stmt = $this->mysql->prepare("
                    INSERT INTO cuadrillas (nombre, supervisor_id) 
                    VALUES (?, ?)
                ");
                $stmt->execute([$nombre, $supervisorId]);
                
                $cuadrillaId = $this->mysql->lastInsertId();
                
                // Agregar miembros si se proporcionan
                if (!empty($miembros)) {
                    $this->agregarMiembros($cuadrillaId, $miembros);
                }
                
                $this->mysql->commit();
                
                // Obtener la cuadrilla completa para respuesta
                $cuadrillaCompleta = $this->getCuadrillaById($cuadrillaId);
                
                return ApiResponse::success(
                    $cuadrillaCompleta,
                    "Cuadrilla creada exitosamente",
                    201
                );
                
            } catch (Exception $e) {
                $this->mysql->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            $this->logError("Error creando cuadrilla", [
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error creando cuadrilla: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar cuadrilla existente
     * PUT /cuadrillas/{id}
     */
    public function actualizarCuadrilla($id) {
        try {
            $methodValidation = $this->validateMethod(['PUT']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de cuadrilla inválido");
            }
            
            // Verificar que la cuadrilla existe
            if (!$this->cuadrillaExiste($id)) {
                return ApiResponse::notFound("Cuadrilla no encontrada");
            }
            
            $input = $this->getJsonInput();
            
            $nombre = $this->cleanInput($input['nombre'] ?? '');
            $miembros = $input['miembros'] ?? [];
            
            // Validar nombre si se proporciona
            if (!empty($nombre)) {
                if ($this->nombreCuadrillaExiste($nombre, $id)) {
                    return ApiResponse::validationError("Ya existe otra cuadrilla con ese nombre");
                }
            }
            
            // Validar miembros si se proporcionan
            if (!empty($miembros)) {
                foreach ($miembros as $miembroId) {
                    if (!$this->empleadoModel->exists($miembroId)) {
                        return ApiResponse::validationError("Empleado ID {$miembroId} no existe o no está activo");
                    }
                }
            }
            
            $this->mysql->beginTransaction();
            
            try {
                // Actualizar nombre si se proporciona
                if (!empty($nombre)) {
                    $stmt = $this->mysql->prepare("
                        UPDATE cuadrillas 
                        SET nombre = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$nombre, $id]);
                }
                
                // Actualizar miembros si se proporcionan
                if (isset($input['miembros'])) {
                    // Eliminar miembros existentes
                    $stmt = $this->mysql->prepare("DELETE FROM cuadrilla_miembros WHERE cuadrilla_id = ?");
                    $stmt->execute([$id]);
                    
                    // Agregar nuevos miembros
                    if (!empty($miembros)) {
                        $this->agregarMiembros($id, $miembros);
                    }
                }
                
                $this->mysql->commit();
                
                // Obtener cuadrilla actualizada
                $cuadrillaActualizada = $this->getCuadrillaById($id);
                
                return ApiResponse::success(
                    $cuadrillaActualizada,
                    "Cuadrilla actualizada exitosamente"
                );
                
            } catch (Exception $e) {
                $this->mysql->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            $this->logError("Error actualizando cuadrilla", [
                'cuadrilla_id' => $id,
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error actualizando cuadrilla: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener miembros de una cuadrilla (método privado)
     */
    private function getMiembrosCuadrilla($cuadrillaId) {
        $stmt = $this->mysql->prepare("
            SELECT 
                e.id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                e.tipo,
                cm.fecha_asignacion
            FROM cuadrilla_miembros cm
            INNER JOIN empleados e ON cm.empleado_id = e.id
            WHERE cm.cuadrilla_id = ? AND e.estatus = 'A'
            ORDER BY e.nombre_completo ASC
        ");
        
        $stmt->execute([$cuadrillaId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Verificar si una cuadrilla existe
     */
    private function cuadrillaExiste($id) {
        $stmt = $this->mysql->prepare("SELECT COUNT(*) as count FROM cuadrillas WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Verificar si un nombre de cuadrilla ya existe
     */
    private function nombreCuadrillaExiste($nombre, $excludeId = null) {
        $query = "SELECT COUNT(*) as count FROM cuadrillas WHERE nombre = ?";
        $params = [$nombre];
        
        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Agregar miembros a una cuadrilla
     */
    private function agregarMiembros($cuadrillaId, $miembros) {
        $stmt = $this->mysql->prepare("
            INSERT INTO cuadrilla_miembros (cuadrilla_id, empleado_id) 
            VALUES (?, ?)
        ");
        
        foreach ($miembros as $miembroId) {
            $stmt->execute([$cuadrillaId, $miembroId]);
        }
    }
    
    /**
     * Obtener cuadrilla por ID (método privado)
     */
    private function getCuadrillaById($id) {
        $stmt = $this->mysql->prepare("
            SELECT 
                c.id,
                c.nombre,
                c.supervisor_id,
                c.fecha_creacion,
                e.nombre_completo as supervisor_nombre,
                e.ficha as supervisor_ficha,
                e.puesto as supervisor_puesto
            FROM cuadrillas c
            INNER JOIN empleados e ON c.supervisor_id = e.id
            WHERE c.id = ?
        ");
        
        $stmt->execute([$id]);
        $cuadrilla = $stmt->fetch();
        
        if ($cuadrilla) {
            $cuadrilla['miembros'] = $this->getMiembrosCuadrilla($id);
            $cuadrilla['total_miembros'] = count($cuadrilla['miembros']);
        }
        
        return $cuadrilla;
    }
}