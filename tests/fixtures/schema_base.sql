-- Esquema base de datos (solo estructura, sin datos) para pruebas automatizadas.
-- Generado desde la BD local; todas las tablas en InnoDB para permitir rollback en tests.

DROP TABLE IF EXISTS `almacen_user`;
CREATE TABLE `almacen_user` (
  `id_user` int(11) NOT NULL,
  `alm_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

DROP TABLE IF EXISTS `almacenes`;
CREATE TABLE `almacenes` (
  `alm_id` int(11) NOT NULL AUTO_INCREMENT,
  `empresa_id` int(10) unsigned DEFAULT NULL,
  `alm_nombre` varchar(200) DEFAULT NULL,
  `alm_direccion` varchar(200) DEFAULT NULL,
  `alm_encargado` varchar(200) DEFAULT NULL,
  `alm_telefono` varchar(40) DEFAULT NULL,
  `alm_principal` tinyint(4) DEFAULT NULL,
  `alm_color` varchar(25) NOT NULL,
  `alm_estado` tinyint(4) DEFAULT NULL,
  `codigo_establecimiento` varchar(10) DEFAULT NULL,
  `ubigeo` varchar(10) DEFAULT NULL,
  `es_taller` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`alm_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `caja_chica`;
CREATE TABLE `caja_chica` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int(10) unsigned DEFAULT NULL,
  `nombre` varchar(255) NOT NULL,
  `saldo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` varchar(255) NOT NULL DEFAULT 'ABIERTA',
  `responsable_id` bigint(20) unsigned DEFAULT NULL,
  `fecha_cierre` timestamp NULL DEFAULT NULL,
  `cerrada_por` bigint(20) unsigned DEFAULT NULL,
  `saldo_final` decimal(10,2) DEFAULT NULL,
  `diferencia_arqueo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `observaciones_cierre` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `caja_chica_movimientos`;
CREATE TABLE `caja_chica_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `caja_chica_id` bigint(20) unsigned NOT NULL,
  `tipo` varchar(255) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `concepto` varchar(255) NOT NULL,
  `evidencia` varchar(255) DEFAULT NULL,
  `compra_id` bigint(20) unsigned DEFAULT NULL,
  `comprobante_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `caja_chica_movimientos_caja_chica_id_foreign` (`caja_chica_id`),
  CONSTRAINT `caja_chica_movimientos_caja_chica_id_foreign` FOREIGN KEY (`caja_chica_id`) REFERENCES `caja_chica` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `caja_motivos`;
CREATE TABLE `caja_motivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(25) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `caja_movimientos`;
CREATE TABLE `caja_movimientos` (
  `CMV_NRO` int(11) NOT NULL AUTO_INCREMENT,
  `CMV_CAJA` int(11) NOT NULL,
  `CMV_TIPO` int(11) DEFAULT NULL,
  `CMV_CODVEN` int(11) DEFAULT NULL,
  `CMV_DESCRIPCION` varchar(50) DEFAULT NULL,
  `CMV_MONTO` decimal(6,2) DEFAULT NULL,
  `CMV_ESTADO` bit(1) DEFAULT b'1',
  PRIMARY KEY (`CMV_NRO`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cajas`;
CREATE TABLE `cajas` (
  `CAJ_NRO` int(11) NOT NULL AUTO_INCREMENT,
  `CAJ_ALMACEN` int(11) NOT NULL,
  `CAJ_CODVEN` int(11) DEFAULT NULL,
  `CAJ_FECHA` datetime DEFAULT NULL,
  `CAJ_NUMOPER` int(11) DEFAULT NULL,
  `CAJ_NUMSER` varchar(4) DEFAULT NULL,
  `CAJ_NUMFAC` decimal(9,0) DEFAULT NULL,
  `CAJ_EFECTIVO` decimal(6,2) DEFAULT NULL,
  `CAJ_ESTADO` tinyint(4) DEFAULT NULL,
  PRIMARY KEY (`CAJ_NRO`),
  UNIQUE KEY `CAJ_NRO` (`CAJ_NRO`)
) ENGINE=InnoDB AUTO_INCREMENT=144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `carrito`;
CREATE TABLE `carrito` (
  `id` bigint(20) unsigned NOT NULL,
  `cliente_id` bigint(20) unsigned NOT NULL,
  `producto_ecommerce_id` bigint(20) unsigned NOT NULL,
  `cantidad` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `categoria`;
CREATE TABLE `categoria` (
  `cat_id` int(11) NOT NULL AUTO_INCREMENT,
  `cat_nombre` varchar(100) NOT NULL,
  `cat_estado` int(11) NOT NULL,
  `cat_funcion` int(11) DEFAULT 0 COMMENT '0=ventas,1=mov.interno',
  `cat_mostrar_pos` tinyint(1) NOT NULL DEFAULT 1,
  `cat_orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`cat_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf32 COLLATE=utf32_unicode_ci;

DROP TABLE IF EXISTS `categorias_ecommerce`;
CREATE TABLE `categorias_ecommerce` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `theme` varchar(255) NOT NULL DEFAULT 'tienda',
  `nombre` varchar(100) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `color` varchar(7) NOT NULL DEFAULT '#007bff',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categorias_ecommerce_slug_unique` (`slug`),
  KEY `categorias_ecommerce_theme_activo_index` (`theme`,`activo`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `categorias_financieras`;
CREATE TABLE `categorias_financieras` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('ingreso','egreso') NOT NULL,
  `cont_cuenta_id` bigint(20) unsigned DEFAULT NULL,
  `tipo_gasto_ref` varchar(20) DEFAULT NULL,
  `color` varchar(7) NOT NULL DEFAULT '#007bff',
  `icono` varchar(50) NOT NULL DEFAULT 'fas fa-money-bill',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `categorias_financieras_cont_cuenta_id_foreign` (`cont_cuenta_id`),
  CONSTRAINT `categorias_financieras_cont_cuenta_id_foreign` FOREIGN KEY (`cont_cuenta_id`) REFERENCES `cont_cuentas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `clientes_ecommerce`;
CREATE TABLE `clientes_ecommerce` (
  `id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `apellidos` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(255) DEFAULT NULL,
  `dni` varchar(8) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `genero` enum('M','F','O') DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clientes_ecommerce_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `compra_detalles`;
CREATE TABLE `compra_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `compra_id` bigint(20) unsigned NOT NULL,
  `producto_id` bigint(20) unsigned NOT NULL,
  `unidad_id` bigint(20) unsigned DEFAULT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `compra_detalles_compra_id_foreign` (`compra_id`),
  CONSTRAINT `compra_detalles_compra_id_foreign` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `compras`;
CREATE TABLE `compras` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int(10) unsigned DEFAULT NULL,
  `almacen_id` int(10) unsigned DEFAULT NULL,
  `proveedor_id` bigint(20) unsigned DEFAULT NULL,
  `fecha` date NOT NULL,
  `tipo_doc` varchar(255) DEFAULT NULL,
  `serie_doc` varchar(255) DEFAULT NULL,
  `numero_doc` varchar(255) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `metodo_pago` varchar(20) NOT NULL DEFAULT 'CONTADO',
  `estado` varchar(255) NOT NULL DEFAULT 'BORRADOR',
  `observaciones` text DEFAULT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `comprobantes`;
CREATE TABLE `comprobantes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `alm_id` int(11) NOT NULL,
  `caj_nro` int(11) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `direccion_cliente` text DEFAULT NULL,
  `tipo_documento_id` int(11) DEFAULT NULL,
  `origen_compra` varchar(20) DEFAULT NULL,
  `soporte_compra` varchar(255) DEFAULT NULL,
  `evidencia_compra` varchar(255) DEFAULT NULL,
  `serie` char(4) DEFAULT NULL,
  `numero` int(11) DEFAULT NULL,
  `fecha_de_emision` datetime DEFAULT current_timestamp(),
  `fecha_de_baja` date DEFAULT NULL,
  `moneda_id` int(11) DEFAULT 1,
  `tipo_de_cambio` decimal(10,3) DEFAULT NULL,
  `fecha_de_vencimiento` date DEFAULT NULL,
  `operacion_gratuita` tinyint(1) DEFAULT NULL,
  `operacion_cancelada` tinyint(1) DEFAULT NULL,
  `detraccion` tinyint(1) DEFAULT NULL,
  `elemento_adicional_id` int(11) DEFAULT NULL,
  `porcentaje_de_detraccion` float(10,2) DEFAULT NULL,
  `total_detraccion` float(10,3) DEFAULT 0.000,
  `descuento_global` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_exonerada` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_inafecta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_gravada` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_igv` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_gratuita` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_otros_cargos` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_descuentos` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_a_pagar` decimal(10,2) NOT NULL DEFAULT 0.00,
  `observaciones` varchar(100) DEFAULT NULL,
  `empresa_id` int(11) DEFAULT NULL,
  `tipo_pago_id` int(11) DEFAULT NULL,
  `numero_tarjeta` int(11) DEFAULT NULL,
  `tipo_nota_id` tinyint(4) DEFAULT NULL,
  `tipo_nota_codigo` varchar(10) DEFAULT NULL,
  `com_adjunto_id` int(11) DEFAULT NULL,
  `ace_sunat` tinyint(4) DEFAULT 0,
  `cod_sunat` int(11) DEFAULT NULL,
  `des_sunat` text DEFAULT NULL,
  `ticket` varchar(100) DEFAULT NULL,
  `enviado_sunat` tinyint(4) DEFAULT 0 COMMENT 'en caso de boletas 1 es cuando es enviado a sunat, 2 cuando es enviado a rsumenes, 0 falta enviar a resumenes. en caso de factura 1 cuando es enviado a sunat, 0 falta enviar facturador',
  `estado_sunat` tinyint(4) DEFAULT 1 COMMENT '1 no validado 0 validado por sunat',
  `estado_sire` tinyint(1) NOT NULL DEFAULT 0,
  `enviado_cliente` tinyint(4) DEFAULT 0,
  `enviado_equipo` tinyint(4) DEFAULT 0,
  `anulado` tinyint(4) DEFAULT 0 COMMENT '1 es cuando esta anulado',
  `eliminado` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0 normal, 1 eliminar_enviado, 2 eliminar_confirmado',
  `empleado_insert` int(11) NOT NULL,
  `comprobante_anticipo` tinyint(4) NOT NULL,
  `comprobante_anticipo_usado` tinyint(4) NOT NULL,
  `numero_pedido` varchar(50) DEFAULT NULL,
  `orden_compra` varchar(50) DEFAULT NULL,
  `numero_guia_remision` varchar(50) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `condicion_venta` varchar(500) NOT NULL,
  `incluye_igv` tinyint(4) NOT NULL,
  `fecha_insert` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_delete` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `comprobante_serie_numero` (`serie`,`numero`,`tipo_documento_id`,`empresa_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3232 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cont_asiento_detalles`;
CREATE TABLE `cont_asiento_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asiento_id` bigint(20) unsigned NOT NULL,
  `cuenta_id` bigint(20) unsigned NOT NULL,
  `debe` decimal(15,2) NOT NULL DEFAULT 0.00,
  `haber` decimal(15,2) NOT NULL DEFAULT 0.00,
  `nota` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cont_asiento_detalles_asiento_id_foreign` (`asiento_id`),
  KEY `cont_asiento_detalles_cuenta_id_foreign` (`cuenta_id`),
  CONSTRAINT `cont_asiento_detalles_asiento_id_foreign` FOREIGN KEY (`asiento_id`) REFERENCES `cont_asientos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cont_asiento_detalles_cuenta_id_foreign` FOREIGN KEY (`cuenta_id`) REFERENCES `cont_cuentas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cont_asientos`;
CREATE TABLE `cont_asientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int(10) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `glosa` varchar(500) NOT NULL,
  `referencia_tipo` varchar(255) DEFAULT NULL,
  `referencia_id` bigint(20) unsigned DEFAULT NULL,
  `comprobante_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cont_cuentas`;
CREATE TABLE `cont_cuentas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `tipo` enum('ACTIVO','PASIVO','PATRIMONIO','INGRESO','GASTO') NOT NULL,
  `naturaleza` enum('DEUDORA','ACREEDORA') NOT NULL,
  `permite_movimiento` tinyint(1) NOT NULL DEFAULT 1,
  `padre_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cont_cuentas_codigo_unique` (`codigo`),
  KEY `cont_cuentas_padre_id_foreign` (`padre_id`),
  CONSTRAINT `cont_cuentas_padre_id_foreign` FOREIGN KEY (`padre_id`) REFERENCES `cont_cuentas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `empleados`;
CREATE TABLE `empleados` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usuarios` varchar(50) NOT NULL,
  `contrasena` varchar(50) DEFAULT NULL,
  `nombre` varchar(80) DEFAULT NULL,
  `apellido_paterno` varchar(80) DEFAULT NULL,
  `apellido_materno` varchar(80) DEFAULT NULL,
  `dni` varchar(30) DEFAULT NULL,
  `domicilio` text DEFAULT NULL,
  `telefono_fijo` varchar(60) DEFAULT NULL,
  `telefono_celular_1` varchar(60) DEFAULT NULL,
  `telefono_celular_2` varchar(60) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `tipo_empleado_id` int(10) unsigned NOT NULL DEFAULT 7,
  `tipo_cargo_id` int(11) DEFAULT NULL,
  `secretaria_recepcion_documentos` tinyint(4) NOT NULL,
  `categoria_abogado_id` int(10) unsigned NOT NULL,
  `tipo_horario_id` int(11) DEFAULT NULL,
  `empresa_id` int(11) NOT NULL DEFAULT 1,
  `fecha_insert` timestamp NOT NULL DEFAULT current_timestamp(),
  `empleado_id_insert` int(11) DEFAULT NULL,
  `fecha_update` timestamp NULL DEFAULT NULL,
  `empleado_id_update` int(11) DEFAULT NULL,
  `empleado_fac` tinyint(4) NOT NULL DEFAULT 0,
  `activo` varchar(10) DEFAULT NULL,
  `acceso` varchar(10) DEFAULT NULL,
  `foto` varchar(120) DEFAULT NULL,
  `curriculum` varchar(120) DEFAULT NULL,
  `cookie` int(11) DEFAULT NULL,
  `nueva_contrasena` tinyint(4) DEFAULT NULL,
  `estado` tinyint(4) NOT NULL,
  UNIQUE KEY `id` (`id`),
  KEY `FK_tipo_empleados` (`tipo_empleado_id`),
  KEY `FK_categoria_abogados` (`categoria_abogado_id`)
) ENGINE=InnoDB AUTO_INCREMENT=418 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `empresas`;
CREATE TABLE `empresas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `empresa` varchar(180) DEFAULT NULL,
  `nombre_comercial` varchar(250) DEFAULT NULL,
  `descripcion1` varchar(200) DEFAULT NULL,
  `ruc` varchar(20) NOT NULL,
  `domicilio_fiscal` varchar(200) DEFAULT NULL,
  `telefono_fijo` varchar(30) DEFAULT NULL,
  `telefono_fijo2` varchar(30) DEFAULT NULL,
  `telefono_movil` varchar(30) DEFAULT NULL,
  `telefono_movil2` varchar(30) DEFAULT NULL,
  `foto` varchar(250) DEFAULT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `ubigeo` varchar(6) DEFAULT NULL,
  `departamento` varchar(50) DEFAULT NULL,
  `provincia` varchar(50) DEFAULT NULL,
  `distrito` varchar(50) DEFAULT NULL,
  `urbanizacion` varchar(50) DEFAULT NULL,
  `codlocal` varchar(2) DEFAULT NULL,
  `certificate` varchar(50) NOT NULL,
  `user_sunat` varchar(10) NOT NULL,
  `pwd_sunat` varchar(15) NOT NULL,
  `service` enum('FE_PRODUCCION','FE_BETA') NOT NULL COMMENT 'FE_BETA FE_PRODUCCION',
  `activo` varchar(40) DEFAULT NULL,
  `igv_porcentaje` decimal(5,2) NOT NULL DEFAULT 18.00,
  `transporte_placa` varchar(20) DEFAULT NULL,
  `transporte_chofer_tipo_doc` varchar(5) NOT NULL DEFAULT '1',
  `transporte_chofer_doc` varchar(20) DEFAULT NULL,
  `transporte_chofer_nombres` varchar(100) DEFAULT NULL,
  `transporte_chofer_apellidos` varchar(100) DEFAULT NULL,
  `transporte_chofer_licencia` varchar(30) DEFAULT NULL,
  `pos_autorizacion_precio` tinyint(1) NOT NULL DEFAULT 1,
  `sunat_client_id` varchar(255) DEFAULT NULL,
  `sunat_client_secret` varchar(255) DEFAULT NULL,
  `sunat_gre_client_id` varchar(255) DEFAULT NULL,
  `sunat_gre_client_secret` varchar(255) DEFAULT NULL,
  `factiliza_api_url` varchar(255) DEFAULT NULL,
  `factiliza_bearer_token` text DEFAULT NULL,
  `factiliza_usuario` varchar(255) DEFAULT NULL,
  `factiliza_password` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `entidades_comerciales`;
CREATE TABLE `entidades_comerciales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ruc` varchar(20) DEFAULT NULL,
  `razon_social` varchar(255) NOT NULL,
  `nombre_comercial` varchar(255) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `pagina_web` varchar(100) DEFAULT NULL,
  `es_cliente` tinyint(1) DEFAULT 0,
  `es_proveedor` tinyint(1) DEFAULT 0,
  `tipo_entidad` enum('cliente','proveedor','ambos') DEFAULT 'cliente',
  `tipo_cliente_id` int(11) DEFAULT NULL,
  `empleado_id_responsable` int(11) DEFAULT NULL,
  `grupo_cliente_id` int(11) DEFAULT NULL,
  `contacto_comercial` varchar(100) DEFAULT NULL,
  `plazo_entrega` varchar(50) DEFAULT NULL,
  `estado` tinyint(1) DEFAULT 1,
  `eliminado` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `usuario_creacion_id` int(11) DEFAULT NULL,
  `usuario_actualizacion_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_entidades_ruc` (`ruc`),
  KEY `idx_entidades_razon_social` (`razon_social`),
  KEY `idx_entidades_tipo` (`tipo_entidad`)
) ENGINE=InnoDB AUTO_INCREMENT=1377 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `finanzas_pagos`;
CREATE TABLE `finanzas_pagos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int(10) unsigned DEFAULT NULL,
  `comprobante_id` int(10) unsigned DEFAULT NULL,
  `tipo` enum('ingreso','egreso') NOT NULL,
  `monto` decimal(15,2) NOT NULL,
  `fecha` date NOT NULL,
  `metodo_pago` varchar(30) DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fin_pagos_comprobante_tipo_idx` (`comprobante_id`,`tipo`),
  KEY `finanzas_pagos_empresa_id_index` (`empresa_id`),
  KEY `finanzas_pagos_comprobante_id_index` (`comprobante_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `grupos_clientes`;
CREATE TABLE `grupos_clientes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `descuento` decimal(5,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grupos_clientes_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `guia_motivos_traslado`;
CREATE TABLE `guia_motivos_traslado` (
  `id` int(11) NOT NULL,
  `descripcion` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `igv`;
CREATE TABLE `igv` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `valor` decimal(10,3) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `activo` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `import_art`;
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
  KEY `prod_id` (`prod_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `import_fact`;
CREATE TABLE `import_fact` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prov_id` int(11) DEFAULT 0,
  `empresa_id` int(10) unsigned DEFAULT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `import_fact_det`;
CREATE TABLE `import_fact_det` (
  `id` int(11) NOT NULL,
  `idfact` int(11) NOT NULL,
  `cod_prod` char(30) DEFAULT NULL,
  `des_prod` varchar(100) DEFAULT NULL,
  `prod_id` int(11) DEFAULT NULL,
  `cantidad_ini` decimal(10,3) DEFAULT 0.000,
  `cantidad` decimal(10,3) DEFAULT 0.000,
  `prod_unidad_id` int(11) DEFAULT NULL,
  `tipo_unidad_proveedor` enum('U','P','B') NOT NULL DEFAULT 'U' COMMENT 'U=Unidad, P=Paquete, B=Bonificación',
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
  KEY `prod_id` (`prod_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `inventario_detalles`;
CREATE TABLE `inventario_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inventario_id` bigint(20) NOT NULL,
  `prod_id` int(11) NOT NULL,
  `producto_codigo` varchar(255) NOT NULL,
  `producto_nombre` varchar(255) NOT NULL,
  `stock_sistema` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `stock_fisico` decimal(12,4) DEFAULT NULL,
  `diferencia` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `costo_unitario` decimal(14,6) NOT NULL DEFAULT 0.000000,
  `valor_diferencia` decimal(15,2) NOT NULL DEFAULT 0.00,
  `estado` enum('pendiente','contado','revisado') NOT NULL DEFAULT 'pendiente',
  `observaciones` text DEFAULT NULL,
  `fecha_conteo` timestamp NULL DEFAULT NULL,
  `usuario_conteo_id` bigint(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventario_detalles_inventario_id_prod_id_unique` (`inventario_id`,`prod_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `inventarios`;
CREATE TABLE `inventarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `alm_id` int(11) NOT NULL,
  `usuario_id` bigint(20) NOT NULL,
  `estado` enum('en_proceso','finalizado','cancelado') NOT NULL DEFAULT 'en_proceso',
  `observaciones` text DEFAULT NULL,
  `fecha_inicio` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_finalizacion` timestamp NULL DEFAULT NULL,
  `total_productos` int(11) NOT NULL DEFAULT 0,
  `productos_contados` int(11) NOT NULL DEFAULT 0,
  `valor_diferencia_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventarios_codigo_unique` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `items`;
CREATE TABLE `items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `comprobante_id` int(11) DEFAULT NULL,
  `unidad_id` int(11) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `cantidad` decimal(12,4) DEFAULT NULL,
  `rendimiento` decimal(8,4) NOT NULL DEFAULT 1.0000,
  `modo_precio` varchar(10) NOT NULL DEFAULT 'unit',
  `total_pagado` decimal(14,2) DEFAULT NULL,
  `tipo_igv_id` int(11) DEFAULT NULL,
  `costo` decimal(14,6) NOT NULL DEFAULT 0.000000,
  `precio_base` decimal(14,6) NOT NULL DEFAULT 0.000000 COMMENT 'precio del producto/servicio sin igv',
  `importe` decimal(14,6) DEFAULT NULL COMMENT 'precio tipeado, ingresado por el usuario, tal cual',
  `subtotal` float(10,2) DEFAULT NULL COMMENT 'precio_base por cantidad (sin considerar igv)',
  `igv` float(10,2) DEFAULT NULL COMMENT 'igv total, cantidad por precio por igv',
  `total` float(10,2) DEFAULT NULL COMMENT 'subtotal + igv',
  `eliminado` tinyint(4) DEFAULT 0,
  `descuento` decimal(11,2) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1414 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `licencias`;
CREATE TABLE `licencias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `medida`;
CREATE TABLE `medida` (
  `medida_id` int(11) NOT NULL AUTO_INCREMENT,
  `medida_codigo_unidad` varchar(100) NOT NULL,
  `medida_nombre` varchar(50) DEFAULT NULL,
  `medida_activo` int(11) NOT NULL,
  PRIMARY KEY (`medida_id`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf32 COLLATE=utf32_unicode_ci;

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `model_has_permissions`;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `model_has_roles`;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `monedas`;
CREATE TABLE `monedas` (
  `id` int(11) NOT NULL,
  `moneda` varchar(50) NOT NULL,
  `abreviado` varchar(10) NOT NULL,
  `abrstandar` varchar(10) NOT NULL,
  `simbolo` varchar(2) NOT NULL,
  `activo` char(1) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

DROP TABLE IF EXISTS `movimientos_financieros`;
CREATE TABLE `movimientos_financieros` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int(10) unsigned DEFAULT NULL,
  `fecha` date NOT NULL,
  `tipo` enum('ingreso','egreso') NOT NULL,
  `categoria_id` bigint(20) unsigned NOT NULL,
  `subcategoria_id` bigint(20) unsigned DEFAULT NULL,
  `concepto` varchar(255) NOT NULL,
  `monto` decimal(15,2) NOT NULL,
  `comprobante_id` int(10) unsigned DEFAULT NULL,
  `import_fact_id` int(10) unsigned DEFAULT NULL,
  `caja_movimiento_id` int(10) unsigned DEFAULT NULL,
  `entidad_comercial_id` bigint(20) unsigned DEFAULT NULL,
  `proveedor_id` int(10) unsigned DEFAULT NULL,
  `cliente_id` int(10) unsigned DEFAULT NULL,
  `estado_pago` enum('pendiente','pagado','parcial','vencido','anulado') NOT NULL DEFAULT 'pendiente',
  `fecha_vencimiento` date DEFAULT NULL,
  `fecha_pago` date DEFAULT NULL,
  `metodo_pago` enum('efectivo','transferencia','tarjeta','yape','plin','cheque','deposito') DEFAULT NULL,
  `numero_documento` varchar(50) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `archivo_adjunto` varchar(255) DEFAULT NULL,
  `monto_pagado` decimal(15,2) NOT NULL DEFAULT 0.00,
  `monto_pendiente` decimal(15,2) NOT NULL DEFAULT 0.00,
  `usuario_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mov_fin_comprobante_unique` (`comprobante_id`),
  KEY `movimientos_financieros_categoria_id_foreign` (`categoria_id`),
  KEY `movimientos_financieros_subcategoria_id_foreign` (`subcategoria_id`),
  KEY `movimientos_financieros_fecha_tipo_index` (`fecha`,`tipo`),
  KEY `movimientos_financieros_estado_pago_index` (`estado_pago`),
  KEY `movimientos_financieros_comprobante_id_index` (`comprobante_id`),
  KEY `movimientos_financieros_proveedor_id_index` (`proveedor_id`),
  KEY `movimientos_financieros_cliente_id_index` (`cliente_id`),
  KEY `movimientos_financieros_entidad_comercial_id_index` (`entidad_comercial_id`),
  CONSTRAINT `movimientos_financieros_categoria_id_foreign` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_financieras` (`id`),
  CONSTRAINT `movimientos_financieros_subcategoria_id_foreign` FOREIGN KEY (`subcategoria_id`) REFERENCES `subcategorias_financieras` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `orden_detalles`;
CREATE TABLE `orden_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `orden_servicio_id` bigint(20) unsigned NOT NULL,
  `producto_id` int(10) unsigned NOT NULL,
  `unidad_id` int(10) unsigned NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `costo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `orden_produccion`;
CREATE TABLE `orden_produccion` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `responsable_id` bigint(20) unsigned DEFAULT NULL,
  `almacen_id` int(10) unsigned DEFAULT NULL,
  `almacen_destino_id` int(10) unsigned DEFAULT NULL,
  `traslado_id` bigint(20) unsigned DEFAULT NULL,
  `estado` varchar(255) NOT NULL DEFAULT 'PENDIENTE',
  `observaciones` text DEFAULT NULL,
  `motivo_anulacion` text DEFAULT NULL,
  `anulado_por` bigint(20) unsigned DEFAULT NULL,
  `anulado_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `orden_produccion_detalles`;
CREATE TABLE `orden_produccion_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `orden_id` bigint(20) unsigned NOT NULL,
  `producto_id` int(10) unsigned NOT NULL,
  `receta_id` bigint(20) unsigned DEFAULT NULL,
  `cantidad_programada` decimal(12,4) NOT NULL,
  `cantidad_producida` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `merma_cantidad` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `merma_costo` decimal(14,4) NOT NULL DEFAULT 0.0000,
  `costo_unitario` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orden_produccion_detalles_orden_id_foreign` (`orden_id`),
  CONSTRAINT `orden_produccion_detalles_orden_id_foreign` FOREIGN KEY (`orden_id`) REFERENCES `orden_produccion` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ordenes_servicio`;
CREATE TABLE `ordenes_servicio` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `numero_orden` varchar(20) NOT NULL,
  `unidad_servicio_id` bigint(20) unsigned NOT NULL,
  `cliente_id` int(10) unsigned DEFAULT NULL,
  `estado` enum('abierta','cerrada','facturada','cancelada') NOT NULL DEFAULT 'abierta',
  `fecha_apertura` datetime NOT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `observaciones` text DEFAULT NULL,
  `usuario_apertura` bigint(20) unsigned NOT NULL,
  `usuario_cierre` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ordenes_servicio_numero_orden_unique` (`numero_orden`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pedido_detalles`;
CREATE TABLE `pedido_detalles` (
  `id` bigint(20) unsigned NOT NULL,
  `pedido_id` bigint(20) unsigned NOT NULL,
  `producto_id` int(10) unsigned NOT NULL,
  `producto_codigo` varchar(255) NOT NULL,
  `producto_nombre` varchar(255) NOT NULL,
  `producto_descripcion` text DEFAULT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pedido_detalles_pedido_id_foreign` (`pedido_id`),
  CONSTRAINT `pedido_detalles_pedido_id_foreign` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pedidos`;
CREATE TABLE `pedidos` (
  `id` bigint(20) unsigned NOT NULL,
  `numero_pedido` varchar(20) NOT NULL,
  `cliente_id` bigint(20) unsigned NOT NULL,
  `estado` enum('pendiente','confirmado','preparando','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  `cliente_nombre` varchar(255) NOT NULL,
  `cliente_email` varchar(255) NOT NULL,
  `cliente_telefono` varchar(255) NOT NULL,
  `direccion_entrega` text NOT NULL,
  `distrito_entrega` varchar(255) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `costo_envio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `metodo_pago` enum('yape','plin','deposito','transferencia','efectivo') NOT NULL,
  `estado_pago` enum('pendiente','pagado','rechazado','confirmado') NOT NULL DEFAULT 'pendiente',
  `comprobante_pago` varchar(255) DEFAULT NULL,
  `observaciones_pago` text DEFAULT NULL,
  `fecha_confirmacion` timestamp NULL DEFAULT NULL,
  `fecha_envio` timestamp NULL DEFAULT NULL,
  `fecha_entrega` timestamp NULL DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `observaciones_admin` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pedidos_numero_pedido_unique` (`numero_pedido`),
  KEY `pedidos_cliente_id_foreign` (`cliente_id`),
  KEY `pedidos_estado_index` (`estado`),
  KEY `pedidos_estado_pago_index` (`estado_pago`),
  KEY `pedidos_fecha_confirmacion_index` (`fecha_confirmacion`),
  CONSTRAINT `pedidos_cliente_id_foreign` FOREIGN KEY (`cliente_id`) REFERENCES `clientes_ecommerce` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `produccion_movimientos`;
CREATE TABLE `produccion_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `orden_id` bigint(20) unsigned DEFAULT NULL,
  `detalle_orden_id` bigint(20) unsigned DEFAULT NULL,
  `producto_id` int(10) unsigned NOT NULL,
  `tipo` varchar(20) NOT NULL,
  `cantidad` decimal(15,6) NOT NULL,
  `costo_unitario` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `costo_total` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `almacen_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produccion_movimientos_orden_id_index` (`orden_id`),
  KEY `produccion_movimientos_detalle_orden_id_index` (`detalle_orden_id`),
  KEY `produccion_movimientos_producto_id_index` (`producto_id`),
  KEY `produccion_movimientos_almacen_id_index` (`almacen_id`)
) ENGINE=InnoDB AUTO_INCREMENT=187 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `producto_almacen`;
CREATE TABLE `producto_almacen` (
  `prod_id` int(11) DEFAULT NULL,
  `alm_id` int(11) DEFAULT NULL,
  `saldo` decimal(15,4) DEFAULT NULL,
  `minimo` decimal(15,4) DEFAULT NULL,
  `maximo` decimal(15,4) DEFAULT NULL,
  `creation_time` datetime DEFAULT current_timestamp(),
  `modification_time` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  UNIQUE KEY `prod_id` (`prod_id`,`alm_id`),
  KEY `producto_almacen_ibfk_2` (`alm_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `producto_categoria_ecommerce`;
CREATE TABLE `producto_categoria_ecommerce` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `producto_ecommerce_id` bigint(20) unsigned NOT NULL,
  `categoria_ecommerce_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `producto_categoria_ecommerce_producto_ecommerce_id_foreign` (`producto_ecommerce_id`),
  KEY `producto_categoria_ecommerce_categoria_ecommerce_id_foreign` (`categoria_ecommerce_id`),
  CONSTRAINT `producto_categoria_ecommerce_categoria_ecommerce_id_foreign` FOREIGN KEY (`categoria_ecommerce_id`) REFERENCES `categorias_ecommerce` (`id`) ON DELETE CASCADE,
  CONSTRAINT `producto_categoria_ecommerce_producto_ecommerce_id_foreign` FOREIGN KEY (`producto_ecommerce_id`) REFERENCES `productos_ecommerce` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=196 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `producto_old`;
CREATE TABLE `producto_old` (
  `prod_id` int(11) NOT NULL,
  `prod_codigo` varchar(40) NOT NULL,
  `prod_nombre` varchar(200) NOT NULL,
  `prod_precio_publico` decimal(11,2) NOT NULL,
  `prod_stock` int(11) DEFAULT NULL,
  `prod_cantidad_minima` int(11) NOT NULL,
  `prod_estado` tinyint(4) NOT NULL,
  `prod_categoria_id` int(11) NOT NULL,
  `prod_medida_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `producto_unidades`;
CREATE TABLE `producto_unidades` (
  `prod_unidad_id` int(11) NOT NULL AUTO_INCREMENT,
  `prod_id` int(11) NOT NULL COMMENT 'ID del producto',
  `medida_id` int(11) NOT NULL COMMENT 'ID de la unidad de medida (relacionado con la tabla medida)',
  `precio` decimal(11,2) NOT NULL COMMENT 'Precio del producto en esta unidad',
  `costo` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `factor_conversion` decimal(15,4) NOT NULL COMMENT 'Factor de conversión respecto a la unidad base (ej: 1 caja = 12 unidades)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`prod_unidad_id`),
  KEY `prod_id` (`prod_id`),
  KEY `medida_id` (`medida_id`)
) ENGINE=InnoDB AUTO_INCREMENT=270 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `productos`;
CREATE TABLE `productos` (
  `prod_id` int(11) NOT NULL AUTO_INCREMENT,
  `prod_codigo` varchar(40) NOT NULL,
  `prod_nombre` varchar(200) NOT NULL,
  `prod_stock` int(11) DEFAULT NULL,
  `prod_cantidad_minima` int(11) NOT NULL DEFAULT 0,
  `prod_estado` int(11) NOT NULL DEFAULT 1,
  `prod_categoria_id` int(11) NOT NULL,
  `prod_padre_id` int(11) DEFAULT NULL,
  `prod_presentacion` varchar(100) DEFAULT NULL,
  `prod_orden` int(11) NOT NULL DEFAULT 0,
  `prod_es_insumo` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1=Es insumo (no se vende), 0=No es insumo (se vende)',
  `prod_rendimiento` decimal(8,4) NOT NULL DEFAULT 1.0000,
  `prod_es_preparacion` tinyint(1) NOT NULL DEFAULT 0,
  `prod_maneja_stock` tinyint(1) NOT NULL DEFAULT 1,
  `prod_venta_rapida` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1=Si, 0=No',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`prod_id`),
  KEY `productos_prod_padre_id_index` (`prod_padre_id`)
) ENGINE=InnoDB AUTO_INCREMENT=221 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `productos_ecommerce`;
CREATE TABLE `productos_ecommerce` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` int(10) unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `destacado` tinyint(1) NOT NULL DEFAULT 0,
  `banner_principal` tinyint(1) NOT NULL DEFAULT 0,
  `orden` int(11) NOT NULL DEFAULT 0,
  `precio_online` decimal(10,2) DEFAULT NULL,
  `stock_minimo` int(11) NOT NULL DEFAULT 0,
  `descripcion_corta` text DEFAULT NULL,
  `descripcion_larga` text DEFAULT NULL,
  `imagenes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`imagenes`)),
  `slug` varchar(255) DEFAULT NULL,
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tags`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `productos_ecommerce_slug_unique` (`slug`),
  KEY `productos_ecommerce_activo_destacado_index` (`activo`,`destacado`),
  KEY `productos_ecommerce_banner_principal_index` (`banner_principal`),
  KEY `productos_ecommerce_orden_index` (`orden`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `punto_venta`;
CREATE TABLE `punto_venta` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alm_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `ruta` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `receta_detalles`;
CREATE TABLE `receta_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `receta_id` bigint(20) unsigned NOT NULL,
  `insumo_id` int(10) unsigned NOT NULL,
  `unidad_id` int(10) unsigned NOT NULL,
  `cantidad` decimal(12,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `receta_detalles_receta_id_foreign` (`receta_id`),
  CONSTRAINT `receta_detalles_receta_id_foreign` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=337 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `receta_historial`;
CREATE TABLE `receta_historial` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `receta_id` bigint(20) unsigned NOT NULL,
  `producto_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot`)),
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `recetas`;
CREATE TABLE `recetas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` int(10) unsigned NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `cantidad_base` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unidad_id` int(10) unsigned DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=94 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `requerimientos_produccion`;
CREATE TABLE `requerimientos_produccion` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned DEFAULT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` decimal(12,2) NOT NULL,
  `cantidad_atendida` decimal(12,2) NOT NULL DEFAULT 0.00,
  `almacen_id` int(11) DEFAULT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `estado` varchar(255) NOT NULL DEFAULT 'PENDIENTE',
  `origen` varchar(20) NOT NULL DEFAULT 'ADMIN',
  `orden_produccion_id` bigint(20) unsigned DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `requerimientos_produccion_producto_id_foreign` (`producto_id`),
  KEY `requerimientos_produccion_usuario_id_foreign` (`usuario_id`),
  KEY `requerimientos_produccion_orden_produccion_id_foreign` (`orden_produccion_id`),
  CONSTRAINT `requerimientos_produccion_orden_produccion_id_foreign` FOREIGN KEY (`orden_produccion_id`) REFERENCES `orden_produccion` (`id`),
  CONSTRAINT `requerimientos_produccion_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`prod_id`),
  CONSTRAINT `requerimientos_produccion_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `role_has_permissions`;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ser_nums`;
CREATE TABLE `ser_nums` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `almacen_id` int(11) NOT NULL,
  `tipo_documento_id` int(11) NOT NULL,
  `viene_de` int(11) NOT NULL COMMENT 'solo si tipo_documento_id = 7 (notas de credito) si dicha nota de credito biene de factura entonces la SERIE comenzara con F, si viene de boleta.. comenzara con B',
  `serie` char(4) DEFAULT NULL,
  `eliminado` tinyint(4) NOT NULL DEFAULT 0,
  `fecha_insert` datetime DEFAULT current_timestamp(),
  `fecha_update` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`,`almacen_id`,`tipo_documento_id`,`viene_de`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `subcategorias_financieras`;
CREATE TABLE `subcategorias_financieras` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subcategorias_financieras_categoria_id_foreign` (`categoria_id`),
  CONSTRAINT `subcategorias_financieras_categoria_id_foreign` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_financieras` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tdoc_identidad`;
CREATE TABLE `tdoc_identidad` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(10) DEFAULT NULL,
  `tdoc_identidad` varchar(60) DEFAULT NULL,
  `eliminado` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `tipo_cambio`;
CREATE TABLE `tipo_cambio` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `moneda_id` int(11) NOT NULL,
  `tipo_cambio` decimal(10,3) DEFAULT NULL,
  `fecha` date NOT NULL,
  `activo` varchar(20) NOT NULL DEFAULT 'inactivo',
  `eliminado` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=370 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `tipo_clientes`;
CREATE TABLE `tipo_clientes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tipo_cliente` varchar(40) DEFAULT NULL,
  `codigo` varchar(10) NOT NULL,
  `abr_standar` varchar(30) NOT NULL,
  `activo` varchar(10) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `tipo_documentos`;
CREATE TABLE `tipo_documentos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(4) NOT NULL,
  `tipo_documento` varchar(20) DEFAULT NULL,
  `abr` varchar(4) NOT NULL,
  `pos` smallint(1) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `tipo_igv`;
CREATE TABLE `tipo_igv` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(10) DEFAULT NULL,
  `tipo_igv` varchar(60) DEFAULT NULL,
  `eliminado` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `tipo_pagos`;
CREATE TABLE `tipo_pagos` (
  `id` int(10) unsigned NOT NULL,
  `tipo_pago` varchar(20) DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `activo` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `tipos_servicio`;
CREATE TABLE `tipos_servicio` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `traslado_detalles`;
CREATE TABLE `traslado_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `traslado_id` bigint(20) unsigned NOT NULL,
  `producto_id` int(10) unsigned NOT NULL,
  `unidad_id` int(10) unsigned NOT NULL,
  `cantidad` decimal(15,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `traslado_detalles_traslado_id_foreign` (`traslado_id`),
  CONSTRAINT `traslado_detalles_traslado_id_foreign` FOREIGN KEY (`traslado_id`) REFERENCES `traslados` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `traslados`;
CREATE TABLE `traslados` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `almacen_origen_id` int(10) unsigned NOT NULL,
  `almacen_destino_id` int(10) unsigned NOT NULL,
  `estado` varchar(255) NOT NULL DEFAULT 'PENDIENTE',
  `usuario_id` bigint(20) unsigned NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `unidades_servicio`;
CREATE TABLE `unidades_servicio` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `tipo_servicio_id` bigint(20) unsigned NOT NULL,
  `capacidad` int(11) NOT NULL DEFAULT 1,
  `precio_base` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` enum('disponible','ocupado','reservado','mantenimiento') NOT NULL DEFAULT 'disponible',
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unidades_servicio_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `portal_pedidos` tinyint(1) NOT NULL DEFAULT 0,
  `almacen_pedidos_id` int(10) unsigned DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

