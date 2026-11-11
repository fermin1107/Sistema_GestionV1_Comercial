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
    public function __construct(
        public string $id,
        public string $concepto,
        public float $importe,
        public string $fecha,
        public string $medioPago,
        public ?string $referencia = null,
        public ?string $observacion = null,
        public ?string $creadoEn = null
    ) {
        $this->creadoEn ??= date('Y-m-d H:i:s');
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
            importe: (float)($data['importe'] ?? 0.0),
            fecha: (string)($data['fecha'] ?? date('Y-m-d')),
            medioPago: (string)($data['medio_pago'] ?? ($data['medioPago'] ?? 'transferencia')),
            referencia: !empty($data['referencia']) ? trim((string)$data['referencia']) : null,
            observacion: !empty($data['observacion']) ? trim((string)$data['observacion']) : null,
            creadoEn: !empty($data['creado_en']) ? (string)$data['creado_en'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'concepto' => $this->concepto,
            'importe' => $this->importe,
            'fecha' => $this->fecha,
            'medio_pago' => $this->medioPago,
            'referencia' => $this->referencia,
            'observacion' => $this->observacion,
            'creado_en' => $this->creadoEn,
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
