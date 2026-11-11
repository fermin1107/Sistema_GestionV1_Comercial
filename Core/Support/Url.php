<?php

declare(strict_types=1);

namespace App\Core\Support;

/**
 * Gestor universal de URLs base y relativas para MuranoV2.
 * Permite que el sistema funcione transparentemente tanto en la raíz de un dominio (ej: http://localhost:8000/)
 * como en un subdirectorio de hosting compartido (ej: https://dominio.com/sistema/ o https://dominio.com/muranov2/public/).
 */
class Url
{
    private static ?string $basePath = null;

    /**
     * Permite reiniciar o forzar el basePath en pruebas unitarias o entornos simulados.
     */
    public static function setBasePath(?string $path): void
    {
        self::$basePath = $path;
    }

    /**
     * Obtiene el prefijo base de la URL actual.
     * Ejemplo si se ejecuta en http://localhost/muranov2/public -> '/muranov2/public'
     * Ejemplo si se ejecuta en http://localhost:8000/ -> ''
     */
    public static function basePath(): string
    {
        if (self::$basePath !== null) {
            return self::$basePath;
        }

        // Si se define manualmente en config/app.php ('app' => ['base_url' => '/muranov2'])
        $appConfig = self::loadConfig();
        if (!empty($appConfig['app']['base_url'])) {
            $configured = '/' . trim((string)$appConfig['app']['base_url'], '/');
            $configuredPath = ($configured === '/') ? '' : $configured;

            // Si está configurado, verificar que coincida con la solicitud actual (o que no haya REQUEST_URI como en CLI/tests)
            $reqUri = $_SERVER['REQUEST_URI'] ?? '';
            if ($configuredPath === '' || $reqUri === '' || str_starts_with($reqUri, $configuredPath)) {
                self::$basePath = $configuredPath;
                return self::$basePath;
            }
            // Si la URL actual no coincide con lo configurado (ej. renombre de subcarpeta en hosting),
            // se continúa a la detección automática dinámica para evitar 404.
        }

        // Si se ejecuta en servidor de desarrollo CLI (ej: php -S localhost:8000 -t public) sin base_url definida
        if (php_sapi_name() === 'cli-server') {
            self::$basePath = '';
            return self::$basePath;
        }

        // Si DOCUMENT_ROOT apunta directamente al directorio public (VirtualHost o dominio raíz)
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
        $publicDir = str_replace('\\', '/', realpath(dirname(__DIR__, 2) . '/public') ?: '');
        if ($docRoot !== '' && $publicDir !== '' && $docRoot === $publicDir) {
            self::$basePath = '';
            return self::$basePath;
        }

        // Detección automática basada en SCRIPT_NAME de $_SERVER
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = dirname($scriptName);
        $dir = str_replace('\\', '/', $dir);
        $dir = rtrim($dir, '/');

        // Si $dir termina en '/public', pero la URL solicitada no contiene '/public'
        // (ej: acceso mediante el .htaccess raíz /Sistema_GestionV1/ sin exponer /public),
        // el basePath real para el navegador debe ser la carpeta contenedora.
        $reqUri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_ends_with($dir, '/public') && !str_contains($reqUri, '/public')) {
            $dir = substr($dir, 0, -7);
        }

        // Si es '.' o '/' significa raíz
        if ($dir === '' || $dir === '.' || $dir === '/') {
            self::$basePath = '';
        } else {
            self::$basePath = $dir;
        }

        return self::$basePath;
    }

    /**
     * Genera una URL relativa al basePath del proyecto.
     * Ej: Url::to('/presupuestos') -> '/muranov2/public/presupuestos' o '/presupuestos'
     */
    public static function to(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $base = self::basePath();
        $trimmedPath = '/' . ltrim($path, '/');

        if ($trimmedPath === '/' && $base !== '') {
            return $base . '/';
        }

        return $base . $trimmedPath;
    }

    /**
     * Genera una URL para assets públicos.
     * Ej: Url::asset('assets/css/theme.css') -> '/muranov2/public/assets/css/theme.css'
     */
    public static function asset(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $trimmed)) {
            return $trimmed;
        }

        $base = self::basePath();
        if ($base !== '' && str_starts_with($trimmed, $base . '/')) {
            return $trimmed;
        }

        return self::to('/' . ltrim($trimmed, '/'));
    }

    /**
     * Redirecciona de forma segura respetando el basePath.
     */
    public static function redirect(string $path): never
    {
        $target = self::to($path);
        header('Location: ' . $target);
        exit;
    }

    private static function loadConfig(): array
    {
        static $cfg = null;
        if ($cfg === null) {
            $file = dirname(__DIR__, 2) . '/config/app.php';
            if (file_exists($file)) {
                $cfg = require $file;
            } else {
                $cfg = [];
            }
        }
        return is_array($cfg) ? $cfg : [];
    }
}
