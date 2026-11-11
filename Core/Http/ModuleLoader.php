<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * ModuleLoader
 *
 * Descubridor y cargador minimalista de módulos para MuranoV2.
 * Escanea Modules/*, detecta el descriptor Module.php de cada módulo
 * y registra automáticamente sus rutas en el Router general.
 *
 * Permite que la incorporación de nuevos módulos (ej. Clientes, Facturación, Stock)
 * no requiera modificar public/index.php ni ningún otro módulo.
 */
class ModuleLoader
{
    private string $modulesPath;

    public function __construct(?string $modulesPath = null)
    {
        $this->modulesPath = $modulesPath ?? (dirname(__DIR__, 2) . '/Modules');
    }

    /**
     * Descubre todos los módulos activos y registra sus rutas en el Router.
     */
    public function registerRoutes(Router $router): void
    {
        if (!is_dir($this->modulesPath)) {
            return;
        }

        $entries = scandir($this->modulesPath);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $moduleDir = $this->modulesPath . '/' . $entry;
            $moduleDescriptorFile = $moduleDir . '/Module.php';

            if (is_dir($moduleDir) && file_exists($moduleDescriptorFile)) {
                $moduleClass = 'App\\Modules\\' . $entry . '\\Module';

                // Garantizar carga si todavía no fue resuelto por PSR-4
                if (!class_exists($moduleClass, false) && file_exists($moduleDescriptorFile)) {
                    require_once $moduleDescriptorFile;
                }

                if (class_exists($moduleClass) && method_exists($moduleClass, 'getRoutes')) {
                    $routes = $moduleClass::getRoutes();
                    if (is_array($routes)) {
                        $router->registerModuleRoutes($routes);
                    }
                }
            }
        }
    }

    /**
     * Retorna el mapa de módulos descubiertos [id => class-string].
     *
     * @return array<string, class-string>
     */
    public function getDiscoveredModules(): array
    {
        $modules = [];
        if (!is_dir($this->modulesPath)) {
            return $modules;
        }

        $entries = scandir($this->modulesPath);
        if ($entries === false) {
            return $modules;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $moduleDir = $this->modulesPath . '/' . $entry;
            $moduleDescriptorFile = $moduleDir . '/Module.php';

            if (is_dir($moduleDir) && file_exists($moduleDescriptorFile)) {
                $moduleClass = 'App\\Modules\\' . $entry . '\\Module';
                if (!class_exists($moduleClass, false) && file_exists($moduleDescriptorFile)) {
                    require_once $moduleDescriptorFile;
                }
                if (class_exists($moduleClass)) {
                    $modules[$entry] = $moduleClass;
                }
            }
        }

        return $modules;
    }

    /**
     * Retorna los items de navegación declarados por todos los módulos descubiertos,
     * indexados por su identificador de navegación (e.g. 'clientes', 'presupuestos').
     *
     * @return array<string, array<string, mixed>>
     */
    public function getNavigation(): array
    {
        $items = [];
        foreach ($this->getDiscoveredModules() as $moduleName => $moduleClass) {
            if (method_exists($moduleClass, 'getNavigation')) {
                $nav = $moduleClass::getNavigation();
                if (is_array($nav) && !empty($nav['id'])) {
                    $items[(string)$nav['id']] = $nav;
                }
            }
        }

        return $items;
    }

    /**
     * Retorna los items de navegación activos descubiertos (con memoización estática).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getActiveNavigation(?string $modulesPath = null): array
    {
        static $cached = null;
        if ($cached === null) {
            $loader = new self($modulesPath);
            $cached = $loader->getNavigation();
        }

        return $cached;
    }
}
