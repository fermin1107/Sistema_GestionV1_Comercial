<?php

declare(strict_types=1);

namespace App\Modules\Caja\Domain;

use JsonSerializable;

/**
 * Entidad CajaMovimiento (Asiento de libro diario inmutable).
 */
class CajaMovimiento implements JsonSerializable
{
    public const TIPO_INGRESO = 'INGRESO';
    public const TIPO_EGRESO  = 'EGRESO';

    public const MEDIO_EFECTIVO      = 'efectivo';
    public const MEDIO_TRANSFERENCIA = 'transferencia';
    public const MEDIO_MERCADOPAGO   = 'mercadopago';
    public const MEDIO_DEBITO        = 'debito';
    public const MEDIO_CREDITO       = 'credito';
    public const MEDIO_CHEQUE        = 'cheque';
    public const MEDIO_OTRO          = 'otro';

    public const MEDIOS_PAGO = [
        self::MEDIO_EFECTIVO      => 'Efectivo',
        self::MEDIO_TRANSFERENCIA => 'Transferencia',
        self::MEDIO_MERCADOPAGO   => 'Mercado Pago',
        self::MEDIO_DEBITO        => 'Tarjeta Débito',
        self::MEDIO_CREDITO       => 'Tarjeta Crédito',
        self::MEDIO_CHEQUE        => 'Cheque',
        self::MEDIO_OTRO          => 'Otro',
    ];

    public const ESTADO_VALIDO    = 'valido';
    public const ESTADO_REVERSADO = 'reversado';

    public function __construct(
        public int $id,
        public int $empresaId,
        public int $sesionId,
        public string $fechaHora,
        public string $tipo,
        public float $importe,
        public string $detalle,
        public string $medioPago,
        public ?int $categoriaId = null,
        public ?string $categoriaNombre = null,
        public string $origenTipo = 'manual',
        public ?string $origenId = null,
        public int $lineaOrigen = 1,
        public ?int $usuarioId = null,
        public string $usuario = 'sistema',
        public ?string $observaciones = null,
        public ?int $movimientoReversadoId = null,
        public string $estado = self::ESTADO_VALIDO,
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

    public function esEfectivo(): bool
    {
        return $this->medioPago === self::MEDIO_EFECTIVO;
    }

    public function esReversado(): bool
    {
        return $this->estado === self::ESTADO_REVERSADO;
    }

    public function getMedioPagoEtiqueta(): string
    {
        return self::MEDIOS_PAGO[$this->medioPago] ?? ucfirst($this->medioPago);
    }

    /**
     * Retorna la línea principal del detalle (ej: 'Venta #38', 'Presupuesto #104', 'Pago de flete').
     */
    public function getDetalleTitulo(): string
    {
        $partes = preg_split('/\r\n|\r|\n/', trim($this->detalle), 2);
        return !empty($partes[0]) ? trim($partes[0]) : $this->detalle;
    }

    /**
     * Retorna el resumen secundario descriptivo (ej: 'Mosquitero corredizo 1,20 × 1,00', 'Reversión: ...').
     */
    public function getDetalleSubtitulo(): ?string
    {
        $partes = preg_split('/\r\n|\r|\n/', trim($this->detalle), 2);
        if (isset($partes[1]) && trim($partes[1]) !== '') {
            return trim($partes[1]);
        }
        return null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'                      => $this->id,
            'empresa_id'              => $this->empresaId,
            'sesion_id'               => $this->sesionId,
            'fecha_hora'              => $this->fechaHora,
            'tipo'                    => $this->tipo,
            'importe'                 => $this->importe,
            'detalle'                 => $this->detalle,
            'medio_pago'              => $this->medioPago,
            'medio_pago_etiqueta'     => $this->getMedioPagoEtiqueta(),
            'categoria_id'            => $this->categoriaId,
            'categoria_nombre'        => $this->categoriaNombre,
            'origen_tipo'             => $this->origenTipo,
            'origen_id'               => $this->origenId,
            'linea_origen'            => $this->lineaOrigen,
            'usuario_id'              => $this->usuarioId,
            'usuario'                 => $this->usuario,
            'observaciones'           => $this->observaciones,
            'movimiento_reversado_id' => $this->movimientoReversadoId,
            'estado'                  => $this->estado,
            'created_at'              => $this->createdAt,
        ];
    }
}
