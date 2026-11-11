<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 021: Normalización de Snapshots Operativos de Presupuestos (DB v0.7).
 *
 * Normaliza los datos operativos de cliente, obra y empresa desde los blobs JSON
 * (cliente_snapshot_json, obra_snapshot_json, empresa_snapshot_json) hacia columnas SQL tipadas
 * en la tabla `presupuestos`.
 *
 * Preserva intactos todos los blobs JSON originales como respaldo histórico.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. Columnas aditivas en presupuestos
        $pdo->exec("
            ALTER TABLE `presupuestos`
            ADD COLUMN `cliente_nombre` VARCHAR(255) NULL AFTER `cliente_snapshot_json`,
            ADD COLUMN `cliente_razon_social` VARCHAR(255) NULL AFTER `cliente_nombre`,
            ADD COLUMN `cliente_cuit` VARCHAR(50) NULL AFTER `cliente_razon_social`,
            ADD COLUMN `cliente_condicion_fiscal` VARCHAR(100) NULL AFTER `cliente_cuit`,
            ADD COLUMN `cliente_contacto` VARCHAR(150) NULL AFTER `cliente_condicion_fiscal`,
            ADD COLUMN `cliente_telefono` VARCHAR(100) NULL AFTER `cliente_contacto`,
            ADD COLUMN `cliente_email` VARCHAR(150) NULL AFTER `cliente_telefono`,
            ADD COLUMN `cliente_direccion` VARCHAR(255) NULL AFTER `cliente_email`,

            ADD COLUMN `obra_nombre` VARCHAR(255) NULL AFTER `obra_snapshot_json`,
            ADD COLUMN `obra_etapa` VARCHAR(100) NULL AFTER `obra_nombre`,
            ADD COLUMN `obra_direccion` VARCHAR(255) NULL AFTER `obra_etapa`,

            ADD COLUMN `empresa_nombre_fantasia` VARCHAR(150) NULL AFTER `empresa_snapshot_json`,
            ADD COLUMN `empresa_razon_social` VARCHAR(150) NULL AFTER `empresa_nombre_fantasia`,
            ADD COLUMN `empresa_cuit` VARCHAR(25) NULL AFTER `empresa_razon_social`,
            ADD COLUMN `empresa_condicion_iva` VARCHAR(50) NULL AFTER `empresa_cuit`,
            ADD COLUMN `empresa_direccion` VARCHAR(255) NULL AFTER `empresa_condicion_iva`,
            ADD COLUMN `empresa_localidad` VARCHAR(100) NULL AFTER `empresa_direccion`,
            ADD COLUMN `empresa_telefono` VARCHAR(100) NULL AFTER `empresa_localidad`,
            ADD COLUMN `empresa_email` VARCHAR(150) NULL AFTER `empresa_telefono`,
            ADD COLUMN `empresa_web` VARCHAR(150) NULL AFTER `empresa_email`,
            ADD COLUMN `empresa_logo_path` VARCHAR(255) NULL AFTER `empresa_web`
        ");

        // 2. Backfill determinístico desde los snapshots existentes
        $stmt = $pdo->query("
            SELECT `id`, `cliente_snapshot_json`, `obra_snapshot_json`, `empresa_snapshot_json`
            FROM `presupuestos`
            ORDER BY `id` ASC
        ");

        $stmtUpd = $pdo->prepare("
            UPDATE `presupuestos` SET
                `cliente_nombre` = :cliente_nombre,
                `cliente_razon_social` = :cliente_razon_social,
                `cliente_cuit` = :cliente_cuit,
                `cliente_condicion_fiscal` = :cliente_condicion_fiscal,
                `cliente_contacto` = :cliente_contacto,
                `cliente_telefono` = :cliente_telefono,
                `cliente_email` = :cliente_email,
                `cliente_direccion` = :cliente_direccion,

                `obra_nombre` = :obra_nombre,
                `obra_etapa` = :obra_etapa,
                `obra_direccion` = :obra_direccion,

                `empresa_nombre_fantasia` = :empresa_nombre_fantasia,
                `empresa_razon_social` = :empresa_razon_social,
                `empresa_cuit` = :empresa_cuit,
                `empresa_condicion_iva` = :empresa_condicion_iva,
                `empresa_direccion` = :empresa_direccion,
                `empresa_localidad` = :empresa_localidad,
                `empresa_telefono` = :empresa_telefono,
                `empresa_email` = :empresa_email,
                `empresa_web` = :empresa_web,
                `empresa_logo_path` = :empresa_logo_path
            WHERE `id` = :id
        ");

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $cli = !empty($row['cliente_snapshot_json']) ? json_decode((string)$row['cliente_snapshot_json'], true) : [];
            if (!is_array($cli)) {
                $cli = [];
            }

            $obr = !empty($row['obra_snapshot_json']) ? json_decode((string)$row['obra_snapshot_json'], true) : [];
            if (!is_array($obr)) {
                $obr = [];
            }

            $emp = !empty($row['empresa_snapshot_json']) ? json_decode((string)$row['empresa_snapshot_json'], true) : [];
            if (!is_array($emp)) {
                $emp = [];
            }

            // Cliente
            $clienteNombre = isset($cli['nombre']) && trim((string)$cli['nombre']) !== ''
                ? trim((string)$cli['nombre'])
                : (isset($cli['nombre_razon_social']) && trim((string)$cli['nombre_razon_social']) !== ''
                    ? trim((string)$cli['nombre_razon_social'])
                    : null);

            $clienteRazonSocial = isset($cli['razon_social']) && trim((string)$cli['razon_social']) !== ''
                ? trim((string)$cli['razon_social'])
                : (isset($cli['nombre_razon_social']) && trim((string)$cli['nombre_razon_social']) !== ''
                    ? trim((string)$cli['nombre_razon_social'])
                    : null);

            $clienteCuit = isset($cli['cuit_dni']) && trim((string)$cli['cuit_dni']) !== ''
                ? trim((string)$cli['cuit_dni'])
                : (isset($cli['cuit']) && trim((string)$cli['cuit']) !== ''
                    ? trim((string)$cli['cuit'])
                    : null);

            $clienteCondicionFiscal = isset($cli['condicion_fiscal']) && trim((string)$cli['condicion_fiscal']) !== ''
                ? trim((string)$cli['condicion_fiscal'])
                : (isset($cli['condicion_iva']) && trim((string)$cli['condicion_iva']) !== ''
                    ? trim((string)$cli['condicion_iva'])
                    : null);

            $clienteContacto = isset($cli['contacto']) && trim((string)$cli['contacto']) !== ''
                ? trim((string)$cli['contacto'])
                : null;

            $clienteTelefono = isset($cli['telefono']) && trim((string)$cli['telefono']) !== ''
                ? trim((string)$cli['telefono'])
                : null;

            $clienteEmail = isset($cli['email']) && trim((string)$cli['email']) !== ''
                ? trim((string)$cli['email'])
                : null;

            $clienteDireccion = isset($cli['direccion']) && trim((string)$cli['direccion']) !== ''
                ? trim((string)$cli['direccion'])
                : null;

            // Obra
            $obraNombre = isset($obr['nombre']) && trim((string)$obr['nombre']) !== ''
                ? trim((string)$obr['nombre'])
                : null;

            $obraEtapa = isset($obr['etapa']) && trim((string)$obr['etapa']) !== ''
                ? trim((string)$obr['etapa'])
                : null;

            $obraDireccion = isset($obr['direccion_completa']) && trim((string)$obr['direccion_completa']) !== ''
                ? trim((string)$obr['direccion_completa'])
                : (isset($obr['direccion']) && trim((string)$obr['direccion']) !== ''
                    ? trim((string)$obr['direccion'])
                    : null);

            // Empresa / Emisor histórico
            $empresaNombreFantasia = isset($emp['nombre_comercial']) && trim((string)$emp['nombre_comercial']) !== ''
                ? trim((string)$emp['nombre_comercial'])
                : (isset($emp['name']) && trim((string)$emp['name']) !== ''
                    ? trim((string)$emp['name'])
                    : (isset($emp['razon_social']) && trim((string)$emp['razon_social']) !== ''
                        ? trim((string)$emp['razon_social'])
                        : null));

            $empresaRazonSocial = isset($emp['razon_social']) && trim((string)$emp['razon_social']) !== ''
                ? trim((string)$emp['razon_social'])
                : (isset($emp['nombre_comercial']) && trim((string)$emp['nombre_comercial']) !== ''
                    ? trim((string)$emp['nombre_comercial'])
                    : (isset($emp['name']) && trim((string)$emp['name']) !== ''
                        ? trim((string)$emp['name'])
                        : null));

            $empresaCuit = isset($emp['cuit']) && trim((string)$emp['cuit']) !== ''
                ? trim((string)$emp['cuit'])
                : null;

            $empresaCondicionIva = isset($emp['condicion_iva']) && trim((string)$emp['condicion_iva']) !== ''
                ? trim((string)$emp['condicion_iva'])
                : null;

            $empresaDireccion = isset($emp['direccion']) && trim((string)$emp['direccion']) !== ''
                ? trim((string)$emp['direccion'])
                : (isset($emp['address']) && trim((string)$emp['address']) !== ''
                    ? trim((string)$emp['address'])
                    : null);

            $empresaLocalidad = isset($emp['localidad']) && trim((string)$emp['localidad']) !== ''
                ? trim((string)$emp['localidad'])
                : null;

            $empresaTelefono = isset($emp['telefono']) && trim((string)$emp['telefono']) !== ''
                ? trim((string)$emp['telefono'])
                : (isset($emp['phone']) && trim((string)$emp['phone']) !== ''
                    ? trim((string)$emp['phone'])
                    : null);

            $empresaEmail = isset($emp['email']) && trim((string)$emp['email']) !== ''
                ? trim((string)$emp['email'])
                : null;

            $empresaWeb = isset($emp['web']) && trim((string)$emp['web']) !== ''
                ? trim((string)$emp['web'])
                : (isset($emp['website']) && trim((string)$emp['website']) !== ''
                    ? trim((string)$emp['website'])
                    : null);

            $empresaLogoPath = null;
            if (!empty($emp['logo']) && is_string($emp['logo'])) {
                $empresaLogoPath = trim($emp['logo']);
            } elseif (!empty($emp['logo_path']) && is_string($emp['logo_path'])) {
                $empresaLogoPath = trim($emp['logo_path']);
            } elseif (!empty($emp['logo_drawing']['archivo']) && is_string($emp['logo_drawing']['archivo'])) {
                $empresaLogoPath = trim($emp['logo_drawing']['archivo']);
            }

            $stmtUpd->execute([
                'cliente_nombre' => $clienteNombre,
                'cliente_razon_social' => $clienteRazonSocial,
                'cliente_cuit' => $clienteCuit,
                'cliente_condicion_fiscal' => $clienteCondicionFiscal,
                'cliente_contacto' => $clienteContacto,
                'cliente_telefono' => $clienteTelefono,
                'cliente_email' => $clienteEmail,
                'cliente_direccion' => $clienteDireccion,

                'obra_nombre' => $obraNombre,
                'obra_etapa' => $obraEtapa,
                'obra_direccion' => $obraDireccion,

                'empresa_nombre_fantasia' => $empresaNombreFantasia,
                'empresa_razon_social' => $empresaRazonSocial,
                'empresa_cuit' => $empresaCuit,
                'empresa_condicion_iva' => $empresaCondicionIva,
                'empresa_direccion' => $empresaDireccion,
                'empresa_localidad' => $empresaLocalidad,
                'empresa_telefono' => $empresaTelefono,
                'empresa_email' => $empresaEmail,
                'empresa_web' => $empresaWeb,
                'empresa_logo_path' => $empresaLogoPath,

                'id' => $row['id'],
            ]);
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE `presupuestos`
            DROP COLUMN `cliente_nombre`,
            DROP COLUMN `cliente_razon_social`,
            DROP COLUMN `cliente_cuit`,
            DROP COLUMN `cliente_condicion_fiscal`,
            DROP COLUMN `cliente_contacto`,
            DROP COLUMN `cliente_telefono`,
            DROP COLUMN `cliente_email`,
            DROP COLUMN `cliente_direccion`,

            DROP COLUMN `obra_nombre`,
            DROP COLUMN `obra_etapa`,
            DROP COLUMN `obra_direccion`,

            DROP COLUMN `empresa_nombre_fantasia`,
            DROP COLUMN `empresa_razon_social`,
            DROP COLUMN `empresa_cuit`,
            DROP COLUMN `empresa_condicion_iva`,
            DROP COLUMN `empresa_direccion`,
            DROP COLUMN `empresa_localidad`,
            DROP COLUMN `empresa_telefono`,
            DROP COLUMN `empresa_email`,
            DROP COLUMN `empresa_web`,
            DROP COLUMN `empresa_logo_path`
        ");
    }
};
