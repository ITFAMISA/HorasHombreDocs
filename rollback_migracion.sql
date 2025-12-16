-- ============================================================================
-- SCRIPT DE ROLLBACK PARA MIGRACIÓN DE BASE DE DATOS
-- Objetivo: Revertir cambios de migración en caso de problemas
-- Fecha: 2025-09-04
-- Versión: 1.0
-- PELIGROSO: Este script ELIMINA la columna empleado_id y puede causar pérdida de datos
-- ============================================================================

-- =====================================================
-- CONFIGURACIÓN INICIAL Y ADVERTENCIAS
-- =====================================================

-- Configurar modo seguro
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- Mostrar información inicial
SELECT 
    '=====================================' as '================================================',
    'INICIANDO ROLLBACK DE MIGRACIÓN' as titulo,
    NOW() as fecha_inicio,
    DATABASE() as base_datos,
    USER() as usuario,
    '⚠️  ADVERTENCIA: ESTE PROCESO PUEDE CAUSAR PÉRDIDA DE DATOS' as warning;

-- =====================================================
-- PASO 1: VERIFICAR ESTADO ACTUAL Y CONDICIONES
-- =====================================================

SELECT '=== PASO 1: VERIFICANDO ESTADO PARA ROLLBACK ===' as info;

-- Verificar que existe la columna empleado_id
SET @columna_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

SELECT 
    'Estado de columna empleado_id' as verificacion,
    CASE 
        WHEN @columna_existe = 1 THEN 'EXISTE: Se puede realizar rollback'
        WHEN @columna_existe = 0 THEN 'NO EXISTE: No hay nada que revertir'
        ELSE 'ERROR: Estado indeterminado'
    END as estado;

-- Verificar que existe el backup
SET @backup_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'backup_reporte_reparaciones_pre_migracion'
);

SELECT 
    'Estado del backup' as verificacion,
    CASE 
        WHEN @backup_existe = 1 THEN 'DISPONIBLE: Se puede restaurar desde backup'
        WHEN @backup_existe = 0 THEN 'NO DISPONIBLE: Rollback manual únicamente'
        ELSE 'ERROR: Estado indeterminado'
    END as estado;

-- Contar registros que perderían datos
SET @registros_con_empleado = 0;
IF @columna_existe = 1 THEN
    SET @registros_con_empleado = (
        SELECT COUNT(*) 
        FROM reporte_reparaciones 
        WHERE empleado_id IS NOT NULL
    );
END IF;

SELECT 
    'Impacto del rollback' as verificacion,
    @registros_con_empleado as reparaciones_perderan_asignacion_empleado,
    CASE 
        WHEN @registros_con_empleado = 0 THEN '✅ SIN PÉRDIDA DE DATOS'
        ELSE '⚠️  SE PERDERÁN ASIGNACIONES DE EMPLEADOS'
    END as advertencia;

-- =====================================================
-- PASO 2: CREAR BACKUP PRE-ROLLBACK (OPCIONAL)
-- =====================================================

SELECT '=== PASO 2: CREANDO BACKUP PRE-ROLLBACK ===' as info;

-- Solo crear backup si hay datos que se perderán
SET @crear_backup_rollback = (@columna_existe = 1 AND @registros_con_empleado > 0);

IF @crear_backup_rollback = 1 THEN
    -- Crear tabla de backup con datos que se van a perder
    DROP TABLE IF EXISTS `backup_empleados_reparaciones_rollback`;
    
    CREATE TABLE `backup_empleados_reparaciones_rollback` AS 
    SELECT 
        rr.id,
        rr.reporte_id,
        rr.ot_codigo,
        rr.tiempo_reparacion,
        rr.descripcion,
        rr.empleado_id,
        e.ficha,
        e.nombre_completo,
        r.fecha as fecha_reporte,
        r.area,
        NOW() as fecha_backup_rollback
    FROM reporte_reparaciones rr
    LEFT JOIN empleados e ON rr.empleado_id = e.id
    LEFT JOIN reportes r ON rr.reporte_id = r.id
    WHERE rr.empleado_id IS NOT NULL;
    
    SELECT 
        'BACKUP PRE-ROLLBACK CREADO' as resultado,
        COUNT(*) as asignaciones_empleados_respaldadas,
        'Tabla: backup_empleados_reparaciones_rollback' as ubicacion
    FROM backup_empleados_reparaciones_rollback;
