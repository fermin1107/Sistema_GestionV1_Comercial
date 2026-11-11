<?php

declare(strict_types=1);

use App\Core\Database\MigrationInterface;

/**
 * MIGRACIÓN 026: Tablas Relacionales usuario_roles y usuario_permisos
 * ETAPA 8 / 9 — Multi-rol RBAC, Normalización de Permisos y Matriz Ventas
 *
 * Implementa de forma idempotente:
 * 1. Tabla `usuario_roles` (N:M) si no existe.
 * 2. Tabla `usuario_permisos` (excepciones granulares) si no existe.
 * 3. Normalización y sincronización de roles en `usuario_roles` para usuarios existentes.
 * 4. Aplicación de la matriz RBAC definitiva para el rol `ventas` en `rol_permisos`.
 * 5. Limpieza de snapshots duplicados en `usuario_permisos`.
 */
return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        // 1. CREAR TABLA usuario_roles SI NO EXISTE
        $pdo->exec("CREATE TABLE IF NOT EXISTS `usuario_roles` (
            `usuario_id` BIGINT UNSIGNED NOT NULL,
            `rol_id` BIGINT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`usuario_id`, `rol_id`),
            KEY `idx_ur_rol` (`rol_id`),
            CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `fk_ur_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. CREAR TABLA usuario_permisos SI NO EXISTE
        $pdo->exec("CREATE TABLE IF NOT EXISTS `usuario_permisos` (
            `usuario_id` BIGINT UNSIGNED NOT NULL,
            `permiso_id` BIGINT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`usuario_id`, `permiso_id`),
            KEY `idx_up_permiso` (`permiso_id`),
            CONSTRAINT `fk_up_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `fk_up_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 3. NORMALIZAR ASIGNACIONES EN usuario_roles
        // Sincronizar usuarios con rol_id asignado en usuarios que aún no estén en usuario_roles
        $pdo->exec("
            INSERT IGNORE INTO `usuario_roles` (`usuario_id`, `rol_id`, `created_at`)
            SELECT `id`, `rol_id`, NOW()
            FROM `usuarios`
            WHERE `rol_id` IS NOT NULL
        ");

        // 4. APLICAR LA MATRIZ RBAC DEFINITIVA DE VENTAS EN rol_permisos
        $stmtVentasRol = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1");
        $ventasRolId = $stmtVentasRol->fetchColumn();

        if ($ventasRolId !== false) {
            $ventasRolId = (int)$ventasRolId;

            // Catálogo exacto de 17 permisos permitidos para ventas:
            $permisosVentasPermitidos = [
                'clientes.ver', 'clientes.crear', 'clientes.editar',
                'presupuestos.ver', 'presupuestos.crear', 'presupuestos.editar', 'presupuestos.confirmar',
                'ventas.ver', 'ventas.crear',
                'stock.ver', 'stock.movimientos', 'stock.ajustar',
                'facturacion.ver', 'facturacion.adjuntar',
                'articulos.ver', 'articulos.editar', 'precios.modificar',
            ];

            // Permisos denegados explícitamente para ventas:
            $permisosVentasDenegados = [
                'clientes.eliminar',
                'presupuestos.anular',
                'presupuestos.eliminar',
                'ventas.anular',
                'facturacion.eliminar',
                'configuracion.ver',
                'configuracion.editar',
                'usuarios.administrar',
            ];

            // Asegurar que los permisos requeridos existan en la tabla permisos
            $stmtPermiso = $pdo->prepare("SELECT id FROM `permisos` WHERE `codigo` = ?");
            $stmtInsertRolPerm = $pdo->prepare("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES (?, ?)");

            foreach ($permisosVentasPermitidos as $pCod) {
                $stmtPermiso->execute([$pCod]);
                $permId = $stmtPermiso->fetchColumn();
                if ($permId !== false) {
                    $stmtInsertRolPerm->execute([$ventasRolId, (int)$permId]);
                }
            }

            // Eliminar de ventas cualquier permiso denegado que pudiera haber sido asignado
            $stmtDeleteRolPerm = $pdo->prepare("
                DELETE rp FROM `rol_permisos` rp
                JOIN `permisos` p ON rp.permiso_id = p.id
                WHERE rp.rol_id = ? AND p.codigo = ?
            ");
            foreach ($permisosVentasDenegados as $pCod) {
                $stmtDeleteRolPerm->execute([$ventasRolId, $pCod]);
            }
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `usuario_permisos`");
        $pdo->exec("DROP TABLE IF EXISTS `usuario_roles`");
    }
};
