<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Domain;

use JsonSerializable;

/**
 * Rol - Entidad de Dominio en MuranoV2 (RBAC)
 */
class Rol implements JsonSerializable
{
    /**
     * @param array<string> $permisos Codigos de los permisos asociados a este rol
     */
    public function __construct(
        public int $id,
        public int $empresaId,
        public string $codigo,
        public string $nombre,
        public ?string $descripcion = null,
        public bool $esSistema = false,
        public bool $activo = true,
        public array $permisos = [],
        public ?string $createdAt = null,
        public ?string $updatedAt = null
    ) {}

    public function tienePermiso(string $permisoCodigo): bool
    {
        if ($this->codigo === 'admin') {
            return true;
        }
        return in_array($permisoCodigo, $this->permisos, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'empresa_id'  => $this->empresaId,
            'codigo'      => $this->codigo,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
            'es_sistema'  => $this->esSistema,
            'activo'      => $this->activo,
            'permisos'    => $this->permisos,
            'created_at'  => $this->createdAt,
            'updated_at'  => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
