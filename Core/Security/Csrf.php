<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Auth\SessionManager;

/**
 * Csrf
 *
 * Protección centralizada contra Cross-Site Request Forgery (CSRF).
 * Genera tokens criptográficamente seguros y valida peticiones mutacionales.
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const FIELD_NAME = '_csrf_token';

    /**
     * Retorna el token CSRF activo para la sesión o genera uno nuevo si no existe.
     */
    public static function token(): string
    {
        SessionManager::start();
        $token = SessionManager::get(self::SESSION_KEY);

        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            SessionManager::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Regenera el token CSRF en sesión.
     */
    public static function regenerate(): string
    {
        SessionManager::start();
        $token = bin2hex(random_bytes(32));
        SessionManager::set(self::SESSION_KEY, $token);
        return $token;
    }

    /**
     * Comprueba si un token candidato coincide con el token de sesión activo.
     */
    public static function validate(?string $candidateToken = null): bool
    {
        SessionManager::start();
        $sessionToken = SessionManager::get(self::SESSION_KEY);

        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        if ($candidateToken === null) {
            $candidateToken = self::extractTokenFromRequest();
        }

        if ($candidateToken === null || $candidateToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $candidateToken);
    }

    /**
     * Genera el input hidden HTML listo para incrustar en formularios.
     */
    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . $token . '">';
    }

    /**
     * Valida la petición actual si es mutacional (POST, PUT, DELETE, PATCH).
     * Solamente se ejecuta en métodos mutacionales; en GET retorna true sin verificar.
     * Si no se especifica $candidateToken, lo extrae de la petición actual.
     * Si $abortOnError es true y el token no es válido, aborta la ejecución con HTTP 403 Forbidden.
     */
    public static function validateRequest(?string $candidateToken = null, bool $abortOnError = true): bool
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            return true;
        }

        $isValid = self::validate($candidateToken);

        if (!$isValid && $abortOnError) {
            http_response_code(403);
            if (self::isJsonRequest()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => 'Token de seguridad CSRF inválido o expirado.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>403 - Seguridad</title>';
            echo '<style>body{font-family:sans-serif; background:#0f172a; color:#f8fafc; display:flex; align-items:center; justify-content:center; height:100vh; margin:0;} .box{text-align:center; max-width:440px; padding:32px; background:#1e293b; border-radius:12px; border:1px solid #334155;} h1{color:#ef4444; margin-top:0;} a{color:#f59e0b; text-decoration:none; font-weight:bold;}</style></head>';
            echo '<body><div class="box"><h1>403 Forbidden</h1><p>La solicitud fue rechazada por token CSRF inválido o sesión expirada. Por favor vuelva a intentarlo.</p><a href="/">Volver</a></div></body></html>';
            exit;
        }

        return $isValid;
    }

    private static function extractTokenFromRequest(): ?string
    {
        if (!empty($_POST[self::FIELD_NAME]) && is_string($_POST[self::FIELD_NAME])) {
            return $_POST[self::FIELD_NAME];
        }

        if (!empty($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
            return $_POST['csrf_token'];
        }

        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_SERVER['HTTP_X_XSRF_TOKEN'] ?? null);
        if (is_string($headerToken) && $headerToken !== '') {
            return $headerToken;
        }

        // Si es JSON en php://input (insensible a mayúsculas o cabeceras alteradas por proxy)
        $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
        $raw = (string)file_get_contents('php://input');
        if ($raw !== '' && (stripos($contentType, 'application/json') !== false || str_starts_with(ltrim($raw), '{'))) {
            $data = json_decode($raw, true);
            if (is_array($data)) {
                if (!empty($data[self::FIELD_NAME]) && is_string($data[self::FIELD_NAME])) {
                    return $data[self::FIELD_NAME];
                }
                if (!empty($data['csrf_token']) && is_string($data['csrf_token'])) {
                    return $data['csrf_token'];
                }
            }
        }

        if (!empty($_GET[self::FIELD_NAME]) && is_string($_GET[self::FIELD_NAME])) {
            return $_GET[self::FIELD_NAME];
        }

        return null;
    }

    private static function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($accept, 'application/json') ||
               str_contains($contentType, 'application/json') ||
               strtolower($xReq) === 'xmlhttprequest';
    }
}
