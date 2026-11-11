<?php

declare(strict_types=1);

namespace App\Modules\Clientes\Services;

use App\Modules\Clientes\Domain\Cliente;
use App\Modules\Clientes\Repositories\ClienteRepositoryInterface;
use App\Modules\Clientes\Repositories\MySqlClienteRepository;

/**
 * ClienteService
 *
 * Capa de servicio para validaciones y reglas de negocio del módulo Clientes.
 */
class ClienteService
{
    private ClienteRepositoryInterface $repository;

    public function __construct(?ClienteRepositoryInterface $repository = null)
    {
        $this->repository = $repository ?? new MySqlClienteRepository();
    }

    /**
     * Retorna todos los clientes o los filtra por término de búsqueda y estado.
     *
     * @return array<int, Cliente>
     */
    public function listarClientes(?string $busqueda = null, ?string $filtroEstado = null): array
    {
        $soloActivos = null;
        if ($filtroEstado === 'activos') {
            $soloActivos = true;
        } elseif ($filtroEstado === 'inactivos') {
            $soloActivos = false;
        }

        if ($busqueda !== null && trim($busqueda) !== '') {
            return $this->repository->search(trim($busqueda), $soloActivos);
        }

        $todos = $this->repository->getAll();
        if ($soloActivos === null) {
            return $todos;
        }

        return array_values(array_filter($todos, fn(Cliente $c) => $c->activo === $soloActivos));
    }

    public function obtenerCliente(string $id): ?Cliente
    {
        return $this->repository->getById($id);
    }

    public function obtenerPorId(string $id): ?Cliente
    {
        return $this->obtenerCliente($id);
    }

    public function obtenerPorNombre(string $nombre): ?Cliente
    {
        return $this->repository->getByNombre($nombre);
    }

    /**
     * Busca un cliente por nombre o CUIT/DNI. Si existe, lo retorna; si no existe, lo crea automáticamente.
     *
     * @param array<string, mixed> $datos
     * @return Cliente|null
     */
    public function asegurarCliente(array $datos): ?Cliente
    {
        $nombre = trim((string)($datos['nombre_razon_social'] ?? ''));
        if ($nombre === '') {
            return null;
        }

        $cuitDni = self::sanitizarOpcional($datos['cuit_dni'] ?? null);
        if ($cuitDni !== null) {
            $existenteCuit = $this->repository->getByCuitDni($cuitDni);
            if ($existenteCuit !== null) {
                return $existenteCuit;
            }
        }

        $existenteNombre = $this->repository->getByNombre($nombre);
        if ($existenteNombre !== null) {
            return $existenteNombre;
        }

        $res = $this->crearCliente($datos);
        return $res['success'] && isset($res['cliente']) ? $res['cliente'] : null;
    }

