-- Agregar columna empleado_id a la tabla reporte_reparaciones
-- Esto permite asignar reparaciones a empleados específicos

-- Verificar si la columna ya existe antes de añadirla
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'reporte_reparaciones' 
    AND COLUMN_NAME = 'empleado_id'
);

-- Solo agregar la columna si no existe
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE reporte_reparaciones ADD COLUMN empleado_id INT(11) NULL AFTER tiempo_reparacion',
    'SELECT "La columna empleado_id ya existe en reporte_reparaciones" as mensaje'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar clave foránea si la columna fue creada
SET @fk_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'reporte_reparaciones' 
    AND COLUMN_NAME = 'empleado_id'
    AND REFERENCED_TABLE_NAME = 'empleados'
);

SET @fk_sql = IF(@fk_exists = 0 AND @column_exists = 0,
    'ALTER TABLE reporte_reparaciones ADD CONSTRAINT fk_reparaciones_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE SET NULL',
    'SELECT "La clave foránea para empleado_id ya existe o no es necesaria" as mensaje'
);

PREPARE fk_stmt FROM @fk_sql;
EXECUTE fk_stmt;
DEALLOCATE PREPARE fk_stmt;

-- Mostrar resultado
SELECT 
    'Actualización completada' as estado,
    CASE 
        WHEN @column_exists = 0 THEN 'Columna empleado_id agregada a reporte_reparaciones'
        ELSE 'La columna empleado_id ya existía'
    END as resultado;