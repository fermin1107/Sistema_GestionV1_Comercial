<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

echo "======================================================================\n";
echo " TEST SUITE: AJUSTE ECONÓMICO — REDONDEO CEIL + CONDICIÓN DE VENTA\n";
echo "======================================================================\n\n";

$repo = new MySqlPresupuestoRepository();

// ======================================================================
// 1. TEST MATEMÁTICO ESPECÍFICO: 7599084.79 -> 7599085
// ======================================================================
echo "1. Probando caso exacto requerido: 7599084.79...\n";

// Caso A: Consumidor final
$pConsumidor = new Presupuesto(
    numero: 'TEST-AJUSTE-CF',
    fechaOriginal: '2026-10-05',
    fechaNormalizada: '2026-10-05',
    cliente: ['nombre' => 'Cliente Test CF'],
    obra: ['nombre' => 'Obra CF'],
    emisor: ['empresa' => 'Murano Proyectos'],
    tipologias: [],
    totales: [
        'subtotal' => 7599084.79,
        'iva_condicion' => 'Consumidor final',
        'alicuota_iva' => 0.21,
    ]
);

assert($pConsumidor->totales['subtotal'] === 7599085.0, "Subtotal debe redondearse hacia arriba con ceil() a 7599085. Obtenido: " . $pConsumidor->totales['subtotal']);
assert($pConsumidor->totales['iva_calculado'] === 0.0, "Consumidor final no debe mostrar IVA adicional. Obtenido: " . $pConsumidor->totales['iva_calculado']);
// Para Consumidor final: total = ceil(7599085 * 1.21) = ceil(9194892.85) = 9194893
assert($pConsumidor->totales['total_calculado'] === 9194893.0, "Consumidor final total debe ser ceil(subtotal * 1.21) = 9194893. Obtenido: " . $pConsumidor->totales['total_calculado']);
echo "   ✓ Consumidor final verificado: subtotal=7599085, iva=0, total=9194893 (ceil 1.21).\n";

// CASO 1 EXIGIDO POR EL USUARIO:
// Subtotal = 7.273.251, Condición = Consumidor final, Total esperado = 8.800.634
$pCaso1Req = new Presupuesto(
    numero: 'TEST-CASO1-REQ',
    fechaOriginal: '2026-10-07',
    fechaNormalizada: '2026-10-07',
    cliente: ['nombre' => 'Cliente Caso 1'],
    obra: ['nombre' => 'Obra Caso 1'],
    emisor: ['empresa' => 'Murano Proyectos'],
    tipologias: [],
    totales: [
        'subtotal' => 7273251,
        'iva_condicion' => 'Consumidor final',
    ]
);
assert($pCaso1Req->totales['subtotal'] === 7273251.0, "Subtotal debe ser 7273251. Obtenido: " . $pCaso1Req->totales['subtotal']);
assert($pCaso1Req->totales['iva_calculado'] === 0.0, "IVA no visible / 0");
assert($pCaso1Req->totales['total_calculado'] === 8800634.0, "CASO 1: Total esperado debe ser 8.800.634. Obtenido: " . $pCaso1Req->totales['total_calculado']);
echo "   ✓ CASO 1 (Usuario) verificado: Subtotal=7.273.251, Condición=Consumidor final, Total esperado=8.800.634.\n";

// Caso B: + IVA (21%)
$pPlusIva = new Presupuesto(
    numero: 'TEST-AJUSTE-IVA',
    fechaOriginal: '2026-10-05',
    fechaNormalizada: '2026-10-05',
    cliente: ['nombre' => 'Cliente Test +IVA'],
    obra: ['nombre' => 'Obra +IVA'],
    emisor: ['empresa' => 'Murano Proyectos'],
    tipologias: [],
    totales: [
        'subtotal' => 7599084.79,
        'iva_condicion' => '+ IVA',
        'alicuota_iva' => 0.21,
    ]
);

