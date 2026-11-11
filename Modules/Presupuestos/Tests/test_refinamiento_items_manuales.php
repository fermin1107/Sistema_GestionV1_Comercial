<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use App\Modules\Presupuestos\Domain\Componente;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

echo "======================================================================\n";
echo " TEST SUITE: REFINAMIENTO DE ÍTEMS MANUALES (7 CATEGORÍAS & CAMPOS)\n";
echo "======================================================================\n\n";

$presupuestoRepo = new MySqlPresupuestoRepository();
$testNum = 'M-TEST-REFIN';


// -----------------------------------------------------------------------------
// 1. PREMARCO INDEPENDIENTE (CON MEDIDAS, CON PRECIO DIRECTO, CON ACCESORIO)
// -----------------------------------------------------------------------------
echo "1. Probando premarco como ítem independiente con medidas, precio directo y accesorio...\n";

$premarco = new Tipologia(
    codigo: 'PREM-01',
    cantidad: 2,
    descripcionOriginal: 'Premarco Aluminio Tubular',
    tipoItem: 'Premarco Aluminio',
    anchoOriginal: '1500',
    altoOriginal: '1200',
    color: 'Natural',
    linea: 'Módena',
    precioUnitario: 35000.0,
    precioTotal: 70000.0,
    categoriaItem: 'premarco',
    precioUnitarioBase: 35000.0
);

assert($premarco->categoriaItem === 'premarco', "La categoría debe ser 'premarco'");
assert($premarco->esPremarco() === true, "esPremarco() debe ser true");
assert($premarco->anchoNormalizado === 1.5, "Ancho normalizado debe ser 1.5 m");
assert($premarco->altoNormalizado === 1.2, "Alto normalizado debe ser 1.2 m");
assert($premarco->precioUnitarioBase === 35000.0, "Precio unitario base directo debe ser 35000.0");
assert(count($premarco->getComponentesBase()) === 0, "Premarco NO debe tener componentes base");

// Agregar accesorio a Premarco
$premarco->agregarComponente(new Componente(
    nombre: 'Grampas de amure',
    cantidadPorItem: 4.0,
    precioUnitario: 500.0,
    subtotal: 4000.0,
    origen: 'manual'
));

assert(count($premarco->getComponentesAccesorios()) === 1, "Premarco debe permitir accesorios");
assert(array_values($premarco->getComponentesAccesorios())[0]->nombre === 'Grampas de amure', "El accesorio debe llamarse 'Grampas de amure'");

// Recalcular precios desde componentes para premarco (precio direct + accesorios)
// Precio accesorio total = 4 * 500 * 2 = 4000. Unitario por tipología = 2000.
// Unitario total = 35000 + 2000 = 37000. Total = 37000 * 2 = 74000.
$premarco->recalcularPreciosDesdeComponentes();
assert($premarco->precioUnitario === 37000.0, "Precio unitario con accesorio debe ser 37000.0, obtenido: " . $premarco->precioUnitario);
assert($premarco->precioTotal === 74000.0, "Precio total debe ser 74000.0, obtenido: " . $premarco->precioTotal);
echo "  -> Premarco independiente verificado OK.\n";

// -----------------------------------------------------------------------------
// 2. COMPONENTES BASE NULOS EN NO-ABERTURAS (VIDRIO, ESPEJO, MOSQUITERO, PREMARCO, ACCESORIO, SERVICIO)
// -----------------------------------------------------------------------------
echo "2. Probando ausencia de componentes base en categorías no-abertura...\n";

$noAberturaCategorias = ['vidrio', 'espejo', 'mosquitero', 'premarco', 'accesorio', 'servicio'];
foreach ($noAberturaCategorias as $cat) {
    $item = new Tipologia(
        codigo: strtoupper(substr($cat, 0, 4)) . '-01',
        cantidad: 1,
        descripcionOriginal: "Item Test $cat",
        precioUnitario: 15000.0,
        precioTotal: 15000.0,
        categoriaItem: $cat,
        precioUnitarioBase: 15000.0
    );

    // Intentar agregar componente base artificial
    $item->agregarComponente(new Componente(
        nombre: 'Carpintería',
        subtotal: 10000.0,
        origen: 'manual'
    ));
    $item->agregarComponente(new Componente(
        nombre: 'Vidrio',
        subtotal: 5000.0,
        origen: 'manual'
    ));

    // fromArray limpia componentes base para no-abertura
    $arr = $item->toArray();
    $restored = Tipologia::fromArray($arr);
    assert(count($restored->getComponentesBase()) === 0, "Categoría '$cat' no debe tener componentes base tras fromArray");
    assert($restored->precioUnitarioBase === 15000.0, "Categoría '$cat' debe conservar precioUnitarioBase");
}
echo "  -> Ausencia de componentes base en no-aberturas verificada OK.\n";

