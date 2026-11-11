<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Repositories;

use App\Modules\Articulos\Domain\CategoriaArticulo;

interface CategoriaRepositoryInterface
{
    /**
     * @return array<int, CategoriaArticulo>
     */
    public function getAll(bool $soloActivas = false): array;

    public function getById(string $id): ?CategoriaArticulo;

    public function getByNombre(string $nombre): ?CategoriaArticulo;

    public function save(CategoriaArticulo $categoria): bool;

    public function delete(string $id): bool;
}
