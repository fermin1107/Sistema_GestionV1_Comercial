<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 012: Creación e inicialización de la tabla técnica `presupuestos_numerador`.
 * Contador técnico atómico para presupuestos manuales (M-1001...).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `presupuestos_numerador` (
            `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `ultimo_numero_manual` BIGINT UNSIGNED NOT NULL DEFAULT 1000,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            CONSTRAINT `chk_presupuestos_numerador_single_row` CHECK (`id` = 1)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sql);

        // Inicialización obligatoria en instalación limpia
        $pdo->exec("INSERT INTO `presupuestos_numerador` (`id`, `ultimo_numero_manual`) VALUES (1, 1000) ON DUPLICATE KEY UPDATE `id` = `id`");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuestos_numerador`");
    }
};
