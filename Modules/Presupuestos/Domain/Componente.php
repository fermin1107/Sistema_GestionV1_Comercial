<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use JsonSerializable;

/**
 * Componente o ítem del desglose económico de una Tipología.
 *
 * Modela tanto líneas de costo leídas de WinProject (Carpintería, Vidrio, Premarco, Tapajuntas)
 * como accesorios o componentes agregados/modificados manualmente.
 */
class Componente implements JsonSerializable
{
    public function __construct(
        public string $nombre,
        public ?string $descripcion = null,
        public float $cantidadPorItem = 1.0,
        public float $precioUnitario = 0.0,
        public ?float $subtotalOriginal = null,
        public float $subtotal = 0.0,
        public string $origen = 'importado',
        public bool $eliminado = false
    ) {
    }

    /**
     * Importe unitario del componente para una sola abertura (cantidadPorItem × precioUnitario).
     */
    public function getImporteUnitario(): float
    {
        return round($this->cantidadPorItem * $this->precioUnitario, 2);
    }

    /**
     * Calcula el subtotal vigente del componente para la totalidad de aberturas de la tipología.
     */
    public function calcularSubtotal(int|float $cantidadTipologia): float
    {
        if ($this->eliminado) {
            return 0.0;
        }

        return round($this->getImporteUnitario() * max(0, $cantidadTipologia), 2);
    }

    /**
     * Actualiza la propiedad subtotal con el valor vigente calculado.
     */
    public function actualizarSubtotal(int|float $cantidadTipologia): void
    {
        $this->subtotal = $this->calcularSubtotal($cantidadTipologia);
    }

    public function marcarEliminado(bool $eliminado = true): void
    {
        $this->eliminado = $eliminado;
    }

    public function isEliminado(): bool
    {
        return $this->eliminado;
    }

    public function isActivo(): bool
    {
        return !$this->eliminado;
    }

    /**
     * Determina si es un componente base de la abertura (Carpintería o Vidrio).
     */
    public function isBase(): bool
    {
        $nomLower = mb_strtolower(trim($this->nombre), 'UTF-8');
        return in_array($nomLower, ['carpintería', 'carpinteria', 'vidrio'], true);
    }

    /**
     * Determina si es un accesorio (Premarco, Tapajuntas, Mosquitero, Manija, etc.).
     */
    public function isAccesorio(): bool
    {
        return !$this->isBase();
    }

    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'cantidad_por_item' => $this->cantidadPorItem,
            'precio_unitario' => $this->precioUnitario,
            'importe_unitario' => $this->getImporteUnitario(),
            'subtotal_original' => $this->subtotalOriginal,
            'subtotal' => $this->subtotal,
            'origen' => $this->origen,
            'eliminado' => $this->eliminado,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public static function fromArray(array $data, int|float $cantidadTipologia = 1): self
    {
        $cant = isset($data['cantidad_por_item']) ? (float)$data['cantidad_por_item'] : 1.0;
        $pu = isset($data['precio_unitario']) ? (float)$data['precio_unitario'] : 0.0;
        $subOrig = isset($data['subtotal_original']) && $data['subtotal_original'] !== null
            ? (float)$data['subtotal_original']
            : null;
        $eliminado = (bool)($data['eliminado'] ?? false);

        $inst = new self(
            nombre: (string)($data['nombre'] ?? 'Componente'),
            descripcion: !empty($data['descripcion']) ? (string)$data['descripcion'] : null,
            cantidadPorItem: $cant,
            precioUnitario: $pu,
            subtotalOriginal: $subOrig,
            subtotal: isset($data['subtotal']) ? (float)$data['subtotal'] : 0.0,
            origen: (string)($data['origen'] ?? 'importado'),
            eliminado: $eliminado
        );

        // Garantizar que el subtotal vigente refleje siempre importeUnitario × cantidadTipologia
        $inst->actualizarSubtotal($cantidadTipologia);

        return $inst;
    }
}
