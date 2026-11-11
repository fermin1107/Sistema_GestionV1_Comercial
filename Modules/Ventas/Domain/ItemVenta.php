<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Domain;

/**
 * ItemVenta
 *
 * Snapshot inmutable de cada ítem incluido en una venta.
 * Garantiza que futuros cambios de precio en el catálogo no alteren ventas históricas.
 */
class ItemVenta implements \JsonSerializable
{
    public function __construct(
        public ?string $articuloId,
        public string $codigo,
        public string $descripcion,
        public float $cantidad,
        public float $precioUnitario,
        public float $subtotal,
        public bool $esManual = false,
        public string $unidad = 'u'
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'articulo_id'     => $this->articuloId,
            'codigo'          => $this->codigo,
            'descripcion'     => $this->descripcion,
            'cantidad'        => $this->cantidad,
            'precio_unitario' => $this->precioUnitario,
            'subtotal'        => $this->subtotal,
            'es_manual'       => $this->esManual,
            'unidad'          => $this->unidad,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            articuloId: isset($data['articulo_id']) && $data['articulo_id'] !== '' ? (string)$data['articulo_id'] : null,
            codigo: (string)($data['codigo'] ?? 'MANUAL'),
            descripcion: (string)($data['descripcion'] ?? 'Artículo varios'),
            cantidad: (float)($data['cantidad'] ?? 1.0),
            precioUnitario: (float)($data['precio_unitario'] ?? 0.0),
            subtotal: (float)($data['subtotal'] ?? 0.0),
            esManual: (bool)($data['es_manual'] ?? false),
            unidad: (string)($data['unidad'] ?? 'u')
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
