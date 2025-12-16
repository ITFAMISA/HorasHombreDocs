-- Script de implementación: Asignación de empleados a reparaciones (OPCIÓN 2)
-- Fecha: 2025-08-28
-- Objetivo: Permitir distribución de tiempo de reparación entre múltiples empleados

-- =====================================================
-- PASO 1: Crear tabla de detalle de reparaciones
-- =====================================================

CREATE TABLE `reporte_reparaciones_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reparacion_id` int(11) NOT NULL COMMENT 'FK a reporte_reparaciones.id',
  `empleado_id` int(11) NOT NULL COMMENT 'FK a empleados.id - Empleado que realizó el trabajo',
  `tiempo_asignado` int(11) NOT NULL DEFAULT 0 COMMENT 'Tiempo en minutos trabajado por este empleado',
  `porcentaje_participacion` decimal(5,2) DEFAULT NULL COMMENT 'Porcentaje de participación calculado',
  `observaciones` text DEFAULT NULL COMMENT 'Observaciones específicas del empleado',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reparaciones_detalle_reparacion_id` (`reparacion_id`),
  KEY `idx_reparaciones_detalle_empleado_id` (`empleado_id`),
  KEY `idx_reparaciones_detalle_fecha` (`fecha_creacion`),
  CONSTRAINT `fk_reparaciones_detalle_reparacion` 
    FOREIGN KEY (`reparacion_id`) REFERENCES `reporte_reparaciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reparaciones_detalle_empleado` 
    FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE,
  -- Evitar duplicados: un empleado solo puede aparecer una vez por reparación
  UNIQUE KEY `unique_reparacion_empleado` (`reparacion_id`, `empleado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci 
COMMENT='Detalle de empleados que participaron en cada reparación';

-- =====================================================
-- PASO 2: Agregar trigger para calcular porcentajes automáticamente
-- =====================================================

DELIMITER $$

CREATE TRIGGER `tr_calcular_porcentaje_participacion_insert`
AFTER INSERT ON `reporte_reparaciones_detalle`
FOR EACH ROW
BEGIN
    DECLARE total_tiempo INT DEFAULT 0;
    
    -- Obtener el tiempo total de la reparación
    SELECT tiempo_reparacion INTO total_tiempo 
    FROM reporte_reparaciones 
    WHERE id = NEW.reparacion_id;
    
    -- Actualizar porcentaje si hay tiempo total
    IF total_tiempo > 0 THEN
        UPDATE reporte_reparaciones_detalle 
        SET porcentaje_participacion = ROUND((tiempo_asignado * 100.0 / total_tiempo), 2)
        WHERE reparacion_id = NEW.reparacion_id;
    END IF;
END$$

CREATE TRIGGER `tr_calcular_porcentaje_participacion_update`
AFTER UPDATE ON `reporte_reparaciones_detalle`
FOR EACH ROW
BEGIN
    DECLARE total_tiempo INT DEFAULT 0;
    
    -- Obtener el tiempo total de la reparación
    SELECT tiempo_reparacion INTO total_tiempo 
    FROM reporte_reparaciones 
    WHERE id = NEW.reparacion_id;
    
    -- Actualizar porcentaje si hay tiempo total
    IF total_tiempo > 0 THEN
        UPDATE reporte_reparaciones_detalle 
        SET porcentaje_participacion = ROUND((tiempo_asignado * 100.0 / total_tiempo), 2)
        WHERE reparacion_id = NEW.reparacion_id;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- PASO 3: Vista para consultas optimizadas
-- =====================================================

