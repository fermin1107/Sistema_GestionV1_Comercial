<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Router minimalista y liviano de MuranoV2
 *
 * Soporta registro de rutas por método HTTP, parámetros dinámicos con regex ({id}, {file:.+}),
 * inyección de parámetros en el controlador/$_GET, y ejecución mediante Front Controller.
 */
class Router
{
    /** @var array<int, array{methods: array<string>, pattern: string, regex: string, handler: mixed}> */
    private array $routes = [];

    /**
     * Registra una ruta genérica.
     *
     * @param string|array<string> $methods
     */
    public function add(string|array $methods, string $pattern, mixed $handler): self
    {
        $methods = array_map('strtoupper', (array)$methods);
        $regex = $this->compilePattern($pattern);

        $this->routes[] = [
            'methods' => $methods,
            'pattern' => $pattern,
            'regex' => $regex,
            'handler' => $handler,
        ];

        return $this;
    }

    public function get(string $pattern, mixed $handler): self
    {
        return $this->add(['GET', 'HEAD'], $pattern, $handler);
    }

    public function post(string $pattern, mixed $handler): self
    {
        return $this->add(['POST'], $pattern, $handler);
    }

    public function any(string $pattern, mixed $handler): self
    {
        return $this->add(['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'], $pattern, $handler);
    }

    /**
     * Registra un conjunto asociativo de definiciones de rutas de un módulo.
     *
     * @param array<string, array<string, mixed>> $routes
     */
    public function registerModuleRoutes(array $routes): self
    {
        foreach ($routes as $route) {
            $methods = (array)($route['methods'] ?? ['GET']);
            $pattern = (string)($route['pattern'] ?? '');
            $controller = $route['controller'] ?? null;
            $action = (string)($route['action'] ?? 'handle');

            if ($controller !== null && $pattern !== '') {
                $this->add($methods, $pattern, [$controller, $action]);
            }
        }

        return $this;
    }

    /**
     * Resuelve y despacha la petición HTTP actual.
     */
    public function dispatch(?string $method = null, ?string $uri = null): void
    {
        $method = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $rawUri = $uri ?? ($_SERVER['REQUEST_URI'] ?? '/');

        $path = (string)parse_url($rawUri, PHP_URL_PATH);
        $basePath = \App\Core\Support\Url::basePath();
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        $path = '/' . trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        foreach ($this->routes as $route) {
            if (!in_array($method, $route['methods'], true) && !in_array('ANY', $route['methods'], true)) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = $v;
                        if (!isset($_GET[$k])) {
                            $_GET[$k] = $v;
                        }
                    }
                }

                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        $this->renderNotFound($path);
    }

    /**
     * Compila un patrón de URL a expresión regular.
     * Ejemplo: /presupuestos/{id} => ^/presupuestos/(?P<id>[^/]+)$
     * Ejemplo: /module-assets/{module}/{file:.+} => ^/module-assets/(?P<module>[^/]+)/(?P<file>.+)$
     */
    private function compilePattern(string $pattern): string
    {
        $trimmed = '/' . trim($pattern, '/');
        if ($trimmed === '//') {
            $trimmed = '/';
        }

        $regex = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::([^\}]+))?\}/', function (array $m) {
            $name = $m[1];
            $subpattern = isset($m[2]) && $m[2] !== '' ? $m[2] : '[^/]+';
            return '(?P<' . $name . '>' . $subpattern . ')';
        }, $trimmed);

        return '#^' . $regex . '$#u';
    }

    /**
     * Invoca el handler asociado a la ruta con resolución de parámetros.
     *
     * @param array<string, string> $params
     */
    private function invokeHandler(mixed $handler, array $params): void
    {
        if (is_callable($handler)) {
            $handler(...$params);
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $instance = is_object($class) ? $class : new $class();
            if (method_exists($instance, $method)) {
                try {
                    $ref = new \ReflectionMethod($instance, $method);
                    $args = [];
                    foreach ($ref->getParameters() as $param) {
                        $name = $param->getName();
                        if (array_key_exists($name, $params)) {
                            $args[] = $params[$name];
                        } elseif ($param->isDefaultValueAvailable()) {
                            $args[] = $param->getDefaultValue();
                        } else {
                            $args[] = null;
                        }
                    }
                    $instance->$method(...$args);
                } catch (\Throwable $e) {
                    $instance->$method(...array_values($params));
                }
                return;
            }
        }

        if (is_string($handler) && class_exists($handler)) {
            $instance = new $handler();
            if (method_exists($instance, 'handle')) {
                $instance->handle(...array_values($params));
                return;
            }
            if (is_callable($instance)) {
                $instance(...array_values($params));
                return;
            }
        }

        throw new \RuntimeException('Handler de ruta no ejecutable o método no encontrado.');
    }

    private function renderNotFound(string $path): void
    {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>404 - Página no encontrada</title>';
        echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">';
        echo '<style>body{font-family:"Plus Jakarta Sans",sans-serif; background:#0f172a; color:#f8fafc; display:flex; align-items:center; justify-content:center; height:100vh; margin:0;} .box{text-align:center; max-width:480px; padding:32px; background:#1e293b; border-radius:12px; border:1px solid #334155;} h1{font-size:42px; font-weight:800; margin:0 0 8px 0; color:#f59e0b;} p{color:#94a3b8; font-size:14px; margin-bottom:24px;} a{display:inline-block; padding:10px 20px; background:#f59e0b; color:#0f172a; font-weight:700; border-radius:8px; text-decoration:none; font-size:13px;}</style></head>';
        echo '<body><div class="box"><h1>404</h1><h2>Ruta no encontrada</h2><p>No se encontró ningún recurso en <code>' . htmlspecialchars($path, ENT_QUOTES) . '</code>.</p><a href="/">Volver al Inicio</a></div></body></html>';
        exit;
    }
}
