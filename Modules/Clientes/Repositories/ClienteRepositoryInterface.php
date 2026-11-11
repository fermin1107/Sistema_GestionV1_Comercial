<?php

declare(strict_types=1);

namespace App\Modules\Clientes\Repositories;

use App\Modules\Clientes\Domain\Cliente;

/**
 * ClienteRepositoryInterface
 *
 * Contrato de persistencia para el módulo Clientes.
 * Permite alternar entre almacenamiento JSON y SQL en fases futuras sin modificar controladores ni servicios.
 */
interface ClienteRepositoryInterface
{
    /**
     * @return array<int, Cliente>
     */
    public function getAll(): array;

    public function getById(string $id): ?Cliente;

    public function getByCuitDni(string $cuitDni): ?Cliente;

    public function getByNombre(string $nombre): ?Cliente;

    public function save(Cliente $cliente): void;

    /**
     * @return array<int, Cliente>
     */
    public function search(string $term, ?bool $soloActivos = null): array;

    public function delete(string $id): bool;
}
