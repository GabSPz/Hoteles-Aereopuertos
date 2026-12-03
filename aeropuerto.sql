-- =============================================================================
-- Sistema de Reservaciones - Hotel de Aeropuerto (Hotel Terminal Aérea)
-- Archivo de importación: aeropuerto.sql
-- Equipo 3: Jiménez Rivera Jesús Everardo, Orduño Hara Buntarou Emiliano,
--           Sánchez Peraza Gabriel
-- Compatible con MariaDB 10.4+ / MySQL 8.0+ (XAMPP)
--
-- Credenciales de prueba (texto plano, según la hoja de entrega):
--   Administrador:      admin   / admin123
--   Huésped registrado: huesped / huesped123
-- =============================================================================

CREATE DATABASE IF NOT EXISTS aeropuerto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aeropuerto;

SET NAMES utf8mb4;
SET time_zone = "-06:00";
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `detalle_reservacion`;
DROP TABLE IF EXISTS `imagenes_habitacion`;
DROP TABLE IF EXISTS `reservaciones`;
DROP TABLE IF EXISTS `habitaciones`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- Usuarios del sistema (administradores y huéspedes registrados)
-- -----------------------------------------------------------------------------
CREATE TABLE `usuarios` (
  `id_usuario`     INT(11)      NOT NULL AUTO_INCREMENT,
  `nombre_usuario` VARCHAR(50)  NOT NULL,
  `contrasena`     VARCHAR(255) NOT NULL,
  `email`          VARCHAR(100) DEFAULT NULL,
  `tipo_usuario`   ENUM('admin','huesped') NOT NULL DEFAULT 'huesped',
  `fecha_registro` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uk_nombre_usuario` (`nombre_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Catálogo de habitaciones
-- activo = 0 indica una baja lógica (la habitación conserva su historial)
-- -----------------------------------------------------------------------------
CREATE TABLE `habitaciones` (
  `id_habitacion` INT(11)       NOT NULL AUTO_INCREMENT,
  `codigo`        VARCHAR(5)    NOT NULL,
  `categoria`     VARCHAR(50)   NOT NULL,
  `precio`        DECIMAL(10,2) NOT NULL,
  `disponibles`   INT(11)       NOT NULL DEFAULT 0,
  `capacidad`     INT(11)       NOT NULL,
  `superficie_m2` INT(11)       NOT NULL,
  `tipo_camas`    VARCHAR(100)  NOT NULL,
  `descripcion`   TEXT          NOT NULL,
  `imagen`        VARCHAR(255)  DEFAULT NULL,
  `activo`        TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_habitacion`),
  UNIQUE KEY `uk_codigo` (`codigo`),
  KEY `idx_categoria` (`categoria`),
  CONSTRAINT `chk_precio`      CHECK (`precio` > 0),
  CONSTRAINT `chk_disponibles` CHECK (`disponibles` >= 0),
  CONSTRAINT `chk_capacidad`   CHECK (`capacidad` > 0),
  CONSTRAINT `chk_superficie`  CHECK (`superficie_m2` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Imágenes adicionales de cada habitación (una o más por habitación)
-- -----------------------------------------------------------------------------
CREATE TABLE `imagenes_habitacion` (
  `id_imagen`      INT(11)      NOT NULL AUTO_INCREMENT,
  `id_habitacion`  INT(11)      NOT NULL,
  `nombre_archivo` VARCHAR(255) NOT NULL,
  `es_principal`   TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_imagen`),
  KEY `idx_imagen_habitacion` (`id_habitacion`),
  CONSTRAINT `fk_imagen_habitacion` FOREIGN KEY (`id_habitacion`)
    REFERENCES `habitaciones` (`id_habitacion`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Reservaciones (encabezado)
-- -----------------------------------------------------------------------------
CREATE TABLE `reservaciones` (
  `id_reservacion`    INT(11)       NOT NULL AUTO_INCREMENT,
  `id_usuario`        INT(11)       NOT NULL,
  `fecha_reservacion` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_checkin`     DATE          NOT NULL,
  `fecha_checkout`    DATE          NOT NULL,
  `total`             DECIMAL(10,2) NOT NULL,
  `estado`            ENUM('pendiente','aceptada','cancelada') NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`id_reservacion`),
  KEY `idx_reservacion_usuario` (`id_usuario`),
  CONSTRAINT `fk_reservacion_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Detalle de cada reservación (habitaciones reservadas y precio histórico)
-- -----------------------------------------------------------------------------
CREATE TABLE `detalle_reservacion` (
  `id_detalle`      INT(11)       NOT NULL AUTO_INCREMENT,
  `id_reservacion`  INT(11)       NOT NULL,
  `id_habitacion`   INT(11)       NOT NULL,
  `cantidad`        INT(11)       NOT NULL,
  `precio_unitario` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_detalle_reservacion` (`id_reservacion`),
  KEY `idx_detalle_habitacion` (`id_habitacion`),
  CONSTRAINT `fk_detalle_reservacion` FOREIGN KEY (`id_reservacion`)
    REFERENCES `reservaciones` (`id_reservacion`) ON DELETE CASCADE,
  CONSTRAINT `fk_detalle_habitacion` FOREIGN KEY (`id_habitacion`)
    REFERENCES `habitaciones` (`id_habitacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Datos iniciales
-- -----------------------------------------------------------------------------
INSERT INTO `usuarios` (`id_usuario`, `nombre_usuario`, `contrasena`, `email`, `tipo_usuario`) VALUES
(1, 'admin',   'admin123',   'admin@terminalaerea.mx',   'admin'),
(2, 'huesped', 'huesped123', 'huesped@terminalaerea.mx', 'huesped');

INSERT INTO `habitaciones`
  (`id_habitacion`, `codigo`, `categoria`, `precio`, `disponibles`, `capacidad`, `superficie_m2`, `tipo_camas`, `descripcion`, `imagen`, `activo`) VALUES
(1,  'EST01', 'Habitación Estándar',   1350.00, 12, 4, 20, '2 camas matrimoniales',
     'Habitación funcional con ventanas de aislamiento acústico, escritorio, televisión y acceso rápido al servicio de traslados hacia las terminales.', 'est01_1.jpg', 1),
(2,  'EST02', 'Habitación Estándar',   1450.00,  8, 4, 20, '2 camas matrimoniales',
     'Habitación estándar en piso alto con cortinas opacas para descansar entre vuelos, conexión inalámbrica gratuita y cafetera de cortesía.', 'est02_1.jpg', 1),
(3,  'LUJ01', 'Habitación de Lujo',    1890.00,  6, 4, 28, '2 camas matrimoniales',
     'Habitación amplia con vista panorámica a las pistas, aislamiento acústico superior, cafetera de cortesía y baño con regadera de lluvia.', 'luj01_1.jpg', 1),
(4,  'LUJ02', 'Habitación de Lujo',    1990.00,  4, 4, 28, '2 camas matrimoniales',
     'Habitación de lujo en esquina con doble ventanal hacia las terminales, sillón de descanso, frigobar surtido y servicio a la habitación las 24 horas.', 'luj02_1.jpg', 1),
(5,  'EJE01', 'Ejecutiva de Negocios', 2250.00,  6, 2, 26, '1 cama extragrande',
     'Diseñada para viajeros de negocios: escritorio ergonómico, conexión de alta velocidad, impresora a solicitud y traslado prioritario a la terminal.', 'eje01_1.jpg', 1),
(6,  'EJE02', 'Ejecutiva de Negocios', 2390.00,  4, 2, 26, '1 cama extragrande',
     'Habitación ejecutiva con área de trabajo independiente, acceso a la sala de juntas del hotel y registro de salida exprés para vuelos matutinos.', 'eje02_1.jpg', 1),
(7,  'FAM01', 'Habitación Familiar',   2490.00,  5, 5, 32, '2 camas matrimoniales y 1 sofá cama matrimonial',
     'Ideal para escalas en grupo o en familia, con espacio para el equipaje, frigobar, televisión con canales infantiles y desayuno incluido.', 'fam01_1.jpg', 1),
(8,  'FAM02', 'Habitación Familiar',   2590.00,  3, 5, 32, '2 camas matrimoniales y 1 sofá cama matrimonial',
     'Habitación familiar con área de juegos para niños, cuna disponible a solicitud y traslado gratuito para toda la familia a la terminal.', 'fam02_1.jpg', 1),
(9,  'PRI01', 'Habitación Principal',  3600.00,  2, 2, 35, '1 cama extragrande',
     'Nuestra habitación más exclusiva: sala de estar independiente, aislamiento acústico total, bañera de hidromasaje y traslado privado a la terminal.', 'pri01_1.jpg', 1),
(10, 'PRI02', 'Habitación Principal',  3850.00,  1, 2, 35, '1 cama extragrande',
     'Habitación principal en el último piso con terraza privada y vista a las pistas, servicio de mayordomo y acceso a la sala de espera exclusiva.', 'pri02_1.jpg', 1);

-- Galerías iniciales: la foto _1 también queda registrada como principal.
INSERT INTO `imagenes_habitacion` (`id_habitacion`, `nombre_archivo`, `es_principal`) VALUES
(1, 'est01_1.jpg', 1), (1, 'est01_2.jpg', 0), (1, 'est01_3.jpg', 0),
(2, 'est02_1.jpg', 1), (2, 'est02_2.jpg', 0), (2, 'est02_3.jpg', 0),
(3, 'luj01_1.jpg', 1), (3, 'luj01_2.jpg', 0), (3, 'luj01_3.jpg', 0),
(4, 'luj02_1.jpg', 1), (4, 'luj02_2.jpg', 0), (4, 'luj02_3.jpg', 0),
(5, 'eje01_1.jpg', 1), (5, 'eje01_2.jpg', 0), (5, 'eje01_3.jpg', 0),
(6, 'eje02_1.jpg', 1), (6, 'eje02_2.jpg', 0), (6, 'eje02_3.jpg', 0),
(7, 'fam01_1.jpg', 1), (7, 'fam01_2.jpg', 0), (7, 'fam01_3.jpg', 0),
(8, 'fam02_1.jpg', 1), (8, 'fam02_2.jpg', 0), (8, 'fam02_3.jpg', 0),
(9, 'pri01_1.jpg', 1), (9, 'pri01_2.jpg', 0), (9, 'pri01_3.jpg', 0),
(10, 'pri02_1.jpg', 1), (10, 'pri02_2.jpg', 0), (10, 'pri02_3.jpg', 0);
