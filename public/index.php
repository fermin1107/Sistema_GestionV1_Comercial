<?php

declare(strict_types=1);

// Cargar autoloader y configuración
require_once __DIR__ . '/../vendor/autoload.php';
$appConfig = require __DIR__ . '/../config/app.php';

// Manejo de errores según entorno (en producción no imprimir warnings de módulos del servidor como snuffleupagus)
$isProduction = ($appConfig['app']['environment'] ?? 'production') === 'production';
if ($isProduction) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
} else {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
}

// Servidor de desarrollo integrado de PHP: servir directamente archivos estáticos existentes
if (php_sapi_name() === 'cli-server') {
    $rawPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    // 1. Comprobar si existe físicamente relativo a DOCUMENT_ROOT (ej: C:\xampp\htdocs\MuranoV2_Hosting\public\...)
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($docRoot !== '') {
        $candidate1 = rtrim($docRoot, '/') . '/' . ltrim($rawPath, '/');
        if ($rawPath !== '/' && file_exists($candidate1) && !is_dir($candidate1)) {
            return false;
        }
    }

    // 2. Comprobar si existe físicamente relativo a la carpeta public/ actual
    $cleanPath = $rawPath;
    $base = \App\Core\Support\Url::basePath();
    if ($base !== '' && str_starts_with($rawPath, $base . '/')) {
        $cleanPath = substr($rawPath, strlen($base));
    }
    $candidate2 = __DIR__ . '/' . ltrim($cleanPath, '/');
    if ($cleanPath !== '/' && file_exists($candidate2) && !is_dir($candidate2)) {
        return false;
    }
}

date_default_timezone_set($appConfig['app']['timezone'] ?? 'America/Argentina/Buenos_Aires');

use App\Core\Auth\Auth;
use App\Core\Http\DashboardController;
use App\Core\Http\InstallController;
use App\Core\Http\LoginController;
use App\Core\Http\ModuleAssetHandler;
use App\Core\Http\ModuleLoader;
use App\Core\Http\Router;

