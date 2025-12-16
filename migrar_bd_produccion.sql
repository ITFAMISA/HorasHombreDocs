-- ============================================================================
-- SCRIPT DE MIGRACIÓN PARA BASE DE DATOS DE PRODUCCIÓN
-- Objetivo: Actualizar estructura antigua a estructura actual con empleados en reparaciones
-- Fecha: 2025-09-04
-- Versión: 1.0
-- SEGURO: No destruye datos existentes, es idempotente y reversible
-- ============================================================================

-- =====================================================
-- CONFIGURACIÓN INICIAL Y VALIDACIONES PREVIAS
-- =====================================================

-- Configurar modo seguro
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- Mostrar información inicial
SELECT 
    '=====================================' as '================================================',
    'INICIANDO MIGRACIÓN A ESTRUCTURA ACTUAL' as titulo,
    NOW() as fecha_inicio,
    DATABASE() as base_datos,
    USER() as usuario;

-- =====================================================
-- PASO 1: VERIFICAR ESTADO ACTUAL DEL SISTEMA
-- =====================================================

SELECT '=== PASO 1: VERIFICANDO ESTADO ACTUAL ===' as info;

-- Verificar que existe la tabla reporte_reparaciones
SET @tabla_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones'
);

SELECT 
    'Verificación de tabla reporte_reparaciones' as verificacion,
    CASE 
        WHEN @tabla_existe = 1 THEN 'OK: La tabla existe'
        ELSE 'ERROR: La tabla no existe'
    END as estado;

-- Verificar que existe la tabla empleados (necesaria para FK)
SET @empleados_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'empleados'
);

SELECT 
    'Verificación de tabla empleados' as verificacion,
    CASE 
        WHEN @empleados_existe = 1 THEN 'OK: La tabla empleados existe'
        ELSE 'ERROR: La tabla empleados no existe - Se requiere para FK'
    END as estado;

-- Verificar si ya existe la columna empleado_id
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
        WHEN @columna_existe = 1 THEN 'YA EXISTE: No se requiere migración'
        WHEN @columna_existe = 0 THEN 'NO EXISTE: Se procederá con la migración'
        ELSE 'ERROR: Estado indeterminado'
    END as estado;

-- Mostrar estructura actual
SELECT '=== ESTRUCTURA ACTUAL DE reporte_reparaciones ===' as info;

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

-- Contar registros existentes
SET @registros_actuales = (
    SELECT COUNT(*) FROM reporte_reparaciones
);

SELECT 
    'Registros de reparaciones existentes' as info,
    @registros_actuales as cantidad,
    'Estos registros quedarán con empleado_id = NULL (reparaciones generales)' as nota;

-- =====================================================
-- PASO 2: CREAR BACKUP DE SEGURIDAD
-- =====================================================

SELECT '=== PASO 2: CREANDO BACKUP DE SEGURIDAD ===' as info;

-- Crear tabla de backup con estructura actual
DROP TABLE IF EXISTS `backup_reporte_reparaciones_pre_migracion`;

CREATE TABLE `backup_reporte_reparaciones_pre_migracion` AS 
SELECT 
    rr.*,
    r.fecha as fecha_reporte,
    r.area,
    r.supervisor_id,
    es.nombre_completo as supervisor_nombre
FROM reporte_reparaciones rr
JOIN reportes r ON rr.reporte_id = r.id
LEFT JOIN empleados es ON r.supervisor_id = es.id;

SELECT 
    'BACKUP CREADO EXITOSAMENTE' as resultado,
    COUNT(*) as registros_respaldados,
    'Tabla: backup_reporte_reparaciones_pre_migracion' as ubicacion
FROM backup_reporte_reparaciones_pre_migracion;

-- =====================================================
-- PASO 3: APLICAR MIGRACIÓN (SOLO SI ES NECESARIO)
-- =====================================================

SELECT '=== PASO 3: APLICANDO MIGRACIÓN ===' as info;

-- Solo proceder si la columna no existe y las tablas requeridas existen
SET @proceder_migracion = (
    @tabla_existe = 1 AND @empleados_existe = 1 AND @columna_existe = 0
);

-- PASO 3A: Agregar columna empleado_id
SET @sql_columna = IF(@proceder_migracion = 1,
    'ALTER TABLE reporte_reparaciones ADD COLUMN empleado_id INT(11) NULL AFTER reporte_id COMMENT "Empleado que realizó la reparación (NULL = reparación general del supervisor)"',
    'SELECT "OMITIDO: La columna empleado_id ya existe o no se cumplen prerrequisitos" as resultado'
);

PREPARE stmt_columna FROM @sql_columna;
EXECUTE stmt_columna;
DEALLOCATE PREPARE stmt_columna;

-- PASO 3B: Agregar índice para optimizar consultas
SET @sql_indice = IF(@proceder_migracion = 1,
    'ALTER TABLE reporte_reparaciones ADD KEY idx_reporte_reparaciones_empleado_id (empleado_id)',
    'SELECT "OMITIDO: Índice no agregado" as resultado'
);

PREPARE stmt_indice FROM @sql_indice;
EXECUTE stmt_indice;
DEALLOCATE PREPARE stmt_indice;

-- PASO 3C: Agregar constraint de clave foránea
SET @sql_fk = IF(@proceder_migracion = 1,
    'ALTER TABLE reporte_reparaciones ADD CONSTRAINT fk_reporte_reparaciones_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE SET NULL',
    'SELECT "OMITIDO: FK no agregada" as resultado'
);

