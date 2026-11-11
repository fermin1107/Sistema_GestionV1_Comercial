<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Auth\SessionManager;

/**
 * RateLimiter
 *
 * Mecanismo liviano de limitación de tasa de solicitudes (Throttling) para prevenir ataques de fuerza bruta.
 * Configurable por IP o nombre de usuario.
 */
class RateLimiter
{
    private static array $memoryStore = [];

    /**
     * Comprueba si se ha superado el máximo de intentos permitidos.
     */
    public static function tooManyAttempts(string $key, int $maxAttempts = 5): bool
    {
        $data = self::get($key);
        if ($data === null) {
            return false;
        }

        if (time() > $data['expires_at']) {
            self::clear($key);
            return false;
        }

        return $data['attempts'] >= $maxAttempts;
    }

    /**
     * Registra un intento fallido y actualiza la ventana de tiempo.
     */
    public static function hit(string $key, int $decaySeconds = 600): int
    {
        $data = self::get($key);
        $now = time();

        if ($data === null || $now > $data['expires_at']) {
            $data = [
                'attempts'   => 1,
                'expires_at' => $now + $decaySeconds,
            ];
        } else {
            $data['attempts']++;
        }

        self::put($key, $data);
        return $data['attempts'];
    }

    /**
     * Retorna los segundos restantes antes de que expire el bloqueo.
     */
    public static function availableIn(string $key): int
    {
        $data = self::get($key);
        if ($data === null) {
            return 0;
        }

        $remaining = $data['expires_at'] - time();
        return max(0, $remaining);
    }

    /**
     * Retorna la cantidad de intentos restantes.
     */
    public static function remainingAttempts(string $key, int $maxAttempts = 5): int
    {
        $data = self::get($key);
        if ($data === null || time() > $data['expires_at']) {
            return $maxAttempts;
        }

        return max(0, $maxAttempts - $data['attempts']);
    }

    /**
     * Limpia los intentos registrados para la clave especificada.
     */
    public static function clear(string $key): void
    {
        unset(self::$memoryStore[$key]);
        SessionManager::start();
        $store = SessionManager::get('_rate_limit_store', []);
        if (isset($store[$key])) {
            unset($store[$key]);
            SessionManager::set('_rate_limit_store', $store);
        }
    }

    /**
     * Limpia toda la memoria de rate limiting (útil para tests).
     */
    public static function resetAll(): void
    {
        self::$memoryStore = [];
        SessionManager::start();
        SessionManager::remove('_rate_limit_store');
    }

    private static function get(string $key): ?array
    {
        if (isset(self::$memoryStore[$key])) {
            return self::$memoryStore[$key];
        }

        SessionManager::start();
        $store = SessionManager::get('_rate_limit_store', []);
        return $store[$key] ?? null;
    }

    private static function put(string $key, array $data): void
    {
        self::$memoryStore[$key] = $data;
        SessionManager::start();
        $store = SessionManager::get('_rate_limit_store', []);
        $store[$key] = $data;
        SessionManager::set('_rate_limit_store', $store);
    }
}
