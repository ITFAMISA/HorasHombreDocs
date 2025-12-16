<?php
// models/Reporte.php - Modelo para gestión de reportes
class Reporte {
    private $mysql;
    
    public function __construct($mysql) {
        $this->mysql = $mysql;
    }
    
    /**
     * Crear un nuevo reporte completo
     */
    public function crear($datos) {
        $this->mysql->beginTransaction();
        
        try {
            // 1. Insertar reporte principal
            $reporteId = $this->insertarReportePrincipal($datos);
            
            // 2. Insertar detalles de horas trabajadas
            if (!empty($datos['detalles'])) {
                $this->insertarDetallesHoras($reporteId, $datos['detalles']);
            }
            
            // 3. Insertar estatus de OTs
            if (!empty($datos['ots'])) {
                $this->insertarEstatusOTs($reporteId, $datos['ots']);
            }
            
            // 4. Insertar demoras
            if (!empty($datos['demoras'])) {
                $this->insertarDemoras($reporteId, $datos['demoras']);
            }
            
            // 5. Insertar reparaciones con asignación de empleado
            if (!empty($datos['reparaciones'])) {
                $this->insertarReparaciones($reporteId, $datos['reparaciones']);
            }
            
            $this->mysql->commit();
            
            return [
                'success' => true,
                'id' => $reporteId,
                'message' => 'Reporte creado exitosamente'
            ];
            
        } catch (Exception $e) {
            $this->mysql->rollback();
            throw $e;
        }
    }
    
    /**
     * Insertar reporte principal
     */
    private function insertarReportePrincipal($datos) {
        $stmt = $this->mysql->prepare("
            INSERT INTO reportes (supervisor_id, area, asistencia, fecha, actividades) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $datos['supervisor_id'],
            $datos['area'],
            $datos['asistencia'],
            $datos['fecha'],
            $datos['actividades'] ?? ''
        ]);
        