ELSE
    SELECT 
        'BACKUP PRE-ROLLBACK NO NECESARIO' as resultado,
        'No hay asignaciones de empleados que respaldar' as motivo;
END IF;

-- =====================================================
-- PASO 3: EJECUTAR ROLLBACK (SOLO SI ES NECESARIO)
-- =====================================================

SELECT '=== PASO 3: EJECUTANDO ROLLBACK ===' as info;

-- Solo proceder si la columna existe
SET @proceder_rollback = (@columna_existe = 1);

-- PASO 3A: Eliminar constraint de clave foránea
SET @sql_drop_fk = IF(@proceder_rollback = 1,
    'ALTER TABLE reporte_reparaciones DROP FOREIGN KEY fk_reporte_reparaciones_empleado',
    'SELECT "OMITIDO: FK no existe" as resultado'
);

PREPARE stmt_drop_fk FROM @sql_drop_fk;
EXECUTE stmt_drop_fk;
DEALLOCATE PREPARE stmt_drop_fk;

-- PASO 3B: Eliminar índice
SET @sql_drop_index = IF(@proceder_rollback = 1,
    'ALTER TABLE reporte_reparaciones DROP KEY idx_reporte_reparaciones_empleado_id',
    'SELECT "OMITIDO: Índice no existe" as resultado'
);

PREPARE stmt_drop_index FROM @sql_drop_index;
EXECUTE stmt_drop_index;
DEALLOCATE PREPARE stmt_drop_index;

-- PASO 3C: Eliminar columna empleado_id
SET @sql_drop_column = IF(@proceder_rollback = 1,
    'ALTER TABLE reporte_reparaciones DROP COLUMN empleado_id',
    'SELECT "OMITIDO: Columna no existe" as resultado'
);

PREPARE stmt_drop_column FROM @sql_drop_column;
EXECUTE stmt_drop_column;
DEALLOCATE PREPARE stmt_drop_column;

-- =====================================================
-- PASO 4: VALIDAR ROLLBACK
-- =====================================================

SELECT '=== PASO 4: VALIDANDO ROLLBACK ===' as info;

-- Verificar que la columna fue eliminada
SET @columna_eliminada = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

-- Verificar que el índice fue eliminado
SET @indice_eliminado = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND INDEX_NAME = 'idx_reporte_reparaciones_empleado_id'
);

-- Verificar que la FK fue eliminada
SET @fk_eliminada = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND CONSTRAINT_NAME = 'fk_reporte_reparaciones_empleado'
);

-- Mostrar resultados de validación
SELECT 
    'VALIDACIÓN DE ROLLBACK' as tipo,
    CASE WHEN @columna_eliminada = 0 THEN '✓ OK' ELSE '✗ ERROR' END as columna_eliminada,
    CASE WHEN @indice_eliminado = 0 THEN '✓ OK' ELSE '✗ ERROR' END as indice_eliminado,
    CASE WHEN @fk_eliminada = 0 THEN '✓ OK' ELSE '✗ ERROR' END as fk_eliminada,
    CASE 
        WHEN @columna_eliminada = 0 AND @indice_eliminado = 0 AND @fk_eliminada = 0 
        THEN '✅ ROLLBACK EXITOSO' 
        ELSE '❌ REVISAR ERRORES' 
    END as estado_rollback;

-- =====================================================
-- PASO 5: MOSTRAR ESTRUCTURA FINAL
-- =====================================================

SELECT '=== PASO 5: ESTRUCTURA FINAL DESPUÉS DEL ROLLBACK ===' as info;

