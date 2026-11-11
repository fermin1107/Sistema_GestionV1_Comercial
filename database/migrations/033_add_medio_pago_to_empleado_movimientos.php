<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 033: Incorporación de medio de pago y vinculación con Caja en movimientos de empleados.
 *
 * Agrega:
 * - Columna `medio_pago` (VARCHAR(30), DEFAULT 'efectivo') para registrar si un adelanto fue en efectivo o transferencia.
 * - Columna `caja_movimiento_id` (BIGINT UNSIGNED NULL) para trazabilidad directa con el egreso en Caja.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Medio de pago en adelantos de empleados';
    }

    public function getDescription(): string
    {
        return 'Agrega columnas estructuradas medio_pago y caja_movimiento_id a la tabla empleado_movimientos.';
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
            'Agregar columna medio_pago VARCHAR(30) NOT NULL DEFAULT "efectivo" en empleado_movimientos',
            'Agregar columna caja_movimiento_id BIGINT UNSIGNED NULL DEFAULT NULL en empleado_movimientos',
            'Agregar índice idx_movimientos_caja_mov sobre caja_movimiento_id',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Operación aditiva con valor por defecto "efectivo" que preserva todos los registros históricos.',
            'Idempotente: comprueba existencia previa de columnas e índices.',
            'No bloquea tablas ni altera saldos históricos existentes.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `empleado_movimientos`")->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('medio_pago', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleado_movimientos` ADD COLUMN `medio_pago` VARCHAR(30) NOT NULL DEFAULT 'efectivo' AFTER `importe`");
        }

        if (!in_array('caja_movimiento_id', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleado_movimientos` ADD COLUMN `caja_movimiento_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `medio_pago`");
            $pdo->exec("ALTER TABLE `empleado_movimientos` ADD KEY `idx_movimientos_caja_mov` (`caja_movimiento_id`)");
        }
    }

    public function down(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `empleado_movimientos`")->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('caja_movimiento_id', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleado_movimientos` DROP COLUMN `caja_movimiento_id`");
        }

        if (in_array('medio_pago', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleado_movimientos` DROP COLUMN `medio_pago`");
        }
    }
};
