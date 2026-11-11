<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Domain;

/**
 * ComprobanteItem
 *
 * Representa un renglón o ítem individual de un comprobante fiscal.
 * Admite tanto artículos vinculados al catálogo (articulo_id) como ítems
 * descriptivos libres (carpintería a medida, flete, colocación, servicios).
 */
class ComprobanteItem
{
    public function __construct(
        public ?int $id = null,
        public ?int $comprobanteId = null,
        public ?int $articuloId = null,
        public int $orden = 1,
        public ?string $codigo = null,
        public string $descripcion = '',
        public float $cantidad = 1.0,
        public string $unidadMedida = 'UN',
        public float $precioUnitario = 0.0,
        public float $bonificacionPorcentaje = 0.0,
        public float $subtotalNeto = 0.0,
        public float $alicuotaIva = 21.0,
        public float $importeIva = 0.0,
        public float $total = 0.0
    ) {
        if ($this->subtotalNeto === 0.0 && $this->precioUnitario > 0.0) {
            $this->calcularSubtotales();
        }
    }

    /**
     * Recalcula subtotales e impuestos del renglón.
     */
    public function calcularSubtotales(): void
    {
        $base = $this->cantidad * $this->precioUnitario;
        $descuento = $base * ($this->bonificacionPorcentaje / 100.0);
        $this->subtotalNeto = round($base - $descuento, 2);
        $this->importeIva = round($this->subtotalNeto * ($this->alicuotaIva / 100.0), 2);
        $this->total = round($this->subtotalNeto + $this->importeIva, 2);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int)$data['id'] : null,
            comprobanteId: isset($data['comprobante_id']) ? (int)$data['comprobante_id'] : null,
            articuloId: !empty($data['articulo_id']) ? (int)$data['articulo_id'] : null,
            orden: (int)($data['orden'] ?? 1),
            codigo: $data['codigo'] ?? null,
            descripcion: (string)($data['descripcion'] ?? ''),
            cantidad: (float)($data['cantidad'] ?? 1.0),
            unidadMedida: (string)($data['unidad_medida'] ?? 'UN'),
            precioUnitario: (float)($data['precio_unitario'] ?? 0.0),
            bonificacionPorcentaje: (float)($data['bonificacion_porcentaje'] ?? 0.0),
            subtotalNeto: (float)($data['subtotal_neto'] ?? 0.0),
            alicuotaIva: (float)($data['alicuota_iva'] ?? 21.0),
            importeIva: (float)($data['importe_iva'] ?? 0.0),
            total: (float)($data['total'] ?? 0.0)
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'comprobante_id' => $this->comprobanteId,
            'articulo_id' => $this->articuloId,
            'orden' => $this->orden,
            'codigo' => $this->codigo,
            'descripcion' => $this->descripcion,
            'cantidad' => $this->cantidad,
            'unidad_medida' => $this->unidadMedida,
            'precio_unitario' => $this->precioUnitario,
            'bonificacion_porcentaje' => $this->bonificacionPorcentaje,
            'subtotal_neto' => $this->subtotalNeto,
            'alicuota_iva' => $this->alicuotaIva,
            'importe_iva' => $this->importeIva,
            'total' => $this->total,
        ];
    }
}
