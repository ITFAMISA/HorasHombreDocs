-- ================================================
-- Script: Crear tabla supervisor_duplicados
-- Propósito: Gestionar supervisores con múltiples IDs
-- Fecha: 2025-10-28
-- ================================================

USE sistema_produccion;

-- Crear tabla si no existe
CREATE TABLE IF NOT EXISTS supervisor_duplicados (
    id_principal INT NOT NULL COMMENT 'ID del supervisor principal (con el que hace login)',
    id_duplicado INT NOT NULL COMMENT 'ID relacionado (puede ser el mismo u otro ID)',
    nota VARCHAR(255) DEFAULT NULL COMMENT 'Descripción opcional (ej: Principal - Ficha 1628)',
    activo TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=activo, 0=inactivo (soft delete)',
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación del registro',
    fecha_modificacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT 'Última modificación',

    PRIMARY KEY (id_principal, id_duplicado),

    INDEX idx_principal (id_principal),
    INDEX idx_duplicado (id_duplicado),
    INDEX idx_activo (activo),

    FOREIGN KEY (id_principal) REFERENCES empleados(id) ON DELETE CASCADE,
    FOREIGN KEY (id_duplicado) REFERENCES empleados(id) ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Mapeo de supervisores con múltiples IDs en la tabla empleados';

-- ================================================
-- DATOS INICIALES
-- Supervisores con IDs duplicados conocidos
-- ================================================

-- Limpiar datos previos (solo para instalación limpia)
-- DELETE FROM supervisor_duplicados;

-- 1. Fernando Nájera Castro (ID 68 + 9419)
INSERT INTO supervisor_duplicados (id_principal, id_duplicado, nota, activo) VALUES
(68, 68, 'Principal - Ficha 1628', 1),
(68, 9419, 'Duplicado - Ficha 0', 1)
ON DUPLICATE KEY UPDATE
    nota = VALUES(nota),
    fecha_modificacion = CURRENT_TIMESTAMP;

-- 2. Ricardo Eli González Sánchez (ID 343 + 9424)
INSERT INTO supervisor_duplicados (id_principal, id_duplicado, nota, activo) VALUES
(343, 343, 'Principal - Ficha 1361', 1),
(343, 9424, 'Duplicado - Ficha 111', 1)
ON DUPLICATE KEY UPDATE
    nota = VALUES(nota),
    fecha_modificacion = CURRENT_TIMESTAMP;

-- 3. Abdiel Enrique Gutiérrez Vázquez (ID 681 + 14121 + 14122)
INSERT INTO supervisor_duplicados (id_principal, id_duplicado, nota, activo) VALUES
(681, 681, 'Principal - Ficha 2450', 1),
(681, 14121, 'Duplicado - Ficha 88888', 1),
(681, 14122, 'Duplicado - Ficha 888888', 1)
ON DUPLICATE KEY UPDATE
    nota = VALUES(nota),
    fecha_modificacion = CURRENT_TIMESTAMP;

-- 4. Carlos Ernesto Navarro Carrizales (ID 464 + 15305)
INSERT INTO supervisor_duplicados (id_principal, id_duplicado, nota, activo) VALUES
(464, 464, 'Principal - Ficha 1836', 1),
(464, 15305, 'Duplicado - Ficha 1111111', 1)
ON DUPLICATE KEY UPDATE
    nota = VALUES(nota),
    fecha_modificacion = CURRENT_TIMESTAMP;

-- ================================================
-- Verificar datos insertados
-- ================================================

SELECT
    sd.id_principal,
    ep.nombre_completo AS nombre_principal,
    ep.ficha AS ficha_principal,
    sd.id_duplicado,
    ed.nombre_completo AS nombre_duplicado,
    ed.ficha AS ficha_duplicado,
    sd.nota,
    sd.activo
FROM supervisor_duplicados sd
LEFT JOIN empleados ep ON sd.id_principal = ep.id
LEFT JOIN empleados ed ON sd.id_duplicado = ed.id
ORDER BY sd.id_principal, sd.id_duplicado;

-- ================================================
-- Query de ejemplo: Obtener IDs relacionados
-- ================================================
-- SELECT id_duplicado FROM supervisor_duplicados
-- WHERE id_principal = 68 AND activo = 1;
-- Resultado: [68, 9419]

-- ================================================
-- FIN DEL SCRIPT
-- ================================================