    /**
     * Registra un nuevo cliente validando unicidad de CUIT/DNI y formato de email.
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, error?: string, cliente?: Cliente}
     */
    public function crearCliente(array $datos): array
    {
        $nombre = trim((string)($datos['nombre_razon_social'] ?? ''));
        if ($nombre === '') {
            return ['success' => false, 'error' => 'El Nombre o Razón Social es obligatorio.'];
        }

        $cuitDni = self::sanitizarOpcional($datos['cuit_dni'] ?? null);
        if ($cuitDni !== null) {
            $existente = $this->repository->getByCuitDni($cuitDni);
            if ($existente !== null) {
                return [
                    'success' => false,
                    'error' => "Ya existe un cliente registrado con el CUIT/DNI '{$cuitDni}' (#{$existente->nombreRazonSocial})."
                ];
            }
        }

        $email = self::sanitizarOpcional($datos['email'] ?? null);
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => "El formato del correo electrónico '{$email}' no es válido."];
        }

        try {
            $cliente = Cliente::crear(
                nombreRazonSocial: $nombre,
                cuitDni: $cuitDni,
                telefono: self::sanitizarOpcional($datos['telefono'] ?? null),
                email: $email,
                direccion: self::sanitizarOpcional($datos['direccion'] ?? null),
                contacto: self::sanitizarOpcional($datos['contacto'] ?? null),
                observaciones: self::sanitizarOpcional($datos['observaciones'] ?? null),
                id: isset($datos['id']) && trim((string)$datos['id']) !== '' ? trim((string)$datos['id']) : null,
                condicionFiscal: self::sanitizarOpcional($datos['condicion_fiscal'] ?? null),
                nombreFantasia: self::sanitizarOpcional($datos['nombre_fantasia'] ?? null),
                localidad: self::sanitizarOpcional($datos['localidad'] ?? null),
                provincia: self::sanitizarOpcional($datos['provincia'] ?? null),
                codigoPostal: self::sanitizarOpcional($datos['codigo_postal'] ?? null),
                paisCodigo: self::sanitizarOpcional($datos['pais_codigo'] ?? null),
            );

            $this->repository->save($cliente);

            return ['success' => true, 'cliente' => $cliente];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Actualiza un cliente existente validando unicidad de CUIT/DNI contra otros clientes.
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, error?: string, cliente?: Cliente}
     */
    public function actualizarCliente(string $id, array $datos): array
    {
        $cliente = $this->repository->getById($id);
        if ($cliente === null) {
            return ['success' => false, 'error' => "No se encontró el cliente con identificador '{$id}'."];
        }

        $nombre = trim((string)($datos['nombre_razon_social'] ?? ''));
        if ($nombre === '') {
            return ['success' => false, 'error' => 'El Nombre o Razón Social es obligatorio.'];
        }

        $cuitDni = self::sanitizarOpcional($datos['cuit_dni'] ?? null);
        if ($cuitDni !== null) {
            $existente = $this->repository->getByCuitDni($cuitDni);
            if ($existente !== null && $existente->id !== $cliente->id) {
                return [
                    'success' => false,
                    'error' => "El CUIT/DNI '{$cuitDni}' ya está asignado a otro cliente (#{$existente->nombreRazonSocial})."
                ];
            }
        }

        $email = self::sanitizarOpcional($datos['email'] ?? null);
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => "El formato del correo electrónico '{$email}' no es válido."];
        }

        try {
            $cliente->actualizar(
                nombreRazonSocial: $nombre,
                cuitDni: $cuitDni,
                telefono: self::sanitizarOpcional($datos['telefono'] ?? null),
                email: $email,
                direccion: self::sanitizarOpcional($datos['direccion'] ?? null),
                contacto: self::sanitizarOpcional($datos['contacto'] ?? null),
                observaciones: self::sanitizarOpcional($datos['observaciones'] ?? null),
                condicionFiscal: self::sanitizarOpcional($datos['condicion_fiscal'] ?? null),
                nombreFantasia: self::sanitizarOpcional($datos['nombre_fantasia'] ?? null),
                localidad: self::sanitizarOpcional($datos['localidad'] ?? null),
                provincia: self::sanitizarOpcional($datos['provincia'] ?? null),
                codigoPostal: self::sanitizarOpcional($datos['codigo_postal'] ?? null),
                paisCodigo: self::sanitizarOpcional($datos['pais_codigo'] ?? null),
            );

            if (isset($datos['activo'])) {
                $cliente->setActivo(filter_var($datos['activo'], FILTER_VALIDATE_BOOLEAN));
            }

            $this->repository->save($cliente);

            return ['success' => true, 'cliente' => $cliente];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Alterna o establece el estado activo de un cliente.
     *
     * @return array{success: bool, error?: string, cliente?: Cliente}
     */
    public function cambiarEstado(string $id, ?bool $nuevoEstado = null): array
    {
        $cliente = $this->repository->getById($id);
        if ($cliente === null) {
            return ['success' => false, 'error' => "No se encontró el cliente con identificador '{$id}'."];
        }

        $estadoFinal = $nuevoEstado !== null ? $nuevoEstado : !$cliente->activo;
        $cliente->setActivo($estadoFinal);
        $this->repository->save($cliente);

        return ['success' => true, 'cliente' => $cliente];
    }

    /**
     * Intenta eliminar físicamente un cliente comprobando que no posea historial relacionado.
     * Si posee presupuestos, facturas u operaciones históricas, rechaza el borrado.
     *
     * @return array{success: bool, error?: string, posee_historial?: bool, mensaje?: string}
     */
    public function eliminarCliente(string $id, ?\App\Modules\Presupuestos\Services\PresupuestoQueryService $presupuestoQuery = null): array
    {
        $cliente = $this->repository->getById($id);
        if ($cliente === null) {
            return ['success' => false, 'error' => "No se encontró el cliente con identificador '{$id}'."];
        }

        $pq = $presupuestoQuery ?? new \App\Modules\Presupuestos\Services\PresupuestoQueryService();
        if ($pq->tieneHistorialCliente($cliente->id, $cliente->nombreRazonSocial, $cliente->cuitDni)) {
            return [
                'success'         => false,
                'error'           => 'No se puede eliminar porque posee historial. Puede desactivarlo.',
                'posee_historial' => true,
            ];
        }

        $eliminado = $this->repository->delete($id);
        if (!$eliminado) {
            return ['success' => false, 'error' => 'No se pudo eliminar el archivo del cliente.'];
        }

        return ['success' => true, 'mensaje' => 'Cliente eliminado correctamente.'];
    }

    /**
     * Calcula métricas agregadas del módulo para el encabezado del listado.
     *
     * @return array{total: int, activos: int, inactivos: int}
     */
    public function getMetricas(): array
    {
        $todos = $this->repository->getAll();
        $total = count($todos);
        $activos = 0;
        foreach ($todos as $c) {
            if ($c->activo) {
                $activos++;
            }
        }

        return [
            'total'     => $total,
            'activos'   => $activos,
            'inactivos' => $total - $activos,
        ];
    }

    private static function sanitizarOpcional(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $str = trim((string)$valor);
        return $str === '' ? null : $str;
    }
}
