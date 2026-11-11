<?php

declare(strict_types=1);

/**
 * Configuración central técnica de la aplicación.
 * Los datos de la empresa están desacoplados en config/company.php.
 */
$companyConfig = file_exists(__DIR__ . '/company.php')
    ? require __DIR__ . '/company.php'
    : [];

if (!empty($companyConfig)) {
    $companyConfig['name'] = $companyConfig['nombre_comercial'] ?? '';
    $companyConfig['short_name'] = $companyConfig['nombre_corto'] ?? '';
    $companyConfig['address'] = $companyConfig['direccion'] ?? '';
    $companyConfig['phone'] = $companyConfig['telefono'] ?? '';
    $companyConfig['website'] = $companyConfig['web'] ?? '';
}

return [
    // Delegación central de empresa hacia config/company.php
    'company' => $companyConfig,
    'theme' => [
        'mode' => 'light',
        'brand_primary' => '#d97706',
        'brand_accent' => '#f59e0b',
        'sidebar_bg' => '#0f172a',
        'page_bg' => '#f8fafc',
    ],
    'app' => [
        'name' => 'Sistema_GestionV1',
        'version' => '1.0.0',
        'environment' => getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'production'),
        'base_url' => getenv('APP_BASE_URL') ?: null,
        'timezone' => 'America/Argentina/Buenos_Aires',
    ],
    'import' => [
        'allowed_extensions' => ['xls', 'xlsx'],
        'max_file_size' => 26214400, // 25 MB
    ],
    'storage' => [
        'path' => storage_path(),
    ],
];
