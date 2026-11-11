<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';
require_once dirname(__DIR__, 3) . '/Core/Support/helpers.php';
require_once dirname(__DIR__, 3) . '/tests/TestStorage.php';

use App\Tests\TestStorage;
use App\Core\Http\ModuleLoader;
use App\Core\Http\Router;
use App\Modules\ListaPrecios\Module;
use App\Modules\ListaPrecios\Services\ListaPreciosService;
use App\Modules\ListaPrecios\Services\ImportadorListaPreciosService;
use App\Modules\Articulos\Domain\Articulo;
use App\Modules\ListaPrecios\Domain\HistorialPrecio;

$testStorage = TestStorage::init('modulo_lista_precios');

echo "=======================================================\n";
echo " TEST SUITE: MÓDULO LISTA DE PRECIOS (MURANOV2)\n";
echo " Maestro Comercial y Técnico (Público / Empresa)\n";
echo "=======================================================\n\n";

function assertCondition(bool $condition, string $description): void
{
    if (!$condition) {
        echo "  [FAIL] {$description}\n";
        exit(1);
    }
    echo "  [PASS] {$description}\n";
}

// 1. Descubrimiento por ModuleLoader
echo "1. Validando descriptor del módulo y navegación...\n";
assertCondition(Module::getId() === 'precios', "Module ID debe ser 'precios'");
assertCondition(Module::getName() === 'Lista de Precios', "Module Name debe ser 'Lista de Precios'");
$nav = Module::getNavigation();
assertCondition($nav['id'] === 'precios', "Nav ID es 'precios'");
assertCondition($nav['label'] === 'Lista de Precios', "Nav Label es 'Lista de Precios'");
assertCondition($nav['url'] === '/precios', "Nav URL es '/precios'");
assertCondition($nav['section'] === 'Comercial', "Nav section es 'Comercial'");

$loader = new ModuleLoader();
$modules = $loader->getDiscoveredModules();
assertCondition(isset($modules['ListaPrecios']), "ModuleLoader debe descubrir dinámicamente ListaPrecios");

// 2. Registro de Rutas
echo "\n2. Validando registro de rutas en Router...\n";
$router = new Router();
$loader->registerRoutes($router);
$routes = Module::getRoutes();
assertCondition(isset($routes['precios.index']), "Ruta precios.index registrada");
assertCondition(isset($routes['precios.guardar']), "Ruta precios.guardar registrada");
assertCondition(isset($routes['precios.estado']), "Ruta precios.estado registrada");
assertCondition(isset($routes['precios.buscar.api']), "Ruta precios.buscar.api registrada");
assertCondition(isset($routes['precios.importar.preview']), "Ruta precios.importar.preview registrada");
assertCondition(isset($routes['precios.importar.confirmar']), "Ruta precios.importar.confirmar registrada");
assertCondition(isset($routes['precios.exportar']), "Ruta precios.exportar registrada");

// 3. Prueba de Servicio, Creación, Actualización y Trazabilidad Histórica
echo "\n3. Probando ListaPreciosService y compatibilidad base...\n";
$service = new ListaPreciosService();

$existente = $service->buscarPorCodigo('M100');
if ($existente === null) {
    $res = $service->crear([
        'codigo'           => 'M100',
        'descripcion'      => 'Malla mosquitera 1.01 x 30.5',
        'precio'           => 204869.93,
        'categoria'        => 'Mallas Mosquiteros',
        'codigo_categoria' => '451',
        'proveedor'        => 'Proveedor A',
        'activo'           => true,
    ], 'test_user');
    assertCondition($res['ok'] === true, "Creación de ítem M100");
    $item = $res['item'];
} else {
    $service->actualizar($existente->id, [
        'precio' => 204869.93,
    ], 'test_user');
    $item = $service->obtenerPorId($existente->id);
}

assertCondition($item->codigo === 'M100', "Código es M100");
assertCondition($item->getPrecioFormateado() === '$ 204.869,93', "Formato monetario en ARS correcto");
assertCondition($item->getEtiquetaCategoria() === '451 — Mallas Mosquiteros', "Etiqueta de categoría correcta");

