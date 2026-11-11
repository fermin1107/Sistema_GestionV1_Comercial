<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Domain;

use JsonSerializable;

/**
 * Permiso - Entidad de Dominio en MuranoV2 (RBAC)
 */
class Permiso implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $codigo,
        public string $modulo,
        public ?string $descripcion = null,
        public ?string $createdAt = null
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'codigo'      => $this->codigo,
            'modulo'      => $this->modulo,
            'descripcion' => $this->descripcion,
            'created_at'  => $this->createdAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
