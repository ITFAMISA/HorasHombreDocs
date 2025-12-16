<?php
// controllers/BaseController.php - Controlador base con funcionalidades comunes
class BaseController {
    protected $db;
    protected $mysql;
    protected $sqlserver;
    protected $validator;
    
    public function __construct() {
        $this->db = new Database();
        $this->mysql = $this->db->getMySQLConnection();
        $this->validator = new Validator();
        
        // SQL Server se inicializa solo cuando se necesita
        $this->sqlserver = null;
    }
    
    /**
     * Obtener conexión SQL Server (lazy loading)
     */
    protected function getSQLServerConnection() {
        if ($this->sqlserver === null) {
            $this->sqlserver = $this->db->getSQLServerConnection();
        }
        return $this->sqlserver;
    }
    
    /**
     * Obtener datos de entrada JSON
     */
    protected function getJsonInput() {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON inválido: " . json_last_error_msg());
        }
        
        return $data ?? [];
    }
    
    /**
     * Obtener parámetros GET con valores por defecto
     */
    protected function getQueryParams($defaults = []) {
        return array_merge($defaults, $_GET);
    }
    
    /**
     * Validar método HTTP
     */
    protected function validateMethod($allowedMethods) {
        $method = $_SERVER['REQUEST_METHOD'];
        
        if (!in_array($method, $allowedMethods)) {
            return ApiResponse::methodNotAllowed("Método {$method} no permitido para este endpoint");
        }
        
        return true;
    }
    
    /**
     * Paginar resultados
     */
    protected function paginate($query, $params = [], $page = 1, $limit = 50) {
        $page = max(1, (int)$page);
        $limit = max(1, min(100, (int)$limit));
        $offset = ($page - 1) * $limit;
        
        // Contar total de registros
        $countQuery = "SELECT COUNT(*) as total FROM ({$query}) as count_table";
        $countStmt = $this->mysql->prepare($countQuery);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Obtener datos paginados
        $paginatedQuery = $query . " LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->mysql->prepare($paginatedQuery);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
        
        return [
            'data' => $data,
            'total' => (int)$total,
            'page' => $page,
            'limit' => $limit
        ];
    }
    
    /**
     * Verificar si existe un registro
     */
    protected function recordExists($table, $conditions) {
        $whereClause = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            $whereClause[] = "{$field} = ?";
            $params[] = $value;
        }
        
        $query = "SELECT COUNT(*) as count FROM {$table} WHERE " . implode(' AND ', $whereClause);
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Log de errores
     */
    protected function logError($message, $context = []) {
        $logMessage = "[" . date('Y-m-d H:i:s') . "] API Error: {$message}";
        if (!empty($context)) {
            $logMessage .= " Context: " . json_encode($context);
        }
        error_log($logMessage);
    }
    
    /**
     * Registrar información en logs
     */
    protected function logInfo($message, $context = []) {
        $logMessage = "[" . date('Y-m-d H:i:s') . "] API Info: {$message}";
        if (!empty($context)) {
            $logMessage .= " Context: " . json_encode($context);
        }
        error_log($logMessage);
    }
    
    /**
     * Limpiar datos de entrada
     */
    protected function cleanInput($data) {
        return Validator::clean($data);
    }
    
    /**
     * Verificar campos requeridos
     */
    protected function validateRequired($data, $requiredFields) {
        $missing = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            throw new InvalidArgumentException("Campos requeridos faltantes: " . implode(', ', $missing));
        }
        
        return true;
    }
    
    /**
     * Convertir minutos a formato legible
     */
    protected function formatTime($minutes) {
        if ($minutes == 0) return '0m';
        
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        
        if ($hours > 0 && $mins > 0) {
            return "{$hours}h {$mins}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$mins}m";
        }
    }
    
    /**
     * Validar rango de fechas
     */
    protected function validateDateRange($startDate, $endDate) {
        $start = DateTime::createFromFormat('Y-m-d', $startDate);
        $end = DateTime::createFromFormat('Y-m-d', $endDate);
        
        if (!$start || !$end) {
            throw new InvalidArgumentException("Formato de fecha inválido. Use Y-m-d");
        }
        
        if ($start > $end) {
            throw new InvalidArgumentException("La fecha de inicio no puede ser mayor que la fecha final");
        }
        
        return true;
    }
    
    /**
     * Obtener información del empleado por ID
     */
    protected function getEmpleadoInfo($empleadoId) {
        $stmt = $this->mysql->prepare("
            SELECT id, ficha, nombre_completo, puesto, tipo, estatus 
            FROM empleados 
            WHERE id = ? AND estatus = 'A'
        ");
        $stmt->execute([$empleadoId]);
        return $stmt->fetch();
    }
}