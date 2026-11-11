<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 030: Actualización de permisos de Empleados para el rol Ventas.
 *
 * Otorga permisos operativos sobre el personal al rol `ventas`:
 * - empleados.crear       (Crear nuevos empleados)
 * - empleados.editar      (Modificar datos y activar/desactivar empleados)
 * - empleados.movimientos (Registrar adelantos de sueldo y tardanzas)
 *
 * Mantiene estrictamente bloqueado el permiso de eliminación (empleados.eliminar).
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Ampliación operativa de Empleados para Ventas';
    }

    public function getDescription(): string
    {
        return 'Permite al rol ventas crear, editar y registrar adelantos/tardanzas de empleados, manteniendo restringida la eliminación.';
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
            'Asignar empleados.crear al rol ventas en rol_permisos',
            'Asignar empleados.editar al rol ventas en rol_permisos',
            'Asignar empleados.movimientos al rol ventas en rol_permisos',
            'Garantizar que empleados.eliminar permanezca restringido para ventas',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Operación aditiva e idempotente sobre rol_permisos.',
            'No altera tablas ni datos existentes de empleados.',
            'No otorga permiso empleados.eliminar.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $stmtVentas = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1");
        $ventasRolId = $stmtVentas->fetchColumn();

        if ($ventasRolId !== false) {
            $stmtInsert = $pdo->prepare("
                INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
                SELECT ?, id FROM `permisos` WHERE `codigo` IN ('empleados.crear', 'empleados.editar', 'empleados.movimientos')
            ");
            $stmtInsert->execute([(int)$ventasRolId]);

            // Garantizar explícitamente que no tenga empleados.eliminar
            $stmtRemoveDelete = $pdo->prepare("
                DELETE FROM `rol_permisos`
                WHERE `rol_id` = ? AND `permiso_id` IN (
                    SELECT id FROM `permisos` WHERE `codigo` = 'empleados.eliminar'
                )
            ");
            $stmtRemoveDelete->execute([(int)$ventasRolId]);
        }
    }

    public function down(PDO $pdo): void
    {
        $stmtVentas = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1");
        $ventasRolId = $stmtVentas->fetchColumn();

        if ($ventasRolId !== false) {
            $stmtDelete = $pdo->prepare("
                DELETE FROM `rol_permisos`
                WHERE `rol_id` = ? AND `permiso_id` IN (
                    SELECT id FROM `permisos` WHERE `codigo` IN ('empleados.crear', 'empleados.editar', 'empleados.movimientos')
                )
            ");
            $stmtDelete->execute([(int)$ventasRolId]);
        }
    }
};
