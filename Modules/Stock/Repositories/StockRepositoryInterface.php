<?php

declare(strict_types=1);

namespace App\Modules\Stock\Repositories;

use App\Modules\Stock\Domain\ItemStock;
use App\Modules\Stock\Domain\MovimientoStock;

interface StockRepositoryInterface
{
    /**
     * @return array<int, ItemStock>
     */
    public function getAllItems(): array;

    public function getItemById(string $id): ?ItemStock;

    public function getItemByArticuloId(string $articuloId): ?ItemStock;

    public function getItemByCodigo(string $codigo): ?ItemStock;

    public function saveItem(ItemStock $item): bool;

    public function deleteItem(string $id): bool;

    public function saveMovimiento(MovimientoStock $movimiento): bool;

    /**
     * @return array<int, MovimientoStock>
     */
    public function getMovimientosByItemStockId(string $itemStockId): array;

    /**
     * @return array<int, MovimientoStock>
     */
    public function getUltimosMovimientos(int $limite = 50): array;

    /**
     * @return array<int, MovimientoStock>
     */
    public function getAllMovimientos(): array;
}
