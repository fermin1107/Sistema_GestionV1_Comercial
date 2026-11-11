<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 015: Creación de la tabla `presupuesto_componentes` (Desglose de Costos de Tipología).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `presupuesto_componentes` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `presupuesto_tipologia_id` BIGINT UNSIGNED NOT NULL,
            `orden` INT UNSIGNED NOT NULL,
            
            -- DESCRIPCIÓN Y ORIGEN DEL COMPONENTE
            `nombre` VARCHAR(150) NOT NULL,
            `descripcion` VARCHAR(255) NULL,
            `origen` VARCHAR(30) NOT NULL DEFAULT 'importado',
            
            -- CANTIDADES Y PRECIOS
            `cantidad_por_item` DECIMAL(10, 4) NOT NULL DEFAULT 1.0000,
            `precio_unitario` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `subtotal_original` DECIMAL(14, 2) NULL,
            `subtotal` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            
            -- CONTROL Y AUDITORÍA
            `eliminado` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- CLAVES E ÍNDICES
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_componentes_tipologia_orden` (`presupuesto_tipologia_id`, `orden`),
            KEY `idx_componentes_tipologia` (`presupuesto_tipologia_id`),
            KEY `idx_componentes_eliminado` (`eliminado`),
            
            -- INTEGRIDAD REFERENCIAL
            CONSTRAINT `fk_componentes_tipologia` FOREIGN KEY (`presupuesto_tipologia_id`)
                REFERENCES `presupuesto_tipologias` (`id`)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
                
            -- RESTRICCIONES DE INTEGRIDAD (CHECKS)
            CONSTRAINT `chk_componentes_origen` CHECK (`origen` IN ('importado', 'manual')),
            CONSTRAINT `chk_componentes_cant_item` CHECK (`cantidad_por_item` > 0.0000),
            CONSTRAINT `chk_componentes_pu` CHECK (`precio_unitario` >= 0.00),
            CONSTRAINT `chk_componentes_sub_orig` CHECK (`subtotal_original` IS NULL OR `subtotal_original` >= 0.00),
            CONSTRAINT `chk_componentes_sub` CHECK (`subtotal` >= 0.00),
            CONSTRAINT `chk_componentes_eliminado_bool` CHECK (`eliminado` IN (0, 1))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuesto_componentes`");
    }
};
