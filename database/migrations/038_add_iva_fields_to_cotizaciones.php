<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 038: Incorporación de condiciones fiscales e IVA al Módulo Cotizador.
 *
 * Añade soporte para las mismas reglas fiscales de Presupuestos:
 * - `iva_condicion`: 'Consumidor final' o '+ IVA'.
 * - `alicuota_iva`: Alícuota aplicable (0.21, 0.105, 0.00).
 * - `base_imponible`: Base imponible para el cálculo del impuesto.
 * - `iva_monto`: Importe discriminado de IVA (cuando corresponda).
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Cotizador - Incorporación de Condiciones Fiscales e IVA';
    }

    public function getDescription(): string
    {
        return 'Agrega campos iva_condicion, alicuota_iva, base_imponible e iva_monto a la tabla cotizaciones.';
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
            'Agregar campo iva_condicion a cotizaciones (Consumidor final / + IVA)',
            'Agregar campo alicuota_iva a cotizaciones (0.21, 0.105, 0.00)',
            'Agregar campo base_imponible a cotizaciones',
            'Agregar campo iva_monto a cotizaciones para importes fiscales discriminados',
            'Actualizar registros históricos preservando totales inmutables',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No modifica cotizaciones anteriores de manera destructiva.',
            'Idempotente: comprueba existencia de columnas antes de ejecutar ALTER TABLE.',
        ];
    }

    public function up(PDO $pdo): void
    {
        // 1. Agregar iva_condicion
        $colCheck = $pdo->query("SHOW COLUMNS FROM `cotizaciones` LIKE 'iva_condicion'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE `cotizaciones` 
                ADD COLUMN `iva_condicion` VARCHAR(30) NOT NULL DEFAULT 'Consumidor final' AFTER `subtotal`");
        }

        // 2. Agregar alicuota_iva
        $colCheck = $pdo->query("SHOW COLUMNS FROM `cotizaciones` LIKE 'alicuota_iva'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE `cotizaciones` 
                ADD COLUMN `alicuota_iva` DECIMAL(5,4) NOT NULL DEFAULT 0.2100 AFTER `iva_condicion`");
        }

        // 3. Agregar base_imponible
        $colCheck = $pdo->query("SHOW COLUMNS FROM `cotizaciones` LIKE 'base_imponible'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE `cotizaciones` 
                ADD COLUMN `base_imponible` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `alicuota_iva`");
        }

        // 4. Agregar iva_monto
        $colCheck = $pdo->query("SHOW COLUMNS FROM `cotizaciones` LIKE 'iva_monto'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE `cotizaciones` 
                ADD COLUMN `iva_monto` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `descuento_monto`");
        }

        // 5. Inicializar base_imponible en cotizaciones existentes con su subtotal
        $pdo->exec("UPDATE `cotizaciones` SET `base_imponible` = `subtotal` WHERE `base_imponible` = 0.00 AND `subtotal` > 0.00");
    }

    public function down(PDO $pdo): void
    {
        $cols = ['iva_monto', 'base_imponible', 'alicuota_iva', 'iva_condicion'];
        foreach ($cols as $col) {
            $check = $pdo->query("SHOW COLUMNS FROM `cotizaciones` LIKE '{$col}'")->fetch();
            if ($check) {
                $pdo->exec("ALTER TABLE `cotizaciones` DROP COLUMN `{$col}`");
            }
        }
    }
};