// 1. obtener subtotal redondeado hacia arriba: 7599085
assert($pPlusIva->totales['subtotal'] === 7599085.0, "Subtotal base +IVA debe ser 7599085. Obtenido: " . $pPlusIva->totales['subtotal']);
// 2. calcular IVA: 7599085 * 0.21 = 1595807.85
assert(abs($pPlusIva->totales['iva_calculado'] - 1595807.85) < 0.001, "IVA 21% debe ser 1595807.85. Obtenido: " . $pPlusIva->totales['iva_calculado']);
// 3. total calculado: 7599085 + 1595807.85 = 9194892.85 -> ceil() = 9194893
assert($pPlusIva->totales['total_calculado'] === 9194893.0, "TOTAL ESTIMADO +IVA redondeado hacia arriba debe ser 9194893. Obtenido: " . $pPlusIva->totales['total_calculado']);
echo "   ✓ + IVA verificado: subtotal=7599085, iva=1595807.85, total=9194893.\n";

// ======================================================================
// 2. TEST CON TIPOLOGÍAS QUE SUMAN DECIMALES
// ======================================================================
echo "2. Probando recálculo dinámico desde tipologías activas...\n";

$tip1 = new Tipologia(
    codigo: 'A1',
    cantidad: 1,
    tipoAbertura: 'Ventana',
    precioUnitario: 1000.40,
    precioTotal: 1000.40,
    precioTotalOriginal: 1000.40,
    categoriaItem: 'abertura'
);
$tip2 = new Tipologia(
    codigo: 'A2',
    cantidad: 1,
    tipoAbertura: 'Puerta',
    precioUnitario: 2000.20,
    precioTotal: 2000.20,
    precioTotalOriginal: 2000.20,
    categoriaItem: 'abertura'
);
// Suma tipologías = 3000.60 -> ceil = 3001
$pTipologias = new Presupuesto(
    numero: 'TEST-TIPOLOGIAS',
    fechaOriginal: '2026-10-05',
    fechaNormalizada: '2026-10-05',
    cliente: ['nombre' => 'Test Items'],
    obra: ['nombre' => 'Obra Items'],
    emisor: ['empresa' => 'Murano'],
    tipologias: [$tip1, $tip2],
    origen: 'manual',
    totales: [
        'subtotal' => 0.0,
        'iva_condicion' => '+ IVA',
        'alicuota_iva' => 0.21,
    ]
);

assert($pTipologias->totales['subtotal'] === 3001.0, "Subtotal desde tipologías debe redondearse a 3001. Obtenido: " . $pTipologias->totales['subtotal']);
// 3001 * 0.21 = 630.21 -> Total: 3001 + 630.21 = 3631.21 -> ceil = 3632
assert(abs($pTipologias->totales['iva_calculado'] - 630.21) < 0.001, "IVA de 3001 al 21% debe ser 630.21");
assert($pTipologias->totales['total_calculado'] === 3632.0, "Total final debe ser ceil(3631.21) = 3632. Obtenido: " . $pTipologias->totales['total_calculado']);
echo "   ✓ Recálculo desde tipologías con CEIL verificado OK.\n";

// ======================================================================
// 3. TEST DE PERSISTENCIA Y RECARGA (SIMULACIÓN F5)
// ======================================================================
echo "3. Probando persistencia en JSON y recarga tras guardado...\n";

$savedCF = $repo->save($pConsumidor);
assert($savedCF, "Debe guardarse el presupuesto Consumidor Final");

$loadedCF = $repo->getById('TEST-AJUSTE-CF');
assert($loadedCF !== null, "Debe cargarse desde JSON");
assert($loadedCF->totales['subtotal'] === 7599085.0, "Subtotal persistido debe ser 7599085");
assert($loadedCF->totales['iva_calculado'] === 0.0, "IVA persistido debe ser 0");
assert($loadedCF->totales['total_calculado'] === 9194893.0, "Total persistido para CF debe ser 9194893 (ceil 1.21)");

$savedIVA = $repo->save($pPlusIva);
assert($savedIVA, "Debe guardarse el presupuesto + IVA");

$loadedIVA = $repo->getById('TEST-AJUSTE-IVA');
assert($loadedIVA !== null, "Debe cargarse desde JSON");
assert($loadedIVA->totales['subtotal'] === 7599085.0, "Subtotal persistido +IVA debe ser 7599085");
assert(abs($loadedIVA->totales['iva_calculado'] - 1595807.85) < 0.001, "IVA persistido debe ser 1595807.85");
assert($loadedIVA->totales['total_calculado'] === 9194893.0, "Total persistido debe ser 9194893");
echo "   ✓ Persistencia y recarga (F5) verificada con exactitud en ambos casos.\n";

