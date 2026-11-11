<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 019: Agregar columna `orden` e índice UNIQUE (`venta_id`, `orden`) en `venta_items`.
 * Garantiza el ordenamiento explícito e inmutable de los renglones de venta.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. Agregar columna orden (nullable temporalmente para permitir backfill ordenado)
        $pdo->exec("ALTER TABLE `venta_items` ADD COLUMN `orden` INT UNSIGNED NULL AFTER `venta_id`");

        // 2. Backfill determinístico de registros existentes por venta
        $rows = $pdo->query("SELECT `id`, `venta_id` FROM `venta_items` ORDER BY `venta_id` ASC, `id` ASC")->fetchAll(PDO::FETCH_ASSOC);
        $currentVenta = null;
        $orden = 1;
        $stmtUp = $pdo->prepare("UPDATE `venta_items` SET `orden` = :orden WHERE `id` = :id");
        foreach ($rows as $r) {
            if ($currentVenta !== $r['venta_id']) {
                $currentVenta = $r['venta_id'];
                $orden = 1;
            }
            $stmtUp->execute(['orden' => $orden++, 'id' => $r['id']]);
        }

        // 3. Modificar a NOT NULL y establecer restricción UNIQUE compuesta
        $pdo->exec("ALTER TABLE `venta_items` MODIFY COLUMN `orden` INT UNSIGNED NOT NULL");
        $pdo->exec("ALTER TABLE `venta_items` ADD UNIQUE KEY `uq_venta_items_orden` (`venta_id`, `orden`)");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("ALTER TABLE `venta_items` DROP INDEX `uq_venta_items_orden`");
        $pdo->exec("ALTER TABLE `venta_items` DROP COLUMN `orden`");
    }
};
