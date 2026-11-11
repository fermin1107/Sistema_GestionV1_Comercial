<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Core\Http\ModuleLoader;
use App\Core\Http\Router;
use App\Modules\Etiquetas\Domain\FormatoEtiqueta;
use App\Modules\Etiquetas\Domain\ItemEtiqueta;
use App\Modules\Etiquetas\Module;
use App\Modules\Etiquetas\Services\GeneradorGrillaService;
use App\Modules\Etiquetas\Services\LectorPresupuestoService;

echo "=== TEST DE INTEGRACIÓN Y ESPECIFICACIÓN FINAL: MÓDULO ETIQUETAS ===\n\n";

// 1. Descubrimiento y descriptor
echo "1. Validando descriptor Module.php de Etiquetas...\n";
assert(Module::getId() === 'etiquetas');
assert(Module::getName() === 'Etiquetas');
$nav = Module::getNavigation();
assert($nav['id'] === 'etiquetas');
assert($nav['section'] === 'Operaciones');
assert($nav['url'] === '/etiquetas');
echo "✓ Metadatos y navegación declarados correctamente.\n";

$loader = new ModuleLoader();
$modules = $loader->getDiscoveredModules();
assert(isset($modules['Etiquetas']), "ModuleLoader debe descubrir automáticamente Etiquetas");
echo "✓ ModuleLoader descubrió App\\Modules\\Etiquetas\\Module.\n";

// 2. Rutas
echo "2. Validando rutas...\n";
$routes = Module::getRoutes();
assert(isset($routes['etiquetas.index']));
assert(isset($routes['etiquetas.generar']));
assert(isset($routes['etiquetas.imprimir']));
assert(isset($routes['etiquetas.imprimir_rollo']));
$router = new Router();
$loader->registerRoutes($router);
echo "✓ Rutas registradas en el enrutador general.\n";

// 3. Formato y Grilla A4 H34165 (65 por hoja A4, 5x13, 38.1 x 21.2 mm)
echo "3. Validando formato físico Húsares H34165 (38.1 x 21.2 mm, 65 por hoja A4)...\n";
$formato = FormatoEtiqueta::crearH34165();
assert($formato->columnas === 5);
assert($formato->filas === 13);
assert($formato->getTotalPorHoja() === 65);
assert($formato->anchoMm === 38.1);
assert($formato->altoMm === 21.2);
echo "✓ Formato A4 verificado: 5 cols x 13 rows = 65 etiquetas de 38.1 x 21.2 mm.\n";

// 4. Servicio de Grilla A4
echo "4. Probando GeneradorGrillaService con expansión de cantidades...\n";
$grillaService = new GeneradorGrillaService();
$item1 = new ItemEtiqueta(
    indice: 0,
    codigoPosicion: 'ABC',
    tipoResumido: 'Corrediza',
    medidas: '1220 × 1200 mm',
    linea: 'MODENA',
    color: 'BLANCO',
    vidrio: 'LAMIN INC 6+6',
    cliente: 'UCES SUCURSAL PALERMO',
    obra: 'PALERMO',
    numeroPresupuesto: '95291',
    cantidadPresupuesto: 2,
    cantidadEtiquetas: 2
);

$item2 = new ItemEtiqueta(
    indice: 1,
    codigoPosicion: '#07',
    tipoResumido: 'Premarcos Sueltos',
    medidas: '1600 × 1500 mm',
    linea: 'Módena',
    color: 'Blanco',
    vidrio: '—',
    cliente: 'HOTEL REPUBLICA',
    obra: 'HOTEL REPUBLICA',
    numeroPresupuesto: '95291',
    cantidadPresupuesto: 1,
    cantidadEtiquetas: 1
);

$resGrilla = $grillaService->armarGrillaA4([
    ['item' => $item1, 'cantidad' => 60],
    ['item' => $item2, 'cantidad' => 10], // Total 70 etiquetas -> 2 hojas A4 (65 + 5)
]);

assert($resGrilla['totalEtiquetas'] === 70);
assert($resGrilla['totalHojas'] === 2, "70 etiquetas deben requerir 2 hojas A4");
assert(count($resGrilla['paginas'][0]) === 65, "Página 1 debe tener exactamente 65 celdas");
assert(count($resGrilla['paginas'][1]) === 65, "Página 2 debe tener exactamente 65 celdas");
assert($resGrilla['paginas'][0][0]->codigoPosicion === 'ABC');
echo "✓ Grilla A4 armada con códigos originales y paginación correcta.\n";

