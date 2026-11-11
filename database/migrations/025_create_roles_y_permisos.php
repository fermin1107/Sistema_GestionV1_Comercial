<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * Migración 025: Creación del Modelo RBAC (Roles, Permisos, Rol_Permisos) y Normalización de Usuarios.
 *
 * Implementa:
 * 1. Tabla `roles` con soporte multiempresa (UNIQUE empresa_id, codigo).
 * 2. Catálogo de `permisos` canónicos del sistema (codigo UNIQUE).
 * 3. Tabla de asociación `rol_permisos`.
 * 4. Incorporación de `empresa_id` y `rol_id` con claves foráneas en `usuarios`.
 * 5. Siembra inicial de roles (admin, ventas, taller, deposito, consulta) y matriz RBAC.
 * 6. Migración sin pérdida de los 2 usuarios actuales (admin -> admin, operador -> ventas).
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. CREAR TABLA roles
        $pdo->exec("CREATE TABLE IF NOT EXISTS `roles` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            `codigo` VARCHAR(50) NOT NULL,
            `nombre` VARCHAR(100) NOT NULL,
            `descripcion` VARCHAR(255) NULL,
            `es_sistema` TINYINT(1) NOT NULL DEFAULT 0,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_roles_empresa_codigo` (`empresa_id`, `codigo`),
            KEY `idx_roles_activo` (`activo`),
            CONSTRAINT `fk_roles_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. CREAR TABLA permisos
        $pdo->exec("CREATE TABLE IF NOT EXISTS `permisos` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `codigo` VARCHAR(80) NOT NULL,
            `modulo` VARCHAR(50) NOT NULL,
            `descripcion` VARCHAR(255) NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_permisos_codigo` (`codigo`),
            KEY `idx_permisos_modulo` (`modulo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 3. CREAR TABLA rol_permisos
        $pdo->exec("CREATE TABLE IF NOT EXISTS `rol_permisos` (
            `rol_id` BIGINT UNSIGNED NOT NULL,
            `permiso_id` BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (`rol_id`, `permiso_id`),
            CONSTRAINT `fk_rol_permisos_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_rol_permisos_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 4. DETERMINAR EMPRESA ACTIVA
        $empresaId = (int)$pdo->query("SELECT id FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        if ($empresaId <= 0) {
            $empresaId = 1;
        }

        // 5. SEMBRAR ROLES INICIALES
        $rolesData = [
            ['codigo' => 'admin',    'nombre' => 'Administrador',         'desc' => 'Control total del sistema y configuración', 'sistema' => 1],
            ['codigo' => 'ventas',   'nombre' => 'Ventas / Recepción',    'desc' => 'Atención comercial, presupuestos y ventas de mostrador', 'sistema' => 1],
            ['codigo' => 'taller',   'nombre' => 'Taller / Producción',   'desc' => 'Operarios de taller, planos, cómputos y etiquetas', 'sistema' => 1],
            ['codigo' => 'deposito', 'nombre' => 'Depósito / Pañol',      'desc' => 'Control de stock físico, inventario y movimientos', 'sistema' => 1],
            ['codigo' => 'consulta', 'nombre' => 'Consulta / Solo Lectura','desc' => 'Acceso de solo lectura a catálogos y reportes', 'sistema' => 1],
        ];

        $stmtRol = $pdo->prepare("INSERT IGNORE INTO `roles` (`empresa_id`, `codigo`, `nombre`, `descripcion`, `es_sistema`, `activo`) VALUES (?, ?, ?, ?, ?, 1)");
        foreach ($rolesData as $r) {
            $stmtRol->execute([$empresaId, $r['codigo'], $r['nombre'], $r['desc'], $r['sistema']]);
        }

        // Obtener IDs de roles insertados
        $stmtGetRoles = $pdo->prepare("SELECT id, codigo FROM `roles` WHERE `empresa_id` = ?");
        $stmtGetRoles->execute([$empresaId]);
        $rolesMap = [];
        while ($row = $stmtGetRoles->fetch(PDO::FETCH_ASSOC)) {
            $rolesMap[$row['codigo']] = (int)$row['id'];
        }

        // 6. SEMBRAR CATÁLOGO DE PERMISOS
        $permisosData = [
            // Clientes
            ['codigo' => 'clientes.ver',        'modulo' => 'clientes',      'desc' => 'Ver listado y detalle de clientes'],
            ['codigo' => 'clientes.crear',      'modulo' => 'clientes',      'desc' => 'Crear nuevos clientes'],
            ['codigo' => 'clientes.editar',     'modulo' => 'clientes',      'desc' => 'Modificar datos de clientes'],
            ['codigo' => 'clientes.eliminar',   'modulo' => 'clientes',      'desc' => 'Eliminar o desactivar clientes'],
            // Presupuestos
            ['codigo' => 'presupuestos.ver',       'modulo' => 'presupuestos',  'desc' => 'Ver presupuestos y cotizaciones'],
            ['codigo' => 'presupuestos.crear',     'modulo' => 'presupuestos',  'desc' => 'Crear e importar presupuestos'],
            ['codigo' => 'presupuestos.editar',    'modulo' => 'presupuestos',  'desc' => 'Modificar tipologías y componentes'],
            ['codigo' => 'presupuestos.confirmar', 'modulo' => 'presupuestos',  'desc' => 'Confirmar presupuestos y pasar a obra'],
            ['codigo' => 'presupuestos.anular',    'modulo' => 'presupuestos',  'desc' => 'Anular presupuestos confirmados'],
            ['codigo' => 'presupuestos.eliminar',  'modulo' => 'presupuestos',  'desc' => 'Eliminar borradores de presupuestos'],
            // Ventas
            ['codigo' => 'ventas.ver',          'modulo' => 'ventas',        'desc' => 'Ver listado de tickets y ventas TPV'],
            ['codigo' => 'ventas.crear',        'modulo' => 'ventas',        'desc' => 'Registrar y cobrar ventas de mostrador'],
            ['codigo' => 'ventas.anular',       'modulo' => 'ventas',        'desc' => 'Anular ventas y reintegrar stock'],
            // Stock
            ['codigo' => 'stock.ver',           'modulo' => 'stock',         'desc' => 'Ver existencias y catálogo de Pañol'],
            ['codigo' => 'stock.movimientos',   'modulo' => 'stock',         'desc' => 'Registrar ingresos y egresos operativos'],
            ['codigo' => 'stock.ajustar',       'modulo' => 'stock',         'desc' => 'Realizar ajustes manuales de inventario'],
            // Facturación
            ['codigo' => 'facturacion.ver',      'modulo' => 'facturacion',   'desc' => 'Ver comprobantes fiscales y adjuntos'],
            ['codigo' => 'facturacion.adjuntar', 'modulo' => 'facturacion',   'desc' => 'Subir comprobantes y asociar facturas'],
            ['codigo' => 'facturacion.eliminar', 'modulo' => 'facturacion',   'desc' => 'Desvincular o anular comprobantes'],
            // Artículos y Precios
            ['codigo' => 'articulos.ver',       'modulo' => 'articulos',     'desc' => 'Ver catálogo de artículos y perfiles'],
            ['codigo' => 'articulos.editar',    'modulo' => 'articulos',     'desc' => 'Crear y editar artículos'],
            ['codigo' => 'precios.modificar',   'modulo' => 'articulos',     'desc' => 'Modificar listas de precios y tarifas'],
            // Configuración y Sistema
            ['codigo' => 'configuracion.ver',   'modulo' => 'configuracion', 'desc' => 'Ver parámetros de la empresa y branding'],
            ['codigo' => 'configuracion.editar','modulo' => 'configuracion', 'desc' => 'Modificar configuración y datos fiscales'],
            ['codigo' => 'usuarios.administrar','modulo' => 'usuarios',      'desc' => 'Administrar usuarios, roles y accesos'],
        ];

        $stmtPerm = $pdo->prepare("INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`) VALUES (?, ?, ?)");
        foreach ($permisosData as $p) {
            $stmtPerm->execute([$p['codigo'], $p['modulo'], $p['desc']]);
        }

        // Obtener IDs de permisos
        $permisosMap = [];
        $stmtGetPerms = $pdo->query("SELECT id, codigo FROM `permisos`");
        while ($row = $stmtGetPerms->fetch(PDO::FETCH_ASSOC)) {
            $permisosMap[$row['codigo']] = (int)$row['id'];
        }

        // 7. SEMBRAR MATRIZ ROL-PERMISOS
        $matrix = [
            'admin' => array_keys($permisosMap), // Todos los 24 permisos
            'ventas' => [
                'clientes.ver', 'clientes.crear', 'clientes.editar',
                'presupuestos.ver', 'presupuestos.crear', 'presupuestos.editar', 'presupuestos.confirmar',
                'ventas.ver', 'ventas.crear',
                'facturacion.ver', 'facturacion.adjuntar',
                'articulos.ver',
            ],
            'taller' => [
                'presupuestos.ver',
                'stock.ver',
                'articulos.ver',
            ],
            'deposito' => [
                'stock.ver',
                'stock.movimientos',
                'stock.ajustar',
                'articulos.ver',
            ],
            'consulta' => [
                'clientes.ver',
                'presupuestos.ver',
                'ventas.ver',
                'stock.ver',
                'facturacion.ver',
                'articulos.ver',
                'configuracion.ver',
            ],
        ];

        $stmtRolPerm = $pdo->prepare("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES (?, ?)");
        foreach ($matrix as $rolCod => $codigosPermisos) {
            if (!isset($rolesMap[$rolCod])) {
                continue;
            }
            $rolId = $rolesMap[$rolCod];
            foreach ($codigosPermisos as $pCod) {
                if (isset($permisosMap[$pCod])) {
                    $stmtRolPerm->execute([$rolId, $permisosMap[$pCod]]);
                }
            }
        }

        // 8. ALTER TABLA usuarios: AGREGAR empresa_id Y rol_id
        $cols = $pdo->query("SHOW COLUMNS FROM `usuarios`")->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('empresa_id', $cols, true)) {
            $pdo->exec("ALTER TABLE `usuarios` ADD COLUMN `empresa_id` BIGINT UNSIGNED NULL AFTER `legacy_id`");
        }

        if (!in_array('rol_id', $cols, true)) {
            $pdo->exec("ALTER TABLE `usuarios` ADD COLUMN `rol_id` BIGINT UNSIGNED NULL AFTER `rol`");
        }

        // 9. MIGRAR USUARIOS EXISTENTES
        $adminRolId = $rolesMap['admin'] ?? 1;
        $ventasRolId = $rolesMap['ventas'] ?? 2;

        // Asignar empresa_id a todos
        $pdo->exec("UPDATE `usuarios` SET `empresa_id` = {$empresaId} WHERE `empresa_id` IS NULL");

        // Asignar rol_id según su estado actual
        $pdo->exec("UPDATE `usuarios` SET `rol_id` = {$adminRolId} WHERE `rol` = 'admin' OR `usuario` = 'admin'");
        $pdo->exec("UPDATE `usuarios` SET `rol_id` = {$ventasRolId} WHERE (`rol` != 'admin' AND `usuario` != 'admin') OR `usuario` = 'ventas'");

        // Fallback de seguridad si alguno quedó NULL
        $pdo->exec("UPDATE `usuarios` SET `rol_id` = {$ventasRolId} WHERE `rol_id` IS NULL");

        // 10. RESTRICCIONES NOT NULL E ÍNDICES EN usuarios
        $pdo->exec("ALTER TABLE `usuarios` MODIFY COLUMN `empresa_id` BIGINT UNSIGNED NOT NULL");
        $pdo->exec("ALTER TABLE `usuarios` MODIFY COLUMN `rol_id` BIGINT UNSIGNED NOT NULL");

        // Agregar claves foráneas e índices si no existen
        $indexes = $pdo->query("SHOW INDEX FROM `usuarios`")->fetchAll(PDO::FETCH_ASSOC);
        $idxNames = array_column($indexes, 'Key_name');

        if (!in_array('idx_usuarios_empresa', $idxNames, true)) {
            $pdo->exec("ALTER TABLE `usuarios` ADD KEY `idx_usuarios_empresa` (`empresa_id`)");
        }
        if (!in_array('idx_usuarios_rol_id', $idxNames, true)) {
            $pdo->exec("ALTER TABLE `usuarios` ADD KEY `idx_usuarios_rol_id` (`rol_id`)");
        }

        // FKs
        $fks = $pdo->query("
            SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND REFERENCED_TABLE_NAME IS NOT NULL
        ")->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('fk_usuarios_empresa', $fks, true)) {
            $pdo->exec("ALTER TABLE `usuarios` ADD CONSTRAINT `fk_usuarios_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE RESTRICT");
        }
        if (!in_array('fk_usuarios_rol_ref', $fks, true)) {
            $pdo->exec("ALTER TABLE `usuarios` ADD CONSTRAINT `fk_usuarios_rol_ref` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT");
        }
    }

    public function down(PDO $pdo): void
    {
        // Revertir FKs de usuarios
        try {
            $pdo->exec("ALTER TABLE `usuarios` DROP FOREIGN KEY `fk_usuarios_rol_ref`");
        } catch (\Throwable $e) {}
        try {
            $pdo->exec("ALTER TABLE `usuarios` DROP FOREIGN KEY `fk_usuarios_empresa`");
        } catch (\Throwable $e) {}

        // Dropear columnas
        try {
            $pdo->exec("ALTER TABLE `usuarios` DROP COLUMN `rol_id`");
        } catch (\Throwable $e) {}
        try {
            $pdo->exec("ALTER TABLE `usuarios` DROP COLUMN `empresa_id`");
        } catch (\Throwable $e) {}

        // Dropear tablas RBAC
        $pdo->exec("DROP TABLE IF EXISTS `rol_permisos`");
        $pdo->exec("DROP TABLE IF EXISTS `permisos`");
        $pdo->exec("DROP TABLE IF EXISTS `roles`");
    }
};