// ======================================================================
// 4. TEST DE VISTAS (EDITOR Y PREVIEW)
// ======================================================================
echo "4. Verificando renderizado de plantillas HTML (Editor y Preview)...\n";

// Renderizar preview para Consumidor Final
ob_start();
$presupuesto = $loadedCF;
$returnUrl = '/presupuestos';
require __DIR__ . '/../Views/preview.php';
$htmlPreviewCF = ob_get_clean();

assert(str_contains($htmlPreviewCF, 'Condición:'), "Preview debe contener label 'Condición:'");
assert(!str_contains($htmlPreviewCF, 'Condición IVA:'), "Preview NO debe contener 'Condición IVA:'");
assert(str_contains($htmlPreviewCF, 'Consumidor final'), "Preview debe mostrar 'Consumidor final'");
assert(str_contains($htmlPreviewCF, '7.599.085'), "Preview debe mostrar Subtotal 7.599.085");
assert(str_contains($htmlPreviewCF, '9.194.893'), "Preview debe mostrar Total Estimado 9.194.893");
assert(!str_contains($htmlPreviewCF, 'IVA Calculado:'), "Preview de Consumidor final NO debe mostrar 'IVA Calculado:'");

// Renderizar preview para + IVA
ob_start();
$presupuesto = $loadedIVA;
$returnUrl = '/presupuestos';
require __DIR__ . '/../Views/preview.php';
$htmlPreviewIVA = ob_get_clean();

assert(str_contains($htmlPreviewIVA, 'Condición:'), "Preview debe contener label 'Condición:'");
assert(str_contains($htmlPreviewIVA, '+ IVA'), "Preview debe mostrar '+ IVA'");
assert(str_contains($htmlPreviewIVA, 'Alícuota IVA:'), "Preview +IVA debe mostrar 'Alícuota IVA:'");
assert(str_contains($htmlPreviewIVA, '21%'), "Preview +IVA debe mostrar 21%");
assert(str_contains($htmlPreviewIVA, '1.595.807,85'), "Preview +IVA debe mostrar IVA 1.595.807,85");
assert(str_contains($htmlPreviewIVA, '9.194.893'), "Preview +IVA debe mostrar total 9.194.893");

// Renderizar editor para verificar labels y opciones
ob_start();
$presupuesto = $loadedCF;
$totales = $loadedCF->totales;
$condiciones = $loadedCF->condiciones;
$saveUrl = '';
$restoreUrl = '';
$confirmUrl = '';
$previewUrl = '';
$company = [];
require __DIR__ . '/../Views/editor.php';
$htmlEditor = ob_get_clean();

assert(str_contains($htmlEditor, '<span>CONDICIÓN</span>'), "Editor debe contener 'CONDICIÓN'");
assert(str_contains($htmlEditor, 'value="Consumidor final"'), "Editor debe contener opción 'Consumidor final'");
assert(str_contains($htmlEditor, 'value="+ IVA"'), "Editor debe contener opción '+ IVA'");

echo "   ✓ Renderizado verificado en Preview y Editor.\n";

// ======================================================================
// 5. CASO A Y CASO B EXACTOS PEDIDOS POR EL USUARIO
// ======================================================================
echo "5. Probando Casos A y B con 10.000.000...\n";

// Caso A: Subtotal 10.000.000, Consumidor final
$pCasoA = new Presupuesto(
    numero: 'TEST-CASO-A',
    fechaOriginal: '2026-10-05',
    fechaNormalizada: '2026-10-05',
    cliente: ['nombre' => 'Caso A'],
    obra: ['nombre' => 'Obra A'],
    emisor: ['empresa' => 'Murano'],
    tipologias: [],
    totales: [
        'subtotal' => 10000000,
        'iva_condicion' => 'Consumidor final',
        'alicuota_iva' => 0.21,
    ]
);
$repo->save($pCasoA);
$pCasoALoaded = $repo->getById('TEST-CASO-A');

ob_start();
$presupuesto = $pCasoALoaded;
$returnUrl = '/presupuestos/TEST-CASO-A';
require __DIR__ . '/../Views/preview.php';
$htmlA = ob_get_clean();

