<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 035: Incorporar columna `ultimo_numero` a la tabla `presupuestos_numerador`.
 *
 * Permite gestionar de manera atómica, transaccional y libre de colisiones la numeración
 * de presupuestos generales (ej. 95307), garantizando concurrencia segura con SELECT ... FOR UPDATE.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Numeración atómica concurrente para presupuestos generales';
    }

    public function getDescription(): string
    {
        return 'Agrega la columna ultimo_numero a la tabla presupuestos_numerador para sincronización atómica con bloqueo pesimista en presupuestos.';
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
            'Agregar columna ultimo_numero BIGINT UNSIGNED DEFAULT 0 en presupuestos_numerador',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No altera presupuestos existentes ni la columna ultimo_numero_manual.',
            'Idempotente: comprueba existencia previa de la columna antes de ejecutar ALTER TABLE.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `presupuestos_numerador` LIKE 'ultimo_numero'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE `presupuestos_numerador` ADD COLUMN `ultimo_numero` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `id`");

            // Inicializar con el máximo número existente en presupuestos
            $stmtMax = $pdo->query("SELECT COALESCE(MAX(CAST(`numero` AS UNSIGNED)), 0) FROM `presupuestos` WHERE `numero` REGEXP '^[0-9]+$'");
            $maxDb = $stmtMax ? (int)$stmtMax->fetchColumn() : 0;
            $pdo->prepare("UPDATE `presupuestos_numerador` SET `ultimo_numero` = ? WHERE `id` = 1")->execute([$maxDb]);
        }
    }

    public function down(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `presupuestos_numerador` LIKE 'ultimo_numero'")->fetchAll();
        if (!empty($cols)) {
            $pdo->exec("ALTER TABLE `presupuestos_numerador` DROP COLUMN `ultimo_numero`");
        }
    }
};
