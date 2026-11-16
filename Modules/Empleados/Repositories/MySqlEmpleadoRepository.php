<?php

declare(strict_types=1);

namespace App\Modules\Empleados\Repositories;

use App\Core\Database\Connection;
use App\Modules\Empleados\Domain\Empleado;
use App\Modules\Empleados\Domain\EmpleadoMovimiento;
use PDO;

class MySqlEmpleadoRepository implements EmpleadoRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * @return array<int, Empleado>
     */
    public function listar(?string $busqueda = null, string $filtroEstado = 'todos', int $empresaId = 1): array
    {
        $eid = $empresaId > 0 ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $sql = "SELECT * FROM `empleados` WHERE `empresa_id` = :empresa_id";
        $params = [':empresa_id' => $eid];

        if ($filtroEstado === 'activos') {
            $sql .= " AND `activo` = 1";
        } elseif ($filtroEstado === 'inactivos') {
            $sql .= " AND `activo` = 0";
        }

        if ($busqueda !== null && trim($busqueda) !== '') {
            $sql .= " AND (`nombre` LIKE :q OR `puesto` LIKE :q OR `telefono` LIKE :q OR `direccion` LIKE :q)";
            $params[':q'] = '%' . trim($busqueda) . '%';
        }

        $sql .= " ORDER BY `activo` DESC, `nombre` ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $empleados = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $empleados[] = Empleado::fromArray($row);
        }

        return $empleados;
    }

    public function obtenerPorId(int $id): ?Empleado
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `empleados` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return Empleado::fromArray($row);
    }

    public function guardar(Empleado $empleado): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO `empleados` (`empresa_id`, `nombre`, `puesto`, `sueldo_referencia`, `telefono`, `direccion`, `fecha_ingreso`, `observaciones`, `activo`)
            VALUES (:empresa_id, :nombre, :puesto, :sueldo_referencia, :telefono, :direccion, :fecha_ingreso, :observaciones, :activo)
        ");

        $stmt->execute([
            ':empresa_id'        => $empleado->empresaId,
            ':nombre'            => $empleado->nombre,
            ':puesto'            => $empleado->puesto,
            ':sueldo_referencia' => $empleado->sueldoReferencia,
            ':telefono'          => $empleado->telefono,
            ':direccion'         => $empleado->direccion,
            ':fecha_ingreso'     => $empleado->fechaIngreso,
            ':observaciones'     => $empleado->observaciones,
            ':activo'            => $empleado->activo ? 1 : 0,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(Empleado $empleado): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE `empleados`
            SET `nombre` = :nombre,
                `puesto` = :puesto,
                `sueldo_referencia` = :sueldo_referencia,
                `telefono` = :telefono,
                `direccion` = :direccion,
                `fecha_ingreso` = :fecha_ingreso,
                `observaciones` = :observaciones,
                `activo` = :activo
            WHERE `id` = :id
        ");

        return $stmt->execute([
            ':id'                => $empleado->id,
            ':nombre'            => $empleado->nombre,
            ':puesto'            => $empleado->puesto,
            ':sueldo_referencia' => $empleado->sueldoReferencia,
            ':telefono'          => $empleado->telefono,
            ':direccion'         => $empleado->direccion,
            ':fecha_ingreso'     => $empleado->fechaIngreso,
            ':observaciones'     => $empleado->observaciones,
            ':activo'            => $empleado->activo ? 1 : 0,
        ]);
    }

    public function cambiarEstado(int $id, bool $activo): bool
    {
        $stmt = $this->pdo->prepare("UPDATE `empleados` SET `activo` = :activo WHERE `id` = :id");
        return $stmt->execute([
            ':id'     => $id,
            ':activo' => $activo ? 1 : 0,
        ]);
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM `empleados` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function contarMovimientosPorEmpleado(int $id): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `empleado_movimientos` WHERE `empleado_id` = :id");
        $stmt->execute([':id' => $id]);
        return (int)$stmt->fetchColumn();
    }

    public function registrarMovimiento(EmpleadoMovimiento $movimiento): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO `empleado_movimientos` (`empleado_id`, `tipo`, `fecha`, `importe`, `minutos`, `observacion`, `created_by`, `medio_pago`, `caja_movimiento_id`)
            VALUES (:empleado_id, :tipo, :fecha, :importe, :minutos, :observacion, :created_by, :medio_pago, :caja_movimiento_id)
        ");

        $stmt->execute([
            ':empleado_id'        => $movimiento->empleadoId,
            ':tipo'               => $movimiento->tipo,
            ':fecha'              => $movimiento->fecha,
            ':importe'            => $movimiento->importe,
            ':minutos'            => $movimiento->minutos,
            ':observacion'        => $movimiento->observacion,
            ':created_by'         => $movimiento->createdBy,
            ':medio_pago'         => $movimiento->medioPago,
            ':caja_movimiento_id' => $movimiento->cajaMovimientoId,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function actualizarCajaMovimientoId(int $movimientoId, int $cajaMovimientoId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE `empleado_movimientos`
            SET `caja_movimiento_id` = :caja_movimiento_id
            WHERE `id` = :id
        ");

        return $stmt->execute([
            ':caja_movimiento_id' => $cajaMovimientoId,
            ':id'                 => $movimientoId,
        ]);
    }

    /**
     * @return array<int, EmpleadoMovimiento>
     */
    public function listarMovimientosPorEmpleado(int $empleadoId, ?string $mesYm = null): array
    {
        $sql = "SELECT * FROM `empleado_movimientos` WHERE `empleado_id` = :empleado_id";
        $params = [':empleado_id' => $empleadoId];

        if ($mesYm !== null && trim($mesYm) !== '') {
            $sql .= " AND `fecha` LIKE :mes";
            $params[':mes'] = trim($mesYm) . '%';
        }

        $sql .= " ORDER BY `fecha` DESC, `id` DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $movimientos = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $movimientos[] = EmpleadoMovimiento::fromArray($row);
        }

        return $movimientos;
    }

    /**
     * @return array{adelantos_mes: float, tardanzas_mes: int, minutos_tardanzas_mes: int}
     */
    public function obtenerMetricasEmpleado(int $empleadoId, string $mesYm): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN `tipo` = 'adelanto' THEN `importe` ELSE 0 END), 0.00) AS adelantos_mes,
                COALESCE(SUM(CASE WHEN `tipo` = 'tardanza' THEN 1 ELSE 0 END), 0) AS tardanzas_mes,
                COALESCE(SUM(CASE WHEN `tipo` = 'tardanza' THEN `minutos` ELSE 0 END), 0) AS minutos_tardanzas_mes
            FROM `empleado_movimientos`
            WHERE `empleado_id` = :empleado_id
              AND `fecha` LIKE :mes
        ");

        $stmt->execute([
            ':empleado_id' => $empleadoId,
            ':mes'         => $mesYm . '%',
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'adelantos_mes'         => (float)($row['adelantos_mes'] ?? 0.0),
            'tardanzas_mes'         => (int)($row['tardanzas_mes'] ?? 0),
            'minutos_tardanzas_mes' => (int)($row['minutos_tardanzas_mes'] ?? 0),
        ];
    }

    /**
     * @return array{total_empleados: int, total_activos: int, adelantos_mes: float, tardanzas_mes: int}
     */
    public function obtenerMetricasGlobales(string $mesYm, int $empresaId = 1): array
    {
        $eid = $empresaId > 0 ? $empresaId : \App\Core\Auth\Auth::empresaId();

        // 1. Conteo de empleados
        $stmtEmp = $this->pdo->prepare("
            SELECT 
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN `activo` = 1 THEN 1 ELSE 0 END), 0) AS activos
            FROM `empleados`
            WHERE `empresa_id` = :empresa_id
        ");
        $stmtEmp->execute([':empresa_id' => $eid]);
        $rowEmp = $stmtEmp->fetch(PDO::FETCH_ASSOC);

        // 2. Suma de adelantos y conteo de tardanzas del mes actual para los empleados de la empresa
        $stmtMov = $this->pdo->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN m.`tipo` = 'adelanto' THEN m.`importe` ELSE 0 END), 0.00) AS adelantos_mes,
                COALESCE(SUM(CASE WHEN m.`tipo` = 'tardanza' THEN 1 ELSE 0 END), 0) AS tardanzas_mes
            FROM `empleado_movimientos` m
            INNER JOIN `empleados` e ON e.`id` = m.`empleado_id`
            WHERE e.`empresa_id` = :empresa_id
              AND m.`fecha` LIKE :mes
        ");
        $stmtMov->execute([
            ':empresa_id' => $eid,
            ':mes'        => $mesYm . '%',
        ]);
        $rowMov = $stmtMov->fetch(PDO::FETCH_ASSOC);

        return [
            'total_empleados' => (int)($rowEmp['total'] ?? 0),
            'total_activos'   => (int)($rowEmp['activos'] ?? 0),
            'adelantos_mes'   => (float)($rowMov['adelantos_mes'] ?? 0.0),
            'tardanzas_mes'   => (int)($rowMov['tardanzas_mes'] ?? 0),
        ];
    }

    /**
     * @return array<int, array{adelantos_mes: float, tardanzas_mes: int, minutos_tardanzas_mes: int}>
     */
    public function obtenerResumenMesTodosEmpleados(string $mesYm, int $empresaId = 1): array
    {
        $eid = $empresaId > 0 ? $empresaId : \App\Core\Auth\Auth::empresaId();

        $stmt = $this->pdo->prepare("
            SELECT 
                m.`empleado_id`,
                COALESCE(SUM(CASE WHEN m.`tipo` = 'adelanto' THEN m.`importe` ELSE 0 END), 0.00) AS adelantos_mes,
                COALESCE(SUM(CASE WHEN m.`tipo` = 'tardanza' THEN 1 ELSE 0 END), 0) AS tardanzas_mes,
                COALESCE(SUM(CASE WHEN m.`tipo` = 'tardanza' THEN m.`minutos` ELSE 0 END), 0) AS minutos_tardanzas_mes
            FROM `empleado_movimientos` m
            INNER JOIN `empleados` e ON e.`id` = m.`empleado_id`
            WHERE e.`empresa_id` = :empresa_id
              AND m.`fecha` LIKE :mes
            GROUP BY m.`empleado_id`
        ");
        $stmt->execute([
            ':empresa_id' => $eid,
            ':mes'        => $mesYm . '%',
        ]);

        $resumen = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $resumen[(int)$row['empleado_id']] = [
                'adelantos_mes'         => (float)$row['adelantos_mes'],
                'tardanzas_mes'         => (int)$row['tardanzas_mes'],
                'minutos_tardanzas_mes' => (int)$row['minutos_tardanzas_mes'],
            ];
        }

        return $resumen;
    }
}