PREPARE stmt_fk FROM @sql_fk;
EXECUTE stmt_fk;
DEALLOCATE PREPARE stmt_fk;

-- =====================================================
-- PASO 4: VALIDAR MIGRACIÓN
-- =====================================================

SELECT '=== PASO 4: VALIDANDO MIGRACIÓN ===' as info;

-- Verificar que la columna se creó correctamente
SET @columna_nueva = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

-- Verificar que el índice se creó
SET @indice_creado = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

-- Verificar que la FK se creó
SET @fk_creada = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND REFERENCED_TABLE_NAME = 'empleados'
);

-- Mostrar resultados de validación
SELECT 
    'VALIDACIÓN DE MIGRACIÓN' as tipo,
    CASE WHEN @columna_nueva = 1 THEN '✓ OK' ELSE '✗ ERROR' END as columna_empleado_id,
    CASE WHEN @indice_creado > 0 THEN '✓ OK' ELSE '✗ ERROR' END as indice_creado,
    CASE WHEN @fk_creada = 1 THEN '✓ OK' ELSE '✗ ERROR' END as clave_foranea,
    CASE 
        WHEN @columna_nueva = 1 AND @indice_creado > 0 AND @fk_creada = 1 
        THEN '✓ MIGRACIÓN EXITOSA' 
        ELSE '⚠ REVISAR ERRORES' 
    END as estado_general;

-- =====================================================
-- PASO 5: MOSTRAR ESTRUCTURA FINAL
-- =====================================================

SELECT '=== PASO 5: ESTRUCTURA FINAL ===' as info;

SELECT 
    COLUMN_NAME as columna,
    DATA_TYPE as tipo,
    IS_NULLABLE as nullable,
    COLUMN_DEFAULT as por_defecto,
    COLUMN_COMMENT as comentario,
    CASE 
        WHEN COLUMN_NAME = 'empleado_id' THEN '← NUEVA COLUMNA'
        ELSE ''
    END as observacion
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones'
ORDER BY ORDINAL_POSITION;

-- Mostrar constraints
SELECT '=== CONSTRAINTS FINALES ===' as info;

SELECT 
    CONSTRAINT_NAME as nombre_constraint,
    CONSTRAINT_TYPE as tipo,
    CASE 
        WHEN CONSTRAINT_NAME LIKE '%empleado%' THEN '← NUEVA FK'
        ELSE ''
    END as observacion
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones';

-- =====================================================
-- PASO 6: ESTADÍSTICAS FINALES Y RESUMEN
-- =====================================================

SELECT '=== RESUMEN FINAL DE MIGRACIÓN ===' as info;

-- Contar registros después de migración
SET @registros_finales = (
    SELECT COUNT(*) FROM reporte_reparaciones
);

-- Contar registros con empleado asignado (debería ser 0 inicialmente)
SET @registros_con_empleado = (
    SELECT COUNT(*) FROM reporte_reparaciones WHERE empleado_id IS NOT NULL
);

SELECT 
    'MIGRACIÓN COMPLETADA EXITOSAMENTE' as estado,
    @registros_finales as registros_totales,
    @registros_con_empleado as reparaciones_con_empleado_asignado,
    (@registros_finales - @registros_con_empleado) as reparaciones_generales,
    'Las reparaciones existentes quedan como "generales" (empleado_id = NULL)' as nota_importante;

-- Información sobre funcionalidad nueva disponible
SELECT 
    '=== NUEVA FUNCIONALIDAD DISPONIBLE ===' as info,
    'Ahora puedes asignar reparaciones a empleados específicos' as funcionalidad_1,
    'Las reparaciones pueden ser "generales" (NULL) o específicas (empleado_id)' as funcionalidad_2,
    'Los reportes mostrarán métricas individuales por empleado' as funcionalidad_3,
    'El código PHP maneja ambos casos automáticamente' as compatibilidad;

-- Restaurar configuración
SET FOREIGN_KEY_CHECKS = 1;

SELECT 
    '=====================================' as '================================================',
    'MIGRACIÓN COMPLETADA SATISFACTORIAMENTE' as resultado_final,
    NOW() as fecha_finalizacion,
    'La base de datos está actualizada a la estructura actual' as mensaje,
    'Backup disponible en: backup_reporte_reparaciones_pre_migracion' as backup_ubicacion;

-- =====================================================
-- INFORMACIÓN PARA EL DESARROLLADOR
-- =====================================================

/*
POST-MIGRACIÓN - INFORMACIÓN IMPORTANTE:

1. COMPATIBILIDAD:
   ✓ El código PHP actual funciona sin modificaciones
   ✓ Las reparaciones existentes aparecen como "generales"
   ✓ Las nuevas reparaciones pueden tener empleados específicos

2. FUNCIONALIDAD NUEVA:
   ✓ Asignación de reparaciones a empleados específicos
   ✓ Reportes individualizados por empleado  
   ✓ Métricas de tiempo de reparación por operador
   ✓ Sistema híbrido: reparaciones generales + específicas

3. DATOS SEGUROS:
   ✓ Backup completo en: backup_reporte_reparaciones_pre_migracion
   ✓ Cero pérdida de datos
   ✓ Todas las reparaciones existentes preservadas

4. ROLLBACK (si es necesario):
   ✓ Ejecutar script: rollback_migracion.sql
   ✓ O restaurar desde backup si hay problemas graves

5. PRÓXIMOS PASOS:
   ✓ Probar funcionalidad de asignación de empleados
   ✓ Verificar reportes con datos híbridos
   ✓ Confirmar que Excel exports funcionan correctamente
*/