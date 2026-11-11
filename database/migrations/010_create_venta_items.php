<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 010: Creación de la tabla `venta_items` (Renglones de Venta Inmutables).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `venta_items` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- 1. RELACIONES
            `venta_id` BIGINT UNSIGNED NOT NULL,
            `articulo_id` BIGINT UNSIGNED NULL,
            
            -- 2. DESCRIPCIÓN Y SNAPSHOT DEL RENGLÓN
            `codigo` VARCHAR(50) NOT NULL DEFAULT 'MANUAL',
            `descripcion` VARCHAR(255) NOT NULL,
            `cantidad` DECIMAL(14, 4) NOT NULL,
            `unidad` VARCHAR(20) NOT NULL DEFAULT 'u',
            `precio_unitario` DECIMAL(14, 4) NOT NULL,
            `subtotal` DECIMAL(14, 2) NOT NULL,
            
            -- 3. CONTROL DE ÍTEM MANUAL
            `es_manual` TINYINT(1) NOT NULL DEFAULT 0,
            
            -- 4. AUDITORÍA SQL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            KEY `idx_venta_items_venta` (`venta_id`),
            KEY `idx_venta_items_articulo` (`articulo_id`),
            KEY `idx_venta_items_codigo` (`codigo`),
            
            -- INTEGRIDAD REFERENCIAL (ON DELETE RESTRICT PARA PRESERVAR HISTÓRICOS)
            CONSTRAINT `fk_venta_items_venta` FOREIGN KEY (`venta_id`)
                REFERENCES `ventas` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            CONSTRAINT `fk_venta_items_articulo` FOREIGN KEY (`articulo_id`)
                REFERENCES `articulos` (`id`)
                ON UPDATE RESTRICT
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_vi_cantidad` CHECK (`cantidad` > 0.0000),
            CONSTRAINT `chk_vi_precio_unitario` CHECK (`precio_unitario` >= 0.0000),
            CONSTRAINT `chk_vi_subtotal` CHECK (`subtotal` >= 0.00),
            CONSTRAINT `chk_vi_es_manual` CHECK (`es_manual` IN (0, 1)),
            CONSTRAINT `chk_vi_manual_articulo` CHECK (
                (`es_manual` = 1 AND `articulo_id` IS NULL) OR
                (`es_manual` = 0 AND `articulo_id` IS NOT NULL)
            ),
            CONSTRAINT `chk_vi_unidad` CHECK (`unidad` IN (
                'u', 'unidad', 'barra', 'm', 'metro', 'm2', 'kg', 'tubo', 'caja', 'paquete', 'rollo', 'plancha'
            ))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `venta_items`");
    }
};
