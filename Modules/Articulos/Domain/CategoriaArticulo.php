<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Domain;

/**
 * Entidad CategoriaArticulo
 *
 * Entidad independiente para clasificar y organizar el maestro único de Artículos.
 */
class CategoriaArticulo implements \JsonSerializable
{
    public function __construct(
        public string $id,
        public string $nombre,
        public bool $activo = true,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
        $this->nombre = trim($this->nombre);
        if ($this->createdAt === '') {
            $this->createdAt = date('Y-m-d H:i:s');
        }
        if ($this->updatedAt === '') {
            $this->updatedAt = $this->createdAt;
        }
    }

    public static function crear(string $nombre, bool $activo = true, ?string $id = null): self
    {
        $limpio = trim($nombre);
        if ($limpio === '') {
            throw new \InvalidArgumentException('El nombre de la categoría es obligatorio.');
        }

        $catId = $id !== null && trim($id) !== '' ? trim($id) : 'cat_' . substr(bin2hex(random_bytes(6)), 0, 10);
        $now = date('Y-m-d H:i:s');

        return new self(
            id: $catId,
            nombre: $limpio,
            activo: $activo,
            createdAt: $now,
            updatedAt: $now
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? 'cat_' . substr(bin2hex(random_bytes(6)), 0, 10)),
            nombre: (string)($data['nombre'] ?? ''),
            activo: isset($data['activo']) ? (bool)$data['activo'] : true,
            createdAt: (string)($data['created_at'] ?? $data['createdAt'] ?? date('Y-m-d H:i:s')),
            updatedAt: (string)($data['updated_at'] ?? $data['updatedAt'] ?? date('Y-m-d H:i:s'))
        );
    }

    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'nombre'     => $this->nombre,
            'activo'     => $this->activo,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
