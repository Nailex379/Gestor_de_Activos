-- Backup SQL generado automáticamente
-- Base de datos: gestor_activosdb
-- Fecha: 02/07/2026 16:22:55

CREATE TABLE `activos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('Laptop','Desktop','Celular','Servidor','Monitor','Periférico','Dispositivo de Red','Impresora','Almacenamiento','Otro') NOT NULL DEFAULT 'Otro',
  `name` varchar(100) NOT NULL,
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `numero_serie` varchar(50) DEFAULT NULL,
  `fecha_compra` date DEFAULT NULL,
  `fecha_mantenimiento` date DEFAULT NULL,
  `costo_compra` decimal(10,2) DEFAULT NULL,
  `status` enum('Activo','En Mantenimiento','Retirado','Mtto Pendiente') DEFAULT 'Activo',
  `asignado_a` varchar(100) NOT NULL DEFAULT 'Sin Asignar',
  `ubicacion` varchar(100) DEFAULT '',
  `plan_cel` varchar(250) DEFAULT '',
  `num_cel` varchar(100) DEFAULT '',
  `cuenta_cel` varchar(100) DEFAULT '',
  `notas` text DEFAULT NULL,
  `cantidad` int(11) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_serie` (`numero_serie`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `activos` VALUES ('1', 'Laptop', 'ThinkPad T14', 'Lenovo', 'ThinkPad T14 Gen 2', 'SNLP123456789', '2023-02-10', '0000-00-00', '1500.00', 'Activo', 'Gabriel Toscano', 'Oficina Central', '', '', '', 'Equipo de desarrollo, 16GB RAM, SSD 512GB', '1', '2025-08-27 14:02:07', '2025-08-29 14:03:32');
INSERT INTO `activos` VALUES ('2', 'Desktop', 'Workstation HP Z4', 'HP', 'Z4 G4', 'SNDT987654321', '2022-11-15', '2023-11-10', '2500.00', 'Activo', 'Carlos Rodríguez', 'Departamento Diseño', '', '', '', 'Estación de trabajo para diseño gráfico', '1', '2025-08-27 14:02:07', '2025-08-27 14:02:07');
INSERT INTO `activos` VALUES ('3', 'Monitor', 'Monitor Dell 27\"', 'Dell', 'U2720Q', 'SNMN456789123', '2023-04-05', '0000-00-00', '450.00', 'Activo', 'Oficina Central', 'Oficina Central', '', '', '', 'Monitor 4K USB-C.', '3', '2025-08-27 14:02:07', '2025-09-26 08:18:53');
INSERT INTO `activos` VALUES ('4', 'Servidor', 'Servidor Dell R740', 'Dell', 'PowerEdge R740', 'SNSV789123456', '2022-08-20', '0000-00-00', '8500.00', 'Activo', 'Sin Asignar', 'Sala de Servidores', '', '', '', 'Servidor principal de aplicaciones', '1', '2025-08-27 14:02:07', '2025-09-06 08:27:50');
INSERT INTO `activos` VALUES ('5', 'Impresora', 'Multifuncional HP', 'HP', 'LaserJet MFP M428fdw', 'SNIM321654987', '2023-07-12', '2024-01-10', '600.00', 'En Mantenimiento', 'Sin Asignar', 'Área Administrativa', '', '', '', 'Requiere mantenimiento preventivo', '1', '2025-08-27 14:02:07', '2025-08-27 14:02:07');
INSERT INTO `activos` VALUES ('7', 'Celular', 'iPhone 13 Pro', 'Apple', 'iPhone 13 Pro', 'IMEI123456789012345', '2023-03-15', '2024-03-01', '1200.00', 'Activo', 'Gabriel Toscano', 'Oficina Central', 'Plan Premium 10GB', '+1234567890', 'usuario.corp@empresa.com', 'Asignado a Gerente de Ventas', '1', '2025-08-27 14:04:36', '2025-08-29 14:03:32');
INSERT INTO `activos` VALUES ('8', 'Celular', 'Samsung Galaxy S22', 'Samsung', 'Galaxy S22', 'IMEI987654321098765', '2023-05-20', '0000-00-00', '950.00', 'En Mantenimiento', 'Luis Santana', 'Taller Técnico', 'Plan Empresarial 15GB', '+0987654321', 'tecnico1@empresa.com', 'En reparación por daño accidental', '1', '2025-08-27 14:04:36', '2025-09-08 15:17:57');
INSERT INTO `activos` VALUES ('9', 'Celular', 'Google Pixel 7', 'Google', 'Pixel 7', 'IMEI456789012345678', '2023-08-10', NULL, '850.00', 'Activo', 'Juan Velazques', 'Sucursal Norte', 'Plan Básico 5GB', '+5678901234', 'vendedor2@empresa.com', 'Equipo nuevo, incluye funda protectora', '1', '2025-08-27 14:04:36', '2025-08-30 09:51:35');
INSERT INTO `activos` VALUES ('10', 'Celular', 'Xiaomi Redmi Note 11', 'Xiaomi', 'Redmi Note 11', 'IMEI321098765432109', '2023-01-30', '0000-00-00', '300.00', 'Activo', 'Noelle Reind', 'Almacén', 'Plan Económico 3GB', '+4321098765', 'asistente@empresa.com', 'Solucionado el error de carga.', '1', '2025-08-27 14:04:36', '2025-09-05 08:25:45');
INSERT INTO `activos` VALUES ('11', 'Celular', 'celular', 'Alcatel', '3T8', '12981029100', '2025-08-19', '0000-00-00', '100.00', 'Activo', 'Sin Asignar', 'Sucursal Norte', 'Plan 500Gb 50 palos', '6182-1233', '', 'test', '1', '2025-08-27 14:55:42', '2025-08-30 11:49:39');
INSERT INTO `activos` VALUES ('12', 'Celular', 'Móvil', 'Xiaomi', 'POCO X7', 'JIK234123NO123KO12', '2025-08-27', '0000-00-00', '300.00', 'Activo', 'Elian Alonso', 'Oficina Central', 'Plan 100Gb ⬆️⬇️ B./200', '2323232', 'HuaweiCloud.com', 'gaming... no no i mean work', '1', '2025-08-27 15:00:40', '2025-08-30 11:59:28');
INSERT INTO `activos` VALUES ('14', 'Almacenamiento', 'SSD', 'Crucial', 'T705', '12812012', '2025-08-20', '0000-00-00', '202.00', 'Activo', 'Sin Asignar', 'Sala de Cableado', '', '', '', '', '1', '2025-08-27 16:32:49', '2025-08-28 16:05:34');
INSERT INTO `activos` VALUES ('15', 'Desktop', 'PC Dell', 'Dell', 'Optiplex 3070', '121231', '2011-06-21', '0000-00-00', '560.00', 'En Mantenimiento', 'Juan Velazques', 'Villa Grecia', '', '', '', 'pantalla teclado puertocarga placa base touchpad', '1', '2025-08-28 11:15:48', '2025-12-01 16:32:27');
INSERT INTO `activos` VALUES ('17', 'Laptop', 'LaptopDell', 'Dell', 'Vostro14 3000', '231232s11s', '2025-08-07', '0000-00-00', '450.00', 'Activo', 'Elian Alonso', 'Rodsa, La arena.', '', '', '', 'Boeing 737', '1', '2025-08-28 16:04:16', '2025-08-30 11:56:31');
INSERT INTO `activos` VALUES ('18', 'Laptop', 'Laptop Ejecutiva HP', 'HP', 'EliteBook 840 G7', 'HP1234567890', '2023-03-15', '2024-03-15', '1250.00', 'Activo', 'Saul Mendez', 'Oficina Central', '', '', '', 'Laptop para uso ejecutivo, 16GB RAM, SSD 512GB', '1', '2025-09-01 14:32:43', '2025-09-01 14:43:04');
INSERT INTO `activos` VALUES ('19', 'Laptop', 'Laptop Oficina Dell', 'Dell', 'Latitude 3540', 'DL9876543210', '2023-05-20', '0000-00-00', '940.00', 'Activo', 'Eduardo Espino', 'Departamento IT', '', '', '', 'Equipo de anterior trabajador. charger missing', '1', '2025-09-01 14:32:43', '2025-09-18 13:50:14');
INSERT INTO `activos` VALUES ('20', 'Laptop', 'Laptop Administración Lenovo', 'Lenovo', 'ThinkPad T14', 'LN4567890123', '2023-08-10', '2024-08-10', '1100.00', 'Activo', 'Sin Asignar', 'Gerencia', '', '', '', 'ThinkPad con lector de huellas, 8GB RAM', '1', '2025-09-01 14:32:43', '2025-09-01 14:32:43');
INSERT INTO `activos` VALUES ('21', 'Laptop', 'Laptop Ventas Acer', 'Acer', 'Swift 3', 'AC7890123456', '2023-11-05', '2024-11-05', '850.00', 'Activo', 'Sin Asignar', 'Área de Ventas', '', '', '', 'Laptop económica para equipo de ventas', '1', '2025-09-01 14:32:43', '2025-09-01 14:32:43');
INSERT INTO `activos` VALUES ('22', 'Desktop', 'Desktop Workstation HP', 'HP', 'Z2 Tower G5', 'HPZ212345678', '2023-02-10', '0000-00-00', '2200.00', 'Activo', 'Julio Terrientes', 'Diseño Gráfico', '', '', '', 'Workstation para diseño, RTX 3060, 64GB RAM', '1', '2025-09-01 14:32:43', '2025-09-11 15:56:16');
INSERT INTO `activos` VALUES ('23', 'Desktop', 'Desktop Servicio Técnico', 'Dell', 'OptiPlex 3090', 'DLOP34567890', '2023-06-18', '2024-06-18', '950.00', 'Activo', 'Sin Asignar', 'Soporte Técnico', '', '', '', 'Equipo para reparaciones y testing', '1', '2025-09-01 14:32:43', '2025-09-01 14:32:43');
INSERT INTO `activos` VALUES ('24', 'Desktop', 'Desktop Recepción', 'Lenovo', 'ThinkCentre M75q', 'LNTC78901234', '2023-09-22', '2024-09-22', '780.00', 'Activo', 'Sin Asignar', 'Recepción', '', '', '', 'Computador pequeño para área de recepción', '1', '2025-09-01 14:32:43', '2025-09-01 14:32:43');
INSERT INTO `activos` VALUES ('25', 'Desktop', 'Desktop Almacén', 'Acer', 'Veriton X2660G', 'ACVX56789012', '2023-12-15', '2024-12-15', '650.00', 'Activo', 'Noelle Reind', 'Almacén', '', '', '', 'Equipo básico para control de inventario', '1', '2025-09-01 14:32:43', '2025-09-05 08:25:45');
INSERT INTO `activos` VALUES ('26', 'Celular', 'iPhone 14 Pro', 'Apple', 'iPhone 14 Pro', 'IMEI351234567890123', '2023-07-12', '2024-07-12', '1200.00', 'Activo', 'Daniel Rodriguez', 'Oficina Central', 'Plan Premium 10GB B./45.00', '+507-6123-4567', 'cuenta.ejecutivo@empresa.com', 'Teléfono para ejecutivo, 256GB', '1', '2025-09-01 14:32:43', '2025-09-11 11:13:12');
INSERT INTO `activos` VALUES ('27', 'Celular', 'Samsung Galaxy S23', 'Samsung', 'Galaxy S23', 'IMEI358901234567890', '2023-10-08', '2024-10-08', '950.00', 'Activo', 'Saul Mendez', 'Departamento Comercial', 'Plan Premium 10GB B./45.00', '+507-6778-9012', 'cuenta.ventas@empresa.com', 'Android para equipo comercial', '1', '2025-09-01 14:32:43', '2026-01-23 10:26:12');
INSERT INTO `activos` VALUES ('28', 'Celular', 'Google Pixel 7', 'Google', 'Pixel 7', 'IMEI357890123456789', '2024-01-20', '2025-01-20', '800.00', 'Activo', 'Josefa Admade', 'Marketing', 'Plan Premium 10GB B./45.00', '+507-6890-1234', 'cuenta.marketing@empresa.com', 'Teléfono para pruebas y desarrollo mobile', '1', '2025-09-01 14:32:43', '2025-10-16 14:28:19');
INSERT INTO `activos` VALUES ('29', 'Laptop', 'Dell Latitude 5420', 'Dell', 'Latitude 5420', 'DL5420MT001', '2023-03-15', '0000-00-00', '1200.00', 'Mtto Pendiente', 'Sin Asignar', 'Oficina Central', '', '', '', 'Requiere cambio de teclado y limpieza interna', '1', '2025-09-08 09:55:25', '2025-09-08 10:38:15');
INSERT INTO `activos` VALUES ('31', 'Impresora', 'Epson L380', 'Epson', 'L380', 'EPL380MT001', '2023-01-10', '0000-00-00', '300.00', 'Mtto Pendiente', 'Sin Asignar', 'Área de Impresión', '', '', '', 'Requiere limpieza de cabezales y tintas', '1', '2025-09-08 09:55:25', '2025-09-08 10:34:50');
INSERT INTO `activos` VALUES ('32', 'Monitor', 'Samsung 24\"', 'Samsung', 'S24F350', 'SAM24MT001', '2022-11-05', '0000-00-00', '200.00', 'Mtto Pendiente', 'Sin Asignar', 'Cubículo 5B', '', '', '', 'Parpadeo intermitente en pantalla', '1', '2025-09-08 09:55:25', '2025-09-08 10:33:41');
INSERT INTO `activos` VALUES ('33', 'Dispositivo de Red', 'Cisco Switch 2960', 'Cisco', 'WS-C2960-24TT-L', 'CIS2960MT01', '2021-05-12', '0000-00-00', '800.00', 'Mtto Pendiente', 'Sin Asignar', 'Rack Principal', '', '', '', 'Actualización de firmware pendiente', '1', '2025-09-08 09:55:25', '2025-09-08 10:33:30');
INSERT INTO `activos` VALUES ('34', 'Laptop', 'Lenovo Thinkpad T420', 'Lenovo', 'Thinkpad T420', 'LNT420RT001', '2015-06-20', '0000-00-00', '850.00', 'Retirado', 'Josefa Admade', 'Depósito', '', '', '', 'Equipo obsoleto, dado de baja', '1', '2025-09-08 09:55:25', '2025-10-16 14:28:19');
INSERT INTO `activos` VALUES ('35', 'Desktop', 'Dell Optiplex 780', 'Dell', 'Optiplex 780', 'DL780RT001', '2014-02-10', '0000-00-00', '600.00', 'Retirado', 'Sin Asignar', 'Depósito', '', '', '', 'Equipo retirado por obsolescencia', '1', '2025-09-08 09:55:25', '2025-09-08 10:30:57');
INSERT INTO `activos` VALUES ('36', 'Servidor', 'Dell PowerEdge R740', 'Dell', 'PowerEdge R740', 'DLR740MT001', '2022-02-18', '0000-00-00', '3500.00', 'En Mantenimiento', 'Sin Asignar', 'Data Center', '', '', '', 'Mantenimiento preventivo programado', '1', '2025-09-08 09:55:25', '2025-09-08 10:30:39');
INSERT INTO `activos` VALUES ('37', 'Monitor', 'LG Ultrawide 29\"', 'LG', '29WK500', 'LG29MT001', '2023-04-22', '0000-00-00', '350.00', 'En Mantenimiento', 'Sin Asignar', 'Taller', '', '', '', 'Reemplazo de panel LCD', '1', '2025-09-08 09:55:25', '2025-09-08 10:30:24');
INSERT INTO `activos` VALUES ('38', 'Impresora', 'HP LaserJet Pro', 'HP', 'LaserJet Pro M404', 'HPLJMT001', '2022-09-30', '0000-00-00', '400.00', 'En Mantenimiento', 'Sin Asignar', 'Taller', '', '', '', 'Limpieza y calibración', '1', '2025-09-08 09:55:25', '2025-09-08 10:30:12');
INSERT INTO `activos` VALUES ('39', 'Laptop', 'Laptop G', 'Alienware', 'Area-51', 'SN-091241Mi123d1P0', '2025-09-09', '0000-00-00', '1799.99', 'Activo', 'Daniel Rodriguez', 'Sala de Servidores', '', '', '', '', '1', '2025-09-09 13:15:29', '2025-09-11 11:13:12');
INSERT INTO `activos` VALUES ('40', 'Periférico', 'Alienware Pro', 'Alienware', 'Wireless Gaming Headset', 'snK98Ns09a0ss223', '2025-09-09', '0000-00-00', '229.99', 'Activo', 'Sin Asignar', 'Departamento Diseño', '', '', '', 'rpg en caso de emergancias', '1', '2025-09-09 15:01:36', '2025-09-09 15:01:36');
INSERT INTO `activos` VALUES ('41', 'Celular', 'Analista Contable', 'Honor', 'X8b', '863773065756247', '2025-09-11', '0000-00-00', '360.00', 'Activo', 'Sin Asignar', 'Oficina Central', 'Plan Smart Puro B/.30', '6616-2853', '', '', '1', '2025-09-11 14:52:31', '2026-01-23 10:31:04');
INSERT INTO `activos` VALUES ('43', 'Laptop', 'Dispositivo', 'Dell', 'YRDD6', '918182729', '2025-09-08', '0000-00-00', '50.00', 'Activo', 'Sin Asignar', 'Data Center', '', '', '', 'Laptop sin disco SSD ni HDD pero con disponibilidad de flex para agregar, no se agrego porque este ya contaba con una tarjeta de expanción - M.2 la que dejaba agregar windows.', '1', '2025-09-15 16:01:34', '2025-10-20 15:38:58');
INSERT INTO `activos` VALUES ('44', 'Impresora', 'Impresora Chilibre', 'Canon', 'MF414dw', '0000000100000', '2023-01-10', '0000-00-00', '520.00', 'Retirado', 'Rodsa, Chitre.', 'Chilibre', '', '', '', 'Placa base quemada. de vuelta a rodsa chitre', '1', '2025-09-22 08:33:11', '2025-09-22 08:36:02');

CREATE TABLE `activos_archivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activo_id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) DEFAULT NULL,
  `ruta_archivo` varchar(255) DEFAULT NULL,
  `tipo` varchar(100) DEFAULT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activo_id` (`activo_id`),
  CONSTRAINT `activos_archivos_ibfk_1` FOREIGN KEY (`activo_id`) REFERENCES `activos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `activos_archivos` VALUES ('2', '11', 'nature.pdf', 'assets/images/activos_img_pdf/Archivo_(ID-11)_2025-08-27_21-55-42.pdf', 'application/pdf', '2025-08-27 14:55:42');
INSERT INTO `activos_archivos` VALUES ('4', '11', 'auriculares-cancelacion-de-ruido-05.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-11)_2025-08-27_21-58-13.jpg', 'image/jpeg', '2025-08-27 14:58:13');
INSERT INTO `activos_archivos` VALUES ('5', '11', 'tecl.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-11)_2025-08-27_21-59-00.jpg', 'image/jpeg', '2025-08-27 14:59:00');
INSERT INTO `activos_archivos` VALUES ('22', '15', 'tecl.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-15)_28-08-2025_18-15-48.jpg', 'image/jpeg', '2025-08-28 11:15:48');
INSERT INTO `activos_archivos` VALUES ('25', '15', 'desktop.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-15)_2025-08-30_16-47-14.jpg', 'image/jpeg', '2025-08-30 09:47:14');
INSERT INTO `activos_archivos` VALUES ('26', '17', 'Laptop Dell XPS 15.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-17)_2025-08-30_18-55-44.jpg', 'image/jpeg', '2025-08-30 11:55:44');
INSERT INTO `activos_archivos` VALUES ('27', '39', 'alienwarearea51.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-39)_1_09-09-2025_20-15-29.jpg', 'image/jpeg', '2025-09-09 13:15:29');
INSERT INTO `activos_archivos` VALUES ('28', '39', 'tecl.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-39)_2_09-09-2025_20-15-29.jpg', 'image/jpeg', '2025-09-09 13:15:29');
INSERT INTO `activos_archivos` VALUES ('29', '39', 'waterproofcaseAW.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-39)_3_09-09-2025_20-15-29.jpg', 'image/jpeg', '2025-09-09 13:15:29');
INSERT INTO `activos_archivos` VALUES ('30', '40', 'dell-alienware-pro-wireless-headset.front.variety.1729158430761.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-40)_1_09-09-2025_22-01-36.jpg', 'image/jpeg', '2025-09-09 15:01:36');
INSERT INTO `activos_archivos` VALUES ('31', '40', 'powerbeatss.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-40)_2_09-09-2025_22-01-36.jpg', 'image/jpeg', '2025-09-09 15:01:36');
INSERT INTO `activos_archivos` VALUES ('32', '40', 'RPG-7B.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-40)_3_09-09-2025_22-01-36.jpg', 'image/jpeg', '2025-09-09 15:01:36');
INSERT INTO `activos_archivos` VALUES ('47', '43', 'IMG_20250914_115805.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-43)_68c87eae9e124_1_15-09-2025_23-01-34.jpg', 'image/jpeg', '2025-09-15 16:01:34');
INSERT INTO `activos_archivos` VALUES ('48', '43', 'IMG_20250914_131204.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-43)_68c87eae9e124_2_15-09-2025_23-01-34.jpg', 'image/jpeg', '2025-09-15 16:01:34');
INSERT INTO `activos_archivos` VALUES ('49', '43', 'IMG_20250914_122955.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-43)_68c87eae9e124_3_15-09-2025_23-01-34.jpg', 'image/jpeg', '2025-09-15 16:01:34');
INSERT INTO `activos_archivos` VALUES ('50', '19', 'alienwarearea51.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-19)_68cc38bb0fd16_1_2025-09-18_18-52-11.jpg', 'image/jpeg', '2025-09-18 11:52:11');
INSERT INTO `activos_archivos` VALUES ('51', '19', 'g7.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-19)_68cc38bb0fd16_2_2025-09-18_18-52-11.jpg', 'image/jpeg', '2025-09-18 11:52:11');
INSERT INTO `activos_archivos` VALUES ('53', '19', 'IMG_20250918_114745.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-19)_68cc38ea1f736_1_2025-09-18_18-52-58.jpg', 'image/jpeg', '2025-09-18 11:52:58');
INSERT INTO `activos_archivos` VALUES ('54', '44', 'hp-laserjet-pro-mfp-m428.pdf', 'assets/images/activos_img_pdf/Archivo_(ID-44)_68d150176b43d_1_22-09-2025_15-33-11.pdf', 'application/pdf', '2025-09-22 08:33:11');
INSERT INTO `activos_archivos` VALUES ('55', '44', 'LaserJet Pro MFP M428fdw.png', 'assets/images/activos_img_pdf/Archivo_(ID-44)_68d150176b43d_2_22-09-2025_15-33-11.png', 'image/png', '2025-09-22 08:33:11');
INSERT INTO `activos_archivos` VALUES ('56', '44', 'IMG_20250922_082713.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-44)_68d151c62f66b_1_2025-09-22_15-40-22.jpg', 'image/jpeg', '2025-09-22 08:40:22');
INSERT INTO `activos_archivos` VALUES ('57', '41', '17691822148535205434010098725149.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-41)_69739438dcee9_1_2026-01-23_16-31-04.jpg', 'image/jpeg', '2026-01-23 10:31:04');
INSERT INTO `activos_archivos` VALUES ('58', '37', '151269-005.jpg', 'assets/images/activos_img_pdf/Archivo_(ID-37)_6992141eeeea0_1_2026-02-15_19-44-46.jpg', 'image/jpeg', '2026-02-15 13:44:46');

CREATE TABLE `activos_desperfectos` (
  `id_activo` int(11) NOT NULL,
  `id_desper` int(11) NOT NULL,
  PRIMARY KEY (`id_activo`,`id_desper`),
  KEY `id_desper` (`id_desper`),
  CONSTRAINT `activos_desperfectos_ibfk_1` FOREIGN KEY (`id_activo`) REFERENCES `activos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activos_desperfectos_ibfk_2` FOREIGN KEY (`id_desper`) REFERENCES `desperfectos` (`id_desp`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `activos_desperfectos` VALUES ('8', '14');
INSERT INTO `activos_desperfectos` VALUES ('15', '1');
INSERT INTO `activos_desperfectos` VALUES ('15', '2');
INSERT INTO `activos_desperfectos` VALUES ('15', '6');
INSERT INTO `activos_desperfectos` VALUES ('15', '11');
INSERT INTO `activos_desperfectos` VALUES ('15', '14');

CREATE TABLE `cuentas_asociadas` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `cuenta` varchar(100) NOT NULL,
  `contracorreo` varchar(255) NOT NULL DEFAULT '',
  `links_pc` varchar(250) NOT NULL DEFAULT 'N/A',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`Id`),
  UNIQUE KEY `cuenta_unique` (`usuario_id`,`cuenta`),
  CONSTRAINT `cuentas_asociadas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`Id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `cuentas_asociadas` VALUES ('1', '28', 'nreind@constructoranull.com', 'GeoArmaday3', 'www.aistudio.google.com', '2025-09-04 09:48:22', '2025-09-05 09:21:04');
INSERT INTO `cuentas_asociadas` VALUES ('2', '28', 'nreind.null@gmail.com', 'EcoSin22', 'www.lol.com', '2025-09-04 09:48:22', '2025-09-05 09:19:41');
INSERT INTO `cuentas_asociadas` VALUES ('3', '28', 'AssMond@gotmail.com', 'GOdamond_a', 'www.twitch.tv/', '2025-09-05 08:28:37', '2025-09-05 08:28:37');
INSERT INTO `cuentas_asociadas` VALUES ('4', '25', 'Smendez@constructoranull.com', 'asdgadtqwrq34123', 'www.idk.com', '2025-09-06 12:42:38', '2026-01-23 10:25:28');
INSERT INTO `cuentas_asociadas` VALUES ('5', '24', 'gtoscano@constructoranull.com', 'SDG231ca', 'www.traductor.com', '2025-09-06 12:43:21', '2025-09-06 12:43:21');
INSERT INTO `cuentas_asociadas` VALUES ('6', '26', 'jvelazques@constructoranull.com', 'VAZS213', 'www.alienware.com', '2025-09-06 12:45:10', '2025-09-06 12:45:10');
INSERT INTO `cuentas_asociadas` VALUES ('7', '27', 'ealonso@constructoranull.com', 'asxcccasdxx', 'www.riotgames.com', '2025-09-06 12:45:48', '2025-09-06 12:45:48');
INSERT INTO `cuentas_asociadas` VALUES ('8', '38', 'jterrientes@constrdsa.com', 'ROfasta12', 'www.epicgames.com', '2025-09-06 12:50:33', '2025-09-06 12:50:33');
INSERT INTO `cuentas_asociadas` VALUES ('9', '40', 'lsantana@constructoranull.com', 'Truckk12', 'N/A', '2025-09-08 15:17:57', '2025-09-08 15:17:57');
INSERT INTO `cuentas_asociadas` VALUES ('10', '41', 'drodri@constructoranull.com', 'COnc12', 'www.frame.work', '2025-09-11 11:13:12', '2025-09-11 11:13:12');
INSERT INTO `cuentas_asociadas` VALUES ('11', '42', 'eespino@constructorarodsa.com', 'Tferrrari12', 'N/A', '2025-09-18 13:49:40', '2026-03-06 09:54:16');
INSERT INTO `cuentas_asociadas` VALUES ('12', '43', 'ETQ@gmail.com', 'Js9a8AKa', 'www.keybr.com', '2025-10-16 14:28:19', '2025-10-16 14:28:19');

CREATE TABLE `desperfectos` (
  `id_desp` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_desp` varchar(100) NOT NULL,
  PRIMARY KEY (`id_desp`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `desperfectos` VALUES ('1', 'Pantalla');
INSERT INTO `desperfectos` VALUES ('2', 'Teclado');
INSERT INTO `desperfectos` VALUES ('3', 'Touchpad');
INSERT INTO `desperfectos` VALUES ('4', 'Batería');
INSERT INTO `desperfectos` VALUES ('5', 'Disco Duro / SSD');
INSERT INTO `desperfectos` VALUES ('6', 'Puerto de Carga y Fuente');
INSERT INTO `desperfectos` VALUES ('7', 'Puertos de Entrada/Salida');
INSERT INTO `desperfectos` VALUES ('8', 'Dispositivos de Audio');
INSERT INTO `desperfectos` VALUES ('9', 'Carcasa');
INSERT INTO `desperfectos` VALUES ('10', 'Sistema de Refrigeración');
INSERT INTO `desperfectos` VALUES ('11', 'Placa Base');
INSERT INTO `desperfectos` VALUES ('12', 'Webcam y Micrófono');
INSERT INTO `desperfectos` VALUES ('13', 'Módulos Inalámbricos');
INSERT INTO `desperfectos` VALUES ('14', 'Otro(especificar en notas)');

CREATE TABLE `tabletas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `IMEI` varchar(15) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `ubicacion` varchar(100) DEFAULT NULL,
  `numero_telefono` varchar(20) DEFAULT NULL,
  `estado` enum('Activa','En Reparacion','Extraviada','Fuera de Servicio') DEFAULT 'Activa',
  `notas` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `IMEI` (`IMEI`)
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tabletas` VALUES ('1', '860646069808698', 'Lenovo', 'Tab M10(3rd Gen)', 'Rodsa', '6205-2239', 'En Reparacion', '-Pantalla dañada\r\n-Plan Control B./ 30', '2025-08-23 11:06:54', '2025-08-23 11:07:44');
INSERT INTO `tabletas` VALUES ('2', '862947064187445', 'Lenovo', 'Tab M9', 'Proyecto Macaracas', '', 'Activa', 'Numero sin registrar', '2025-09-08 15:51:12', '2025-11-26 14:19:04');
INSERT INTO `tabletas` VALUES ('3', '990000123456789', 'Samsung', 'Galaxy Tab A8', 'Oficina Principal', '555-1001', 'Activa', 'Tablet del área de ventas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('4', '990000123456790', 'Samsung', 'Galaxy Tab S7', 'Sucursal Norte', '555-1002', 'Activa', 'Para presentaciones', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('5', '990000123456791', 'Lenovo', 'Tab M10', 'Almacén', '555-1003', 'En Reparacion', 'Pantalla rota', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('6', '990000123456792', 'Apple', 'iPad 9th Gen', 'Oficina Principal', '555-1004', 'Activa', 'Diseño gráfico', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('7', '990000123456793', 'Huawei', 'MatePad T10', 'Sucursal Sur', '555-1005', 'Extraviada', 'Reportada el 2024-01-15', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('8', '990000123456794', 'Samsung', 'Galaxy Tab A7', 'Recepción', '555-1006', 'Activa', 'Registro de visitantes', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('9', '990000123456795', 'Lenovo', 'Tab P11', 'Oficina Principal', '555-1007', 'Fuera de Servicio', 'Batería dañada', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('10', '990000123456796', 'Apple', 'iPad Air', 'Sucursal Este', '555-1008', 'Activa', 'Gerencia', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('11', '990000123456797', 'Samsung', 'Galaxy Tab S6', 'Ventas', '555-1009', 'Activa', 'Catalogo digital', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('12', '990000123456798', 'Xiaomi', 'Pad 5', 'Oficina Principal', '555-1010', 'Activa', 'Recursos humanos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('13', '990000123456799', 'Samsung', 'Galaxy Tab A8', 'Sucursal Oeste', '555-1011', 'En Reparacion', 'Problemas de audio', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('14', '990000123456800', 'Lenovo', 'Tab M8', 'Almacén', '555-1012', 'Activa', 'Inventario', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('15', '990000123456801', 'Apple', 'iPad Pro', 'Dirección', '555-1013', 'Activa', 'Ejecutivos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('16', '990000123456802', 'Huawei', 'MediaPad T5', 'Oficina Principal', '555-1014', 'Extraviada', 'Buscar en sala de juntas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('17', '990000123456803', 'Samsung', 'Galaxy Tab S7 FE', 'Sucursal Norte', '555-1015', 'Activa', 'Nueva adquisición', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('18', '990000123456804', 'Xiaomi', 'Redmi Pad', 'Recepción', '555-1016', 'Activa', 'Información clientes', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('19', '990000123456805', 'Lenovo', 'Tab M9', 'Oficina Principal', '555-1017', 'Fuera de Servicio', 'Obsolescencia', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('20', '990000123456806', 'Samsung', 'Galaxy Tab A9', 'Ventas', '555-1018', 'Activa', 'Equipo comercial', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('21', '990000123456807', 'Apple', 'iPad Mini', 'Marketing', '555-1019', 'Activa', 'Redes sociales', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('22', '990000123456808', 'Huawei', 'MatePad 11', 'Oficina Principal', '555-1020', 'En Reparacion', 'Actualización fallida', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('23', '990000123456809', 'Samsung', 'Galaxy Tab S8', 'Sucursal Sur', '555-1021', 'Activa', 'Presentaciones cliente', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('24', '990000123456810', 'Lenovo', 'Tab K10', 'Almacén', '555-1022', 'Activa', 'Control stock', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('25', '990000123456811', 'Xiaomi', 'Pad 6', 'Oficina Principal', '555-1023', 'Activa', 'Desarrollo', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('26', '990000123456812', 'Samsung', 'Galaxy Tab A7 Lite', 'Sucursal Este', '555-1024', 'Activa', 'Punto de venta', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('27', '990000123456813', 'Apple', 'iPad 10th Gen', 'Capacitación', '555-1025', 'Activa', 'Aula virtual', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('28', '990000123456814', 'Samsung', 'Galaxy Tab S6 Lite', 'Oficina Principal', '555-1026', 'Activa', 'Toma de notas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('29', '990000123456815', 'Lenovo', 'Tab M10 Plus', 'Sucursal Norte', '555-1027', 'En Reparacion', 'Puerto carga dañado', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('30', '990000123456816', 'Huawei', 'MatePad T10s', 'Almacén', '555-1028', 'Activa', 'Etiquetado', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('31', '990000123456817', 'Samsung', 'Galaxy Tab A8', 'Oficina Principal', '555-1029', 'Activa', 'Sala de espera', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('32', '990000123456818', 'Apple', 'iPad Pro 11\"', 'Diseño', '555-1030', 'Activa', 'Ilustración', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('33', '990000123456819', 'Xiaomi', 'Pad 5 Pro', 'Sucursal Oeste', '555-1031', 'Extraviada', 'Último uso: oficina', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('34', '990000123456820', 'Samsung', 'Galaxy Tab S7', 'Ventas', '555-1032', 'Fuera de Servicio', 'Donado a escuela', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('35', '990000123456821', 'Lenovo', 'Tab P11 Pro', 'Oficina Principal', '555-1033', 'Activa', 'Presentaciones ejecutivas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('36', '990000123456822', 'Huawei', 'MediaPad M5', 'Sucursal Sur', '555-1034', 'Activa', 'Kiosco digital', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('37', '990000123456823', 'Samsung', 'Galaxy Tab A9+', 'Recepción', '555-1035', 'Activa', 'Firma digital', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('38', '990000123456824', 'Apple', 'iPad Air M1', 'Oficina Principal', '555-1036', 'Activa', 'Edición video', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('39', '990000123456825', 'Xiaomi', 'Redmi Pad SE', 'Almacén', '555-1037', 'En Reparacion', 'Problemas wifi', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('40', '990000123456826', 'Samsung', 'Galaxy Tab S8 Ultra', 'Dirección', '555-1038', 'Activa', 'Videoconferencias', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('41', '990000123456827', 'Lenovo', 'Tab M8 HD', 'Sucursal Norte', '555-1039', 'Activa', 'Encuestas clientes', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('42', '990000123456828', 'Huawei', 'MatePad Paper', 'Oficina Principal', '555-1040', 'Activa', 'Lectura documentos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('43', '990000123456829', 'Samsung', 'Galaxy Tab Active3', 'Logística', '555-1041', 'Activa', 'Ruggedized', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('44', '990000123456830', 'Apple', 'iPad Mini 6', 'Marketing', '555-1042', 'Activa', 'Portátil', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('45', '990000123456831', 'Xiaomi', 'Pad 6 Pro', 'Sucursal Este', '555-1043', 'Activa', 'Demostraciones', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('46', '990000123456832', 'Samsung', 'Galaxy Tab A7', 'Oficina Principal', '555-1044', 'En Reparacion', 'Touch no funciona', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('47', '990000123456833', 'Lenovo', 'Tab M10 FHD', 'Ventas', '555-1045', 'Activa', 'CRM mobile', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('48', '990000123456834', 'Huawei', 'MatePad 10.4', 'Almacén', '555-1046', 'Activa', 'Escaneo códigos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('49', '990000123456835', 'Samsung', 'Galaxy Tab S6', 'Oficina Principal', '555-1047', 'Fuera de Servicio', 'Descontinuado', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('50', '990000123456836', 'Apple', 'iPad 9th Gen', 'Capacitación', '555-1048', 'Activa', 'Cursos online', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('51', '990000123456837', 'Xiaomi', 'Pad 5', 'Sucursal Sur', '555-1049', 'Activa', 'Punto venta', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('52', '990000123456838', 'Samsung', 'Galaxy Tab A8', 'Oficina Principal', '555-1050', 'Extraviada', 'Buscar en auditorio', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('53', '990000123456839', 'Lenovo', 'Tab P11', 'Sucursal Oeste', '555-1051', 'Activa', 'Gestión tareas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('54', '990000123456840', 'Apple', 'iPad Pro 12.9\"', 'Diseño', '555-1052', 'Activa', 'Modelado 3D', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('55', '990000123456841', 'Samsung', 'Galaxy Tab S7 FE', 'Oficina Principal', '555-1053', 'Activa', 'Team support', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('56', '990000123456842', 'Huawei', 'MatePad T10', 'Recepción', '555-1054', 'En Reparacion', 'Actualización sistema', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('57', '990000123456843', 'Xiaomi', 'Redmi Pad', 'Almacén', '555-1055', 'Activa', 'Control calidad', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('58', '990000123456844', 'Samsung', 'Galaxy Tab A9', 'Sucursal Norte', '555-1056', 'Activa', 'Checklist diario', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('59', '990000123456845', 'Lenovo', 'Tab M9', 'Oficina Principal', '555-1057', 'Activa', 'Backup eventos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('60', '990000123456846', 'Apple', 'iPad Air', 'Ventas', '555-1058', 'Activa', 'Configuración cliente', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('61', '990000123456847', 'Samsung', 'Galaxy Tab S8', 'Marketing', '555-1059', 'Activa', 'Contenido redes', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('62', '990000123456848', 'Huawei', 'MediaPad T3', 'Sucursal Este', '555-1060', 'Fuera de Servicio', 'Sin soporte', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('63', '990000123456849', 'Xiaomi', 'Pad 6', 'Oficina Principal', '555-1061', 'Activa', 'Testing apps', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('64', '990000123456850', 'Samsung', 'Galaxy Tab A7 Lite', 'Almacén', '555-1062', 'Activa', 'Inventario rápido', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('65', '990000123456851', 'Lenovo', 'Tab K10', 'Sucursal Sur', '555-1063', 'En Reparacion', 'Batería no carga', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('66', '990000123456852', 'Apple', 'iPad 10th Gen', 'Oficina Principal', '555-1064', 'Activa', 'Onboarding personal', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('67', '990000123456853', 'Samsung', 'Galaxy Tab S6 Lite', 'Capacitación', '555-1065', 'Activa', 'Material estudio', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('68', '990000123456854', 'Huawei', 'MatePad 11', 'Dirección', '555-1066', 'Activa', 'Reportes diarios', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('69', '990000123456855', 'Xiaomi', 'Pad 5 Pro', 'Oficina Principal', '555-1067', 'Activa', 'Multimedia', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('70', '990000123456856', 'Samsung', 'Galaxy Tab Active Pro', 'Mantenimiento', '555-1068', 'Activa', 'Planos técnicos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('71', '990000123456857', 'Lenovo', 'Tab M10 HD', 'Sucursal Norte', '555-1069', 'Extraviada', 'Perdida en evento', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('72', '990000123456858', 'Apple', 'iPad Mini', 'Oficina Principal', '555-1070', 'Activa', 'Agenda ejecutivos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('73', '990000123456859', 'Samsung', 'Galaxy Tab A8', 'Ventas', '555-1071', 'Activa', 'Cotizaciones', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('74', '990000123456860', 'Huawei', 'MediaPad M5 Lite', 'Almacén', '555-1072', 'Activa', 'Stock diario', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('75', '990000123456861', 'Xiaomi', 'Redmi Pad', 'Sucursal Oeste', '555-1073', 'En Reparacion', 'Fallas software', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('76', '990000123456862', 'Samsung', 'Galaxy Tab S7', 'Oficina Principal', '555-1074', 'Activa', 'Dashboard ventas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('77', '990000123456863', 'Lenovo', 'Tab P11 Plus', 'Recepción', '555-1075', 'Activa', 'Registro proveedores', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('78', '990000123456864', 'Apple', 'iPad Pro', 'Diseño', '555-1076', 'Activa', 'Portafolio digital', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('79', '990000123456865', 'Samsung', 'Galaxy Tab S8', 'Oficina Principal', '555-1077', 'Activa', 'Presentaciones', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('80', '990000123456866', 'Huawei', 'MatePad T10s', 'Sucursal Sur', '555-1078', 'Activa', 'Encuestas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('81', '990000123456867', 'Xiaomi', 'Pad 6', 'Almacén', '555-1079', 'Activa', 'Logística', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('82', '990000123456868', 'Samsung', 'Galaxy Tab A9+', 'Oficina Principal', '555-1080', 'Fuera de Servicio', 'Esperando repuesto', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('83', '990000123456869', 'Lenovo', 'Tab M8', 'Ventas', '555-1081', 'Activa', 'Catálogo productos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('84', '990000123456870', 'Apple', 'iPad Air', 'Marketing', '555-1082', 'Activa', 'Edición fotos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('85', '990000123456871', 'Samsung', 'Galaxy Tab S6', 'Sucursal Norte', '555-1083', 'En Reparacion', 'Problemas touch', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('86', '990000123456872', 'Huawei', 'MediaPad T5', 'Oficina Principal', '555-1084', 'Activa', 'Control acceso', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('87', '990000123456873', 'Xiaomi', 'Redmi Pad SE', 'Recepción', '555-1085', 'Activa', 'Check-in visitas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('88', '990000123456874', 'Samsung', 'Galaxy Tab A7', 'Almacén', '555-1086', 'Activa', 'Inventario ciclo', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('89', '990000123456875', 'Lenovo', 'Tab M10', 'Sucursal Este', '555-1087', 'Extraviada', 'En investigación', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('90', '990000123456876', 'Apple', 'iPad 9th Gen', 'Oficina Principal', '555-1088', 'Activa', 'Formación', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('91', '990000123456877', 'Samsung', 'Galaxy Tab S7 FE', 'Capacitación', '555-1089', 'Activa', 'Workshops', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('92', '990000123456878', 'Huawei', 'MatePad 10.4', 'Dirección', '555-1090', 'Activa', 'Board meetings', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('93', '990000123456879', 'Xiaomi', 'Pad 5', 'Oficina Principal', '555-1091', 'Activa', 'Streaming', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('94', '990000123456880', 'Samsung', 'Galaxy Tab Active3', 'Campo', '555-1092', 'Activa', 'Trabajo externo', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('95', '990000123456881', 'Lenovo', 'Tab P11', 'Sucursal Oeste', '555-1093', 'Activa', 'Gestión proyectos', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('96', '990000123456882', 'Apple', 'iPad Mini 6', 'Oficina Principal', '555-1094', 'Activa', 'Movilidad', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('97', '990000123456883', 'Samsung', 'Galaxy Tab A8', 'Ventas', '555-1095', 'En Reparacion', 'Garantía', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('98', '990000123456884', 'Huawei', 'MatePad Paper', 'Legal', '555-1096', 'Activa', 'Documentos legales', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('99', '990000123456885', 'Xiaomi', 'Pad 6 Pro', 'Oficina Principal', '555-1097', 'Activa', 'Desarrollo apps', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('100', '990000123456886', 'Samsung', 'Galaxy Tab S8 Ultra', 'Sala juntas', '555-1098', 'Activa', 'Videollamadas', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('101', '990000123456887', 'Lenovo', 'Tab M9', 'Almacén', '555-1099', 'Activa', 'Pick and pack', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('102', '990000123456888', 'Apple', 'iPad Pro 11\"', 'Oficina Principal', '555-1100', 'Activa', 'Creatividad', '2026-03-06 10:28:52', '2026-03-06 10:28:52');
INSERT INTO `tabletas` VALUES ('103', '000000102020101', 'Xiaomi', 'Redmi Pad SE', 'Cantera pese', '6666-2222', 'Activa', 'No tiene cargador, tipo C', '2026-06-23 10:03:16', '2026-06-23 10:03:16');

CREATE TABLE `tipos_licencia` (
  `id_licencia` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_licencia` varchar(100) NOT NULL,
  `fecha_renovacion` date DEFAULT NULL,
  PRIMARY KEY (`id_licencia`),
  UNIQUE KEY `tipo_licencia` (`tipo_licencia`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tipos_licencia` VALUES ('1', 'Microsoft 365 E3', '2026-10-13');
INSERT INTO `tipos_licencia` VALUES ('2', 'Adobe Creative Acrobat', '2026-08-05');
INSERT INTO `tipos_licencia` VALUES ('3', 'Civil 3D', '2026-07-31');
INSERT INTO `tipos_licencia` VALUES ('4', 'VPN Empresa 1', '2026-07-31');
INSERT INTO `tipos_licencia` VALUES ('6', 'Filmora 14', '2026-10-15');
INSERT INTO `tipos_licencia` VALUES ('8', 'Detektor', '2026-11-11');
INSERT INTO `tipos_licencia` VALUES ('9', 'Go Daddy', '2026-07-28');
INSERT INTO `tipos_licencia` VALUES ('10', 'Microsoft 365 Empresa Básico', '2026-09-28');
INSERT INTO `tipos_licencia` VALUES ('11', 'Microsoft 365 Empresa Estándar', '2026-09-10');
INSERT INTO `tipos_licencia` VALUES ('12', 'Microsoft Power Automate', '2026-12-31');
INSERT INTO `tipos_licencia` VALUES ('13', 'Exchange  Online(Plan 1)', '2026-10-14');
INSERT INTO `tipos_licencia` VALUES ('14', 'Exchange Online(Plan 2)', '2026-10-08');
INSERT INTO `tipos_licencia` VALUES ('15', 'Microsoft Planner y Project Plan 3', '2026-06-30');
INSERT INTO `tipos_licencia` VALUES ('17', 'Microsoft Windows Server 2022', '2026-09-26');
INSERT INTO `tipos_licencia` VALUES ('24', 'Xampp Max Gold Plus', '2026-08-26');

CREATE TABLE `usuario_licencias` (
  `id_usuario` int(11) NOT NULL,
  `id_licencia` int(11) NOT NULL,
  `fecha_asignacion` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`,`id_licencia`),
  KEY `id_licencia` (`id_licencia`),
  CONSTRAINT `usuario_licencias_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`Id`) ON DELETE CASCADE,
  CONSTRAINT `usuario_licencias_ibfk_2` FOREIGN KEY (`id_licencia`) REFERENCES `tipos_licencia` (`id_licencia`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `usuario_licencias` VALUES ('24', '2', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('24', '3', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('24', '11', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('24', '13', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('25', '3', '2026-01-23');
INSERT INTO `usuario_licencias` VALUES ('25', '4', '2026-01-23');
INSERT INTO `usuario_licencias` VALUES ('25', '8', '2026-01-23');
INSERT INTO `usuario_licencias` VALUES ('25', '14', '2026-01-23');
INSERT INTO `usuario_licencias` VALUES ('25', '15', '2026-01-23');
INSERT INTO `usuario_licencias` VALUES ('25', '17', '2026-01-23');
INSERT INTO `usuario_licencias` VALUES ('26', '1', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('26', '3', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('26', '4', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('26', '11', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('26', '12', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('27', '1', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '2', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '4', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '6', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '8', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '12', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '14', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('27', '24', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('28', '2', '2025-09-05');
INSERT INTO `usuario_licencias` VALUES ('28', '3', '2025-09-05');
INSERT INTO `usuario_licencias` VALUES ('28', '11', '2025-09-05');
INSERT INTO `usuario_licencias` VALUES ('28', '12', '2025-09-05');
INSERT INTO `usuario_licencias` VALUES ('28', '13', '2025-09-05');
INSERT INTO `usuario_licencias` VALUES ('38', '4', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('38', '6', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('38', '8', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('38', '9', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('38', '11', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('38', '14', '2025-09-06');
INSERT INTO `usuario_licencias` VALUES ('40', '1', '2025-09-08');
INSERT INTO `usuario_licencias` VALUES ('40', '4', '2025-09-08');
INSERT INTO `usuario_licencias` VALUES ('40', '8', '2025-09-08');
INSERT INTO `usuario_licencias` VALUES ('40', '10', '2025-09-08');
INSERT INTO `usuario_licencias` VALUES ('40', '15', '2025-09-08');
INSERT INTO `usuario_licencias` VALUES ('41', '3', '2025-10-20');
INSERT INTO `usuario_licencias` VALUES ('41', '4', '2025-10-20');
INSERT INTO `usuario_licencias` VALUES ('41', '9', '2025-10-20');
INSERT INTO `usuario_licencias` VALUES ('41', '11', '2025-10-20');
INSERT INTO `usuario_licencias` VALUES ('41', '13', '2025-10-20');
INSERT INTO `usuario_licencias` VALUES ('41', '14', '2025-10-20');
INSERT INTO `usuario_licencias` VALUES ('42', '11', '2026-03-06');
INSERT INTO `usuario_licencias` VALUES ('43', '3', '2025-10-16');
INSERT INTO `usuario_licencias` VALUES ('43', '9', '2025-10-16');
INSERT INTO `usuario_licencias` VALUES ('43', '11', '2025-10-16');
INSERT INTO `usuario_licencias` VALUES ('43', '13', '2025-10-16');
INSERT INTO `usuario_licencias` VALUES ('43', '15', '2025-10-16');

CREATE TABLE `usuarios` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `cedula` varchar(100) NOT NULL,
  `cargo` varchar(100) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `usuarios` VALUES ('24', 'Gabriel Toscano', '7-909-7728', 'Ingeniero Civil', '2025-08-29 14:03:32', '2025-08-29 14:03:32');
INSERT INTO `usuarios` VALUES ('25', 'Saul Mendez', '8-323-1554', 'Enbajador Boliviano', '2025-08-29 14:14:28', '2025-09-01 14:43:04');
INSERT INTO `usuarios` VALUES ('26', 'Juan Velazques', '5-123-1112', 'Arquitecto', '2025-08-30 09:51:35', '2025-08-30 09:51:35');
INSERT INTO `usuarios` VALUES ('27', 'Elian Alonso', '6-66-6666', 'Practiante', '2025-08-30 11:55:03', '2025-08-30 11:55:03');
INSERT INTO `usuarios` VALUES ('28', 'Noelle Reind', '2-774-2357', 'Arquitecto', '2025-09-04 09:48:22', '2025-09-05 08:25:45');
INSERT INTO `usuarios` VALUES ('38', 'Julio Terrientes', '1-22-3432', 'Soporte TI', '2025-09-06 12:50:33', '2025-09-06 12:50:33');
INSERT INTO `usuarios` VALUES ('40', 'Luis Santana', '8-77-6543', 'Camionero', '2025-09-08 15:17:57', '2025-09-08 15:17:57');
INSERT INTO `usuarios` VALUES ('41', 'Daniel Rodriguez', '8-122-5554', 'Ingeniero Civil', '2025-09-11 11:13:12', '2025-09-11 11:13:12');
INSERT INTO `usuarios` VALUES ('42', 'Eduardo Espino', '0-00-0000', 'Unknown', '2025-09-18 13:49:40', '2025-09-18 13:50:14');
INSERT INTO `usuarios` VALUES ('43', 'Josefa Admade', '123123123123', 'CEO', '2025-10-16 14:28:19', '2025-10-16 14:28:19');

