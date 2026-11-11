<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 032: Incorporación de dimensiones canónicas en milímetros (mm) en Tipologías de Presupuesto.
 *
 * Agrega exclusivamente las columnas opcionales ancho_mm y alto_mm en `presupuesto_tipologias`
 * para unificar las medidas de fabricación en milímetros enteros de forma aditiva y no destructiva.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Dimensiones Canónicas en Milímetros para Tipologías de Presupuesto';
    }

    public function getDescription(): string
    {
        return 'Agrega las columnas ancho_mm y alto_mm a presupuesto_tipologias para soportar medidas directas de taller sin alterar datos históricos.';
    }

    public function getImpact(): string
    {
        return 'Bajo';
    }

    /**
     * @return array<int, string>
     */
    public function getChanges(): array
    {
        return [
            'Agregar columna ancho_mm INT UNSIGNED NULL en presupuesto_tipologias',
            'Agregar columna alto_mm INT UNSIGNED NULL en presupuesto_tipologias',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Operación aditiva con campos opcionales (NULL).',
            'No altera registros históricos preexistentes ni ejecuta conversiones masivas.',
            'Idempotente: comprueba existencia de columnas antes de ejecutar ALTER TABLE.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `presupuesto_tipologias`")->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('ancho_mm', $cols, true)) {
            $pdo->exec("ALTER TABLE `presupuesto_tipologias` ADD COLUMN `ancho_mm` INT UNSIGNED NULL DEFAULT NULL AFTER `alto_normalizado_m`");
        }

        if (!in_array('alto_mm', $cols, true)) {
            $pdo->exec("ALTER TABLE `presupuesto_tipologias` ADD COLUMN `alto_mm` INT UNSIGNED NULL DEFAULT NULL AFTER `ancho_mm`");
        }
    }

    public function down(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `presupuesto_tipologias`")->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('alto_mm', $cols, true)) {
            $pdo->exec("ALTER TABLE `presupuesto_tipologias` DROP COLUMN `alto_mm`");
        }

        if (in_array('ancho_mm', $cols, true)) {
            $pdo->exec("ALTER TABLE `presupuesto_tipologias` DROP COLUMN `ancho_mm`");
        }
    }
};