CREATE VIEW `vista_reparaciones_con_empleados` AS
SELECT 
    -- Datos de la reparación
    rr.id as reparacion_id,
    rr.reporte_id,
    rr.ot_codigo,
    rr.tiempo_reparacion as tiempo_total,
    rr.descripcion as descripcion_reparacion,
    rr.fecha_creacion as fecha_reparacion,
    
    -- Datos del reporte
    r.fecha as fecha_reporte,
    r.area,
    r.supervisor_id,
    es.ficha as supervisor_ficha,
    es.nombre_completo as supervisor_nombre,
    
    -- Datos del empleado asignado (si existe)
    rrd.empleado_id,
    rrd.tiempo_asignado,
    rrd.porcentaje_participacion,
    rrd.observaciones as observaciones_empleado,
    ee.ficha as empleado_ficha,
    ee.nombre_completo as empleado_nombre,
    ee.puesto as empleado_puesto,
    
    -- Datos adicionales
    COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto,
    otm.descripcion as nombre_equipo
    
FROM reporte_reparaciones rr
JOIN reportes r ON rr.reporte_id = r.id
JOIN empleados es ON r.supervisor_id = es.id
LEFT JOIN reporte_reparaciones_detalle rrd ON rr.id = rrd.reparacion_id
LEFT JOIN empleados ee ON rrd.empleado_id = ee.id
LEFT JOIN ots_manuales otm ON rr.ot_codigo = otm.codigo

ORDER BY r.fecha DESC, es.nombre_completo, rr.ot_codigo;

-- =====================================================
-- PASO 4: Procedimiento para validar consistencia
-- =====================================================

DELIMITER $$

CREATE PROCEDURE `sp_validar_tiempos_reparacion`(IN reparacion_id INT)
BEGIN
    DECLARE tiempo_total INT DEFAULT 0;
    DECLARE tiempo_asignado_total INT DEFAULT 0;
    DECLARE diferencia INT DEFAULT 0;
    
    -- Obtener tiempo total de la reparación
    SELECT tiempo_reparacion INTO tiempo_total 
    FROM reporte_reparaciones 
    WHERE id = reparacion_id;
    
    -- Calcular suma de tiempos asignados
    SELECT COALESCE(SUM(tiempo_asignado), 0) INTO tiempo_asignado_total
    FROM reporte_reparaciones_detalle 
    WHERE reparacion_id = reparacion_id;
    
    SET diferencia = tiempo_total - tiempo_asignado_total;
    
    -- Mostrar resultado
    SELECT 
        reparacion_id as 'ID Reparación',
        tiempo_total as 'Tiempo Total (min)',
        tiempo_asignado_total as 'Tiempo Asignado (min)',
        diferencia as 'Diferencia (min)',
        CASE 
            WHEN diferencia = 0 THEN 'CORRECTO'
            WHEN diferencia > 0 THEN 'FALTA ASIGNAR TIEMPO'
            ELSE 'TIEMPO SOBRE-ASIGNADO'
        END as 'Estado';
END$$

DELIMITER ;

-- =====================================================
-- COMENTARIOS Y DOCUMENTACIÓN
-- =====================================================

/*
FUNCIONAMIENTO DEL NUEVO SISTEMA:

1. REPARACIONES SIN EMPLEADOS ESPECÍFICOS:
   - Solo existe registro en `reporte_reparaciones`
   - No hay registros en `reporte_reparaciones_detalle`
   - Se consideran reparaciones "generales" del supervisor

2. REPARACIONES CON EMPLEADOS ESPECÍFICOS:
   - Registro principal en `reporte_reparaciones`
   - Uno o más registros en `reporte_reparaciones_detalle`
   - La suma de `tiempo_asignado` puede ser <= `tiempo_reparacion`

3. VALIDACIONES RECOMENDADAS:
   - Verificar que SUM(tiempo_asignado) <= tiempo_reparacion
   - Evitar empleados duplicados por reparación
   - Validar que empleados pertenezcan al reporte

CONSULTAS EJEMPLO:

-- Reparaciones con empleados asignados
SELECT * FROM vista_reparaciones_con_empleados 
WHERE empleado_id IS NOT NULL;

-- Reparaciones sin empleados específicos  
SELECT * FROM vista_reparaciones_con_empleados 
WHERE empleado_id IS NULL;

-- Validar una reparación específica
CALL sp_validar_tiempos_reparacion(123);
*/