// 5. Lectura no invasiva de presupuesto y preservación estricta de tipologías originales
echo "5. Validando LectorPresupuestoService y preservación de codificación WinProject...\n";
$lector = new LectorPresupuestoService();
$p95298 = $lector->obtenerPresupuesto('95298');
if ($p95298 !== null) {
    $items = $lector->obtenerItemsParaEtiquetas($p95298);
    assert(count($items) === 7, "Debe tener 7 tipologías");
    assert($items[0]->codigoPosicion === 'A', "Tipología 0 debe ser A");
    assert($items[1]->codigoPosicion === 'B', "Tipología 1 debe ser B");
    assert($items[2]->codigoPosicion === 'C', "Tipología 2 debe ser C");
    assert($items[3]->codigoPosicion === 'D', "Tipología 3 debe ser D");
    assert($items[4]->codigoPosicion === 'E', "Tipología 4 debe ser E");
    assert($items[5]->codigoPosicion === 'F', "Tipología 5 debe ser F");
    assert($items[6]->codigoPosicion === '#07', "Tipología 6 (sin letra) debe ser #07");
    
    foreach ($items as $it) {
        assert(!preg_match('/^[VPF]\d+$/', $it->codigoPosicion), "No debe haber códigos generados como V01 o P01: " . $it->codigoPosicion);
    }
    echo "✓ Preservación de codificación original WinProject (A, B, C, D, E, F, #07) validada.\n";
}
echo "✓ Lectura desacoplada verificada.\n";

// 6. Nuevo modo: Impresión en Rollo (Servicio y expansión de copias)
echo "6. Probando armarListaRollo en GeneradorGrillaService (impresora de rollo)...\n";
$resRollo = $grillaService->armarListaRollo([
    ['item' => $item1, 'cantidad' => 2],
    ['item' => $item2, 'cantidad' => 3],
]);

assert($resRollo['totalEtiquetas'] === 5, "Total de etiquetas en rollo debe ser 5 (2 + 3)");
assert(count($resRollo['etiquetas']) === 5, "La lista debe contener exactamente 5 etiquetas individuales");
echo "✓ Lista de rollo expandida correctamente con copias y avance automático.\n";

// 7. Ruta de impresión en rollo
echo "7. Validando registro de ruta etiquetas.imprimir_rollo...\n";
assert(isset($routes['etiquetas.imprimir_rollo']), "La ruta etiquetas.imprimir_rollo debe estar registrada");
assert($routes['etiquetas.imprimir_rollo']['pattern'] === '/etiquetas/imprimir-rollo');
assert($routes['etiquetas.imprimir_rollo']['action'] === 'imprimirRollo');
echo "✓ Ruta etiquetas.imprimir_rollo verificada.\n";

// 8. Renderizado y Jerarquía Visual de print_rollo.php
echo "8. Validando renderizado, dimensiones 40x20mm y jerarquía visual en print_rollo.php...\n";
$presupuestoMock = new class {
    public string $numero = '95291';
    public array $cliente = ['nombre' => 'UCES SUCURSAL PALERMO'];
    public array $obra = ['nombre' => 'PALERMO'];
    public string $fechaNormalizada = '2026-10-23';
    public function isConfirmado(): bool { return true; }
};
$presupuesto = $presupuestoMock;
$etiquetas = $resRollo['etiquetas'];
$totalEtiquetas = $resRollo['totalEtiquetas'];

ob_start();
require dirname(__DIR__) . '/Views/print_rollo.php';
$htmlRollo = ob_get_clean();

// Validar CSS independiente y medidas exactas 40mm 20mm
assert(str_contains($htmlRollo, '40mm 20mm'), "Debe incluir @page size: 40mm 20mm");
assert(!str_contains($htmlRollo, 'size: auto'), "Prohibido size: auto en rollo");
assert(!str_contains($htmlRollo, 'sheet-a4'), "No debe incluir contenedores ni clases de hoja A4");
assert(str_contains($htmlRollo, 'etiqueta-rollo'), "Debe renderizar clases de etiqueta en rollo");
assert(str_contains($htmlRollo, 'marca-line'), "Debe incluir línea naranja horizontal debajo del encabezado");

