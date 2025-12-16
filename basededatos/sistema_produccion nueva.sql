-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 04-09-2025 a las 18:06:43
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_produccion`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuadrillas`
--

CREATE TABLE `cuadrillas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuadrilla_miembros`
--

CREATE TABLE `cuadrilla_miembros` (
  `id` int(11) NOT NULL,
  `cuadrilla_id` int(11) NOT NULL,
  `empleado_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `demoras`
--

CREATE TABLE `demoras` (
  `id` int(11) NOT NULL,
  `reporte_id` int(11) NOT NULL,
  `tipo_demora` varchar(100) NOT NULL,
  `area` varchar(100) NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_final` time NOT NULL,
  `tiempo_transcurrido` int(11) NOT NULL,
  `motivo` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

CREATE TABLE `empleados` (
  `id` int(11) NOT NULL,
  `ficha` int(11) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellido_paterno` varchar(50) NOT NULL,
  `apellido_materno` varchar(50) NOT NULL,
  `nombre_completo` varchar(200) NOT NULL,
  `fecha_ingreso` date NOT NULL,
  `estatus` char(1) NOT NULL DEFAULT 'A',
  `puesto` varchar(100) NOT NULL,
  `tipo` enum('supervisor','operador') NOT NULL DEFAULT 'operador',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ots_manuales`
--

CREATE TABLE `ots_manuales` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `es_tiempo_muerto` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes`
--

CREATE TABLE `reportes` (
  `id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `area` varchar(100) DEFAULT NULL,
  `asistencia` int(11) DEFAULT NULL,
  `fecha` date NOT NULL,
  `actividades` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte_detalles`
--

CREATE TABLE `reporte_detalles` (
  `id` int(11) NOT NULL,
  `reporte_id` int(11) NOT NULL,
  `empleado_id` int(11) NOT NULL,
  `ot_codigo` varchar(50) NOT NULL,
  `tiempo_ordinario` int(11) NOT NULL DEFAULT 0,
  `tiempo_extra` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte_estatus_ot`
--

CREATE TABLE `reporte_estatus_ot` (
  `id` int(11) NOT NULL,
  `reporte_id` int(11) NOT NULL,
  `ot_codigo` varchar(50) NOT NULL,
  `porcentaje_avance` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte_ots`
--

CREATE TABLE `reporte_ots` (
  `id` int(11) NOT NULL,
  `reporte_id` int(11) NOT NULL,
  `ot_codigo` varchar(50) NOT NULL,
  `porcentaje_avance` int(11) NOT NULL DEFAULT 0,
  `orden` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte_reparaciones`
--

CREATE TABLE `reporte_reparaciones` (
  `id` int(11) NOT NULL,
  `reporte_id` int(11) NOT NULL,
  `ot_codigo` varchar(50) NOT NULL,
  `tiempo_reparacion` int(11) NOT NULL DEFAULT 0,
  `empleado_id` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_tiempos_por_ot`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_tiempos_por_ot` (
`ot_codigo` varchar(50)
,`fecha` date
,`total_tiempo_ordinario` decimal(32,0)
,`total_tiempo_extra` decimal(32,0)
,`total_tiempo` decimal(33,0)
,`total_empleados` bigint(21)
,`total_reportes` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_tiempos_por_ot`
--
DROP TABLE IF EXISTS `vista_tiempos_por_ot`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_tiempos_por_ot`  AS SELECT `rd`.`ot_codigo` AS `ot_codigo`, `r`.`fecha` AS `fecha`, sum(`rd`.`tiempo_ordinario`) AS `total_tiempo_ordinario`, sum(`rd`.`tiempo_extra`) AS `total_tiempo_extra`, sum(`rd`.`tiempo_ordinario` + `rd`.`tiempo_extra`) AS `total_tiempo`, count(distinct `rd`.`empleado_id`) AS `total_empleados`, count(distinct `r`.`id`) AS `total_reportes` FROM (`reporte_detalles` `rd` join `reportes` `r` on(`rd`.`reporte_id` = `r`.`id`)) GROUP BY `rd`.`ot_codigo`, `r`.`fecha` ORDER BY `r`.`fecha` DESC, `rd`.`ot_codigo` ASC ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `cuadrillas`
--
ALTER TABLE `cuadrillas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supervisor_id` (`supervisor_id`);

--
-- Indices de la tabla `cuadrilla_miembros`
--
ALTER TABLE `cuadrilla_miembros`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cuadrilla_id` (`cuadrilla_id`,`empleado_id`),
  ADD KEY `empleado_id` (`empleado_id`);

--
-- Indices de la tabla `demoras`
--
ALTER TABLE `demoras`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reporte_id` (`reporte_id`);

--
-- Indices de la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ficha` (`ficha`);

--
-- Indices de la tabla `ots_manuales`
--
ALTER TABLE `ots_manuales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `reportes`
--
ALTER TABLE `reportes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supervisor_id` (`supervisor_id`);

--
-- Indices de la tabla `reporte_detalles`
--
ALTER TABLE `reporte_detalles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reporte_id` (`reporte_id`),
  ADD KEY `empleado_id` (`empleado_id`);

--
-- Indices de la tabla `reporte_estatus_ot`
--
ALTER TABLE `reporte_estatus_ot`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reporte_id` (`reporte_id`);

--
-- Indices de la tabla `reporte_ots`
--
ALTER TABLE `reporte_ots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reporte_id` (`reporte_id`,`ot_codigo`);

--
-- Indices de la tabla `reporte_reparaciones`
--
ALTER TABLE `reporte_reparaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reporte_reparaciones_reporte_id` (`reporte_id`),
  ADD KEY `idx_reporte_reparaciones_ot_codigo` (`ot_codigo`),
  ADD KEY `fk_reparaciones_empleado` (`empleado_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `cuadrillas`
--
ALTER TABLE `cuadrillas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cuadrilla_miembros`
--
ALTER TABLE `cuadrilla_miembros`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `demoras`
--
ALTER TABLE `demoras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `empleados`
--
ALTER TABLE `empleados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ots_manuales`
--
ALTER TABLE `ots_manuales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reportes`
--
ALTER TABLE `reportes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reporte_detalles`
--
ALTER TABLE `reporte_detalles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reporte_estatus_ot`
--
ALTER TABLE `reporte_estatus_ot`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reporte_ots`
--
ALTER TABLE `reporte_ots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reporte_reparaciones`
--
ALTER TABLE `reporte_reparaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cuadrillas`
--
ALTER TABLE `cuadrillas`
  ADD CONSTRAINT `cuadrillas_ibfk_1` FOREIGN KEY (`supervisor_id`) REFERENCES `empleados` (`id`);

--
-- Filtros para la tabla `cuadrilla_miembros`
--
ALTER TABLE `cuadrilla_miembros`
  ADD CONSTRAINT `cuadrilla_miembros_ibfk_1` FOREIGN KEY (`cuadrilla_id`) REFERENCES `cuadrillas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cuadrilla_miembros_ibfk_2` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `demoras`
--
ALTER TABLE `demoras`
  ADD CONSTRAINT `demoras_ibfk_1` FOREIGN KEY (`reporte_id`) REFERENCES `reportes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reportes`
--
ALTER TABLE `reportes`
  ADD CONSTRAINT `reportes_ibfk_1` FOREIGN KEY (`supervisor_id`) REFERENCES `empleados` (`id`);

--
-- Filtros para la tabla `reporte_detalles`
--
ALTER TABLE `reporte_detalles`
  ADD CONSTRAINT `reporte_detalles_ibfk_1` FOREIGN KEY (`reporte_id`) REFERENCES `reportes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reporte_detalles_ibfk_2` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`);

--
-- Filtros para la tabla `reporte_estatus_ot`
--
ALTER TABLE `reporte_estatus_ot`
  ADD CONSTRAINT `reporte_estatus_ot_ibfk_1` FOREIGN KEY (`reporte_id`) REFERENCES `reportes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reporte_ots`
--
ALTER TABLE `reporte_ots`
  ADD CONSTRAINT `reporte_ots_ibfk_1` FOREIGN KEY (`reporte_id`) REFERENCES `reportes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reporte_reparaciones`
--
ALTER TABLE `reporte_reparaciones`
  ADD CONSTRAINT `fk_reparaciones_empleado` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reporte_reparaciones_reporte` FOREIGN KEY (`reporte_id`) REFERENCES `reportes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
