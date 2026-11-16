<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Domain;

/**
 * VentaCobro
 *
 * Representa un cobro individual aplicado a una Venta (seña trasladada desde Presupuestos,
 * pago inicial en mostrador o cobro posterior de saldo).
 */
class VentaCobro implements \JsonSerializable
{
    public const ESTADO_VALIDO  = 'valido';
    public const ESTADO_ANULADO = 'anulado';

    public const CONCEPTO_INICIAL          = 'inicial';
    public const CONCEPTO_SENA_PRESUPUESTO = 'sena_presupuesto';
    public const CONCEPTO_PARCIAL          = 'parcial';
    public const CONCEPTO_SALDO            = 'saldo';
    public const CONCEPTO_COBRO            = 'cobro';

    public const CONCEPTOS_VALIDOS = [
        self::CONCEPTO_INICIAL          => 'Cobro inicial',
        self::CONCEPTO_SENA_PRESUPUESTO => 'Seña de presupuesto',
        self::CONCEPTO_PARCIAL          => 'Cobro parcial',
        self::CONCEPTO_SALDO            => 'Cancelación de saldo',
        self::CONCEPTO_COBRO            => 'Cobro',
    ];

    public function __construct(
        public int $id = 0,
        public int $empresaId = 1,
        public int $ventaId = 0,
        public int $linea = 1,
        public ?int $presupuestoCobroId = null,
        public ?int $cajaMovimientoId = null,
        public ?int $cajaMovimientoReversoId = null,
        public string $concepto = self::CONCEPTO_COBRO,
        public float $importe = 0.0,
        public string $medioPago = Venta::FORMA_EFECTIVO,
        public string $fecha = '',
        public ?string $referencia = null,
        public ?string $observacion = null,
        public string $estado = self::ESTADO_VALIDO,
        public ?string $idempotencyKey = null,
        public ?int $usuarioId = null,
        public string $usuario = 'sistema',
        public ?string $anuladoEl = null,
        public ?string $anuladoPor = null,
        public ?string $motivoAnulacion = null,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
        if ($this->fecha === '') {
            $this->fecha = date('Y-m-d H:i:s');
        }
    }

    public function esValido(): bool
    {
        return $this->estado === self::ESTADO_VALIDO;
    }

    public function esAnulado(): bool
    {
        return $this->estado === self::ESTADO_ANULADO;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int)($row['id'] ?? 0),
            empresaId: (int)($row['empresa_id'] ?? 1),
            ventaId: (int)($row['venta_id'] ?? 0),
            linea: max(1, (int)($row['linea'] ?? 1)),
            presupuestoCobroId: isset($row['presupuesto_cobro_id']) && $row['presupuesto_cobro_id'] !== '' ? (int)$row['presupuesto_cobro_id'] : null,
            cajaMovimientoId: isset($row['caja_movimiento_id']) && $row['caja_movimiento_id'] !== '' ? (int)$row['caja_movimiento_id'] : null,
            cajaMovimientoReversoId: isset($row['caja_movimiento_reverso_id']) && $row['caja_movimiento_reverso_id'] !== '' ? (int)$row['caja_movimiento_reverso_id'] : null,
            concepto: (string)($row['concepto'] ?? self::CONCEPTO_COBRO),
            importe: round((float)($row['importe'] ?? 0.0), 2),
            medioPago: (string)($row['medio_pago'] ?? Venta::FORMA_EFECTIVO),
            fecha: (string)($row['fecha'] ?? ''),
            referencia: isset($row['referencia']) && $row['referencia'] !== '' ? (string)$row['referencia'] : null,
            observacion: isset($row['observacion']) && $row['observacion'] !== '' ? (string)$row['observacion'] : null,
            estado: (string)($row['estado'] ?? self::ESTADO_VALIDO),
            idempotencyKey: isset($row['idempotency_key']) && $row['idempotency_key'] !== '' ? (string)$row['idempotency_key'] : null,
            usuarioId: isset($row['usuario_id']) && $row['usuario_id'] !== '' ? (int)$row['usuario_id'] : null,
            usuario: (string)($row['usuario'] ?? 'sistema'),
            anuladoEl: isset($row['anulado_el']) && $row['anulado_el'] !== '' ? (string)$row['anulado_el'] : null,
            anuladoPor: isset($row['anulado_por']) && $row['anulado_por'] !== '' ? (string)$row['anulado_por'] : null,
            motivoAnulacion: isset($row['motivo_anulacion']) && $row['motivo_anulacion'] !== '' ? (string)$row['motivo_anulacion'] : null,
            createdAt: (string)($row['created_at'] ?? ''),
            updatedAt: (string)($row['updated_at'] ?? '')
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                         => $this->id,
            'empresa_id'                 => $this->empresaId,
            'venta_id'                   => $this->ventaId,
            'linea'                      => $this->linea,
            'presupuesto_cobro_id'       => $this->presupuestoCobroId,
            'caja_movimiento_id'         => $this->cajaMovimientoId,
            'caja_movimiento_reverso_id' => $this->cajaMovimientoReversoId,
            'concepto'                   => $this->concepto,
            'importe'                    => round($this->importe, 2),
            'medio_pago'                 => $this->medioPago,
            'medio_pago_texto'           => Venta::FORMAS_PAGO_VALIDAS[$this->medioPago] ?? ucfirst($this->medioPago),
            'fecha'                      => $this->fecha,
            'referencia'                 => $this->referencia,
            'observacion'                => $this->observacion,
            'estado'                     => $this->estado,
            'idempotency_key'            => $this->idempotencyKey,
            'usuario_id'                 => $this->usuarioId,
            'usuario'                    => $this->usuario,
            'anulado_el'                 => $this->anuladoEl,
            'anulado_por'                => $this->anuladoPor,
            'motivo_anulacion'           => $this->motivoAnulacion,
            'created_at'                 => $this->createdAt,
            'updated_at'                 => $this->updatedAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