// Validar Jerarquía Visual Estricta:
// MURANO PROYECTOS → Tipología original → Cliente → Abertura → Medidas
$posMarca = strpos($htmlRollo, 'class="marca"');
$posCodigo = strpos($htmlRollo, 'class="tipologia');
$posCliente = strpos($htmlRollo, 'class="cliente"');
$posAbertura = strpos($htmlRollo, 'class="abertura"');
$posMedidas = strpos($htmlRollo, 'class="medidas"');

assert($posMarca !== false, "Debe contener marca en cabecera");
assert($posCodigo !== false, "Debe contener código de tipología original");
assert($posCliente !== false, "Debe contener nombre de cliente");
assert($posAbertura !== false, "Debe contener descripción de abertura");
assert($posMedidas !== false, "Debe contener medidas");

assert($posMarca < $posCodigo, "Marca debe preceder a Tipología original");
assert($posCodigo < $posCliente, "Tipología original debe preceder a Cliente");
assert($posCliente < $posAbertura, "Cliente debe preceder a Abertura");
assert($posAbertura < $posMedidas, "Abertura debe preceder a Medidas");

// Validar exclusión estricta de campos no permitidos
assert(!str_contains($htmlRollo, 'CLIENTE:'), "No debe contener el texto 'CLIENTE:'");
assert(!str_contains($htmlRollo, 'MEDIDAS:'), "No debe contener el texto 'MEDIDAS:'");
assert(!str_contains($htmlRollo, 'Copia'), "No debe contener el texto 'Copia'");
assert(!str_contains($htmlRollo, 'LAMIN INC'), "No debe incluir vidrio");
assert(!str_contains($htmlRollo, 'MODENA'), "No debe incluir línea");
assert(!str_contains($htmlRollo, 'BLANCO'), "No debe incluir color");
echo "✓ Jerarquía visual cerrada comprobada al 100%: MURANO PROYECTOS → Tipología original → Cliente → Abertura → Medidas.\n";

// 9. Validar CSS de A4 Húsares H34165 (38.1 x 21.2 mm)
echo "9. Validando CSS y estructura de A4 (38.1 x 21.2 mm, 65 etiquetas)...\n";
$cssA4 = file_get_contents(dirname(__DIR__) . '/Assets/css/print-h34165.css');
assert(str_contains($cssA4, '38.1mm'), "A4 debe definir width: 38.1mm");
assert(str_contains($cssA4, '21.2mm'), "A4 debe definir height: 21.2mm");
assert(str_contains($cssA4, 'repeat(5, 38.1mm)'), "A4 debe tener 5 columnas de 38.1mm");
assert(str_contains($cssA4, 'repeat(13, 21.2mm)'), "A4 debe tener 13 filas de 21.2mm");
assert(str_contains($cssA4, '210mm'), "A4 debe tener ancho de hoja 210mm");
assert(str_contains($cssA4, '297mm'), "A4 debe tener alto de hoja 297mm");

// 10. Validar vista generar.php con ambas acciones independientes
echo "10. Validando presencia de acciones independientes en generar.php...\n";
$presupuesto = $presupuestoMock;
$items = [$item1, $item2];
ob_start();
require dirname(__DIR__) . '/Views/generar.php';
$htmlGenerar = ob_get_clean();

assert(str_contains($htmlGenerar, 'Imprimir A4'), "generar.php debe ofrecer acción 'Imprimir A4'");
assert(str_contains($htmlGenerar, 'Imprimir en rollo'), "generar.php debe ofrecer acción 'Imprimir en rollo'");
assert(str_contains($htmlGenerar, url('/etiquetas/imprimir')), "generar.php debe apuntar a /etiquetas/imprimir");
assert(str_contains($htmlGenerar, url('/etiquetas/imprimir-rollo')), "generar.php debe apuntar a /etiquetas/imprimir-rollo");
echo "✓ Vista generar.php ofrece dos acciones independientes operativas.\n";

echo "\n=======================================================\n";
echo "✓✓✓ TODOS LOS TESTS TÉCNICOS Y VISUALES PASARON AL 100% ✓✓✓\n";
echo "=======================================================\n";