// Despacho y ciclo de vida del Front Controller
try {
    // Iniciar sesión segura de MuranoV2
    Auth::startSession();

    // Normalizar la ruta solicitada antes del despacho
    $uriPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $basePath = \App\Core\Support\Url::basePath();
    if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
        $uriPath = substr($uriPath, strlen($basePath));
    }
    $path = '/' . trim($uriPath, '/');
    if ($path === '//') {
        $path = '/';
    }

    // Si la base de datos no está instalada y se ingresa a la raíz, redirigir al instalador
    if ($path === '/' && !InstallController::isInstalled()) {
        redirect('/instalar');
    }

    // Asegurar enlaces de assets modulares (protegido contra restricciones de hostings compartidos)
    try {
        if (function_exists('symlink')) {
            ModuleAssetHandler::ensureSymlinks(__DIR__, dirname(__DIR__) . '/Modules');
        }
    } catch (\Throwable) {
        // En hostings donde symlink() está deshabilitado en php.ini, continuar sin interrumpir
    }

    $router = new Router();

    // Rutas del Instalador Web (Protegido por INSTALL_KEY privada)
    $router->get('/instalar', [InstallController::class, 'index']);
    $router->post('/instalar', [InstallController::class, 'install']);

    // Rutas de Autenticación (Públicas)
    $router->get('/login', [LoginController::class, 'showLoginForm']);
    $router->post('/login', [LoginController::class, 'login']);
    $router->post('/logout', [LoginController::class, 'logout']);

    // Rutas Core / Globales
    $router->get('/', [DashboardController::class, 'index']);
    $router->get('/index.php', [DashboardController::class, 'index']);
    $router->get('/module-assets/{module}/{file:.+}', [ModuleAssetHandler::class, 'serve']);

    // Descubrimiento y registro automático de módulos
    $moduleLoader = new ModuleLoader();
    $moduleLoader->registerRoutes($router);

    // Protección Global: Toda ruta operativa exige usuario autenticado (salvo /login, /logout, /instalar, assets y vista pública por token del cotizador)
    $isPublic = ($path === '/login' ||
                 $path === '/logout' ||
                 $path === '/instalar' ||
                 str_starts_with($path, '/assets/') ||
                 str_starts_with($path, '/module-assets/') ||
                 preg_match('#^/cotizador/publico/[A-Za-z0-9_\-]+(?:/pdf)?$#', $path) === 1);

    if (!$isPublic) {
        Auth::requireLogin();
    }

    $router->dispatch();
} catch (\Throwable $e) {
    http_response_code(500);

    // Registro privado de inicialización en storage/logs/ (no accesible vía web, sin exponer contraseñas)
    try {
        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $cleanMessage = preg_replace('/(password|pass|pwd|key|secret|admin_password)\s*(=|=>|:)\s*([^\s,;\'"&]+)/i', '$1$2***', $e->getMessage());
        $cleanTrace = preg_replace('/(password|pass|pwd|key|secret|admin_password)\s*(=|=>|:)\s*([^\s,;\'"&]+)/i', '$1$2***', $e->getTraceAsString());
        $cleanTrace = preg_replace('/(\'(?:password|pass|pwd|key|secret|admin_password)\'\s*=>\s*\')[^\']*(\')/i', '$1***$2', $cleanTrace);
        $cleanTrace = preg_replace('/("(?:password|pass|pwd|key|secret|admin_password)"\s*=>\s*")[^"]*(")/i', '$1***$2', $cleanTrace);

        $logEntry = sprintf(
            "[%s] IP: %s | EXCEPCIÓN: %s: %s en %s:%d\nTraza:\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $ip,
            get_class($e),
            $cleanMessage,
            $e->getFile(),
            $e->getLine(),
            $cleanTrace,
            str_repeat('-', 80)
        );
        @file_put_contents($logDir . '/inicializacion_errores.log', $logEntry, FILE_APPEND | LOCK_EX);
    } catch (\Throwable) {
        // Fallback silencioso si la carpeta de logs no tuviera permisos de escritura
    }

    // Conservar diagnóstico técnico también en el log del servidor
    error_log(sprintf("[%s] Error en Sistema_GestionV1: %s en %s:%d", date('Y-m-d H:i:s'), $e->getMessage(), $e->getFile(), $e->getLine()));

    $isDbError = str_contains($e->getMessage(), 'SQLSTATE') || str_contains($e->getMessage(), 'base de datos');
    echo '<div style="font-family:system-ui,-apple-system,sans-serif; max-width:850px; margin:40px auto; background:#0f172a; color:#f8fafc; border-radius:12px; padding:32px; box-shadow:0 10px 25px rgba(0,0,0,0.5); border:1px solid #334155;">';
    echo '<h2 style="color:#ef4444; margin:0 0 16px 0; font-size:22px;">⚠️ Error de Inicialización del Sistema</h2>';

    if ($isProduction) {
        // En entorno de producción/hosting: NO exponer rutas del servidor, consultas SQL ni trazas de excepciones
        echo '<p style="margin:0 0 12px 0; color:#e2e8f0; font-size:15px; line-height:1.6;">Ha ocurrido un problema técnico al procesar su solicitud. La información de diagnóstico ha sido resguardada en los registros privados del servidor en <code>storage/logs/inicializacion_errores.log</code>.</p>';
        echo '<p style="margin:0; color:#94a3b8; font-size:14px;">Si el inconveniente persiste, por favor comuníquese con el administrador del sistema indicando la fecha y hora del incidente.</p>';
    } else {
        // En entorno local o de desarrollo: mostrar diagnóstico detallado
        if ($isDbError) {
            echo '<div style="background:#451a03; border:1px solid #b45309; color:#fde68a; padding:16px; border-radius:8px; margin-bottom:20px;">';
            echo '<strong style="display:block; margin-bottom:8px; font-size:16px;">Diagnóstico de Base de Datos:</strong>';
            echo '<p style="margin:0 0 8px 0;">No se pudo conectar o consultar la base de datos MySQL.</p>';
            echo '<ul style="margin:0; padding-left:20px; font-size:14px; line-height:1.6;">';
            echo '<li>Verifique que el archivo <code>config/database.local.php</code> (o <code>database_local.php</code>) exista con el usuario, contraseña y base asignados en cPanel/Hosting.</li>';
            echo '<li>Verifique que la clave <code>INSTALL_KEY</code> esté configurada en dicho archivo para permitir la inicialización web.</li>';
            echo '<li>Asegúrese de que el usuario MySQL tenga asignados "Todos los privilegios" (ALL PRIVILEGES) sobre la base.</li>';
            echo '</ul>';
            echo '</div>';
        }
        echo '<p style="margin:0 0 8px 0; color:#94a3b8; font-size:14px;"><strong>Mensaje técnico:</strong> <span style="color:#f1f5f9;">' . htmlspecialchars($e->getMessage()) . '</span></p>';
        echo '<p style="margin:0 0 16px 0; color:#94a3b8; font-size:13px;"><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . ' (línea ' . $e->getLine() . ')</p>';
        echo '<details style="background:#1e293b; padding:12px 16px; border-radius:6px; cursor:pointer;"><summary style="color:#38bdf8; font-weight:600; font-size:13px;">Ver traza completa del error</summary>';
        echo '<pre style="margin-top:12px; padding:12px; background:#020617; border-radius:6px; overflow:auto; font-size:12px; color:#cbd5e1; line-height:1.5;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        echo '</details>';
    }
    echo '</div>';
}

