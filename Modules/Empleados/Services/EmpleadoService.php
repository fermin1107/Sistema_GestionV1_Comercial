<?php

declare(strict_types=1);

namespace App\Modules\Empleados\Services;

use App\Core\Database\Connection;
use App\Modules\Caja\Domain\CajaMovimiento;
use App\Modules\Caja\Services\CajaService;
use App\Modules\Empleados\Domain\Empleado;
use App\Modules\Empleados\Domain\EmpleadoMovimiento;
use App\Modules\Empleados\Repositories\EmpleadoRepositoryInterface;
use App\Modules\Empleados\Repositories\MySqlEmpleadoRepository;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class EmpleadoService
{
    private EmpleadoRepositoryInterface $repo;
    private CajaService $cajaService;

    public function __construct(
        ?EmpleadoRepositoryInterface $repo = null,
        ?CajaService $cajaService = null
    ) {
        $this->repo = $repo ?? new MySqlEmpleadoRepository();
        $this->cajaService = $cajaService ?? new CajaService();
    }

    /**
     * Retorna listado de empleados enriquecido con adelantos del mes, tardanzas y saldo.
     *
     * @return array<int, array{
     *   empleado: Empleado,
     *   adelantos_mes: float,
     *   tardanzas_mes: int,
     *   minutos_tardanzas_mes: int,
     *   saldo: float
     * }>
     */
    public function listarEmpleadosConResumen(?string $busqueda = null, string $filtroEstado = 'todos', ?string $mesYm = null, ?int $empresaId = null): array
    {
        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $mes = $mesYm ?: date('Y-m');
        $empleados = $this->repo->listar($busqueda, $filtroEstado, $eid);
        $resumenMes = $this->repo->obtenerResumenMesTodosEmpleados($mes, $eid);

        $resultado = [];
        foreach ($empleados as $emp) {
            $datosMes = $resumenMes[$emp->id] ?? [
                'adelantos_mes'         => 0.0,
                'tardanzas_mes'         => 0,
                'minutos_tardanzas_mes' => 0,
            ];

            $adelantos = (float)$datosMes['adelantos_mes'];
            $tardanzas = (int)$datosMes['tardanzas_mes'];
            $minutos = (int)$datosMes['minutos_tardanzas_mes'];
            // El saldo es sueldo_referencia - adelantos_del_mes, permitiendo valores negativos
            $saldo = round($emp->sueldoReferencia - $adelantos, 2);

            $resultado[] = [
                'empleado'              => $emp,
                'adelantos_mes'         => $adelantos,
                'tardanzas_mes'         => $tardanzas,
                'minutos_tardanzas_mes' => $minutos,
                'saldo'                 => $saldo,
            ];
        }

        return $resultado;
    }

    /**
     * @return array{total_empleados: int, total_activos: int, adelantos_mes: float, tardanzas_mes: int}
     */
    public function obtenerMetricasGlobales(?string $mesYm = null, ?int $empresaId = null): array
    {
        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $mes = $mesYm ?: date('Y-m');
        return $this->repo->obtenerMetricasGlobales($mes, $eid);
    }

    /**
     * @return array{
     *   empleado: Empleado,
     *   metricas: array{adelantos_mes: float, tardanzas_mes: int, minutos_tardanzas_mes: int},
     *   saldo: float,
     *   movimientos: array<int, EmpleadoMovimiento>
     * }|null
     */
    public function obtenerFichaEmpleado(int $id, ?string $mesYm = null): ?array
    {
        $empleado = $this->repo->obtenerPorId($id);
        if (!$empleado) {
            return null;
        }

        $mes = $mesYm ?: date('Y-m');
        $metricas = $this->repo->obtenerMetricasEmpleado($id, $mes);
        $movimientos = $this->repo->listarMovimientosPorEmpleado($id);

        $saldo = round($empleado->sueldoReferencia - $metricas['adelantos_mes'], 2);

        return [
            'empleado'    => $empleado,
            'metricas'    => $metricas,
            'saldo'       => $saldo,
            'movimientos' => $movimientos,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function crearEmpleado(array $payload, ?int $empresaId = null): int
    {
        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();

        $nombre = trim((string)($payload['nombre'] ?? ''));
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del empleado es obligatorio.');
        }

        $puesto = trim((string)($payload['puesto'] ?? ''));
        if ($puesto === '') {
            throw new InvalidArgumentException('El puesto del empleado es obligatorio.');
        }

        $sueldo = max(0.0, (float)($payload['sueldo_referencia'] ?? 0.0));
        $telefono = !empty($payload['telefono']) ? trim((string)$payload['telefono']) : null;
        $direccion = !empty($payload['direccion']) ? trim((string)$payload['direccion']) : null;
        $fechaIngreso = !empty($payload['fecha_ingreso']) ? trim((string)$payload['fecha_ingreso']) : null;
        $observaciones = !empty($payload['observaciones']) ? trim((string)$payload['observaciones']) : null;
        $activo = isset($payload['activo']) ? (bool)$payload['activo'] : true;

        $empleado = new Empleado(
            id: 0,
            empresaId: $eid,
            nombre: $nombre,
            puesto: $puesto,
            sueldoReferencia: $sueldo,
            telefono: $telefono,
            direccion: $direccion,
            fechaIngreso: $fechaIngreso,
            observaciones: $observaciones,
            activo: $activo
        );

        return $this->repo->guardar($empleado);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function actualizarEmpleado(int $id, array $payload): bool
    {
        $existente = $this->repo->obtenerPorId($id);
        if (!$existente) {
            throw new InvalidArgumentException("Empleado con ID {$id} no encontrado.");
        }

        $nombre = trim((string)($payload['nombre'] ?? $existente->nombre));
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del empleado es obligatorio.');
        }

        $puesto = trim((string)($payload['puesto'] ?? $existente->puesto));
        if ($puesto === '') {
            throw new InvalidArgumentException('El puesto del empleado es obligatorio.');
        }

        $sueldo = isset($payload['sueldo_referencia'])
            ? max(0.0, (float)$payload['sueldo_referencia'])
            : $existente->sueldoReferencia;

        $telefono = array_key_exists('telefono', $payload)
            ? (!empty($payload['telefono']) ? trim((string)$payload['telefono']) : null)
            : $existente->telefono;

        $direccion = array_key_exists('direccion', $payload)
            ? (!empty($payload['direccion']) ? trim((string)$payload['direccion']) : null)
            : $existente->direccion;

        $fechaIngreso = array_key_exists('fecha_ingreso', $payload)
            ? (!empty($payload['fecha_ingreso']) ? trim((string)$payload['fecha_ingreso']) : null)
            : $existente->fechaIngreso;

        $observaciones = array_key_exists('observaciones', $payload)
            ? (!empty($payload['observaciones']) ? trim((string)$payload['observaciones']) : null)
            : $existente->observaciones;

        $activo = array_key_exists('activo', $payload)
            ? (bool)$payload['activo']
            : $existente->activo;

        $actualizado = new Empleado(
            id: $id,
            empresaId: $existente->empresaId,
            nombre: $nombre,
            puesto: $puesto,
            sueldoReferencia: $sueldo,
            telefono: $telefono,
            direccion: $direccion,
            fechaIngreso: $fechaIngreso,
            observaciones: $observaciones,
            activo: $activo,
            createdAt: $existente->createdAt
        );

        return $this->repo->actualizar($actualizado);
    }

    public function cambiarEstado(int $id, bool $activo): bool
    {
        $existente = $this->repo->obtenerPorId($id);
        if (!$existente) {
            throw new InvalidArgumentException("Empleado con ID {$id} no encontrado.");
        }

        return $this->repo->cambiarEstado($id, $activo);
    }

    public function eliminarEmpleado(int $id): bool
    {
        $existente = $this->repo->obtenerPorId($id);
        if (!$existente) {
            throw new InvalidArgumentException("Empleado con ID {$id} no encontrado.");
        }

        if ($this->repo->contarMovimientosPorEmpleado($id) > 0) {
            throw new RuntimeException('No se puede eliminar físicamente un empleado que registra adelantos o tardanzas. Utilizá la opción "Desactivar" para conservar su historial y los vínculos con Caja.');
        }

        return $this->repo->eliminar($id);
    }

    /**
     * Registra un adelanto de sueldo con medio de pago estructurado.
     * Tanto para 'efectivo' como para 'transferencia', se registra de forma atómica
     * el movimiento en Empleados y el egreso correspondiente en Caja:
     * - Si es 'efectivo': valida sesión de caja abierta y efectivo físico suficiente en el cajón.
     *   El egreso en Caja impacta el efectivo físico disponible y el efectivo teórico.
     * - Si es 'transferencia': valida sesión de caja abierta pero no requiere efectivo físico en el cajón.
     *   El egreso en Caja se registra con medio_pago = transferencia, mostrándose en la Planilla
     *   de Control Diario y en el resumen de Transferencias / Otros Medios, sin alterar el efectivo
     *   teórico ni el arqueo físico.
     * En ambos casos se descuenta del saldo pendiente mensual del empleado.
     */
    public function registrarAdelanto(
        int $empleadoId,
        string $fecha,
        float $importe,
        ?string $observacion = null,
        ?string $createdBy = null,
        string $medioPago = 'efectivo',
        int|string|null $usuarioId = null,
        int|string|null $empresaId = null
    ): int {
        $existente = $this->repo->obtenerPorId($empleadoId);
        if (!$existente) {
            throw new InvalidArgumentException("Empleado con ID {$empleadoId} no encontrado.");
        }

        if ($importe <= 0) {
            throw new InvalidArgumentException('El importe del adelanto debe ser mayor a 0 y no se permiten valores negativos.');
        }

        $medioPagoLimpio = strtolower(trim($medioPago));
        if ($medioPagoLimpio !== EmpleadoMovimiento::MEDIO_EFECTIVO && $medioPagoLimpio !== EmpleadoMovimiento::MEDIO_TRANSFERENCIA) {
            throw new InvalidArgumentException('El medio de pago debe ser "efectivo" o "transferencia".');
        }

        $fechaLimpia = trim($fecha);
        if ($fechaLimpia === '') {
            $fechaLimpia = date('Y-m-d');
        }

        $importeRedondeado = round($importe, 2);
        $rawEid = ($empresaId !== null && (int)$empresaId > 0) ? (int)$empresaId : ($existente->empresaId ?: \App\Core\Auth\Auth::empresaId());
        $eid = (int)$rawEid;
        $rawUid = $usuarioId ?? \App\Core\Auth\Auth::id();
        $uid = ($rawUid !== null && is_numeric((string)$rawUid)) ? (int)$rawUid : null;
        $userNombre = !empty($createdBy) ? trim($createdBy) : (\App\Core\Auth\Auth::name() ?? \App\Core\Auth\Auth::username() ?? 'Sistema');
        $obsLimpia = !empty($observacion) ? trim($observacion) : 'Adelanto de sueldo';

        // 1. Validar caja activa y sesión abierta en Caja
        $caja = $this->cajaService->obtenerCaja(0, $eid);
        if ($caja === null) {
            throw new RuntimeException('No se encontró una caja activa configurada para registrar el egreso.');
        }

        $sesion = $this->cajaService->obtenerSesionAbierta($caja->id, $eid);
        if ($sesion === null) {
            throw new RuntimeException('No hay una caja abierta. Debe abrir Caja antes de registrar el adelanto.');
        }

        // 2. Si es Efectivo, validar disponibilidad física de billetes en el cajón
        if ($medioPagoLimpio === EmpleadoMovimiento::MEDIO_EFECTIVO) {
            $estadoControl = $this->cajaService->obtenerEstadoControlDiario($caja->id, $eid);
            $efectivoTeorico = (float)($estadoControl['efectivo_teorico'] ?? 0.0);
            if ($importeRedondeado > $efectivoTeorico) {
                throw new RuntimeException(sprintf(
                    'Efectivo insuficiente en caja. Disponible en efectivo: $ %s (solicitado: $ %s).',
                    number_format($efectivoTeorico, 2, ',', '.'),
                    number_format($importeRedondeado, 2, ',', '.')
                ));
            }
        }

        // 3. Registro atómico de EmpleadoMovimiento + CajaMovimiento
        $pdo = Connection::getPdo();
        $iniciarTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciarTx = true;
        }

        try {
            // A) Registrar movimiento en el legajo del empleado
            $movimiento = new EmpleadoMovimiento(
                id: 0,
                empleadoId: $empleadoId,
                tipo: EmpleadoMovimiento::TIPO_ADELANTO,
                fecha: $fechaLimpia,
                importe: $importeRedondeado,
                minutos: 0,
                observacion: $obsLimpia,
                createdBy: $userNombre,
                medioPago: $medioPagoLimpio,
                cajaMovimientoId: null
            );

            $movimientoId = $this->repo->registrarMovimiento($movimiento);

            // B) Buscar categoría 'Vale empleado' o afín para egreso en Caja
            $catId = null;
            $categorias = $this->cajaService->getRepository()->getCategorias($eid, CajaMovimiento::TIPO_EGRESO);
            foreach ($categorias as $cat) {
                $nombreCat = mb_strtolower($cat->nombre);
                if (str_contains($nombreCat, 'vale') || str_contains($nombreCat, 'empleado') || str_contains($nombreCat, 'adelanto') || str_contains($nombreCat, 'sueldo')) {
                    $catId = $cat->id;
                    break;
                }
            }

            $detalleCaja = "Adelanto de sueldo - {$existente->nombre}";
            if ($obsLimpia !== '' && $obsLimpia !== 'Adelanto de sueldo') {
                $detalleCaja .= " ({$obsLimpia})";
            }

            $fechaHoraMov = ($fechaLimpia === date('Y-m-d'))
                ? date('Y-m-d H:i:s')
                : ($fechaLimpia . ' ' . date('H:i:s'));

            $medioPagoCaja = ($medioPagoLimpio === EmpleadoMovimiento::MEDIO_TRANSFERENCIA)
                ? CajaMovimiento::MEDIO_TRANSFERENCIA
                : CajaMovimiento::MEDIO_EFECTIVO;

            $movCaja = new CajaMovimiento(
                id: 0,
                empresaId: $eid,
                sesionId: $sesion->id,
                fechaHora: $fechaHoraMov,
                tipo: CajaMovimiento::TIPO_EGRESO,
                importe: $importeRedondeado,
                detalle: $detalleCaja,
                medioPago: $medioPagoCaja,
                categoriaId: $catId,
                origenTipo: 'empleado_adelanto',
                origenId: (string)$movimientoId,
                lineaOrigen: 1,
                usuarioId: $uid,
                usuario: $userNombre,
                observaciones: $obsLimpia !== '' ? $obsLimpia : null,
                estado: CajaMovimiento::ESTADO_VALIDO,
                createdAt: date('Y-m-d H:i:s')
            );

            $cajaMovId = $this->cajaService->getRepository()->saveMovimiento($movCaja);

            // C) Actualizar enlace bidireccional en empleado_movimientos
            $this->repo->actualizarCajaMovimientoId($movimientoId, $cajaMovId);

            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return $movimientoId;
        } catch (Throwable $e) {
            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function registrarTardanza(int $empleadoId, string $fecha, int $minutos, ?string $observacion = null, ?string $createdBy = null): int
    {
        $existente = $this->repo->obtenerPorId($empleadoId);
        if (!$existente) {
            throw new InvalidArgumentException("Empleado con ID {$empleadoId} no encontrado.");
        }

        if ($minutos <= 0) {
            throw new InvalidArgumentException('Los minutos de tardanza deben ser un número entero mayor a 0.');
        }

        $fechaLimpia = trim($fecha);
        if ($fechaLimpia === '') {
            $fechaLimpia = date('Y-m-d');
        }

        $movimiento = new EmpleadoMovimiento(
            id: 0,
            empleadoId: $empleadoId,
            tipo: EmpleadoMovimiento::TIPO_TARDANZA,
            fecha: $fechaLimpia,
            importe: 0.00,
            minutos: $minutos,
            observacion: !empty($observacion) ? trim($observacion) : 'Llegada tarde',
            createdBy: !empty($createdBy) ? trim($createdBy) : 'Sistema'
        );

        return $this->repo->registrarMovimiento($movimiento);
    }
}
