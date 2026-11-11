<?php

declare(strict_types=1);

namespace App\Modules\Caja\Repositories;

use App\Modules\Caja\Domain\Caja;
use App\Modules\Caja\Domain\CajaCategoria;
use App\Modules\Caja\Domain\CajaMovimiento;
use App\Modules\Caja\Domain\CajaSesion;

interface CajaRepositoryInterface
{
    public function getCajaById(int $id, int $empresaId): ?Caja;

    public function getDefaultCaja(int $empresaId): ?Caja;

    public function getSesionAbierta(int $cajaId, int $empresaId): ?CajaSesion;

    public function bloquearSesionAbierta(int $cajaId, int $empresaId): ?CajaSesion;

    public function getSesionById(int $id, int $empresaId): ?CajaSesion;

    public function saveSesion(CajaSesion $sesion): int;

    public function saveMovimiento(CajaMovimiento $movimiento): int;

    public function getMovimientoById(int $id, int $empresaId): ?CajaMovimiento;

    public function updateMovimientoEstado(int $id, string $estado, int $empresaId): bool;

    public function getMovimientoPorOrigen(string $origenTipo, string $origenId, int $lineaOrigen, int $empresaId): ?CajaMovimiento;

    /**
     * @return array<int, CajaMovimiento>
     */
    public function getMovimientosBySesion(int $sesionId, int $empresaId): array;

    /**
     * @param array<string, mixed> $filtros
     * @return array<int, CajaMovimiento>
     */
    public function buscarMovimientos(array $filtros, int $empresaId, int $limit = 50, int $offset = 0): array;

    /**
     * @param array<string, mixed> $filtros
     */
    public function contarMovimientos(array $filtros, int $empresaId): int;

    /**
     * @param array<string, mixed> $filtros
     * @return array<int, CajaSesion>
     */
    public function buscarCierres(array $filtros, int $empresaId, int $limit = 50, int $offset = 0): array;

    /**
     * @param array<string, mixed> $filtros
     */
    public function contarCierres(array $filtros, int $empresaId): int;

    /**
     * @return array<int, CajaCategoria>
     */
    public function getCategorias(int $empresaId, ?string $tipo = null): array;

    public function getCategoriaById(int $id, int $empresaId): ?CajaCategoria;

    /**
     * @return array{
     *   ingresos_efectivo: float,
     *   egresos_efectivo: float,
     *   total_otros_medios: float,
     *   por_medio: array<string, float>
     * }
     */
    public function calcularTotalesSesion(int $sesionId, int $empresaId): array;
}
