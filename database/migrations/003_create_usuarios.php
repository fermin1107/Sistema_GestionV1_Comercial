<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 003: Creación de la tabla `usuarios` (Gestión de Identidad, Autenticación y Roles).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `usuarios` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. IDENTIFICACIÓN Y ACCESO
            `nombre` VARCHAR(150) NOT NULL,
            `usuario` VARCHAR(50) NOT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `rol` VARCHAR(30) NOT NULL DEFAULT 'operador',
            
            -- 2. CONTROL Y AUDITORÍA
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_usuarios_usuario` (`usuario`),
            UNIQUE KEY `uq_usuarios_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_usuarios_activo` (`activo`),
            KEY `idx_usuarios_rol` (`rol`),
            
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_usuarios_rol` CHECK (`rol` IN ('admin', 'operador')),
            CONSTRAINT `chk_usuarios_usuario_len` CHECK (CHAR_LENGTH(TRIM(`usuario`)) >= 3),
            CONSTRAINT `chk_usuarios_nombre_no_vacio` CHECK (CHAR_LENGTH(TRIM(`nombre`)) > 0),
            CONSTRAINT `chk_usuarios_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `usuarios`");
    }
};
