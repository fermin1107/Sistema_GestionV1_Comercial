<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Modules\Presupuestos\Domain\Presupuesto;

echo "=== TEST: COMPROBACIÓN WHITE-LABEL DE EMPRESA DEMO ===\n\n";

$companyFile = dirname(__DIR__, 3) . '/config/company.php';
$origCompanyContent = file_get_contents($companyFile);

try {
    // 1. Estado inicial con Murano Proyectos
    echo "1. Comprobando configuración actual Murano...\n";
    assert(company('nombre_comercial') === 'Murano Proyectos', "Debe ser Murano Proyectos");
    assert(company('inicial') === 'M', "Inicial debe ser M");
    assert(company('telefono') === '011 4373 5859', "Teléfono debe ser Murano");
    echo "   ✓ Murano Proyectos verificado OK.\n\n";

    // 2. Cambiar a EMPRESA DEMO
    echo "2. Aplicando configuración temporal: EMPRESA DEMO...\n";
    $demoConfig = [
        'nombre_comercial' => 'EMPRESA DEMO',
        'nombre_corto'     => 'DEMO',
        'inicial'          => 'D',
        'razon_social'     => 'Empresa Demo S.A.',
        'cuit'             => '30-99999999-9',
        'slogan'           => 'Soluciones en Aluminio Demo 2026',
        'direccion'        => 'Av. Siempre Viva 742',
        'localidad'        => 'Springfield',
        'provincia'        => 'Buenos Aires',
        'codigo_postal'    => 'B1000',
        'telefono'         => '011 9999 8888',
        'email'            => 'contacto@empresademo.com',
        'web'              => 'www.empresademo.com',
        'moneda'           => 'ARS',
        'simbolo_moneda'   => '$',
        'logo'             => 'assets/img/logo-demo.png',
        'logo_login'       => 'assets/img/logo-demo.png',
        'favicon'          => 'assets/img/logo-demo.png',
        'theme' => [
            'color_primario'       => '#2563eb', // Azul
            'color_primario_hover' => '#1d4ed8',
            'color_accent'         => '#3b82f6',
            'color_gold'           => '#60a5fa',
            'sidebar_bg'           => '#0f172a',
        ]
    ];

    file_put_contents($companyFile, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($demoConfig, true) . ";\n");
    company(reload: true);

    // Verificar en subproceso limpio para refrescar caché de require
    $scriptTest = dirname(__DIR__, 3) . '/scratch_test_check.php';
    file_put_contents($scriptTest, "<?php require 'vendor/autoload.php'; echo json_encode([\n"
        . "    'nombre' => company('nombre_comercial'),\n"
        . "    'inicial' => company('inicial'),\n"
        . "    'telefono' => company('telefono'),\n"
        . "    'email' => company('email'),\n"
        . "    'web' => company('web'),\n"
        . "    'color' => company('theme.color_primario')\n"
        . "]);");

    $jsonOutput = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($scriptTest));
    @unlink($scriptTest);
    $data = json_decode((string)$jsonOutput, true);

    assert($data['nombre'] === 'EMPRESA DEMO', "El nombre debe ser EMPRESA DEMO");
    assert($data['inicial'] === 'D', "La inicial debe ser D");
    assert($data['telefono'] === '011 9999 8888', "El teléfono debe ser 011 9999 8888");
    assert($data['email'] === 'contacto@empresademo.com', "El email debe ser contacto@empresademo.com");
    assert($data['web'] === 'www.empresademo.com', "La web debe ser www.empresademo.com");
    assert($data['color'] === '#2563eb', "El color debe ser #2563eb");

    echo "   ✓ EMPRESA DEMO leída dinámicamente por company() sin tocar código PHP.\n";

    // 3. Probar renderizado de Preview para un presupuesto NUEVO bajo EMPRESA DEMO
    echo "\n3. Probando Preview de un presupuesto nuevo bajo EMPRESA DEMO...\n";
    $pNuevo = new Presupuesto(
        numero: 'TEST-DEMO-001',
        fechaOriginal: '2026-10-07',
        fechaNormalizada: '2026-10-07',
        cliente: ['nombre' => 'Cliente Demo'],
        obra: ['nombre' => 'Obra Demo'],
        emisor: [], // Sin snapshot previo, debe heredar dinámicamente company()
        tipologias: [],
        totales: [
            'subtotal' => 1000000,
            'iva_condicion' => '+ IVA',
            'alicuota_iva' => 0.21,
            'simbolo' => '$'
        ]
    );

    ob_start();
    $presupuesto = $pNuevo;
    $returnUrl = '/presupuestos';
    require dirname(__DIR__) . '/Views/preview.php';
    $htmlDemoPreview = ob_get_clean();

    assert(str_contains($htmlDemoPreview, 'EMPRESA DEMO'), "Preview debe mostrar EMPRESA DEMO en cabecera y título");
    assert(str_contains($htmlDemoPreview, '011 9999 8888'), "Preview debe mostrar teléfono de EMPRESA DEMO");
    assert(str_contains($htmlDemoPreview, 'contacto@empresademo.com'), "Preview debe mostrar email de EMPRESA DEMO");
    assert(str_contains($htmlDemoPreview, 'www.empresademo.com'), "Preview debe mostrar web de EMPRESA DEMO");
    assert(str_contains($htmlDemoPreview, '#2563eb'), "Preview debe usar el color primario de EMPRESA DEMO (#2563eb)");
    assert(!str_contains($htmlDemoPreview, 'Murano Proyectos'), "Preview de presupuesto NUEVO no debe contener 'Murano Proyectos'");
    echo "   ✓ Preview de presupuesto nuevo refleja 100% los datos y colores de EMPRESA DEMO.\n";

    // 4. Probar que un presupuesto HISTÓRICO con snapshot de Murano CONSERVA Murano
    echo "\n4. Probando que presupuesto histórico conserva su emisor original (Murano)...\n";
    $pHistorico = new Presupuesto(
        numero: 'TEST-HIST-001',
        fechaOriginal: '2026-09-01',
        fechaNormalizada: '2026-09-01',
        cliente: ['nombre' => 'Cliente Histórico'],
        obra: ['nombre' => 'Obra Histórica'],
        emisor: [
            'nombre_comercial' => 'Murano Proyectos',
            'telefono' => '011 4373 5859',
            'email' => 'proyectosmurano@hotmail.com',
            'web' => 'www.muranoproyectos.com.ar',
        ],
        tipologias: [],
        totales: [
            'subtotal' => 500000,
            'iva_condicion' => 'Consumidor final',
            'simbolo' => '$'
        ]
    );

    ob_start();
    $presupuesto = $pHistorico;
    $returnUrl = '/presupuestos';
    require dirname(__DIR__) . '/Views/preview.php';
    $htmlHistPreview = ob_get_clean();

    assert(str_contains($htmlHistPreview, 'Murano Proyectos'), "Presupuesto histórico debe conservar Murano Proyectos");
    assert(str_contains($htmlHistPreview, '011 4373 5859'), "Presupuesto histórico debe conservar teléfono de Murano");
    echo "   ✓ Presupuesto histórico conservó intacto su snapshot original.\n";

} finally {
    // Restaurar inmediatamente el config original de Murano
    file_put_contents($companyFile, $origCompanyContent);
    company(reload: true);
    echo "\n5. Configuración original de Murano Proyectos restaurada exitosamente.\n";
}

echo "\n=======================================================\n";
echo "✓✓✓ TEST WHITE-LABEL DE EMPRESA DEMO: 100% PASS ✓✓✓\n";
echo "=======================================================\n";
