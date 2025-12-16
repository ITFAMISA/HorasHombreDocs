-- =====================================================
-- Script: Creación de tabla usuario_qr
-- Descripción: Sistema de gestión de códigos QR para autenticación de usuarios
-- Fecha: 2025-01-05
-- =====================================================

-- Crear tabla para almacenar códigos QR de usuarios
CREATE TABLE IF NOT EXISTS usuario_qr (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_id INT NOT NULL,
    qr_code VARCHAR(64) NOT NULL UNIQUE,
    activo TINYINT(1) DEFAULT 1 COMMENT '1 = Activo, 0 = Inactivo',
    nota VARCHAR(255) DEFAULT NULL COMMENT 'Nota opcional sobre el QR',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE CASCADE,
    INDEX idx_empleado_id (empleado_id),
    INDEX idx_qr_code (qr_code),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tabla para gestionar códigos QR de autenticación de usuarios';

-- =====================================================
-- Migración de datos existentes desde AuthController
-- =====================================================

-- Insertar códigos QR que actualmente están hardcodeados en el código
INSERT INTO usuario_qr (empleado_id, qr_code, activo, nota) VALUES
(40, 'a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c', 1, 'JORGE NAVARRO - Migrado desde código'),
(506, '9f8e7d6c5b4a39281716f0e1d2c3b4f0', 1, 'VICTOR GARCIA - Migrado desde código'),
(25, '0123456789abcdef0123456789abcdef', 1, 'JOSE DOLORES MF270 - Migrado desde código'),
(68, 'fedcba9876543210fedcba9876543210', 1, 'FERNANDO NAJERA - Migrado desde código'),
(101, '1a2b3c4d5e6f708192a3b4c5d6e7f809', 1, 'JESUS SEGURA - Migrado desde código'),
(484, 'c0ffee1234567890deadbeefcafebabe', 1, 'JUAN MONCAYO - Migrado desde código'),
(464, '89ab67cd45ef0123a1b2c3d4e5f60718', 1, 'CARLOS NAVARRO - Migrado desde código'),
(97, '7e6d5c4b3a2918171625344556677889', 1, 'CARLOS GRIMALDO - Migrado desde código'),
(343, 'deadc0debeadfeedcafebabefaceb00c', 1, 'RICARDO ELI - Migrado desde código'),
(681, 'ab12cd34ef56ab78cd90ef12ab34cd56', 1, 'ABDIEL GUTIERREZ - Migrado desde código'),
(41, '33445566778899aabbccddeeff001122', 1, 'Jose Luis Valdez cuellar - Migrado desde código'),
(10, '5566778899aabbccddeeff0011223344', 1, 'Jose Luis Valdez menchaca - Migrado desde código')
ON DUPLICATE KEY UPDATE
    activo = VALUES(activo),
    nota = VALUES(nota),
    fecha_modificacion = CURRENT_TIMESTAMP;

-- =====================================================
-- Verificación de migración
-- =====================================================

-- Ver todos los códigos QR migrados con información del empleado
SELECT
    uq.id,
    uq.empleado_id,
    e.ficha,
    e.nombre_completo,
    e.tipo,
    uq.qr_code,
    uq.activo,
    uq.fecha_creacion
FROM usuario_qr uq
INNER JOIN empleados e ON uq.empleado_id = e.id
ORDER BY e.nombre_completo;

-- =====================================================
-- Estadísticas
-- =====================================================

-- Total de QR codes activos e inactivos
SELECT
    COUNT(*) as total,
    SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
    SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos
FROM usuario_qr;

-- QR codes por tipo de empleado
SELECT
    e.tipo,
    COUNT(*) as total_qr_codes,
    SUM(CASE WHEN uq.activo = 1 THEN 1 ELSE 0 END) as activos
FROM usuario_qr uq
INNER JOIN empleados e ON uq.empleado_id = e.id
GROUP BY e.tipo;
