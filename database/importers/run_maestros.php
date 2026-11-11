<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Database\Connection;
use Database\Importers\MaestrosImporter;

echo "=======================================================\n";
echo "   SISTEMA_GESTIONV1 — IMPORTACIÓN FASE A: MAESTROS [LEGACY ARCHIVADO]\n";
echo "=======================================================\n\n";

if (!in_array('--force-legacy', $argv ?? [], true)) {
    echo "AVISO: Este script es HISTÓRICO/ARCHIVADO. La migración inicial desde JSON legacy ya concluyó.\n";
    echo "Para ejecutar de manera forzada, use: php database/importers/run_maestros.php --force-legacy\n";
    exit(0);
}

try {
    $pdo = Connection::getPdo();
    $importer = new MaestrosImporter($pdo);
    $results = $importer->importAll();

    foreach ($results as $domain => $stats) {
        echo "DOMINIO: {$domain}\n";
        echo "  - Registros Fuente:      {$stats['fuente']}\n";
        echo "  - Registros Importados:  {$stats['importados']}\n";
        echo "  - Coincidencias/Updates: {$stats['coincidencias']}\n";
        echo "  - Diferencias:           {$stats['diferencias']}\n";
        echo "  - Registros Rechazados:  {$stats['rechazados']}\n";
        echo "  - Transformaciones:\n";
        foreach ($stats['transformaciones'] as $t) {
            echo "    * {$t}\n";
        }
        echo "\n";
    }

    echo "Importación de Maestros finalizada con éxito.\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
