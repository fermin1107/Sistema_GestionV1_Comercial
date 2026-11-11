<?php

declare(strict_types=1);

namespace App\Modules\Empleados\Domain;

/**
 * Entidad de Dominio: EmpleadoMovimiento (V1)
 *
 * Registra eventos de:
 * - adelanto (importe > 0, minutos = 0)
 * - tardanza (minutos > 0, importe = 0)
 */
class EmpleadoMovimiento
{
    public const TIPO_ADELANTO = 'adelanto';
    public const TIPO_TARDANZA = 'tardanza';

    public const MEDIO_EFECTIVO      = 'efectivo';
    public const MEDIO_TRANSFERENCIA = 'transferencia';

    public function __construct(
        public int $id,
        public int $empleadoId,
        public string $tipo,
        public string $fecha,
        public float $importe = 0.0,
        public int $minutos = 0,
        public ?string $observacion = null,
        public ?string $createdBy = null,
        public string $createdAt = '',
        public string $medioPago = self::MEDIO_EFECTIVO,
        public ?int $cajaMovimientoId = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)($data['id'] ?? 0),
            empleadoId: (int)($data['empleado_id'] ?? 0),
            tipo: trim((string)($data['tipo'] ?? self::TIPO_ADELANTO)),
            fecha: trim((string)($data['fecha'] ?? date('Y-m-d'))),
            importe: (float)($data['importe'] ?? 0.0),
            minutos: (int)($data['minutos'] ?? 0),
            observacion: !empty($data['observacion']) ? trim((string)$data['observacion']) : null,
            createdBy: !empty($data['created_by']) ? trim((string)$data['created_by']) : null,
            createdAt: (string)($data['created_at'] ?? ''),
            medioPago: !empty($data['medio_pago']) ? trim((string)$data['medio_pago']) : self::MEDIO_EFECTIVO,
            cajaMovimientoId: !empty($data['caja_movimiento_id']) ? (int)$data['caja_movimiento_id'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                 => $this->id,
            'empleado_id'        => $this->empleadoId,
            'tipo'               => $this->tipo,
            'fecha'              => $this->fecha,
            'importe'            => $this->importe,
            'minutos'            => $this->minutos,
            'observacion'        => $this->observacion,
            'created_by'         => $this->createdBy,
            'created_at'         => $this->createdAt,
            'medio_pago'         => $this->medioPago,
            'caja_movimiento_id' => $this->cajaMovimientoId,
        ];
    }
}