// -----------------------------------------------------------------------------
// 3. ABERTURA MANTIENE CARPINTERÍA + VIDRIO
// -----------------------------------------------------------------------------
echo "3. Probando que abertura mantiene Carpintería + Vidrio como desglose...\n";

$abertura = new Tipologia(
    codigo: 'V-01',
    cantidad: 1,
    descripcionOriginal: 'Ventana Corrediza 2H',
    tipoAbertura: 'Ventana Corrediza',
    anchoOriginal: '1500',
    altoOriginal: '1100',
    linea: 'Modena',
    color: 'Blanco',
    vidrio: 'DVH 4/12/4',
    cantidadHojas: 2,
    precioUnitario: 120000.0,
    precioTotal: 120000.0,
    categoriaItem: 'abertura'
);

$abertura->agregarComponente(new Componente(nombre: 'Carpintería', precioUnitario: 80000.0, subtotal: 80000.0, origen: 'manual'));
$abertura->agregarComponente(new Componente(nombre: 'Vidrio', precioUnitario: 40000.0, subtotal: 40000.0, origen: 'manual'));

assert(count($abertura->getComponentesBase()) === 2, "Abertura debe tener 2 componentes base");
$aberturaArr = $abertura->toArray();
$aberturaRestored = Tipologia::fromArray($aberturaArr);
assert(count($aberturaRestored->getComponentesBase()) === 2, "Abertura restaurada debe conservar sus 2 componentes base");
$compsBase = array_values($aberturaRestored->getComponentesBase());
assert($compsBase[0]->subtotal === 80000.0, "Carpintería debe ser 80000.0");
assert($compsBase[1]->subtotal === 40000.0, "Vidrio debe ser 40000.0");
echo "  -> Desglose de abertura verificado OK.\n";

// -----------------------------------------------------------------------------
// 4. ACCESORIOS EN ABERTURA, VIDRIO, ESPEJO, MOSQUITERO, PREMARCO
// -----------------------------------------------------------------------------
echo "4. Probando accesorios en categorías permitidas...\n";

$catsConAccesorios = ['abertura', 'vidrio', 'espejo', 'mosquitero', 'premarco'];
foreach ($catsConAccesorios as $cat) {
    $t = new Tipologia(
        codigo: 'ACC-' . $cat,
        cantidad: 1,
        descripcionOriginal: "Test Acc $cat",
        precioUnitario: 10000.0,
        precioTotal: 10000.0,
        categoriaItem: $cat,
        precioUnitarioBase: 10000.0
    );
    $t->agregarComponente(new Componente(
        nombre: 'Accesorio Extra',
        cantidadPorItem: 1.0,
        precioUnitario: 2500.0,
        subtotal: 2500.0,
        origen: 'manual'
    ));
    assert(count($t->getComponentesAccesorios()) === 1, "Categoría '$cat' debe admitir accesorios");
    
    $tArr = $t->toArray();
    $tRestored = Tipologia::fromArray($tArr);
    assert(count($tRestored->getComponentesAccesorios()) === 1, "Categoría '$cat' debe restaurar accesorios desde array");
    assert(array_values($tRestored->getComponentesAccesorios())[0]->nombre === 'Accesorio Extra', "Nombre de accesorio debe coincidir");
}
echo "  -> Accesorios en categorías permitidas verificados OK.\n";

// -----------------------------------------------------------------------------
// 5. OBSERVACIONES POR ÍTEM (GUARDAR, EDITAR, ELIMINAR, PERSISTENCIA)
// -----------------------------------------------------------------------------
echo "5. Probando observaciones por ítem y persistencia...\n";

$itemObs = new Tipologia(
    codigo: 'OBS-01',
    cantidad: 1,
    descripcionOriginal: 'Espejo Redondo',
    precioUnitario: 20000.0,
    precioTotal: 20000.0,
    categoriaItem: 'espejo',
    precioUnitarioBase: 20000.0
);

// Asignar observaciones
$itemObs->observaciones = "Biselado de 25mm en todo el perímetro. Medida a verificar en obra.";
assert(!empty($itemObs->observaciones), "Observaciones debe contener el texto asignado");

// Persistencia en toArray / fromArray
$arrObs = $itemObs->toArray();
assert(isset($arrObs['observaciones']), "toArray debe contener clave 'observaciones'");
$restoredObs = Tipologia::fromArray($arrObs);
assert($restoredObs->observaciones === "Biselado de 25mm en todo el perímetro. Medida a verificar en obra.", "Observaciones debe persistir tras fromArray");

