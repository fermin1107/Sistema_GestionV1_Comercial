<?php

declare(strict_types=1);

namespace App\Modules\Caja\Domain;

use JsonSerializable;

/**
 * Entidad CajaSesion (Turno operativo de apertura y cierre de caja).
 */
class CajaSesion implements JsonSerializable
{
    public const ESTADO_ABIERTA = 'abierta';
    public const ESTADO_CERRADA = 'cerrada';

    public function __construct(
        public int $id,
        public int $empresaId,
        public int $cajaId,
        public string $estado,
        public string $fechaApertura,
        public ?int $usuarioAperturaId = null,
        public string $usuarioApertura = 'sistema',
        public float $saldoInicial = 0.0,
        public ?string $observacionesApertura = null,
        public ?string $fechaCierre = null,
        public ?int $usuarioCierreId = null,
        public ?string $usuarioCierre = null,
        public ?float $efectivoTeorico = null,
        public ?float $efectivoContado = null,
        public ?float $diferencia = null,
        public float $totalIngresosEfectivo = 0.0,
        public float $totalEgresosEfectivo = 0.0,
        public float $totalOtrosMedios = 0.0,
        public ?string $observacionesCierre = null,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
    }

    public function estaAbierta(): bool
    {
        return $this->estado === self::ESTADO_ABIERTA;
    }

    public function estaCerrada(): bool
    {
        return $this->estado === self::ESTADO_CERRADA;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'                       => $this->id,
            'empresa_id'               => $this->empresaId,
            'caja_id'                  => $this->cajaId,
            'estado'                   => $this->estado,
            'fecha_apertura'           => $this->fechaApertura,
            'usuario_apertura_id'      => $this->usuarioAperturaId,
            'usuario_apertura'         => $this->usuarioApertura,
            'saldo_inicial'            => $this->saldoInicial,
            'observaciones_apertura'   => $this->observacionesApertura,
            'fecha_cierre'             => $this->fechaCierre,
            'usuario_cierre_id'        => $this->usuarioCierreId,
            'usuario_cierre'           => $this->usuarioCierre,
            'efectivo_teorico'         => $this->efectivoTeorico,
            'efectivo_contado'         => $this->efectivoContado,
            'diferencia'               => $this->diferencia,
            'total_ingresos_efectivo'  => $this->totalIngresosEfectivo,
            'total_egresos_efectivo'   => $this->totalEgresosEfectivo,
            'total_otros_medios'       => $this->totalOtrosMedios,
            'observaciones_cierre'     => $this->observacionesCierre,
            'created_at'               => $this->createdAt,
            'updated_at'               => $this->updatedAt,
        ];
    }
}
