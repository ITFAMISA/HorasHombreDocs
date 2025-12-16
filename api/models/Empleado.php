<?php
// models/Empleado.php - Modelo para gestión de empleados
class Empleado {
    private $mysql;
    
    public function __construct($mysql) {
        $this->mysql = $mysql;
    }
    
    /**
     * Obtener todos los empleados con filtros opcionales
     */
    public function getAll($filters = []) {
        $where = ["estatus = 'A'"];
        $params = [];
        
        // Filtro por tipo (supervisor, operador)
        if (!empty($filters['tipo'])) {
            $where[] = "tipo = ?";
            $params[] = $filters['tipo'];
        }
        
        // Filtro por búsqueda (nombre o ficha)
        if (!empty($filters['search'])) {
            $where[] = "(nombre_completo LIKE ? OR ficha LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Filtro por puesto
        if (!empty($filters['puesto'])) {
            $where[] = "puesto = ?";
            $params[] = $filters['puesto'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $query = "
            SELECT 
                id,
                ficha,
                nombres,
                apellido_paterno,
                apellido_materno,
                nombre_completo,
                puesto,
                tipo,
                fecha_ingreso,
                estatus
            FROM empleados 
            WHERE {$whereClause}
            ORDER BY nombre_completo ASC
        ";
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener empleado por ID
     */
    public function getById($id) {
        $stmt = $this->mysql->prepare("
            SELECT 
                id,
                ficha,
                nombres,
                apellido_paterno,
                apellido_materno,
                nombre_completo,
                puesto,
                tipo,
                fecha_ingreso,
                estatus
            FROM empleados 
            WHERE id = ? AND estatus = 'A'
        ");
        
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener solo supervisores
     */
    public function getSupervisores() {
        return $this->getAll(['tipo' => 'supervisor']);
    }
    
    /**
     * Obtener solo operadores
     */
    public function getOperadores() {
        return $this->getAll(['tipo' => 'operador']);
    }
    
    /**
     * Buscar empleados por término
     */
    public function search($searchTerm, $tipo = null) {
        $filters = ['search' => $searchTerm];
        if ($tipo) {
            $filters['tipo'] = $tipo;
        }
        return $this->getAll($filters);
    }
    
    /**
     * Obtener empleados de una cuadrilla
     */
    public function getByCuadrilla($supervisorId) {
        $stmt = $this->mysql->prepare("
            SELECT
                e.id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                e.tipo,
                cm.cuadrilla_id
            FROM empleados e
            INNER JOIN cuadrilla_miembros cm ON e.id = cm.empleado_id
            INNER JOIN cuadrillas c ON cm.cuadrilla_id = c.id
            WHERE c.supervisor_id = ? AND e.estatus = 'A' AND c.estatus = 'A'
            ORDER BY e.nombre_completo ASC
        ");

        $stmt->execute([$supervisorId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Verificar si un empleado existe y está activo
     */
    public function exists($id) {
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count 
            FROM empleados 
            WHERE id = ? AND estatus = 'A'
        ");
        
        $stmt->execute([$id]);
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Obtener estadísticas de horas trabajadas por empleado
     */
    public function getHorasEstadisticas($empleadoId, $fechaInicio, $fechaFin) {
        $stmt = $this->mysql->prepare("
            SELECT 
                e.id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                SUM(rd.tiempo_ordinario) as total_ordinario,
                SUM(rd.tiempo_extra) as total_extra,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_general,
                COUNT(DISTINCT r.fecha) as dias_trabajados,
                COUNT(DISTINCT rd.ot_codigo) as ots_trabajadas,
                AVG(rd.tiempo_ordinario + rd.tiempo_extra) as promedio_diario
            FROM empleados e
            INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
            INNER JOIN reportes r ON rd.reporte_id = r.id
            WHERE e.id = ? AND r.fecha BETWEEN ? AND ?
            GROUP BY e.id
        ");
        
        $stmt->execute([$empleadoId, $fechaInicio, $fechaFin]);
        $resultado = $stmt->fetch();
        
        if ($resultado) {
            // Agregar métricas calculadas
            $resultado['porcentaje_extra'] = $resultado['total_general'] > 0 ? 
                round(($resultado['total_extra'] / $resultado['total_general']) * 100, 2) : 0;
            $resultado['promedio_diario'] = round($resultado['promedio_diario'], 1);
            
            // Formatear tiempos
            $resultado['total_ordinario_formatted'] = $this->formatTime($resultado['total_ordinario']);
            $resultado['total_extra_formatted'] = $this->formatTime($resultado['total_extra']);
            $resultado['total_general_formatted'] = $this->formatTime($resultado['total_general']);
        }
        
        return $resultado;
    }
    
    /**
     * Obtener top empleados por horas trabajadas
     */
    public function getTopEmpleadosPorHoras($fechaInicio, $fechaFin, $limite = 10) {
        $stmt = $this->mysql->prepare("
            SELECT 
                e.id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                SUM(rd.tiempo_ordinario) as total_ordinario,
                SUM(rd.tiempo_extra) as total_extra,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_general,
                COUNT(DISTINCT r.fecha) as dias_trabajados
            FROM empleados e
            INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
            INNER JOIN reportes r ON rd.reporte_id = r.id
            WHERE r.fecha BETWEEN ? AND ?
            GROUP BY e.id
            ORDER BY total_general DESC
            LIMIT ?
        ");
        
        $stmt->execute([$fechaInicio, $fechaFin, $limite]);
        $resultados = $stmt->fetchAll();
        
        // Formatear tiempos para cada empleado
        foreach ($resultados as &$empleado) {
            $empleado['total_ordinario_formatted'] = $this->formatTime($empleado['total_ordinario']);
            $empleado['total_extra_formatted'] = $this->formatTime($empleado['total_extra']);
            $empleado['total_general_formatted'] = $this->formatTime($empleado['total_general']);
        }
        
        return $resultados;
    }
    
    /**
     * Obtener empleados disponibles (no en una cuadrilla específica)
     */
    public function getDisponibles($cuadrillaId = null, $tipo = 'operador') {
        $query = "
            SELECT 
                e.id,
                e.ficha,
                e.nombre_completo,
                e.puesto,
                e.tipo
            FROM empleados e
            WHERE e.estatus = 'A' AND e.tipo = ?
        ";
        
        $params = [$tipo];
        
        if ($cuadrillaId) {
            $query .= " AND e.id NOT IN (
                SELECT empleado_id 
                FROM cuadrilla_miembros 
                WHERE cuadrilla_id = ?
            )";
            $params[] = $cuadrillaId;
        }
        
        $query .= " ORDER BY e.nombre_completo ASC";
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Formatear tiempo en minutos a horas y minutos
     */
    private function formatTime($minutes) {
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
}