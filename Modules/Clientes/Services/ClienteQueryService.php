<?php

declare(strict_types=1);

namespace App\Modules\Clientes\Services;

use App\Modules\Clientes\Domain\Cliente;
use App\Modules\Clientes\Repositories\ClienteRepositoryInterface;
use App\Modules\Clientes\Repositories\MySqlClienteRepository;

/**
 * ClienteQueryService
 *
 * Servicio público de solo lectura para la consulta desacoplada del módulo Clientes.
 * Permite que otros módulos (e.g. Presupuestos) busquen y obtengan clientes sin
 * acceder directamente a storage/clientes ni duplicar lógica de repositorio.
 */
class ClienteQueryService
{
    private ClienteRepositoryInterface $repository;

    public function __construct(?ClienteRepositoryInterface $repository = null)
    {
        $this->repository = $repository ?? new MySqlClienteRepository();
    }

    /**
     * Busca clientes por texto coincidente en nombre/razón social, CUIT/DNI, teléfono o email.
     * Retorna array asociativo plano de clientes (solo lectura).
     *
     * @param string $texto
     * @return array<int, array<string, mixed>>
     */
    public function buscar(string $texto): array
    {
        $term = trim($texto);
        if ($term === '') {
            $clientes = $this->repository->getAll();
        } else {
            $clientes = $this->repository->search($term);
        }

        return array_values(array_map(fn (Cliente $c) => $this->formatearCliente($c), $clientes));
    }

    /**
     * Obtiene los datos de un cliente específico por su ID en formato array asociativo plano.
     * Retorna null si el cliente no existe.
     *
     * @param string $id
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(string $id): ?array
    {
        $c = $this->repository->getById(trim($id));
        return $c ? $this->formatearCliente($c) : null;
    }

    /**
     * Obtiene los datos de un cliente específico por su Nombre/Razón Social en formato array plano.
     *
     * @param string $nombre
     * @return array<string, mixed>|null
     */
    public function obtenerPorNombre(string $nombre): ?array
    {
        $c = $this->repository->getByNombre(trim($nombre));
        return $c ? $this->formatearCliente($c) : null;
    }

    /**
     * Formatea el cliente asegurando alias convenientes como 'nombre'.
     *
     * @param Cliente $c
     * @return array<string, mixed>
     */
    private function formatearCliente(Cliente $c): array
    {
        $arr = $c->toArray();
        $arr['nombre'] = $c->nombreRazonSocial;
        return $arr;
    }
}
