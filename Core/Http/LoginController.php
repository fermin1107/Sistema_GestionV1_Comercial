<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Auth\Auth;
use App\Core\Auth\SessionManager;
use App\Core\Security\Csrf;
use App\Core\Security\RateLimiter;

/**
 * LoginController
 *
 * Front Controller para el ciclo de autenticación: presentación del formulario
 * de acceso, validación de credenciales con hash, rate limiting, CSRF y cierre de sesión.
 */
class LoginController
{
    /** @var array<string, mixed> */
    private array $company;

    public function __construct()
    {
        $this->company = company();
    }

    public function showLoginForm(): void
    {
        SessionManager::start();

        if (Auth::check()) {
            redirect('/');
        }

        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Asegurar que el token CSRF para el formulario esté generado en sesión
        Csrf::token();

        $company = $this->company;
        $error = null;
        $usuario = '';

        require dirname(__DIR__) . '/UI/Auth/login.php';
    }

    public function login(): void
    {
        SessionManager::start();

        $input = $this->obtenerInput();
        $usuario = trim((string)($input['usuario'] ?? ''));
        $password = (string)($input['password'] ?? '');

        // 1. VALIDACIÓN CSRF (exclusivamente en peticiones mutacionales POST)
        $candidateToken = isset($input['_csrf_token']) ? (string)$input['_csrf_token'] : null;
        if (!Csrf::validateRequest($candidateToken, false)) {
            $errorMsg = 'Token de seguridad inválido o sesión expirada.';
            if ($this->esperaJson()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $errorMsg], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $company = $this->company;
            $error = $errorMsg;
            require dirname(__DIR__) . '/UI/Auth/login.php';
            return;
        }

        if ($usuario === '' || $password === '') {
            $errorMsg = 'Debe ingresar su usuario y contraseña.';
            if ($this->esperaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $errorMsg], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $company = $this->company;
            $error = $errorMsg;
            require dirname(__DIR__) . '/UI/Auth/login.php';
            return;
        }

        // 2. RATE LIMITING (5 intentos dentro de 10 minutos)
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $rateKey = 'login_' . md5($ip . '_' . strtolower($usuario));

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $secondsRemaining = RateLimiter::availableIn($rateKey);
            $errorMsg = "Demasiados intentos fallidos. Por favor espere {$secondsRemaining} segundos antes de volver a intentar.";
            if ($this->esperaJson()) {
                http_response_code(429);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $errorMsg, 'retry_after' => $secondsRemaining], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $company = $this->company;
            $error = $errorMsg;
            require dirname(__DIR__) . '/UI/Auth/login.php';
            return;
        }

        // 3. INTENTO DE AUTENTICACIÓN
        $autenticado = Auth::login($usuario, $password);

        if ($autenticado) {
            // Limpiar contador de intentos fallidos tras login exitoso
            RateLimiter::clear($rateKey);

            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'  => true,
                    'redirect' => url('/'),
                    'user'     => Auth::user(),
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/');
        }

        // Incrementar contador de intentos fallidos
        RateLimiter::hit($rateKey, 600);

        $errorMsg = 'Usuario o contraseña incorrectos, o la cuenta se encuentra desactivada.';
        if ($this->esperaJson()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => $errorMsg], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $company = $this->company;
        $error = $errorMsg;
        require dirname(__DIR__) . '/UI/Auth/login.php';
    }

    public function logout(): void
    {
        Csrf::validateRequest();
        Auth::logout();

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'redirect' => url('/login')], JSON_UNESCAPED_UNICODE);
            exit;
        }

        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        redirect('/login');
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerInput(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $_POST;
    }

    private function esperaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($accept, 'application/json') ||
               str_contains($contentType, 'application/json') ||
               strtolower($xReq) === 'xmlhttprequest';
    }
}