// Probar búsqueda
$encontrados = $service->buscar('mosquitera');
assertCondition(count($encontrados) >= 1, "Búsqueda encuentra 'mosquitera'");
assertCondition($encontrados[0]['codigo'] === 'M100', "Código coincide en búsqueda");

// 4. Pruebas de Tarifas Duales: Precio Público y Precio Empresa
echo "\n4. Probando Esquema de Tarifas Duales (Público / Empresa)...\n";
$resTarifas = $service->actualizar($item->id, [
    'precio_publico' => 215000.50,
    'precio_empresa' => 195000.00,
    'motivo_cambio'  => 'Ajuste de tarifas de temporada'
], 'auditor_precios');
assertCondition($resTarifas['ok'] === true, "Actualización de doble tarifa exitosa");

$itemActualizado = $service->obtenerPorId($item->id);
assertCondition($itemActualizado->precioPublico === 215000.50, "Precio Público asignado correctamente (215000.50)");
assertCondition($itemActualizado->precioEmpresa === 195000.00, "Precio Empresa asignado correctamente (195000.00)");
assertCondition($itemActualizado->getPrecioPublicoFormateado() === '$ 215.000,50', "Formato visual de Precio Público correcto");
assertCondition($itemActualizado->getPrecioEmpresaFormateado() === '$ 195.000,00', "Formato visual de Precio Empresa correcto");

// Verificación de auditoría en HistorialPrecio
$historialTarifas = $service->obtenerHistorial($item->id);
assertCondition(count($historialTarifas) >= 1, "Trazabilidad histórica registrada");
assertCondition($historialTarifas[0]->precioNuevo === 215000.50, "Historial registra nuevo precio público");
assertCondition($historialTarifas[0]->precioEmpresaNuevo === 195000.00, "Historial registra nuevo precio empresa");

// Verificación de búsqueda con tarifa según tipo de cliente para Cotizador
$busqPublico = $service->buscar('M100', 5, 'publico');
assertCondition($busqPublico[0]['precio'] === 215000.50, "Búsqueda con tipo_cliente publico retorna tarifa pública");

$busqEmpresa = $service->buscar('M100', 5, 'empresa');
assertCondition($busqEmpresa[0]['precio'] === 195000.00, "Búsqueda con tipo_cliente empresa retorna tarifa empresa");
assertCondition($busqEmpresa[0]['precio_publico'] === 215000.50, "Búsqueda expone precio_publico para cotizador");
assertCondition($busqEmpresa[0]['precio_empresa'] === 195000.00, "Búsqueda expone precio_empresa para cotizador");

// 5. Pruebas de Material con Datos Técnicos (Línea, Largo, Peso, Unidad)
echo "\n5. Validando Material con Datos Técnicos (PERF-MOD-101)...\n";
$existenteMat = $service->buscarPorCodigo('PERF-MOD-101');
if ($existenteMat !== null) {
    $service->actualizar($existenteMat->id, [
        'tipo_item'      => 'material',
        'linea'          => 'Módena',
        'unidad'         => 'tira',
        'largo'          => 6.00,
        'peso'           => 0.820,
        'precio_publico' => 48500.00,
        'precio_empresa' => 41200.00,
    ], 'admin');
    $mat = $service->obtenerPorId($existenteMat->id);
} else {
    $resMat = $service->crear([
        'codigo'           => 'PERF-MOD-101',
        'descripcion'      => 'Perfil Marco Módena 2 Guías',
        'tipo_item'        => 'material',
        'linea'            => 'Módena',
        'unidad'           => 'tira',
        'largo'            => 6.00,
        'peso'             => 0.820,
        'precio_publico'   => 48500.00,
        'precio_empresa'   => 41200.00,
        'categoria'        => 'Perfiles de Aluminio',
        'codigo_categoria' => '100',
        'proveedor'        => 'Aluar',
        'activo'           => true
    ], 'admin');
    assertCondition($resMat['ok'] === true, "Creación de material PERF-MOD-101");
    $mat = $resMat['item'];
}

