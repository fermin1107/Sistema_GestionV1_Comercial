<?php

declare(strict_types=1);

namespace App\Modules\Empleados\Domain;

/**
 * Entidad de Dominio: Empleado (V1)
 */
class Empleado
{
    public function __construct(
        public int $id,
        public int $empresaId,
        public string $nombre,
        public string $puesto,
        public float $sueldoReferencia,
        public ?string $telefono = null,
        public ?string $direccion = null,
        public ?string $fechaIngreso = null,
        public ?string $observaciones = null,
        public bool $activo = true,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)($data['id'] ?? 0),
            empresaId: (int)($data['empresa_id'] ?? \App\Core\Auth\Auth::empresaId()),
            nombre: trim((string)($data['nombre'] ?? '')),
            puesto: trim((string)($data['puesto'] ?? '')),
            sueldoReferencia: (float)($data['sueldo_referencia'] ?? 0.0),
            telefono: !empty($data['telefono']) ? trim((string)$data['telefono']) : null,
            direccion: !empty($data['direccion']) ? trim((string)$data['direccion']) : null,
            fechaIngreso: !empty($data['fecha_ingreso']) ? trim((string)$data['fecha_ingreso']) : null,
            observaciones: !empty($data['observaciones']) ? trim((string)$data['observaciones']) : null,
            activo: (bool)($data['activo'] ?? true),
            createdAt: (string)($data['created_at'] ?? ''),
            updatedAt: (string)($data['updated_at'] ?? '')
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                => $this->id,
            'empresa_id'        => $this->empresaId,
            'nombre'            => $this->nombre,
            'puesto'            => $this->puesto,
            'sueldo_referencia' => $this->sueldoReferencia,
            'telefono'          => $this->telefono,
            'direccion'         => $this->direccion,
            'fecha_ingreso'     => $this->fechaIngreso,
            'observaciones'     => $this->observaciones,
            'activo'            => $this->activo,
            'created_at'        => $this->createdAt,
            'updated_at'        => $this->updatedAt,
        ];
    }
}
