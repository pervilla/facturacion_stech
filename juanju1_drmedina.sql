CREATE TABLE `import_art` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prov_id` int(11) NOT NULL,
  `cod_prod` char(30) NOT NULL,
  `prod_id` int(11) NOT NULL,
  `prod_unidad_id` int(11) DEFAULT NULL,
  `factor` decimal(18,0) DEFAULT 1,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_import_art` (`prov_id`,`cod_prod`,`prod_id`),
  KEY `prod_id` (`prod_id`),
  CONSTRAINT `import_art_ibfk_1` FOREIGN KEY (`prod_id`) REFERENCES `productos` (`prod_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1769 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `import_art` (`id`, `prov_id`, `cod_prod`, `prod_id`, `prod_unidad_id`, `factor`, `estado`) 
VALUES (1,70,'247',128,215,1,1),
(2,70,'218',171,44,1,1);

CREATE TABLE `import_fact` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prov_id` int(11) DEFAULT 0,
  `ruc` varchar(11) DEFAULT NULL,
  `nro_factura` varchar(30) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `vencimiento` date DEFAULT NULL,
  `tot_fact` decimal(11,4) DEFAULT NULL,
  `tot_flet` decimal(11,4) DEFAULT NULL,
  `total` decimal(11,4) DEFAULT NULL,
  `nro_guia` varchar(30) DEFAULT NULL,
  `desRazonSocialEmis` varchar(50) DEFAULT NULL,
  `codCpe` varchar(2) DEFAULT NULL,
  `indEstadoCpe` varchar(1) DEFAULT NULL,
  `indProcedencia` varchar(1) DEFAULT NULL,
  `numCpeRel` int(11) DEFAULT NULL,
  `estado` int(11) DEFAULT 10,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=386 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `import_fact` (`id`, `prov_id`, `ruc`, `nro_factura`, `fecha`, `vencimiento`, `tot_fact`, `tot_flet`, `total`, `nro_guia`, `desRazonSocialEmis`, `codCpe`, `indEstadoCpe`, `indProcedencia`, `numCpeRel`, `estado`) 
VALUES 
(383,1324,'10439286381','F001-7000','2025-11-17',NULL,NULL,NULL,2193.1000,'GR01-283','RIOS CHAVEZ CARLOS TACIANO','01',NULL,NULL,NULL,0),
(384,1342,'20479513300','F030-24765','2025-11-18',NULL,NULL,NULL,56.0100,NULL,'AGA REPRESENTACIONES SAC','01',NULL,NULL,NULL,0),
(385,1353,'20609624401','FJ15-4900','2025-11-21',NULL,NULL,NULL,140.0000,NULL,'COMERCIALIZADORA PRADERAS DEL ORIENTE S.A.C.','01',NULL,NULL,NULL,0);

CREATE TABLE `import_fact_det` (
  `id` int(11) NOT NULL,
  `idfact` int(11) NOT NULL,
  `cod_prod` char(30) DEFAULT NULL,
  `des_prod` varchar(100) DEFAULT NULL,
  `prod_id` int(11) DEFAULT NULL,
  `cantidad_ini` decimal(10,3) DEFAULT 0.000,
  `cantidad` decimal(10,3) DEFAULT 0.000,
  `prod_unidad_id` int(11) DEFAULT NULL,
  `precio` decimal(11,4) DEFAULT NULL,
  `total` decimal(11,4) DEFAULT NULL,
  `total_igv` decimal(11,4) DEFAULT 0.0000,
  `total_sist` decimal(11,4) DEFAULT NULL,
  `igv` tinyint(1) DEFAULT NULL,
  `percepcion` tinyint(1) DEFAULT NULL,
  `flete` tinyint(1) DEFAULT NULL,
  `estado` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`,`idfact`),
  KEY `idfact` (`idfact`),
  KEY `prod_id` (`prod_id`),
  CONSTRAINT `import_fact_det_ibfk_1` FOREIGN KEY (`idfact`) REFERENCES `import_fact` (`id`),
  CONSTRAINT `import_fact_det_ibfk_2` FOREIGN KEY (`prod_id`) REFERENCES `productos` (`prod_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `import_fact_det` (`id`, `idfact`, `cod_prod`, `des_prod`, `prod_id`, `cantidad_ini`, `cantidad`, `prod_unidad_id`, `precio`, `total`, `total_igv`, `total_sist`, `igv`, `percepcion`, `flete`, `estado`) 
VALUES 
(30764,1838,8686,58,'VITOFENAC 2% GEL TUBO X 50 GR  PHARMAVIT',1,8,12.000,16.50,16.50,16.50,0.00,16.50,0,0.00),
(30765,932,8686,58,'ZERCOXA 120MG CAJA X 100 TAB',6,8,1.580,3.00,3.00,18.00,0.00,18.00,0,0.00),
(30766,2040,8686,58,'DOLORGEZE 10 MG X 100 TAB  00001',6,8,0.330,0.50,0.50,3.00,0.00,3.00,0,0.00);

CREATE TABLE `medida` (
  `medida_id` int(11) NOT NULL AUTO_INCREMENT,
  `medida_codigo_unidad` varchar(100) NOT NULL,
  `medida_nombre` varchar(50) DEFAULT NULL,
  `medida_activo` int(11) NOT NULL,
  PRIMARY KEY (`medida_id`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf32 COLLATE=utf32_unicode_ci;

INSERT INTO `medida` (`medida_id`, `medida_codigo_unidad`, `medida_nombre`, `medida_activo`) VALUES (1,'4A','BOBINAS',0),

(27,'CA','LATAS',1),
(43,'PK','PAQUETE',1),
(58,'NIU','UNIDAD (BIENES)',1);

CREATE TABLE `producto_almacen` (
  `prod_id` int(11) DEFAULT NULL,
  `alm_id` int(11) DEFAULT NULL,
  `saldo` int(11) DEFAULT NULL,
  `minimo` int(11) DEFAULT NULL,
  `maximo` int(11) DEFAULT NULL,
  `creation_time` datetime DEFAULT current_timestamp(),
  `modification_time` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  UNIQUE KEY `prod_id` (`prod_id`,`alm_id`),
  KEY `producto_almacen_ibfk_2` (`alm_id`),
  CONSTRAINT `producto_almacen_ibfk_1` FOREIGN KEY (`prod_id`) REFERENCES `productos` (`prod_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `producto_almacen_ibfk_2` FOREIGN KEY (`alm_id`) REFERENCES `almacenes` (`alm_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `producto_almacen` (`prod_id`, `alm_id`, `saldo`, `minimo`, `maximo`, `creation_time`, `modification_time`) VALUES (185,1,9593,NULL,NULL,'2025-11-04 17:29:59','2025-11-04 17:29:59'),
(263,1,4,NULL,NULL,'2025-08-08 12:11:03','2025-08-08 13:40:01'),
(264,1,0,NULL,NULL,'2025-09-30 20:29:10','2025-09-30 20:29:10');

CREATE TABLE `producto_unidades` (
  `prod_unidad_id` int(11) NOT NULL AUTO_INCREMENT,
  `prod_id` int(11) NOT NULL COMMENT 'ID del producto',
  `medida_id` int(11) NOT NULL COMMENT 'ID de la unidad de medida (relacionado con la tabla medida)',
  `precio` decimal(11,2) NOT NULL COMMENT 'Precio del producto en esta unidad',
  `costo` decimal(11,2) NOT NULL DEFAULT 0.00,
  `factor_conversion` int(11) NOT NULL COMMENT 'Factor de conversión respecto a la unidad base (ej: 1 caja = 12 unidades)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`prod_unidad_id`),
  KEY `prod_id` (`prod_id`),
  KEY `medida_id` (`medida_id`),
  CONSTRAINT `producto_unidades_ibfk_1` FOREIGN KEY (`prod_id`) REFERENCES `productos` (`prod_id`) ON DELETE CASCADE,
  CONSTRAINT `producto_unidades_ibfk_2` FOREIGN KEY (`medida_id`) REFERENCES `medida` (`medida_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4000 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `producto_unidades` (`prod_unidad_id`, `prod_id`, `medida_id`, `precio`, `costo`, `factor_conversion`, `created_at`, `updated_at`) VALUES (5,132,58,49.00,46.00,1,NULL,'2025-04-07 19:39:30'),
(416,115,58,1.50,0.72,1,NULL,'2025-04-10 06:09:35'),
(418,116,58,1.00,0.55,1,NULL,'2025-04-07 18:22:13'),
(419,116,6,71.50,55.00,100,NULL,NULL);

CREATE TABLE `productos` (
  `prod_id` int(11) NOT NULL AUTO_INCREMENT,
  `prod_codigo` varchar(40) NOT NULL,
  `prod_nombre` varchar(200) NOT NULL,
  `prod_stock` int(11) DEFAULT NULL,
  `prod_cantidad_minima` int(11) NOT NULL DEFAULT 0,
  `prod_estado` int(11) NOT NULL DEFAULT 1,
  `prod_categoria_id` int(11) NOT NULL,
  `prod_es_insumo` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1=Es insumo (no se vende), 0=No es insumo (se vende)',
  `prod_venta_rapida` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1=Si, 0=No',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`prod_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2049 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

INSERT INTO `productos` (`prod_id`, `prod_codigo`, `prod_nombre`, `prod_stock`, `prod_cantidad_minima`, `prod_estado`, `prod_categoria_id`, `prod_es_insumo`, `prod_venta_rapida`, `created_at`, `updated_at`) VALUES (1,'PROD-AXKHYM','HIRUDOID POMADA x 14gr GEL',0,0,1,74,0,0,'2025-04-03 12:13:10','2025-04-23 16:54:33'),
(2,'PROD-FOWIDL','GRIFANTIL JARABE x 60ML',6,0,1,17,0,0,'2025-04-03 12:13:10','2025-10-11 16:23:11'),
(3,'','BRONCOMOXIL x 60ML',0,0,1,17,0,0,'2025-04-03 12:13:10','2025-04-07 01:52:37'),
(4,'PROD-WPNJQO','FLATUZYM x 100 CAP',0,0,1,50,0,0,'2025-04-03 12:13:10','2025-11-05 10:37:07');
