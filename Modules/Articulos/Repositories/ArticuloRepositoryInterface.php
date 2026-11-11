<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Repositories;

use App\Modules\Articulos\Domain\Articulo;

interface ArticuloRepositoryInterface
{
    public function getById(string $id): ?Articulo;

    public function getByCodigo(string $codigo): ?Articulo;

    public function getBySku(string $sku): ?Articulo;

    public function getByCodigoBarras(string $codigoBarras): ?Articulo;

    /**
     * @return array<int, Articulo>
     */
    public function getAll(): array;

    public function save(Articulo $articulo): bool;

    public function delete(string $id): bool;

    /**
     * @return array<int, Articulo>
     */
    public function search(
        ?string $termino = null,
        ?string $filtroProveedor = null,
        ?string $filtroCategoria = null,
        string $filtroEstado = 'todos',
        ?string $filtroTipo = null
    ): array;
}
