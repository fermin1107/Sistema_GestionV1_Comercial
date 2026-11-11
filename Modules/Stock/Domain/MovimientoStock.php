<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain;

/**
 * Entidad MovimientoStock
 *
 * Registra cada cambio auditable en las existencias de un ítem de stock (Kardex).
 * Ningún stock se altera sin dejar un movimiento registrado.
 */
class MovimientoStock implements \JsonSerializable
{
    public const TIPO_INGRESO            = 'INGRESO';
    public const TIPO_INGRESO_MANUAL     = 'INGRESO_MANUAL';
    public const TIPO_EGRESO             = 'EGRESO';
    public const TIPO_COMPRA             = 'COMPRA';
    public const TIPO_VENTA              = 'VENTA';
    public const TIPO_ENTREGA_INTERNA    = 'ENTREGA_INTERNA';
    public const TIPO_DEVOLUCION_INTERNA = 'DEVOLUCION_INTERNA';
    public const TIPO_AJUSTE             = 'AJUSTE';
    public const TIPO_AJUSTE_POSITIVO    = 'AJUSTE_POSITIVO';
    public const TIPO_AJUSTE_NEGATIVO    = 'AJUSTE_NEGATIVO';
    public const TIPO_APERTURA           = 'APERTURA';
    public const TIPO_STOCK_INICIAL      = 'STOCK_INICIAL';

    public const TIPOS_VALIDOS = [
        self::TIPO_INGRESO            => 'Ingreso (+)',
        self::TIPO_INGRESO_MANUAL     => 'Ingreso Manual (+)',
        self::TIPO_EGRESO             => 'Egreso (-)',
        self::TIPO_COMPRA             => 'Compra / Entrada (+)',
        self::TIPO_VENTA              => 'Venta (-)',
        self::TIPO_ENTREGA_INTERNA    => 'Entrega a Obra / Empleado (-)',
        self::TIPO_DEVOLUCION_INTERNA => 'Devolución de Obra (+)',
        self::TIPO_AJUSTE             => 'Ajuste de Inventario',
        self::TIPO_AJUSTE_POSITIVO    => 'Ajuste Positivo (+)',
        self::TIPO_AJUSTE_NEGATIVO    => 'Ajuste Negativo (-)',
        self::TIPO_APERTURA           => 'Apertura de Inventario (+)',
        self::TIPO_STOCK_INICIAL      => 'Stock Inicial (+)',
    ];

    public function __construct(
        public string $id,
        public string $itemStockId,
        public string $tipo,
        public float $cantidad,
        public float $stockAnterior,
        public float $stockResultante,
        public string $motivo,
        public ?string $referenciaTipo = null,
        public ?string $referenciaId = null,
        public ?string $referenciaTexto = null,
        public string $usuario = 'sistema',
        public string $fecha = '',
        public ?string $itemId = null,
        public ?string $observacion = null,
        public ?string $empleado = null,
        public ?string $obra = null,
        public ?string $cliente = null,
        public ?string $ventaId = null,
        public ?string $compraId = null,
        public ?string $legacyId = null,
        public ?string $legacySource = null
    ) {
        if ($this->fecha === '') {
            $this->fecha = date('Y-m-d H:i:s');
        }
        if ($this->observacion === null && $this->referenciaTexto !== null) {
            $this->observacion = $this->referenciaTexto;
        }
    }

    /**
     * Normaliza un tipo de movimiento admitiendo mayúsculas, minúsculas o sinónimos.
     */
    public static function normalizarTipo(string $tipo): string
    {
        $limpio = strtoupper(trim($tipo));
        return match ($limpio) {
            'COMPRA', 'ENTRADA', 'INGRESO' => self::TIPO_COMPRA === $limpio ? self::TIPO_COMPRA : ($limpio === 'ENTRADA' ? self::TIPO_COMPRA : self::TIPO_INGRESO),
            'INGRESO_MANUAL', 'INGRESO_STOCK' => self::TIPO_INGRESO_MANUAL,
            'VENTA' => self::TIPO_VENTA,
            'ENTREGA_INTERNA', 'ENTREGA', 'ENTREGA_OBRA' => self::TIPO_ENTREGA_INTERNA,
            'DEVOLUCION_INTERNA', 'DEVOLUCION', 'DEVOLUCION_OBRA' => self::TIPO_DEVOLUCION_INTERNA,
            'AJUSTE', 'AJUSTE_INVENTARIO' => self::TIPO_AJUSTE,
            'AJUSTE_POSITIVO' => self::TIPO_AJUSTE_POSITIVO,
            'AJUSTE_NEGATIVO' => self::TIPO_AJUSTE_NEGATIVO,
            'EGRESO' => self::TIPO_EGRESO,
            default => $limpio,
        };
    }

