<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 028: Creación de tablas para el módulo Caja y Tesorería Diaria (MuranoV2).
 *
 * Implementa:
 * 1. Tabla `cajas` (puntos de venta y cajas físicas multiempresa).
 * 2. Tabla `caja_categorias` (catálogo administrable de ingresos y egresos con protección para categorías de sistema).
 * 3. Tabla `caja_sesiones` (sesiones diarias de apertura, arqueo de efectivo y cierre inmutable).
 * 4. Tabla `caja_movimientos` (libro diario inmutable, trazabilidad polimórfica e idempotencia).
 * 5. Siembra de caja por defecto (id 1) y categorías iniciales comerciales y operativas.
 * 6. Incorporación al catálogo de permisos RBAC y asignación a roles admin y ventas.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Módulo Caja y Tesorería Diaria';
    }

    public function getDescription(): string
    {
        return 'Crea las tablas para cajas físicas, sesiones diarias, categorías protegidas, movimientos inmutables y catálogo RBAC de caja.';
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
            'Crear tabla cajas (puntos de cobro y cajas físicas)',
            'Crear tabla caja_categorias con siembra de ingresos y egresos iniciales protegidos',
            'Crear tabla caja_sesiones con auditoría de saldo inicial, cierre y arqueo',
            'Crear tabla caja_movimientos inmutable con soporte de reversos y trazabilidad polimórfica',
            'Registrar permisos RBAC del módulo Caja y asignación a roles admin y ventas',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No modifica tablas preexistentes ni altera ventas o presupuestos históricos.',
        ];
    }

    public function up(PDO $pdo): void
    {
        // 1. TABLA cajas
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cajas` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `nombre` VARCHAR(100) NOT NULL,
            `descripcion` VARCHAR(255) NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_cajas_empresa` (`empresa_id`),
            CONSTRAINT `fk_cajas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. TABLA caja_categorias
        $pdo->exec("CREATE TABLE IF NOT EXISTS `caja_categorias` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `nombre` VARCHAR(100) NOT NULL,
            `tipo` ENUM('INGRESO', 'EGRESO') NOT NULL,
            `es_sistema` TINYINT(1) NOT NULL DEFAULT 0,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cat_empresa_nombre_tipo` (`empresa_id`, `nombre`, `tipo`),
            KEY `idx_cat_tipo` (`tipo`),
            CONSTRAINT `fk_caja_cat_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 3. TABLA caja_sesiones
        $pdo->exec("CREATE TABLE IF NOT EXISTS `caja_sesiones` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `caja_id` BIGINT UNSIGNED NOT NULL,
            `estado` ENUM('abierta', 'cerrada') NOT NULL DEFAULT 'abierta',
            `fecha_apertura` DATETIME NOT NULL,
            `usuario_apertura_id` BIGINT UNSIGNED NULL,
            `usuario_apertura` VARCHAR(50) NOT NULL DEFAULT 'sistema',
            `saldo_inicial` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `observaciones_apertura` TEXT NULL,
            `fecha_cierre` DATETIME NULL,
            `usuario_cierre_id` BIGINT UNSIGNED NULL,
            `usuario_cierre` VARCHAR(50) NULL,
            `efectivo_teorico` DECIMAL(14, 2) NULL,
            `efectivo_contado` DECIMAL(14, 2) NULL,
            `diferencia` DECIMAL(14, 2) NULL,
            `total_ingresos_efectivo` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `total_egresos_efectivo` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `total_otros_medios` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `observaciones_cierre` TEXT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_cs_caja_estado` (`caja_id`, `estado`),
            KEY `idx_cs_fecha_apertura` (`fecha_apertura`),
            CONSTRAINT `fk_cs_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT,
            CONSTRAINT `fk_cs_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`) ON DELETE RESTRICT,
            CONSTRAINT `fk_cs_usuario_ap` FOREIGN KEY (`usuario_apertura_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_cs_usuario_ci` FOREIGN KEY (`usuario_cierre_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
            CONSTRAINT `chk_cs_saldo_inicial` CHECK (`saldo_inicial` >= 0.00)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 4. TABLA caja_movimientos
        $pdo->exec("CREATE TABLE IF NOT EXISTS `caja_movimientos` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `sesion_id` BIGINT UNSIGNED NOT NULL,
            `fecha_hora` DATETIME NOT NULL,
            `tipo` ENUM('INGRESO', 'EGRESO') NOT NULL,
            `importe` DECIMAL(14, 2) NOT NULL,
            `detalle` VARCHAR(255) NOT NULL,
            `medio_pago` ENUM('efectivo', 'transferencia', 'mercadopago', 'debito', 'credito', 'cheque', 'otro') NOT NULL,
            `categoria_id` BIGINT UNSIGNED NULL,
            `origen_tipo` VARCHAR(50) NOT NULL DEFAULT 'manual',
            `origen_id` VARCHAR(100) NULL,
            `linea_origen` INT UNSIGNED NOT NULL DEFAULT 1,
            `usuario_id` BIGINT UNSIGNED NULL,
            `usuario` VARCHAR(50) NOT NULL DEFAULT 'sistema',
            `observaciones` TEXT NULL,
            `movimiento_reversado_id` BIGINT UNSIGNED NULL,
            `estado` ENUM('valido', 'reversado') NOT NULL DEFAULT 'valido',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_cm_sesion_fecha` (`sesion_id`, `fecha_hora`),
            KEY `idx_cm_medio_tipo` (`medio_pago`, `tipo`),
            KEY `idx_cm_categoria` (`categoria_id`),
            KEY `idx_cm_reversado` (`movimiento_reversado_id`),
            KEY `idx_cm_origen` (`origen_tipo`, `origen_id`),
            UNIQUE KEY `uq_cm_origen_linea` (`origen_tipo`, `origen_id`, `linea_origen`),
            CONSTRAINT `fk_cm_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT,
            CONSTRAINT `fk_cm_sesion` FOREIGN KEY (`sesion_id`) REFERENCES `caja_sesiones` (`id`) ON DELETE RESTRICT,
            CONSTRAINT `fk_cm_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `caja_categorias` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_cm_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_cm_reverso` FOREIGN KEY (`movimiento_reversado_id`) REFERENCES `caja_movimientos` (`id`) ON DELETE RESTRICT,
            CONSTRAINT `chk_cm_importe` CHECK (`importe` > 0.00)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 5. CAJA PRINCIPAL PREEXISTENTE
        $pdo->exec("INSERT IGNORE INTO `cajas` (`id`, `empresa_id`, `nombre`, `descripcion`, `activo`) 
            VALUES (1, 1, 'Caja Principal Mostrador', 'Caja general de atención y mostrador TPV', 1)");

        // 6. SIEMBRA DE CATEGORÍAS PREDEFINIDAS
        $categorias = [
            ['nombre' => 'Venta',               'tipo' => 'INGRESO', 'es_sistema' => 1],
            ['nombre' => 'Cobro cliente',       'tipo' => 'INGRESO', 'es_sistema' => 0],
            ['nombre' => 'Cobro presupuesto',   'tipo' => 'INGRESO', 'es_sistema' => 1],
            ['nombre' => 'Otros ingresos',      'tipo' => 'INGRESO', 'es_sistema' => 0],
            ['nombre' => 'Flete',               'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Insumos',             'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Viáticos',            'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Vale empleado',       'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Retiro',              'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Proveedores',         'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Gastos varios',       'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Reverso / Anulación', 'tipo' => 'EGRESO',  'es_sistema' => 1],
        ];

        $stmtCat = $pdo->prepare("INSERT IGNORE INTO `caja_categorias` (`empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`) VALUES (1, ?, ?, ?, 1)");
        foreach ($categorias as $c) {
            $stmtCat->execute([$c['nombre'], $c['tipo'], $c['es_sistema']]);
        }

        // 7. SIEMBRA DE PERMISOS RBAC
        $permisos = [
            ['codigo' => 'caja.ver',                 'modulo' => 'caja', 'desc' => 'Ver Control Diario y estado de la caja'],
            ['codigo' => 'caja.abrir',               'modulo' => 'caja', 'desc' => 'Abrir sesión diaria y declarar saldo inicial'],
            ['codigo' => 'caja.movimientos.crear',   'modulo' => 'caja', 'desc' => 'Registrar ingresos y egresos manuales'],
            ['codigo' => 'caja.movimientos.reversar','modulo' => 'caja', 'desc' => 'Reversar o anular movimientos manuales'],
            ['codigo' => 'caja.cerrar',              'modulo' => 'caja', 'desc' => 'Realizar arqueo y cerrar sesión de caja'],
            ['codigo' => 'caja.historial.ver',       'modulo' => 'caja', 'desc' => 'Consultar historial de sesiones y arqueos cerrados'],
            ['codigo' => 'caja.administrar',         'modulo' => 'caja', 'desc' => 'Administrar cajas y categorías'],
        ];

        $stmtPerm = $pdo->prepare("INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`) VALUES (?, ?, ?)");
        foreach ($permisos as $p) {
            $stmtPerm->execute([$p['codigo'], $p['modulo'], $p['desc']]);
        }

        // Asignación de permisos al rol admin (todos los de caja)
        $adminRolId = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'admin' LIMIT 1")->fetchColumn();
        if ($adminRolId !== false) {
            $pdo->exec("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
                SELECT {$adminRolId}, id FROM `permisos` WHERE `modulo` = 'caja'");
        }

        // Asignación de permisos al rol ventas (operativa de caja)
        $ventasRolId = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1")->fetchColumn();
        if ($ventasRolId !== false) {
            $stmtVentas = $pdo->prepare("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
                SELECT ?, id FROM `permisos` WHERE `codigo` IN ('caja.ver', 'caja.abrir', 'caja.movimientos.crear', 'caja.cerrar', 'caja.historial.ver')");
            $stmtVentas->execute([(int)$ventasRolId]);
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `caja_movimientos`");
        $pdo->exec("DROP TABLE IF EXISTS `caja_sesiones`");
        $pdo->exec("DROP TABLE IF EXISTS `caja_categorias`");
        $pdo->exec("DROP TABLE IF EXISTS `cajas`");
        $pdo->exec("DELETE FROM `rol_permisos` WHERE `permiso_id` IN (SELECT id FROM `permisos` WHERE `modulo` = 'caja')");
        $pdo->exec("DELETE FROM `permisos` WHERE `modulo` = 'caja'");
    }
};
