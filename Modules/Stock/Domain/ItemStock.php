<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain;

/**
 * Entidad ItemStock
 *
 * Representa las existencias físicas y configuración de stock de un artículo en el pañol.
 * No duplica los datos maestros del artículo (código, descripción, precio pertenecen a Articulo).
 * 
 * Concepto:
 * ARTICULO = qué es
 * STOCK = cuánto hay y dónde está
 */
class ItemStock implements \JsonSerializable
{
    public const ESTADO_NORMAL  = 'NORMAL';
    public const ESTADO_BAJO    = 'BAJO';
    public const ESTADO_AGOTADO = 'AGOTADO';

    public const UNIDADES_VALIDAS = [
        'unidad'   => 'Unidad (u)',
        'barra'    => 'Barra (6m)',
        'metro'    => 'Metro (m)',
        'm2'       => 'Metro Cuadrado (m²)',
        'kg'       => 'Kilogramo (kg)',
        'tubo'     => 'Tubo / Pomo',
        'caja'     => 'Caja',
        'paquete'  => 'Paquete',
        'rollo'    => 'Rollo',
        'plancha'  => 'Plancha',
    ];

    public function __construct(
        public string $id,
        public ?string $articuloId = null,
        public ?string $codigo = null,
        public ?string $descripcion = null,
        public ?string $categoria = null,
        public string $unidadStock = 'unidad',
        public float $stockActual = 0.0,
        public float $stockReservado = 0.0,
        public float $stockMinimo = 0.0,
        public ?string $ubicacion = null,
        public bool $activo = true,
        public string $creadoEl = '',
        public string $actualizadoEl = '',
        public ?string $itemId = null,
        public ?string $legacyId = null,
        public ?string $legacySource = null
    ) {
        // Unificación canónica: itemId y articuloId referencian la misma entidad única
        $this->itemId = $this->itemId ?? $this->articuloId;
        $this->articuloId = $this->articuloId ?? $this->itemId;

        $ahora = date('Y-m-d H:i:s');
        if ($this->creadoEl === '') {
            $this->creadoEl = $ahora;
        }
        if ($this->actualizadoEl === '') {
            $this->actualizadoEl = $ahora;
        }

        // Sanitizar precisión numérica y eliminar ruido de punto flotante
        $this->stockActual = round($this->stockActual, 4);
        if (abs($this->stockActual - round($this->stockActual)) < 0.0001) {
            $this->stockActual = (float)round($this->stockActual);
        }
        $this->stockReservado = round($this->stockReservado, 4);
        if (abs($this->stockReservado - round($this->stockReservado)) < 0.0001) {
            $this->stockReservado = (float)round($this->stockReservado);
        }
        $this->stockMinimo = round($this->stockMinimo, 4);
        if (abs($this->stockMinimo - round($this->stockMinimo)) < 0.0001) {
            $this->stockMinimo = (float)round($this->stockMinimo);
        }
    }

    /**
     * Retorna el identificador canónico del ítem en Lista de Precios.
     */
    public function getItemId(): ?string
    {
        return $this->itemId ?? $this->articuloId;
    }

    /**
     * Stock libre para uso inmediato (actual menos comprometido/reservado).
     */
    public function getStockDisponible(): float
    {
        $disp = round(max(0.0, $this->stockActual - $this->stockReservado), 4);
        if (abs($disp - round($disp)) < 0.0001) {
            return (float)round($disp);
        }
        return $disp;
    }

    /**
     * Formatea una cantidad sin ceros ni ruido flotante innecesario (ej: 24 en vez de 24.002000000000002).
     */
    public static function formatearCantidad(float $cantidad, int $maxDecimales = 2): string
    {
        $redondeado = round($cantidad, $maxDecimales);
        if (abs($redondeado - round($redondeado)) < 0.0001) {
            return number_format($redondeado, 0, ',', '.');
        }
        $formateado = number_format($redondeado, $maxDecimales, ',', '.');
        return rtrim(rtrim($formateado, '0'), ',');
    }

    /**
     * Evalúa el estado semafórico del ítem.
     */
    public function getEstado(): string
    {
        $disp = $this->getStockDisponible();
        if ($disp <= 0.0001) {
            return self::ESTADO_AGOTADO;
        }
        if ($this->stockMinimo > 0.0 && $disp <= $this->stockMinimo) {
            return self::ESTADO_BAJO;
        }
        return self::ESTADO_NORMAL;
    }

    public function recalcularEstado(): string
    {
        return $this->getEstado();
    }

    public function isCritico(): bool
    {
        return $this->getEstado() !== self::ESTADO_NORMAL;
    }

    public function esBajoStock(): bool
    {
        return $this->getEstado() === self::ESTADO_BAJO;
    }

    public function estaAgotado(): bool
    {
        return $this->getEstado() === self::ESTADO_AGOTADO;
    }

    public function getNombreUnidadLegible(): string
    {
        return self::UNIDADES_VALIDAS[$this->unidadStock] ?? ucfirst($this->unidadStock);
    }

    public function toArray(): array
    {
        return [
            'id'              => $this->id,
            'item_id'         => $this->getItemId(),
            'articulo_id'     => $this->getItemId(), // alias retrocompatible
            'codigo'          => $this->codigo,
            'descripcion'     => $this->descripcion,
            'categoria'       => $this->categoria,
            'unidad_stock'    => $this->unidadStock,
            'stock_actual'    => $this->stockActual,
            'stock_reservado' => $this->stockReservado,
            'stock_disponible'=> $this->getStockDisponible(),
            'stock_minimo'    => $this->stockMinimo,
            'ubicacion'       => $this->ubicacion,
            'activo'          => $this->activo,
            'estado'          => $this->getEstado(),
            'creado_el'       => $this->creadoEl,
            'actualizado_el'  => $this->actualizadoEl,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public static function fromArray(array $data): self
    {
        $canonicalItemId = !empty($data['item_id'])
            ? (string)$data['item_id']
            : (!empty($data['articulo_id'])
                ? (string)$data['articulo_id']
                : (!empty($data['lista_precio_id']) ? (string)$data['lista_precio_id'] : null));

        return new self(
            id: (string)($data['id'] ?? ''),
            articuloId: $canonicalItemId,
            codigo: isset($data['codigo']) && trim((string)$data['codigo']) !== '' ? trim((string)$data['codigo']) : null,
            descripcion: isset($data['descripcion']) && trim((string)$data['descripcion']) !== '' ? trim((string)$data['descripcion']) : null,
            categoria: isset($data['categoria']) && trim((string)$data['categoria']) !== '' ? trim((string)$data['categoria']) : null,
            unidadStock: (string)($data['unidad_stock'] ?? 'unidad'),
            stockActual: (float)($data['stock_actual'] ?? 0.0),
            stockReservado: (float)($data['stock_reservado'] ?? 0.0),
            stockMinimo: (float)($data['stock_minimo'] ?? 0.0),
            ubicacion: isset($data['ubicacion']) ? trim((string)$data['ubicacion']) : null,
            activo: (bool)($data['activo'] ?? true),
            creadoEl: (string)($data['creado_el'] ?? ''),
            actualizadoEl: (string)($data['actualizado_el'] ?? ''),
            itemId: $canonicalItemId,
            legacyId: isset($data['legacy_id']) ? (string)$data['legacy_id'] : null,
            legacySource: isset($data['legacy_source']) ? (string)$data['legacy_source'] : null
        );
    }
}
