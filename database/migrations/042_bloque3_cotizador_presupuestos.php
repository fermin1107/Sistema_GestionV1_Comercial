<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 042: Trazabilidad de Conversión y Soporte de Mamparas en Presupuestos (Etapa 2 / Bloque 3).
 *
 * Incorpora de forma incremental los ajustes de esquema requeridos por el Bloque 3
 * (Cotizador → Presupuestos) sin alterar la migración histórica 041 ya aplicada:
 * - Columnas `convertido_por_id` y `convertido_por` en `cotizaciones`.
 * - Ampliación de `chk_tipologias_categoria` en `presupuesto_tipologias` para admitir `mampara`.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Etapa 2 Bloque 3 - Trazabilidad de Conversión y Categoría Mampara';
    }

    public function getDescription(): string
    {
        return 'Agrega columnas convertido_por_id y convertido_por en cotizaciones y habilita la categoría mampara en presupuesto_tipologias.';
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
            'Agregar columnas opcionales convertido_por_id y convertido_por en cotizaciones.',
            'Actualizar la restricción CHECK chk_tipologias_categoria en presupuesto_tipologias para admitir mampara.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Idempotente: verifica columnas y restricciones antes de modificar estructura.',
            'No altera registros históricos, precios ni numeración comercial.',
            'Compatible con MariaDB y MySQL 8+.',
        ];
    }

    public function up(PDO $pdo): void
    {
        if (!$this->columnExists($pdo, 'cotizaciones', 'convertido_por_id')) {
            $pdo->exec("ALTER TABLE `cotizaciones` ADD COLUMN `convertido_por_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `convertido_el`");
        }
        if (!$this->columnExists($pdo, 'cotizaciones', 'convertido_por')) {
            $pdo->exec("ALTER TABLE `cotizaciones` ADD COLUMN `convertido_por` VARCHAR(100) DEFAULT NULL AFTER `convertido_por_id`");
        }

        $this->dropConstraintIfExists($pdo, 'presupuesto_tipologias', 'chk_tipologias_categoria');
        $pdo->exec("ALTER TABLE `presupuesto_tipologias` ADD CONSTRAINT `chk_tipologias_categoria` CHECK (`categoria_item` IN ('abertura','vidrio','espejo','mosquitero','mampara','premarco','accesorio','servicio','otro'))");
    }

    public function down(PDO $pdo): void
    {
        $this->dropConstraintIfExists($pdo, 'presupuesto_tipologias', 'chk_tipologias_categoria');
        $pdo->exec("ALTER TABLE `presupuesto_tipologias` ADD CONSTRAINT `chk_tipologias_categoria` CHECK (`categoria_item` IN ('abertura','vidrio','espejo','mosquitero','premarco','accesorio','servicio','otro'))");

        foreach (['convertido_por', 'convertido_por_id'] as $col) {
            if ($this->columnExists($pdo, 'cotizaciones', $col)) {
                $pdo->exec("ALTER TABLE `cotizaciones` DROP COLUMN `{$col}`");
            }
        }
    }

    private function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE()
               AND `TABLE_NAME` = :tbl
               AND `COLUMN_NAME` = :col"
        );
        $stmt->execute(['tbl' => $table, 'col' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function dropConstraintIfExists(PDO $pdo, string $table, string $constraintName): void
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `information_schema`.`TABLE_CONSTRAINTS`
             WHERE `CONSTRAINT_SCHEMA` = DATABASE()
               AND `TABLE_NAME` = :tbl
               AND `CONSTRAINT_NAME` = :cname"
        );
        $stmt->execute(['tbl' => $table, 'cname' => $constraintName]);
        if ((int)$stmt->fetchColumn() > 0) {
            $pdo->exec("ALTER TABLE `{$table}` DROP CONSTRAINT `{$constraintName}`");
        }
    }
};
