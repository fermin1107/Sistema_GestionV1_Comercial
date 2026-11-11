<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * ModuleAssetHandler
 *
 * Sirve de forma segura assets estáticos exclusivos de módulos (CSS, JS, imágenes)
 * ubicados en Modules/{Modulo}/Assets/ hacia el navegador público sin necesidad de build tools.
 * Protege contra directory traversal y restringe extensiones permitidas.
 */
class ModuleAssetHandler
{
    /** @var array<string, string> */
    private const MIME_TYPES = [
        'css'   => 'text/css; charset=utf-8',
        'js'    => 'application/javascript; charset=utf-8',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'svg'   => 'image/svg+xml',
        'webp'  => 'image/webp',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
    ];

    private string $modulesBasePath;

    public function __construct(?string $modulesBasePath = null)
    {
        $this->modulesBasePath = $modulesBasePath ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Modules';
    }

    public function handle(): void
    {
        $module = isset($_GET['module']) && is_string($_GET['module']) ? trim($_GET['module']) : '';
        $file = isset($_GET['file']) && is_string($_GET['file']) ? trim($_GET['file']) : '';
        $this->serve($module, $file);
    }

    /**
     * Sirve el asset del módulo validando seguridad, tipo MIME y límites de directorio.
     */
    public function serve(string $module, string $file): void
    {
        // 1. Validar nombre de módulo
        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $module)) {
            http_response_code(400);
            exit('Módulo no válido.');
        }

        // 2. Limpiar y validar path relativo del asset
        $cleanFile = str_replace(['..', '\\'], ['', '/'], $file);
        $cleanFile = ltrim($cleanFile, '/');

        if ($cleanFile === '') {
            http_response_code(400);
            exit('Archivo no especificado.');
        }

        // 3. Validar extensión permitida
        $ext = strtolower(pathinfo($cleanFile, PATHINFO_EXTENSION));
        if (!isset(self::MIME_TYPES[$ext])) {
            http_response_code(403);
            exit('Tipo de asset no permitido.');
        }

        // 4. Resolver ruta absoluta y validar que pertenezca al directorio Assets del módulo
        $moduleDirName = $module;
        if ($moduleDirName === 'Articulos' && !is_dir($this->modulesBasePath . DIRECTORY_SEPARATOR . 'Articulos')) {
            $moduleDirName = 'ListaPrecios';
        }
        $moduleAssetsDir = realpath($this->modulesBasePath . DIRECTORY_SEPARATOR . $moduleDirName . DIRECTORY_SEPARATOR . 'Assets');
        if ($moduleAssetsDir === false || !is_dir($moduleAssetsDir)) {
            http_response_code(404);
            exit('Directorio de assets del módulo no encontrado.');
        }

        $targetPath = realpath($moduleAssetsDir . DIRECTORY_SEPARATOR . $cleanFile);
        if ($targetPath === false || !file_exists($targetPath)) {
            http_response_code(404);
            exit('Asset no encontrado.');
        }

        if (!str_starts_with($targetPath, $moduleAssetsDir)) {
            http_response_code(403);
            exit('Acceso denegado fuera del módulo.');
        }

        // 5. Servir asset con headers óptimos
        $mime = self::MIME_TYPES[$ext];
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($targetPath));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');

        readfile($targetPath);
        exit;
    }

    /**
     * Garantiza la existencia de junctions/enlaces simbólicos en public/module-assets/
     * para que cualquier servidor (incluido el CLI de PHP) sirva los archivos estáticos directamente.
     */
    public static function ensureSymlinks(string $publicPath, string $modulesPath): void
    {
        $targetBase = $publicPath . DIRECTORY_SEPARATOR . 'module-assets';
        if (!is_dir($targetBase)) {
            @mkdir($targetBase, 0777, true);
        }
        if (!is_dir($modulesPath)) {
            return;
        }

        $dirs = @scandir($modulesPath);
        if (!$dirs) {
            return;
        }

        foreach ($dirs as $mod) {
            if ($mod === '.' || $mod === '..') {
                continue;
            }
            $modAssets = $modulesPath . DIRECTORY_SEPARATOR . $mod . DIRECTORY_SEPARATOR . 'Assets';
            $dest = $targetBase . DIRECTORY_SEPARATOR . $mod;
            if (is_dir($modAssets) && !file_exists($dest)) {
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    $winDest = str_replace('/', '\\', $dest);
                    $winSrc = str_replace('/', '\\', $modAssets);
                    @exec("cmd /c mklink /J \"{$winDest}\" \"{$winSrc}\"");
                } else {
                    @symlink($modAssets, $dest);
                }
            }
        }
    }

    /**
     * Generador de URL pública para un asset de módulo servido por el Front Controller.
     */
    public static function url(string $module, string $relativeAssetPath): string
    {
        return url('/module-assets/' . rawurlencode($module) . '/' . ltrim($relativeAssetPath, '/'));
    }
}

