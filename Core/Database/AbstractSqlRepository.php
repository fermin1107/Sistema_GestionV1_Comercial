<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use PDOStatement;

/**
 * Base abstracta para Repositorios SQL en Sistema_GestionV1.
 *
 * Provee acceso seguro a PDO y métodos de conveniencia para
 * ejecución de prepared statements y recuperación de datos.
 */
abstract class AbstractSqlRepository
{
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * Prepara una sentencia SQL.
     */
    protected function prepare(string $sql): PDOStatement
    {
        return $this->pdo->prepare($sql);
    }

    /**
     * Prepara y ejecuta una sentencia con parámetros seguros.
     */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Ejecuta una consulta y retorna un único registro o null.
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->execute($sql, $params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /**
     * Ejecuta una consulta y retorna todos los registros asociados.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retorna el último ID autoincremental generado.
     */
    protected function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }
}
