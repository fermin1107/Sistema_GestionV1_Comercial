<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 009: Creación de la tabla `ventas` (Cabecera Comercial de Ventas TPV).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `ventas` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. IDENTIFICACIÓN Y TIEMPO
            `numero_ticket` BIGINT UNSIGNED NOT NULL,
            `fecha` DATETIME NOT NULL,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            
            -- 2. CLIENTE Y DATOS FISCALES DEL COMPROBANTE
            `cliente_id` BIGINT UNSIGNED NULL,
            `cliente_nombre` VARCHAR(150) NOT NULL DEFAULT 'Consumidor final',
            `cliente_cuit` VARCHAR(20) NULL,
            `cliente_condicion_iva` VARCHAR(50) NOT NULL DEFAULT 'Consumidor Final',
            
            -- 3. AUDITORÍA DE USUARIO
            `usuario_id` BIGINT UNSIGNED NULL,
            `usuario` VARCHAR(50) NOT NULL DEFAULT 'sistema',
            
            -- 4. TOTALES Y DESGLOSE IMPOSITIVO (DECIMAL EXACTO)
            `subtotal` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `descuento_tipo` VARCHAR(20) NOT NULL DEFAULT 'porcentaje',
            `descuento_valor` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `descuento_monto` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `subtotal_neto` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `iva_porcentaje` DECIMAL(5, 2) NOT NULL DEFAULT 21.00,
            `iva_monto` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `total` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            
            -- 5. CONDICIONES COMERCIALES Y ESTADOS
            `forma_pago` VARCHAR(30) NOT NULL DEFAULT 'efectivo',
            `estado_pago` VARCHAR(20) NOT NULL DEFAULT 'pagado',
            `estado` VARCHAR(20) NOT NULL DEFAULT 'confirmada',
            `observaciones` TEXT NULL,
            
            -- 6. AUDITORÍA DE ANULACIÓN
            `anulada_el` DATETIME NULL,
            `anulada_por` VARCHAR(100) NULL,
            `motivo_anulacion` VARCHAR(255) NULL,
            
            -- 7. SNAPSHOTS DOCUMENTALES HISTÓRICOS
            `cliente_snapshot_json` JSON NULL,
            `empresa_snapshot_json` JSON NULL,
            
            -- 8. AUDITORÍA SQL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_ventas_numero_ticket` (`numero_ticket`),
            UNIQUE KEY `uq_ventas_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_ventas_empresa` (`empresa_id`),
            KEY `idx_ventas_cliente` (`cliente_id`),
            KEY `idx_ventas_usuario` (`usuario_id`),
            KEY `idx_ventas_fecha` (`fecha`),
            KEY `idx_ventas_estado` (`estado`),
            KEY `idx_ventas_forma_pago` (`forma_pago`),
            KEY `idx_ventas_estado_pago` (`estado_pago`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_ventas_empresa` FOREIGN KEY (`empresa_id`)
                REFERENCES `empresas` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            CONSTRAINT `fk_ventas_cliente` FOREIGN KEY (`cliente_id`)
                REFERENCES `clientes` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            CONSTRAINT `fk_ventas_usuario` FOREIGN KEY (`usuario_id`)
                REFERENCES `usuarios` (`id`)
                ON UPDATE CASCADE
                ON DELETE SET NULL,
                
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_ventas_subtotal` CHECK (`subtotal` >= 0.00),
            CONSTRAINT `chk_ventas_descuento_tipo` CHECK (`descuento_tipo` IN ('porcentaje', 'monto')),
            CONSTRAINT `chk_ventas_descuento_valor` CHECK (`descuento_valor` >= 0.00),
            CONSTRAINT `chk_ventas_descuento_monto` CHECK (`descuento_monto` >= 0.00),
            CONSTRAINT `chk_ventas_subtotal_neto` CHECK (`subtotal_neto` >= 0.00),
            CONSTRAINT `chk_ventas_iva_porcentaje` CHECK (`iva_porcentaje` >= 0.00),
            CONSTRAINT `chk_ventas_iva_monto` CHECK (`iva_monto` >= 0.00),
            CONSTRAINT `chk_ventas_total` CHECK (`total` >= 0.00),
            CONSTRAINT `chk_ventas_forma_pago` CHECK (`forma_pago` IN (
                'efectivo', 'transferencia', 'debito', 'credito', 'mercadopago', 'otro'
            )),
            CONSTRAINT `chk_ventas_estado_pago` CHECK (`estado_pago` IN ('pagado', 'pendiente')),
            CONSTRAINT `chk_ventas_estado` CHECK (`estado` IN ('borrador', 'confirmada', 'anulada')),
            CONSTRAINT `chk_ventas_condicion_iva` CHECK (`cliente_condicion_iva` IN (
                'Consumidor Final', 'Responsable Inscripto', 'Monotributo', 'Exento', 'No Responsable'
            )),
            CONSTRAINT `chk_ventas_cliente_snapshot` CHECK (`cliente_snapshot_json` IS NULL OR JSON_VALID(`cliente_snapshot_json`)),
            CONSTRAINT `chk_ventas_empresa_snapshot` CHECK (`empresa_snapshot_json` IS NULL OR JSON_VALID(`empresa_snapshot_json`)),
            CONSTRAINT `chk_ventas_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `ventas`");
    }
};
