<?php
// models/OT.php - Modelo para gestión de Órdenes de Trabajo
class OT {
    private $mysql;
    private $sqlserver;
    
    public function __construct($mysql, $sqlserver = null) {
        $this->mysql = $mysql;
        $this->sqlserver = $sqlserver;
    }
    
    /**
     * Obtener todas las OTs disponibles (SQL Server + Manuales)
     */
    public function getAll($search = '') {
        $otsSQL = $this->getFromSQLServer($search);
        $otsManuales = $this->getManuales($search);
        
        // Combinar y ordenar
        $todasOTs = array_merge($otsSQL, $otsManuales);
        
        // Ordenar por código
        usort($todasOTs, function($a, $b) {
            return strcmp($a['codigo'], $b['codigo']);
        });
        
        return $todasOTs;
    }
    
    /**
     * Obtener OTs desde SQL Server usando PDO
     */
    public function getFromSQLServer($search = '') {
        $ots = [];
        
        try {
            if (!$this->sqlserver) {
                return $ots; // Retornar array vacío si no hay conexión
            }
            
            $query = "SELECT DISTINCT idordenprod FROM tb_OrdenProduccion WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $query .= " AND idordenprod LIKE ?";
                $params[] = '%' . $search . '%';
            }
            
            $query .= " ORDER BY idordenprod";
            
            $stmt = $this->sqlserver->prepare($query);
            $stmt->execute($params);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $ots[] = [
                    'codigo' => $row['idordenprod'],
                    'descripcion' => null,
                    'es_manual' => false,
                    'es_tiempo_muerto' => false,
                    'origen' => 'sqlserver'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Error obteniendo OTs de SQL Server: " . $e->getMessage());
            // No lanzar excepción, solo log del error
        }
        
        return $ots;
    }
    
