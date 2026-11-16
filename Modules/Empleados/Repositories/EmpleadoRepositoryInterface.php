<?php

declare(strict_types=1);

namespace App\Modules\Empleados\Repositories;

use App\Modules\Empleados\Domain\Empleado;
use App\Modules\Empleados\Domain\EmpleadoMovimiento;

interface EmpleadoRepositoryInterface
{
    /**
     * @return array<int, Empleado>
     */
    public function listar(?string $busqueda = null, string $filtroEstado = 'todos', int $empresaId = 1): array;

    public function obtenerPorId(int $id): ?Empleado;

    public function guardar(Empleado $empleado): int;

    public function actualizar(Empleado $empleado): bool;

    public function cambiarEstado(int $id, bool $activo): bool;

    public function eliminar(int $id): bool;

    public function contarMovimientosPorEmpleado(int $id): int;

    public function registrarMovimiento(EmpleadoMovimiento $movimiento): int;

    public function actualizarCajaMovimientoId(int $movimientoId, int $cajaMovimientoId): bool;

    /**
     * @return array<int, EmpleadoMovimiento>
     */
    public function listarMovimientosPorEmpleado(int $empleadoId, ?string $mesYm = null): array;

    /**
     * @return array{adelantos_mes: float, tardanzas_mes: int, minutos_tardanzas_mes: int}
     */
    public function obtenerMetricasEmpleado(int $empleadoId, string $mesYm): array;

    /**
     * @return array{total_empleados: int, total_activos: int, adelantos_mes: float, tardanzas_mes: int}
     */
    public function obtenerMetricasGlobales(string $mesYm, int $empresaId = 1): array;

    /**
     * Retorna adelantos y tardanzas del mes agrupados por empleado_id.
     *
     * @return array<int, array{adelantos_mes: float, tardanzas_mes: int}>
     */
    public function obtenerResumenMesTodosEmpleados(string $mesYm, int $empresaId = 1): array;
}
