<?php

declare(strict_types=1);

namespace App\Core\Support;

use RuntimeException;

/**
 * RepositoryFactory
 *
 * Contenedor liviano de resolución para Repositorios en Sistema_GestionV1.
 *
 * Principio:
 * - Sistema_GestionV1 nace sobre MySQL / PDO.
 * - Resuelve automáticamente contratos e interfaces hacia sus implementaciones SQL.
 * - Permite mockeo / inyección directa para pruebas sin acoplar los controladores a PDO.
 */
class RepositoryFactory
{
    /** @var array<string, object> */
    private static array $instances = [];

    /** @var array<string, callable|string> */
    private static array $bindings = [];

    /**
     * Registra un enlace personalizado o closure factory para una interfaz dada.
     */
    public static function bind(string $interface, callable|string $resolver): void
    {
        self::$bindings[$interface] = $resolver;
    }

    /**
     * Resuelve y retorna una instancia del repositorio solicitado.
     *
     * @template T of object
     * @param class-string<T> $interface
     * @return T
     */
    public static function get(string $interface): object
    {
        if (isset(self::$instances[$interface])) {
            return self::$instances[$interface];
        }

        if (isset(self::$bindings[$interface])) {
            $resolver = self::$bindings[$interface];
            $instance = is_callable($resolver) ? $resolver() : new $resolver();
            self::$instances[$interface] = $instance;
            return $instance;
        }

        // Convención automática Sistema_GestionV1 (Objetivo: 100% SQL):
        // Ej: App\Modules\Clientes\Repositories\ClienteRepositoryInterface -> SqlClienteRepository
        $parts = explode('\\', $interface);
        $interfaceName = end($parts);
        $baseName = preg_replace('/Interface$/', '', $interfaceName);
        $sqlClassName = str_replace($interfaceName, 'Sql' . $baseName, $interface);

        if (class_exists($sqlClassName)) {
            $instance = new $sqlClassName();
            self::$instances[$interface] = $instance;
            return $instance;
        }

        throw new RuntimeException("No se encontró implementación SQL ni binding para el repositorio [{$interface}].");
    }

    /**
     * Permite fijar directamente una instancia (muy útil para testing con mocks).
     */
    public static function set(string $interface, object $instance): void
    {
        self::$instances[$interface] = $instance;
    }

    /**
     * Limpia la caché de instancias (útil para aislar tests).
     */
    public static function reset(): void
    {
        self::$instances = [];
        self::$bindings = [];
    }
}