// Editar observaciones
$restoredObs->observaciones = "Observación editada: cambio de canto pulido plano.";
$arrEdit = $restoredObs->toArray();
$restoredEdit = Tipologia::fromArray($arrEdit);
assert($restoredEdit->observaciones === "Observación editada: cambio de canto pulido plano.", "Observaciones editadas deben persistir");

// Eliminar observaciones (dejar vacío)
$restoredEdit->observaciones = "";
$arrVacio = $restoredEdit->toArray();
$restoredVacio = Tipologia::fromArray($arrVacio);
assert(empty($restoredVacio->observaciones), "Observaciones vacías deben persistir como vacío o null");
echo "  -> Observaciones por ítem verificadas OK.\n";

// -----------------------------------------------------------------------------
// 6. CAMPOS PERSONALIZADOS (AGREGAR 1, VARIOS, EDITAR, ELIMINAR, PERSISTENCIA)
// -----------------------------------------------------------------------------
echo "6. Probando campos personalizados dinámicos...\n";

$itemCustom = new Tipologia(
    codigo: 'CUST-01',
    cantidad: 1,
    descripcionOriginal: 'Vidrio Laminado Especial',
    precioUnitario: 45000.0,
    precioTotal: 45000.0,
    categoriaItem: 'vidrio',
    precioUnitarioBase: 45000.0
);

// Presupuestos históricos sin campos_custom deben inicializarse con array vacío
$histArray = $itemCustom->toArray();
unset($histArray['campos_custom']);
$histRestored = Tipologia::fromArray($histArray);
assert(is_array($histRestored->camposCustom), "camposCustom debe ser un array");
assert(count($histRestored->camposCustom) === 0, "camposCustom debe estar vacío para ítems históricos");

// Agregar un campo personalizado
$itemCustom->camposCustom = [
    ['nombre' => 'Terminación', 'valor' => 'Pulido brillante']
];
assert(count($itemCustom->camposCustom) === 1, "Debe tener 1 campo custom");

// Agregar múltiples campos
$itemCustom->camposCustom[] = ['nombre' => 'Perforaciones', 'valor' => '4 x Ø12 mm'];
$itemCustom->camposCustom[] = ['nombre' => 'Ubicación', 'valor' => 'Baño PB'];
assert(count($itemCustom->camposCustom) === 3, "Debe tener 3 campos custom");

// Persistencia en toArray / fromArray
$arrCustom = $itemCustom->toArray();
$restoredCustom = Tipologia::fromArray($arrCustom);
assert(count($restoredCustom->camposCustom) === 3, "Debe restaurar 3 campos custom");
assert($restoredCustom->camposCustom[1]['nombre'] === 'Perforaciones', "Nombre del segundo campo debe coincidir");
assert($restoredCustom->camposCustom[1]['valor'] === '4 x Ø12 mm', "Valor del segundo campo debe coincidir");

// Editar campo
$restoredCustom->camposCustom[1]['valor'] = '6 x Ø12 mm';
$arrEditCustom = $restoredCustom->toArray();
$restoredEditCustom = Tipologia::fromArray($arrEditCustom);
assert($restoredEditCustom->camposCustom[1]['valor'] === '6 x Ø12 mm', "Edición de campo custom debe persistir");

// Eliminar campo (remover el segundo)
array_splice($restoredEditCustom->camposCustom, 1, 1);
assert(count($restoredEditCustom->camposCustom) === 2, "Debe quedar con 2 campos tras eliminar 1");
$arrDelCustom = $restoredEditCustom->toArray();
$restoredDelCustom = Tipologia::fromArray($arrDelCustom);
assert(count($restoredDelCustom->camposCustom) === 2, "Persistencia de eliminación de campo custom OK");
assert($restoredDelCustom->camposCustom[1]['nombre'] === 'Ubicación', "El segundo campo ahora debe ser 'Ubicación'");
echo "  -> Campos personalizados dinámicos verificados OK.\n";

// -----------------------------------------------------------------------------
// 7. CÁLCULO ECONÓMICO CORRECTO (PRECIO DIRECTO + ACCESORIOS)
// -----------------------------------------------------------------------------
echo "7. Probando cálculo económico directo sin componentes base...\n";

// Caso Vidrio: unitario base 40000, cant 2. Sin accesorios -> Total = 80000.
$vidrioEco = new Tipologia(
    codigo: 'VID-ECO',
    cantidad: 2,
    descripcionOriginal: 'Vidrio Laminado 3+3',
    precioUnitario: 40000.0,
    precioTotal: 80000.0,
    categoriaItem: 'vidrio',
    precioUnitarioBase: 40000.0
);
$vidrioEco->recalcularPreciosDesdeComponentes();
assert($vidrioEco->precioUnitario === 40000.0, "Precio unitario sin accesorios debe ser 40000.0");
assert($vidrioEco->precioTotal === 80000.0, "Precio total debe ser 80000.0");

