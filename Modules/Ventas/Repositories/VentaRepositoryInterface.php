<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Repositories;

use App\Modules\Ventas\Domain\Venta;

interface VentaRepositoryInterface
{
    /**
     * @return array<int, Venta>
     */
    public function getAll(): array;

    public function getById(string $id): ?Venta;

    public function getByNumeroTicket(int $numero): ?Venta;

    public function save(Venta $venta): bool;

    public function getNextTicketNumber(): int;

    /**
     * @return array<int, Venta>
     */
    public function search(
        ?string $termino = null,
        ?string $estado = null,
        ?string $estadoPago = null,
        ?string $formaPago = null,
        ?string $fecha = null,
        ?string $fechaDesde = null,
        ?string $fechaHasta = null
    ): array;

    /**
     * @return array{
     *     ventas_hoy_monto: float,
     *     ventas_hoy_tickets: int,
     *     pendientes_monto: float,
     *     pendientes_tickets: int,
     *     variacion_monto_ayer: float,
     *     variacion_tickets_ayer: float
     * }
     */
    public function getMetricasKpi(): array;

    /**
     * @return array<string, mixed>
     */
    public function getMetricsToday(): array;
}
