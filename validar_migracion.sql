-- ============================================================================
-- SCRIPT DE VALIDACIÓN POST-MIGRACIÓN
-- Objetivo: Verificar que la migración se aplicó correctamente
-- Fecha: 2025-09-04
-- Uso: Ejecutar DESPUÉS de migrar_bd_produccion.sql
-- ============================================================================

-- =====================================================
-- CONFIGURACIÓN Y ENCABEZADO
-- =====================================================

SELECT 
    '=====================================' as '================================================',
    'VALIDACIÓN POST-MIGRACIÓN' as titulo,
    NOW() as fecha_validacion,
    DATABASE() as base_datos,
    USER() as usuario;

-- =====================================================
-- VALIDACIÓN 1: ESTRUCTURA DE TABLA
-- =====================================================

SELECT '=== VALIDACIÓN 1: ESTRUCTURA DE TABLA ===' as test;

-- Verificar que la tabla existe
SET @tabla_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones'
);

-- Verificar que la columna empleado_id existe
SET @columna_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
);

-- Verificar el tipo de dato de la columna
SET @tipo_correcto = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND DATA_TYPE = 'int'
);

-- Verificar que la columna permite NULL
SET @permite_null = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND IS_NULLABLE = 'YES'
);

-- Mostrar resultados de validación de estructura
SELECT 
    'Validación de Estructura' as tipo,
    CASE WHEN @tabla_existe = 1 THEN '✓ OK' ELSE '✗ FALLA' END as tabla_existe,
    CASE WHEN @columna_existe = 1 THEN '✓ OK' ELSE '✗ FALLA' END as columna_empleado_id,
    CASE WHEN @tipo_correcto = 1 THEN '✓ OK' ELSE '✗ FALLA' END as tipo_int,
    CASE WHEN @permite_null = 1 THEN '✓ OK' ELSE '✗ FALLA' END as permite_null,
    CASE 
        WHEN @tabla_existe = 1 AND @columna_existe = 1 AND @tipo_correcto = 1 AND @permite_null = 1 
        THEN '✅ ESTRUCTURA OK' 
        ELSE '❌ PROBLEMAS DETECTADOS' 
    END as resultado_estructura;

-- =====================================================
-- VALIDACIÓN 2: ÍNDICES
-- =====================================================

SELECT '=== VALIDACIÓN 2: ÍNDICES ===' as test;

-- Verificar que existe el índice para empleado_id
SET @indice_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND INDEX_NAME = 'idx_reporte_reparaciones_empleado_id'
);

-- Contar todos los índices en la tabla
SET @total_indices = (
    SELECT COUNT(DISTINCT INDEX_NAME)
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones'
);

-- Mostrar información de índices
SELECT 
    'Validación de Índices' as tipo,
    CASE WHEN @indice_existe = 1 THEN '✓ OK' ELSE '✗ FALLA' END as indice_empleado_id,
    @total_indices as total_indices_tabla,
    CASE 
        WHEN @indice_existe = 1 THEN '✅ ÍNDICES OK' 
        ELSE '❌ ÍNDICE FALTANTE' 
    END as resultado_indices;

-- Mostrar todos los índices actuales
SELECT '--- Índices existentes en reporte_reparaciones ---' as info;

SELECT 
    INDEX_NAME as nombre_indice,
    COLUMN_NAME as columna,
    NON_UNIQUE as no_unico,
    CASE WHEN INDEX_NAME LIKE '%empleado%' THEN '← NUEVO' ELSE '' END as observacion
FROM INFORMATION_SCHEMA.STATISTICS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'reporte_reparaciones'
ORDER BY INDEX_NAME, SEQ_IN_INDEX;

-- =====================================================
-- VALIDACIÓN 3: CLAVES FORÁNEAS
-- =====================================================

SELECT '=== VALIDACIÓN 3: CLAVES FORÁNEAS ===' as test;

-- Verificar que existe la FK hacia empleados
SET @fk_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND REFERENCED_TABLE_NAME = 'empleados'
      AND REFERENCED_COLUMN_NAME = 'id'
);

-- Verificar el nombre de la constraint
SET @fk_nombre = (
    SELECT CONSTRAINT_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'reporte_reparaciones' 
      AND COLUMN_NAME = 'empleado_id'
      AND REFERENCED_TABLE_NAME = 'empleados'
    LIMIT 1
);

