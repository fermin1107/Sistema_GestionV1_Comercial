<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 017: Creación de la tabla `presupuesto_facturas` (Control Documental de Facturación).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `presupuesto_facturas` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- RELACIÓN 1:1 CON PRESUPUESTO CONFIRMADO
            `presupuesto_id` BIGINT UNSIGNED NOT NULL,
            
            -- TRAZABILIDAD LEGACY / MIGRACIÓN JSON
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- ALMACENAMIENTO DOCUMENTAL (FILESYSTEM)
            `archivo_path` VARCHAR(500) NOT NULL,
            `nombre_original` VARCHAR(255) NOT NULL,
            `fecha_adjuntado` DATETIME NOT NULL,
            `observacion` TEXT NULL,
            
            -- AUDITORÍA TEMPORAL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_presupuesto_facturas_presupuesto` (`presupuesto_id`),
            UNIQUE KEY `uq_presupuesto_facturas_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_presupuesto_facturas_fecha` (`fecha_adjuntado`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_presupuesto_facturas_presupuesto` FOREIGN KEY (`presupuesto_id`)
                REFERENCES `presupuestos` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD (CHECKS)
            CONSTRAINT `chk_presupuesto_facturas_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuesto_facturas`");
    }
};