        return $this->mysql->lastInsertId();
    }
    
    /**
     * Insertar detalles de horas trabajadas por empleado
     * NOTA: tiempo_reparacion se maneja en tabla separada reporte_reparaciones
     */
    private function insertarDetallesHoras($reporteId, $detalles) {
        $stmt = $this->mysql->prepare("
            INSERT INTO reporte_detalles 
            (reporte_id, empleado_id, ot_codigo, tiempo_ordinario, tiempo_extra) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($detalles as $detalle) {
            // Validar que el empleado existe
            if (!$this->empleadoExiste($detalle['empleado_id'])) {
                throw new Exception("Empleado ID {$detalle['empleado_id']} no existe o no está activo");
            }
            
            $stmt->execute([
                $reporteId,
                $detalle['empleado_id'],
                $detalle['ot_codigo'],
                $detalle['tiempo_ordinario'] ?? 0,
                $detalle['tiempo_extra'] ?? 0
            ]);
        }
    }
    
    /**
     * Insertar estatus de OTs
     */
    private function insertarEstatusOTs($reporteId, $ots) {
        $stmt = $this->mysql->prepare("
            INSERT INTO reporte_ots (reporte_id, ot_codigo, porcentaje_avance, orden) 
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($ots as $index => $ot) {
            $stmt->execute([
                $reporteId,
                $ot['ot_codigo'],
                $ot['porcentaje_avance'] ?? 0,
                $ot['orden'] ?? $index
            ]);
        }
    }
    
    /**
     * Insertar demoras
     */
    private function insertarDemoras($reporteId, $demoras) {
        $stmt = $this->mysql->prepare("
            INSERT INTO demoras 
            (reporte_id, tipo_demora, area, hora_inicio, hora_final, tiempo_transcurrido, motivo) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($demoras as $demora) {
            $stmt->execute([
                $reporteId,
                $demora['tipo_demora'],
                $demora['area'] ?? '',
                $demora['hora_inicio'] ?? null,
                $demora['hora_final'] ?? null,
                $demora['tiempo_transcurrido'] ?? 0,
                $demora['motivo'] ?? ''
            ]);
        }
    }
    
    /**
     * Insertar reparaciones con empleado asignado
     */
    private function insertarReparaciones($reporteId, $reparaciones) {
        $stmt = $this->mysql->prepare("
            INSERT INTO reporte_reparaciones 
            (reporte_id, ot_codigo, tiempo_reparacion, descripcion, empleado_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($reparaciones as $reparacion) {
            // Validar empleado si se proporciona
            if (!empty($reparacion['empleado_id'])) {
                if (!$this->empleadoExiste($reparacion['empleado_id'])) {
                    throw new Exception("Empleado ID {$reparacion['empleado_id']} no existe o no está activo");
                }
            }
            
            // Asegurar que tiempo_reparacion tenga un valor válido
            $tiempoReparacion = 0;
            if (isset($reparacion['tiempo_reparacion']) && is_numeric($reparacion['tiempo_reparacion'])) {
                $tiempoReparacion = (int)$reparacion['tiempo_reparacion'];
            }
            
            $stmt->execute([
                $reporteId,
                $reparacion['ot_codigo'],
                $tiempoReparacion,
                $reparacion['descripcion'] ?? null,
                $reparacion['empleado_id'] ?? null
            ]);
        }
    }
    
    /**
     * Obtener reporte por ID con todos sus detalles
     */
    public function getById($id) {
        // Obtener reporte principal
        $stmt = $this->mysql->prepare("
            SELECT 
                r.*,
                e.nombre_completo as supervisor_nombre,
                e.ficha as supervisor_ficha
            FROM reportes r
            INNER JOIN empleados e ON r.supervisor_id = e.id
            WHERE r.id = ?
        ");
        
        $stmt->execute([$id]);
        $reporte = $stmt->fetch();
        
        if (!$reporte) {
            return null;
        }
        
        // Obtener detalles de horas
        $reporte['detalles'] = $this->getDetallesHoras($id);
        
        // Obtener estatus de OTs
        $reporte['ots'] = $this->getEstatusOTs($id);
        
        // Obtener demoras
        $reporte['demoras'] = $this->getDemoras($id);
        
        // Obtener reparaciones
        $reporte['reparaciones'] = $this->getReparaciones($id);
        
        // Calcular totales
        $reporte['totales'] = $this->calcularTotales($id);
        
        return $reporte;
    }
    
    /**
     * Obtener detalles de horas de un reporte
     */
    private function getDetallesHoras($reporteId) {
        $stmt = $this->mysql->prepare("
            SELECT 
                rd.*,
                e.ficha,
                e.nombre_completo,
                e.puesto
            FROM reporte_detalles rd
            INNER JOIN empleados e ON rd.empleado_id = e.id
            WHERE rd.reporte_id = ?
            ORDER BY e.nombre_completo ASC, rd.ot_codigo ASC
        ");
        
        $stmt->execute([$reporteId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener estatus de OTs de un reporte
     */
    private function getEstatusOTs($reporteId) {
        $stmt = $this->mysql->prepare("
            SELECT * 
            FROM reporte_ots 
            WHERE reporte_id = ?
            ORDER BY orden ASC, ot_codigo ASC
        ");
        
        $stmt->execute([$reporteId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener demoras de un reporte
     */
    private function getDemoras($reporteId) {
        $stmt = $this->mysql->prepare("
            SELECT * 
            FROM demoras 
            WHERE reporte_id = ?
            ORDER BY hora_inicio ASC
        ");
        
        $stmt->execute([$reporteId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener reparaciones de un reporte con información del empleado
     */
    private function getReparaciones($reporteId) {
        $stmt = $this->mysql->prepare("
            SELECT 
                rr.id,
                rr.ot_codigo,
                rr.tiempo_reparacion,
                rr.descripcion,
                rr.empleado_id,
                rr.fecha_creacion,
                e.nombre_completo as empleado_nombre,
                e.ficha as empleado_ficha,
                e.puesto as empleado_puesto
            FROM reporte_reparaciones rr
            LEFT JOIN empleados e ON rr.empleado_id = e.id
            WHERE rr.reporte_id = ?
            ORDER BY rr.fecha_creacion ASC, rr.ot_codigo ASC
        ");
        
        $stmt->execute([$reporteId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Calcular totales del reporte (actualizado con tiempo_reparacion)
     */
    private function calcularTotales($reporteId) {
        // Totales por OT (combinando tiempo productivo y reparaciones)
        $stmt = $this->mysql->prepare("
            SELECT 
                rd.ot_codigo,
                SUM(rd.tiempo_ordinario) as total_ordinario,
                SUM(rd.tiempo_extra) as total_extra,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as total_reparacion,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as total_productivo,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) + COALESCE(SUM(rr.tiempo_reparacion), 0) as total_general
            FROM reporte_detalles rd
            LEFT JOIN reporte_reparaciones rr ON rd.reporte_id = rr.reporte_id AND rd.ot_codigo = rr.ot_codigo
            WHERE rd.reporte_id = ?
            GROUP BY rd.ot_codigo
            ORDER BY rd.ot_codigo
        ");
        
        $stmt->execute([$reporteId]);
        $totalesPorOT = $stmt->fetchAll();
        
        // Totales generales (combinando ambas tablas)
        $stmt = $this->mysql->prepare("
            SELECT 
                COALESCE(SUM(rd.tiempo_ordinario), 0) as total_ordinario,
                COALESCE(SUM(rd.tiempo_extra), 0) as total_extra,
                COALESCE(SUM(rr.tiempo_reparacion), 0) as total_reparacion,
                COALESCE(SUM(rd.tiempo_ordinario + rd.tiempo_extra), 0) as total_productivo,
                COALESCE(SUM(rd.tiempo_ordinario + rd.tiempo_extra), 0) + COALESCE(SUM(rr.tiempo_reparacion), 0) as total_general,
                COUNT(DISTINCT rd.empleado_id) as total_empleados,
                COUNT(DISTINCT rd.ot_codigo) as total_ots
            FROM reporte_detalles rd
            LEFT JOIN reporte_reparaciones rr ON rd.reporte_id = rr.reporte_id
            WHERE rd.reporte_id = ?
        ");
        
        $stmt->execute([$reporteId]);
        $totalesGenerales = $stmt->fetch();
        
        return [
            'por_ot' => $totalesPorOT,
            'generales' => $totalesGenerales
        ];
    }
    
    /**
     * Obtener lista de reportes con filtros
     */
    public function getAll($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        // Filtro por supervisor
        if (!empty($filters['supervisor_id'])) {
            $where[] = 'r.supervisor_id = ?';
            $params[] = $filters['supervisor_id'];
        }
        
        // Filtro por área
        if (!empty($filters['area'])) {
            $where[] = 'r.area = ?';
            $params[] = $filters['area'];
        }
        
        // Filtro por fecha específica
        if (!empty($filters['fecha'])) {
            $where[] = 'r.fecha = ?';
            $params[] = $filters['fecha'];
        }
        
        // Filtro por rango de fechas
        if (!empty($filters['fecha_inicio'])) {
            $where[] = 'r.fecha >= ?';
            $params[] = $filters['fecha_inicio'];
        }
        
        if (!empty($filters['fecha_fin'])) {
            $where[] = 'r.fecha <= ?';
            $params[] = $filters['fecha_fin'];
        }
        
        $whereClause = implode(' AND ', $where);
        $limit = isset($filters['limit']) ? "LIMIT " . (int)$filters['limit'] : '';
        $offset = isset($filters['offset']) ? "OFFSET " . (int)$filters['offset'] : '';
        
        $query = "
            SELECT 
                r.id,
                r.supervisor_id,
                r.area,
                r.asistencia,
                r.fecha,
                r.fecha_creacion,
                e.nombre_completo as supervisor_nombre,
                e.ficha as supervisor_ficha,
                (SELECT COUNT(*) FROM reporte_detalles WHERE reporte_id = r.id) as total_registros_tiempo,
                (SELECT COUNT(DISTINCT empleado_id) FROM reporte_detalles WHERE reporte_id = r.id) as total_empleados,
                (SELECT COUNT(DISTINCT ot_codigo) FROM reporte_detalles WHERE reporte_id = r.id) as total_ots
            FROM reportes r
            INNER JOIN empleados e ON r.supervisor_id = e.id
            WHERE {$whereClause}
            ORDER BY r.fecha DESC, r.id DESC
            {$limit} {$offset}
        ";
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener reportes por supervisor
     */
    public function getBySupervisor($supervisorId, $fechaInicio = null, $fechaFin = null) {
        $filters = ['supervisor_id' => $supervisorId];
        
        if ($fechaInicio) $filters['fecha_inicio'] = $fechaInicio;
        if ($fechaFin) $filters['fecha_fin'] = $fechaFin;
        
        return $this->getAll($filters);
    }
    
    /**
     * Obtener reportes completos por múltiples supervisores
     * Devuelve reportes con todos sus detalles, ots, demoras y reparaciones
     */
    public function getByMultipleSupervisores($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        // Filtro por múltiples supervisores (obligatorio)
        if (!empty($filters['supervisor_ids']) && is_array($filters['supervisor_ids'])) {
            $placeholders = str_repeat('?,', count($filters['supervisor_ids']) - 1) . '?';
            $where[] = "r.supervisor_id IN ({$placeholders})";
            $params = array_merge($params, $filters['supervisor_ids']);
        }
        
        // Filtro por área
        if (!empty($filters['area'])) {
            $where[] = 'r.area = ?';
            $params[] = $filters['area'];
        }
        
        // Filtro por rango de fechas
        if (!empty($filters['fecha_inicio'])) {
            $where[] = 'r.fecha >= ?';
            $params[] = $filters['fecha_inicio'];
        }
        
        if (!empty($filters['fecha_fin'])) {
            $where[] = 'r.fecha <= ?';
            $params[] = $filters['fecha_fin'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Consulta principal para obtener reportes
        $query = "
            SELECT 
                r.id,
                r.supervisor_id,
                r.area,
                r.asistencia,
                r.fecha,
                r.actividades,
                r.fecha_creacion,
                e.nombre_completo as supervisor_nombre,
                e.ficha as supervisor_ficha
            FROM reportes r
            INNER JOIN empleados e ON r.supervisor_id = e.id
            WHERE {$whereClause}
            ORDER BY r.fecha DESC, r.fecha_creacion DESC
        ";
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        $reportes = $stmt->fetchAll();
        
        // Para cada reporte, obtener todos sus detalles
        $reportesCompletos = [];
        foreach ($reportes as $reporte) {
            $reporteCompleto = $reporte;
            
            // Obtener detalles de horas
            $reporteCompleto['detalles'] = $this->getDetallesHoras($reporte['id']);
            
            // Obtener estatus de OTs
            $reporteCompleto['ots'] = $this->getEstatusOTs($reporte['id']);
            
            // Obtener demoras
            $reporteCompleto['demoras'] = $this->getDemoras($reporte['id']);
            
            // Obtener reparaciones
            $reporteCompleto['reparaciones'] = $this->getReparaciones($reporte['id']);
            
            // Calcular totales
            $reporteCompleto['totales'] = $this->calcularTotales($reporte['id']);
            
            $reportesCompletos[] = $reporteCompleto;
        }
        
        return $reportesCompletos;
    }
    
    /**
     * Verificar si un empleado existe
     */
    private function empleadoExiste($empleadoId) {
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count 
            FROM empleados 
            WHERE id = ? AND estatus = 'A'
        ");
        
        $stmt->execute([$empleadoId]);
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Actualizar reporte
     */
    public function actualizar($id, $datos) {
        $this->mysql->beginTransaction();
        
        try {
            // Actualizar reporte principal
            $stmt = $this->mysql->prepare("
                UPDATE reportes 
                SET area = ?, asistencia = ?, fecha = ?, actividades = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $datos['area'],
                $datos['asistencia'],
                $datos['fecha'],
                $datos['actividades'] ?? '',
                $id
            ]);
            
            // Eliminar registros existentes
            $this->eliminarDetallesReporte($id);
            
            // Insertar nuevos detalles
            if (!empty($datos['detalles'])) {
                $this->insertarDetallesHoras($id, $datos['detalles']);
            }
            
            if (!empty($datos['ots'])) {
                $this->insertarEstatusOTs($id, $datos['ots']);
            }
            
            if (!empty($datos['demoras'])) {
                $this->insertarDemoras($id, $datos['demoras']);
            }
            
            if (!empty($datos['reparaciones'])) {
                $this->insertarReparaciones($id, $datos['reparaciones']);
            }
            
            $this->mysql->commit();
            
            return [
                'success' => true,
                'message' => 'Reporte actualizado exitosamente'
            ];
            
        } catch (Exception $e) {
            $this->mysql->rollback();
            throw $e;
        }
    }
    
    /**
     * Eliminar detalles de un reporte
     */
    private function eliminarDetallesReporte($reporteId) {
        $tablas = ['reporte_detalles', 'reporte_ots', 'demoras', 'reporte_reparaciones'];
        
        foreach ($tablas as $tabla) {
            $stmt = $this->mysql->prepare("DELETE FROM {$tabla} WHERE reporte_id = ?");
            $stmt->execute([$reporteId]);
        }
    }
    
    /**
     * Eliminar reporte completo
     */
    public function eliminar($id) {
        $this->mysql->beginTransaction();
        
        try {
            // Eliminar detalles
            $this->eliminarDetallesReporte($id);
            
            // Eliminar reporte principal
            $stmt = $this->mysql->prepare("DELETE FROM reportes WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->mysql->commit();
            
            return [
                'success' => true,
                'message' => 'Reporte eliminado exitosamente'
            ];
            
        } catch (Exception $e) {
            $this->mysql->rollback();
            throw $e;
        }
    }
}