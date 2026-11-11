<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Core\Http\ModuleLoader;
use App\Core\Http\Router;
use App\Modules\Clientes\Module;

echo "=== TEST: DESCUBRIMIENTO AUTOMÁTICO DE CLIENTES VÍA MODULELOADER ===\n\n";

// 1. Verificar metadatos y métodos del Module.php
echo "1. Verificando contrato del descriptor Module.php de Clientes...\n";
assert(Module::getId() === 'clientes', "ID debe ser 'clientes'");
assert(Module::getName() === 'Clientes', "Nombre debe ser 'Clientes'");
assert(Module::getVersion() === '1.0.0', "Versión debe ser '1.0.0'");

$nav = Module::getNavigation();
assert($nav['id'] === 'clientes');
assert($nav['url'] === '/clientes');
assert($nav['section'] === 'Comercial');
echo "✓ Metadatos y navegación de Clientes declarados correctamente.\n";

$routes = Module::getRoutes();
assert(is_array($routes), "getRoutes() debe retornar un array");
assert(isset($routes['clientes.index']), "Debe contener ruta clientes.index");
assert(isset($routes['clientes.nuevo.show']), "Debe contener ruta clientes.nuevo.show");
assert(isset($routes['clientes.detalle']), "Debe contener ruta clientes.detalle");
echo "✓ Rutas del módulo declaradas correctamente en Routes/web.php.\n";

$assets = Module::getAssets();
assert(in_array('css/clientes.css', $assets['css'], true), "Debe declarar css/clientes.css");
assert(in_array('js/clientes.js', $assets['js'], true), "Debe declarar js/clientes.js");
echo "✓ Assets del módulo declarados correctamente.\n";

// 2. Verificar que ModuleLoader descubre automáticamente Clientes sin modificar index.php
echo "\n2. Verificando escaneo y descubrimiento dinámico en ModuleLoader...\n";
$loader = new ModuleLoader();
$discovered = $loader->getDiscoveredModules();

assert(isset($discovered['Clientes']), "ModuleLoader debe descubrir automáticamente el módulo 'Clientes'");
assert($discovered['Clientes'] === Module::class, "La clase descubierta debe ser App\\Modules\\Clientes\\Module");
echo "✓ Módulo Clientes descubierto automáticamente por Core\\Http\\ModuleLoader.\n";

// 3. Registrar rutas en Router de prueba
echo "\n3. Probando registro de rutas en Router...\n";
$router = new Router();
$loader->registerRoutes($router);
echo "✓ Rutas de Clientes registradas exitosamente en el Router sin tocar public/index.php.\n";

echo "\n=======================================================\n";
echo "✓✓✓ TEST DE DESCUBRIMIENTO AUTOMÁTICO PASÓ AL 100% ✓✓✓\n";
echo "=======================================================\n";
