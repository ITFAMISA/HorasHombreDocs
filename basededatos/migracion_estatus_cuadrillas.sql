-- Migración: Agregar campo estatus a la tabla cuadrillas
-- Fecha: 2025-10-10
-- Propósito: Implementar soft-delete para cuadrillas

-- Agregar columna estatus después de supervisor_id
ALTER TABLE `cuadrillas`
ADD COLUMN `estatus` CHAR(1) NOT NULL DEFAULT 'A'
COMMENT 'A=Activo, I=Inactivo'
AFTER `supervisor_id`;

-- Actualizar todas las cuadrillas existentes a estado Activo
UPDATE `cuadrillas` SET `estatus` = 'A' WHERE `estatus` = '';

-- Verificar el cambio
SELECT * FROM cuadrillas;
