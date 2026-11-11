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
        $sum = 0.0;
        foreach ($this->cobros as $cobro) {
            $sum += $cobro->importe;
        }
        return round($sum, 2);
    }

    public function calcularSaldoPendiente(float $totalPresupuesto): float
    {
        $cobrado = $this->calcularTotalCobrado();
        return round(max(0.0, $totalPresupuesto - $cobrado), 2);
    }

    public function agregarCobro(Cobro $cobro, float $totalPresupuesto): void
    {
        if ($cobro->importe <= 0) {
            throw new InvalidArgumentException('El importe del cobro debe ser estrictamente mayor a cero.');
        }

        $saldoPendiente = $this->calcularSaldoPendiente($totalPresupuesto);
        // Permitir margen por redondeo de centavos (0.01)
        if (($cobro->importe - $saldoPendiente) > 0.01) {
            throw new InvalidArgumentException(sprintf(
                'El importe ($ %s) excede el saldo pendiente ($ %s). No se permite saldo negativo ni sobrepago accidental.',
                number_format($cobro->importe, 2, ',', '.'),
                number_format($saldoPendiente, 2, ',', '.')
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
            if ($c->isAnticipo()) {
                return true;
            }
        }
        return false;
    }

    public function getEstadoCobranza(float $totalPresupuesto): string
    {
        $cobrado = $this->calcularTotalCobrado();
        if ($cobrado <= 0.0) {
            return 'sin_cobros';
        }
        if ($cobrado >= ($totalPresupuesto - 0.01)) {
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