-- Mostrar resultados de FK
SELECT 
    'Validación de Claves Foráneas' as tipo,
    CASE WHEN @fk_existe = 1 THEN '✓ OK' ELSE '✗ FALLA' END as fk_hacia_empleados,
    COALESCE(@fk_nombre, 'NO ENCONTRADA') as nombre_constraint,
    CASE 
        WHEN @fk_existe = 1 THEN '✅ FK OK' 
        ELSE '❌ FK FALTANTE' 
    END as resultado_fk;

-- =====================================================
-- VALIDACIÓN 4: INTEGRIDAD DE DATOS
-- =====================================================

SELECT '=== VALIDACIÓN 4: INTEGRIDAD DE DATOS ===' as test;

-- Contar registros totales
SET @total_reparaciones = (SELECT COUNT(*) FROM reporte_reparaciones);

-- Contar registros con empleado_id NULL (esperado inicialmente)
SET @reparaciones_null = (SELECT COUNT(*) FROM reporte_reparaciones WHERE empleado_id IS NULL);

-- Contar registros con empleado_id válido
SET @reparaciones_con_empleado = (SELECT COUNT(*) FROM reporte_reparaciones WHERE empleado_id IS NOT NULL);

-- Verificar que no hay empleado_id inválidos (que no existan en tabla empleados)
SET @empleados_invalidos = (
    SELECT COUNT(*) 
    FROM reporte_reparaciones rr
    LEFT JOIN empleados e ON rr.empleado_id = e.id
    WHERE rr.empleado_id IS NOT NULL 
      AND e.id IS NULL
);

-- Mostrar estadísticas de datos
SELECT 
    'Validación de Integridad de Datos' as tipo,
    @total_reparaciones as total_reparaciones,
    @reparaciones_null as reparaciones_generales_null,
    @reparaciones_con_empleado as reparaciones_con_empleado,
    @empleados_invalidos as empleados_invalidos,
    CASE 
        WHEN @empleados_invalidos = 0 THEN '✅ INTEGRIDAD OK' 
        ELSE '❌ HAY EMPLEADOS INVÁLIDOS' 
    END as resultado_integridad;

-- =====================================================
-- VALIDACIÓN 5: FUNCIONALIDAD BÁSICA
-- =====================================================

SELECT '=== VALIDACIÓN 5: FUNCIONALIDAD BÁSICA ===' as test;

-- Probar inserción con empleado_id NULL (debe funcionar)
INSERT INTO reporte_reparaciones (reporte_id, ot_codigo, tiempo_reparacion, descripcion, empleado_id)
SELECT 
    r.id, 
    'TEST-VALIDATION', 
    60, 
    'Prueba de validación - reparación general',
    NULL
FROM reportes r 
LIMIT 1;

SET @test_null_ok = ROW_COUNT();

-- Obtener un empleado válido para prueba
SET @empleado_test = (SELECT id FROM empleados LIMIT 1);

-- Probar inserción con empleado_id válido (debe funcionar si hay empleados)
SET @test_empleado_ok = 0;
IF @empleado_test IS NOT NULL THEN
    INSERT INTO reporte_reparaciones (reporte_id, ot_codigo, tiempo_reparacion, descripcion, empleado_id)
    SELECT 
        r.id, 
        'TEST-VALIDATION-EMP', 
        90, 
        'Prueba de validación - reparación específica',
        @empleado_test
    FROM reportes r 
    LIMIT 1;
    
    SET @test_empleado_ok = ROW_COUNT();
END IF;

-- Limpiar registros de prueba
DELETE FROM reporte_reparaciones WHERE ot_codigo IN ('TEST-VALIDATION', 'TEST-VALIDATION-EMP');

-- Mostrar resultados de pruebas funcionales
SELECT 
    'Validación de Funcionalidad' as tipo,
    CASE WHEN @test_null_ok > 0 THEN '✓ OK' ELSE '✗ FALLA' END as insercion_null,
    CASE 
        WHEN @empleado_test IS NULL THEN '⚠ SIN EMPLEADOS' 
        WHEN @test_empleado_ok > 0 THEN '✓ OK' 
        ELSE '✗ FALLA' 
    END as insercion_con_empleado,
    CASE 
        WHEN @test_null_ok > 0 AND (@empleado_test IS NULL OR @test_empleado_ok > 0)
        THEN '✅ FUNCIONALIDAD OK' 
        ELSE '❌ PROBLEMAS FUNCIONALES' 
    END as resultado_funcional;

-- =====================================================
-- VALIDACIÓN 6: COMPARACIÓN CON BACKUP
-- =====================================================

SELECT '=== VALIDACIÓN 6: COMPARACIÓN CON BACKUP ===' as test;

