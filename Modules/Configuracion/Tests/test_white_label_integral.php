<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Modules\Configuracion\Services\ConfiguracionService;

echo "======================================================================\n";
echo " TEST SUITE: INTEGRIDAD TOTAL DE VISTAS Y CONTROLADORES WHITE-LABEL\n";
echo "======================================================================\n\n";

$service = new ConfiguracionService();
$originalCompany = company(reload: true);

try {
    // 1. Cambiar a una empresa de prueba con nombre distintivo
    $testEmpresaNombre = 'Vidriería San Martín S.A.';
    echo "1. Configurando empresa de prueba: '$testEmpresaNombre'...\n";
    $service->guardarConfiguracion([
        'nombre_comercial' => $testEmpresaNombre,
        'nombre_corto'     => 'San Martín',
        'inicial'          => 'SM',
        'theme'            => [
            'color_primario' => '#2563eb',
        ],
    ]);

    $empresaActiva = company(reload: true);
    assert($empresaActiva['nombre_comercial'] === $testEmpresaNombre, 'Nombre debe ser San Martin');
    echo "   ✓ Configuración activa actualizada correctamente.\n\n";

    // 2. Probar Vista Clientes Index
    echo "2. Verificando vista Clientes Index (/clientes)...\n";
    ob_start();
    $clientes = [];
    $metricas = ['total' => 0, 'activos' => 0, 'inactivos' => 0];
    $busqueda = '';
    $filtroEstado = 'todos';
    require __DIR__ . '/../../../Modules/Clientes/Views/index.php';
    $htmlClientes = ob_get_clean();
    assert(str_contains($htmlClientes, $testEmpresaNombre), "Clientes Index debe contener '$testEmpresaNombre'");
    assert(!str_contains($htmlClientes, 'cuentas comerciales de Murano Proyectos'), "Clientes Index NO debe contener 'Murano Proyectos' fijo");
    echo "   ✓ Clientes Index 100% dinámico.\n\n";

    // 3. Probar Vista Clientes Formulario
    echo "3. Verificando vista Clientes Formulario (/clientes/nuevo)...\n";
    ob_start();
    $esEdicion = false;
    $titulo = 'Nuevo Cliente';
    $cliente = null;
    $error = null;
    $datos = [];
    require __DIR__ . '/../../../Modules/Clientes/Views/formulario.php';
    $htmlFormCliente = ob_get_clean();
    assert(str_contains($htmlFormCliente, $testEmpresaNombre), "Clientes Formulario debe contener '$testEmpresaNombre'");
    assert(!str_contains($htmlFormCliente, 'en Murano Proyectos.'), "Clientes Formulario NO debe contener 'Murano Proyectos' fijo");
    echo "   ✓ Clientes Formulario 100% dinámico.\n\n";

    // 4. Probar Vista Dashboard
    echo "4. Verificando vista Dashboard (/)...\n";
    ob_start();
    $company = company();
    $presupuestoNumero = '95288';
    $presupuestoEstado = 'borrador';
    $presupuestoCliente = 'Cliente Test';
    $presupuestoObra = 'Obra Test';
    $presupuestoTotal = 150000.0;
    $presupuestoCantItems = 5;
    require __DIR__ . '/../../../Core/UI/Dashboard/index.php';
    $htmlDashboard = ob_get_clean();
    assert(str_contains($htmlDashboard, $testEmpresaNombre), "Dashboard debe contener '$testEmpresaNombre'");
    echo "   ✓ Dashboard 100% dinámico.\n\n";

    // 5. Probar Vista Login
    echo "5. Verificando vista Login (/login)...\n";
    ob_start();
    $company = company();
    $companyName = $testEmpresaNombre;
    $error = null;
    $usuario = '';
    require __DIR__ . '/../../../Core/UI/Auth/login.php';
    $htmlLogin = ob_get_clean();
    assert(str_contains($htmlLogin, $testEmpresaNombre), "Login debe contener '$testEmpresaNombre'");
    assert(!str_contains($htmlLogin, 'autorizado &bull; Murano Proyectos'), "Login Footer NO debe contener 'Murano Proyectos' fijo");
    echo "   ✓ Login 100% dinámico.\n\n";

    // 6. Probar Vista Facturación Detalle
    echo "6. Verificando vista Facturación Detalle...\n";
    ob_start();
    $presupuesto = ['id' => '100', 'numero' => '100', 'cliente' => 'Cliente Test', 'obra' => 'Obra Test', 'total' => 1000.0, 'fecha' => '2026-10-07'];
    $factura = null;
    $estadoFacturacion = 'PENDIENTE';
    $error = null;
    $success = null;
    require __DIR__ . '/../../../Modules/Facturacion/Views/detalle.php';
    $htmlFact = ob_get_clean();
    assert(str_contains($htmlFact, $testEmpresaNombre), "Facturación Detalle debe contener '$testEmpresaNombre'");
    assert(!str_contains($htmlFact, 'CONFIRMADO &bull; Murano Proyectos'), "Facturación Detalle NO debe contener 'Murano Proyectos' fijo");
    echo "   ✓ Facturación Detalle 100% dinámico.\n\n";

    // 7. Probar Layout app.php
    echo "7. Verificando Layout app.php (Sidebar, Header y meta tags)...\n";
    ob_start();
    $pageTitle = 'Test';
    $content = '<p>Test</p>';
    require __DIR__ . '/../../../Core/UI/Layout/app.php';
    $htmlLayout = ob_get_clean();
    assert(str_contains($htmlLayout, '--brand-primary: #2563eb;'), "Layout debe inyectar color primario");
    echo "   ✓ Layout y Sidebar 100% dinámico.\n\n";

} finally {
    // Restaurar siempre los datos originales de Murano Proyectos
    echo "8. Restaurando configuración oficial de Murano Proyectos...\n";
    $service->guardarConfiguracion($originalCompany);
    $restaurado = company(reload: true);
    assert($restaurado['nombre_comercial'] === 'Murano Proyectos', 'Debe volver a Murano Proyectos');
    assert($restaurado['theme']['color_primario'] === '#d97706', 'Color debe volver a #d97706');
    echo "   ✓ Murano Proyectos restaurado exitosamente.\n\n";
}

echo "======================================================================\n";
echo " RESULTADO: 100% PASS - TODOS LOS MÓDULOS Y VISTAS SON 100% DINÁMICOS\n";
echo "======================================================================\n";
