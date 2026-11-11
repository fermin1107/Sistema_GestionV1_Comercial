<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 018: Creación de la tabla `empresa_configuracion` (Desacople de Configuración Visual / UI).
 *
 * Separa la identidad comercial/fiscal de `empresas` respecto de la configuración
 * visual y de branding de la interfaz de usuario, de forma aditiva y 100% compatible.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `empresa_configuracion` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            
            -- BRANDING VISUAL Y RECURSOS ESTÁTICOS
            `logo_login_path` VARCHAR(255) NULL,
            `favicon_path` VARCHAR(255) NULL,
            
            -- PALETA DE COLOR Y TEMAS
            `color_primario` VARCHAR(20) NOT NULL DEFAULT '#d97706',
            `color_secundario` VARCHAR(20) NOT NULL DEFAULT '#334155',
            `color_accent` VARCHAR(20) NOT NULL DEFAULT '#f59e0b',
            `color_gold` VARCHAR(20) NOT NULL DEFAULT '#fbbf24',
            `sidebar_bg` VARCHAR(20) NOT NULL DEFAULT '#14171a',
            
            -- AUDITORÍA TEMPORAL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_empresa_configuracion_empresa` (`empresa_id`),
            
            -- INTEGRIDAD REFERENCIAL (RELACIÓN 1:1 CON EMPRESAS)
            CONSTRAINT `fk_empresa_configuracion_empresa` FOREIGN KEY (`empresa_id`)
                REFERENCES `empresas` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);

        // BACKFILL SEGURO: Si existen empresas registradas, poblar su configuración inicial
        $colorGoldVal = '#fbbf24';
        $companyConfigFile = dirname(__DIR__, 2) . '/config/company.php';
        if (file_exists($companyConfigFile)) {
            $companyConfig = include $companyConfigFile;
            if (is_array($companyConfig) && isset($companyConfig['theme']['color_gold'])) {
                $colorGoldVal = (string)$companyConfig['theme']['color_gold'];
            }
        }

        $backfillSql = "INSERT INTO `empresa_configuracion` (
            `empresa_id`,
            `logo_login_path`,
            `favicon_path`,
            `color_primario`,
            `color_secundario`,
            `color_accent`,
            `color_gold`,
            `sidebar_bg`
        )
        SELECT 
            e.id,
            e.logo_login_path,
            e.favicon_path,
            COALESCE(e.color_primario, '#d97706'),
            COALESCE(e.color_secundario, '#334155'),
            COALESCE(e.color_accent, '#f59e0b'),
            :color_gold,
            COALESCE(e.sidebar_bg, '#14171a')
        FROM `empresas` e
        LEFT JOIN `empresa_configuracion` ec ON ec.empresa_id = e.id
        WHERE ec.id IS NULL";

        $stmt = $pdo->prepare($backfillSql);
        $stmt->execute(['color_gold' => $colorGoldVal]);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `empresa_configuracion`");
    }
};
