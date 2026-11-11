<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 014: Creación de la tabla `presupuesto_tipologias` (Ítems y Aberturas del Presupuesto).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `presupuesto_tipologias` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `presupuesto_id` BIGINT UNSIGNED NOT NULL,
            `orden` INT UNSIGNED NOT NULL,
            
            -- IDENTIFICACIÓN DEL ÍTEM
            `codigo` VARCHAR(50) NULL,
            `categoria_item` VARCHAR(30) NOT NULL DEFAULT 'abertura',
            `tipo_abertura` VARCHAR(100) NULL,
            `descripcion_original` TEXT NOT NULL,
            
            -- ESPECIFICACIONES TÉCNICAS Y DIMENSIONES (NORMALIZADO EN METROS)
            `cantidad` INT UNSIGNED NOT NULL DEFAULT 1,
            `cantidad_hojas` INT UNSIGNED NULL,
            `ancho_original` VARCHAR(50) NULL,
            `alto_original` VARCHAR(50) NULL,
            `ancho_normalizado_m` DECIMAL(8, 4) NULL,
            `alto_normalizado_m` DECIMAL(8, 4) NULL,
            `medidas_normalizadas` TINYINT(1) NOT NULL DEFAULT 0,
            `linea` VARCHAR(100) NULL,
            `color` VARCHAR(100) NULL,
            `vidrio` VARCHAR(150) NULL,
            `espesor` VARCHAR(50) NULL,
            `terminacion` VARCHAR(100) NULL,
            `observaciones` TEXT NULL,
            
            -- PRECIOS ECONÓMICOS
            `precio_unitario_base` DECIMAL(14, 2) NULL,
            `precio_unitario` DECIMAL(14, 2) NULL,
            `precio_total` DECIMAL(14, 2) NULL,
            
            -- CROQUIS Y METADATOS
            `imagen_path` VARCHAR(255) NULL,
            `campos_custom_json` LONGTEXT NULL,
            
            -- ESTADO Y AUDITORÍA
            `eliminado` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_tipologias_presupuesto_orden` (`presupuesto_id`, `orden`),
            KEY `idx_tipologias_presupuesto` (`presupuesto_id`),
            KEY `idx_tipologias_categoria` (`categoria_item`),
            KEY `idx_tipologias_eliminado` (`eliminado`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_tipologias_presupuesto` FOREIGN KEY (`presupuesto_id`)
                REFERENCES `presupuestos` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD (CHECKS)
            CONSTRAINT `chk_tipologias_categoria` CHECK (`categoria_item` IN ('abertura', 'vidrio', 'espejo', 'mosquitero', 'premarco', 'accesorio', 'servicio', 'otro')),
            CONSTRAINT `chk_tipologias_cantidad` CHECK (`cantidad` > 0),
            CONSTRAINT `chk_tipologias_hojas` CHECK (`cantidad_hojas` IS NULL OR `cantidad_hojas` > 0),
            CONSTRAINT `chk_tipologias_ancho_m` CHECK (`ancho_normalizado_m` IS NULL OR `ancho_normalizado_m` > 0.0000),
            CONSTRAINT `chk_tipologias_alto_m` CHECK (`alto_normalizado_m` IS NULL OR `alto_normalizado_m` > 0.0000),
            CONSTRAINT `chk_tipologias_medidas_norm_bool` CHECK (`medidas_normalizadas` IN (0, 1)),
            CONSTRAINT `chk_tipologias_pu_base` CHECK (`precio_unitario_base` IS NULL OR `precio_unitario_base` >= 0.00),
            CONSTRAINT `chk_tipologias_pu` CHECK (`precio_unitario` IS NULL OR `precio_unitario` >= 0.00),
            CONSTRAINT `chk_tipologias_pt` CHECK (`precio_total` IS NULL OR `precio_total` >= 0.00),
            CONSTRAINT `chk_tipologias_eliminado_bool` CHECK (`eliminado` IN (0, 1)),
            CONSTRAINT `chk_tipologias_custom_json` CHECK (`campos_custom_json` IS NULL OR JSON_VALID(`campos_custom_json`))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuesto_tipologias`");
    }
};
