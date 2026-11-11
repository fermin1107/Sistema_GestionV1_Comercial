<?php

declare(strict_types=1);

use App\Core\Support\Url;

if (!function_exists('url')) {
    /**
     * Genera una URL relativa a la base del sistema.
     */
    function url(string $path = ''): string
    {
        return Url::to($path);
    }
}

if (!function_exists('asset')) {
    /**
     * Genera la URL para un asset estático (CSS, JS, imágenes).
     */
    function asset(string $path): string
    {
        return Url::asset($path);
    }
}

if (!function_exists('redirect')) {
    /**
     * Redirige al path indicado respetando la base del hosting.
     */
    function redirect(string $path): never
    {
        Url::redirect($path);
    }
}

if (!function_exists('company')) {
    /**
     * Acceso centralizado a la configuración de la empresa actual (White-Label).
     * Soporta resolución desde MySQL (tabla empresas) con fallback a config/company.php.
     * Soporta notación por punto: company('theme.color_primario').
     * Si no se pasa clave, devuelve todo el arreglo de configuración de la empresa.
     */
    function company(?string $key = null, mixed $default = null, bool $reload = false): mixed
    {
        $legacyMap = [
            'name'       => 'nombre_comercial',
            'short_name' => 'nombre_corto',
            'address'    => 'direccion',
            'phone'      => 'telefono',
            'website'    => 'web',
            'logo_path'  => 'logo',
        ];

        $targetKey = ($key !== null && isset($legacyMap[$key])) ? $legacyMap[$key] : $key;

        return \App\Core\Company\CompanyManager::get($targetKey, $default, $reload);
    }
}

if (!function_exists('is_test_env')) {
    /**
     * Determina si la aplicación está explícitamente en entorno de pruebas (test).
     */
    function is_test_env(): bool
    {
        $appEnv = getenv('APP_ENV');
        if ($appEnv !== false && strtolower(trim((string)$appEnv)) === 'test') {
            return true;
        }
        if (!empty($_ENV['APP_ENV']) && strtolower(trim((string)$_ENV['APP_ENV'])) === 'test') {
            return true;
        }
        if (!empty($_SERVER['APP_ENV']) && strtolower(trim((string)$_SERVER['APP_ENV'])) === 'test') {
            return true;
        }
        return false;
    }
}

if (!function_exists('validate_test_storage_path')) {
    /**
     * Valida de forma estricta que una ruta de storage de prueba esté confinada
     * dentro de <PROJECT_ROOT>/tests/_storage/.
     * Rechaza cualquier intento de escape, paths relativos peligrosos, unidades de disco arbitrarias o traversal.
     */
    function validate_test_storage_path(?string $candidate): ?string
    {
        if ($candidate === null || trim($candidate) === '') {
            return null;
        }

        $candidate = trim($candidate);

        // Rechazo inmediato ante secuencias de path traversal
        if (str_contains($candidate, '..')) {
            return null;
        }

        $projectRoot = dirname(__DIR__, 2);
        $allowedRoot = $projectRoot . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . '_storage';

        $normalizedCandidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $candidate);
        $normalizedAllowed = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $allowedRoot);

        // Si la ruta recibida es relativa, resolverla respecto al project root
        if (!preg_match('/^[a-zA-Z]:\\\\/', $normalizedCandidate) && !str_starts_with($normalizedCandidate, DIRECTORY_SEPARATOR)) {
            $normalizedCandidate = $projectRoot . DIRECTORY_SEPARATOR . ltrim($normalizedCandidate, DIRECTORY_SEPARATOR);
        }

        $normalizedCandidate = rtrim($normalizedCandidate, DIRECTORY_SEPARATOR);
        $normalizedAllowed = rtrim($normalizedAllowed, DIRECTORY_SEPARATOR);

        // Debe iniciar estrictamente con la ruta base permitida tests/_storage
        if (stripos($normalizedCandidate, $normalizedAllowed) !== 0) {
            return null;
        }

        // Si existe en el sistema de archivos, contrastar con realpath
        if (file_exists($normalizedCandidate)) {
            $realCandidate = realpath($normalizedCandidate);
            $realAllowed = file_exists($normalizedAllowed) ? realpath($normalizedAllowed) : false;
            if ($realCandidate === false || ($realAllowed !== false && stripos($realCandidate, $realAllowed) !== 0)) {
                return null;
            }
            return $realCandidate;
        }

        return $normalizedCandidate;
    }
}

if (!function_exists('storage_path')) {
    /**
     * Retorna la ruta absoluta del directorio de almacenamiento (storage) o una subruta.
     * Blindaje total:
     * - ÚNICAMENTE en entorno TEST (APP_ENV=test) se permite override de storage.
     * - Si APP_ENV != test, se ignoran por completo MURANO_STORAGE_PATH y X-Murano-Test-Storage,
     *   garantizando que ejecuciones normales o productivas jamás utilicen otra ruta que storage/.
     * - Incluso en TEST, la ruta debe estar confinada obligatoriamente dentro de <PROJECT_ROOT>/tests/_storage/.
     */
    function storage_path(?string $subpath = null): string
    {
        $base = null;

        // FAIL CLOSED: En entorno TEST solo se permite resolver dentro de tests/_storage/.
        // Si la ruta falta, es inválida o contiene traversal, se lanza excepción y se detiene la ejecución.
        // NUNCA se hace fallback a storage/ productivo.
        if (is_test_env()) {
            // 1. Variable de entorno CLI / proceso
            $envPath = getenv('MURANO_STORAGE_PATH') ?: ($_ENV['MURANO_STORAGE_PATH'] ?? null);
            if (!$envPath) {
                $envPath = getenv('STORAGE_PATH') ?: ($_ENV['STORAGE_PATH'] ?? null);
            }
            if ($envPath && is_string($envPath)) {
                $base = validate_test_storage_path($envPath);
            }

            // 2. Cabecera HTTP (procesada SOLAMENTE si APP_ENV === 'test' y estrictamente validada)
            if ($base === null && !empty($_SERVER['HTTP_X_MURANO_TEST_STORAGE'])) {
                $headerPath = trim((string)$_SERVER['HTTP_X_MURANO_TEST_STORAGE']);
                $base = validate_test_storage_path($headerPath);
            }

            if ($base === null) {
                $received = $envPath ?? ($_SERVER['HTTP_X_MURANO_TEST_STORAGE'] ?? '(not defined)');
                throw new \RuntimeException("Invalid test storage path: test environment requires a valid storage path confined strictly within tests/_storage/. Received: '{$received}'");
            }
        } else {
            // Producción / ejecución normal: siempre storage productivo inmutable, ignorando overrides externos
            $base = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage';
        }

        $base = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $base), DIRECTORY_SEPARATOR);

        if ($subpath === null || trim($subpath) === '') {
            return $base;
        }

        $sub = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($subpath, '/\\'));
        return $base . DIRECTORY_SEPARATOR . $sub;
    }
}

