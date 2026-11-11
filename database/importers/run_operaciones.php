<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Database\Connection;
use Database\Importers\OperacionesImporter;

echo "=======================================================\n";
echo "   SISTEMA_GESTIONV1 — IMPORTACIÓN FASE B: STOCK + VENTAS [LEGACY ARCHIVADO]\n";
echo "=======================================================\n\n";

if (!in_array('--force-legacy', $argv ?? [], true)) {
    echo "AVISO: Este script es HISTÓRICO/ARCHIVADO. La migración inicial desde JSON legacy ya concluyó.\n";
    echo "Para ejecutar de manera forzada, use: php database/importers/run_operaciones.php --force-legacy\n";
    exit(0);
}

try {
    $pdo = Connection::getPdo();
    $importer = new OperacionesImporter($pdo);
    $results = $importer->importAll();

    // 1. Stock Items
    $stkItems = $results['Stock']['items'];
    echo "DOMINIO: Stock Items\n";
    echo "  - Registros Fuente:      {$stkItems['fuente']}\n";
    echo "  - Registros Importados:  {$stkItems['importados']}\n";
    echo "  - Coincidencias/Updates: {$stkItems['coincidencias']}\n";
    echo "  - Diferencias:           {$stkItems['diferencias']}\n";
    echo "  - Registros Rechazados:  {$stkItems['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($stkItems['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 2. Stock Movimientos
    $stkMov = $results['Stock']['movimientos'];
    echo "DOMINIO: Stock Movimientos\n";
    echo "  - Registros Fuente:      {$stkMov['fuente']}\n";
    echo "  - Registros Importados:  {$stkMov['importados']}\n";
    echo "  - Coincidencias/Updates: {$stkMov['coincidencias']}\n";
    echo "  - Diferencias:           {$stkMov['diferencias']}\n";
    echo "  - Registros Rechazados:  {$stkMov['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($stkMov['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 3. Ventas
    $vtas = $results['Ventas']['ventas'];
    echo "DOMINIO: Ventas (Cabeceras)\n";
    echo "  - Registros Fuente:      {$vtas['fuente']}\n";
    echo "  - Registros Importados:  {$vtas['importados']}\n";
    echo "  - Coincidencias/Updates: {$vtas['coincidencias']}\n";
    echo "  - Diferencias:           {$vtas['diferencias']}\n";
    echo "  - Registros Rechazados:  {$vtas['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($vtas['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 4. Venta Items
    $vItems = $results['Ventas']['items'];
    echo "DOMINIO: Venta Items (Renglones)\n";
    echo "  - Registros Fuente:      {$vItems['fuente']}\n";
    echo "  - Registros Importados:  {$vItems['importados']}\n";
    echo "  - Coincidencias/Updates: {$vItems['coincidencias']}\n";
    echo "  - Diferencias:           {$vItems['diferencias']}\n";
    echo "  - Registros Rechazados:  {$vItems['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($vItems['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 5. Numerador
    $num = $results['Ventas']['numerador'];
    echo "NUMERADOR DE VENTAS (Correlativo Atómico):\n";
    echo "  - Counter JSON:          {$num['counter_json']}\n";
    echo "  - MAX Ticket Ventas:     {$num['max_ticket_ventas']}\n";
    echo "  - Ultimo Ticket Final:   {$num['ultimo_ticket_final']}\n";
    echo "\n";

    echo "Importación de Fase B finalizada con éxito.\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
