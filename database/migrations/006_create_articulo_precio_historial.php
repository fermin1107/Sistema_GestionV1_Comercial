<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 006: Creación de la tabla `articulo_precio_historial` (Auditoría Histórica de Tarifas).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `articulo_precio_historial` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            
            -- TRAZABILIDAD LEGACY / IMPORTACIÓN
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- 1. RELACIÓN CON EL ARTÍCULO
            `articulo_id` BIGINT UNSIGNED NOT NULL,
            
            -- 2. TARIFA AFECTADA Y VALORES (DECIMAL EXACTO, NULLABLE)
            `tarifa` VARCHAR(30) NOT NULL DEFAULT 'general',
            `precio_anterior` DECIMAL(14, 2) NULL,
            `precio_nuevo` DECIMAL(14, 2) NULL,
            `precio_empresa_anterior` DECIMAL(14, 2) NULL,
            `precio_empresa_nuevo` DECIMAL(14, 2) NULL,
            
            -- 3. AUDITORÍA DEL CAMBIO
            `motivo` VARCHAR(255) NULL,
            `usuario` VARCHAR(50) NOT NULL DEFAULT 'sistema',
            `fecha` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_aph_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_aph_articulo_fecha` (`articulo_id`, `fecha` DESC),
            KEY `idx_aph_fecha` (`fecha`),
            KEY `idx_aph_usuario` (`usuario`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_aph_articulo` FOREIGN KEY (`articulo_id`)
                REFERENCES `articulos` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD
            CONSTRAINT `chk_aph_tarifa` CHECK (`tarifa` IN ('general', 'publico', 'empresa', 'ambos')),
            CONSTRAINT `chk_aph_al_menos_un_precio_nuevo` CHECK (`precio_nuevo` IS NOT NULL OR `precio_empresa_nuevo` IS NOT NULL),
            CONSTRAINT `chk_aph_precio_nuevo` CHECK (`precio_nuevo` IS NULL OR `precio_nuevo` >= 0.00),
            CONSTRAINT `chk_aph_precio_anterior` CHECK (`precio_anterior` IS NULL OR `precio_anterior` >= 0.00),
            CONSTRAINT `chk_aph_empresa_nuevo` CHECK (`precio_empresa_nuevo` IS NULL OR `precio_empresa_nuevo` >= 0.00),
            CONSTRAINT `chk_aph_empresa_anterior` CHECK (`precio_empresa_anterior` IS NULL OR `precio_empresa_anterior` >= 0.00),
            CONSTRAINT `chk_aph_legacy_completo` CHECK (
                (`legacy_source` IS NULL AND `legacy_id` IS NULL) OR
                (`legacy_source` IS NOT NULL AND `legacy_id` IS NOT NULL)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `articulo_precio_historial`");
    }
};
