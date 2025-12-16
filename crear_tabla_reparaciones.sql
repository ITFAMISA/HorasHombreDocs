-- Script para crear tabla de tiempos de reparación
CREATE TABLE `reporte_reparaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reporte_id` int(11) NOT NULL,
  `ot_codigo` varchar(50) NOT NULL,
  `tiempo_reparacion` int(11) NOT NULL DEFAULT 0,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reporte_reparaciones_reporte_id` (`reporte_id`),
  KEY `idx_reporte_reparaciones_ot_codigo` (`ot_codigo`),
  CONSTRAINT `fk_reporte_reparaciones_reporte` FOREIGN KEY (`reporte_id`) REFERENCES `reportes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;