SELECT 
    COLUMN_NAME as columna,
    DATA_TYPE as tipo,
    IS_NULLABLE as nullable,
    COLUMN_DEFAULT as por_defecto,
    COLUMN_COMMENT as comentario
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones'
ORDER BY ORDINAL_POSITION;

-- =====================================================
-- PASO 6: RESUMEN FINAL Y INFORMACIÓN DE RECUPERACIÓN
-- =====================================================

SELECT '=== RESUMEN FINAL DEL ROLLBACK ===' as info;

-- Contar registros después del rollback
SET @registros_finales = (
    SELECT COUNT(*) FROM reporte_reparaciones
);

SELECT 
    'ROLLBACK COMPLETADO' as estado,
    @registros_finales as registros_totales_conservados,
    @registros_con_empleado as asignaciones_empleados_perdidas,
    'La base de datos ha sido revertida a la estructura anterior' as nota_importante;

-- Información sobre backups disponibles
SELECT 
    '=== INFORMACIÓN DE RECUPERACIÓN ===' as info,
    CASE 
        WHEN @backup_existe = 1 THEN 'DISPONIBLE: backup_reporte_reparaciones_pre_migracion'
        ELSE 'NO DISPONIBLE'
    END as backup_original_migracion,
    CASE 
        WHEN @crear_backup_rollback = 1 THEN 'DISPONIBLE: backup_empleados_reparaciones_rollback'
        ELSE 'NO CREADO (no había datos específicos)'
    END as backup_asignaciones_empleados,
    'Los backups contienen toda la información para restaurar si es necesario' as nota;

-- Restaurar configuración
SET FOREIGN_KEY_CHECKS = 1;

SELECT 
    '=====================================' as '================================================',
    'ROLLBACK COMPLETADO' as resultado_final,
    NOW() as fecha_finalizacion,
    'La base de datos ha sido revertida a la estructura anterior' as mensaje,
    CASE 
        WHEN @registros_con_empleado > 0 THEN 'SE PERDIERON ASIGNACIONES DE EMPLEADOS'
        ELSE 'SIN PÉRDIDA DE FUNCIONALIDAD'
    END as impacto;

-- =====================================================
-- INFORMACIÓN PARA EL DESARROLLADOR
-- =====================================================

/*
POST-ROLLBACK - INFORMACIÓN IMPORTANTE:

1. QUÉ SE REVIRTIÓ:
   ✓ Columna empleado_id eliminada de reporte_reparaciones
   ✓ Índice idx_reporte_reparaciones_empleado_id eliminado
   ✓ Constraint fk_reporte_reparaciones_empleado eliminado
   ✓ Base de datos vuelve a estructura original

2. QUÉ SE CONSERVÓ:
   ✓ Todos los registros de reparaciones existentes
   ✓ Estructura original de la tabla
   ✓ Funcionalidad básica de reparaciones

3. QUÉ SE PERDIÓ (si aplicaba):
   ✗ Asignaciones específicas de empleados a reparaciones
   ✗ Capacidad de rastrear qué empleado hizo cada reparación
   ✗ Métricas individualizadas por empleado

4. BACKUPS CREADOS:
   ✓ backup_empleados_reparaciones_rollback (si había asignaciones)
   ✓ Contiene todas las asignaciones empleado-reparación que se perdieron

5. CÓMO RESTAURAR LA FUNCIONALIDAD:
   ✓ Re-ejecutar migrar_bd_produccion.sql
   ✓ Usar backup_empleados_reparaciones_rollback para restaurar asignaciones:
   
   UPDATE reporte_reparaciones rr 
   JOIN backup_empleados_reparaciones_rollback b ON rr.id = b.id 
   SET rr.empleado_id = b.empleado_id;

6. CÓDIGO PHP:
   ✓ El código PHP debe funcionar sin modificaciones
   ✓ Las reparaciones aparecerán como "generales" nuevamente
   ✓ No habrá métricas por empleado específico

NOTA CRÍTICA:
Este rollback es DESTRUCTIVO si había asignaciones de empleados.
Usar solo en casos de emergencia o problemas graves con la migración.
*/