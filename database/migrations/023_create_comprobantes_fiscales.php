<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 023: Normalización Arquitectónica de Facturación.
 * 
 * Crea:
 *  - `comprobantes_fiscales` (Entidad fiscal principal, agnóstica del origen)
 *  - `comprobante_items` (Detalle de renglones fiscales con snapshot inmutable)
 *  - `empresa_configuracion_fiscal` (Preparación de parámetros ARCA/AFIP por empresa)
 * 
 * Migra los 3 comprobantes históricos de `presupuesto_facturas` a `comprobantes_fiscales`.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. TABLA PRINCIPAL: comprobantes_fiscales
        $sqlComprobantes = "CREATE TABLE IF NOT EXISTS `comprobantes_fiscales` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            
            -- TRAZABILIDAD HISTÓRICA / LEGACY
            `legacy_source` VARCHAR(50) NULL,
            `legacy_id` VARCHAR(100) NULL,
            
            -- ORIGEN POLIMÓRFICO
            `origen_tipo` ENUM('presupuesto', 'venta', 'manual') NOT NULL DEFAULT 'manual',
            `presupuesto_id` BIGINT UNSIGNED NULL,
            `venta_id` BIGINT UNSIGNED NULL,
            
            -- CLIENTE / RECEPTOR DEL COMPROBANTE
            `cliente_id` BIGINT UNSIGNED NULL,
            `cliente_nombre` VARCHAR(255) NULL,
            `cliente_cuit` VARCHAR(20) NULL,
            `cliente_condicion_iva` VARCHAR(50) NULL,
            
            -- IDENTIFICACIÓN FISCAL
            `tipo_comprobante` VARCHAR(50) NOT NULL DEFAULT 'comprobante_adjunto',
            `letra` CHAR(1) NULL,
            `codigo_afip` INT NULL,
            `punto_venta` INT NULL,
            `numero_comprobante` BIGINT NULL,
            `fecha_emision` DATE NULL,
            `concepto` INT NULL DEFAULT 1,
            
            -- MONEDA Y COTIZACIÓN
            `moneda` VARCHAR(10) NOT NULL DEFAULT 'ARS',
            `cotizacion` DECIMAL(12, 4) NOT NULL DEFAULT 1.0000,
            
            -- TOTALES FISCALES
            `subtotal_neto` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `iva_total` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `otros_tributos` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `total` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            
            -- ESTADOS COMERCIAL Y FISCAL
            `estado_comercial` ENUM('borrador', 'emitido', 'anulado') NOT NULL DEFAULT 'emitido',
            `estado_fiscal` ENUM('no_aplica', 'pendiente', 'autorizado', 'rechazado') NOT NULL DEFAULT 'no_aplica',
            
            -- VINCULACIÓN DE COMPROBANTES (NC / ND / FACTURA DE REFERENCIA)
            `comprobante_asociado_id` BIGINT UNSIGNED NULL,
            
            -- METADATA ARCA / AFIP (PREPARADA, NULLABLE)
            `cae` VARCHAR(20) NULL,
            `cae_vencimiento` DATE NULL,
            `codigo_barras` VARCHAR(100) NULL,
            `qr_data` TEXT NULL,
            `arca_resultado` VARCHAR(20) NULL,
            `arca_motivos_rechazo` TEXT NULL,
            
            -- ALMACENAMIENTO DOCUMENTAL (FILESYSTEM)
            `archivo_path` VARCHAR(500) NOT NULL,
            `xml_path` VARCHAR(500) NULL,
            `nombre_original` VARCHAR(255) NOT NULL,
            `tamanio_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `observacion` TEXT NULL,
            
            -- SNAPSHOTS INMUTABLES
            `cliente_snapshot_json` LONGTEXT NULL,
            `empresa_snapshot_json` LONGTEXT NULL,
            `totales_snapshot_json` LONGTEXT NULL,
            `detalle_snapshot_json` LONGTEXT NULL,
            
            -- AUDITORÍA DE USUARIO
            `usuario_id` BIGINT UNSIGNED NULL,
            `usuario_nombre` VARCHAR(150) NULL,
            
            -- ANULACIÓN
            `anulado_el` DATETIME NULL,
            `anulado_por` VARCHAR(150) NULL,
            `motivo_anulacion` TEXT NULL,
            
            -- AUDITORÍA TEMPORAL
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_comprobante_fiscal_numero` (`empresa_id`, `codigo_afip`, `punto_venta`, `numero_comprobante`),
            UNIQUE KEY `uq_comprobantes_fiscales_legacy` (`legacy_source`, `legacy_id`),
            KEY `idx_comprobante_presupuesto` (`presupuesto_id`),
            KEY `idx_comprobante_venta` (`venta_id`),
            KEY `idx_comprobante_cliente` (`cliente_id`),
            KEY `idx_comprobante_origen` (`origen_tipo`),
            KEY `idx_comprobante_asociado` (`comprobante_asociado_id`),
            KEY `idx_comprobante_estados` (`estado_comercial`, `estado_fiscal`),
            
            CONSTRAINT `fk_comprobante_empresa` FOREIGN KEY (`empresa_id`)
                REFERENCES `empresas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
            CONSTRAINT `fk_comprobante_presupuesto` FOREIGN KEY (`presupuesto_id`)
                REFERENCES `presupuestos` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
            CONSTRAINT `fk_comprobante_venta` FOREIGN KEY (`venta_id`)
                REFERENCES `ventas` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
            CONSTRAINT `fk_comprobante_cliente` FOREIGN KEY (`cliente_id`)
                REFERENCES `clientes` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
            CONSTRAINT `fk_comprobante_asociado` FOREIGN KEY (`comprobante_asociado_id`)
                REFERENCES `comprobantes_fiscales` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sqlComprobantes);

        // 2. TABLA SECUNDARIA: comprobante_items
        $sqlItems = "CREATE TABLE IF NOT EXISTS `comprobante_items` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `comprobante_id` BIGINT UNSIGNED NOT NULL,
            `articulo_id` BIGINT UNSIGNED NULL,
            `orden` INT UNSIGNED NOT NULL DEFAULT 1,
            `codigo` VARCHAR(50) NULL,
            `descripcion` VARCHAR(255) NOT NULL,
            `cantidad` DECIMAL(12, 4) NOT NULL DEFAULT 1.0000,
            `unidad_medida` VARCHAR(20) NOT NULL DEFAULT 'UN',
            `precio_unitario` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `bonificacion_porcentaje` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
            `subtotal_neto` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `alicuota_iva` DECIMAL(5, 2) NOT NULL DEFAULT 21.00,
            `importe_iva` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `total` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            PRIMARY KEY (`id`),
            KEY `idx_comprobante_items_comprobante` (`comprobante_id`),
            KEY `idx_comprobante_items_articulo` (`articulo_id`),
            
            CONSTRAINT `fk_comprobante_items_comprobante` FOREIGN KEY (`comprobante_id`)
                REFERENCES `comprobantes_fiscales` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT `fk_comprobante_items_articulo` FOREIGN KEY (`articulo_id`)
                REFERENCES `articulos` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sqlItems);

        // 3. TABLA DE CONFIGURACIÓN FISCAL: empresa_configuracion_fiscal
        $sqlConfig = "CREATE TABLE IF NOT EXISTS `empresa_configuracion_fiscal` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            `cuit` VARCHAR(20) NOT NULL,
            `ambiente` ENUM('homologacion', 'produccion') NOT NULL DEFAULT 'homologacion',
            `punto_venta` INT UNSIGNED NOT NULL DEFAULT 1,
            `activo` TINYINT(1) NOT NULL DEFAULT 0,
            `certificado_path` VARCHAR(500) NULL,
            `clave_privada_path` VARCHAR(500) NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_empresa_fiscal_punto` (`empresa_id`, `punto_venta`),
            
            CONSTRAINT `fk_empresa_fiscal_empresa` FOREIGN KEY (`empresa_id`)
                REFERENCES `empresas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $pdo->exec($sqlConfig);

        // 4. BACKFILL: MIGRACIÓN DE REGISTROS HISTÓRICOS DESDE presupuesto_facturas
        $tableExists = $pdo->query("SHOW TABLES LIKE 'presupuesto_facturas'")->fetchColumn();
        if ($tableExists) {
            $stmt = $pdo->query("
                SELECT pf.*, p.empresa_id, p.cliente_id, p.subtotal, p.total_calculado,
                       p.cliente_snapshot_json as pto_cliente_snapshot,
                       p.empresa_snapshot_json as pto_empresa_snapshot,
                       c.nombre_razon_social as cliente_nombre, c.documento_numero as cliente_cuit,
                       COALESCE(c.condicion_fiscal, p.iva_condicion) as cliente_condicion_iva
                FROM `presupuesto_facturas` pf
                JOIN `presupuestos` p ON pf.presupuesto_id = p.id
                LEFT JOIN `clientes` c ON p.cliente_id = c.id
                ORDER BY pf.id ASC
            ");
            $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($facturas)) {
                $insertSql = "INSERT INTO `comprobantes_fiscales` (
                    `id`, `empresa_id`, `legacy_source`, `legacy_id`,
                    `origen_tipo`, `presupuesto_id`, `venta_id`,
                    `cliente_id`, `cliente_nombre`, `cliente_cuit`, `cliente_condicion_iva`,
                    `tipo_comprobante`, `letra`, `codigo_afip`, `punto_venta`, `numero_comprobante`,
                    `fecha_emision`, `concepto`, `moneda`, `cotizacion`,
                    `subtotal_neto`, `iva_total`, `otros_tributos`, `total`,
                    `estado_comercial`, `estado_fiscal`, `comprobante_asociado_id`,
                    `cae`, `cae_vencimiento`, `codigo_barras`, `qr_data`, `arca_resultado`, `arca_motivos_rechazo`,
                    `archivo_path`, `xml_path`, `nombre_original`, `tamanio_bytes`, `observacion`,
                    `cliente_snapshot_json`, `empresa_snapshot_json`, `totales_snapshot_json`, `detalle_snapshot_json`,
                    `usuario_id`, `usuario_nombre`, `anulado_el`, `anulado_por`, `motivo_anulacion`,
                    `created_at`, `updated_at`
                ) VALUES (
                    :id, :empresa_id, :legacy_source, :legacy_id,
                    :origen_tipo, :presupuesto_id, :venta_id,
                    :cliente_id, :cliente_nombre, :cliente_cuit, :cliente_condicion_iva,
                    :tipo_comprobante, :letra, :codigo_afip, :punto_venta, :numero_comprobante,
                    :fecha_emision, :concepto, :moneda, :cotizacion,
                    :subtotal_neto, :iva_total, :otros_tributos, :total,
                    :estado_comercial, :estado_fiscal, :comprobante_asociado_id,
                    :cae, :cae_vencimiento, :codigo_barras, :qr_data, :arca_resultado, :arca_motivos_rechazo,
                    :archivo_path, :xml_path, :nombre_original, :tamanio_bytes, :observacion,
                    :cliente_snapshot_json, :empresa_snapshot_json, :totales_snapshot_json, :detalle_snapshot_json,
                    :usuario_id, :usuario_nombre, :anulado_el, :anulado_por, :motivo_anulacion,
                    :created_at, :updated_at
                ) ON DUPLICATE KEY UPDATE `id` = `id`";

                $insertStmt = $pdo->prepare($insertSql);
                $rootPath = dirname(__DIR__, 2);

                foreach ($facturas as $f) {
                    $fullPath = $rootPath . '/' . ltrim($f['archivo_path'], '/\\');
                    $size = file_exists($fullPath) ? (int)filesize($fullPath) : 0;

                    $clienteSnapshot = null;
                    if ($f['cliente_nombre'] !== null) {
                        $clienteSnapshot = json_encode([
                            'id' => $f['cliente_id'],
                            'nombre_razon_social' => $f['cliente_nombre'],
                            'documento_numero' => $f['cliente_cuit'],
                            'iva_condicion' => $f['cliente_condicion_iva'],
                        ], JSON_UNESCAPED_UNICODE);
                    }

                    $insertStmt->execute([
                        ':id' => $f['id'],
                        ':empresa_id' => $f['empresa_id'] ?? 1,
                        ':legacy_source' => $f['legacy_source'],
                        ':legacy_id' => $f['legacy_id'],
                        ':origen_tipo' => 'presupuesto',
                        ':presupuesto_id' => $f['presupuesto_id'],
                        ':venta_id' => null,
                        ':cliente_id' => $f['cliente_id'],
                        ':cliente_nombre' => $f['cliente_nombre'],
                        ':cliente_cuit' => $f['cliente_cuit'],
                        ':cliente_condicion_iva' => $f['cliente_condicion_iva'],
                        ':tipo_comprobante' => 'comprobante_adjunto',
                        ':letra' => null,
                        ':codigo_afip' => 999,
                        ':punto_venta' => null,
                        ':numero_comprobante' => null,
                        ':fecha_emision' => $f['fecha_adjuntado'] ? substr($f['fecha_adjuntado'], 0, 10) : null,
                        ':concepto' => 1,
                        ':moneda' => 'ARS',
                        ':cotizacion' => 1.0000,
                        ':subtotal_neto' => $f['subtotal'] ?? 0.00,
                        ':iva_total' => 0.00,
                        ':otros_tributos' => 0.00,
                        ':total' => $f['total_calculado'] ?? 0.00,
                        ':estado_comercial' => 'emitido',
                        ':estado_fiscal' => 'no_aplica',
                        ':comprobante_asociado_id' => null,
                        ':cae' => null,
                        ':cae_vencimiento' => null,
                        ':codigo_barras' => null,
                        ':qr_data' => null,
                        ':arca_resultado' => null,
                        ':arca_motivos_rechazo' => null,
                        ':archivo_path' => $f['archivo_path'],
                        ':xml_path' => null,
                        ':nombre_original' => $f['nombre_original'],
                        ':tamanio_bytes' => $size,
                        ':observacion' => $f['observacion'],
                        ':cliente_snapshot_json' => !empty($f['pto_cliente_snapshot']) ? $f['pto_cliente_snapshot'] : $clienteSnapshot,
                        ':empresa_snapshot_json' => !empty($f['pto_empresa_snapshot']) ? $f['pto_empresa_snapshot'] : null,
                        ':totales_snapshot_json' => null,
                        ':detalle_snapshot_json' => null,
                        ':usuario_id' => null,
                        ':usuario_nombre' => null,
                        ':anulado_el' => null,
                        ':anulado_por' => null,
                        ':motivo_anulacion' => null,
                        ':created_at' => $f['created_at'],
                        ':updated_at' => $f['updated_at'],
                    ]);
                }
            }
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `empresa_configuracion_fiscal`");
        $pdo->exec("DROP TABLE IF EXISTS `comprobante_items`");
        $pdo->exec("DROP TABLE IF EXISTS `comprobantes_fiscales`");
    }
};
