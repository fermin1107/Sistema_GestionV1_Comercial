<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 013: Creación de la tabla `presupuestos` (Cabecera Comercial y Cotizaciones).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `presupuestos` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- IDENTIFICACIÓN Y RELACIONES PRINCIPALES
            `numero` VARCHAR(50) NOT NULL,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            `cliente_id` BIGINT UNSIGNED NULL,
            `origen` VARCHAR(30) NOT NULL DEFAULT 'winproject',
            `estado` VARCHAR(30) NOT NULL DEFAULT 'borrador',
            
            -- FECHAS COMERCIALES Y VIGENCIA
            `fecha_original` VARCHAR(50) NULL,
            `fecha_presupuesto` DATE NULL,
            `fecha_alta` DATETIME NULL,
            
            -- ARCHIVOS Y GESTIÓN FÍSICA INMUTABLE
            `archivo_excel_path` VARCHAR(255) NULL,
            `import_token` VARCHAR(64) NULL,
            
            -- TOTALES FINANCIEROS Y FISCALES (CONVENCIÓN ARS / ALÍCUOTA DECIMAL)
            `subtotal` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `subtotal_original` DECIMAL(14, 2) NULL,
            `iva_condicion` VARCHAR(50) NOT NULL DEFAULT 'Consumidor final',
            `alicuota_iva` DECIMAL(5, 4) NOT NULL DEFAULT 0.2100,
            `iva_calculado` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `total_calculado` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `moneda` CHAR(3) NOT NULL DEFAULT 'ARS',
            `simbolo` VARCHAR(5) NOT NULL DEFAULT '$',
            
            -- ESTADO DE COMUNICACIONES
            `mail_estado` VARCHAR(30) NOT NULL DEFAULT 'no_enviado',
            `mail_fecha` DATETIME NULL,
            
            -- SNAPSHOTS INMUTABLES Y CONDICIONES (COMPATIBLE MARIADB 10.4)
            `cliente_snapshot_json` LONGTEXT NOT NULL,
            `empresa_snapshot_json` LONGTEXT NOT NULL,
            `obra_snapshot_json` LONGTEXT NOT NULL,
            `condiciones_comerciales_json` LONGTEXT NULL,
            `import_snapshot_json` LONGTEXT NULL,
            
            -- CONTROL Y AUDITORÍA
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_presupuestos_numero` (`numero`),
            UNIQUE KEY `uq_presupuestos_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_presupuestos_empresa` (`empresa_id`),
            KEY `idx_presupuestos_cliente` (`cliente_id`),
            KEY `idx_presupuestos_estado` (`estado`),
            KEY `idx_presupuestos_fecha` (`fecha_presupuesto`),
            KEY `idx_presupuestos_origen` (`origen`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_presupuestos_empresa` FOREIGN KEY (`empresa_id`)
                REFERENCES `empresas` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            CONSTRAINT `fk_presupuestos_cliente` FOREIGN KEY (`cliente_id`)
                REFERENCES `clientes` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD (CHECKS)
            CONSTRAINT `chk_presupuestos_origen` CHECK (`origen` IN ('winproject', 'manual')),
            CONSTRAINT `chk_presupuestos_estado` CHECK (`estado` IN ('borrador', 'confirmado', 'anulado')),
            CONSTRAINT `chk_presupuestos_mail_estado` CHECK (`mail_estado` IN ('no_enviado', 'enviado')),
            CONSTRAINT `chk_presupuestos_iva_condicion` CHECK (`iva_condicion` IN ('Consumidor final', '+ IVA', 'IVA Incluido')),
            CONSTRAINT `chk_presupuestos_alicuota_iva` CHECK (`alicuota_iva` >= 0.0000 AND `alicuota_iva` <= 1.0000),
            CONSTRAINT `chk_presupuestos_subtotal` CHECK (`subtotal` >= 0.00),
            CONSTRAINT `chk_presupuestos_subtotal_orig` CHECK (`subtotal_original` IS NULL OR `subtotal_original` >= 0.00),
            CONSTRAINT `chk_presupuestos_iva_calc` CHECK (`iva_calculado` >= 0.00),
            CONSTRAINT `chk_presupuestos_total_calc` CHECK (`total_calculado` >= 0.00),
            CONSTRAINT `chk_presupuestos_cliente_json` CHECK (JSON_VALID(`cliente_snapshot_json`)),
            CONSTRAINT `chk_presupuestos_empresa_json` CHECK (JSON_VALID(`empresa_snapshot_json`)),
            CONSTRAINT `chk_presupuestos_obra_json` CHECK (JSON_VALID(`obra_snapshot_json`)),
            CONSTRAINT `chk_presupuestos_condiciones_json` CHECK (`condiciones_comerciales_json` IS NULL OR JSON_VALID(`condiciones_comerciales_json`)),
            CONSTRAINT `chk_presupuestos_import_snapshot_json` CHECK (`import_snapshot_json` IS NULL OR JSON_VALID(`import_snapshot_json`)),
            CONSTRAINT `chk_presupuestos_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuestos`");
    }
};
