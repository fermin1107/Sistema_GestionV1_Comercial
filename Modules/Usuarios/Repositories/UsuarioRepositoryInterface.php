<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Repositories;

use App\Modules\Usuarios\Domain\Usuario;

/**
 * UsuarioRepositoryInterface
 *
 * Contrato de persistencia y consulta para la entidad Usuario.
 */
interface UsuarioRepositoryInterface
{
    public function getById(string $id): ?Usuario;

    public function getByUsuario(string $usuario): ?Usuario;

    /**
     * @return array<int, Usuario>
     */
    public function all(): array;

    public function save(Usuario $usuario): void;

    public function delete(string $id): bool;

    public function count(): int;
}
