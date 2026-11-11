<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Domain;

/**
 * Venta
 *
 * Entidad principal de venta de mostrador / TPV.
 * Preserva snapshot comercial inmutable y estado de auditoría.
 */
class Venta implements \JsonSerializable
{
    public const ESTADO_BORRADOR   = 'borrador';
    public const ESTADO_CONFIRMADA = 'confirmada';
    public const ESTADO_ANULADA    = 'anulada';

    public const TICKET_INICIAL_DEFAULT = 1;

    public const FORMA_EFECTIVO      = 'efectivo';
    public const FORMA_TRANSFERENCIA = 'transferencia';
    public const FORMA_DEBITO        = 'debito';
    public const FORMA_CREDITO       = 'credito';
    public const FORMA_MERCADOPAGO   = 'mercadopago';
    public const FORMA_OTRO          = 'otro';

    public const PAGO_PENDIENTE = 'pendiente';
    public const PAGO_PARCIAL   = 'parcial';
    public const PAGO_PAGADO    = 'pagado';

    public const FORMAS_PAGO_VALIDAS = [
        self::FORMA_EFECTIVO      => 'Efectivo',
        self::FORMA_TRANSFERENCIA => 'Transferencia',
        self::FORMA_DEBITO        => 'Débito',
        self::FORMA_CREDITO       => 'Crédito',
        self::FORMA_MERCADOPAGO   => 'Mercado Pago',
        self::FORMA_OTRO          => 'Otro',
    ];

    public const ESTADOS_PAGO_VALIDOS = [
        self::PAGO_PAGADO    => 'Pagado',
        self::PAGO_PENDIENTE => 'Pendiente',
        self::PAGO_PARCIAL   => 'Parcial',
    ];

    public const CONDICIONES_IVA_VALIDAS = [
        'Consumidor Final',
        'Responsable Inscripto',
        'Monotributo',
        'Exento',
        'No Responsable',
    ];

    public ?string $legacyId = null;
    public ?string $legacySource = null;

    /**
     * @param array<int, ItemVenta> $items
     */
    public function __construct(
        public string $id,
        public int $numeroTicket,
        public string $fecha,
        public ?string $clienteId,
        public string $clienteNombre,
        public array $items,
        public float $subtotal,
        public string $descuentoTipo = 'porcentaje',
        public float $descuentoValor = 0.0,
        public float $descuentoMonto = 0.0,
        public float $total = 0.0,
        public string $formaPago = self::FORMA_EFECTIVO,
        public string $estadoPago = self::PAGO_PAGADO,
        public string $estado = self::ESTADO_CONFIRMADA,
        public string $usuario = 'sistema',
        public ?string $observaciones = null,
        public ?string $anuladaEl = null,
        public ?string $anuladaPor = null,
        public ?string $motivoAnulacion = null,
        public ?string $clienteCuit = null,
        public string $clienteCondicionIva = 'Consumidor Final',
        public float $ivaPorcentaje = 21.0,
        public float $ivaMonto = 0.0,
        public float $subtotalNeto = 0.0,
        public string $creadoEl = '',
        public string $actualizadoEl = '',
        public int $empresaId = 1
    ) {
        $ahora = date('Y-m-d H:i:s');
        if ($this->fecha === '') {
            $this->fecha = $ahora;
        }
        if ($this->creadoEl === '') {
            $this->creadoEl = $ahora;
        }
        if ($this->actualizadoEl === '') {
            $this->actualizadoEl = $ahora;
        }

        if ($this->subtotalNeto <= 0.0 && $this->total > 0.0) {
            if ($this->ivaPorcentaje > 0.0) {
                $this->subtotalNeto = round($this->total / (1 + ($this->ivaPorcentaje / 100)), 2);
                $this->ivaMonto = round($this->total - $this->subtotalNeto, 2);
            } else {
                $this->subtotalNeto = $this->total;
                $this->ivaMonto = 0.0;
            }
        }
    }

    public function esConfirmada(): bool
    {
        return $this->estado === self::ESTADO_CONFIRMADA;
    }

    public function esAnulada(): bool
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    public function estaPagado(): bool
    {
        return $this->estadoPago === self::PAGO_PAGADO;
    }

    public function getFormaPagoEtiqueta(): string
    {
        return self::FORMAS_PAGO_VALIDAS[$this->formaPago] ?? ucfirst($this->formaPago);
    }

    public function getEstadoPagoEtiqueta(): string
    {
        return self::ESTADOS_PAGO_VALIDOS[$this->estadoPago] ?? ucfirst($this->estadoPago);
    }

