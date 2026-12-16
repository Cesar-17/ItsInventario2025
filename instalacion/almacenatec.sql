-- AlmacenaTec — base de datos para instalar en el servidor (2026-12-16)
-- Contiene: estructura de todas las tablas + catálogos (departamentos, unidades, categorías, apariencia).
-- NO contiene usuarios, productos ni movimientos. El primer administrador se crea con instalacion/crear_admin.php
-- Importar dentro de una base vacía (ver LEEME_SERVIDOR.md).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── Estructura ──────────────────────────────────────────────

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `activos_fijos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activos_fijos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `tipo` enum('entrada','salida') NOT NULL DEFAULT 'entrada',
  `num_oficina` varchar(100) NOT NULL,
  `fecha` date NOT NULL,
  `jefe_departamento` varchar(150) NOT NULL,
  `descripcion_bien` text NOT NULL,
  `num_simenu` varchar(100) DEFAULT NULL,
  `sep` varchar(100) DEFAULT NULL,
  `etiqueta` varchar(100) DEFAULT NULL,
  `departamento_recibe` varchar(150) NOT NULL,
  `marca` varchar(100) NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `serie` varchar(100) NOT NULL,
  `disponible` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `memoria_ram` varchar(100) DEFAULT NULL,
  `sistema_operativo` varchar(100) DEFAULT NULL,
  `tipo_disco` varchar(50) DEFAULT NULL,
  `capacidad_disco` varchar(50) DEFAULT NULL,
  `anio_asignacion` int(11) DEFAULT NULL,
  `antiguedad` int(11) DEFAULT NULL,
  `aire_tipo` varchar(100) DEFAULT NULL,
  `aire_capacidad` varchar(50) DEFAULT NULL,
  `aire_ubicacion` varchar(150) DEFAULT NULL,
  `aire_tecnologia` varchar(100) DEFAULT NULL,
  `aire_ciclo` varchar(100) DEFAULT NULL,
  `aire_funciona` tinyint(1) DEFAULT 1,
  `tipo_equipo` enum('pc','laptop','aire','otro') DEFAULT 'otro',
  `area_pertenece` varchar(150) DEFAULT NULL,
  `resguardante` varchar(150) DEFAULT NULL,
  `num_inventario_base` varchar(50) DEFAULT NULL,
  `num_inventario_consecutivo` int(11) DEFAULT NULL,
  `num_inventario_anio` varchar(4) DEFAULT NULL,
  `num_inventario_completo` varchar(100) DEFAULT NULL,
  `usuario_etiqueta` varchar(150) DEFAULT NULL,
  `area_etiqueta` varchar(200) DEFAULT NULL,
  `licitacion` varchar(100) DEFAULT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `cantidad_unidades` int(11) DEFAULT 1,
  `etiquetas_generadas` tinyint(1) DEFAULT 0,
  `aire_anio_asignacion` int(11) DEFAULT NULL,
  `aire_antiguedad` int(11) DEFAULT NULL,
  `tipo_compra` enum('regular','partida_5000','licitacion') DEFAULT 'regular',
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `area_solicitante`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `area_solicitante` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) NOT NULL,
  `orden_compra_id` int(11) NOT NULL,
  `factura_id` int(11) NOT NULL,
  `no_orden_compra` varchar(50) NOT NULL,
  `no_factura` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `entregado` tinyint(1) DEFAULT 0,
  `fecha_entrega` date DEFAULT NULL,
  `pagado` tinyint(1) DEFAULT 0,
  `fecha_pago` date DEFAULT NULL,
  `area_solicitante` varchar(150) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_compra` (`compra_id`),
  CONSTRAINT `1` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `categorias_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorias_inventario` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `tipo` enum('activo','consumible','herramienta') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `compras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `compras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_compra_id` int(11) NOT NULL,
  `factura_id` int(11) DEFAULT NULL,
  `entregado` tinyint(1) DEFAULT 0,
  `fecha_entrega` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_orden_factura` (`orden_compra_id`,`factura_id`),
  KEY `factura_id` (`factura_id`),
  CONSTRAINT `1` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`factura_id`) REFERENCES `facturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `configuracion_apariencia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `configuracion_apariencia` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datos` longtext NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nombre` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `departamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `area` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `detalles_factura`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalles_factura` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_id` int(11) NOT NULL,
  `articulo_codigo` varchar(50) DEFAULT NULL,
  `nombre_caracteristicas` text NOT NULL,
  `unidad_medida` varchar(50) NOT NULL,
  `unidades` int(11) NOT NULL,
  `precio` decimal(15,2) NOT NULL,
  `descuento` decimal(15,2) DEFAULT 0.00,
  `importe` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `factura_id` (`factura_id`),
  CONSTRAINT `1` FOREIGN KEY (`factura_id`) REFERENCES `facturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `detalles_orden_compra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalles_orden_compra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_compra_id` int(11) NOT NULL,
  `articulo_codigo` varchar(50) DEFAULT NULL,
  `nombre_caracteristicas` text NOT NULL,
  `unidad_medida` varchar(50) NOT NULL,
  `unidades` int(11) NOT NULL,
  `precio` decimal(15,2) NOT NULL,
  `descuento` decimal(15,2) DEFAULT 0.00,
  `importe` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_compra_id` (`orden_compra_id`),
  CONSTRAINT `1` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `detalles_salida`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalles_salida` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `salida_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `cantidad` decimal(12,4) NOT NULL,
  `unidad_medida_id` int(11) NOT NULL,
  `precio_unitario` decimal(15,4) NOT NULL,
  `importe` decimal(15,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `unidad_medida_id` (`unidad_medida_id`),
  KEY `idx_salida` (`salida_id`),
  CONSTRAINT `detalles_salida_ibfk_1` FOREIGN KEY (`salida_id`) REFERENCES `salidas_inventario` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detalles_salida_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `detalles_salida_ibfk_3` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `detalles_vale_herramienta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalles_vale_herramienta` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vale_herramienta_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `cantidad` decimal(12,4) NOT NULL,
  `unidad_medida_id` int(11) NOT NULL,
  `precio_unitario` decimal(15,4) DEFAULT 0.0000,
  `importe` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `vale_herramienta_id` (`vale_herramienta_id`),
  KEY `producto_id` (`producto_id`),
  KEY `unidad_medida_id` (`unidad_medida_id`),
  CONSTRAINT `1` FOREIGN KEY (`vale_herramienta_id`) REFERENCES `vales_herramienta` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `3` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `detalles_vale_material`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalles_vale_material` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vale_material_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `cantidad` decimal(12,4) NOT NULL,
  `unidad_medida_id` int(11) NOT NULL,
  `precio_unitario` decimal(15,4) DEFAULT 0.0000,
  `importe` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `vale_material_id` (`vale_material_id`),
  KEY `producto_id` (`producto_id`),
  KEY `unidad_medida_id` (`unidad_medida_id`),
  CONSTRAINT `1` FOREIGN KEY (`vale_material_id`) REFERENCES `vales_material` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `3` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etiquetas_activos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `etiquetas_activos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activo_id` int(11) NOT NULL,
  `num_inventario_completo` varchar(100) NOT NULL,
  `num_inventario_base` varchar(50) NOT NULL,
  `consecutivo` int(11) NOT NULL,
  `anio` varchar(4) NOT NULL,
  `usuario_etiqueta` varchar(150) DEFAULT NULL,
  `area_etiqueta` varchar(200) DEFAULT NULL,
  `licitacion` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activo_id` (`activo_id`),
  CONSTRAINT `1` FOREIGN KEY (`activo_id`) REFERENCES `activos_fijos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `facturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facturas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_compra_id` int(11) NOT NULL,
  `numero_factura` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `cliente_nombre` varchar(200) NOT NULL,
  `cliente_direccion` text NOT NULL,
  `cliente_rfc` varchar(50) NOT NULL,
  `condiciones` text DEFAULT NULL,
  `vendedor` varchar(150) DEFAULT NULL,
  `via_embarque` varchar(100) DEFAULT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `iva` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tipo_compra` enum('normal','partida_5000','licitacion') DEFAULT 'normal',
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_factura` (`numero_factura`),
  KEY `orden_compra_id` (`orden_compra_id`),
  CONSTRAINT `1` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `finanzas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `finanzas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) NOT NULL,
  `pagado` tinyint(1) DEFAULT 0,
  `fecha_pago` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_compra` (`compra_id`),
  CONSTRAINT `1` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jefes_departamento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jefes_departamento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `departamento_id` int(11) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_jefe_activo` (`departamento_id`,`activo`),
  CONSTRAINT `jefes_departamento_ibfk_1` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `movimientos_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `movimientos_inventario` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `tipo_movimiento` enum('entrada','salida','ajuste') NOT NULL,
  `cantidad` decimal(12,4) NOT NULL,
  `costo` decimal(15,4) NOT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `tipo_referencia` enum('orden_compra','salida','ajuste') NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_producto_fecha` (`producto_id`,`created_at`),
  CONSTRAINT `movimientos_inventario_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ordenes_compra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ordenes_compra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `proveedor` varchar(200) NOT NULL,
  `no_orden_compra` varchar(50) NOT NULL,
  `no_requisicion` varchar(50) NOT NULL,
  `area_solicitante` varchar(150) NOT NULL,
  `descripcion_general` text DEFAULT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `iva` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) DEFAULT 0.00,
  `condiciones` text DEFAULT NULL,
  `vendedor` varchar(150) DEFAULT NULL,
  `via_embarque` varchar(100) DEFAULT NULL,
  `estatus` enum('pendiente','autorizada','entregada','cancelada') DEFAULT 'pendiente',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `tipo_compra` enum('normal','partida_5000','licitacion') DEFAULT 'normal',
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`),
  UNIQUE KEY `no_orden_compra` (`no_orden_compra`),
  KEY `no_requisicion` (`no_requisicion`),
  CONSTRAINT `1` FOREIGN KEY (`no_requisicion`) REFERENCES `requisiciones` (`folio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `producto_piezas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `producto_piezas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `codigo_barras` varchar(60) NOT NULL,
  `estatus` enum('disponible','salida','prestada','baja') NOT NULL DEFAULT 'disponible',
  `vale_tipo` enum('material','herramienta') DEFAULT NULL,
  `vale_id` int(11) DEFAULT NULL,
  `motivo_baja` varchar(255) DEFAULT NULL,
  `fecha_movimiento` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pieza_codigo` (`codigo_barras`),
  KEY `idx_pieza_producto_estatus` (`producto_id`,`estatus`),
  KEY `idx_pieza_vale` (`vale_tipo`,`vale_id`),
  CONSTRAINT `fk_pieza_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_barras` varchar(50) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `categoria_id` int(11) NOT NULL,
  `unidad_medida_id` int(11) NOT NULL,
  `stock_minimo` int(11) DEFAULT 0,
  `stock_actual` int(11) DEFAULT 0,
  `costo_promedio` decimal(15,4) DEFAULT 0.0000,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_barras` (`codigo_barras`),
  KEY `unidad_medida_id` (`unidad_medida_id`),
  KEY `idx_codigo_barras` (`codigo_barras`),
  KEY `idx_categoria` (`categoria_id`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_inventario` (`id`),
  CONSTRAINT `productos_ibfk_2` FOREIGN KEY (`unidad_medida_id`) REFERENCES `unidades_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `requisiciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `requisiciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `jefe_solicitante` varchar(150) NOT NULL,
  `area_solicitante` varchar(150) NOT NULL,
  `programa_operativo_anual` tinyint(1) DEFAULT 0 COMMENT '1=Completado, 0=No completado',
  `clave_presupuestal` varchar(50) NOT NULL,
  `partida` varchar(20) NOT NULL,
  `cantidad` decimal(12,2) NOT NULL,
  `unidad` varchar(50) NOT NULL,
  `descripcion` text NOT NULL,
  `costo_estimado_total` decimal(15,2) NOT NULL,
  `estatus` enum('pendiente','aprobada','rechazada','orden_generada') DEFAULT 'pendiente',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `tipo_compra` enum('normal','partida_5000','licitacion') DEFAULT 'normal',
  `fecha_solicitud` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salidas_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salidas_inventario` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(100) NOT NULL,
  `fecha` date NOT NULL,
  `proveedor` varchar(200) DEFAULT NULL,
  `factura` varchar(100) DEFAULT NULL,
  `proyecto` varchar(150) DEFAULT NULL,
  `departamento_id` int(11) NOT NULL,
  `jefe_id` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tipo_compra` varchar(50) DEFAULT 'normal',
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`),
  KEY `departamento_id` (`departamento_id`),
  KEY `jefe_id` (`jefe_id`),
  KEY `idx_fecha` (`fecha`),
  CONSTRAINT `salidas_inventario_ibfk_1` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`),
  CONSTRAINT `salidas_inventario_ibfk_2` FOREIGN KEY (`jefe_id`) REFERENCES `jefes_departamento` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transferencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transferencias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activo_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `area_origen` varchar(150) NOT NULL,
  `area_destino` varchar(150) NOT NULL,
  `resguardante_origen` varchar(150) NOT NULL,
  `resguardante_destino` varchar(150) NOT NULL,
  `motivo` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activo_id` (`activo_id`),
  CONSTRAINT `1` FOREIGN KEY (`activo_id`) REFERENCES `activos_fijos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unidades_medida`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unidades_medida` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `abreviatura` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `rol` varchar(50) NOT NULL DEFAULT 'usuario',
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `departamento` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `vales_herramienta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vales_herramienta` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `solicita` varchar(150) NOT NULL COMMENT 'Nombre de quien solicita',
  `descripcion` text NOT NULL COMMENT 'Descripción de los bienes',
  `autoriza` varchar(150) NOT NULL COMMENT 'Nombre de quien autoriza',
  `estatus` enum('pendiente','autorizado','entregado','devuelto','cancelado') DEFAULT 'pendiente',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `fecha_devolucion` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `vales_material`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vales_material` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `solicita` varchar(150) NOT NULL,
  `descripcion` text NOT NULL,
  `area_uso` varchar(150) NOT NULL,
  `autoriza` varchar(150) NOT NULL,
  `estatus` enum('pendiente','autorizado','entregado','cancelado') DEFAULT 'pendiente',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ── Catálogos ───────────────────────────────────────────────

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `departamentos` DISABLE KEYS */;
INSERT INTO `departamentos` (`id`, `nombre`, `area`, `activo`, `created_at`) VALUES (1,'Compras','Administraci??n',1,'2026-03-19 03:11:05'),(2,'Almac??n','Operaciones',1,'2026-03-19 03:11:05'),(3,'Recursos Humanos','Administraci??n',1,'2026-03-19 03:11:05'),(4,'TI','Sistemas',1,'2026-03-19 03:11:05');
/*!40000 ALTER TABLE `departamentos` ENABLE KEYS */;

