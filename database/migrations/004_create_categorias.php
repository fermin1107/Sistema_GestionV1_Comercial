<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 004: Creación de la tabla `categorias` (Clasificación del Maestro Único de Artículos).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `categorias` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. IDENTIFICACIÓN
            `nombre` VARCHAR(100) NOT NULL,
            
            -- 2. CONTROL Y AUDITORÍA
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_categorias_nombre` (`nombre`),
            UNIQUE KEY `uq_categorias_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_categorias_activo` (`activo`),
            
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_categorias_nombre_no_vacio` CHECK (CHAR_LENGTH(TRIM(`nombre`)) > 0),
            CONSTRAINT `chk_categorias_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `categorias`");
    }
};
