<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Repositories;

use App\Core\Database\Connection;
use App\Modules\Articulos\Domain\CategoriaArticulo;
use PDO;

/**
 * MySqlCategoriaRepository
 *
 * Implementación de persistencia basada en MySQL para Categorías de Artículos.
 * Fuente de verdad runtime: tabla `categorias`.
 *
 * Soporta resolución transparente de ID numérico (BIGINT) e ID legacy ('cat_...').
 */
class MySqlCategoriaRepository implements CategoriaRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * @return array<int, CategoriaArticulo>
     */
    public function getAll(bool $soloActivas = false): array
    {
        $sql = 'SELECT * FROM `categorias`';
        if ($soloActivas) {
            $sql .= ' WHERE `activo` = 1';
        }
        $sql .= ' ORDER BY `nombre` ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function getById(string $id): ?CategoriaArticulo
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }

        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('SELECT * FROM `categorias` WHERE `id` = :id OR `legacy_id` = :legacy_id LIMIT 1');
            $stmt->execute(['id' => (int)$cleanId, 'legacy_id' => $cleanId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM `categorias` WHERE `legacy_id` = :legacy_id LIMIT 1');
            $stmt->execute(['legacy_id' => $cleanId]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getByNombre(string $nombre): ?CategoriaArticulo
    {
        $target = trim($nombre);
        if ($target === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `categorias` WHERE LOWER(TRIM(`nombre`)) = LOWER(:nombre) LIMIT 1');
        $stmt->execute(['nombre' => $target]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(CategoriaArticulo $categoria): bool
    {
        $cleanId = trim($categoria->id);
        $nombre = trim($categoria->nombre);
        $activo = $categoria->activo ? 1 : 0;

        $existenteId = null;
        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `categorias` WHERE `id` = :id LIMIT 1');
            $stmt->execute(['id' => (int)$cleanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $existenteId = (int)$row['id'];
            }
        } elseif ($cleanId !== '') {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `categorias` WHERE `legacy_id` = :legacy_id LIMIT 1');
            $stmt->execute(['legacy_id' => $cleanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $existenteId = (int)$row['id'];
            }
        }

        if ($existenteId !== null) {
            $stmt = $this->pdo->prepare(
                'UPDATE `categorias` SET `nombre` = :nombre, `activo` = :activo, `updated_at` = NOW() WHERE `id` = :id'
            );
            $stmt->execute([
                'nombre' => $nombre,
                'activo' => $activo,
                'id'     => $existenteId,
            ]);
            $categoria->id = (string)$existenteId;
            return true;
        }

        $legacyId = !ctype_digit($cleanId) && $cleanId !== '' ? $cleanId : null;
        $legacySource = $legacyId !== null ? 'json' : null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO `categorias` (`legacy_source`, `legacy_id`, `nombre`, `activo`, `created_at`, `updated_at`)
             VALUES (:legacy_source, :legacy_id, :nombre, :activo, NOW(), NOW())'
        );
        $ok = $stmt->execute([
            'legacy_source' => $legacySource,
            'legacy_id'     => $legacyId,
            'nombre'        => $nombre,
            'activo'        => $activo,
        ]);

        if ($ok) {
            $newId = (string)$this->pdo->lastInsertId();
            $categoria->id = $newId;
            return true;
        }

        return false;
    }

    public function delete(string $id): bool
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return false;
        }

        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('DELETE FROM `categorias` WHERE `id` = :id OR `legacy_id` = :legacy_id');
            $stmt->execute(['id' => (int)$cleanId, 'legacy_id' => $cleanId]);
        } else {
            $stmt = $this->pdo->prepare('DELETE FROM `categorias` WHERE `legacy_id` = :legacy_id');
            $stmt->execute(['legacy_id' => $cleanId]);
        }

        return $stmt->rowCount() > 0;
    }

    private function hydrate(array $row): CategoriaArticulo
    {
        return new CategoriaArticulo(
            id: (string)$row['id'],
            nombre: (string)$row['nombre'],
            activo: (bool)$row['activo'],
            createdAt: (string)($row['created_at'] ?? ''),
            updatedAt: (string)($row['updated_at'] ?? '')
        );
    }
}