    public function getCodigoTicket(): string
    {
        return sprintf('#VTA-%05d', $this->numeroTicket);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'numero_ticket'    => $this->numeroTicket,
            'codigo_ticket'    => $this->getCodigoTicket(),
            'fecha'            => $this->fecha,
            'cliente_id'       => $this->clienteId,
            'cliente_nombre'   => $this->clienteNombre,
            'items'            => array_map(fn(ItemVenta $i) => $i->toArray(), $this->items),
            'items_count'      => count($this->items),
            'subtotal'         => $this->subtotal,
            'descuento_tipo'   => $this->descuentoTipo,
            'descuento_valor'  => $this->descuentoValor,
            'descuento_monto'  => $this->descuentoMonto,
            'total'            => $this->total,
            'forma_pago'       => $this->formaPago,
            'forma_pago_texto' => $this->getFormaPagoEtiqueta(),
            'estado_pago'      => $this->estadoPago,
            'estado_pago_texto'=> $this->getEstadoPagoEtiqueta(),
            'estado'           => $this->estado,
            'usuario'          => $this->usuario,
            'observaciones'    => $this->observaciones,
            'anulada_el'            => $this->anuladaEl,
            'anulada_por'           => $this->anuladaPor,
            'motivo_anulacion'      => $this->motivoAnulacion,
            'cliente_cuit'          => $this->clienteCuit,
            'cliente_condicion_iva' => $this->clienteCondicionIva,
            'iva_porcentaje'        => $this->ivaPorcentaje,
            'iva_monto'             => $this->ivaMonto,
            'subtotal_neto'         => $this->subtotalNeto,
            'legacy_id'             => $this->legacyId,
            'legacy_source'         => $this->legacySource,
            'creado_el'             => $this->creadoEl,
            'actualizado_el'        => $this->actualizadoEl,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];
        if (!empty($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $itemData) {
                if (is_array($itemData)) {
                    $items[] = ItemVenta::fromArray($itemData);
                }
            }
        }

        $obj = new self(
            id: (string)($data['id'] ?? ''),
            numeroTicket: (int)($data['numero_ticket'] ?? 1),
            fecha: (string)($data['fecha'] ?? ''),
            clienteId: isset($data['cliente_id']) && $data['cliente_id'] !== '' ? (string)$data['cliente_id'] : null,
            clienteNombre: (string)($data['cliente_nombre'] ?? 'Consumidor final'),
            items: $items,
            subtotal: (float)($data['subtotal'] ?? 0.0),
            descuentoTipo: (string)($data['descuento_tipo'] ?? 'porcentaje'),
            descuentoValor: (float)($data['descuento_valor'] ?? 0.0),
            descuentoMonto: (float)($data['descuento_monto'] ?? 0.0),
            total: (float)($data['total'] ?? 0.0),
            formaPago: (string)($data['forma_pago'] ?? self::FORMA_EFECTIVO),
            estadoPago: (string)($data['estado_pago'] ?? self::PAGO_PAGADO),
            estado: (string)($data['estado'] ?? self::ESTADO_CONFIRMADA),
            usuario: (string)($data['usuario'] ?? 'sistema'),
            observaciones: isset($data['observaciones']) ? (string)$data['observaciones'] : null,
            anuladaEl: isset($data['anulada_el']) ? (string)$data['anulada_el'] : null,
            anuladaPor: isset($data['anulada_por']) ? (string)$data['anulada_por'] : null,
            motivoAnulacion: isset($data['motivo_anulacion']) ? (string)$data['motivo_anulacion'] : null,
            clienteCuit: isset($data['cliente_cuit']) && $data['cliente_cuit'] !== '' ? (string)$data['cliente_cuit'] : null,
            clienteCondicionIva: (string)($data['cliente_condicion_iva'] ?? 'Consumidor Final'),
            ivaPorcentaje: isset($data['iva_porcentaje']) ? (float)$data['iva_porcentaje'] : 21.0,
            ivaMonto: (float)($data['iva_monto'] ?? 0.0),
            subtotalNeto: (float)($data['subtotal_neto'] ?? 0.0),
            creadoEl: (string)($data['creado_el'] ?? ''),
            actualizadoEl: (string)($data['actualizado_el'] ?? ''),
            empresaId: isset($data['empresa_id']) && (int)$data['empresa_id'] > 0 ? (int)$data['empresa_id'] : \App\Core\Auth\Auth::empresaId()
        );

        if (isset($data['legacy_id'])) {
            $obj->legacyId = (string)$data['legacy_id'];
        }
        if (isset($data['legacy_source'])) {
            $obj->legacySource = (string)$data['legacy_source'];
        }

        return $obj;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
