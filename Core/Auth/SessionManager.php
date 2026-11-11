<?php

declare(strict_types=1);

namespace App\Core\Auth;

/**
 * SessionManager
 *
 * Gestión centralizada y segura de sesiones nativas de PHP en MuranoV2.
 * Configura parámetros de cookies seguras (HttpOnly, SameSite, Secure),
 * previene fijación de sesión mediante regeneración de ID y provee
 * destrucción completa al cerrar sesión.
 */
class SessionManager
{
    private static bool $started = false;

    /**
     * Retorna el nombre de la cookie de sesión del sistema, aislado por instalación.
     * Previene colisiones entre múltiples instalaciones alojadas en el mismo dominio
     * (ej: /Sistema_GestionV1/ y /Sistema_GestionV1_demo/).
     */
    public static function getSessionName(): string
    {
        $root = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
        $hash = substr(hash('sha256', $root), 0, 8);
        return 'APP_SESSID_' . $hash;
    }

    /**
     * Comprueba si el cliente envió la cookie de sesión activa de esta instalación.
     */
    public static function hasSessionCookie(): bool
    {
        $name = self::getSessionName();
        return !empty($_COOKIE[$name]);
    }

    /**
     * Inicia la sesión PHP con parámetros de seguridad estrictos.
     * Garantiza que la sesión esté activa antes de emitir headers o generar tokens.
     */
    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        if (php_sapi_name() === 'cli') {
            if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
                @session_start();
            }
            self::$started = true;
            return;
        }

        if (headers_sent()) {
            return;
        }

        $sessionName = self::getSessionName();

        // Nombre único de sesión por instalación para evitar colisiones con otras apps en el mismo host
        if (session_name() !== $sessionName) {
            session_name($sessionName);
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        );

        $cookiePath = \App\Core\Support\Url::basePath();
        if ($cookiePath === '') {
            $cookiePath = '/';
        }

        // Configuración de cookie de sesión segura acotada a la instalación actual
        session_set_cookie_params([
            'lifetime' => 0, // Expira al cerrar el navegador
            'path'     => $cookiePath,
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::$started = true;
    }

    /**
     * Regenera el identificador de sesión para mitigar Session Fixation.
     * Preserva íntegramente los datos de $_SESSION.
     */
    public static function regenerate(bool $deleteOldSession = true): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            $data = $_SESSION;
            session_regenerate_id($deleteOldSession);
            $_SESSION = $data;
        }
    }

    /**
     * Destruye completamente la sesión activa y elimina su cookie.
     */
    public static function destroy(): void
    {
        self::start();

        $_SESSION = [];

        if (php_sapi_name() !== 'cli' && !headers_sent() && ini_get('session.use_cookies')) {
            $isHttps = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            );

            $cookiePath = \App\Core\Support\Url::basePath();
            if ($cookiePath === '') {
                $cookiePath = '/';
            }

            $sessionName = self::getSessionName();
            $cookiesToClean = array_unique([$sessionName, 'APP_SESSID', 'MURANO_SESSID']);
            $pathsToClean = array_unique([$cookiePath, '/']);

            foreach ($cookiesToClean as $cName) {
                foreach ($pathsToClean as $p) {
                    setcookie($cName, '', [
                        'expires'  => 1,
                        'path'     => $p,
                        'domain'   => '',
                        'secure'   => $isHttps,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }
            }
        }

        if (php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $sessionName = session_name();
        if (isset($_COOKIE[$sessionName])) {
            unset($_COOKIE[$sessionName]);
        }

        self::$started = false;
    }


    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }
}
