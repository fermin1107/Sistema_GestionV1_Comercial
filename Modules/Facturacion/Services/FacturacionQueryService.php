<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Services;

use App\Modules\Facturacion\Repositories\FacturaRepositoryInterface;
use App\Modules\Facturacion\Repositories\MySqlFacturaRepository;

/**
 * FacturacionQueryService
 *
 * Servicio público de consulta de solo lectura expuesto por el módulo Facturación
 * para consumo controlado de otros módulos (ej. Presupuestos).
 *
 * Desacopla a los consumidores externos de los detalles internos de persistencia,
 * operando sobre MySQL mediante MySqlFacturaRepository.
 */
class FacturacionQueryService
{
    private FacturaRepositoryInterface $repo;

    public function __construct(?FacturaRepositoryInterface $repo = null)
    {
        $this->repo = $repo ?? new MySqlFacturaRepository();
    }

    /**
     * Determina si un presupuesto dado posee al menos una factura adjunta asociada.
     */
    public function tieneFactura(string $presupuestoId): bool
    {
        return $this->repo->hasFactura($presupuestoId);
    }

    /**
     * Retorna el estado derivado de facturación:
     * - 'facturado' si existe factura asociada.
     * - 'pendiente' si no existe factura asociada.
     */
    public function obtenerEstado(string $presupuestoId): string
    {
        return $this->tieneFactura($presupuestoId) ? 'facturado' : 'pendiente';
    }
}
