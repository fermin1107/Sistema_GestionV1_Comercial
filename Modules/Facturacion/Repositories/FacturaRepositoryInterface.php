<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Repositories;

use App\Modules\Facturacion\Domain\FacturaAdjunta;

/**
 * FacturaRepositoryInterface
 *
 * Contrato de persistencia para el módulo Facturación.
 * Desacopla la lógica de almacenamiento para facilitar la migración futura de JSON a SQL.
 */
interface FacturaRepositoryInterface
{
    /**
     * Obtiene la factura adjunta asociada a un presupuesto, o null si no existe.
     */
    public function getByPresupuestoId(string $presupuestoId): ?FacturaAdjunta;

    /**
     * Comprueba si un presupuesto posee una factura asociada.
     */
    public function hasFactura(string $presupuestoId): bool;

    /**
     * Retorna todas las facturas persistidas indexadas por presupuestoId.
     *
     * @return array<string, FacturaAdjunta>
     */
    public function getAll(): array;

    /**
     * Guarda o actualiza una factura adjunta.
     */
    public function save(FacturaAdjunta $factura): void;

    /**
     * Elimina el registro de factura y sus archivos asociados en disco.
     */
    public function delete(string $presupuestoId): bool;

    /**
     * Obtiene la ruta física absoluta y canónica del archivo PDF de una factura.
     */
    public function getFilePath(string $presupuestoId, string $archivo): ?string;
}
