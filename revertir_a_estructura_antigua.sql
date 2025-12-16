-- ============================================================================
-- SCRIPT PARA REVERTIR A LA ESTRUCTURA ANTIGUA DE BASE DE DATOS
-- Objetivo: Eliminar las modificaciones de reparaciones con empleados
-- Fecha: 2025-09-04
-- ADVERTENCIA: Este script eliminará datos de empleados asignados a reparaciones
-- ============================================================================

-- =====================================================
-- PASO 1: VERIFICAR ESTADO ACTUAL
-- =====================================================

-- Mostrar información actual de la tabla
SELECT 
    'INFORMACIÓN ACTUAL DE LA TABLA reporte_reparaciones' as info;

SELECT 
    COLUMN_NAME,
    DATA_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT,
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones'
ORDER BY ORDINAL_POSITION;

-- Mostrar constraints actuales
SELECT 
    'CONSTRAINTS ACTUALES' as info;

SELECT 
    CONSTRAINT_NAME,
    CONSTRAINT_TYPE,
    TABLE_NAME
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones';

-- =====================================================
-- PASO 2: VERIFICAR SI HAY DATOS CON EMPLEADOS ASIGNADOS
-- =====================================================

-- Contar reparaciones con empleados asignados
SET @reparaciones_con_empleados = (
    SELECT COUNT(*) 
    FROM reporte_reparaciones 
    WHERE empleado_id IS NOT NULL
);

SELECT 
    @reparaciones_con_empleados as 'Reparaciones con empleados asignados',
    CASE 
        WHEN @reparaciones_con_empleados > 0 THEN 'ADVERTENCIA: Se perderán datos de asignación'
        ELSE 'OK: No hay datos que se pierdan'
    END as estado;

-- =====================================================
-- PASO 3: CREAR BACKUP DE DATOS ACTUALES (RECOMENDADO)
-- =====================================================

-- Crear tabla de backup con los datos actuales
DROP TABLE IF EXISTS `backup_reporte_reparaciones_con_empleados`;

CREATE TABLE `backup_reporte_reparaciones_con_empleados` AS 
SELECT 
    rr.*,
    e.ficha as empleado_ficha,
    e.nombre_completo as empleado_nombre,
    r.fecha as fecha_reporte,
    r.area
FROM reporte_reparaciones rr
LEFT JOIN empleados e ON rr.empleado_id = e.id
LEFT JOIN reportes r ON rr.reporte_id = r.id
WHERE rr.empleado_id IS NOT NULL;

SELECT 
    'BACKUP CREADO' as info,
    COUNT(*) as registros_respaldados 
FROM backup_reporte_reparaciones_con_empleados;

-- =====================================================
-- PASO 4: ELIMINAR CONSTRAINT DE CLAVE FORÁNEA
-- =====================================================

-- Verificar si existe la constraint y eliminarla
SET @fk_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND REFERENCED_TABLE_NAME = 'empleados'
);

-- Eliminar constraint si existe
SET @drop_fk_sql = IF(@fk_exists > 0,
    'ALTER TABLE reporte_reparaciones DROP FOREIGN KEY fk_reporte_reparaciones_empleado',
    'SELECT "No existe constraint de FK para empleado_id" as mensaje'
);

PREPARE drop_fk_stmt FROM @drop_fk_sql;
EXECUTE drop_fk_stmt;
DEALLOCATE PREPARE drop_fk_stmt;

-- También intentar eliminar constraint con nombres alternativos
SET @drop_fk_alt_sql = IF(@fk_exists > 0,
    'ALTER TABLE reporte_reparaciones DROP FOREIGN KEY fk_reparaciones_empleado',
    'SELECT "No existe constraint FK alternativo" as mensaje'
);

PREPARE drop_fk_alt_stmt FROM @drop_fk_alt_sql;
EXECUTE drop_fk_alt_stmt;
DEALLOCATE PREPARE drop_fk_alt_stmt;

-- =====================================================
-- PASO 5: ELIMINAR ÍNDICE DE EMPLEADO_ID
-- =====================================================

-- Verificar si existe el índice
SET @idx_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

-- Eliminar índice si existe
SET @drop_idx_sql = IF(@idx_exists > 0,
    'ALTER TABLE reporte_reparaciones DROP INDEX idx_reporte_reparaciones_empleado_id',
    'SELECT "No existe índice para empleado_id" as mensaje'
);

PREPARE drop_idx_stmt FROM @drop_idx_sql;
EXECUTE drop_idx_stmt;
DEALLOCATE PREPARE drop_idx_stmt;

-- =====================================================
-- PASO 6: ELIMINAR COLUMNA EMPLEADO_ID
-- =====================================================

-- Verificar si existe la columna
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