assert(str_contains($htmlA, 'Subtotal:'), "Caso A debe mostrar Subtotal:");
assert(str_contains($htmlA, '10.000.000'), "Caso A debe mostrar 10.000.000");
assert(str_contains($htmlA, 'Condición:'), "Caso A debe mostrar Condición:");
assert(str_contains($htmlA, 'Consumidor final'), "Caso A debe mostrar Consumidor final");
assert(!str_contains($htmlA, 'Alícuota IVA:'), "Caso A NO debe mostrar Alícuota IVA:");
assert(!str_contains($htmlA, 'IVA Calculado:'), "Caso A NO debe mostrar IVA Calculado:");
assert(!str_contains($htmlA, '+ IVA'), "Caso A NO debe mostrar + IVA");
assert(str_contains($htmlA, 'TOTAL ESTIMADO'), "Caso A debe mostrar TOTAL ESTIMADO");
assert(str_contains($htmlA, '12.100.000'), "Caso A debe mostrar Total Estimado 12.100.000 (10.000.000 * 1.21)");
echo "   ✓ Caso A verificado (10.000.000 Consumidor final: sin alícuota, sin IVA, total 12.100.000).\n";

// Caso B: Subtotal 10.000.000, + IVA, 21%
$pCasoB = new Presupuesto(
    numero: 'TEST-CASO-B',
    fechaOriginal: '2026-10-05',
    fechaNormalizada: '2026-10-05',
    cliente: ['nombre' => 'Caso B'],
    obra: ['nombre' => 'Obra B'],
    emisor: ['empresa' => 'Murano'],
    tipologias: [],
    totales: [
        'subtotal' => 10000000,
        'iva_condicion' => '+ IVA',
        'alicuota_iva' => 0.21,
    ]
);
$repo->save($pCasoB);
$pCasoBLoaded = $repo->getById('TEST-CASO-B');

ob_start();
$presupuesto = $pCasoBLoaded;
$returnUrl = '/presupuestos/TEST-CASO-B';
require __DIR__ . '/../Views/preview.php';
$htmlB = ob_get_clean();

assert(str_contains($htmlB, 'Subtotal:'), "Caso B debe mostrar Subtotal:");
assert(str_contains($htmlB, '10.000.000'), "Caso B debe mostrar 10.000.000");
assert(str_contains($htmlB, 'Condición:'), "Caso B debe mostrar Condición:");
assert(str_contains($htmlB, '+ IVA'), "Caso B debe mostrar + IVA");
assert(str_contains($htmlB, 'Alícuota IVA:'), "Caso B debe mostrar Alícuota IVA:");
assert(str_contains($htmlB, '21%'), "Caso B debe mostrar 21%");
assert(str_contains($htmlB, 'IVA Calculado:'), "Caso B debe mostrar IVA Calculado:");
assert(str_contains($htmlB, '2.100.000,00'), "Caso B debe mostrar IVA 2.100.000,00");
assert(str_contains($htmlB, '12.100.000'), "Caso B debe mostrar Total Estimado 12.100.000");
echo "   ✓ Caso B verificado (10.000.000 + IVA: alícuota 21%, IVA 2.100.000, total 12.100.000).\n";

// ======================================================================
// 6. CICLO COMPLETO DE CAMBIO EN EDITOR + PERSISTENCIA (F5) + PREVIEW
// ======================================================================
echo "6. Probando alternancia de condición (+ IVA -> Consumidor final -> + IVA)...\n";

// Cambiar B de + IVA a Consumidor final
$pCasoBLoaded->actualizarCampo('iva_condicion', 'Consumidor final');
$pCasoBLoaded->recalcularTotales();
$repo->save($pCasoBLoaded);

// F5
$pReloaded1 = $repo->getById('TEST-CASO-B');
assert($pReloaded1->campo('iva_condicion')->getActual() === 'Consumidor final', "Persistencia debe mantener Consumidor final tras F5");
assert($pReloaded1->totales['total_calculado'] === 12100000.0, "Total tras cambio a CF debe ser 12.100.000 (10.000.000 * 1.21)");

ob_start();
$presupuesto = $pReloaded1;
$returnUrl = '/presupuestos/TEST-CASO-B';
require __DIR__ . '/../Views/preview.php';
$htmlReloaded1 = ob_get_clean();

