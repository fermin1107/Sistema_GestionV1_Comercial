<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 016: Creación de la tabla `presupuesto_cobros` (Cobranzas de Presupuestos Confirmados).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `presupuesto_cobros` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- RELACIÓN CON EL PRESUPUESTO CONFIRMADO
            `presupuesto_id` BIGINT UNSIGNED NOT NULL,
            
            -- DATOS DE LA TRANSACCIÓN FINANCIERA
            `concepto` VARCHAR(30) NOT NULL,
            `importe` DECIMAL(14, 2) NOT NULL,
            `fecha` DATE NOT NULL,
            `medio_pago` VARCHAR(30) NOT NULL DEFAULT 'transferencia',
            `referencia` VARCHAR(100) NULL,
            `observacion` TEXT NULL,
            
            -- AUDITORÍA INMUTABLE (SIN updated_at)
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_presupuesto_cobros_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_cobros_presupuesto` (`presupuesto_id`),
            KEY `idx_cobros_fecha` (`fecha`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_cobros_presupuesto` FOREIGN KEY (`presupuesto_id`)
                REFERENCES `presupuestos` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD (CHECKS)
            CONSTRAINT `chk_cobros_concepto` CHECK (`concepto` IN ('anticipo', 'refuerzo', 'saldo', 'otro')),
            CONSTRAINT `chk_cobros_medio_pago` CHECK (`medio_pago` IN ('transferencia', 'efectivo', 'cheque', 'tarjeta', 'otro')),
            CONSTRAINT `chk_cobros_importe` CHECK (`importe` > 0.00),
            CONSTRAINT `chk_cobros_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuesto_cobros`");
    }
};
