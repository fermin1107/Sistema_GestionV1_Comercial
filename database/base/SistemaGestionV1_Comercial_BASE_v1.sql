-- ============================================================================
-- Sistema_GestionV1_Comercial - Base de Datos Inicial Limpia (v1)
-- Origen de estructura: a0060568_mv1 (MuranoV2, migracion 044)
-- Generado: 2026-12-02 21:03:10
-- ============================================================================

/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.4.9-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: a0060568_mv1
-- ------------------------------------------------------
-- Server version	11.4.9-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `articulo_precio_historial`
--

DROP TABLE IF EXISTS `articulo_precio_historial`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `articulo_precio_historial` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `articulo_id` bigint(20) unsigned NOT NULL,
  `tarifa` varchar(30) NOT NULL DEFAULT 'general',
  `precio_anterior` decimal(14,2) DEFAULT NULL,
  `precio_nuevo` decimal(14,2) DEFAULT NULL,
  `precio_empresa_anterior` decimal(14,2) DEFAULT NULL,
  `precio_empresa_nuevo` decimal(14,2) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `usuario` varchar(50) NOT NULL DEFAULT 'sistema',
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aph_legacy` (`legacy_source`,`legacy_id`),
  KEY `idx_aph_articulo_fecha` (`articulo_id`,`fecha` DESC),
  KEY `idx_aph_fecha` (`fecha`),
  KEY `idx_aph_usuario` (`usuario`),
  CONSTRAINT `fk_aph_articulo` FOREIGN KEY (`articulo_id`) REFERENCES `articulos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_aph_al_menos_un_precio_nuevo` CHECK (`precio_nuevo` is not null or `precio_empresa_nuevo` is not null),
  CONSTRAINT `chk_aph_empresa_anterior` CHECK (`precio_empresa_anterior` is null or `precio_empresa_anterior` >= 0.00),
  CONSTRAINT `chk_aph_empresa_nuevo` CHECK (`precio_empresa_nuevo` is null or `precio_empresa_nuevo` >= 0.00),
  CONSTRAINT `chk_aph_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_aph_precio_anterior` CHECK (`precio_anterior` is null or `precio_anterior` >= 0.00),
  CONSTRAINT `chk_aph_precio_nuevo` CHECK (`precio_nuevo` is null or `precio_nuevo` >= 0.00),
  CONSTRAINT `chk_aph_tarifa` CHECK (`tarifa` in (_utf8mb4'general',_utf8mb4'publico',_utf8mb4'empresa',_utf8mb4'ambos'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `articulos`
--

DROP TABLE IF EXISTS `articulos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `articulos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(150) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `tipo_articulo` varchar(30) NOT NULL DEFAULT 'material_insumo',
  `categoria_id` bigint(20) unsigned DEFAULT NULL,
  `proveedor` varchar(150) DEFAULT NULL,
  `linea` varchar(100) DEFAULT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `codigo_barras` varchar(50) DEFAULT NULL,
  `precio_publico` decimal(14,2) NOT NULL DEFAULT 0.00,
  `precio_empresa` decimal(14,2) NOT NULL DEFAULT 0.00,
  `costo` decimal(14,2) NOT NULL DEFAULT 0.00,
  `unidad` varchar(20) NOT NULL DEFAULT 'u',
  `largo` decimal(10,3) DEFAULT NULL,
  `ancho` decimal(10,3) DEFAULT NULL,
  `peso` decimal(10,3) DEFAULT NULL,
  `detalle_tecnico` text DEFAULT NULL,
  `vendible` tinyint(1) NOT NULL DEFAULT 1,
  `controla_stock` tinyint(1) NOT NULL DEFAULT 1,
  `imagen_principal` varchar(255) DEFAULT NULL,
  `actualizado_por` varchar(50) NOT NULL DEFAULT 'sistema',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_articulos_legacy` (`legacy_source`,`legacy_id`),
  UNIQUE KEY `uq_articulos_sku` (`sku`),
  UNIQUE KEY `uq_articulos_codigo_barras` (`codigo_barras`),
  KEY `idx_articulos_categoria` (`categoria_id`),
  KEY `idx_articulos_tipo` (`tipo_articulo`),
  KEY `idx_articulos_proveedor` (`proveedor`),
  KEY `idx_articulos_activo` (`activo`),
  KEY `idx_articulos_vendible` (`vendible`),
  KEY `idx_articulos_descripcion` (`descripcion`),
  KEY `idx_articulos_codigo` (`codigo`),
  CONSTRAINT `fk_articulos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_articulos_codigo_no_vacio` CHECK (char_length(trim(`codigo`)) > 0),
  CONSTRAINT `chk_articulos_costo` CHECK (`costo` >= 0.00),
  CONSTRAINT `chk_articulos_descripcion_no_vacio` CHECK (char_length(trim(`descripcion`)) > 0),
  CONSTRAINT `chk_articulos_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_articulos_precio_empresa` CHECK (`precio_empresa` >= 0.00),
  CONSTRAINT `chk_articulos_precio_publico` CHECK (`precio_publico` >= 0.00),
  CONSTRAINT `chk_articulos_tipo` CHECK (`tipo_articulo` in (_utf8mb4'material_insumo',_utf8mb4'producto_terminado',_utf8mb4'servicio'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `caja_categorias`
--

DROP TABLE IF EXISTS `caja_categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `caja_categorias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('INGRESO','EGRESO') NOT NULL,
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_empresa_nombre_tipo` (`empresa_id`,`nombre`,`tipo`),
  KEY `idx_cat_tipo` (`tipo`),
  CONSTRAINT `fk_caja_cat_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `caja_movimientos`
--

DROP TABLE IF EXISTS `caja_movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `caja_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `sesion_id` bigint(20) unsigned NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `tipo` enum('INGRESO','EGRESO') NOT NULL,
  `importe` decimal(14,2) NOT NULL,
  `detalle` varchar(255) NOT NULL,
  `medio_pago` enum('efectivo','transferencia','mercadopago','debito','credito','cheque','otro') NOT NULL,
  `categoria_id` bigint(20) unsigned DEFAULT NULL,
  `origen_tipo` varchar(50) NOT NULL DEFAULT 'manual',
  `origen_id` varchar(100) DEFAULT NULL,
  `linea_origen` int(10) unsigned NOT NULL DEFAULT 1,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario` varchar(50) NOT NULL DEFAULT 'sistema',
  `observaciones` text DEFAULT NULL,
  `movimiento_reversado_id` bigint(20) unsigned DEFAULT NULL,
  `estado` enum('valido','reversado') NOT NULL DEFAULT 'valido',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cm_origen_linea` (`origen_tipo`,`origen_id`,`linea_origen`),
  KEY `idx_cm_sesion_fecha` (`sesion_id`,`fecha_hora`),
  KEY `idx_cm_medio_tipo` (`medio_pago`,`tipo`),
  KEY `idx_cm_categoria` (`categoria_id`),
  KEY `idx_cm_reversado` (`movimiento_reversado_id`),
  KEY `idx_cm_origen` (`origen_tipo`,`origen_id`),
  KEY `fk_cm_empresa` (`empresa_id`),
  KEY `fk_cm_usuario` (`usuario_id`),
  CONSTRAINT `fk_cm_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `caja_categorias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cm_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  CONSTRAINT `fk_cm_reverso` FOREIGN KEY (`movimiento_reversado_id`) REFERENCES `caja_movimientos` (`id`),
  CONSTRAINT `fk_cm_sesion` FOREIGN KEY (`sesion_id`) REFERENCES `caja_sesiones` (`id`),
  CONSTRAINT `fk_cm_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_cm_importe` CHECK (`importe` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `caja_sesiones`
--

DROP TABLE IF EXISTS `caja_sesiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `caja_sesiones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `caja_id` bigint(20) unsigned NOT NULL,
  `estado` enum('abierta','cerrada') NOT NULL DEFAULT 'abierta',
  `fecha_apertura` datetime NOT NULL,
  `usuario_apertura_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_apertura` varchar(50) NOT NULL DEFAULT 'sistema',
  `saldo_inicial` decimal(14,2) NOT NULL DEFAULT 0.00,
  `observaciones_apertura` text DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `usuario_cierre_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_cierre` varchar(50) DEFAULT NULL,
  `efectivo_teorico` decimal(14,2) DEFAULT NULL,
  `efectivo_contado` decimal(14,2) DEFAULT NULL,
  `diferencia` decimal(14,2) DEFAULT NULL,
  `total_ingresos_efectivo` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_egresos_efectivo` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_otros_medios` decimal(14,2) NOT NULL DEFAULT 0.00,
  `observaciones_cierre` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cs_caja_estado` (`caja_id`,`estado`),
  KEY `idx_cs_fecha_apertura` (`fecha_apertura`),
  KEY `fk_cs_empresa` (`empresa_id`),
  KEY `fk_cs_usuario_ap` (`usuario_apertura_id`),
  KEY `fk_cs_usuario_ci` (`usuario_cierre_id`),
  CONSTRAINT `fk_cs_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`),
  CONSTRAINT `fk_cs_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  CONSTRAINT `fk_cs_usuario_ap` FOREIGN KEY (`usuario_apertura_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cs_usuario_ci` FOREIGN KEY (`usuario_cierre_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_cs_saldo_inicial` CHECK (`saldo_inicial` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cajas`
--

DROP TABLE IF EXISTS `cajas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cajas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cajas_empresa` (`empresa_id`),
  CONSTRAINT `fk_cajas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categorias_nombre` (`nombre`),
  UNIQUE KEY `uq_categorias_legacy` (`legacy_source`,`legacy_id`),
  KEY `idx_categorias_activo` (`activo`),
  CONSTRAINT `chk_categorias_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_categorias_nombre_no_vacio` CHECK (char_length(trim(`nombre`)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `nombre_razon_social` varchar(150) NOT NULL,
  `nombre_fantasia` varchar(150) DEFAULT NULL,
  `documento_pais_codigo` char(2) DEFAULT NULL,
  `documento_tipo` varchar(20) DEFAULT NULL,
  `documento_numero` varchar(30) DEFAULT NULL,
  `documento_normalizado` varchar(30) DEFAULT NULL,
  `condicion_fiscal` varchar(80) DEFAULT NULL,
  `contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `localidad` varchar(100) DEFAULT NULL,
  `provincia` varchar(100) DEFAULT NULL,
  `codigo_postal` varchar(20) DEFAULT NULL,
  `pais_codigo` char(2) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clientes_legacy` (`legacy_source`,`legacy_id`),
  UNIQUE KEY `uq_clientes_documento` (`documento_pais_codigo`,`documento_tipo`,`documento_normalizado`),
  KEY `idx_clientes_nombre` (`nombre_razon_social`),
  KEY `idx_clientes_activo` (`activo`),
  CONSTRAINT `chk_clientes_documento_completo` CHECK (`documento_pais_codigo` is null and `documento_tipo` is null and `documento_numero` is null and `documento_normalizado` is null or `documento_pais_codigo` is not null and `documento_tipo` is not null and `documento_numero` is not null and `documento_normalizado` is not null),
  CONSTRAINT `chk_clientes_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `comprobante_items`
--

DROP TABLE IF EXISTS `comprobante_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comprobante_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `comprobante_id` bigint(20) unsigned NOT NULL,
  `articulo_id` bigint(20) unsigned DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 1,
  `codigo` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(12,4) NOT NULL DEFAULT 1.0000,
  `unidad_medida` varchar(20) NOT NULL DEFAULT 'UN',
  `precio_unitario` decimal(14,2) NOT NULL DEFAULT 0.00,
  `bonificacion_porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `subtotal_neto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 21.00,
  `importe_iva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_comprobante_items_comprobante` (`comprobante_id`),
  KEY `idx_comprobante_items_articulo` (`articulo_id`),
  CONSTRAINT `fk_comprobante_items_articulo` FOREIGN KEY (`articulo_id`) REFERENCES `articulos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_comprobante_items_comprobante` FOREIGN KEY (`comprobante_id`) REFERENCES `comprobantes_fiscales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `comprobantes_fiscales`
--

DROP TABLE IF EXISTS `comprobantes_fiscales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comprobantes_fiscales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `origen_tipo` enum('presupuesto','venta','manual') NOT NULL DEFAULT 'manual',
  `presupuesto_id` bigint(20) unsigned DEFAULT NULL,
  `venta_id` bigint(20) unsigned DEFAULT NULL,
  `cliente_id` bigint(20) unsigned DEFAULT NULL,
  `cliente_nombre` varchar(255) DEFAULT NULL,
  `cliente_cuit` varchar(20) DEFAULT NULL,
  `cliente_condicion_iva` varchar(50) DEFAULT NULL,
  `tipo_comprobante` varchar(50) NOT NULL DEFAULT 'comprobante_adjunto',
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` bigint(20) DEFAULT NULL,
  `fecha_emision` date DEFAULT NULL,
  `concepto` int(11) DEFAULT 1,
  `moneda` varchar(10) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(12,4) NOT NULL DEFAULT 1.0000,
  `subtotal_neto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `iva_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `otros_tributos` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `estado_comercial` enum('borrador','emitido','anulado') NOT NULL DEFAULT 'emitido',
  `estado_fiscal` enum('no_aplica','pendiente','autorizado','rechazado') NOT NULL DEFAULT 'no_aplica',
  `comprobante_asociado_id` bigint(20) unsigned DEFAULT NULL,
  `cae` varchar(20) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `codigo_barras` varchar(100) DEFAULT NULL,
  `qr_data` text DEFAULT NULL,
  `arca_resultado` varchar(20) DEFAULT NULL,
  `arca_motivos_rechazo` text DEFAULT NULL,
  `archivo_path` varchar(500) NOT NULL,
  `xml_path` varchar(500) DEFAULT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `tamanio_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `observacion` text DEFAULT NULL,
  `cliente_snapshot_json` longtext DEFAULT NULL,
  `empresa_snapshot_json` longtext DEFAULT NULL,
  `totales_snapshot_json` longtext DEFAULT NULL,
  `detalle_snapshot_json` longtext DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_nombre` varchar(150) DEFAULT NULL,
  `anulado_el` datetime DEFAULT NULL,
  `anulado_por` varchar(150) DEFAULT NULL,
  `motivo_anulacion` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_comprobante_fiscal_numero` (`empresa_id`,`codigo_afip`,`punto_venta`,`numero_comprobante`),
  UNIQUE KEY `uq_comprobantes_fiscales_legacy` (`legacy_source`,`legacy_id`),
  KEY `idx_comprobante_presupuesto` (`presupuesto_id`),
  KEY `idx_comprobante_venta` (`venta_id`),
  KEY `idx_comprobante_cliente` (`cliente_id`),
  KEY `idx_comprobante_origen` (`origen_tipo`),
  KEY `idx_comprobante_asociado` (`comprobante_asociado_id`),
  KEY `idx_comprobante_estados` (`estado_comercial`,`estado_fiscal`),
  CONSTRAINT `fk_comprobante_asociado` FOREIGN KEY (`comprobante_asociado_id`) REFERENCES `comprobantes_fiscales` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_comprobante_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_comprobante_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_comprobante_presupuesto` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_comprobante_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cotizacion_items`
--

DROP TABLE IF EXISTS `cotizacion_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizacion_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cotizacion_id` bigint(20) unsigned NOT NULL,
  `tipo_producto` enum('ventana','vidrio','espejo','mosquitero','mampara','servicio') NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(10) unsigned NOT NULL DEFAULT 1,
  `ancho_mm` int(10) unsigned DEFAULT NULL,
  `alto_mm` int(10) unsigned DEFAULT NULL,
  `ancho_m` decimal(8,4) DEFAULT NULL,
  `alto_m` decimal(8,4) DEFAULT NULL,
  `precio_unitario` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `parametros_calculo_json` longtext DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cot_items_cotizacion` (`cotizacion_id`),
  CONSTRAINT `fk_cot_items_cotizacion` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cotizaciones`
--

DROP TABLE IF EXISTS `cotizaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizaciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `numero` varchar(50) NOT NULL,
  `cliente_id` bigint(20) unsigned DEFAULT NULL,
  `cliente_nombre` varchar(150) NOT NULL,
  `cliente_telefono` varchar(50) DEFAULT NULL,
  `cliente_email` varchar(150) DEFAULT NULL,
  `cliente_direccion` varchar(255) DEFAULT NULL,
  `cliente_cuit_dni` varchar(30) DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_nombre` varchar(100) NOT NULL,
  `estado` enum('borrador','guardada','enviada','convertida','anulada') NOT NULL DEFAULT 'borrador',
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `iva_condicion` varchar(30) NOT NULL DEFAULT 'Consumidor final',
  `alicuota_iva` decimal(5,4) NOT NULL DEFAULT 0.2100,
  `base_imponible` decimal(14,2) NOT NULL DEFAULT 0.00,
  `descuento_porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `descuento_monto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `iva_monto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `observaciones` text DEFAULT NULL,
  `validez_dias` int(10) unsigned NOT NULL DEFAULT 7,
  `token_publico` varchar(64) NOT NULL,
  `snapshot_tarifas_json` longtext DEFAULT NULL,
  `presupuesto_id` varchar(50) DEFAULT NULL,
  `venta_id` bigint(20) unsigned DEFAULT NULL,
  `convertido_el` datetime DEFAULT NULL,
  `convertido_por_id` bigint(20) unsigned DEFAULT NULL,
  `convertido_por` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cotizaciones_numero` (`numero`),
  UNIQUE KEY `uq_cotizaciones_token` (`token_publico`),
  KEY `idx_cotizaciones_cliente` (`cliente_id`),
  KEY `idx_cotizaciones_estado` (`estado`),
  KEY `idx_cotizaciones_fecha` (`created_at`),
  KEY `idx_cotizaciones_venta` (`venta_id`),
  KEY `idx_cotizaciones_presupuesto` (`presupuesto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cotizador_coeficientes_tipologia`
--

DROP TABLE IF EXISTS `cotizador_coeficientes_tipologia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizador_coeficientes_tipologia` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `tipologia_codigo` varchar(64) NOT NULL,
  `linea_codigo` varchar(64) NOT NULL,
  `coeficiente_base` decimal(12,4) DEFAULT NULL,
  `coeficiente_altura` decimal(12,4) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cot_tipologia_linea` (`empresa_id`,`tipologia_codigo`,`linea_codigo`),
  KEY `idx_cot_tipologia_empresa` (`empresa_id`,`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cotizador_config`
--

DROP TABLE IF EXISTS `cotizador_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizador_config` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `clave` varchar(50) NOT NULL,
  `valor` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cotizador_config_empresa_clave` (`empresa_id`,`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cotizador_numerador`
--

DROP TABLE IF EXISTS `cotizador_numerador`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizador_numerador` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `ultimo_numero` bigint(20) unsigned NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cot_numerador_empresa` (`empresa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cotizador_tarifas`
--

DROP TABLE IF EXISTS `cotizador_tarifas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizador_tarifas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `categoria` enum('aluminio','vidrio','espejo','mosquitero','mampara','servicio') NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `precio_unitario` decimal(14,2) NOT NULL DEFAULT 0.00,
  `coeficiente_b` decimal(8,4) DEFAULT NULL,
  `coeficiente_a` decimal(8,4) DEFAULT NULL,
  `unidad_medida` varchar(20) NOT NULL DEFAULT 'u',
  `parametros_json` longtext DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cot_tarifa` (`empresa_id`,`categoria`,`codigo`),
  KEY `idx_cot_tarifa_cat` (`categoria`,`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `empleado_movimientos`
--

DROP TABLE IF EXISTS `empleado_movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `empleado_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empleado_id` bigint(20) unsigned NOT NULL,
  `tipo` enum('adelanto','tardanza') NOT NULL,
  `fecha` date NOT NULL,
  `importe` decimal(14,2) NOT NULL DEFAULT 0.00,
  `medio_pago` varchar(30) NOT NULL DEFAULT 'efectivo',
  `caja_movimiento_id` bigint(20) unsigned DEFAULT NULL,
  `minutos` int(10) unsigned NOT NULL DEFAULT 0,
  `observacion` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_movimientos_empleado_fecha` (`empleado_id`,`fecha`),
  KEY `idx_movimientos_tipo_fecha` (`tipo`,`fecha`),
  KEY `idx_movimientos_caja_mov` (`caja_movimiento_id`),
  CONSTRAINT `fk_movimientos_empleado` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `empleados`
--

DROP TABLE IF EXISTS `empleados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `empleados` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `nombre` varchar(150) NOT NULL,
  `puesto` varchar(100) NOT NULL,
  `sueldo_referencia` decimal(14,2) NOT NULL DEFAULT 0.00,
  `telefono` varchar(50) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_empleados_empresa` (`empresa_id`),
  KEY `idx_empleados_activo` (`activo`),
  KEY `idx_empleados_nombre` (`nombre`),
  CONSTRAINT `fk_empleados_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `empresa_configuracion`
--

DROP TABLE IF EXISTS `empresa_configuracion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `empresa_configuracion` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `logo_login_path` varchar(255) DEFAULT NULL,
  `favicon_path` varchar(255) DEFAULT NULL,
  `color_primario` varchar(20) NOT NULL DEFAULT '#d97706',
  `color_secundario` varchar(20) NOT NULL DEFAULT '#334155',
  `color_accent` varchar(20) NOT NULL DEFAULT '#f59e0b',
  `color_gold` varchar(20) NOT NULL DEFAULT '#fbbf24',
  `sidebar_bg` varchar(20) NOT NULL DEFAULT '#14171a',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_empresa_configuracion_empresa` (`empresa_id`),
  CONSTRAINT `fk_empresa_configuracion_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `empresa_configuracion_fiscal`
--

DROP TABLE IF EXISTS `empresa_configuracion_fiscal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `empresa_configuracion_fiscal` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `cuit` varchar(20) NOT NULL,
  `ambiente` enum('homologacion','produccion') NOT NULL DEFAULT 'homologacion',
  `punto_venta` int(10) unsigned NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 0,
  `certificado_path` varchar(500) DEFAULT NULL,
  `clave_privada_path` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_empresa_fiscal_punto` (`empresa_id`,`punto_venta`),
  CONSTRAINT `fk_empresa_fiscal_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `empresas`
--

DROP TABLE IF EXISTS `empresas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `empresas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre_fantasia` varchar(150) NOT NULL,
  `nombre_corto` varchar(50) DEFAULT NULL,
  `slogan` varchar(255) DEFAULT NULL,
  `razon_social` varchar(150) DEFAULT NULL,
  `cuit` varchar(20) DEFAULT NULL,
  `condicion_iva` varchar(50) DEFAULT NULL,
  `iibb` varchar(30) DEFAULT NULL,
  `inicio_actividades` date DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `web` varchar(255) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `localidad` varchar(100) DEFAULT NULL,
  `provincia` varchar(100) DEFAULT NULL,
  `codigo_postal` varchar(20) DEFAULT NULL,
  `pais` varchar(100) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'ARS',
  `simbolo_moneda` varchar(5) NOT NULL DEFAULT '$',
  `condiciones_comerciales_default_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`condiciones_comerciales_default_json`)),
  `condicion_anticipo_default` varchar(255) DEFAULT NULL,
  `condicion_saldo_default` varchar(255) DEFAULT NULL,
  `condicion_plazo_entrega_default` varchar(255) DEFAULT NULL,
  `condicion_validez_default` varchar(255) DEFAULT NULL,
  `condicion_clausula_ajuste_default` text DEFAULT NULL,
  `condicion_observaciones_default` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_empresas_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `permisos`
--

DROP TABLE IF EXISTS `permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permisos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(80) NOT NULL,
  `modulo` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permisos_codigo` (`codigo`),
  KEY `idx_permisos_modulo` (`modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `presupuesto_cobros`
--

DROP TABLE IF EXISTS `presupuesto_cobros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presupuesto_cobros` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `presupuesto_id` bigint(20) unsigned NOT NULL,
  `concepto` varchar(30) NOT NULL,
  `importe` decimal(14,2) NOT NULL,
  `fecha` date NOT NULL,
  `medio_pago` varchar(30) NOT NULL DEFAULT 'transferencia',
  `referencia` varchar(100) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `caja_movimiento_id` bigint(20) unsigned DEFAULT NULL,
  `caja_movimiento_reverso_id` bigint(20) unsigned DEFAULT NULL,
  `estado` enum('valido','reversado') NOT NULL DEFAULT 'valido',
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario` varchar(100) DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `anulado_el` datetime DEFAULT NULL,
  `anulado_por` varchar(100) DEFAULT NULL,
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_presupuesto_cobros_legacy` (`legacy_source`,`legacy_id`),
  UNIQUE KEY `uq_pc_idempotency` (`presupuesto_id`,`idempotency_key`),
  UNIQUE KEY `uq_pc_caja_movimiento` (`caja_movimiento_id`),
  KEY `idx_cobros_presupuesto` (`presupuesto_id`),
  KEY `idx_cobros_fecha` (`fecha`),
  CONSTRAINT `fk_cobros_presupuesto` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_cobros_concepto` CHECK (`concepto` in (_utf8mb4'anticipo',_utf8mb4'refuerzo',_utf8mb4'saldo',_utf8mb4'otro')),
  CONSTRAINT `chk_cobros_importe` CHECK (`importe` > 0.00),
  CONSTRAINT `chk_cobros_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_cobros_medio_pago` CHECK (`medio_pago` in ('transferencia','efectivo','cheque','tarjeta','mercadopago','debito','credito','otro'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `presupuesto_componentes`
--

DROP TABLE IF EXISTS `presupuesto_componentes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presupuesto_componentes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `presupuesto_tipologia_id` bigint(20) unsigned NOT NULL,
  `orden` int(10) unsigned NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `origen` varchar(30) NOT NULL DEFAULT 'importado',
  `cantidad_por_item` decimal(10,4) NOT NULL DEFAULT 1.0000,
  `precio_unitario` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal_original` decimal(14,2) DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `eliminado` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_componentes_tipologia_orden` (`presupuesto_tipologia_id`,`orden`),
  KEY `idx_componentes_tipologia` (`presupuesto_tipologia_id`),
  KEY `idx_componentes_eliminado` (`eliminado`),
  CONSTRAINT `fk_componentes_tipologia` FOREIGN KEY (`presupuesto_tipologia_id`) REFERENCES `presupuesto_tipologias` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_componentes_cant_item` CHECK (`cantidad_por_item` > 0.0000),
  CONSTRAINT `chk_componentes_eliminado_bool` CHECK (`eliminado` in (0,1)),
  CONSTRAINT `chk_componentes_origen` CHECK (`origen` in (_utf8mb4'importado',_utf8mb4'manual')),
  CONSTRAINT `chk_componentes_pu` CHECK (`precio_unitario` >= 0.00),
  CONSTRAINT `chk_componentes_sub` CHECK (`subtotal` >= 0.00),
  CONSTRAINT `chk_componentes_sub_orig` CHECK (`subtotal_original` is null or `subtotal_original` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `presupuesto_tipologias`
--

DROP TABLE IF EXISTS `presupuesto_tipologias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presupuesto_tipologias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `presupuesto_id` bigint(20) unsigned NOT NULL,
  `orden` int(10) unsigned NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `categoria_item` varchar(30) NOT NULL DEFAULT 'abertura',
  `tipo_abertura` varchar(100) DEFAULT NULL,
  `descripcion_original` text NOT NULL,
  `cantidad` int(10) unsigned NOT NULL DEFAULT 1,
  `cantidad_hojas` int(10) unsigned DEFAULT NULL,
  `ancho_original` varchar(50) DEFAULT NULL,
  `alto_original` varchar(50) DEFAULT NULL,
  `ancho_normalizado_m` decimal(8,4) DEFAULT NULL,
  `alto_normalizado_m` decimal(8,4) DEFAULT NULL,
  `ancho_mm` int(10) unsigned DEFAULT NULL,
  `alto_mm` int(10) unsigned DEFAULT NULL,
  `medidas_normalizadas` tinyint(1) NOT NULL DEFAULT 0,
  `linea` varchar(100) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `vidrio` varchar(150) DEFAULT NULL,
  `espesor` varchar(50) DEFAULT NULL,
  `terminacion` varchar(100) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `precio_unitario_base` decimal(14,2) DEFAULT NULL,
  `precio_unitario` decimal(14,2) DEFAULT NULL,
  `precio_total` decimal(14,2) DEFAULT NULL,
  `imagen_path` varchar(255) DEFAULT NULL,
  `campos_custom_json` longtext DEFAULT NULL,
  `eliminado` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tipologias_presupuesto_orden` (`presupuesto_id`,`orden`),
  KEY `idx_tipologias_presupuesto` (`presupuesto_id`),
  KEY `idx_tipologias_categoria` (`categoria_item`),
  KEY `idx_tipologias_eliminado` (`eliminado`),
  CONSTRAINT `fk_tipologias_presupuesto` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_tipologias_alto_m` CHECK (`alto_normalizado_m` is null or `alto_normalizado_m` > 0.0000),
  CONSTRAINT `chk_tipologias_ancho_m` CHECK (`ancho_normalizado_m` is null or `ancho_normalizado_m` > 0.0000),
  CONSTRAINT `chk_tipologias_cantidad` CHECK (`cantidad` > 0),
  CONSTRAINT `chk_tipologias_custom_json` CHECK (`campos_custom_json` is null or json_valid(`campos_custom_json`)),
  CONSTRAINT `chk_tipologias_eliminado_bool` CHECK (`eliminado` in (0,1)),
  CONSTRAINT `chk_tipologias_hojas` CHECK (`cantidad_hojas` is null or `cantidad_hojas` > 0),
  CONSTRAINT `chk_tipologias_medidas_norm_bool` CHECK (`medidas_normalizadas` in (0,1)),
  CONSTRAINT `chk_tipologias_pt` CHECK (`precio_total` is null or `precio_total` >= 0.00),
  CONSTRAINT `chk_tipologias_pu` CHECK (`precio_unitario` is null or `precio_unitario` >= 0.00),
  CONSTRAINT `chk_tipologias_pu_base` CHECK (`precio_unitario_base` is null or `precio_unitario_base` >= 0.00),
  CONSTRAINT `chk_tipologias_categoria` CHECK (`categoria_item` in ('abertura','vidrio','espejo','mosquitero','mampara','premarco','accesorio','servicio','otro'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `presupuestos`
--

DROP TABLE IF EXISTS `presupuestos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presupuestos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `numero` varchar(50) NOT NULL,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `cliente_id` bigint(20) unsigned DEFAULT NULL,
  `origen` varchar(30) NOT NULL DEFAULT 'winproject',
  `estado` varchar(30) NOT NULL DEFAULT 'borrador',
  `fecha_original` varchar(50) DEFAULT NULL,
  `fecha_presupuesto` date DEFAULT NULL,
  `fecha_alta` datetime DEFAULT NULL,
  `archivo_excel_path` varchar(255) DEFAULT NULL,
  `import_token` varchar(64) DEFAULT NULL,
  `cotizacion_id` bigint(20) unsigned DEFAULT NULL,
  `venta_id` bigint(20) unsigned DEFAULT NULL,
  `convertido_el` datetime DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal_original` decimal(14,2) DEFAULT NULL,
  `iva_condicion` varchar(50) NOT NULL DEFAULT 'Consumidor final',
  `alicuota_iva` decimal(5,4) NOT NULL DEFAULT 0.2100,
  `iva_calculado` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_calculado` decimal(14,2) NOT NULL DEFAULT 0.00,
  `moneda` char(3) NOT NULL DEFAULT 'ARS',
  `simbolo` varchar(5) NOT NULL DEFAULT '$',
  `mail_estado` varchar(30) NOT NULL DEFAULT 'no_enviado',
  `mail_fecha` datetime DEFAULT NULL,
  `cliente_snapshot_json` longtext NOT NULL,
  `cliente_nombre` varchar(255) DEFAULT NULL,
  `cliente_razon_social` varchar(255) DEFAULT NULL,
  `cliente_cuit` varchar(50) DEFAULT NULL,
  `cliente_condicion_fiscal` varchar(100) DEFAULT NULL,
  `cliente_contacto` varchar(150) DEFAULT NULL,
  `cliente_telefono` varchar(100) DEFAULT NULL,
  `cliente_email` varchar(150) DEFAULT NULL,
  `cliente_direccion` varchar(255) DEFAULT NULL,
  `empresa_snapshot_json` longtext NOT NULL,
  `empresa_nombre_fantasia` varchar(150) DEFAULT NULL,
  `empresa_razon_social` varchar(150) DEFAULT NULL,
  `empresa_cuit` varchar(25) DEFAULT NULL,
  `empresa_condicion_iva` varchar(50) DEFAULT NULL,
  `empresa_direccion` varchar(255) DEFAULT NULL,
  `empresa_localidad` varchar(100) DEFAULT NULL,
  `empresa_telefono` varchar(100) DEFAULT NULL,
  `empresa_email` varchar(150) DEFAULT NULL,
  `empresa_web` varchar(150) DEFAULT NULL,
  `empresa_logo_path` varchar(255) DEFAULT NULL,
  `obra_snapshot_json` longtext NOT NULL,
  `obra_nombre` varchar(255) DEFAULT NULL,
  `obra_etapa` varchar(100) DEFAULT NULL,
  `obra_direccion` varchar(255) DEFAULT NULL,
  `condiciones_comerciales_json` longtext DEFAULT NULL,
  `condiciones_texto_original` text DEFAULT NULL,
  `condicion_anticipo` varchar(255) DEFAULT NULL,
  `condicion_saldo` varchar(255) DEFAULT NULL,
  `condicion_plazo_entrega` varchar(255) DEFAULT NULL,
  `condicion_validez` varchar(255) DEFAULT NULL,
  `condicion_clausula_ajuste` text DEFAULT NULL,
  `condicion_observaciones` text DEFAULT NULL,
  `import_snapshot_json` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_presupuestos_numero` (`numero`),
  UNIQUE KEY `uq_presupuestos_legacy` (`legacy_source`,`legacy_id`),
  UNIQUE KEY `uq_presupuestos_cotizacion` (`cotizacion_id`),
  KEY `idx_presupuestos_empresa` (`empresa_id`),
  KEY `idx_presupuestos_cliente` (`cliente_id`),
  KEY `idx_presupuestos_estado` (`estado`),
  KEY `idx_presupuestos_fecha` (`fecha_presupuesto`),
  KEY `idx_presupuestos_origen` (`origen`),
  KEY `idx_presupuestos_venta` (`venta_id`),
  CONSTRAINT `fk_presupuestos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_presupuestos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_presupuestos_alicuota_iva` CHECK (`alicuota_iva` >= 0.0000 and `alicuota_iva` <= 1.0000),
  CONSTRAINT `chk_presupuestos_cliente_json` CHECK (json_valid(`cliente_snapshot_json`)),
  CONSTRAINT `chk_presupuestos_condiciones_json` CHECK (`condiciones_comerciales_json` is null or json_valid(`condiciones_comerciales_json`)),
  CONSTRAINT `chk_presupuestos_empresa_json` CHECK (json_valid(`empresa_snapshot_json`)),
  CONSTRAINT `chk_presupuestos_estado` CHECK (`estado` in (_utf8mb4'borrador',_utf8mb4'confirmado',_utf8mb4'anulado')),
  CONSTRAINT `chk_presupuestos_import_snapshot_json` CHECK (`import_snapshot_json` is null or json_valid(`import_snapshot_json`)),
  CONSTRAINT `chk_presupuestos_iva_calc` CHECK (`iva_calculado` >= 0.00),
  CONSTRAINT `chk_presupuestos_iva_condicion` CHECK (`iva_condicion` in (_utf8mb4'Consumidor final',_utf8mb4'+ IVA',_utf8mb4'IVA Incluido')),
  CONSTRAINT `chk_presupuestos_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_presupuestos_mail_estado` CHECK (`mail_estado` in (_utf8mb4'no_enviado',_utf8mb4'enviado')),
  CONSTRAINT `chk_presupuestos_obra_json` CHECK (json_valid(`obra_snapshot_json`)),
  CONSTRAINT `chk_presupuestos_subtotal` CHECK (`subtotal` >= 0.00),
  CONSTRAINT `chk_presupuestos_subtotal_orig` CHECK (`subtotal_original` is null or `subtotal_original` >= 0.00),
  CONSTRAINT `chk_presupuestos_total_calc` CHECK (`total_calculado` >= 0.00),
  CONSTRAINT `chk_presupuestos_origen` CHECK (`origen` in ('winproject','manual','cotizador'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `presupuestos_adjuntos`
--

DROP TABLE IF EXISTS `presupuestos_adjuntos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presupuestos_adjuntos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `presupuesto_id` bigint(20) unsigned NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_relativa` varchar(500) NOT NULL,
  `mime_type` varchar(100) NOT NULL DEFAULT 'application/pdf',
  `tamanio_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `subido_por` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pa_presupuesto` (`presupuesto_id`),
  CONSTRAINT `fk_pa_presupuesto` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `presupuestos_numerador`
--

DROP TABLE IF EXISTS `presupuestos_numerador`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presupuestos_numerador` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `ultimo_numero` bigint(20) unsigned NOT NULL DEFAULT 0,
  `ultimo_numero_manual` bigint(20) unsigned NOT NULL DEFAULT 1000,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_presupuestos_numerador_single_row` CHECK (`id` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `rol_permisos`
--

DROP TABLE IF EXISTS `rol_permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol_permisos` (
  `rol_id` bigint(20) unsigned NOT NULL,
  `permiso_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`rol_id`,`permiso_id`),
  KEY `fk_rol_permisos_permiso` (`permiso_id`),
  CONSTRAINT `fk_rol_permisos_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rol_permisos_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_empresa_codigo` (`empresa_id`,`codigo`),
  KEY `idx_roles_activo` (`activo`),
  CONSTRAINT `fk_roles_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `schema_migrations`
--

DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(10) unsigned NOT NULL,
  `checksum` char(64) NOT NULL,
  `executed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schema_migrations_migration` (`migration`),
  KEY `idx_schema_migrations_batch` (`batch`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `stock_items`
--

DROP TABLE IF EXISTS `stock_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `articulo_id` bigint(20) unsigned NOT NULL,
  `unidad_stock` varchar(20) NOT NULL DEFAULT 'u',
  `stock_actual` decimal(14,4) NOT NULL DEFAULT 0.0000,
  `stock_reservado` decimal(14,4) NOT NULL DEFAULT 0.0000,
  `stock_minimo` decimal(14,4) NOT NULL DEFAULT 0.0000,
  `ubicacion` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stock_items_articulo` (`articulo_id`),
  UNIQUE KEY `uq_stock_items_legacy` (`legacy_source`,`legacy_id`),
  KEY `idx_stock_items_activo` (`activo`),
  CONSTRAINT `fk_stock_items_articulo` FOREIGN KEY (`articulo_id`) REFERENCES `articulos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_si_activo` CHECK (`activo` in (0,1)),
  CONSTRAINT `chk_si_stock_actual` CHECK (`stock_actual` >= 0.0000),
  CONSTRAINT `chk_si_stock_minimo` CHECK (`stock_minimo` >= 0.0000),
  CONSTRAINT `chk_si_stock_reservado` CHECK (`stock_reservado` >= 0.0000),
  CONSTRAINT `chk_si_unidad` CHECK (`unidad_stock` in (_utf8mb4'u',_utf8mb4'unidad',_utf8mb4'barra',_utf8mb4'm',_utf8mb4'metro',_utf8mb4'm2',_utf8mb4'kg',_utf8mb4'tubo',_utf8mb4'caja',_utf8mb4'paquete',_utf8mb4'rollo',_utf8mb4'plancha')),
  CONSTRAINT `chk_stock_items_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `stock_movimientos`
--

DROP TABLE IF EXISTS `stock_movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `stock_item_id` bigint(20) unsigned NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `cantidad` decimal(14,4) NOT NULL,
  `stock_anterior` decimal(14,4) NOT NULL,
  `stock_resultante` decimal(14,4) NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `referencia_tipo` varchar(50) DEFAULT NULL,
  `referencia_id` varchar(50) DEFAULT NULL,
  `referencia_texto` varchar(255) DEFAULT NULL,
  `venta_id` bigint(20) unsigned DEFAULT NULL,
  `compra_id` varchar(100) DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario` varchar(50) NOT NULL DEFAULT 'sistema',
  `empleado` varchar(100) DEFAULT NULL,
  `obra` varchar(100) DEFAULT NULL,
  `cliente` varchar(150) DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stock_movimientos_legacy` (`legacy_source`,`legacy_id`),
  KEY `idx_sm_stock_item` (`stock_item_id`),
  KEY `idx_sm_tipo` (`tipo`),
  KEY `idx_sm_fecha` (`fecha`),
  KEY `idx_sm_venta` (`venta_id`),
  KEY `idx_sm_compra` (`compra_id`),
  KEY `idx_sm_usuario` (`usuario_id`),
  KEY `idx_sm_referencia` (`referencia_tipo`,`referencia_id`),
  CONSTRAINT `fk_sm_stock_item` FOREIGN KEY (`stock_item_id`) REFERENCES `stock_items` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sm_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sm_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_sm_cantidad` CHECK (`cantidad` > 0.0000),
  CONSTRAINT `chk_sm_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_sm_stock_anterior` CHECK (`stock_anterior` >= 0.0000),
  CONSTRAINT `chk_sm_stock_resultante` CHECK (`stock_resultante` >= 0.0000),
  CONSTRAINT `chk_sm_tipo` CHECK (`tipo` in (_utf8mb4'INGRESO',_utf8mb4'INGRESO_MANUAL',_utf8mb4'EGRESO',_utf8mb4'COMPRA',_utf8mb4'VENTA',_utf8mb4'ENTREGA_INTERNA',_utf8mb4'DEVOLUCION_INTERNA',_utf8mb4'AJUSTE_POSITIVO',_utf8mb4'AJUSTE_NEGATIVO',_utf8mb4'APERTURA',_utf8mb4'STOCK_INICIAL'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuario_permisos`
--

DROP TABLE IF EXISTS `usuario_permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario_permisos` (
  `usuario_id` bigint(20) unsigned NOT NULL,
  `permiso_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`usuario_id`,`permiso_id`),
  KEY `idx_up_permiso` (`permiso_id`),
  CONSTRAINT `fk_up_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_up_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuario_roles`
--

DROP TABLE IF EXISTS `usuario_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario_roles` (
  `usuario_id` bigint(20) unsigned NOT NULL,
  `rol_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`usuario_id`,`rol_id`),
  KEY `idx_ur_rol` (`rol_id`),
  CONSTRAINT `fk_ur_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` varchar(30) NOT NULL DEFAULT 'operador',
  `rol_id` bigint(20) unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_usuario` (`usuario`),
  UNIQUE KEY `uq_usuarios_legacy` (`legacy_source`,`legacy_id`),
  KEY `idx_usuarios_activo` (`activo`),
  KEY `idx_usuarios_rol` (`rol`),
  KEY `idx_usuarios_empresa` (`empresa_id`),
  KEY `idx_usuarios_rol_id` (`rol_id`),
  CONSTRAINT `fk_usuarios_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  CONSTRAINT `fk_usuarios_rol_ref` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `chk_usuarios_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_usuarios_nombre_no_vacio` CHECK (char_length(trim(`nombre`)) > 0),
  CONSTRAINT `chk_usuarios_rol` CHECK (`rol` in (_utf8mb4'admin',_utf8mb4'operador')),
  CONSTRAINT `chk_usuarios_usuario_len` CHECK (char_length(trim(`usuario`)) >= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `venta_cobros`
--

DROP TABLE IF EXISTS `venta_cobros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta_cobros` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `venta_id` bigint(20) unsigned NOT NULL,
  `linea` int(10) unsigned NOT NULL DEFAULT 1,
  `presupuesto_cobro_id` bigint(20) unsigned DEFAULT NULL,
  `caja_movimiento_id` bigint(20) unsigned DEFAULT NULL,
  `caja_movimiento_reverso_id` bigint(20) unsigned DEFAULT NULL,
  `concepto` varchar(30) NOT NULL DEFAULT 'cobro',
  `importe` decimal(14,2) NOT NULL,
  `medio_pago` varchar(30) NOT NULL DEFAULT 'efectivo',
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `referencia` varchar(100) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `estado` enum('valido','anulado') NOT NULL DEFAULT 'valido',
  `idempotency_key` varchar(64) DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario` varchar(100) NOT NULL DEFAULT 'sistema',
  `anulado_el` datetime DEFAULT NULL,
  `anulado_por` varchar(100) DEFAULT NULL,
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vc_venta_linea` (`venta_id`,`linea`),
  UNIQUE KEY `uq_vc_idempotency` (`venta_id`,`idempotency_key`),
  UNIQUE KEY `uq_vc_presupuesto_cobro` (`presupuesto_cobro_id`),
  UNIQUE KEY `uq_vc_caja_movimiento` (`caja_movimiento_id`),
  KEY `idx_vc_venta_estado` (`venta_id`,`estado`),
  KEY `idx_vc_empresa` (`empresa_id`),
  CONSTRAINT `fk_vc_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_vc_importe` CHECK (`importe` > 0.00),
  CONSTRAINT `chk_vc_concepto` CHECK (`concepto` in ('inicial','sena_presupuesto','saldo','parcial','cobro')),
  CONSTRAINT `chk_vc_medio_pago` CHECK (`medio_pago` in ('efectivo','transferencia','mercadopago','debito','credito','cheque','otro'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `venta_items`
--

DROP TABLE IF EXISTS `venta_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `venta_id` bigint(20) unsigned NOT NULL,
  `orden` int(10) unsigned NOT NULL,
  `articulo_id` bigint(20) unsigned DEFAULT NULL,
  `codigo` varchar(50) NOT NULL DEFAULT 'MANUAL',
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(14,4) NOT NULL,
  `unidad` varchar(20) NOT NULL DEFAULT 'u',
  `precio_unitario` decimal(14,4) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  `es_manual` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_venta_items_orden` (`venta_id`,`orden`),
  KEY `idx_venta_items_venta` (`venta_id`),
  KEY `idx_venta_items_articulo` (`articulo_id`),
  KEY `idx_venta_items_codigo` (`codigo`),
  CONSTRAINT `fk_venta_items_articulo` FOREIGN KEY (`articulo_id`) REFERENCES `articulos` (`id`),
  CONSTRAINT `fk_venta_items_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_vi_cantidad` CHECK (`cantidad` > 0.0000),
  CONSTRAINT `chk_vi_es_manual` CHECK (`es_manual` in (0,1)),
  CONSTRAINT `chk_vi_manual_articulo` CHECK (`es_manual` = 1 and `articulo_id` is null or `es_manual` = 0 and `articulo_id` is not null),
  CONSTRAINT `chk_vi_precio_unitario` CHECK (`precio_unitario` >= 0.0000),
  CONSTRAINT `chk_vi_subtotal` CHECK (`subtotal` >= 0.00),
  CONSTRAINT `chk_vi_unidad` CHECK (`unidad` in (_utf8mb4'u',_utf8mb4'unidad',_utf8mb4'barra',_utf8mb4'm',_utf8mb4'metro',_utf8mb4'm2',_utf8mb4'kg',_utf8mb4'tubo',_utf8mb4'caja',_utf8mb4'paquete',_utf8mb4'rollo',_utf8mb4'plancha'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `legacy_source` varchar(50) DEFAULT NULL,
  `legacy_id` varchar(100) DEFAULT NULL,
  `numero_ticket` bigint(20) unsigned NOT NULL,
  `fecha` datetime NOT NULL,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `cliente_id` bigint(20) unsigned DEFAULT NULL,
  `cliente_nombre` varchar(150) NOT NULL DEFAULT 'Consumidor final',
  `cliente_cuit` varchar(20) DEFAULT NULL,
  `cliente_condicion_iva` varchar(50) NOT NULL DEFAULT 'Consumidor Final',
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `usuario` varchar(50) NOT NULL DEFAULT 'sistema',
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `descuento_tipo` varchar(20) NOT NULL DEFAULT 'porcentaje',
  `descuento_valor` decimal(14,2) NOT NULL DEFAULT 0.00,
  `descuento_monto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal_neto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `iva_porcentaje` decimal(5,2) NOT NULL DEFAULT 21.00,
  `iva_monto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `monto_cobrado` decimal(14,2) NOT NULL DEFAULT 0.00,
  `saldo_pendiente` decimal(14,2) NOT NULL DEFAULT 0.00,
  `forma_pago` varchar(30) NOT NULL DEFAULT 'efectivo',
  `estado_pago` varchar(20) NOT NULL DEFAULT 'pagado',
  `estado` varchar(20) NOT NULL DEFAULT 'confirmada',
  `origen_tipo` varchar(30) NOT NULL DEFAULT 'mostrador',
  `origen_id` bigint(20) unsigned DEFAULT NULL,
  `cotizacion_id` bigint(20) unsigned DEFAULT NULL,
  `presupuesto_id` bigint(20) unsigned DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `anulada_el` datetime DEFAULT NULL,
  `anulada_por` varchar(100) DEFAULT NULL,
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  `cliente_snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cliente_snapshot_json`)),
  `empresa_snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`empresa_snapshot_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ventas_numero_ticket` (`numero_ticket`),
  UNIQUE KEY `uq_ventas_legacy` (`legacy_source`,`legacy_id`),
  UNIQUE KEY `uq_ventas_idempotency` (`empresa_id`,`idempotency_key`),
  KEY `idx_ventas_empresa` (`empresa_id`),
  KEY `idx_ventas_cliente` (`cliente_id`),
  KEY `idx_ventas_usuario` (`usuario_id`),
  KEY `idx_ventas_fecha` (`fecha`),
  KEY `idx_ventas_estado` (`estado`),
  KEY `idx_ventas_forma_pago` (`forma_pago`),
  KEY `idx_ventas_estado_pago` (`estado_pago`),
  KEY `idx_ventas_origen` (`origen_tipo`,`origen_id`),
  KEY `idx_ventas_cotizacion` (`cotizacion_id`),
  KEY `idx_ventas_presupuesto` (`presupuesto_id`),
  CONSTRAINT `fk_ventas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ventas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ventas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_ventas_cliente_snapshot` CHECK (`cliente_snapshot_json` is null or json_valid(`cliente_snapshot_json`)),
  CONSTRAINT `chk_ventas_condicion_iva` CHECK (`cliente_condicion_iva` in (_utf8mb4'Consumidor Final',_utf8mb4'Responsable Inscripto',_utf8mb4'Monotributo',_utf8mb4'Exento',_utf8mb4'No Responsable')),
  CONSTRAINT `chk_ventas_descuento_monto` CHECK (`descuento_monto` >= 0.00),
  CONSTRAINT `chk_ventas_descuento_tipo` CHECK (`descuento_tipo` in (_utf8mb4'porcentaje',_utf8mb4'monto')),
  CONSTRAINT `chk_ventas_descuento_valor` CHECK (`descuento_valor` >= 0.00),
  CONSTRAINT `chk_ventas_empresa_snapshot` CHECK (`empresa_snapshot_json` is null or json_valid(`empresa_snapshot_json`)),
  CONSTRAINT `chk_ventas_estado` CHECK (`estado` in (_utf8mb4'borrador',_utf8mb4'confirmada',_utf8mb4'anulada')),
  CONSTRAINT `chk_ventas_iva_monto` CHECK (`iva_monto` >= 0.00),
  CONSTRAINT `chk_ventas_iva_porcentaje` CHECK (`iva_porcentaje` >= 0.00),
  CONSTRAINT `chk_ventas_legacy_completo` CHECK (`legacy_source` is null and `legacy_id` is null or `legacy_source` is not null and `legacy_id` is not null),
  CONSTRAINT `chk_ventas_subtotal` CHECK (`subtotal` >= 0.00),
  CONSTRAINT `chk_ventas_subtotal_neto` CHECK (`subtotal_neto` >= 0.00),
  CONSTRAINT `chk_ventas_total` CHECK (`total` >= 0.00),
  CONSTRAINT `chk_ventas_estado_pago` CHECK (`estado_pago` in ('pagado','pendiente','parcial')),
  CONSTRAINT `chk_ventas_forma_pago` CHECK (`forma_pago` in ('efectivo','transferencia','debito','credito','mercadopago','cheque','otro')),
  CONSTRAINT `chk_ventas_origen_tipo` CHECK (`origen_tipo` in ('mostrador','cotizacion','presupuesto')),
  CONSTRAINT `chk_ventas_montos_financieros` CHECK (`monto_cobrado` >= 0.00 and `saldo_pendiente` >= 0.00 and (`estado_pago` <> 'pagado' or `saldo_pendiente` = 0.00) and (`estado_pago` <> 'pendiente' or `monto_cobrado` = 0.00))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ventas_numerador`
--

DROP TABLE IF EXISTS `ventas_numerador`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas_numerador` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `ultimo_ticket` bigint(20) unsigned NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_ventas_numerador_single_row` CHECK (`id` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping events for database 'a0060568_mv1'
--

--
-- Dumping routines for database 'a0060568_mv1'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed


-- ============================================================================
-- DATOS TECNICOS E INDISPENSABLES PARA INSTALACION LIMPIA
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- Tabla: empresas (1 registros)
INSERT INTO `empresas` (`id`, `nombre_fantasia`, `nombre_corto`, `razon_social`, `cuit`, `condicion_iva`, `direccion`, `telefono`, `email`, `sitio_web`, `slogan`, `logo_path`, `moneda`, `simbolo_moneda`, `condiciones_comerciales_default_json`, `activo`) VALUES (1, 'Sistema Gestión Comercial', 'Comercial', 'Pendiente de Configuración', NULL, NULL, NULL, NULL, NULL, NULL, 'Sistema Integral de Gestión Comercial', NULL, 'ARS', '$', NULL, 1);

-- Tabla: permisos (42 registros)
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (2, 'clientes.ver', 'clientes', 'Ver listado y detalle de clientes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (5, 'clientes.crear', 'clientes', 'Crear nuevos clientes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (8, 'clientes.editar', 'clientes', 'Modificar datos de clientes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (11, 'clientes.eliminar', 'clientes', 'Eliminar o desactivar clientes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (14, 'presupuestos.ver', 'presupuestos', 'Ver presupuestos y cotizaciones');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (17, 'presupuestos.crear', 'presupuestos', 'Crear e importar presupuestos');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (20, 'presupuestos.editar', 'presupuestos', 'Modificar tipologías y componentes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (23, 'presupuestos.confirmar', 'presupuestos', 'Confirmar presupuestos y pasar a obra');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (26, 'presupuestos.anular', 'presupuestos', 'Anular presupuestos confirmados');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (29, 'presupuestos.eliminar', 'presupuestos', 'Eliminar borradores de presupuestos');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (32, 'ventas.ver', 'ventas', 'Ver listado de tickets y ventas TPV');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (35, 'ventas.crear', 'ventas', 'Registrar y cobrar ventas de mostrador');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (38, 'ventas.anular', 'ventas', 'Anular ventas y reintegrar stock');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (41, 'stock.ver', 'stock', 'Ver existencias y catálogo de Pañol');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (44, 'stock.movimientos', 'stock', 'Registrar ingresos y egresos operativos');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (47, 'stock.ajustar', 'stock', 'Realizar ajustes manuales de inventario');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (50, 'facturacion.ver', 'facturacion', 'Ver comprobantes fiscales y adjuntos');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (53, 'facturacion.adjuntar', 'facturacion', 'Subir comprobantes y asociar facturas');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (56, 'facturacion.eliminar', 'facturacion', 'Desvincular o anular comprobantes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (59, 'articulos.ver', 'articulos', 'Ver catálogo de artículos y perfiles');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (62, 'articulos.editar', 'articulos', 'Crear y editar artículos');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (65, 'precios.modificar', 'articulos', 'Modificar listas de precios y tarifas');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (68, 'configuracion.ver', 'configuracion', 'Ver parámetros de la empresa y branding');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (71, 'configuracion.editar', 'configuracion', 'Modificar configuración y datos fiscales');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (74, 'usuarios.administrar', 'usuarios', 'Administrar usuarios, roles y accesos');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (77, 'empleados.ver', 'empleados', 'Ver listado y ficha de empleados');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (80, 'empleados.crear', 'empleados', 'Crear nuevos empleados');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (83, 'empleados.editar', 'empleados', 'Modificar datos de empleados y estado');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (86, 'empleados.eliminar', 'empleados', 'Eliminar empleados definitivamente');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (89, 'empleados.movimientos', 'empleados', 'Registrar adelantos y tardanzas de empleados');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (92, 'caja.ver', 'caja', 'Ver Control Diario y estado de la caja');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (95, 'caja.abrir', 'caja', 'Abrir sesión diaria y declarar saldo inicial');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (98, 'caja.movimientos.crear', 'caja', 'Registrar ingresos y egresos manuales');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (101, 'caja.movimientos.reversar', 'caja', 'Reversar o anular movimientos manuales');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (104, 'caja.cerrar', 'caja', 'Realizar arqueo y cerrar sesión de caja');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (107, 'caja.historial.ver', 'caja', 'Consultar historial de sesiones y arqueos cerrados');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (110, 'caja.administrar', 'caja', 'Administrar cajas y categorías');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (111, 'cotizador.ver', 'cotizador', 'Ver pantalla de mostrador y consultar cotizaciones');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (112, 'cotizador.crear', 'cotizador', 'Calcular, generar y guardar cotizaciones en mostrador');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (113, 'cotizador.editar', 'cotizador', 'Editar o modificar cotizaciones existentes');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (114, 'cotizador.precios', 'cotizador', 'Administrar tarifas comerciales y precios de líneas');
INSERT INTO `permisos` (`id`, `codigo`, `modulo`, `descripcion`) VALUES (115, 'cotizador.convertir', 'cotizador', 'Convertir cotizaciones formalmente a Presupuestos');

-- Tabla: cajas (1 registros)
INSERT INTO `cajas` (`id`, `empresa_id`, `nombre`, `descripcion`, `activo`) VALUES (1, 1, 'Caja Principal Mostrador', 'Caja principal de cobranzas y pagos en mostrador', 1);

-- Tabla: caja_categorias (12 registros)
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (1, 1, 'Venta', 'INGRESO', 1, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (2, 1, 'Cobro cliente', 'INGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (3, 1, 'Cobro presupuesto', 'INGRESO', 1, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (4, 1, 'Otros ingresos', 'INGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (5, 1, 'Flete', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (6, 1, 'Insumos', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (7, 1, 'Viáticos', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (8, 1, 'Vale empleado', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (9, 1, 'Retiro', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (10, 1, 'Proveedores', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (11, 1, 'Gastos varios', 'EGRESO', 0, 1);
INSERT INTO `caja_categorias` (`id`, `empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (12, 1, 'Reverso / Anulación', 'EGRESO', 1, 1);

-- Tabla: cotizador_config (2 registros)
INSERT INTO `cotizador_config` (`id`, `empresa_id`, `clave`, `valor`) VALUES (1, 1, 'aluminio_precio_base', '20000');
INSERT INTO `cotizador_config` (`id`, `empresa_id`, `clave`, `valor`) VALUES (2, 1, 'aluminio_indice_aumento', '6');

-- Tabla: cotizador_coeficientes_tipologia (33 registros)
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (1, 1, 'banderola', 'a30', '3.2000', '5.5000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (2, 1, 'banderola', 'herrero', '2.3000', '2.5000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (3, 1, 'banderola', 'modena', '3.5000', '2.5000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (4, 1, 'corrediza', 'a30', '6.5000', '8.2000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (5, 1, 'corrediza', 'herrero', '3.2000', '4.4000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (6, 1, 'corrediza', 'modena', '4.5000', '6.5000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (7, 1, 'guillotina', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (8, 1, 'guillotina', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (9, 1, 'guillotina', 'modena', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (10, 1, 'oscilobatiente', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (11, 1, 'oscilobatiente', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (12, 1, 'oscilobatiente', 'modena', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (13, 1, 'pano_fijo', 'a30', '7.5000', '5.5000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (14, 1, 'pano_fijo', 'herrero', '2.2000', '5.3000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (15, 1, 'pano_fijo', 'modena', '5.2000', '6.3000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (16, 1, 'postigon', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (17, 1, 'postigon', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (18, 1, 'postigon', 'modena', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (19, 1, 'proyectante', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (20, 1, 'proyectante', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (21, 1, 'proyectante', 'modena', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (22, 1, 'puerta_1_hoja', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (23, 1, 'puerta_1_hoja', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (24, 1, 'puerta_1_hoja', 'modena', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (25, 1, 'puerta_2_hojas', 'a30', '7.5000', '8.5000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (26, 1, 'puerta_2_hojas', 'herrero', '5.2000', '6.2000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (27, 1, 'puerta_2_hojas', 'modena', '6.0000', '7.0000', 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (28, 1, 'rebatible_1_hoja', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (29, 1, 'rebatible_1_hoja', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (30, 1, 'rebatible_1_hoja', 'modena', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (31, 1, 'rebatible_2_hojas', 'a30', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (32, 1, 'rebatible_2_hojas', 'herrero', NULL, NULL, 1);
INSERT INTO `cotizador_coeficientes_tipologia` (`id`, `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`) VALUES (33, 1, 'rebatible_2_hojas', 'modena', NULL, NULL, 1);

-- Tabla: cotizador_tarifas (29 registros)
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (1, 1, 'aluminio', 'herrero', 'Línea Herrero', NULL, '21200.00', '3.2000', '4.4000', 'kg', '{\"precio_base\":20000,\"indice_aumento\":6,\"precio_final\":21200}', 1, 1);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (2, 1, 'aluminio', 'modena', 'Línea Módena', NULL, '21200.00', '4.4000', '6.5000', 'kg', '{\"precio_base\":20000,\"indice_aumento\":6,\"precio_final\":21200}', 1, 2);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (3, 1, 'aluminio', 'a30', 'Línea A30', NULL, '21200.00', '6.5000', '8.2000', 'kg', '{\"precio_base\":20000,\"indice_aumento\":6,\"precio_final\":21200}', 1, 3);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (4, 1, 'vidrio', 'float_4', 'Float 4 mm', NULL, '45000.00', NULL, NULL, 'm2', '{\"imagen_tipologia\":\"\",\"usos\":[\"individual\"]}', 1, 10);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (5, 1, 'vidrio', 'float_5', 'Float 5 mm', NULL, '42000.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 11);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (6, 1, 'vidrio', 'laminado_33', 'Laminado 3+3 mm', NULL, '0.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 12);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (7, 1, 'vidrio', 'laminado_44', 'Laminado 4+4 mm', NULL, '75000.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 13);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (8, 1, 'vidrio', 'laminado_55', 'Laminado 5+5 mm', NULL, '0.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 14);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (9, 1, 'vidrio', 'templado_6', 'Templado 6 mm', NULL, '0.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 15);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (10, 1, 'vidrio', 'templado_8', 'Templado 8 mm', NULL, '0.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 16);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (11, 1, 'vidrio', 'templado_10', 'Templado 10 mm', NULL, '0.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 17);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (12, 1, 'vidrio', 'dvh_standard', 'DVH Standard (4/9/4)', NULL, '68000.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 18);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (13, 1, 'espejo', 'espejo_4', 'Espejo 4 mm', NULL, '45000.00', NULL, NULL, 'm2', NULL, 1, 20);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (14, 1, 'espejo', 'espejo_6', 'Espejo 6 mm', NULL, '55000.00', NULL, NULL, 'm2', NULL, 1, 21);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (15, 1, 'espejo', 'espejo_pulido', 'Pulido de bordes', NULL, '4500.00', NULL, NULL, 'ml', NULL, 1, 22);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (16, 1, 'espejo', 'espejo_biselado', 'Biselado', NULL, '6500.00', NULL, NULL, 'ml', NULL, 1, 23);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (17, 1, 'mosquitero', 'perfil_mosquitero', 'Perfil mosquitero perimetral', NULL, '9500.00', NULL, NULL, 'ml', NULL, 1, 30);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (18, 1, 'mosquitero', 'tela_mosquitera', 'Tela mosquitera', NULL, '14000.00', NULL, NULL, 'm2', NULL, 1, 31);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (19, 1, 'mampara', 'mampara_rebatible', 'Mampara Rebatible', NULL, '195000.00', NULL, NULL, 'u', '{\"imagen_tipologia\":\"\"}', 1, 40);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (20, 1, 'mampara', 'mampara_fija', 'Mampara Fija', NULL, '0.00', NULL, NULL, 'u', NULL, 1, 41);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (21, 1, 'mampara', 'mampara_corrediza', 'Mampara Corrediza', NULL, '0.00', NULL, NULL, 'u', NULL, 1, 42);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (22, 1, 'servicio', 'flete', 'Flete / Transporte', NULL, '28000.00', NULL, NULL, 'servicio', NULL, 1, 50);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (23, 1, 'servicio', 'colocacion', 'Colocación en Obra', NULL, '0.00', NULL, NULL, 'servicio', NULL, 1, 51);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (24, 1, 'servicio', 'desmontaje', 'Desmontaje de Aberturas', NULL, '0.00', NULL, NULL, 'servicio', NULL, 1, 52);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (25, 1, 'vidrio', 'laminado_6_6_ac_ustico', 'Laminado 6+6 Acústico', NULL, '89500.00', NULL, NULL, 'm2', '{\"usos\":[\"individual\"]}', 1, 19);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (26, 1, 'mampara', 'mampara_prueba', 'Mampara prueba', NULL, '40000.00', NULL, NULL, 'm2', NULL, 1, 52);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (27, 1, 'vidrio', 'float_4_mm_ventana', 'Float 4 mm', NULL, '30000.00', NULL, NULL, 'm2', '{\"usos\":[\"ventana\"],\"imagen_tipologia\":\"\"}', 1, 29);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (28, 1, 'espejo', 'espejo_marco', 'Marco perimetral', NULL, '5000.00', NULL, NULL, 'ml', NULL, 1, 24);
INSERT INTO `cotizador_tarifas` (`id`, `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) VALUES (29, 1, 'vidrio', 'laminado_3_3_mm', 'Laminado 3+3 mm', NULL, '60000.00', NULL, NULL, 'm2', '{\"usos\":[\"ventana\"]}', 1, 39);

-- Tabla: cotizador_numerador (1 registros)
INSERT INTO `cotizador_numerador` (`id`, `empresa_id`, `ultimo_numero`) VALUES (1, 1, 0);

-- Tabla: presupuestos_numerador (1 registros)
INSERT INTO `presupuestos_numerador` (`id`, `ultimo_numero_manual`, `ultimo_numero`) VALUES (1, 1000, 0);

-- Tabla: ventas_numerador (1 registros)
INSERT INTO `ventas_numerador` (`id`, `ultimo_ticket`) VALUES (1, 0);

-- Tabla: schema_migrations (44 registros)
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (2, '001_create_empresas', 1, '0ba1f96ad8a4482b07b03ff0163adb75e9694aab167b594aad048dbc110f5d59', '2026-10-19 14:22:54');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (5, '002_create_clientes', 1, '10634687999dde14eba193cd38e18c0b96534c23f05e84fbebee02c4acedaa03', '2026-10-19 14:22:54');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (8, '003_create_usuarios', 1, '415212cc9288ef7cf58595dfcd2d4a355232b6899e66c23ad1e0211f169ec5c2', '2026-10-19 14:22:54');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (11, '004_create_categorias', 1, '38a148f9cc2eff611d0bcb247c631a3bf09e6064b632dde47cfac9c6c3022ce0', '2026-10-19 14:22:54');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (14, '005_create_articulos', 1, '20705bb77317763bc87d8c1091c00246eb578d6d70f8c0b4df0dee784d11d828', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (17, '006_create_articulo_precio_historial', 1, '76f1958b0849f5727fd18a59c2e4b8ee3605299ad6e4f753c5c03b1bbf67d1d4', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (20, '007_create_stock_items', 1, '3c4a65be8ea9b572162cc6f6d2ea76073ae33c7b649edca9a246de5346489837', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (23, '008_create_ventas_numerador', 1, '774b3ed73d2fb5335a9be3adc73912c91f02bc09a1f0bf46ab54ea879d289630', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (26, '009_create_ventas', 1, '9586f64590ebe51d1a59cfcf1710474df003a57493014e5b8200cfd5f0ced53b', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (29, '010_create_venta_items', 1, 'fb8af6d793c6c8563a51112cb84649d690e53c95e21a898cad5921fbe78a0637', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (32, '011_create_stock_movimientos', 1, 'a680e097594ebcf27f83cb1798042f7ff7b1ded2b6a4879be4da1cadb3722e71', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (35, '012_create_presupuestos_numerador', 1, 'c3ccfab1a9acfa8023636f9d47891440f0bbbbf9db7dbae887de7bf801cc46e1', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (38, '013_create_presupuestos', 1, 'd9464c6361fff892df5b43dcb79ea5f742de498c37888194f16904f09f32e656', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (41, '014_create_presupuesto_tipologias', 1, '97ce330b746cabbe4909159c5539038bcbbcddb1d9d3b2653fd897942d9b1545', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (44, '015_create_presupuesto_componentes', 1, '393233353e4668459fa3e89adcc3bafe6abacb166610d2c09aa40e35e275c251', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (47, '016_create_presupuesto_cobros', 1, 'a1c06935836511cac776da3649aa559f7882c2146079c9a2655e55384f4f99a6', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (50, '017_create_presupuesto_facturas', 1, '0c48f0bce2d908a2d584647f7ea75990cb0aae352f01516dc40ab67625f989ca', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (53, '018_create_empresa_configuracion', 1, 'c6b0bfd92559c20a4191f10d77e77d9262402c77e881c40c6354dc4bb34ec666', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (56, '019_add_orden_to_venta_items', 1, '4b67d52c8150cbaa2042b95a3a3967a02c220e285903a6b200547725c54e9041', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (59, '020_normalize_condiciones_comerciales', 1, '92e24d09719390c40457aed9fc54163730f7b560823ab503e190c9fbd323848c', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (62, '021_normalize_presupuesto_snapshots', 1, '89394ab1204f392e429d9731836a932ca3ca351485cd1fd3bce23f7a3f70fac2', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (65, '022_remove_visual_config_from_empresas', 1, 'd6009136c931e218895d661c702c015d4c21aaf0d116979afd2b741ba1fd23e0', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (68, '023_create_comprobantes_fiscales', 1, '2cb0b9971bc1b76fa8fa5b75dcb8a2f097f780b73906cbd57d7c39214bd725bd', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (71, '024_drop_legacy_presupuesto_facturas', 1, '58a0b19e913a958b4e415e063e3df5acc82227d30102a3f57fc2669ad8310a60', '2026-10-19 14:22:55');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (74, '025_create_roles_y_permisos', 1, '8b703647d53571bc75fd816eebc7faae8fc73f109b510a1c3100350d6b409fb9', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (77, '026_create_usuario_roles_y_permisos', 1, '441981bf716408847ab60dfa723b3d04406f983b3d5a79153010896a157c3b40', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (80, '027_create_empleados_y_movimientos', 1, 'bddd73a429f7882963ccf78aee36bfb7601015c341e50db0a2b616d425775401', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (83, '028_create_caja_tablas_y_permisos', 1, 'ef979ca483c15f51b7bd0c96bc01c9c8105f6bfbafba3c665b8e13d4f378dce4', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (86, '029_add_empleados_ver_to_ventas', 1, 'e5183cb17cbe39d0f4958b4b609295f15e608615d9d743477b18f1e831296c02', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (89, '030_update_ventas_empleados_permisos', 1, 'ecb94fc381a488a176af8cf44c71ea06b0608713fe1035b022fdec45a44bbe54', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (92, '031_add_direccion_y_observaciones_to_empleados', 1, '4c06897329f963a315d59eb0a352123b7221b73063cc7185be329714421a774a', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (95, '032_add_dimensiones_mm_to_presupuesto_tipologias', 1, '00986471325a8a46c0b779cafc7784b7c2569c786f4a15062bd121319892803e', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (98, '033_add_medio_pago_to_empleado_movimientos', 1, 'a209e7cdcf53aa39f84fa20f93d232cdb265007552dc167825d94b8ac2bdbc3e', '2026-10-19 14:22:56');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (101, '034_allow_duplicate_articulos_codigo', 2, 'fc76c3ef63705fe5821cbc751f3e6700f56fe4394946be6e217f9188dc0c0c8f', '2026-10-20 18:28:33');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (103, '035_add_ultimo_numero_to_presupuestos_numerador', 3, 'd0bdbc9c76a4893811c2cebb2951f56b7614df8c2c9438761a16c5efc4b17369', '2026-11-07 21:53:22');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (104, '036_create_cotizador_tablas_y_permisos', 4, '00d9f4e4679815275611983d51cf948baf7758a8731077f77b67797203b69bc5', '2026-11-11 18:52:22');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (105, '037_create_cotizador_config', 5, 'adf630d37ece23affdfe62c67b13f9e4bd3241475ee5e822d309c9b36e042648', '2026-11-11 20:16:26');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (106, '038_add_iva_fields_to_cotizaciones', 6, 'feb493e415633f1338dc460e51e2d6a6c5c335f5297a85bf95ba4cbd030d23fd', '2026-11-11 21:32:34');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (107, '039_create_cotizador_coeficientes_tipologia', 7, 'e1d2179865440708a86202efad903b6f5b52467d0991d8d1a3e275e96c6ef52d', '2026-11-13 19:12:16');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (108, '040_add_marco_perimetral_to_espejos', 7, '114a067882d224f84f20f8df0ed15298b9f7d21bb6732905104b0e654a856941', '2026-11-13 19:12:16');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (109, '041_etapa2_integracion_comercial', 8, '623790e2b7c0ff1cdf4c8846a23f3c4dabf5fe45b30ed81c950505ed931d42e2', '2026-11-15 23:04:57');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (110, '042_bloque3_cotizador_presupuestos', 9, '962b865389759dacfeb5bc8907f78d7984cc2ab11e6cf6cce0a5913ad0a25cbf', '2026-11-16 09:35:41');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (111, '043_seed_cotizador_empresas_activas', 10, '9baca77e74a2c13ea4ef422385c0bf986901858c9a86b57ccc3b70f938bc6b7c', '2026-11-19 17:00:06');
INSERT INTO `schema_migrations` (`id`, `migration`, `batch`, `checksum`, `executed_at`) VALUES (112, '044_create_presupuestos_adjuntos', 10, '9755029b19e62a0dba07e894bedeabc2a2255bba90b7929f6578eb3e4e607bfe', '2026-11-19 17:00:06');

SET FOREIGN_KEY_CHECKS = 1;
