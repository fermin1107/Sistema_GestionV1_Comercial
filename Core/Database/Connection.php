<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Core\Database\Connection
 *
 * Responsabilidad única de conexión y manejo transaccional de PDO en Sistema_GestionV1.
 *
 * Características:
 * - Reutilización de instancia PDO (Singleton configurable).
 * - Modo de errores siempre ERRMODE_EXCEPTION.
 * - Charset utf8mb4 con collation adecuada.
 * - Emulación de prepared statements deshabilitada para prepared statements reales.
 * - Control atómico de transacciones: beginTransaction(), commit(), rollBack(), inTransaction().
 * - Wrapper de ejecución transaccional: transaction(callable).
 * - Comprobación de salud de conexión (ping / isConnected).
 * - Asume base preexistente; no ejecuta CREATE DATABASE ni altera la configuración si no existe.
 */
class Connection
{
    private static ?PDO $instance = null;
    private static ?array $activeConfig = null;

    /**
     * Obtiene la conexión PDO singleton actual o crea una nueva si no existe.
     */
    public static function getPdo(?array $configOverride = null): PDO
    {
        if (self::$instance !== null && $configOverride === null) {
            return self::$instance;
        }

        $config = $configOverride ?? self::loadConfig();
        self::$activeConfig = $config;

        $host = (string)($config['host'] ?? 'localhost');
        $port = (int)($config['port'] ?? 3306);
        $dbname = (string)($config['database'] ?? 'sistema_gestion_v1');
        $user = (string)($config['username'] ?? 'root');
        $pass = (string)($config['password'] ?? '');
        $charset = (string)($config['charset'] ?? 'utf8mb4');
        $collation = (string)($config['collation'] ?? 'utf8mb4_unicode_ci');

        $options = $config['options'] ?? [];
        $defaultOptions = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            (defined("Pdo\\Mysql::ATTR_INIT_COMMAND") ? \Pdo\Mysql::ATTR_INIT_COMMAND : (defined("PDO::MYSQL_ATTR_INIT_COMMAND") ? \PDO::MYSQL_ATTR_INIT_COMMAND : 1002)) => "SET NAMES '{$charset}' COLLATE '{$collation}'",
        ];
        $mergedOptions = array_replace($defaultOptions, $options);

        // Intentar conectar directamente a la base indicada
        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

        try {
            self::$instance = new PDO($dsn, $user, $pass, $mergedOptions);
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error de conexión a la base de datos [{$dbname}@{$host}:{$port}]: " . $e->getMessage(),
                (int)$e->getCode(),
                $e
            );
        }

        // Asegurar variables de entorno MySQL para UTF-8 y collation estricta
        self::$instance->exec("SET NAMES '{$charset}' COLLATE '{$collation}'");

        return self::$instance;
    }

    /**
     * Comprueba si la conexión PDO está activa y responde.
     */
    public static function ping(): bool
    {
        try {
            $pdo = self::getPdo();
            return (bool)$pdo->query('SELECT 1')->fetchColumn();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Informa si hay una instancia PDO creada actualmente.
     */
    public static function isConnected(): bool
    {
        return self::$instance !== null;
    }

    /**
     * Inicia una transacción SQL.
     */
    public static function beginTransaction(): bool
    {
        return self::getPdo()->beginTransaction();
    }

    /**
     * Confirma una transacción SQL activa.
     */
    public static function commit(): bool
    {
        return self::getPdo()->commit();
    }

    /**
     * Revierte una transacción SQL activa.
     */
    public static function rollBack(): bool
    {
        if (self::inTransaction()) {
            return self::getPdo()->rollBack();
        }
        return false;
    }

    /**
     * Verifica si existe una transacción activa.
     */
    public static function inTransaction(): bool
    {
        return self::getPdo()->inTransaction();
    }

    /**
     * Ejecuta una rutina dentro de una transacción segura con auto-commit y auto-rollback.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     * @throws \Throwable
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::getPdo();
        $isOuterTransaction = !$pdo->inTransaction();

        if ($isOuterTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $result = $callback($pdo);
            if ($isOuterTransaction && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($isOuterTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Desconecta la instancia actual (útil para pruebas y aislamiento).
     */
    public static function disconnect(): void
    {
        self::$instance = null;
        self::$activeConfig = null;
    }

    /**
     * Permite inyectar un PDO mockeado para pruebas unitarias.
     */
    public static function setPdo(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }

    /**
     * Carga la configuración desde config/database.php.
     */
    public static function loadConfig(): array
    {
        $path = dirname(__DIR__, 2) . '/config/database.php';
        if (!file_exists($path)) {
            throw new RuntimeException("Archivo de configuración no encontrado: {$path}");
        }
        return require $path;
    }
}

if (!class_exists('Core\\Database\\Connection')) {
    class_alias(Connection::class, 'Core\\Database\\Connection');
}
