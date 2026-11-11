<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 005: Creación de la tabla `articulos` (Maestro Único de Artículos, Insumos y Servicios).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `articulos` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. IDENTIFICACIÓN Y CLASIFICACIÓN
            `codigo` VARCHAR(50) NOT NULL,
            `nombre` VARCHAR(150) NULL,
            `descripcion` VARCHAR(255) NOT NULL,
            `tipo_articulo` VARCHAR(30) NOT NULL DEFAULT 'material_insumo',
            `categoria_id` BIGINT UNSIGNED NULL,
            `proveedor` VARCHAR(150) NULL,
            `linea` VARCHAR(100) NULL,
            `sku` VARCHAR(50) NULL,
            `codigo_barras` VARCHAR(50) NULL,
            
            -- 2. TARIFAS Y COSTOS (DECIMAL EXACTO)
            `precio_publico` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `precio_empresa` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `costo` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            
            -- 3. UNIDADES Y ESPECIFICACIONES TÉCNICAS
            `unidad` VARCHAR(20) NOT NULL DEFAULT 'u',
            `largo` DECIMAL(10, 3) NULL,
            `ancho` DECIMAL(10, 3) NULL,
            `peso` DECIMAL(10, 3) NULL,
            `detalle_tecnico` TEXT NULL,
            
            -- 4. FLAGS OPERATIVOS Y MULTIMEDIA
            `vendible` TINYINT(1) NOT NULL DEFAULT 1,
            `controla_stock` TINYINT(1) NOT NULL DEFAULT 1,
            `imagen_principal` VARCHAR(255) NULL,
            
            -- 5. AUDITORÍA Y CONTROL
            `actualizado_por` VARCHAR(50) NOT NULL DEFAULT 'sistema',
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_articulos_codigo` (`codigo`),
            UNIQUE KEY `uq_articulos_legacy` (`legacy_source`, `legacy_id`),
            UNIQUE KEY `uq_articulos_sku` (`sku`),
            UNIQUE KEY `uq_articulos_codigo_barras` (`codigo_barras`),
            KEY `idx_articulos_categoria` (`categoria_id`),
            KEY `idx_articulos_tipo` (`tipo_articulo`),
            KEY `idx_articulos_proveedor` (`proveedor`),
            KEY `idx_articulos_activo` (`activo`),
            KEY `idx_articulos_vendible` (`vendible`),
            KEY `idx_articulos_descripcion` (`descripcion`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_articulos_categoria` FOREIGN KEY (`categoria_id`)
                REFERENCES `categorias` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_articulos_tipo` CHECK (`tipo_articulo` IN ('material_insumo', 'producto_terminado', 'servicio')),
            CONSTRAINT `chk_articulos_precio_publico` CHECK (`precio_publico` >= 0.00),
            CONSTRAINT `chk_articulos_precio_empresa` CHECK (`precio_empresa` >= 0.00),
            CONSTRAINT `chk_articulos_costo` CHECK (`costo` >= 0.00),
            CONSTRAINT `chk_articulos_codigo_no_vacio` CHECK (CHAR_LENGTH(TRIM(`codigo`)) > 0),
            CONSTRAINT `chk_articulos_descripcion_no_vacio` CHECK (CHAR_LENGTH(TRIM(`descripcion`)) > 0),
            CONSTRAINT `chk_articulos_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `articulos`");
    }
};
