-- ============================================
-- Migración: Sistema de Gestión de Áreas
-- Fecha: 2025-10-24
-- Descripción: Crear tabla de áreas y migrar datos existentes
-- ============================================

-- Crear tabla de áreas
CREATE TABLE IF NOT EXISTS `areas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`),
  KEY `idx_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insertar las 14 áreas estándar del sistema
INSERT INTO `areas` (`nombre`, `activo`) VALUES
('Pintura', 1),
('Subensambles Nave 1', 1),
('Torres PV', 1),
('Mainframe', 1),
('Torres 30/40', 1),
('Subensambles Nave 3', 1),
('DM45', 1),
('Decking', 1),
('Habilitado', 1),
('Derrick', 1),
('Almacen', 1),
('Maquinados', 1),
('Materiales', 1),
('Mantenimiento', 1),
-- Áreas huérfanas encontradas en reportes/demoras existentes
('Falla eléctrica', 1),
('Maiframe', 1),
('Mf/produccion', 1),
('Pv271', 1),
('Sub ensambles nave 1', 1)
ON DUPLICATE KEY UPDATE activo = VALUES(activo);

-- Verificar que no haya áreas huérfanas en reportes
-- (Este query es solo para verificación, no hace cambios)
SELECT DISTINCT r.area, COUNT(*) as total_reportes
FROM reportes r
LEFT JOIN areas a ON r.area = a.nombre
WHERE a.id IS NULL AND r.area IS NOT NULL AND r.area != ''
GROUP BY r.area;

-- Verificar que no haya áreas huérfanas en demoras
SELECT DISTINCT d.area, COUNT(*) as total_demoras
FROM demoras d
LEFT JOIN areas a ON d.area = a.nombre
WHERE a.id IS NULL AND d.area IS NOT NULL AND d.area != ''
GROUP BY d.area;

-- Nota: Si los queries de verificación retornan resultados,
-- deberás insertar esas áreas manualmente antes de aplicar
-- constraints (si decides agregarlos en el futuro)