-- Eliminar columna si existe
SET @drop_col_sql = IF(@column_exists > 0,
    'ALTER TABLE reporte_reparaciones DROP COLUMN empleado_id',
    'SELECT "La columna empleado_id no existe" as mensaje'
);

PREPARE drop_col_stmt FROM @drop_col_sql;
EXECUTE drop_col_stmt;
DEALLOCATE PREPARE drop_col_stmt;

-- =====================================================
-- PASO 7: VERIFICAR QUE LA TABLA QUEDÓ EN ESTADO ORIGINAL
-- =====================================================

-- Mostrar estructura final
SELECT 
    'ESTRUCTURA FINAL DE LA TABLA reporte_reparaciones' as info;

SELECT 
    COLUMN_NAME,
    DATA_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones'
ORDER BY ORDINAL_POSITION;

-- =====================================================
-- PASO 8: ELIMINAR TABLAS ADICIONALES SI EXISTEN (OPCIÓN 2)
-- =====================================================

-- Eliminar tabla de detalle si existe
DROP TABLE IF EXISTS `reporte_reparaciones_detalle`;

-- Eliminar vista si existe
DROP VIEW IF EXISTS `vista_reparaciones_con_empleados`;

-- Eliminar triggers si existen
DROP TRIGGER IF EXISTS `tr_calcular_porcentaje_participacion_insert`;
DROP TRIGGER IF EXISTS `tr_calcular_porcentaje_participacion_update`;

-- Eliminar procedimiento si existe
DROP PROCEDURE IF EXISTS `sp_validar_tiempos_reparacion`;

-- =====================================================
-- PASO 9: VERIFICAR ESTADO FINAL Y MOSTRAR RESUMEN
-- =====================================================

SELECT 
    'REVERSIÓN COMPLETADA' as estado,
    'La tabla reporte_reparaciones ha sido revertida a su estado original' as mensaje;

-- Verificar que la estructura sea la original
SELECT 
    'VERIFICACIÓN FINAL' as info,
    CASE 
        WHEN (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
              WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'reporte_reparaciones' 
                AND COLUMN_NAME = 'empleado_id') = 0 
        THEN 'OK: Columna empleado_id eliminada correctamente'
        ELSE 'ERROR: La columna empleado_id todavía existe'
    END as verificacion_columna,
    CASE 
        WHEN (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
              WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'reporte_reparaciones' 
                AND COLUMN_NAME = 'empleado_id') = 0 
        THEN 'OK: Constraints eliminados correctamente'
        ELSE 'ERROR: Todavía existen constraints para empleado_id'
    END as verificacion_constraints;

-- =====================================================
-- PASO 10: MOSTRAR ESTRUCTURA FINAL ESPERADA
-- =====================================================

SELECT 
    'ESTRUCTURA FINAL ESPERADA (ORIGINAL):' as info;

/*
La tabla reporte_reparaciones debe tener únicamente estas columnas:

CREATE TABLE `reporte_reparaciones` (
  `id` int(11) NOT NULL,
  `reporte_id` int(11) NOT NULL,
  `ot_codigo` varchar(50) NOT NULL,
  `tiempo_reparacion` int(11) NOT NULL DEFAULT 0,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
*/

-- =====================================================
-- INFORMACIÓN IMPORTANTE PARA EL DESARROLLADOR
-- =====================================================

/*
DESPUÉS DE EJECUTAR ESTE SCRIPT:

1. DATOS DE BACKUP:
   - Los datos de empleados asignados están guardados en 'backup_reporte_reparaciones_con_empleados'
   - Puedes consultar esta tabla para recuperar asignaciones si es necesario

2. CÓDIGO PHP A ACTUALIZAR:
   - Remover referencias a 'empleado_id' en consultas SQL
   - Eliminar campos de empleados en formularios
   - Quitar lógica de asignación de empleados en reportes
   - Revertir cambios en archivos como:
     * reporte.php (modal de reparaciones)
     * reporte_reparaciones.php
     * export_reparaciones_excel.php
     * reporte_horas_operador_periodo_ot_nuevo.php
     * ajax_detalle_operador.php

3. FUNCIONALIDAD QUE SE PIERDE:
   - Asignación de reparaciones a empleados específicos
   - Reportes individualizados por empleado
   - Métricas de reparación por operador
   - Las reparaciones volverán a ser "generales" por supervisor

4. PARA RESTAURAR EN EL FUTURO:
   - Ejecutar 'migracion_reparaciones_empleados.sql'
   - Restaurar código PHP modificado
   - Migrar datos desde la tabla de backup si es necesario
*/

SELECT 
    'SCRIPT COMPLETADO' as estado,
    'Revisa el código PHP para eliminar referencias a empleado_id en reparaciones' as siguiente_paso;