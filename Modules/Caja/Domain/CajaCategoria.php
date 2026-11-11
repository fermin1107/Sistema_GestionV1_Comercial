<?php

declare(strict_types=1);

namespace App\Modules\Caja\Domain;

use JsonSerializable;

/**
 * Entidad CajaCategoria (Catálogo administrable de conceptos de ingreso y egreso).
 */
class CajaCategoria implements JsonSerializable
{
    public const TIPO_INGRESO = 'INGRESO';
    public const TIPO_EGRESO  = 'EGRESO';

    public function __construct(
        public int $id,
        public int $empresaId,
        public string $nombre,
        public string $tipo,
        public bool $esSistema = false,
        public bool $activo = true,
        public string $createdAt = ''
    ) {
    }

    public function esIngreso(): bool
    {
        return $this->tipo === self::TIPO_INGRESO;
    }

    public function esEgreso(): bool
    {
        return $this->tipo === self::TIPO_EGRESO;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'         => $this->id,
            'empresa_id' => $this->empresaId,
            'nombre'     => $this->nombre,
            'tipo'       => $this->tipo,
            'es_sistema' => $this->esSistema,
            'activo'     => $this->activo,
            'created_at' => $this->createdAt,
        ];
    }
}
