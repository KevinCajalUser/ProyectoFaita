-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 08-05-2026 a las 21:08:36
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `faita_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `archivos`
--

CREATE TABLE `archivos` (
  `id_archivo` int(11) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `tipo_recurso` varchar(50) NOT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  `Url_Store` varchar(255) DEFAULT NULL,
  `formato` varchar(45) DEFAULT NULL,
  `tamaño_bytes` int(11) DEFAULT NULL,
  `materia_id_materia` int(11) NOT NULL,
  `usuarios_id_usuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `archivos`
--

INSERT INTO `archivos` (`id_archivo`, `titulo`, `tipo_recurso`, `fecha_subida`, `Url_Store`, `formato`, `tamaño_bytes`, `materia_id_materia`, `usuarios_id_usuario`) VALUES
(1, 'Resumen Segundo Parcial', 'pdf', '2026-04-17 08:05:38', NULL, 'pdf', NULL, 1, 3),
(2, 'Práctica de Consultas SQL', 'doc', '2026-04-17 08:05:38', NULL, 'docx', NULL, 1, 1),
(3, 'Apuntes de Normalización', 'pdf', '2026-04-17 08:05:38', NULL, 'pdf', NULL, 2, 3),
(4, 'Modelo Entidad-Relación', 'img', '2026-04-17 08:05:38', NULL, 'png', NULL, 1, 1),
(5, 'Ejercicios de Matrices', 'pdf', '2026-04-17 08:05:38', NULL, 'pdf', NULL, 4, 4),
(7, 'Apuntes Sistemas operativos que sirve', 'apunte', '2026-04-24 21:43:23', 'faita_69ebe3fbbcbb4.docx', 'docx', 7432825, 3, 1),
(8, 'prueba foto', 'apunte', '2026-04-24 22:27:17', 'faita_69ebee45a9868.png', 'png', 142793, 6, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `año_academico`
--

CREATE TABLE `año_academico` (
  `id_año` int(11) NOT NULL AUTO_INCREMENT,
  `descripcion` varchar(50) NOT NULL,
  PRIMARY KEY (`id_año`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `año_academico`
--

INSERT INTO `año_academico` (`id_año`, `descripcion`) VALUES
(1, '1° Año'),
(2, '2° Año'),
(3, '3° Año'),
(4, '4° Año'),
(5, '5° Año');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estado_reporte`
--

CREATE TABLE `estado_reporte` (
  `id_estado` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_estado` varchar(50) NOT NULL,
  PRIMARY KEY (`id_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `estado_reporte`
--

INSERT INTO `estado_reporte` (`id_estado`, `nombre_estado`) VALUES
(1, 'Pendiente'),
(2, 'Resuelto');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol_usuario`
--

CREATE TABLE `rol_usuario` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) NOT NULL,
  PRIMARY KEY (`id_rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rol_usuario`
--

INSERT INTO `rol_usuario` (`id_rol`, `nombre_rol`) VALUES
(1, 'Afiliado'),
(2, 'Moderador'),
(3, 'Administrador');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carrera`
--

CREATE TABLE `carrera` (
  `id_carrera` int(11) NOT NULL,
  `nombre_carrera` varchar(45) DEFAULT NULL,
  `Facultad` varchar(45) DEFAULT NULL,
  `Año_curso` int(11) DEFAULT NULL,
  `Cuatrimestre` enum('1','2') DEFAULT NULL,
  `materia_id_materia` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `descarga`
--

CREATE TABLE `descarga` (
  `id_descarga` int(11) NOT NULL,
  `id_archivo` int(11) NOT NULL,
  `fecha_descarga` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuarios_id_usuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `descarga`
--

INSERT INTO `descarga` (`id_descarga`, `id_archivo`, `fecha_descarga`, `usuarios_id_usuario`) VALUES
(1, 4, '2026-04-17 08:07:15', 1),
(2, 4, '2026-04-17 08:07:18', 1),
(4, 7, '2026-04-24 21:55:48', 1),
(5, 8, '2026-04-24 22:29:13', 7);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materia`
--

CREATE TABLE `materia` (
  `id_materia` int(11) NOT NULL,
  `Nombre_materia` varchar(100) NOT NULL,
  `cuatrimestre` enum('1','2') NOT NULL,
  `Cod_asignatura` varchar(45) DEFAULT NULL,
  `año_academico_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `materia`
--

INSERT INTO `materia` (`id_materia`, `Nombre_materia`, `cuatrimestre`, `Cod_asignatura`, `año_academico_id`) VALUES
(1, 'Bases de Datos', '1', 'BD101', 3),
(2, 'Programación I', '2', 'PR101', 1),
(3, 'Sistemas Operativos', '1', 'SO201', 2),
(4, 'Matemática', '2', 'MA101', 1),
(5, 'Teoría de la Administración (R. M. Nº 2137/16)', '1', '1-1', 1),
(6, 'portugues I', '1', '4-1', 4),
(7, 'TIF (Trabajo Integrador Final)', '1', '5.1', 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte`
--

CREATE TABLE `reporte` (
  `id_reporte` int(11) NOT NULL,
  `Motivo` varchar(255) NOT NULL,
  `Fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `Descripción` varchar(45) DEFAULT NULL,
  `estado_id` int(11) DEFAULT 1,
  `usuarios_id_usuario` int(11) NOT NULL,
  `archivos_id_archivo` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reporte`
--

INSERT INTO `reporte` (`id_reporte`, `Motivo`, `Fecha`, `Descripción`, `estado_id`, `usuarios_id_usuario`, `archivos_id_archivo`) VALUES
(1, 'Contenido incorrecto', '2026-04-17 08:05:38', 'El archivo tiene errores conceptuales graves.', 1, 3, 1),
(2, 'Archivo dañado', '2026-04-17 08:05:38', 'No se puede abrir el documento.', 1, 4, 3),
(3, 'el archivo presenta mensajes subliminales', '2026-04-17 08:11:40', NULL, 1, 1, 2),
(4, 'el archivo presenta mensajes subliminales', '2026-04-17 08:20:12', NULL, 2, 1, 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `ID_usuario` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `fotourl` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT 1,
  `nombre` varchar(255) DEFAULT NULL,
  `apellido` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`ID_usuario`, `email`, `fotourl`, `password_hash`, `rol_id`, `nombre`, `apellido`) VALUES
(1, 'kevin@faita.com', '', '1234', 3, NULL, NULL),
(2, 'ana@faita.com', '', '1234', 2, NULL, NULL),
(3, 'juan@faita.com', '', '1234', 1, NULL, NULL),
(4, 'carlos@faita.com', '', '1234', 1, NULL, NULL),
(5, 'leocajal@gmail.com', '', 'leoc', 1, NULL, NULL),
(6, 'maxigavilan@gmail.com', '', '1234', 1, NULL, NULL),
(7, 'frankiller@gmail.com', NULL, '123456', 1, NULL, NULL),
(8, 'RubenCardenas@gmail.com', NULL, 'contraseña', 1, NULL, NULL),
(9, 'keke@gmail.com', NULL, '123456', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `valoración`
--

CREATE TABLE `valoración` (
  `id_valoracion` int(11) NOT NULL,
  `puntaje` enum('1','2','3','4','5') NOT NULL,
  `comentario` varchar(255) DEFAULT NULL,
  `Fecha` datetime DEFAULT NULL,
  `usuarios_id_usuario` int(11) NOT NULL,
  `archivos_id_archivo` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `valoración`
--

INSERT INTO `valoración` (`id_valoracion`, `puntaje`, `comentario`, `Fecha`, `usuarios_id_usuario`, `archivos_id_archivo`) VALUES
(1, '5', 'Excelente resumen!', '2026-04-17 05:05:38', 3, 2),
(2, '4', 'Muy útil para el parcial', '2026-04-17 05:05:38', 4, 1),
(3, '3', 'Podría tener más detalle', '2026-04-17 05:05:38', 1, 3),
(5, '5', NULL, '2026-04-24 18:56:07', 1, 7);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `archivos`
--
ALTER TABLE `archivos`
  ADD PRIMARY KEY (`id_archivo`),
  ADD KEY `fk_archivos_materia1_idx` (`materia_id_materia`),
  ADD KEY `fk_archivos_usuarios1_idx` (`usuarios_id_usuario`);

--
-- Indices de la tabla `carrera`
--
ALTER TABLE `carrera`
  ADD PRIMARY KEY (`id_carrera`),
  ADD KEY `fk_carreras_materia1_idx` (`materia_id_materia`);

--
-- Indices de la tabla `descarga`
--
ALTER TABLE `descarga`
  ADD PRIMARY KEY (`id_descarga`),
  ADD KEY `id_archivo` (`id_archivo`),
  ADD KEY `fk_descargas_usuarios1_idx` (`usuarios_id_usuario`);

--
-- Indices de la tabla `materia`
--
ALTER TABLE `materia`
  ADD PRIMARY KEY (`id_materia`),
  ADD KEY `fk_materia_año_idx` (`año_academico_id`);

--
-- Indices de la tabla `reporte`
--
ALTER TABLE `reporte`
  ADD PRIMARY KEY (`id_reporte`),
  ADD KEY `fk_reportes_usuarios1_idx` (`usuarios_id_usuario`),
  ADD KEY `fk_reportes_archivos1_idx` (`archivos_id_archivo`),
  ADD KEY `fk_reporte_estado_idx` (`estado_id`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`ID_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `nombre` (`ID_usuario`),
  ADD KEY `fk_usuario_rol_idx` (`rol_id`);

--
-- Indices de la tabla `valoración`
--
ALTER TABLE `valoración`
  ADD PRIMARY KEY (`id_valoracion`),
  ADD KEY `fk_valoración_usuarios1_idx` (`usuarios_id_usuario`),
  ADD KEY `fk_valoración_archivos1_idx` (`archivos_id_archivo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `archivos`
--
ALTER TABLE `archivos`
  MODIFY `id_archivo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `carrera`
--
ALTER TABLE `carrera`
  MODIFY `id_carrera` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `descarga`
--
ALTER TABLE `descarga`
  MODIFY `id_descarga` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `materia`
--
ALTER TABLE `materia`
  MODIFY `id_materia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `reporte`
--
ALTER TABLE `reporte`
  MODIFY `id_reporte` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `ID_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `valoración`
--
ALTER TABLE `valoración`
  MODIFY `id_valoracion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `archivos`
--
ALTER TABLE `archivos`
  ADD CONSTRAINT `fk_archivos_materia1` FOREIGN KEY (`materia_id_materia`) REFERENCES `materia` (`id_materia`),
  ADD CONSTRAINT `fk_archivos_usuarios1` FOREIGN KEY (`usuarios_id_usuario`) REFERENCES `usuario` (`ID_usuario`);

--
-- Filtros para la tabla `carrera`
--
ALTER TABLE `carrera`
  ADD CONSTRAINT `fk_carreras_materia1` FOREIGN KEY (`materia_id_materia`) REFERENCES `materia` (`id_materia`);

--
-- Filtros para la tabla `materia`
--
ALTER TABLE `materia`
  ADD CONSTRAINT `fk_materia_año_academico` FOREIGN KEY (`año_academico_id`) REFERENCES `año_academico` (`id_año`);

--
-- Filtros para la tabla `descarga`
--
ALTER TABLE `descarga`
  ADD CONSTRAINT `descargas_ibfk_2` FOREIGN KEY (`id_archivo`) REFERENCES `archivos` (`id_archivo`),
  ADD CONSTRAINT `fk_descargas_usuarios1` FOREIGN KEY (`usuarios_id_usuario`) REFERENCES `usuario` (`ID_usuario`);

--
-- Filtros para la tabla `reporte`
--
ALTER TABLE `reporte`
  ADD CONSTRAINT `fk_reportes_archivos1` FOREIGN KEY (`archivos_id_archivo`) REFERENCES `archivos` (`id_archivo`),
  ADD CONSTRAINT `fk_reportes_usuarios1` FOREIGN KEY (`usuarios_id_usuario`) REFERENCES `usuario` (`ID_usuario`),
  ADD CONSTRAINT `fk_reporte_estado` FOREIGN KEY (`estado_id`) REFERENCES `estado_reporte` (`id_estado`);

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `rol_usuario` (`id_rol`);

--
-- Filtros para la tabla `valoración`
--
ALTER TABLE `valoración`
  ADD CONSTRAINT `fk_valoración_archivos1` FOREIGN KEY (`archivos_id_archivo`) REFERENCES `archivos` (`id_archivo`),
  ADD CONSTRAINT `fk_valoración_usuarios1` FOREIGN KEY (`usuarios_id_usuario`) REFERENCES `usuario` (`ID_usuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
