-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2025 at 10:47 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `urbano`
--

-- --------------------------------------------------------

--
-- Table structure for table `detalle_reservacion`
--

CREATE TABLE `detalle_reservacion` (
  `id_detalle` int(11) NOT NULL,
  `id_reservacion` int(11) DEFAULT NULL,
  `id_habitacion` int(11) DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detalle_reservacion`
--

INSERT INTO `detalle_reservacion` (`id_detalle`, `id_reservacion`, `id_habitacion`, `cantidad`, `precio_unitario`) VALUES
(1, 1, 1, 1, 800.00),
(2, 2, 2, 7, 1200.00),
(4, 4, 1, 2, 800.00),
(7, 7, 2, 1, 1200.00),
(8, 8, 1, 1, 800.00),
(9, 9, 1, 1, 800.00),
(10, 10, 1, 1, 800.00),
(11, 11, 1, 1, 800.00),
(12, 12, 2, 1, 1200.00),
(13, 13, 4, 1, 1500.00),
(14, 14, 2, 1, 1200.00),
(15, 15, 2, 2, 1200.00),
(16, 16, 5, 1, 2000.00),
(17, 17, 5, 1, 2000.00),
(18, 18, 5, 1, 2000.00),
(19, 19, 4, 1, 1500.00),
(20, 20, 5, 1, 2000.00),
(21, 21, 2, 1, 1200.00),
(22, 22, 8, 1, 1000.00);

-- --------------------------------------------------------

--
-- Table structure for table `habitaciones`
--

CREATE TABLE `habitaciones` (
  `id_habitacion` int(11) NOT NULL,
  `codigo` varchar(5) NOT NULL,
  `categoria` varchar(50) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `disponibles` int(11) NOT NULL,
  `capacidad` int(11) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `habitaciones`
--

INSERT INTO `habitaciones` (`id_habitacion`, `codigo`, `categoria`, `precio`, `disponibles`, `capacidad`, `descripcion`, `imagen`, `activo`) VALUES
(1, 'SVSN8', 'Sencilla', 800.00, 5, 1, 'Habitaciones sencillas ideales para viajeros de negocios', 'hab_SVSN8_1763688351.webp', 1),
(2, 'DKSD2', 'Doble', 1200.00, 5, 2, 'Habitaciones dobles con vista a la ciudad', 'hab_DKSD2_1764020828.webp', 1),
(4, 'SIOP4', 'Suite', 1500.00, 8, 3, 'Habitaciones de lujo para VIPs con cama King Size', 'sin imagen asociada', 1),
(5, 'EJOS7', 'Ejecutiva', 2000.00, 1, 2, 'Habitaciones con sala de juntas y servicio Wi-Fi dedicado de alta velocidad', 'sin imagen asociada', 1),
(8, 'ARFE2', 'Sencilla', 1000.00, 10, 1, '1', 'sin imagen asociada', 1),
(9, 'ARFE3', 'Sencilla', 1000.00, 2, 1, '3', 'sin imagen asociada', 1),
(10, 'ARFE4', 'Sencilla', 1000.00, 5, 5, '5', 'sin imagen asociada', 1),
(12, 'DKTR7', 'Doble', 2000.00, 7, 4, 'test', 'sin imagen asociada', 1),
(13, 'EJOR4', 'Ejecutiva', 4000.00, 5, 2, 'Habitación ejecutiva para conferencias ', 'sin imagen asociada', 1);

-- --------------------------------------------------------

--
-- Table structure for table `reservaciones`
--

CREATE TABLE `reservaciones` (
  `id_reservacion` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `fecha_reservacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_checkin` date NOT NULL,
  `fecha_checkout` date NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `estado` enum('pendiente','aceptada','cancelada') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservaciones`
--

INSERT INTO `reservaciones` (`id_reservacion`, `id_usuario`, `fecha_reservacion`, `fecha_checkin`, `fecha_checkout`, `total`, `estado`) VALUES
(1, 1, '2025-11-16 23:51:06', '2025-11-17', '2025-11-20', 2400.00, 'aceptada'),
(2, 1, '2025-11-16 23:53:43', '2026-12-01', '2026-12-03', 16800.00, 'aceptada'),
(4, 1, '2025-11-17 00:05:49', '2027-02-01', '2027-02-03', 3200.00, 'aceptada'),
(7, 1, '2025-11-17 00:07:56', '2027-12-02', '2027-12-04', 2400.00, 'aceptada'),
(8, 1, '2025-11-17 00:55:19', '2029-02-03', '2029-02-05', 1600.00, 'aceptada'),
(9, 1, '2025-11-17 01:11:42', '2025-11-28', '2025-11-30', 1600.00, 'aceptada'),
(10, 1, '2025-11-20 06:58:19', '2025-11-21', '2025-11-23', 1600.00, 'aceptada'),
(11, 1, '2025-11-20 06:59:10', '2025-11-21', '2025-11-23', 1600.00, 'aceptada'),
(12, 1, '2025-11-20 07:00:31', '2025-11-20', '2025-11-22', 2400.00, 'aceptada'),
(13, 1, '2025-11-20 07:02:07', '2025-11-20', '2025-11-23', 4500.00, 'aceptada'),
(14, 1, '2025-11-20 07:02:57', '2025-11-20', '2025-11-23', 3600.00, 'aceptada'),
(15, 1, '2025-11-20 07:04:51', '2025-11-20', '2025-11-22', 4800.00, 'aceptada'),
(16, 1, '2025-11-20 07:10:40', '2025-11-20', '2025-11-23', 6000.00, 'aceptada'),
(17, 1, '2025-11-20 07:12:50', '2025-11-20', '2025-11-23', 6000.00, 'aceptada'),
(18, 1, '2025-11-20 07:15:21', '2025-11-20', '2025-11-23', 6000.00, 'aceptada'),
(19, 1, '2025-11-20 07:16:35', '2025-11-22', '2025-11-24', 3000.00, 'aceptada'),
(20, 1, '2025-11-20 07:20:56', '2025-11-20', '2025-11-30', 20000.00, 'aceptada'),
(21, 1, '2025-11-21 01:21:06', '2025-11-21', '2025-11-23', 2400.00, 'aceptada'),
(22, 1, '2025-11-21 02:43:25', '2025-11-22', '2025-11-24', 2000.00, 'aceptada');

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `email` varchar(50) DEFAULT NULL,
  `tipo_usuario` enum('admin','huesped') DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_usuario`, `contrasena`, `email`, `tipo_usuario`, `fecha_registro`) VALUES
(1, 'admin', 'admin123', 'admin@hotel.com', 'admin', '2025-11-08 17:15:22'),
(2, 'huesped1', 'huesped123', 'huesped@email.com', 'huesped', '2025-11-08 17:15:22');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detalle_reservacion`
--
ALTER TABLE `detalle_reservacion`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_reservacion` (`id_reservacion`),
  ADD KEY `id_habitacion` (`id_habitacion`);

--
-- Indexes for table `habitaciones`
--
ALTER TABLE `habitaciones`
  ADD PRIMARY KEY (`id_habitacion`),
  ADD UNIQUE KEY `numero` (`codigo`);

--
-- Indexes for table `reservaciones`
--
ALTER TABLE `reservaciones`
  ADD PRIMARY KEY (`id_reservacion`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detalle_reservacion`
--
ALTER TABLE `detalle_reservacion`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `habitaciones`
--
ALTER TABLE `habitaciones`
  MODIFY `id_habitacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `reservaciones`
--
ALTER TABLE `reservaciones`
  MODIFY `id_reservacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detalle_reservacion`
--
ALTER TABLE `detalle_reservacion`
  ADD CONSTRAINT `detalle_reservacion_ibfk_1` FOREIGN KEY (`id_reservacion`) REFERENCES `reservaciones` (`id_reservacion`),
  ADD CONSTRAINT `detalle_reservacion_ibfk_2` FOREIGN KEY (`id_habitacion`) REFERENCES `habitaciones` (`id_habitacion`);

--
-- Constraints for table `reservaciones`
--
ALTER TABLE `reservaciones`
  ADD CONSTRAINT `reservaciones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
