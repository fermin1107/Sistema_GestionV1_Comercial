<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 022: Limpieza de Campos Visuales Duplicados en `empresas` (DB v0.8).
 *
 * Elimina las columnas visuales y de UI duplicadas en `empresas` que fueron trasladadas
 * definitivamente a `empresa_configuracion`:
 * - logo_login_path
 * - favicon_path
 * - color_primario
 * - color_secundario
 * - color_accent
 * - sidebar_bg
 *
 * Preserva intactos todos los campos de identidad comercial, fiscal, contacto,
 * domicilio, logo_path, moneda y condiciones comerciales.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $existingCols = $pdo->query("SHOW COLUMNS FROM `empresas`")->fetchAll(PDO::FETCH_COLUMN);
        $toDrop = [
            'logo_login_path',
            'favicon_path',
            'color_primario',
            'color_secundario',
            'color_accent',
            'sidebar_bg'
        ];
        $colsDrop = array_values(array_intersect($toDrop, $existingCols));

        if (!empty($colsDrop)) {
            $dropClauses = array_map(fn(string $col) => "DROP COLUMN `{$col}`", $colsDrop);
            $sql = "ALTER TABLE `empresas` " . implode(', ', $dropClauses);
            $pdo->exec($sql);
        }
    }

    public function down(PDO $pdo): void
    {
        $existingCols = $pdo->query("SHOW COLUMNS FROM `empresas`")->fetchAll(PDO::FETCH_COLUMN);

        $clauses = [];
        if (!in_array('logo_login_path', $existingCols, true)) {
            $clauses[] = "ADD COLUMN `logo_login_path` VARCHAR(255) NULL AFTER `logo_path`";
        }
        if (!in_array('favicon_path', $existingCols, true)) {
            $clauses[] = "ADD COLUMN `favicon_path` VARCHAR(255) NULL AFTER `logo_login_path`";
        }
        if (!in_array('color_primario', $existingCols, true)) {
            $clauses[] = "ADD COLUMN `color_primario` VARCHAR(20) NOT NULL DEFAULT '#0f172a' AFTER `favicon_path`";
        }
        if (!in_array('color_secundario', $existingCols, true)) {
            $clauses[] = "ADD COLUMN `color_secundario` VARCHAR(20) NOT NULL DEFAULT '#334155' AFTER `color_primario`";
        }
        if (!in_array('color_accent', $existingCols, true)) {
            $clauses[] = "ADD COLUMN `color_accent` VARCHAR(20) NOT NULL DEFAULT '#2563eb' AFTER `color_secundario`";
        }
        if (!in_array('sidebar_bg', $existingCols, true)) {
            $clauses[] = "ADD COLUMN `sidebar_bg` VARCHAR(20) NOT NULL DEFAULT '#0f172a' AFTER `color_accent`";
        }

        if (!empty($clauses)) {
            $sql = "ALTER TABLE `empresas` " . implode(', ', $clauses);
            $pdo->exec($sql);
        }
    }
};