    /**
     * Indica si el movimiento suma existencias (+).
     */
    public function esPositivo(): bool
    {
        $t = strtoupper($this->tipo);
        return in_array($t, [
            self::TIPO_INGRESO,
            self::TIPO_INGRESO_MANUAL,
            self::TIPO_COMPRA,
            'ENTRADA',
            self::TIPO_DEVOLUCION_INTERNA,
            self::TIPO_AJUSTE_POSITIVO,
            self::TIPO_APERTURA,
            self::TIPO_STOCK_INICIAL,
        ], true);
    }

    public function esIngreso(): bool
    {
        return $this->esPositivo();
    }

    /**
     * Retorna la etiqueta legible del tipo de movimiento.
     */
    public function getTipoLegible(): string
    {
        $t = strtoupper($this->tipo);
        return self::TIPOS_VALIDOS[$t] ?? ucfirst(strtolower($this->tipo));
    }

    /**
     * Retorna el tipo formateado con signo visual (+ / -).
     */
    public function getEtiquetaSigno(): string
    {
        return $this->esPositivo()
            ? ('+' . ItemStock::formatearCantidad($this->cantidad))
            : ('-' . ItemStock::formatearCantidad($this->cantidad));
    }

    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'item_stock_id'    => $this->itemStockId,
            'item_id'          => $this->itemId,
            'tipo'             => $this->tipo,
            'tipo_movimiento'  => strtolower($this->tipo),
            'tipo_legible'     => $this->getTipoLegible(),
            'cantidad'         => $this->cantidad,
            'stock_anterior'   => $this->stockAnterior,
            'stock_resultante' => $this->stockResultante,
            'motivo'           => $this->motivo,
            'observacion'      => $this->observacion,
            'referencia_tipo'  => $this->referenciaTipo,
            'referencia_id'    => $this->referenciaId,
            'referencia_texto' => $this->referenciaTexto,
            'empleado'         => $this->empleado,
            'obra'             => $this->obra,
            'cliente'          => $this->cliente,
            'venta_id'         => $this->ventaId,
            'compra_id'        => $this->compraId,
            'usuario'          => $this->usuario,
            'fecha'            => $this->fecha,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public static function fromArray(array $data): self
    {
        $tipo = (string)($data['tipo'] ?? $data['tipo_movimiento'] ?? self::TIPO_INGRESO);
        $tipoNormalizado = self::normalizarTipo($tipo);

        return new self(
            id: (string)($data['id'] ?? ''),
            itemStockId: (string)($data['item_stock_id'] ?? ''),
            tipo: $tipoNormalizado,
            cantidad: (float)($data['cantidad'] ?? 0.0),
            stockAnterior: (float)($data['stock_anterior'] ?? 0.0),
            stockResultante: (float)($data['stock_resultante'] ?? 0.0),
            motivo: (string)($data['motivo'] ?? $data['observacion'] ?? ''),
            referenciaTipo: isset($data['referencia_tipo']) ? (string)$data['referencia_tipo'] : null,
            referenciaId: isset($data['referencia_id']) ? (string)$data['referencia_id'] : null,
            referenciaTexto: isset($data['referencia_texto']) ? (string)$data['referencia_texto'] : null,
            usuario: (string)($data['usuario'] ?? 'sistema'),
            fecha: (string)($data['fecha'] ?? ''),
            itemId: isset($data['item_id']) ? (string)$data['item_id'] : null,
            observacion: isset($data['observacion']) ? (string)$data['observacion'] : null,
            empleado: isset($data['empleado']) ? (string)$data['empleado'] : null,
            obra: isset($data['obra']) ? (string)$data['obra'] : null,
            cliente: isset($data['cliente']) ? (string)$data['cliente'] : null,
            ventaId: isset($data['venta_id']) ? (string)$data['venta_id'] : null,
            compraId: isset($data['compra_id']) ? (string)$data['compra_id'] : null,
            legacyId: isset($data['legacy_id']) ? (string)$data['legacy_id'] : null,
            legacySource: isset($data['legacy_source']) ? (string)$data['legacy_source'] : null
        );
    }
}
