<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 041: Estructura Financiera de Ventas y Trazabilidad Comercial (Etapa 2 / Bloque 1).
 *
 * Prepara la base de datos para la integración Cotizador → Presupuestos → Ventas → Caja:
 * - Soporta ventas pagadas, pendientes y parcialmente pagadas con `monto_cobrado` y `saldo_pendiente`.
 * - Incorpora la tabla `venta_cobros` para registrar múltiples cobros por venta vinculados a Caja
 *   y a señas previas de `presupuesto_cobros` sin duplicaciones.
 * - Añade columnas e índices de trazabilidad e idempotencia en `ventas`, `presupuesto_cobros`,
 *   `cotizaciones` y `presupuestos`.
 * - Realiza backfill idempotente de ventas históricas preservando importes, estados y numeración.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Etapa 2 Bloque 1 - Estructura Financiera de Ventas y Cobros';
    }

    public function getDescription(): string
    {
        return 'Agrega tabla venta_cobros, campos financieros/trazabilidad en ventas, soporte para estado parcial y claves de idempotencia sin alterar datos históricos.';
    }

    public function getImpact(): string
    {
        return 'Medio';
    }

    /**
     * @return array<int, string>
     */
    public function getChanges(): array
    {
        return [
            'Ampliar tabla ventas con monto_cobrado, saldo_pendiente, origen_tipo, origen_id, cotizacion_id, presupuesto_id e idempotency_key.',
            'Actualizar restricciones CHECK de ventas para admitir estado_pago parcial, cheque y consistencia entre estado_pago y saldos.',
            'Crear tabla venta_cobros con unicidad por línea, idempotency_key, presupuesto_cobro_id y caja_movimiento_id.',
            'Incorporar columnas de trazabilidad e idempotencia en presupuesto_cobros, cotizaciones y presupuestos.',
            'Ejecutar backfill idempotente de ventas históricas y sus cobros vinculados en venta_cobros.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Totalmente idempotente: comprueba columnas, índices y restricciones antes de modificar estructura.',
            'Compatible con MariaDB y MySQL 8+.',
            'No recalcula precios ni altera numeración o estado de ventas e importes históricos.',
        ];
    }

    public function up(PDO $pdo): void
    {
        // =====================================================================
        // 1. TABLA `ventas`: Columnas financieras, trazabilidad e idempotencia
        // =====================================================================
        if (!$this->columnExists($pdo, 'ventas', 'monto_cobrado')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `monto_cobrado` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `total`");
        }
        if (!$this->columnExists($pdo, 'ventas', 'saldo_pendiente')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `saldo_pendiente` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `monto_cobrado`");
        }
        if (!$this->columnExists($pdo, 'ventas', 'origen_tipo')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `origen_tipo` VARCHAR(30) NOT NULL DEFAULT 'mostrador' AFTER `estado`");
        }
        if (!$this->columnExists($pdo, 'ventas', 'origen_id')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `origen_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `origen_tipo`");
        }
        if (!$this->columnExists($pdo, 'ventas', 'cotizacion_id')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `cotizacion_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `origen_id`");
        }
        if (!$this->columnExists($pdo, 'ventas', 'presupuesto_id')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `presupuesto_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `cotizacion_id`");
        }
        if (!$this->columnExists($pdo, 'ventas', 'idempotency_key')) {
            $pdo->exec("ALTER TABLE `ventas` ADD COLUMN `idempotency_key` VARCHAR(64) DEFAULT NULL AFTER `presupuesto_id`");
        }

        // Backfill financiero para ventas históricas antes de activar CHECK de consistencia
        $pdo->exec(
            "UPDATE `ventas`
             SET `monto_cobrado` = CASE WHEN `estado_pago` = 'pagado' THEN `total` ELSE 0.00 END,
                 `saldo_pendiente` = CASE WHEN `estado` = 'anulada' OR `estado_pago` = 'pagado' THEN 0.00 ELSE `total` END
             WHERE `monto_cobrado` = 0.00 AND `saldo_pendiente` = 0.00 AND `total` > 0.00"
        );

        // Actualizar CHECKs en `ventas` (compatibles con MariaDB)
        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_estado_pago');
        $pdo->exec("ALTER TABLE `ventas` ADD CONSTRAINT `chk_ventas_estado_pago` CHECK (`estado_pago` IN ('pagado','pendiente','parcial'))");

        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_forma_pago');
        $pdo->exec("ALTER TABLE `ventas` ADD CONSTRAINT `chk_ventas_forma_pago` CHECK (`forma_pago` IN ('efectivo','transferencia','debito','credito','mercadopago','cheque','otro'))");

        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_origen_tipo');
        $pdo->exec("ALTER TABLE `ventas` ADD CONSTRAINT `chk_ventas_origen_tipo` CHECK (`origen_tipo` IN ('mostrador','cotizacion','presupuesto'))");

        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_montos_financieros');
        $pdo->exec(
            "ALTER TABLE `ventas`
             ADD CONSTRAINT `chk_ventas_montos_financieros`
             CHECK (
                 `monto_cobrado` >= 0.00
                 AND `saldo_pendiente` >= 0.00
                 AND (`estado_pago` <> 'pagado' OR `saldo_pendiente` = 0.00)
                 AND (`estado_pago` <> 'pendiente' OR `monto_cobrado` = 0.00)
             )"
        );

        // Índices en `ventas`
        if (!$this->indexExists($pdo, 'ventas', 'uq_ventas_idempotency')) {
            $pdo->exec("ALTER TABLE `ventas` ADD UNIQUE KEY `uq_ventas_idempotency` (`empresa_id`, `idempotency_key`)");
        }
        if (!$this->indexExists($pdo, 'ventas', 'idx_ventas_origen')) {
            $pdo->exec("ALTER TABLE `ventas` ADD KEY `idx_ventas_origen` (`origen_tipo`, `origen_id`)");
        }
        if (!$this->indexExists($pdo, 'ventas', 'idx_ventas_cotizacion')) {
            $pdo->exec("ALTER TABLE `ventas` ADD KEY `idx_ventas_cotizacion` (`cotizacion_id`)");
        }
        if (!$this->indexExists($pdo, 'ventas', 'idx_ventas_presupuesto')) {
            $pdo->exec("ALTER TABLE `ventas` ADD KEY `idx_ventas_presupuesto` (`presupuesto_id`)");
        }

        // =====================================================================
        // 2. TABLA `venta_cobros`: Registro granular de pagos por venta
        // =====================================================================
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `venta_cobros` (
                `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `empresa_id` bigint(20) unsigned NOT NULL DEFAULT 1,
                `venta_id` bigint(20) unsigned NOT NULL,
                `linea` int(10) unsigned NOT NULL DEFAULT 1,
                `presupuesto_cobro_id` bigint(20) unsigned DEFAULT NULL,
                `caja_movimiento_id` bigint(20) unsigned DEFAULT NULL,
                `caja_movimiento_reverso_id` bigint(20) unsigned DEFAULT NULL,
                `concepto` varchar(30) NOT NULL DEFAULT 'cobro',
                `importe` decimal(14,2) NOT NULL,
                `medio_pago` varchar(30) NOT NULL DEFAULT 'efectivo',
                `fecha` datetime NOT NULL DEFAULT current_timestamp(),
                `referencia` varchar(100) DEFAULT NULL,
                `observacion` text DEFAULT NULL,
                `estado` enum('valido','anulado') NOT NULL DEFAULT 'valido',
                `idempotency_key` varchar(64) DEFAULT NULL,
                `usuario_id` bigint(20) unsigned DEFAULT NULL,
                `usuario` varchar(100) NOT NULL DEFAULT 'sistema',
                `anulado_el` datetime DEFAULT NULL,
                `anulado_por` varchar(100) DEFAULT NULL,
                `motivo_anulacion` varchar(255) DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_vc_venta_linea` (`venta_id`, `linea`),
                UNIQUE KEY `uq_vc_idempotency` (`venta_id`, `idempotency_key`),
                UNIQUE KEY `uq_vc_presupuesto_cobro` (`presupuesto_cobro_id`),
                UNIQUE KEY `uq_vc_caja_movimiento` (`caja_movimiento_id`),
                KEY `idx_vc_venta_estado` (`venta_id`, `estado`),
                KEY `idx_vc_empresa` (`empresa_id`),
                CONSTRAINT `fk_vc_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `chk_vc_importe` CHECK (`importe` > 0.00),
                CONSTRAINT `chk_vc_concepto` CHECK (`concepto` IN ('inicial','sena_presupuesto','saldo','parcial','cobro')),
                CONSTRAINT `chk_vc_medio_pago` CHECK (`medio_pago` IN ('efectivo','transferencia','mercadopago','debito','credito','cheque','otro'))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Backfill idempotente de cobros para ventas históricas pagadas
        $pdo->exec(
            "INSERT INTO `venta_cobros` (
                `empresa_id`,
                `venta_id`,
                `linea`,
                `caja_movimiento_id`,
                `caja_movimiento_reverso_id`,
                `concepto`,
                `importe`,
                `medio_pago`,
                `fecha`,
                `observacion`,
                `estado`,
                `usuario_id`,
                `usuario`,
                `anulado_el`,
                `anulado_por`,
                `motivo_anulacion`
             )
             SELECT
                v.`empresa_id`,
                v.`id`,
                1,
                (
                    SELECT cm.`id`
                    FROM `caja_movimientos` cm
                    WHERE cm.`empresa_id` = v.`empresa_id`
                      AND cm.`origen_tipo` = 'venta'
                      AND cm.`origen_id` = CAST(v.`id` AS CHAR) COLLATE utf8mb4_unicode_ci
                      AND cm.`linea_origen` = 1
                    LIMIT 1
                ) AS `caja_movimiento_id`,
                (
                    SELECT cmrev.`id`
                    FROM `caja_movimientos` cmrev
                    WHERE cmrev.`empresa_id` = v.`empresa_id`
                      AND cmrev.`origen_tipo` = 'venta_anulacion'
                      AND cmrev.`origen_id` = CAST(v.`id` AS CHAR) COLLATE utf8mb4_unicode_ci
                      AND cmrev.`linea_origen` = 1
                    LIMIT 1
                ) AS `caja_movimiento_reverso_id`,
                'inicial',
                v.`total`,
                CASE
                    WHEN v.`forma_pago` IN ('efectivo','transferencia','mercadopago','debito','credito','cheque','otro')
                        THEN v.`forma_pago`
                    ELSE 'otro'
                END,
                v.`fecha`,
                'Backfill histórico Etapa 2',
                CASE WHEN v.`estado` = 'anulada' THEN 'anulado' ELSE 'valido' END,
                v.`usuario_id`,
                v.`usuario`,
                v.`anulada_el`,
                v.`anulada_por`,
                v.`motivo_anulacion`
             FROM `ventas` v
             WHERE v.`estado_pago` = 'pagado'
               AND v.`total` > 0.00
               AND NOT EXISTS (
                   SELECT 1 FROM `venta_cobros` vc WHERE vc.`venta_id` = v.`id`
               )"
        );

        // =====================================================================
        // 3. TABLA `presupuesto_cobros`: Vínculo único a Caja, reversos e idempotencia
        // =====================================================================
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'caja_movimiento_id')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `caja_movimiento_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `observacion`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'caja_movimiento_reverso_id')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `caja_movimiento_reverso_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `caja_movimiento_id`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'estado')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `estado` ENUM('valido','reversado') NOT NULL DEFAULT 'valido' AFTER `caja_movimiento_reverso_id`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'usuario_id')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `usuario_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `estado`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'usuario')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `usuario` VARCHAR(100) DEFAULT NULL AFTER `usuario_id`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'idempotency_key')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `idempotency_key` VARCHAR(64) DEFAULT NULL AFTER `usuario`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'anulado_el')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `anulado_el` DATETIME DEFAULT NULL AFTER `idempotency_key`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'anulado_por')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `anulado_por` VARCHAR(100) DEFAULT NULL AFTER `anulado_el`");
        }
        if (!$this->columnExists($pdo, 'presupuesto_cobros', 'motivo_anulacion')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD COLUMN `motivo_anulacion` VARCHAR(255) DEFAULT NULL AFTER `anulado_por`");
        }

        if (!$this->indexExists($pdo, 'presupuesto_cobros', 'uq_pc_idempotency')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD UNIQUE KEY `uq_pc_idempotency` (`presupuesto_id`, `idempotency_key`)");
        }
        if (!$this->indexExists($pdo, 'presupuesto_cobros', 'uq_pc_caja_movimiento')) {
            $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD UNIQUE KEY `uq_pc_caja_movimiento` (`caja_movimiento_id`)");
        }

        $this->dropConstraintIfExists($pdo, 'presupuesto_cobros', 'chk_cobros_medio_pago');
        $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD CONSTRAINT `chk_cobros_medio_pago` CHECK (`medio_pago` IN ('transferencia','efectivo','cheque','tarjeta','mercadopago','debito','credito','otro'))");

        // =====================================================================
        // 4. TABLAS `cotizaciones` y `presupuestos`: Trazabilidad comercial
        // =====================================================================
        if (!$this->columnExists($pdo, 'cotizaciones', 'venta_id')) {
            $pdo->exec("ALTER TABLE `cotizaciones` ADD COLUMN `venta_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `presupuesto_id`");
        }
        if (!$this->indexExists($pdo, 'cotizaciones', 'idx_cotizaciones_venta')) {
            $pdo->exec("ALTER TABLE `cotizaciones` ADD KEY `idx_cotizaciones_venta` (`venta_id`)");
        }
        if (!$this->indexExists($pdo, 'cotizaciones', 'idx_cotizaciones_presupuesto')) {
            $pdo->exec("ALTER TABLE `cotizaciones` ADD KEY `idx_cotizaciones_presupuesto` (`presupuesto_id`)");
        }

        if (!$this->columnExists($pdo, 'presupuestos', 'cotizacion_id')) {
            $pdo->exec("ALTER TABLE `presupuestos` ADD COLUMN `cotizacion_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `import_token`");
        }
        if (!$this->columnExists($pdo, 'presupuestos', 'venta_id')) {
            $pdo->exec("ALTER TABLE `presupuestos` ADD COLUMN `venta_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `cotizacion_id`");
        }
        if (!$this->columnExists($pdo, 'presupuestos', 'convertido_el')) {
            $pdo->exec("ALTER TABLE `presupuestos` ADD COLUMN `convertido_el` DATETIME DEFAULT NULL AFTER `venta_id`");
        }
        if (!$this->indexExists($pdo, 'presupuestos', 'uq_presupuestos_cotizacion')) {
            $pdo->exec("ALTER TABLE `presupuestos` ADD UNIQUE KEY `uq_presupuestos_cotizacion` (`cotizacion_id`)");
        }
        if (!$this->indexExists($pdo, 'presupuestos', 'idx_presupuestos_venta')) {
            $pdo->exec("ALTER TABLE `presupuestos` ADD KEY `idx_presupuestos_venta` (`venta_id`)");
        }

        $this->dropConstraintIfExists($pdo, 'presupuestos', 'chk_presupuestos_origen');
        $pdo->exec("ALTER TABLE `presupuestos` ADD CONSTRAINT `chk_presupuestos_origen` CHECK (`origen` IN ('winproject','manual','cotizador'))");
    }

    public function down(PDO $pdo): void
    {
        // Reversión ordenada y segura
        $this->dropConstraintIfExists($pdo, 'presupuestos', 'chk_presupuestos_origen');
        $pdo->exec("ALTER TABLE `presupuestos` ADD CONSTRAINT `chk_presupuestos_origen` CHECK (`origen` IN ('winproject','manual'))");

        foreach (['uq_presupuestos_cotizacion', 'idx_presupuestos_venta'] as $idx) {
            if ($this->indexExists($pdo, 'presupuestos', $idx)) {
                $pdo->exec("ALTER TABLE `presupuestos` DROP INDEX `{$idx}`");
            }
        }
        foreach (['convertido_el', 'venta_id', 'cotizacion_id'] as $col) {
            if ($this->columnExists($pdo, 'presupuestos', $col)) {
                $pdo->exec("ALTER TABLE `presupuestos` DROP COLUMN `{$col}`");
            }
        }

        foreach (['idx_cotizaciones_venta', 'idx_cotizaciones_presupuesto'] as $idx) {
            if ($this->indexExists($pdo, 'cotizaciones', $idx)) {
                $pdo->exec("ALTER TABLE `cotizaciones` DROP INDEX `{$idx}`");
            }
        }
        if ($this->columnExists($pdo, 'cotizaciones', 'venta_id')) {
            $pdo->exec("ALTER TABLE `cotizaciones` DROP COLUMN `venta_id`");
        }

        $this->dropConstraintIfExists($pdo, 'presupuesto_cobros', 'chk_cobros_medio_pago');
        $pdo->exec("ALTER TABLE `presupuesto_cobros` ADD CONSTRAINT `chk_cobros_medio_pago` CHECK (`medio_pago` IN ('transferencia','efectivo','cheque','tarjeta','otro'))");

        foreach (['uq_pc_idempotency', 'uq_pc_caja_movimiento'] as $idx) {
            if ($this->indexExists($pdo, 'presupuesto_cobros', $idx)) {
                $pdo->exec("ALTER TABLE `presupuesto_cobros` DROP INDEX `{$idx}`");
            }
        }
        foreach (['motivo_anulacion', 'anulado_por', 'anulado_el', 'idempotency_key', 'usuario', 'usuario_id', 'estado', 'caja_movimiento_reverso_id', 'caja_movimiento_id'] as $col) {
            if ($this->columnExists($pdo, 'presupuesto_cobros', $col)) {
                $pdo->exec("ALTER TABLE `presupuesto_cobros` DROP COLUMN `{$col}`");
            }
        }

        $pdo->exec("DROP TABLE IF EXISTS `venta_cobros`");

        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_montos_financieros');
        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_origen_tipo');
        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_forma_pago');
        $pdo->exec("ALTER TABLE `ventas` ADD CONSTRAINT `chk_ventas_forma_pago` CHECK (`forma_pago` IN ('efectivo','transferencia','debito','credito','mercadopago','otro'))");

        $this->dropConstraintIfExists($pdo, 'ventas', 'chk_ventas_estado_pago');
        $pdo->exec("ALTER TABLE `ventas` ADD CONSTRAINT `chk_ventas_estado_pago` CHECK (`estado_pago` IN ('pagado','pendiente'))");

        foreach (['uq_ventas_idempotency', 'idx_ventas_origen', 'idx_ventas_cotizacion', 'idx_ventas_presupuesto'] as $idx) {
            if ($this->indexExists($pdo, 'ventas', $idx)) {
                $pdo->exec("ALTER TABLE `ventas` DROP INDEX `{$idx}`");
            }
        }
        foreach (['idempotency_key', 'presupuesto_id', 'cotizacion_id', 'origen_id', 'origen_tipo', 'saldo_pendiente', 'monto_cobrado'] as $col) {
            if ($this->columnExists($pdo, 'ventas', $col)) {
                $pdo->exec("ALTER TABLE `ventas` DROP COLUMN `{$col}`");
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

    private function indexExists(PDO $pdo, string $table, string $indexName): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `information_schema`.`STATISTICS`
             WHERE `TABLE_SCHEMA` = DATABASE()
               AND `TABLE_NAME` = :tbl
               AND `INDEX_NAME` = :idx"
        );
        $stmt->execute(['tbl' => $table, 'idx' => $indexName]);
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
