<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 008: Creación e inicialización de la tabla técnica `ventas_numerador`.
 * Contador técnico atómico exclusivo para emisión correlativa de tickets.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `ventas_numerador` (
            `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `ultimo_ticket` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            CONSTRAINT `chk_ventas_numerador_single_row` CHECK (`id` = 1)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);

        // Fila técnica inicial requerida para concurrencia con FOR UPDATE
        $pdo->exec("INSERT INTO `ventas_numerador` (`id`, `ultimo_ticket`) VALUES (1, 0) ON DUPLICATE KEY UPDATE `id` = `id`");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `ventas_numerador`");
    }
};
