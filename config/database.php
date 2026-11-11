<?php

declare(strict_types=1);

/**
 * Configuración central de Base de Datos para Sistema_GestionV1.
 *
 * Arquitectura White-Label y Multi-Instalación:
 * - Credenciales desacopladas del control de versiones.
 * - Soporte para variables de entorno (.env o entorno del servidor).
 * - Soporte para archivo de anulación local: config/database.local.php (ignorado por Git).
 */

$candidateFiles = [
    __DIR__ . '/database.local.php',
    __DIR__ . '/database_local.php',
];

$localConfig = [];
foreach ($candidateFiles as $file) {
    if (file_exists($file)) {
        $loaded = require $file;
        if (is_array($loaded)) {
            $localConfig = array_merge($localConfig, $loaded);
        }
        break;
    }
}

$env = static function (string $key, mixed $default = null) use ($localConfig): mixed {
    // 1. Variables de entorno específicas de DB (sin colisionar con USERNAME de Windows)
    $envKeys = match ($key) {
        'DB_HOST' => ['DB_HOST', 'DB_SERVER'],
        'DB_PORT' => ['DB_PORT'],
        'DB_NAME' => ['DB_NAME', 'DB_DATABASE'],
        'DB_USER' => ['DB_USER', 'DB_USERNAME'],
        'DB_PASS' => ['DB_PASS', 'DB_PASSWORD'],
        'DB_CHARSET' => ['DB_CHARSET'],
        'DB_COLLATION' => ['DB_COLLATION'],
        default => [$key],
    };

    foreach ($envKeys as $ek) {
        $val = getenv($ek);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$ek]) && $_ENV[$ek] !== '') {
            return $_ENV[$ek];
        }
    }

    // 2. Claves dentro del archivo local ($localConfig), soportando aliases
    $configKeys = match ($key) {
        'DB_HOST' => ['DB_HOST', 'host', 'DB_SERVER', 'server'],
        'DB_PORT' => ['DB_PORT', 'port'],
        'DB_NAME' => ['DB_NAME', 'database', 'dbname', 'DB_DATABASE'],
        'DB_USER' => ['DB_USER', 'username', 'user', 'DB_USERNAME'],
        'DB_PASS' => ['DB_PASS', 'password', 'pass', 'DB_PASSWORD'],
        'DB_CHARSET' => ['DB_CHARSET', 'charset'],
        'DB_COLLATION' => ['DB_COLLATION', 'collation'],
        'INSTALL_KEY' => ['INSTALL_KEY', 'install_key', 'INSTALL_SECRET', 'install_secret'],
        default => [$key, strtolower($key)],
    };

    foreach ($configKeys as $ck) {
        if (isset($localConfig[$ck])) {
            return $localConfig[$ck];
        }
    }

    return $default;
};

return [
    'driver'   => 'mysql',
    'host'     => (string)$env('DB_HOST', 'localhost'),
    'port'     => (int)$env('DB_PORT', 3307),
    'database' => (string)$env('DB_NAME', 'sistema_gestion_v1'),
    'username' => (string)$env('DB_USER', 'root'),
    'password' => (string)$env('DB_PASS', ''),
    'charset'  => (string)$env('DB_CHARSET', 'utf8mb4'),
    'collation' => (string)$env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    'install_key' => (string)$env('INSTALL_KEY', ''),
    'options'  => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