/*!40000 ALTER TABLE `unidades_medida` DISABLE KEYS */;
INSERT INTO `unidades_medida` (`id`, `nombre`, `abreviatura`, `created_at`) VALUES (1,'Pieza','pz','2026-03-19 03:11:05'),(2,'Caja','caja','2026-03-19 03:11:05'),(3,'Lote','lote','2026-03-19 03:11:05'),(4,'Metro','m','2026-03-19 03:11:05');
/*!40000 ALTER TABLE `unidades_medida` ENABLE KEYS */;

/*!40000 ALTER TABLE `categorias_inventario` DISABLE KEYS */;
INSERT INTO `categorias_inventario` (`id`, `nombre`, `tipo`, `descripcion`, `created_at`) VALUES (5001,'Equipo de Cómputo','activo',NULL,'2026-11-20 06:36:54'),(5002,'Mobiliario','activo',NULL,'2026-11-20 06:36:54'),(5003,'Herramienta','herramienta',NULL,'2026-11-20 06:36:54');
/*!40000 ALTER TABLE `categorias_inventario` ENABLE KEYS */;

/*!40000 ALTER TABLE `configuracion_apariencia` DISABLE KEYS */;
INSERT INTO `configuracion_apariencia` (`id`, `datos`, `descripcion`, `usuario_id`, `usuario_nombre`, `created_at`) VALUES (3,'{\"colores\":{\"primario\":\"#191000\",\"primario_oscuro\":\"#12274A\",\"dorado\":\"#A57F2C\",\"dorado_claro\":\"#E6D194\",\"acento\":\"#9B2247\",\"fondo\":\"#F4F6F9\",\"texto\":\"#161A1D\"},\"fuentes\":{\"texto\":\"Work Sans\",\"titulos\":\"Poppins\"},\"columnas\":{}}','Cambio de apariencia',1,'Administrador','2026-12-15 21:29:11'),(4,'{\"colores\":{\"primario\":\"#1B396A\",\"primario_oscuro\":\"#12274A\",\"dorado\":\"#A57F2C\",\"dorado_claro\":\"#E6D194\",\"acento\":\"#9B2247\",\"fondo\":\"#F4F6F9\",\"texto\":\"#161A1D\"},\"fuentes\":{\"texto\":\"Inter\",\"titulos\":\"Poppins\"},\"columnas\":{}}','Restaurar apariencia original',1,'Administrador','2026-12-15 21:29:20');
/*!40000 ALTER TABLE `configuracion_apariencia` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


SET FOREIGN_KEY_CHECKS = 1;
