<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Modules\Configuracion\Services\ConfiguracionService;

echo "======================================================================\n";
echo " TEST SUITE: MÓDULO CONFIGURACIÓN (PERSISTENCIA Y NAVEGACIÓN)\n";
echo "======================================================================\n\n";

$companyFile = dirname(__DIR__, 3) . '/config/company.php';
$origCompanyContent = file_get_contents($companyFile);
$service = new ConfiguracionService($companyFile);

try {
    // 1. Verificar descubrimiento en ModuleLoader
    echo "1. Probando descubrimiento automático en ModuleLoader...\n";
    $nav = \App\Core\Http\ModuleLoader::getActiveNavigation();
    assert(isset($nav['configuracion']), "El módulo configuracion debe estar descubierto en el sistema");
    assert($nav['configuracion']['badge'] === 'Activo', "El badge de configuración debe ser Activo");
    assert($nav['configuracion']['url'] === '/configuracion', "La URL debe ser /configuracion");
    assert($nav['configuracion']['role'] === 'admin', "Debe requerir rol admin");
    echo "   ✓ Módulo configuracion descubierto y activo para Sidebar.\n\n";

    // 2. Probar lectura vía servicio
    echo "2. Probando lectura vía ConfiguracionService...\n";
    $actual = $service->obtenerConfiguracion();
    assert(!empty($actual['nombre_comercial']), "Debe tener nombre comercial");
    assert(isset($actual['condiciones_comerciales']), "Debe tener condiciones comerciales");
    echo "   ✓ Lectura de configuración actual correcta.\n\n";

    // 3. Probar actualización de datos
    echo "3. Probando actualización de datos mediante ConfiguracionService...\n";
    $datosUpdate = [
        'nombre_comercial' => 'Murano Proyectos Test Config',
        'telefono'         => '011 4373 9999',
        'condiciones_comerciales' => [
            'anticipo'              => '55%',
            'saldo'                 => '45%',
            'plazo_entrega'         => '20 DIAS',
            'validez_oferta'        => '10 días',
            'clausula_ajuste'       => 'Índice CAC General',
            'observaciones_default' => "Línea de prueba 1\nLínea de prueba 2"
        ]
    ];

    $guardado = $service->guardarConfiguracion($datosUpdate);
    assert($guardado === true, "Guardado debe ser exitoso");

    // Verificar lectura tras guardado
    $reloaded = $service->obtenerConfiguracion();
    assert($reloaded['nombre_comercial'] === 'Murano Proyectos Test Config', "Nombre comercial debe haberse actualizado");
    assert($reloaded['telefono'] === '011 4373 9999', "Teléfono debe haberse actualizado");
    assert($reloaded['condiciones_comerciales']['anticipo'] === '55%', "Anticipo debe ser 55%");
    assert($reloaded['condiciones_comerciales']['saldo'] === '45%', "Saldo debe ser 45%");
    assert($reloaded['condiciones_comerciales']['plazo_entrega'] === '20 DIAS', "Plazo debe ser 20 DIAS");
    assert(count($reloaded['condiciones_comerciales']['observaciones_default']) === 2, "Deben guardarse 2 líneas de observaciones");
    assert(company('condiciones_comerciales.anticipo') === '55%', "company() helper debe reflejar el nuevo anticipo");
    echo "   ✓ Actualización y persistencia en config/company.php verificadas OK.\n\n";

} finally {
    // Restaurar original
    file_put_contents($companyFile, $origCompanyContent);
    if (isset($actual) && is_array($actual)) {
        $service->guardarConfiguracion($actual);
    }
    company(reload: true);
    echo "4. Configuración original de Murano restaurada correctamente.\n";
}

echo "\n======================================================================\n";
echo " RESULTADO: 100% PASS - MÓDULO CONFIGURACIÓN OPERATIVO Y VALIDADO\n";
echo "======================================================================\n";
