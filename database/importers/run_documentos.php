<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Database\Connection;
use Database\Importers\DocumentosImporter;

echo "=======================================================================\n";
echo "   SISTEMA_GESTIONV1 — IMPORTACIÓN FASE C: PRESUPUESTOS + COBROS + FACTURAS [LEGACY ARCHIVADO]\n";
echo "=======================================================================\n\n";

if (!in_array('--force-legacy', $argv ?? [], true)) {
    echo "AVISO: Este script es HISTÓRICO/ARCHIVADO. La migración inicial desde JSON legacy ya concluyó.\n";
    echo "Para ejecutar de manera forzada, use: php database/importers/run_documentos.php --force-legacy\n";
    exit(0);
}

try {
    $pdo = Connection::getPdo();
    $importer = new DocumentosImporter($pdo);
    $results = $importer->importAll();

    // 1. Presupuestos
    $pto = $results['Presupuestos']['presupuestos'];
    echo "DOMINIO: Presupuestos (Cabeceras)\n";
    echo "  - Registros Fuente:      {$pto['fuente']}\n";
    echo "  - Registros Importados:  {$pto['importados']}\n";
    echo "  - Coincidencias/Updates: {$pto['coincidencias']}\n";
    echo "  - Diferencias:           {$pto['diferencias']}\n";
    echo "  - Registros Rechazados:  {$pto['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($pto['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 2. Tipologías
    $tip = $results['Presupuestos']['tipologias'];
    echo "DOMINIO: Presupuesto Tipologías\n";
    echo "  - Registros Fuente:      {$tip['fuente']}\n";
    echo "  - Registros Importados:  {$tip['importados']}\n";
    echo "  - Coincidencias/Updates: {$tip['coincidencias']}\n";
    echo "  - Diferencias:           {$tip['diferencias']}\n";
    echo "  - Registros Rechazados:  {$tip['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($tip['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 3. Componentes
    $cmp = $results['Presupuestos']['componentes'];
    echo "DOMINIO: Presupuesto Componentes\n";
    echo "  - Registros Fuente:      {$cmp['fuente']}\n";
    echo "  - Registros Importados:  {$cmp['importados']}\n";
    echo "  - Coincidencias/Updates: {$cmp['coincidencias']}\n";
    echo "  - Diferencias:           {$cmp['diferencias']}\n";
    echo "  - Registros Rechazados:  {$cmp['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($cmp['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 4. Cobros
    $cob = $results['Presupuestos']['cobros'];
    echo "DOMINIO: Presupuesto Cobros\n";
    echo "  - Registros Fuente:      {$cob['fuente']}\n";
    echo "  - Registros Importados:  {$cob['importados']}\n";
    echo "  - Coincidencias/Updates: {$cob['coincidencias']}\n";
    echo "  - Diferencias:           {$cob['diferencias']}\n";
    echo "  - Registros Rechazados:  {$cob['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($cob['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    // 5. Numerador Presupuestos Manuales
    $num = $results['Presupuestos']['numerador'];
    echo "DOMINIO: Numerador de Presupuestos Manuales (M-xxxx)\n";
    echo "  - Valor Inicial en DB:        {$num['valor_inicial']}\n";
    echo "  - Máximo Manual Importado:    {$num['max_manual_importado']}\n";
    echo "  - Valor Final Numerador:      {$num['valor_final']}\n\n";

    // 6. Facturación
    $fac = $results['Facturas'];
    echo "DOMINIO: Facturación y Comprobantes Fiscales (comprobantes_fiscales)\n";
    echo "  - Registros Fuente:      {$fac['fuente']}\n";
    echo "  - Registros Importados:  {$fac['importados']}\n";
    echo "  - Coincidencias/Updates: {$fac['coincidencias']}\n";
    echo "  - Diferencias:           {$fac['diferencias']}\n";
    echo "  - Registros Rechazados:  {$fac['rechazados']}\n";
    echo "  - Transformaciones:\n";
    foreach ($fac['transformaciones'] as $t) {
        echo "    * {$t}\n";
    }
    echo "\n";

    echo "=======================================================================\n";
    echo "   ¡IMPORTACIÓN FASE C COMPLETADA EXITOSAMENTE SIN ERRORES!\n";
    echo "=======================================================================\n";
} catch (Throwable $e) {
    echo "\n[ERROR FATAL EN IMPORTACIÓN]: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
