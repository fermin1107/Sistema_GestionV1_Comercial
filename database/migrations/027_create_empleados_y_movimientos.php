<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 027: Creación de tablas para el módulo Empleados (V1)
 *
 * Implementa:
 * 1. Tabla `empleados` (entidad base de personal, puesto, sueldo de referencia y contacto).
 * 2. Tabla `empleado_movimientos` (historial inmutable de adelantos e incidencias de tardanzas).
 * 3. Incorporación al catálogo de permisos RBAC (empleados.ver, empleados.crear, empleados.editar, empleados.eliminar, empleados.movimientos) y asignación al rol admin.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Módulo Empleados';
    }

    public function getDescription(): string
    {
        return 'Incorpora la estructura inicial de personal, historial de adelantos de sueldo y control de tardanzas.';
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
            'Crear tabla empleados (datos de personal, puesto, sueldo de referencia y contacto)',
            'Crear tabla empleado_movimientos (historial de adelantos y registro de tardanzas en minutos)',
            'Registrar permisos RBAC del módulo Empleados (ver, crear, editar, eliminar, movimientos) para rol admin',
            'Configurar relaciones e índices necesarios con eliminación en cascada de movimientos',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No modifica datos existentes de Clientes, Presupuestos, Ventas, Stock, Artículos ni Facturación.',
        ];
    }

    public function up(PDO $pdo): void
    {
        // 1. TABLA empleados
        $pdo->exec("CREATE TABLE IF NOT EXISTS `empleados` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `nombre` VARCHAR(150) NOT NULL,
            `puesto` VARCHAR(100) NOT NULL,
            `sueldo_referencia` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `telefono` VARCHAR(50) NULL,
            `fecha_ingreso` DATE NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_empleados_empresa` (`empresa_id`),
            KEY `idx_empleados_activo` (`activo`),
            KEY `idx_empleados_nombre` (`nombre`),
            CONSTRAINT `fk_empleados_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. TABLA empleado_movimientos
        $pdo->exec("CREATE TABLE IF NOT EXISTS `empleado_movimientos` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empleado_id` BIGINT UNSIGNED NOT NULL,
            `tipo` ENUM('adelanto', 'tardanza') NOT NULL,
            `fecha` DATE NOT NULL,
            `importe` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
            `minutos` INT UNSIGNED NOT NULL DEFAULT 0,
            `observacion` TEXT NULL,
            `created_by` VARCHAR(100) NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_movimientos_empleado_fecha` (`empleado_id`, `fecha`),
            KEY `idx_movimientos_tipo_fecha` (`tipo`, `fecha`),
            CONSTRAINT `fk_movimientos_empleado` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 3. SIEMBRA DE PERMISOS RBAC
        $permisos = [
            ['codigo' => 'empleados.ver',         'modulo' => 'empleados', 'desc' => 'Ver listado y ficha de empleados'],
            ['codigo' => 'empleados.crear',       'modulo' => 'empleados', 'desc' => 'Crear nuevos empleados'],
            ['codigo' => 'empleados.editar',      'modulo' => 'empleados', 'desc' => 'Modificar datos de empleados y estado'],
            ['codigo' => 'empleados.eliminar',    'modulo' => 'empleados', 'desc' => 'Eliminar empleados definitivamente'],
            ['codigo' => 'empleados.movimientos', 'modulo' => 'empleados', 'desc' => 'Registrar adelantos y tardanzas de empleados'],
        ];

        $stmtPerm = $pdo->prepare("INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`) VALUES (?, ?, ?)");
        foreach ($permisos as $p) {
            $stmtPerm->execute([$p['codigo'], $p['modulo'], $p['desc']]);
        }

        // Asignar al rol admin
        $stmtAdmin = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'admin' LIMIT 1");
        $adminRolId = $stmtAdmin->fetchColumn();

        if ($adminRolId !== false) {
            $stmtInsertRolPerm = $pdo->prepare("
                INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
                SELECT ?, id FROM `permisos` WHERE `modulo` = 'empleados'
            ");
            $stmtInsertRolPerm->execute([(int)$adminRolId]);
        }
    }

    public function down(PDO $pdo): void
    {
        // 1. Eliminar tablas
        $pdo->exec("DROP TABLE IF EXISTS `empleado_movimientos`");
        $pdo->exec("DROP TABLE IF EXISTS `empleados`");

        // 2. Retirar permisos
        $pdo->exec("DELETE FROM `rol_permisos` WHERE `permiso_id` IN (SELECT id FROM `permisos` WHERE `modulo` = 'empleados')");
        $pdo->exec("DELETE FROM `permisos` WHERE `modulo` = 'empleados'");
    }
};
