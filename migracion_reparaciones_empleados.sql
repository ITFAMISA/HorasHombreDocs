-- Script de migración para agregar asignación de empleados a reparaciones
-- Fecha: 2025-08-28
-- Objetivo: Permitir asignar tiempos de reparación a empleados específicos

-- OPCIÓN 1: Agregar campo empleado_id a tabla existente
-- =====================================================

-- 1. Agregar columna empleado_id (NULLABLE inicialmente para datos existentes)
ALTER TABLE `reporte_reparaciones` 
ADD COLUMN `empleado_id` INT(11) NULL AFTER `reporte_id`,
ADD KEY `idx_reporte_reparaciones_empleado_id` (`empleado_id`),
ADD CONSTRAINT `fk_reporte_reparaciones_empleado` 
    FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE SET NULL;

-- 2. Comentario descriptivo para la nueva columna
ALTER TABLE `reporte_reparaciones` 
MODIFY COLUMN `empleado_id` INT(11) NULL COMMENT 'Empleado que realizó la reparación (NULL = reparación general del reporte)';

-- =====================================================
-- DATOS EXISTENTES: Las reparaciones actuales quedarán con empleado_id = NULL
-- Esto significa que son reparaciones "generales" del reporte (como funciona actualmente)
-- =====================================================

-- OPCIÓN 2 (ALTERNATIVA): Nueva tabla de detalle (si prefieres mayor flexibilidad)
-- ===============================================================================

-- Esta opción permite que una reparación sea realizada por múltiples empleados
-- con distribución de tiempo específica

/*
CREATE TABLE `reporte_reparaciones_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reparacion_id` int(11) NOT NULL,
  `empleado_id` int(11) NOT NULL,
  `tiempo_asignado` int(11) NOT NULL DEFAULT 0 COMMENT 'Tiempo en minutos que trabajó este empleado',
  `observaciones` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reparaciones_detalle_reparacion_id` (`reparacion_id`),
  KEY `idx_reparaciones_detalle_empleado_id` (`empleado_id`),
  CONSTRAINT `fk_reparaciones_detalle_reparacion` 
    FOREIGN KEY (`reparacion_id`) REFERENCES `reporte_reparaciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reparaciones_detalle_empleado` 
    FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_reparacion_empleado` (`reparacion_id`, `empleado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
*/

-- =====================================================
-- VENTAJAS DE LA OPCIÓN 1 (RECOMENDADA):
-- =====================================================
-- ✓ Cambio mínimo en la BD (solo 1 columna)
-- ✓ Compatible con datos existentes
-- ✓ Fácil de implementar en el código actual
-- ✓ Mantiene la lógica actual intacta
-- ✓ Permite reparaciones "generales" (empleado_id = NULL)

-- VENTAJAS DE LA OPCIÓN 2:
-- =====================================================
-- ✓ Permite múltiples empleados por reparación
-- ✓ Distribución exacta de tiempo por empleado
-- ✓ Mayor flexibilidad futura
-- ✗ Requiere más cambios en el código
-- ✗ Consultas más complejas