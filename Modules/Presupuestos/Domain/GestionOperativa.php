<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use InvalidArgumentException;
use JsonSerializable;

/**
 * Agregado de Dominio para la Gestión Operativa del Presupuesto Confirmado.
 * Mantiene desacoplado el ciclo comercial, financiero y de entrega del documento base.
 */
class GestionOperativa implements JsonSerializable
{
    /** @var array<int, Cobro> */
    public array $cobros = [];

    /**
     * @param array<int, Cobro> $cobros
     * @param string|null $estadoComercial Mantener para compatibilidad histórica sin uso operativo
     */
    public function __construct(
        array $cobros = [],
        public ?string $estadoComercial = null
    ) {
        $this->cobros = $cobros;
    }

    public static function crearDefecto(): self
    {
        return new self(
            cobros: []
        );
    }

    public static function fromArray(?array $data): self
    {
        if (empty($data)) {
            return self::crearDefecto();
        }

        $cobros = [];
        if (!empty($data['cobros']) && is_array($data['cobros'])) {
            foreach ($data['cobros'] as $cData) {
                if (is_array($cData)) {
                    $cobros[] = Cobro::fromArray($cData);
                }
            }
        }

        // Compatibilidad histórica: se preserva si existiera en JSON previo sin usarse operativamente
        $estComercial = isset($data['estado_comercial']) ? (string)$data['estado_comercial'] : null;

        return new self(
            cobros: $cobros,
            estadoComercial: $estComercial
        );
    }

    public function toArray(): array
    {
        $data = [
            'cobros' => array_map(fn (Cobro $c) => $c->toArray(), $this->cobros),
        ];

        if ($this->estadoComercial !== null) {
            $data['estado_comercial'] = $this->estadoComercial;
        }

        return $data;
    }

    // --- REGLAS DE NEGOCIO Y CÁLCULOS OPERATIVOS ---

    public function calcularTotalCobrado(): float
    {
        $sumCents = 0;
        foreach ($this->cobros as $cobro) {
            if ($cobro->esValido()) {
                $sumCents += max(0, (int)round($cobro->importe * 100));
            }
        }
        return round($sumCents / 100, 2);
    }

    public function calcularSaldoPendiente(float $totalPresupuesto): float
    {
        $totalCents = max(0, (int)round($totalPresupuesto * 100));
        $cobradoCents = (int)round($this->calcularTotalCobrado() * 100);
        return round(max(0, $totalCents - $cobradoCents) / 100, 2);
    }

    public function agregarCobro(Cobro $cobro, float $totalPresupuesto): void
    {
        $importeCents = (int)round($cobro->importe * 100);
        if ($importeCents <= 0) {
            throw new InvalidArgumentException('El importe del cobro debe ser estrictamente mayor a cero.');
        }

        $saldoCents = (int)round($this->calcularSaldoPendiente($totalPresupuesto) * 100);
        if ($importeCents > $saldoCents) {
            throw new InvalidArgumentException(sprintf(
                'El importe ($ %s) excede el saldo pendiente ($ %s). No se permite saldo negativo ni sobrepago accidental.',
                number_format($importeCents / 100, 2, ',', '.'),
                number_format($saldoCents / 100, 2, ',', '.')
            ));
        }

        $this->cobros[] = $cobro;
    }

    public function eliminarCobro(string $idCobro): bool
    {
        $inicial = count($this->cobros);
        $this->cobros = array_values(array_filter(
            $this->cobros,
            fn (Cobro $c): bool => $c->id !== $idCobro
        ));
        return count($this->cobros) < $inicial;
    }

    public function tieneAnticipo(): bool
    {
        foreach ($this->cobros as $c) {
            if ($c->esValido() && $c->isAnticipo()) {
                return true;
            }
        }
        return false;
    }

    public function getEstadoCobranza(float $totalPresupuesto): string
    {
        $totalCents = max(0, (int)round($totalPresupuesto * 100));
        $cobradoCents = (int)round($this->calcularTotalCobrado() * 100);
        if ($cobradoCents <= 0) {
            return 'sin_cobros';
        }
        if ($cobradoCents >= $totalCents) {
            return 'cobrado';
        }
        return 'parcial';
    }

    public function actualizarEstadoComercial(string $nuevoEstado): void
    {
        $validos = ['pendiente', 'aprobado', 'cancelado'];
        $estado = strtolower(trim($nuevoEstado));
        if ($estado === 'rechazado') {
            $estado = 'cancelado';
        }
        if (!in_array($estado, $validos, true)) {
            throw new InvalidArgumentException('Estado comercial inválido: ' . $nuevoEstado);
        }
        $this->estadoComercial = $estado;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