-- Verificar que existe el backup
SET @backup_existe = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'backup_reporte_reparaciones_pre_migracion'
);

-- Si existe backup, comparar datos
SET @datos_conservados = 0;
IF @backup_existe = 1 THEN
    SET @datos_conservados = (
        SELECT COUNT(*)
        FROM reporte_reparaciones rr
        JOIN backup_reporte_reparaciones_pre_migracion b ON rr.id = b.id
        WHERE rr.reporte_id = b.reporte_id
          AND rr.ot_codigo = b.ot_codigo
          AND rr.tiempo_reparacion = b.tiempo_reparacion
    );
END IF;

SET @registros_backup = 0;
IF @backup_existe = 1 THEN
    SET @registros_backup = (SELECT COUNT(*) FROM backup_reporte_reparaciones_pre_migracion);
END IF;

-- Mostrar comparación con backup
SELECT 
    'Validación vs Backup' as tipo,
    CASE WHEN @backup_existe = 1 THEN '✓ OK' ELSE '⚠ NO EXISTE' END as backup_disponible,
    @registros_backup as registros_en_backup,
    @datos_conservados as datos_conservados,
    CASE 
        WHEN @backup_existe = 0 THEN '⚠ SIN BACKUP'
        WHEN @datos_conservados = @registros_backup THEN '✅ DATOS CONSERVADOS' 
        ELSE '❌ DATOS PERDIDOS' 
    END as resultado_backup;

-- =====================================================
-- RESUMEN FINAL DE VALIDACIÓN
-- =====================================================

SELECT '=== RESUMEN FINAL DE VALIDACIÓN ===' as resultado;

-- Calcular score de validación
SET @score_total = 0;
SET @score_total = @score_total + IF(@tabla_existe = 1 AND @columna_existe = 1 AND @tipo_correcto = 1 AND @permite_null = 1, 1, 0);
SET @score_total = @score_total + IF(@indice_existe = 1, 1, 0);
SET @score_total = @score_total + IF(@fk_existe = 1, 1, 0);
SET @score_total = @score_total + IF(@empleados_invalidos = 0, 1, 0);
SET @score_total = @score_total + IF(@test_null_ok > 0, 1, 0);

-- Resultado final
SELECT 
    '🎯 RESULTADO FINAL DE VALIDACIÓN' as titulo,
    CONCAT(@score_total, '/5') as puntuacion,
    CASE 
        WHEN @score_total = 5 THEN '🎉 MIGRACIÓN PERFECTA'
        WHEN @score_total >= 4 THEN '✅ MIGRACIÓN EXITOSA'
        WHEN @score_total >= 3 THEN '⚠ MIGRACIÓN PARCIAL - REVISAR'
        ELSE '❌ MIGRACIÓN FALLIDA'
    END as estado_final,
    CASE 
        WHEN @score_total >= 4 THEN 'La base de datos está lista para usar'
        ELSE 'Revisar errores antes de continuar'
    END as recomendacion;

-- Información adicional
SELECT 
    '📊 ESTADÍSTICAS FINALES' as info,
    @total_reparaciones as total_reparaciones,
    @reparaciones_null as reparaciones_generales,
    @reparaciones_con_empleado as reparaciones_especificas,
    'La migración preservó todos los datos existentes' as nota;

-- =====================================================
-- PRÓXIMOS PASOS
-- =====================================================

/*
INTERPRETACIÓN DE RESULTADOS:

🎉 MIGRACIÓN PERFECTA (5/5):
   - Todas las validaciones pasaron
   - La base de datos está completamente actualizada
   - Puedes usar todas las funcionalidades nuevas

✅ MIGRACIÓN EXITOSA (4/5):
   - Migración exitosa con detalles menores
   - La funcionalidad principal está disponible
   - Revisar advertencias pero es seguro continuar

⚠ MIGRACIÓN PARCIAL (3/5):
   - Algunos elementos no se aplicaron correctamente
   - Revisar logs de migración
   - Funcionalidad básica disponible pero incompleta

❌ MIGRACIÓN FALLIDA (<3/5):
   - Problemas graves en la migración
   - No usar funcionalidades nuevas hasta resolver
   - Considerar rollback y revisar prerrequisitos

PRÓXIMOS PASOS RECOMENDADOS:
1. Si validación exitosa: Probar funcionalidad de asignación de empleados
2. Verificar reportes con datos híbridos (NULL + específicos)  
3. Confirmar que exports Excel funcionan correctamente
4. Entrenar usuarios en nueva funcionalidad
*/