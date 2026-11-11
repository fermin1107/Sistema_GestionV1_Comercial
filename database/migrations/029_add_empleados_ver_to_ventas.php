<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 029: Asignación de permiso de consulta en Empleados al rol Ventas.
 *
 * Habilita el acceso de solo lectura (empleados.ver) para usuarios con rol `ventas`,
 * permitiendo consultar el listado y fichas sin autorizar modificaciones ni movimientos.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Acceso de solo lectura a Empleados para Ventas';
    }

    public function getDescription(): string
    {
        return 'Asigna el permiso empleados.ver al rol ventas para permitir la consulta del personal sin capacidad de modificación.';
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
            'Asignar permiso empleados.ver al rol ventas en rol_permisos',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Operación aditiva e idempotente sobre rol_permisos.',
            'No altera tablas ni datos de empleados existentes.',
            'No otorga permisos de escritura, edición, eliminación ni registro de movimientos.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $stmtVentas = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1");
        $ventasRolId = $stmtVentas->fetchColumn();

        $stmtPerm = $pdo->query("SELECT id FROM `permisos` WHERE `codigo` = 'empleados.ver' LIMIT 1");
        $permId = $stmtPerm->fetchColumn();

        if ($ventasRolId !== false && $permId !== false) {
            $stmtInsert = $pdo->prepare("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES (?, ?)");
            $stmtInsert->execute([(int)$ventasRolId, (int)$permId]);
        }
    }

    public function down(PDO $pdo): void
    {
        $stmtVentas = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1");
        $ventasRolId = $stmtVentas->fetchColumn();

        $stmtPerm = $pdo->query("SELECT id FROM `permisos` WHERE `codigo` = 'empleados.ver' LIMIT 1");
        $permId = $stmtPerm->fetchColumn();

        if ($ventasRolId !== false && $permId !== false) {
            $stmtDelete = $pdo->prepare("DELETE FROM `rol_permisos` WHERE `rol_id` = ? AND `permiso_id` = ?");
            $stmtDelete->execute([(int)$ventasRolId, (int)$permId]);
        }
    }
};
