<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Modules\Configuracion\Services\ConfiguracionService;

echo "======================================================================\n";
echo " TEST SUITE: PALETA DE COLORES Y TEMA DINÁMICO (WHITE-LABEL)\n";
echo "======================================================================\n\n";

// 1. Verificar colores de Murano por defecto en config/company.php
echo "1. Verificando colores oficiales de Murano en config/company.php...\n";
$company = company(reload: true);
assert($company['theme']['color_primario'] === '#d97706', 'Color primario debe ser #d97706');
assert($company['theme']['color_primario_hover'] === '#b45309', 'Hover debe ser #b45309');
assert($company['theme']['color_accent'] === '#f59e0b', 'Acento debe ser #f59e0b');
assert($company['theme']['color_gold'] === '#fbbf24', 'Dorado debe ser #fbbf24');
assert($company['theme']['sidebar_bg'] === '#14171a', 'Sidebar debe ser #14171a');
echo "   ✓ Colores oficiales de Murano verificados correctamente.\n\n";

// 2. Verificar sanitización de códigos hex (incluyendo 8 dígitos tipo #06d9a1ff)
echo "2. Probando sanitización de formatos hex (8 dígitos con alpha ff y 3 dígitos)...\n";
assert(ConfiguracionService::sanitizarHexColor('#06d9a1ff', '#000000') === '#06d9a1', 'Debe recortar alpha ff a 6 dígitos');
assert(ConfiguracionService::sanitizarHexColor('#09B4A9FF', '#000000') === '#09b4a9', 'Debe normalizar a minúsculas y 6 dígitos');
assert(ConfiguracionService::sanitizarHexColor('#fff', '#000000') === '#ffffff', 'Debe expandir 3 dígitos a 6');
assert(ConfiguracionService::sanitizarHexColor('invalido', '#d97706') === '#d97706', 'Debe usar fallback en valor inválido');
echo "   ✓ Sanitización hex (recorte de #...ff) verificada 100% OK.\n\n";

// 3. Simular renderizado del layout app.php con variables CSS dinámicas
echo "3. Verificando inyección de variables CSS en el layout app.php...\n";
ob_start();
$pageTitle = 'Test Layout';
$content = '<p>Contenido Test</p>';
require __DIR__ . '/../../../Core/UI/Layout/app.php';
$html = ob_get_clean();

assert(str_contains($html, '--brand-primary: #d97706;'), 'Layout debe inyectar --brand-primary');
assert(str_contains($html, '--brand-primary-rgb: 217, 119, 6;'), 'Layout debe inyectar --brand-primary-rgb');
assert(str_contains($html, '--brand-accent: #f59e0b;'), 'Layout debe inyectar --brand-accent');
assert(str_contains($html, '--sidebar-bg: #14171a;'), 'Layout debe inyectar --sidebar-bg');
echo "   ✓ Variables CSS dinámicas inyectadas correctamente en app.php.\n\n";

// 4. Probar que al actualizar colores en el servicio, impactan de inmediato en el front
echo "4. Probando cambio dinámico de color (ej. Azul White-Label) y persistencia...\n";
$service = new ConfiguracionService();
$backup = $company;

// Guardar color temporal azul
$service->guardarConfiguracion([
    'theme' => [
        'color_primario'       => '#2563eb',
        'color_primario_hover' => '#1d4ed8',
        'color_accent'         => '#3b82f6',
        'color_gold'           => '#60a5fa',
        'sidebar_bg'           => '#0f172a',
    ]
]);

ob_start();
$pageTitle = 'Test Azul';
$content = '<p>Test Azul</p>';
require __DIR__ . '/../../../Core/UI/Layout/app.php';
$htmlAzul = ob_get_clean();

assert(str_contains($htmlAzul, '--brand-primary: #2563eb;'), 'Layout debe reflejar el nuevo color azul');
assert(str_contains($htmlAzul, '--brand-primary-rgb: 37, 99, 235;'), 'Layout debe reflejar RGB de azul');
assert(str_contains($htmlAzul, '--sidebar-bg: #0f172a;'), 'Layout debe reflejar sidebar azul oscuro');
echo "   ✓ Cambio de color en vivo verificado: impacta inmediatamente en el front.\n\n";

// Restaurar backup
echo "5. Restaurando configuración original de Murano...\n";
$service->guardarConfiguracion($backup);
$restaurado = company(reload: true);
assert($restaurado['theme']['color_primario'] === '#d97706', 'Color restaurado debe ser #d97706');
echo "   ✓ Configuración de Murano restaurada con éxito.\n\n";

echo "======================================================================\n";
echo " RESULTADO: 100% PASS - IMPACTO DINÁMICO DE COLORES VERIFICADO\n";
echo "======================================================================\n";
