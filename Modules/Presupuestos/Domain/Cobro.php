<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use JsonSerializable;

/**
 * Representa un registro individual de cobro asociado a un presupuesto confirmado.
 * Modelo inmutable y preparado para posterior persistencia relacional.
 */
class Cobro implements JsonSerializable
{
    public const ESTADO_VALIDO    = 'valido';
    public const ESTADO_REVERSADO = 'reversado';

    public function __construct(
        public string $id,
        public string $concepto,
        public float $importe,
        public string $fecha,
        public string $medioPago,
        public ?string $referencia = null,
        public ?string $observacion = null,
        public ?string $creadoEn = null,
        public ?int $dbId = null,
        public ?int $presupuestoId = null,
        public ?int $cajaMovimientoId = null,
        public ?int $cajaMovimientoReversoId = null,
        public string $estado = self::ESTADO_VALIDO,
        public ?string $idempotencyKey = null,
        public ?int $usuarioId = null,
        public ?string $usuario = null,
        public ?string $anuladoEl = null,
        public ?string $anuladoPor = null,
        public ?string $motivoAnulacion = null
    ) {
        $this->creadoEn ??= date('Y-m-d H:i:s');
    }

    public function esValido(): bool
    {
        return $this->estado === self::ESTADO_VALIDO;
    }

    public function esReversado(): bool
    {
        return $this->estado === self::ESTADO_REVERSADO;
    }

    public static function create(
        string $concepto,
        float $importe,
        string $fecha,
        string $medioPago,
        ?string $referencia = null,
        ?string $observacion = null
    ): self {
        return new self(
            id: 'cob_' . bin2hex(random_bytes(6)),
            concepto: $concepto,
            importe: round($importe, 2),
            fecha: $fecha,
            medioPago: $medioPago,
            referencia: $referencia ? trim($referencia) : null,
            observacion: $observacion ? trim($observacion) : null,
            creadoEn: date('Y-m-d H:i:s')
        );
    }

    public static function crear(
        string $concepto,
        float $importe,
        string $fecha = '',
        string $medioPago = 'transferencia',
        ?string $referencia = null,
        ?string $observacion = null
    ): self {
        return self::create(
            concepto: $concepto,
            importe: $importe,
            fecha: $fecha !== '' ? $fecha : date('Y-m-d'),
            medioPago: $medioPago,
            referencia: $referencia,
            observacion: $observacion
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ('cob_' . bin2hex(random_bytes(6)))),
            concepto: (string)($data['concepto'] ?? 'otro'),
            importe: round((float)($data['importe'] ?? 0.0), 2),
            fecha: (string)($data['fecha'] ?? date('Y-m-d')),
            medioPago: (string)($data['medio_pago'] ?? ($data['medioPago'] ?? 'transferencia')),
            referencia: !empty($data['referencia']) ? trim((string)$data['referencia']) : null,
            observacion: !empty($data['observacion']) ? trim((string)$data['observacion']) : null,
            creadoEn: !empty($data['creado_en']) ? (string)$data['creado_en'] : null,
            dbId: isset($data['db_id']) && $data['db_id'] !== '' ? (int)$data['db_id'] : null,
            presupuestoId: isset($data['presupuesto_id']) && $data['presupuesto_id'] !== '' ? (int)$data['presupuesto_id'] : null,
            cajaMovimientoId: isset($data['caja_movimiento_id']) && $data['caja_movimiento_id'] !== '' ? (int)$data['caja_movimiento_id'] : null,
            cajaMovimientoReversoId: isset($data['caja_movimiento_reverso_id']) && $data['caja_movimiento_reverso_id'] !== '' ? (int)$data['caja_movimiento_reverso_id'] : null,
            estado: (string)($data['estado'] ?? self::ESTADO_VALIDO),
            idempotencyKey: !empty($data['idempotency_key']) ? trim((string)$data['idempotency_key']) : null,
            usuarioId: isset($data['usuario_id']) && $data['usuario_id'] !== '' ? (int)$data['usuario_id'] : null,
            usuario: !empty($data['usuario']) ? (string)$data['usuario'] : null,
            anuladoEl: !empty($data['anulado_el']) ? (string)$data['anulado_el'] : null,
            anuladoPor: !empty($data['anulado_por']) ? (string)$data['anulado_por'] : null,
            motivoAnulacion: !empty($data['motivo_anulacion']) ? (string)$data['motivo_anulacion'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'id'                         => $this->id,
            'db_id'                      => $this->dbId,
            'presupuesto_id'             => $this->presupuestoId,
            'caja_movimiento_id'         => $this->cajaMovimientoId,
            'caja_movimiento_reverso_id' => $this->cajaMovimientoReversoId,
            'concepto'                   => $this->concepto,
            'importe'                    => $this->importe,
            'fecha'                      => $this->fecha,
            'medio_pago'                 => $this->medioPago,
            'referencia'                 => $this->referencia,
            'observacion'                => $this->observacion,
            'estado'                     => $this->estado,
            'idempotency_key'            => $this->idempotencyKey,
            'usuario_id'                 => $this->usuarioId,
            'usuario'                    => $this->usuario,
            'anulado_el'                 => $this->anuladoEl,
            'anulado_por'                => $this->anuladoPor,
            'motivo_anulacion'           => $this->motivoAnulacion,
            'creado_en'                  => $this->creadoEn,
        ];
    }

    public function isAnticipo(): bool
    {
        return strtolower($this->concepto) === 'anticipo';
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
