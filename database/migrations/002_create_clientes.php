<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 002: Creación de la tabla `clientes` (Modelo Agnóstico Internacional con Trazabilidad Legacy).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `clientes` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. IDENTIFICACIÓN Y FISCALIDAD INTERNACIONAL
            `nombre_razon_social` VARCHAR(150) NOT NULL,
            `nombre_fantasia` VARCHAR(150) NULL,
            `documento_pais_codigo` CHAR(2) NULL,
            `documento_tipo` VARCHAR(20) NULL,
            `documento_numero` VARCHAR(30) NULL,
            `documento_normalizado` VARCHAR(30) NULL,
            `condicion_fiscal` VARCHAR(80) NULL,
            
            -- 2. CONTACTO
            `contacto` VARCHAR(100) NULL,
            `telefono` VARCHAR(50) NULL,
            `email` VARCHAR(255) NULL,
            
            -- 3. UBICACIÓN FÍSICA / DOMICILIO
            `direccion` VARCHAR(255) NULL,
            `localidad` VARCHAR(100) NULL,
            `provincia` VARCHAR(100) NULL,
            `codigo_postal` VARCHAR(20) NULL,
            `pais_codigo` CHAR(2) NULL,
            
            -- 4. GESTIÓN Y AUDITORÍA
            `observaciones` TEXT NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_clientes_legacy` (`legacy_source`, `legacy_id`),
            UNIQUE KEY `uq_clientes_documento` (`documento_pais_codigo`, `documento_tipo`, `documento_normalizado`),
            KEY `idx_clientes_nombre` (`nombre_razon_social`),
            KEY `idx_clientes_activo` (`activo`),
            
            -- RESTRICCIÓN DE INTEGRIDAD DOCUMENTAL
            CONSTRAINT `chk_clientes_documento_completo` CHECK (
                (
                    `documento_pais_codigo` IS NULL AND 
                    `documento_tipo` IS NULL AND 
                    `documento_numero` IS NULL AND 
                    `documento_normalizado` IS NULL
                )
                OR
                (
                    `documento_pais_codigo` IS NOT NULL AND 
                    `documento_tipo` IS NOT NULL AND 
                    `documento_numero` IS NOT NULL AND 
                    `documento_normalizado` IS NOT NULL
                )
            ),
            
            -- RESTRICCIÓN DE INTEGRIDAD DE TRAZABILIDAD LEGACY
            CONSTRAINT `chk_clientes_legacy_completo` CHECK (
                (
                    `legacy_source` IS NULL AND 
                    `legacy_id` IS NULL
                )
                OR
                (
                    `legacy_source` IS NOT NULL AND 
                    `legacy_id` IS NOT NULL
                )
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `clientes`");
    }
};