assertCondition($mat->tipoItem === 'material', "Tipo de ítem es 'material'");
assertCondition($mat->linea === 'Módena', "Línea técnica es 'Módena'");
assertCondition($mat->unidad === 'tira', "Unidad de medida es 'tira'");
assertCondition($mat->largo === 6.0, "Largo es 6.00 m");
assertCondition($mat->peso === 0.82, "Peso es 0.820 kg/m");
assertCondition($mat->tieneDatosTecnicos() === true, "Indica que posee datos técnicos");
$detalleTecnico = $mat->getDetalleTecnicoLegible();
assertCondition(str_contains($detalleTecnico, 'Módena'), "Detalle técnico incluye línea Módena");
assertCondition(str_contains($detalleTecnico, '6,00 m'), "Detalle técnico incluye 6,00 m");
assertCondition(str_contains($detalleTecnico, '0,820 kg/m'), "Detalle técnico incluye 0,820 kg/m");

// 6. Pruebas de Producto Terminado sin Datos Técnicos
echo "\n6. Validando Producto Terminado sin Datos Técnicos...\n";
$existenteProd = $service->buscarPorCodigo('VENT-CORR-01');
if ($existenteProd !== null) {
    $prod = $existenteProd;
} else {
    $resProd = $service->crear([
        'codigo'         => 'VENT-CORR-01',
        'descripcion'    => 'Ventana Corrediza 1.20 x 1.00 estándar',
        'tipo_item'      => 'producto',
        'precio_publico' => 280000.00,
        'precio_empresa' => 245000.00,
        'categoria'      => 'Aberturas Terminadas',
        'activo'         => true
    ], 'admin');
    assertCondition($resProd['ok'] === true, "Creación de producto terminado sin datos técnicos");
    $prod = $resProd['item'];
}

assertCondition($prod->tipoItem === 'producto', "Tipo de ítem es 'producto'");
assertCondition($prod->linea === null, "Línea es null (opcional)");
assertCondition($prod->largo === null, "Largo es null (opcional)");
assertCondition($prod->peso === null, "Peso es null (opcional)");
assertCondition($prod->unidad === 'u', "Unidad por defecto es 'u'");
assertCondition($prod->precioPublico === 280000.00, "Precio público de producto correcto");
assertCondition($prod->precioEmpresa === 245000.00, "Precio empresa de producto correcto");

// 7. Pruebas de Servicio sin Datos Técnicos
echo "\n7. Validando Servicio sin Datos Técnicos (COL-001)...\n";
$existenteServ = $service->buscarPorCodigo('COL-001');
if ($existenteServ !== null) {
    $serv = $existenteServ;
} else {
    $resServ = $service->crear([
        'codigo'         => 'COL-001',
        'descripcion'    => 'Servicio de Colocación en Obra',
        'tipo_item'      => 'servicio',
        'precio_publico' => 35000.00,
        'precio_empresa' => 28000.00,
        'categoria'      => 'Servicios',
        'activo'         => true
    ], 'admin');
    assertCondition($resServ['ok'] === true, "Creación de servicio COL-001 sin datos técnicos");
    $serv = $resServ['item'];
}

assertCondition($serv->tipoItem === 'servicio', "Tipo de ítem es 'servicio'");
assertCondition($serv->linea === null, "Servicio no exige línea técnica");
assertCondition($serv->largo === null, "Servicio no exige largo comercial");
assertCondition($serv->peso === null, "Servicio no exige peso");
assertCondition($serv->precioPublico === 35000.00, "Precio público de servicio correcto");
assertCondition($serv->precioEmpresa === 28000.00, "Precio empresa de servicio correcto");

// 8. Pruebas de Compatibilidad Retroactiva con Registros Antiguos
echo "\n8. Validando Compatibilidad Retroactiva con Registros Antiguos...\n";
$datosAntiguos = [
    'id'               => 'art_legacy_999',
    'codigo'           => 'LEG-999',
    'descripcion'      => 'Artículo de catálogo histórico con precio único',
    'precio'           => 18500.75,
    'categoria'        => 'Varios',
    'codigo_categoria' => '10',
    'proveedor'        => 'Proveedor Histórico',
    'activo'           => true,
    'actualizado_el'   => '2025-01-15 10:00:00',
    'actualizado_por'  => 'sistema'
];

