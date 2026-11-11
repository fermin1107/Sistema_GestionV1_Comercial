<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 001: Creación de la tabla `empresas` para soporte Multi-Instalación (White-Label).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `empresas` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- 1. IDENTIDAD
            `nombre_fantasia` VARCHAR(150) NOT NULL,
            `nombre_corto` VARCHAR(50) NULL,
            `slogan` VARCHAR(255) NULL,
            
            -- 2. DATOS FISCALES
            `razon_social` VARCHAR(150) NULL,
            `cuit` VARCHAR(20) NULL,
            `condicion_iva` VARCHAR(50) NULL,
            `iibb` VARCHAR(30) NULL,
            `inicio_actividades` DATE NULL,
            
            -- 3. CONTACTO
            `telefono` VARCHAR(50) NULL,
            `email` VARCHAR(255) NULL,
            `web` VARCHAR(255) NULL,
            
            -- 4. UBICACIÓN
            `direccion` VARCHAR(255) NULL,
            `localidad` VARCHAR(100) NULL,
            `provincia` VARCHAR(100) NULL,
            `codigo_postal` VARCHAR(20) NULL,
            `pais` VARCHAR(100) NULL,
            
            -- 5. BRANDING (Rutas relativas a archivos estáticos)
            `logo_path` VARCHAR(255) NULL,
            `logo_login_path` VARCHAR(255) NULL,
            `favicon_path` VARCHAR(255) NULL,
            `color_primario` VARCHAR(20) NOT NULL DEFAULT '#0f172a',
            `color_secundario` VARCHAR(20) NOT NULL DEFAULT '#334155',
            `color_accent` VARCHAR(20) NOT NULL DEFAULT '#2563eb',
            `sidebar_bg` VARCHAR(20) NOT NULL DEFAULT '#0f172a',
            
            -- 6. CONFIGURACIÓN COMERCIAL Y MONEDA
            `moneda` CHAR(3) NOT NULL DEFAULT 'ARS',
            `simbolo_moneda` VARCHAR(5) NOT NULL DEFAULT '$',
            `condiciones_comerciales_default_json` JSON NULL,
            
            -- 7. AUDITORÍA Y CONTROL
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            PRIMARY KEY (`id`),
            KEY `idx_empresas_activo` (`activo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `empresas`");
    }
};