// Agregar accesorio al vidrio: Burlete especial, cantPorItem 2, precio unit 1000.
// Por tipología (cant=2): importe unitario = 2 * 1000 = 2000.
// Subtotal accesorio = 2000 * 2 = 4000.
// Precio unitario tipología = 40000 + 2000 = 42000.
// Precio total tipología = 42000 * 2 = 84000.
$vidrioEco->agregarComponente(new Componente(
    nombre: 'Burlete sellador perimetral',
    cantidadPorItem: 2.0,
    precioUnitario: 1000.0,
    subtotal: 4000.0,
    origen: 'manual'
));
$vidrioEco->recalcularPreciosDesdeComponentes();
assert($vidrioEco->precioUnitario === 42000.0, "Precio unitario con accesorio debe ser 42000.0, obtenido: " . $vidrioEco->precioUnitario);
assert($vidrioEco->precioTotal === 84000.0, "Precio total con accesorio debe ser 84000.0, obtenido: " . $vidrioEco->precioTotal);
echo "  -> Cálculo económico directo verificado OK.\n";

// -----------------------------------------------------------------------------
// 8. PERSISTENCIA EN REPOSITORIO Y COMPATIBILIDAD WINPROJECT
// -----------------------------------------------------------------------------
echo "8. Probando guardado en repositorio JSON y compatibilidad WinProject...\n";

$presupuesto = new Presupuesto(
    numero: $testNum,
    cliente: ['nombre' => 'Cliente Test Refinamiento'],
    estado: 'borrador',
    origen: 'manual'
);

$presupuesto->tipologias = [$abertura, $premarco, $vidrioEco];

$presupuestoRepo->save($presupuesto);

// Cargar del repositorio
$loaded = $presupuestoRepo->getById($testNum);
assert($loaded !== null, "El presupuesto debe cargarse desde el repo");
assert(count($loaded->tipologias) === 3, "Debe tener 3 tipologías guardadas");

// Verificar ítems cargados
$tPrem = $loaded->tipologias[1];
assert($tPrem->categoriaItem === 'premarco', "La tipología 1 debe ser premarco");
assert($tPrem->precioUnitarioBase === 35000.0, "precioUnitarioBase debe persistir");
assert(count($tPrem->getComponentesAccesorios()) === 1, "Accesorios de premarco deben persistir");

// Verificar compatibilidad histórica WinProject
$winprojectItem = new Tipologia(
    codigo: 'WP-01',
    cantidad: 1,
    descripcionOriginal: 'Ventana WinProject Importada',
    tipoAbertura: 'Ventana Corrediza',
    anchoOriginal: '1200',
    altoOriginal: '1000',
    linea: 'A30 New',
    color: 'Anodizado Natural',
    vidrio: 'DVH 6/12/6',
    cantidadHojas: 2,
    precioUnitario: 250000.0,
    precioTotal: 250000.0,
    categoriaItem: 'abertura'
);
$winprojectItem->agregarComponente(new Componente(nombre: 'Carpintería', precioUnitario: 180000.0, subtotal: 180000.0, origen: 'importado'));
$winprojectItem->agregarComponente(new Componente(nombre: 'Vidrio', precioUnitario: 70000.0, subtotal: 70000.0, origen: 'importado'));

$presupuestoWin = new Presupuesto(
    numero: 'M-TEST-WINP',
    cliente: ['nombre' => 'Cliente WinProject'],
    estado: 'borrador',
    origen: 'winproject'
);
$presupuestoWin->tipologias = [$winprojectItem];

$winArr = $presupuestoWin->toArray();
$restoredWin = Presupuesto::fromArray($winArr);
$restoredWinItem = $restoredWin->tipologias[0];

assert($restoredWin->origen === 'winproject', "Origen debe mantenerse 'winproject'");
assert(count($restoredWinItem->getComponentesBase()) === 2, "Ítem WinProject debe conservar sus componentes base intactos");
$baseWin = array_values($restoredWinItem->getComponentesBase());
assert($baseWin[0]->subtotal === 180000.0, "Carpintería WinProject intacta");
assert($baseWin[1]->subtotal === 70000.0, "Vidrio WinProject intacto");

// Limpieza en MySQL y archivos temporales
$presupuestoRepo->delete($testNum);

echo "  -> Persistencia en repositorio y compatibilidad WinProject verificadas OK.\n\n";

echo "======================================================================\n";
echo " TODAS LAS PRUEBAS DE REFINAMIENTO DE ÍTEMS MANUALES PASARON (100% OK)\n";
echo "======================================================================\n";
