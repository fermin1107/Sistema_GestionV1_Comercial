<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Core\Http\ModuleLoader;
use App\Core\Http\Router;
use App\Modules\Facturacion\Module;

echo "=== TEST: DESCUBRIMIENTO AUTOMÁTICO DE FACTURACIÓN VÍA MODULELOADER ===\n\n";

// 1. Verificar metadatos y métodos del Module.php
echo "1. Verificando contrato del descriptor Module.php de Facturación...\n";
assert(Module::getId() === 'facturacion', "ID debe ser 'facturacion'");
assert(Module::getName() === 'Facturación', "Nombre debe ser 'Facturación'");
assert(Module::getVersion() === '1.0.0', "Versión debe ser '1.0.0'");

$nav = Module::getNavigation();
assert($nav['id'] === 'facturacion');
assert($nav['url'] === '/facturacion');
assert($nav['section'] === 'Operaciones');
assert($nav['badge'] === 'Activo');
assert($nav['badge_class'] === 'badge-active');
assert($nav['icon'] === 'currency');
echo "✓ Metadatos y navegación de Facturación declarados correctamente.\n";

$routes = Module::getRoutes();
assert(is_array($routes), "getRoutes() debe retornar un array");
assert(isset($routes['facturacion.index']), "Debe contener ruta facturacion.index");
assert(isset($routes['facturacion.adjuntar']), "Debe contener ruta facturacion.adjuntar");
assert(isset($routes['facturacion.archivo']), "Debe contener ruta facturacion.archivo");
assert(isset($routes['facturacion.reemplazar']), "Debe contener ruta facturacion.reemplazar");
assert(isset($routes['facturacion.quitar']), "Debe contener ruta facturacion.quitar");
assert(isset($routes['facturacion.detalle']), "Debe contener ruta facturacion.detalle");
echo "✓ Rutas del módulo declaradas correctamente en Routes/web.php.\n";

$assets = Module::getAssets();
assert(in_array('css/facturacion.css', $assets['css'], true), "Debe declarar css/facturacion.css");
assert(in_array('js/facturacion.js', $assets['js'], true), "Debe declarar js/facturacion.js");
echo "✓ Assets del módulo declarados correctamente.\n";

// 2. Verificar que ModuleLoader descubre automáticamente Facturación sin modificar index.php
echo "\n2. Verificando escaneo y descubrimiento dinámico en ModuleLoader...\n";
$loader = new ModuleLoader();
$discovered = $loader->getDiscoveredModules();

assert(isset($discovered['Facturacion']), "ModuleLoader debe descubrir automáticamente el módulo 'Facturacion'");
assert($discovered['Facturacion'] === Module::class, "La clase descubierta debe ser App\\Modules\\Facturacion\\Module");
echo "✓ Módulo Facturación descubierto automáticamente por Core\\Http\\ModuleLoader.\n";

// 3. Verificar que getActiveNavigation() activa Facturación en el sidebar
echo "\n3. Verificando navegación activa en el sidebar...\n";
$allNav = $loader->getNavigation();
assert(isset($allNav['facturacion']), "La navegación debe incluir 'facturacion'");
assert($allNav['facturacion']['badge'] === 'Activo');
assert($allNav['facturacion']['section'] === 'Operaciones');
echo "✓ Facturación pasa automáticamente a módulo Activo en el sidebar de navegación.\n";

// 4. Registrar rutas en Router de prueba
echo "\n4. Probando registro de rutas en Router...\n";
$router = new Router();
$loader->registerRoutes($router);
echo "✓ Rutas de Facturación registradas exitosamente en el Router sin tocar public/index.php.\n";

echo "\n=======================================================\n";
echo "✓✓✓ TEST DE DESCUBRIMIENTO AUTOMÁTICO PASÓ AL 100% ✓✓✓\n";
echo "=======================================================\n";
