<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 031: Incorporación de Dirección y Observaciones en Empleados.
 *
 * Agrega las columnas opcionales direccion y observaciones en la tabla `empleados`
 * para ampliar la ficha del legajo de personal sin afectar compatibilidad previa.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Campos de Dirección y Observaciones en Empleados';
    }

    public function getDescription(): string
    {
        return 'Agrega las columnas direccion y observaciones en la tabla empleados para enriquecer el legajo del personal.';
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
            'Agregar columna direccion VARCHAR(255) NULL en empleados',
            'Agregar columna observaciones TEXT NULL en empleados',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Operación aditiva con campos opcionales (NULL).',
            'No altera registros preexistentes ni bloquea consultas previas.',
            'Idempotente: comprueba existencia de columnas antes de ejecutar ALTER TABLE.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `empleados`")->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('direccion', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleados` ADD COLUMN `direccion` VARCHAR(255) NULL DEFAULT NULL AFTER `telefono`");
        }

        if (!in_array('observaciones', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleados` ADD COLUMN `observaciones` TEXT NULL DEFAULT NULL AFTER `fecha_ingreso`");
        }
    }

    public function down(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `empleados`")->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('observaciones', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleados` DROP COLUMN `observaciones`");
        }

        if (in_array('direccion', $cols, true)) {
            $pdo->exec("ALTER TABLE `empleados` DROP COLUMN `direccion`");
        }
    }
};