    /**
     * Obtener OTs manuales desde MySQL
     */
    public function getManuales($search = '') {
        $query = "
            SELECT 
                codigo,
                descripcion,
                es_tiempo_muerto,
                activo
            FROM ots_manuales 
            WHERE activo = 1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (codigo LIKE ? OR descripcion LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $query .= " ORDER BY codigo";
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        
        $ots = [];
        while ($row = $stmt->fetch()) {
            $ots[] = [
                'codigo' => $row['codigo'],
                'descripcion' => $row['descripcion'],
                'es_manual' => true,
                'es_tiempo_muerto' => (bool)$row['es_tiempo_muerto'],
                'origen' => 'manual'
            ];
        }
        
        return $ots;
    }
    
    /**
     * Obtener solo OTs de tiempo muerto
     */
    public function getTiempoMuerto() {
        $query = "
            SELECT 
                codigo,
                descripcion,
                es_tiempo_muerto,
                activo
            FROM ots_manuales 
            WHERE activo = 1 AND es_tiempo_muerto = 1
            ORDER BY codigo
        ";
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute();
        
        $ots = [];
        while ($row = $stmt->fetch()) {
            $ots[] = [
                'codigo' => $row['codigo'],
                'descripcion' => $row['descripcion'],
                'es_manual' => true,
                'es_tiempo_muerto' => true,
                'origen' => 'manual'
            ];
        }
        
        return $ots;
    }
    
    /**
     * Crear OT manual
     */
    public function crearManual($codigo, $descripcion = '', $esTiempoMuerto = false) {
        // Verificar que no exista ya
        if ($this->existeOT($codigo)) {
            throw new Exception("La OT '{$codigo}' ya existe");
        }
        
        $stmt = $this->mysql->prepare("
            INSERT INTO ots_manuales (codigo, descripcion, es_tiempo_muerto, activo) 
            VALUES (?, ?, ?, 1)
        ");
        
        $stmt->execute([$codigo, $descripcion, $esTiempoMuerto ? 1 : 0]);
        
        return [
            'success' => true,
            'message' => 'OT manual creada exitosamente',
            'id' => $this->mysql->lastInsertId()
        ];
    }
    
    /**
     * Actualizar OT manual
     */
    public function actualizarManual($id, $datos) {
        $stmt = $this->mysql->prepare("
            UPDATE ots_manuales 
            SET descripcion = ?, es_tiempo_muerto = ?
            WHERE id = ? AND activo = 1
        ");
        
        $stmt->execute([
            $datos['descripcion'] ?? '',
            isset($datos['es_tiempo_muerto']) ? ($datos['es_tiempo_muerto'] ? 1 : 0) : 0,
            $id
        ]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("OT manual no encontrada o no activa");
        }
        
        return [
            'success' => true,
            'message' => 'OT manual actualizada exitosamente'
        ];
    }
    
    /**
     * Desactivar OT manual (soft delete)
     */
    public function desactivarManual($id) {
        $stmt = $this->mysql->prepare("
            UPDATE ots_manuales 
            SET activo = 0 
            WHERE id = ?
        ");
        
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("OT manual no encontrada");
        }
        
        return [
            'success' => true,
            'message' => 'OT manual desactivada exitosamente'
        ];
    }
    
    /**
     * Verificar si una OT existe (SQL Server o MySQL)
     */
    public function existeOT($codigo) {
        // Verificar en OTs manuales
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count 
            FROM ots_manuales 
            WHERE codigo = ? AND activo = 1
        ");
        $stmt->execute([$codigo]);
        
        if ($stmt->fetch()['count'] > 0) {
            return true;
        }
        
        // Verificar en SQL Server usando PDO
        try {
            if ($this->sqlserver) {
                $stmt = $this->sqlserver->prepare("SELECT COUNT(*) as count FROM tb_OrdenProduccion WHERE idordenprod = ?");
                $stmt->execute([$codigo]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return $row['count'] > 0;
            }
        } catch (Exception $e) {
            error_log("Error verificando OT en SQL Server: " . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Obtener información detallada de una OT
     */
    public function getDetalle($codigo) {
        // Buscar primero en OTs manuales
        $stmt = $this->mysql->prepare("
            SELECT 
                id,
                codigo,
                descripcion,
                es_tiempo_muerto,
                fecha_creacion,
                'manual' as origen
            FROM ots_manuales 
            WHERE codigo = ? AND activo = 1
        ");
        
        $stmt->execute([$codigo]);
        $otManual = $stmt->fetch();
        
        if ($otManual) {
            return $otManual;
        }
        
        // Buscar en SQL Server usando PDO
        try {
            if ($this->sqlserver) {
                $stmt = $this->sqlserver->prepare("SELECT idordenprod, descripcion FROM tb_OrdenProduccion WHERE idordenprod = ?");
                $stmt->execute([$codigo]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($row) {
                    return [
                        'codigo' => $row['idordenprod'],
                        'descripcion' => $row['descripcion'] ?? null,
                        'es_tiempo_muerto' => false,
                        'origen' => 'sqlserver'
                    ];
                }
            }
        } catch (Exception $e) {
            error_log("Error obteniendo detalle OT de SQL Server: " . $e->getMessage());
        }
        
        return null;
    }
    
    /**
     * Obtener estadísticas de uso de OTs
     */
    public function getEstadisticasUso($fechaInicio, $fechaFin) {
        $stmt = $this->mysql->prepare("
            SELECT 
                rd.ot_codigo,
                COUNT(DISTINCT rd.reporte_id) as veces_usada,
                COUNT(DISTINCT rd.empleado_id) as empleados_distintos,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
                AVG(rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_promedio,
                MAX(r.fecha) as ultima_fecha_uso
            FROM reporte_detalles rd
            INNER JOIN reportes r ON rd.reporte_id = r.id
            WHERE r.fecha BETWEEN ? AND ?
            GROUP BY rd.ot_codigo
            ORDER BY veces_usada DESC, tiempo_total DESC
        ");
        
        $stmt->execute([$fechaInicio, $fechaFin]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener OTs más utilizadas
     */
    public function getMasUtilizadas($limite = 10, $fechaInicio = null, $fechaFin = null) {
        $query = "
            SELECT 
                rd.ot_codigo,
                COUNT(DISTINCT rd.reporte_id) as veces_usada,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total
            FROM reporte_detalles rd
            INNER JOIN reportes r ON rd.reporte_id = r.id
        ";
        
        $params = [];
        
        if ($fechaInicio && $fechaFin) {
            $query .= " WHERE r.fecha BETWEEN ? AND ?";
            $params = [$fechaInicio, $fechaFin];
        }
        
        $query .= "
            GROUP BY rd.ot_codigo
            ORDER BY veces_usada DESC, tiempo_total DESC
            LIMIT ?
        ";
        
        $params[] = $limite;
        
        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Buscar OTs por término
     */
    public function buscar($termino, $limite = 50) {
        try {
            // Obtener OTs de ambas fuentes
            $otsSQL = $this->getFromSQLServer($termino);
            $otsManuales = $this->getManuales($termino);
            
            // Combinar resultados
            $todasOTs = array_merge($otsSQL, $otsManuales);
            
            // Ordenar por código
            usort($todasOTs, function($a, $b) {
                return strcmp($a['codigo'], $b['codigo']);
            });
            
            // Limitar resultados
            return array_slice($todasOTs, 0, $limite);
            
        } catch (Exception $e) {
            error_log("Error en búsqueda de OTs: " . $e->getMessage());
            
            // En caso de error, retornar solo OTs manuales
            try {
                $otsManuales = $this->getManuales($termino);
                return array_slice($otsManuales, 0, $limite);
            } catch (Exception $e2) {
                error_log("Error obteniendo OTs manuales: " . $e2->getMessage());
                return []; // Retornar array vacío en caso de error total
            }
        }
    }
}