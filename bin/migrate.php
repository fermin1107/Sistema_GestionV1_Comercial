<?php

declare(strict_types=1);

/**
 * CLI Runner para Migraciones de Sistema_GestionV1.
 *
 * Uso:
 *   php bin/migrate.php bootstrap   Inicializa únicamente la tabla técnica schema_migrations
 *   php bin/migrate.php status      Muestra el estado e integridad sin aplicar cambios
 *   php bin/migrate.php migrate     Ejecuta las migraciones pendientes
 *   php bin/migrate.php rollback    Revierte el último lote de migraciones
 *   php bin/migrate.php seed        Ejecuta los seeders
 */

require_once __DIR__ . '/../vendor/autoload.php';
if (file_exists(__DIR__ . '/../database/seeders/EmpresaSeeder.php')) {
    require_once __DIR__ . '/../database/seeders/EmpresaSeeder.php';
}

use App\Core\Database\MigrationRunner;
use Database\Seeders\EmpresaSeeder;

$action = $argv[1] ?? 'status';

echo "=== SISTEMA_GESTIONV1 - MOTOR DE MIGRACIONES ===" . PHP_EOL;

try {
    $runner = new MigrationRunner();

    switch ($action) {
        case 'bootstrap':
            echo "Inicializando infraestructura interna (schema_migrations)..." . PHP_EOL;
            $runner->ensureMigrationsTable();
            echo "[OK] Tabla schema_migrations lista en la base de datos." . PHP_EOL;
            break;

        case 'status':
            $statusList = $runner->status();
            echo sprintf(
                "%-28s | %-10s | %-5s | %-18s | %-11s | %s\n",
                "MIGRACIÓN", "ESTADO", "LOTE", "CHECKSUM (SHA-256)", "INTEGRIDAD", "FECHA"
            );
            echo str_repeat("-", 105) . PHP_EOL;
            foreach ($statusList as $item) {
                $shortHash = $item['checksum'] ? substr($item['checksum'], 0, 16) . '...' : '-';
                echo sprintf(
                    "%-28s | %-10s | %-5s | %-18s | %-11s | %s\n",
                    $item['name'],
                    $item['status'],
                    $item['batch'] ?? '-',
                    $shortHash,
                    $item['integrity'],
                    $item['executed_at'] ?? '-'
                );
            }
            break;

        case 'rollback':
            echo "Revirtiendo último lote de migraciones..." . PHP_EOL;
            $rolledBack = $runner->rollback();
            if (empty($rolledBack)) {
                echo "No hay migraciones para revertir." . PHP_EOL;
            } else {
                foreach ($rolledBack as $m) {
                    echo "  [REVOCADA] {$m}" . PHP_EOL;
                }
                echo "Rollback completado con éxito." . PHP_EOL;
            }
            break;

        case 'seed':
            echo "Ejecutando seeders iniciales..." . PHP_EOL;
            (new EmpresaSeeder())->run();
            echo "Seeders ejecutados con éxito." . PHP_EOL;
            break;

        case 'migrate':
            echo "Ejecutando migraciones pendientes..." . PHP_EOL;
            $executed = $runner->migrate();
            if (empty($executed)) {
                echo "Nada para migrar. La base de datos ya está al día." . PHP_EOL;
            } else {
                foreach ($executed as $m) {
                    echo "  [MIGRADA] {$m}" . PHP_EOL;
                }
                echo "Migraciones aplicadas con éxito." . PHP_EOL;
            }
            break;

        default:
            echo "Acción no reconocida. Uso: bootstrap | status | migrate | rollback | seed" . PHP_EOL;
            exit(1);
    }
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

exit(0);
