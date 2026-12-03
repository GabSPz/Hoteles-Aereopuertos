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
(1,  'EST01', 'Habitación Estándar',   1350.00, 12, 2, 22, '1 cama extragrande',
     'Habitación práctica para escalas cortas, con cama extragrande, televisión de pantalla plana en la pared y cubierta de trabajo junto a la ventana. Ventana con aislamiento acústico, ventilador de techo y baño privado con regadera. Traslado gratuito a la terminal.', 'est01_1.jpg', 1),
(2,  'EST02', 'Habitación Estándar',   1450.00,  8, 2, 22, '1 cama extragrande',
     'Habitación estándar en piso superior, con cama extragrande, techo con iluminación indirecta y televisión de pantalla plana. Incluye cubierta de trabajo, ventilador de techo, baño privado con regadera y traslado gratuito a la terminal cada 30 minutos.', 'est02_1.jpg', 1),
(3,  'LUJ01', 'Habitación de Lujo',    1890.00,  6, 2, 28, '1 cama extragrande',
     'Habitación amplia con cama extragrande sobre base de madera, mesa redonda para dos y ventanal en arco con abundante luz natural. Muros de piedra natural, iluminación indirecta, aislamiento acústico superior y baño privado con acabados de piedra. Traslado gratuito a la terminal.', 'luj01_1.jpg', 1),
(4,  'LUJ02', 'Habitación de Lujo',    1990.00,  4, 2, 28, '1 cama extragrande',
     'Habitación de lujo en esquina, con ventanas en dos muros, cama extragrande y mesa para desayunar o trabajar. Baño privado revestido en piedra con regadera amplia, aislamiento acústico superior y traslado gratuito a la terminal.', 'luj02_1.jpg', 1),
(5,  'EJE01', 'Ejecutiva de Negocios', 2250.00,  6, 2, 28, '1 cama extragrande',
     'Pensada para viajes de trabajo: escritorio con silla, conexión a internet de alta velocidad y televisión de pantalla plana. Cama extragrande con cabecera de mosaico, pared de acento azul, ventana en arco con aislamiento acústico y baño privado. Traslado prioritario a la terminal.', 'eje01_1.jpg', 1),
(6,  'EJE02', 'Ejecutiva de Negocios', 2390.00,  4, 2, 28, '1 cama extragrande',
     'Habitación ejecutiva con área de trabajo separada de la cama, escritorio con silla y contactos al alcance. Cama extragrande, decoración en azul y blanco, ventilador de techo, baño privado con regadera y servicio de despertador para vuelos temprano. Traslado prioritario a la terminal.', 'eje02_1.jpg', 1),
(7,  'FAM01', 'Habitación Familiar',   2490.00,  5, 4, 35, '2 camas matrimoniales',
     'Habitación con 2 camas matrimoniales, ideal para familias en escala o con vuelo temprano. Espacio de sobra para el equipaje, televisión de pantalla plana y baño privado con cubierta de granito, espejo amplio y regadera. Traslado gratuito a la terminal.', 'fam01_1.jpg', 1),
(8,  'FAM02', 'Habitación Familiar',   2590.00,  3, 4, 35, '2 camas matrimoniales',
     'Habitación familiar con 2 camas matrimoniales, escritorio con silla, televisión de pantalla plana y ventilador de techo. Su distribución amplia deja lugar para maletas y carriolas, y cuenta con baño privado completo. Traslado gratuito a la terminal.', 'fam02_1.jpg', 1),
(9,  'PRI01', 'Habitación Principal',  3600.00,  2, 2, 30, '1 cama extragrande',
     'Nuestra habitación más exclusiva: tina de piedra natural integrada al espacio, lavabo de cerámica sobre cubierta de granito y cancel de vidrio. Cama extragrande, muros en azul, ventanal en arco, aislamiento acústico total y traslado privado a la terminal.', 'pri01_1.jpg', 1),
(10, 'PRI02', 'Habitación Principal',  3850.00,  1, 2, 30, '1 cama extragrande',
     'Habitación principal con baño abierto: tina amplia de piedra, lavabo de cerámica y cancel de vidrio que lo separa de la recámara. Cama extragrande, iluminación indirecta, ventanas en arco, aislamiento acústico total y traslado privado a la terminal.', 'pri02_1.jpg', 1);

-- Imágenes de cada habitación: 3 por habitación, la _1 es la principal (igual a habitaciones.imagen).
-- Cada fila apunta a un archivo propio en imagenes/habitaciones/ (ningún archivo se comparte entre filas).
INSERT INTO `imagenes_habitacion` (`id_imagen`, `id_habitacion`, `nombre_archivo`, `es_principal`) VALUES
( 1,  1, 'est01_1.jpg', 1),
( 2,  1, 'est01_2.jpg', 0),
( 3,  1, 'est01_3.jpg', 0),
( 4,  2, 'est02_1.jpg', 1),
( 5,  2, 'est02_2.jpg', 0),
( 6,  2, 'est02_3.jpg', 0),
( 7,  3, 'luj01_1.jpg', 1),
( 8,  3, 'luj01_2.jpg', 0),
( 9,  3, 'luj01_3.jpg', 0),
(10,  4, 'luj02_1.jpg', 1),
(11,  4, 'luj02_2.jpg', 0),
(12,  4, 'luj02_3.jpg', 0),
(13,  5, 'eje01_1.jpg', 1),
(14,  5, 'eje01_2.jpg', 0),
(15,  5, 'eje01_3.jpg', 0),
(16,  6, 'eje02_1.jpg', 1),
(17,  6, 'eje02_2.jpg', 0),
(18,  6, 'eje02_3.jpg', 0),
(19,  7, 'fam01_1.jpg', 1),
(20,  7, 'fam01_2.jpg', 0),
(21,  7, 'fam01_3.jpg', 0),
(22,  8, 'fam02_1.jpg', 1),
(23,  8, 'fam02_2.jpg', 0),
(24,  8, 'fam02_3.jpg', 0),
(25,  9, 'pri01_1.jpg', 1),
(26,  9, 'pri01_2.jpg', 0),
(27,  9, 'pri01_3.jpg', 0),
(28, 10, 'pri02_1.jpg', 1),
(29, 10, 'pri02_2.jpg', 0),
(30, 10, 'pri02_3.jpg', 0);
