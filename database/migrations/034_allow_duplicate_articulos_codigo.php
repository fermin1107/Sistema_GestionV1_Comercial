<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 034: Permitir códigos comerciales repetidos en la tabla `articulos`.
 *
 * Modifica exclusivamente la indexación de `articulos.codigo`:
 * - Elimina la restricción UNIQUE `uq_articulos_codigo`.
 * - Crea un índice no único `idx_articulos_codigo` para optimizar búsquedas.
 * - No modifica registros, datos ni otras restricciones existentes.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Permitir códigos comerciales repetidos en artículos';
    }

    public function getDescription(): string
    {
        return 'Reemplaza el índice UNIQUE uq_articulos_codigo por el índice ordinario idx_articulos_codigo para permitir homónimos comerciales sin perder rendimiento en consultas.';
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
            'Eliminar índice UNIQUE uq_articulos_codigo en tabla articulos',
            'Crear índice normal idx_articulos_codigo sobre articulos(codigo)',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No altera datos, descripciones, precios ni existencias de artículos existentes.',
            'Idempotente: comprueba existencia previa del índice antes de alterarlo.',
            'No altera claves primarias, foráneas ni otras restricciones.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $stmt = $pdo->query("SHOW INDEX FROM `articulos`");
        $indices = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $indices[] = $row['Key_name'] ?? $row['key_name'] ?? '';
        }

        if (in_array('uq_articulos_codigo', $indices, true)) {
            $pdo->exec("ALTER TABLE `articulos` DROP INDEX `uq_articulos_codigo`");
        }

        if (!in_array('idx_articulos_codigo', $indices, true)) {
            $pdo->exec("ALTER TABLE `articulos` ADD INDEX `idx_articulos_codigo` (`codigo`)");
        }
    }

    public function down(PDO $pdo): void
    {
        $stmt = $pdo->query("SHOW INDEX FROM `articulos`");
        $indices = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $indices[] = $row['Key_name'] ?? $row['key_name'] ?? '';
        }

        if (in_array('idx_articulos_codigo', $indices, true)) {
            $pdo->exec("ALTER TABLE `articulos` DROP INDEX `idx_articulos_codigo`");
        }

        if (!in_array('uq_articulos_codigo', $indices, true)) {
            $pdo->exec("ALTER TABLE `articulos` ADD UNIQUE KEY `uq_articulos_codigo` (`codigo`)");
        }
    }
};
