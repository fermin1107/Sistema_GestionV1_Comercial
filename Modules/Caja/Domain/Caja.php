<?php

declare(strict_types=1);

namespace App\Modules\Caja\Domain;

use JsonSerializable;

/**
 * Entidad Caja (punto de cobro o caja física).
 */
class Caja implements JsonSerializable
{
    public function __construct(
        public int $id,
        public int $empresaId,
        public string $nombre,
        public ?string $descripcion = null,
        public bool $activo = true,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
    }

    public function jsonSerialize(): array
    {
        return [
            'id'          => $this->id,
            'empresa_id'  => $this->empresaId,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
            'activo'      => $this->activo,
            'created_at'  => $this->createdAt,
            'updated_at'  => $this->updatedAt,
        ];
    }
}