$itemMigrado = Articulo::fromArray($datosAntiguos);
assertCondition($itemMigrado->precioPublico === 18500.75, "precio_publico preserva valor original (18500.75)");
assertCondition($itemMigrado->precioEmpresa === 18500.75, "precio_empresa preserva valor original sin asumir 0");
assertCondition($itemMigrado->precio === 18500.75, "Propiedad ->precio retrocompatible retorna valor vigente");
assertCondition($itemMigrado->getPrecioFormateado() === '$ 18.500,75', "getPrecioFormateado() funciona idéntico");
assertCondition($itemMigrado->unidad === 'u', "Unidad default asignada");
assertCondition($itemMigrado->linea === null && $itemMigrado->largo === null && $itemMigrado->peso === null, "Campos técnicos nulos sin errores");

// 9. Pruebas del Importador con Nuevas Columnas y Formato Antiguo
echo "\n9. Validando ImportadorListaPreciosService (Nuevas y Antiguas Columnas)...\n";
$importador = new ImportadorListaPreciosService();

// Caso A: Formato antiguo (codigo;descripcion;precio)
$tempCsvAntiguo = tempnam(sys_get_temp_dir(), 'csv_old_');
file_put_contents($tempCsvAntiguo, "codigo;descripcion;precio\nTEST-OLD-01;Tornillos T1 8x1;450.25\n");
$prevOld = $importador->previsualizar($tempCsvAntiguo);
assertCondition($prevOld['totalEncontrados'] === 1, "Importador reconoce formato antiguo (codigo;descripcion;precio)");
assertCondition($prevOld['itemsPreview'][0]['precio_publico_nuevo'] === 450.25, "Importador asigna precio público desde 'precio'");
assertCondition($prevOld['itemsPreview'][0]['precio_empresa_nuevo'] === 450.25, "Importador asigna precio empresa desde 'precio'");
@unlink($tempCsvAntiguo);

// Caso B: Formato enriquecido (codigo;descripcion;precio_publico;precio_empresa;tipo;linea;largo;peso)
$tempCsvNuevo = tempnam(sys_get_temp_dir(), 'csv_new_');
file_put_contents($tempCsvNuevo, "codigo;descripcion;precio_publico;precio_empresa;tipo;linea;largo;peso\nPERF-TEST-02;Perfil Travesaño;52000.00;44500.00;material;Módena;6.00;0.910\n");
$prevNew = $importador->previsualizar($tempCsvNuevo);
assertCondition($prevNew['totalEncontrados'] === 1, "Importador reconoce columnas nuevas enriquecidas");
assertCondition($prevNew['itemsPreview'][0]['precio_publico_nuevo'] === 52000.00, "Importador reconoce precio_publico");
assertCondition($prevNew['itemsPreview'][0]['precio_empresa_nuevo'] === 44500.00, "Importador reconoce precio_empresa");
assertCondition($prevNew['itemsPreview'][0]['tipo_item'] === 'material', "Importador reconoce tipo de ítem");
assertCondition($prevNew['itemsPreview'][0]['linea'] === 'Módena', "Importador reconoce línea técnica");
assertCondition($prevNew['itemsPreview'][0]['largo'] === 6.0, "Importador reconoce largo");
assertCondition($prevNew['itemsPreview'][0]['peso'] === 0.91, "Importador reconoce peso");
@unlink($tempCsvNuevo);

// 10. Validando Exportación CSV enriquecida
echo "\n10. Validando Exportación CSV con columnas comerciales y técnicas...\n";
$csvContent = $service->generarCsvExportacion();
assertCondition(str_contains($csvContent, 'Precio Público'), "CSV exportado contiene columna 'Precio Público'");
assertCondition(str_contains($csvContent, 'Precio Empresa'), "CSV exportado contiene columna 'Precio Empresa'");
assertCondition(str_contains($csvContent, 'Línea'), "CSV exportado contiene columna 'Línea'");
assertCondition(str_contains($csvContent, 'Largo (m)'), "CSV exportado contiene columna 'Largo (m)'");
assertCondition(str_contains($csvContent, 'Peso (kg/m)'), "CSV exportado contiene columna 'Peso (kg/m)'");

echo "\n=======================================================\n";
echo "✓ TODOS LOS TESTS DE LISTAPRECIOS PASARON AL 100%\n";
echo "=======================================================\n";
