<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 020: Normalización de Condiciones Comerciales (DB v0.6).
 *
 * Desacopla las condiciones comerciales operativas de los blobs JSON hacia columnas SQL tipadas
 * en `presupuestos` y `empresas`, preservando los JSON originales intactos como respaldo histórico.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. Columnas aditivas en presupuestos
        $pdo->exec("
            ALTER TABLE `presupuestos`
            ADD COLUMN `condiciones_texto_original` TEXT NULL AFTER `condiciones_comerciales_json`,
            ADD COLUMN `condicion_anticipo` VARCHAR(255) NULL AFTER `condiciones_texto_original`,
            ADD COLUMN `condicion_saldo` VARCHAR(255) NULL AFTER `condicion_anticipo`,
            ADD COLUMN `condicion_plazo_entrega` VARCHAR(255) NULL AFTER `condicion_saldo`,
            ADD COLUMN `condicion_validez` VARCHAR(255) NULL AFTER `condicion_plazo_entrega`,
            ADD COLUMN `condicion_clausula_ajuste` TEXT NULL AFTER `condicion_validez`,
            ADD COLUMN `condicion_observaciones` TEXT NULL AFTER `condicion_clausula_ajuste`
        ");

        // 2. Backfill determinístico de presupuestos existentes
        $stmtPres = $pdo->query("SELECT `id`, `condiciones_comerciales_json` FROM `presupuestos`");
        $stmtUpdPres = $pdo->prepare("
            UPDATE `presupuestos` SET
                `condiciones_texto_original` = :texto_original,
                `condicion_anticipo` = :anticipo,
                `condicion_saldo` = :saldo,
                `condicion_plazo_entrega` = :plazo_entrega,
                `condicion_validez` = :validez,
                `condicion_clausula_ajuste` = :clausula_ajuste,
                `condicion_observaciones` = :observaciones
            WHERE `id` = :id
        ");

        while ($row = $stmtPres->fetch(PDO::FETCH_ASSOC)) {
            $json = $row['condiciones_comerciales_json'];
            $data = !empty($json) ? json_decode((string)$json, true) : null;

            $textoOriginal = null;
            $anticipo = null;
            $saldo = null;
            $plazoEntrega = null;
            $validez = null;
            $clausulaAjuste = null;
            $observaciones = null;

            if (is_array($data)) {
                $textoOriginal = isset($data['texto_original']) && trim((string)$data['texto_original']) !== ''
                    ? (string)$data['texto_original']
                    : null;
                $anticipo = isset($data['anticipo']) && trim((string)$data['anticipo']) !== ''
                    ? (string)$data['anticipo']
                    : null;
                $saldo = isset($data['saldo']) && trim((string)$data['saldo']) !== ''
                    ? (string)$data['saldo']
                    : null;
                $plazoEntrega = isset($data['plazo_entrega']) && trim((string)$data['plazo_entrega']) !== ''
                    ? (string)$data['plazo_entrega']
                    : null;
                $validez = isset($data['validez']) && trim((string)$data['validez']) !== ''
                    ? (string)$data['validez']
                    : null;
                $clausulaAjuste = isset($data['clausula_ajuste']) && trim((string)$data['clausula_ajuste']) !== ''
                    ? (string)$data['clausula_ajuste']
                    : null;

                if (isset($data['observaciones'])) {
                    if (is_array($data['observaciones'])) {
                        // Conservar orden y almacenar como texto multilínea sin perder ninguna línea
                        $observaciones = !empty($data['observaciones'])
                            ? implode("\n", $data['observaciones'])
                            : null;
                    } elseif (trim((string)$data['observaciones']) !== '') {
                        $observaciones = (string)$data['observaciones'];
                    }
                }
            }

            $stmtUpdPres->execute([
                'texto_original' => $textoOriginal,
                'anticipo' => $anticipo,
                'saldo' => $saldo,
                'plazo_entrega' => $plazoEntrega,
                'validez' => $validez,
                'clausula_ajuste' => $clausulaAjuste,
                'observaciones' => $observaciones,
                'id' => $row['id'],
            ]);
        }

        // 3. Columnas aditivas en empresas
        $pdo->exec("
            ALTER TABLE `empresas`
            ADD COLUMN `condicion_anticipo_default` VARCHAR(255) NULL AFTER `condiciones_comerciales_default_json`,
            ADD COLUMN `condicion_saldo_default` VARCHAR(255) NULL AFTER `condicion_anticipo_default`,
            ADD COLUMN `condicion_plazo_entrega_default` VARCHAR(255) NULL AFTER `condicion_saldo_default`,
            ADD COLUMN `condicion_validez_default` VARCHAR(255) NULL AFTER `condicion_plazo_entrega_default`,
            ADD COLUMN `condicion_clausula_ajuste_default` TEXT NULL AFTER `condicion_validez_default`,
            ADD COLUMN `condicion_observaciones_default` TEXT NULL AFTER `condicion_clausula_ajuste_default`
        ");

        // 4. Backfill determinístico de empresas existentes
        $stmtEmp = $pdo->query("SELECT `id`, `condiciones_comerciales_default_json` FROM `empresas`");
        $stmtUpdEmp = $pdo->prepare("
            UPDATE `empresas` SET
                `condicion_anticipo_default` = :anticipo,
                `condicion_saldo_default` = :saldo,
                `condicion_plazo_entrega_default` = :plazo_entrega,
                `condicion_validez_default` = :validez,
                `condicion_clausula_ajuste_default` = :clausula_ajuste,
                `condicion_observaciones_default` = :observaciones
            WHERE `id` = :id
        ");

        while ($empRow = $stmtEmp->fetch(PDO::FETCH_ASSOC)) {
            $json = $empRow['condiciones_comerciales_default_json'];
            $data = !empty($json) ? json_decode((string)$json, true) : null;

            $anticipo = null;
            $saldo = null;
            $plazoEntrega = null;
            $validez = null;
            $clausulaAjuste = null;
            $observaciones = null;

            if (is_array($data)) {
                $anticipo = isset($data['anticipo']) && trim((string)$data['anticipo']) !== ''
                    ? (string)$data['anticipo']
                    : null;
                $saldo = isset($data['saldo']) && trim((string)$data['saldo']) !== ''
                    ? (string)$data['saldo']
                    : null;
                $plazoEntrega = isset($data['plazo_entrega']) && trim((string)$data['plazo_entrega']) !== ''
                    ? (string)$data['plazo_entrega']
                    : null;
                $validez = isset($data['validez_oferta']) && trim((string)$data['validez_oferta']) !== ''
                    ? (string)$data['validez_oferta']
                    : (isset($data['validez']) && trim((string)$data['validez']) !== '' ? (string)$data['validez'] : null);
                $clausulaAjuste = isset($data['clausula_ajuste']) && trim((string)$data['clausula_ajuste']) !== ''
                    ? (string)$data['clausula_ajuste']
                    : null;

                if (isset($data['observaciones_default'])) {
                    if (is_array($data['observaciones_default'])) {
                        $observaciones = !empty($data['observaciones_default'])
                            ? implode("\n", $data['observaciones_default'])
                            : null;
                    } elseif (trim((string)$data['observaciones_default']) !== '') {
                        $observaciones = (string)$data['observaciones_default'];
                    }
                }
            }

            $stmtUpdEmp->execute([
                'anticipo' => $anticipo,
                'saldo' => $saldo,
                'plazo_entrega' => $plazoEntrega,
                'validez' => $validez,
                'clausula_ajuste' => $clausulaAjuste,
                'observaciones' => $observaciones,
                'id' => $empRow['id'],
            ]);
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE `presupuestos`
            DROP COLUMN `condicion_observaciones`,
            DROP COLUMN `condicion_clausula_ajuste`,
            DROP COLUMN `condicion_validez`,
            DROP COLUMN `condicion_plazo_entrega`,
            DROP COLUMN `condicion_saldo`,
            DROP COLUMN `condicion_anticipo`,
            DROP COLUMN `condiciones_texto_original`
        ");

        $pdo->exec("
            ALTER TABLE `empresas`
            DROP COLUMN `condicion_observaciones_default`,
            DROP COLUMN `condicion_clausula_ajuste_default`,
            DROP COLUMN `condicion_validez_default`,
            DROP COLUMN `condicion_plazo_entrega_default`,
            DROP COLUMN `condicion_saldo_default`,
            DROP COLUMN `condicion_anticipo_default`
        ");
    }
};
