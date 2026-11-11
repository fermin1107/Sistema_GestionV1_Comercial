<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 024: Eliminación controlada de la tabla legacy `presupuesto_facturas`.
 *
 * Realiza verificaciones de seguridad previas:
 * 1. Confirma la existencia de la tabla central `comprobantes_fiscales`.
 * 2. Confirma que los registros históricos de facturación estén íntegramente migrados.
 * 3. Ejecuta DROP TABLE seguro de `presupuesto_facturas`.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. Verificar si presupuesto_facturas existe
        $tableExists = $pdo->query("SHOW TABLES LIKE 'presupuesto_facturas'")->fetchColumn();
        if (!$tableExists) {
            // Ya fue eliminada o no existe, nada que hacer
            return;
        }

        // 2. Validar que la tabla central comprobantes_fiscales exista
        $centralExists = $pdo->query("SHOW TABLES LIKE 'comprobantes_fiscales'")->fetchColumn();
        if (!$centralExists) {
            throw new RuntimeException("Abortando: No existe la tabla central 'comprobantes_fiscales'. No es seguro eliminar presupuesto_facturas.");
        }

        // 3. Validar que los registros de presupuesto_facturas estén presentes en comprobantes_fiscales
        $countLegacy = (int)$pdo->query("SELECT COUNT(*) FROM `presupuesto_facturas`")->fetchColumn();
        $countMigrados = (int)$pdo->query("
            SELECT COUNT(*) 
            FROM `comprobantes_fiscales` cf
            INNER JOIN `presupuesto_facturas` pf ON cf.id = pf.id
        ")->fetchColumn();

        if ($countMigrados < $countLegacy) {
            throw new RuntimeException("Abortando: Existen registros en 'presupuesto_facturas' que no fueron migrados a 'comprobantes_fiscales' (Encontrados: {$countMigrados}/{$countLegacy}).");
        }

        // 4. Ejecutar DROP TABLE seguro
        $pdo->exec("DROP TABLE IF EXISTS `presupuesto_facturas`");
    }

    public function down(PDO $pdo): void
    {
        // Recrear la estructura histórica de presupuesto_facturas para soportar rollback limpio
        $sql = "CREATE TABLE IF NOT EXISTS `presupuesto_facturas` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `presupuesto_id` BIGINT UNSIGNED NOT NULL,
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            `archivo_path` VARCHAR(500) NOT NULL,
            `nombre_original` VARCHAR(255) NOT NULL,
            `fecha_adjuntado` DATETIME NOT NULL,
            `observacion` TEXT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_presupuesto_facturas_presupuesto` (`presupuesto_id`),
            UNIQUE KEY `uq_presupuesto_facturas_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_presupuesto_facturas_fecha` (`fecha_adjuntado`),
            CONSTRAINT `fk_presupuesto_facturas_presupuesto` FOREIGN KEY (`presupuesto_id`)
                REFERENCES `presupuestos` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);

        // Repopular los registros legacy desde comprobantes_fiscales si existen
        $centralExists = $pdo->query("SHOW TABLES LIKE 'comprobantes_fiscales'")->fetchColumn();
        if ($centralExists) {
            $pdo->exec("
                INSERT IGNORE INTO `presupuesto_facturas` (
                    `id`, `presupuesto_id`, `legacy_source`, `legacy_id`,
                    `archivo_path`, `nombre_original`, `fecha_adjuntado`, `observacion`,
                    `created_at`, `updated_at`
                )
                SELECT 
                    `id`, `presupuesto_id`, `legacy_source`, `legacy_id`,
                    `archivo_path`, `nombre_original`, COALESCE(`fecha_emision`, `created_at`), `observacion`,
                    `created_at`, `updated_at`
                FROM `comprobantes_fiscales`
                WHERE `origen_tipo` = 'presupuesto' AND `presupuesto_id` IS NOT NULL
            ");
        }
    }
};
