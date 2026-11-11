<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 007: Creación de la tabla `stock_items` (Existencias y Control de Stock Físico).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `stock_items` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. ARTÍCULO Y UNIDAD
            `articulo_id` BIGINT UNSIGNED NOT NULL,
            `unidad_stock` VARCHAR(20) NOT NULL DEFAULT 'u',
            
            -- 2. EXISTENCIAS (DECIMAL EXACTO)
            `stock_actual` DECIMAL(14, 4) NOT NULL DEFAULT 0.0000,
            `stock_reservado` DECIMAL(14, 4) NOT NULL DEFAULT 0.0000,
            `stock_minimo` DECIMAL(14, 4) NOT NULL DEFAULT 0.0000,
            
            -- 3. UBICACIÓN Y ESTADO OPERATIVO
            `ubicacion` VARCHAR(100) NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            
            -- 4. AUDITORÍA SQL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_stock_items_articulo` (`articulo_id`),
            UNIQUE KEY `uq_stock_items_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_stock_items_activo` (`activo`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_stock_items_articulo` FOREIGN KEY (`articulo_id`)
                REFERENCES `articulos` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_si_stock_actual` CHECK (`stock_actual` >= 0.0000),
            CONSTRAINT `chk_si_stock_reservado` CHECK (`stock_reservado` >= 0.0000),
            CONSTRAINT `chk_si_stock_minimo` CHECK (`stock_minimo` >= 0.0000),
            CONSTRAINT `chk_si_unidad` CHECK (`unidad_stock` IN (
                'u', 'unidad', 'barra', 'm', 'metro', 'm2', 'kg', 'tubo', 'caja', 'paquete', 'rollo', 'plancha'
            )),
            CONSTRAINT `chk_si_activo` CHECK (`activo` IN (0, 1)),
            CONSTRAINT `chk_stock_items_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `stock_items`");
    }
};
