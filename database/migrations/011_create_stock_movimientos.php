<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 011: Creación de la tabla `stock_movimientos` (Kardex Histórico y Auditoría de Inventario).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `stock_movimientos` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. AFECTACIÓN DE STOCK
            `stock_item_id` BIGINT UNSIGNED NOT NULL,
            `tipo` VARCHAR(30) NOT NULL,
            `cantidad` DECIMAL(14, 4) NOT NULL,
            `stock_anterior` DECIMAL(14, 4) NOT NULL,
            `stock_resultante` DECIMAL(14, 4) NOT NULL,
            
            -- 2. MOTIVO Y OBSERVACIONES
            `motivo` VARCHAR(255) NOT NULL,
            `observacion` VARCHAR(255) NULL,
            
            -- 3. REFERENCIA ASOCIADA
            `referencia_tipo` VARCHAR(50) NULL,
            `referencia_id` VARCHAR(50) NULL,
            `referencia_texto` VARCHAR(255) NULL,
            `venta_id` BIGINT UNSIGNED NULL,
            `compra_id` VARCHAR(100) NULL,
            
            -- 4. CONTEXTO OPERATIVO
            `usuario_id` BIGINT UNSIGNED NULL,
            `usuario` VARCHAR(50) NOT NULL DEFAULT 'sistema',
            `empleado` VARCHAR(100) NULL,
            `obra` VARCHAR(100) NULL,
            `cliente` VARCHAR(150) NULL,
            `fecha` DATETIME NOT NULL,
            
            -- 5. AUDITORÍA SQL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_stock_movimientos_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_sm_stock_item` (`stock_item_id`),
            KEY `idx_sm_tipo` (`tipo`),
            KEY `idx_sm_fecha` (`fecha`),
            KEY `idx_sm_venta` (`venta_id`),
            KEY `idx_sm_compra` (`compra_id`),
            KEY `idx_sm_usuario` (`usuario_id`),
            KEY `idx_sm_referencia` (`referencia_tipo`, `referencia_id`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_sm_stock_item` FOREIGN KEY (`stock_item_id`)
                REFERENCES `stock_items` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            CONSTRAINT `fk_sm_venta` FOREIGN KEY (`venta_id`)
                REFERENCES `ventas` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            CONSTRAINT `fk_sm_usuario` FOREIGN KEY (`usuario_id`)
                REFERENCES `usuarios` (`id`)
                ON UPDATE CASCADE
                ON DELETE SET NULL,
                
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_sm_tipo` CHECK (`tipo` IN (
                'INGRESO', 'INGRESO_MANUAL', 'EGRESO',
                'COMPRA', 'VENTA',
                'ENTREGA_INTERNA', 'DEVOLUCION_INTERNA',
                'AJUSTE_POSITIVO', 'AJUSTE_NEGATIVO',
                'APERTURA', 'STOCK_INICIAL'
            )),
            CONSTRAINT `chk_sm_cantidad` CHECK (`cantidad` > 0.0000),
            CONSTRAINT `chk_sm_stock_anterior` CHECK (`stock_anterior` >= 0.0000),
            CONSTRAINT `chk_sm_stock_resultante` CHECK (`stock_resultante` >= 0.0000),
            CONSTRAINT `chk_sm_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `stock_movimientos`");
    }
};