assert(str_contains($htmlReloaded1, 'Consumidor final'), "Preview tras cambio debe decir Consumidor final");
assert(!str_contains($htmlReloaded1, 'Alícuota IVA:'), "Preview tras cambio NO debe tener alícuota");
assert(!str_contains($htmlReloaded1, 'IVA Calculado:'), "Preview tras cambio NO debe tener IVA");
assert(str_contains($htmlReloaded1, '10.000.000'), "Preview tras cambio debe tener Subtotal 10.000.000");
assert(str_contains($htmlReloaded1, '12.100.000'), "Preview tras cambio debe tener Total 12.100.000");

// Cambiar de regreso a + IVA
$pReloaded1->actualizarCampo('iva_condicion', '+ IVA');
$pReloaded1->recalcularTotales();
$repo->save($pReloaded1);

// F5
$pReloaded2 = $repo->getById('TEST-CASO-B');
assert($pReloaded2->campo('iva_condicion')->getActual() === '+ IVA');
assert($pReloaded2->totales['total_calculado'] === 12100000.0);

ob_start();
$presupuesto = $pReloaded2;
$returnUrl = '/presupuestos/TEST-CASO-B';
require __DIR__ . '/../Views/preview.php';
$htmlReloaded2 = ob_get_clean();

assert(str_contains($htmlReloaded2, '+ IVA'));
assert(str_contains($htmlReloaded2, '12.100.000'));
echo "   ✓ Alternancia bidireccional y persistencia tras F5 verificada con éxito.\n";

// ======================================================================
// 7. COMPATIBILIDAD CON CONDICIONES HISTÓRICAS (IVA Incluido / Exento)
// ======================================================================
echo "7. Probando compatibilidad con valores históricos (IVA Incluido y Exento)...\n";

$pHistorico = new Presupuesto(
    numero: 'TEST-HISTORICO',
    fechaOriginal: '2026-10-05',
    fechaNormalizada: '2026-10-05',
    cliente: ['nombre' => 'Histórico'],
    obra: ['nombre' => 'Obra'],
    emisor: ['empresa' => 'Murano'],
    tipologias: [],
    totales: [
        'subtotal' => 5000000,
        'iva_condicion' => 'IVA Incluido',
        'alicuota_iva' => 0.21,
    ]
);
ob_start();
$presupuesto = $pHistorico;
$returnUrl = '/presupuestos/TEST-HISTORICO';
require __DIR__ . '/../Views/preview.php';
$htmlHist = ob_get_clean();

assert(str_contains($htmlHist, 'IVA Incluido'), "Preview debe respetar valor histórico 'IVA Incluido'");
assert(!str_contains($htmlHist, 'Alícuota IVA:'), "Histórico IVA Incluido no debe mostrar alícuota");
assert(!str_contains($htmlHist, 'IVA Calculado:'), "Histórico IVA Incluido no debe mostrar IVA adicional");
assert(str_contains($htmlHist, '5.000.000'), "Histórico IVA Incluido total debe ser precio final 5.000.000");
echo "   ✓ Compatibilidad histórica con precio final verificada OK.\n";

// ======================================================================
// 8. TEST DE RETROCOMPATIBILIDAD CON WINPROJECT HISTÓRICO
// ======================================================================
echo "8. Verificando retrocompatibilidad con presupuestos WinProject históricos...\n";

$pWin = $repo->getById('95298');
if ($pWin !== null) {
    assert($pWin->totales['subtotal'] > 0, "Presupuesto histórico 95298 debe cargar subtotal");
    assert($pWin->totales['total_calculado'] > 0, "Presupuesto histórico 95298 debe cargar total");
    echo "   ✓ WinProject #95298 cargado y totales consistentes.\n";
}

// Limpiar presupuestos temporales de prueba en MySQL
$repo->delete('TEST-AJUSTE-CF');
$repo->delete('TEST-AJUSTE-IVA');
$repo->delete('TEST-CASO-A');
$repo->delete('TEST-CASO-B');

// Limpiar posibles archivos temporales
$pattern = dirname(__DIR__, 3) . '/storage/procesados/*TEST-*';
foreach (glob($pattern) as $f) {
    if (file_exists($f)) unlink($f);
}

echo "\n======================================================================\n";
echo " RESULTADO: 100% PASS - TODOS LOS CÁLCULOS Y REGLAS VERIFICADOS\n";
echo "======================================================================\n";
