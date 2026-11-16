<?php

declare(strict_types=1);

namespace App\Modules\Caja\Services;

use App\Core\Database\Connection;
use App\Modules\Caja\Domain\Caja;
use App\Modules\Caja\Domain\CajaCategoria;
use App\Modules\Caja\Domain\CajaMovimiento;
use App\Modules\Caja\Domain\CajaSesion;
use App\Modules\Caja\Repositories\CajaRepositoryInterface;
use App\Modules\Caja\Repositories\MySqlCajaRepository;
use PDO;
use RuntimeException;
use Throwable;

/**
 * CajaService
 *
 * Capa de servicio y reglas de negocio para el módulo Caja en MuranoV2.
 * Garantiza integridad financiera, inmutabilidad y cálculo de efectivo en servidor.
 */
class CajaService
{
    private CajaRepositoryInterface $repository;

    public function __construct(?CajaRepositoryInterface $repository = null)
    {
        $this->repository = $repository ?? new MySqlCajaRepository();
    }

    public function getRepository(): CajaRepositoryInterface
    {
        return $this->repository;
    }

    /**
     * Retorna la caja activa o la caja predeterminada de la empresa.
     */
    public function obtenerCaja(int $cajaId, int $empresaId): ?Caja
    {
        if ($cajaId > 0) {
            $caja = $this->repository->getCajaById($cajaId, $empresaId);
            if ($caja !== null) {
                return $caja;
            }
        }
        return $this->repository->getDefaultCaja($empresaId);
    }

    /**
     * Retorna la sesión abierta activa para una caja.
     */
    public function obtenerSesionAbierta(int $cajaId, int $empresaId): ?CajaSesion
    {
        return $this->repository->getSesionAbierta($cajaId, $empresaId);
    }

    /**
     * Apertura atómica de sesión de caja con bloqueo pesimista contra aperturas concurrentes.
     *
     * @return array{success: bool, sesion?: CajaSesion, error?: string}
     */
    public function abrirSesion(
        int $cajaId,
        float $saldoInicial,
        ?string $observaciones,
        ?int $usuarioId,
        string $usuario,
        int $empresaId
    ): array {
        if ($saldoInicial < 0.0) {
            return ['success' => false, 'error' => 'El saldo inicial no puede ser negativo.'];
        }

        $caja = $this->obtenerCaja($cajaId, $empresaId);
        if ($caja === null || !$caja->activo) {
            return ['success' => false, 'error' => 'La caja seleccionada no existe o se encuentra inactiva.'];
        }

        $pdo = Connection::getPdo();
        $iniciarTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciarTx = true;
        }

        try {
            // Bloqueo pesimista: asegurar que no haya otra sesión abierta en proceso
            $abiertaExistente = $this->repository->bloquearSesionAbierta($caja->id, $empresaId);
            if ($abiertaExistente !== null) {
                if ($iniciarTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return [
                    'success' => false,
                    'error'   => "Ya existe una sesión abierta (#{$abiertaExistente->id}) para {$caja->nombre}. Debe cerrarla antes de abrir una nueva.",
                ];
            }

            $ahora = date('Y-m-d H:i:s');
            $sesion = new CajaSesion(
                id: 0,
                empresaId: $empresaId,
                cajaId: $caja->id,
                estado: CajaSesion::ESTADO_ABIERTA,
                fechaApertura: $ahora,
                usuarioAperturaId: $usuarioId,
                usuarioApertura: $usuario !== '' ? $usuario : 'sistema',
                saldoInicial: round($saldoInicial, 2),
                observacionesApertura: $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
                createdAt: $ahora,
                updatedAt: $ahora
            );

            $idGenerado = $this->repository->saveSesion($sesion);
            $sesion->id = $idGenerado;

            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'sesion' => $sesion];
        } catch (Throwable $e) {
            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Error al abrir la caja: ' . $e->getMessage()];
        }
    }

    /**
     * Retorna el estado integral en vivo de la caja (sesión, movimientos, totales de efectivo y otros medios).
     *
     * @return array{
     *   caja: ?Caja,
     *   sesion: ?CajaSesion,
     *   esta_abierta: bool,
     *   saldo_inicial: float,
     *   ingresos_efectivo: float,
     *   egresos_efectivo: float,
     *   efectivo_teorico: float,
     *   otros_medios: array<string, float>,
     *   total_otros_medios: float,
     *   movimientos: array<int, CajaMovimiento>
     * }
     */
    public function obtenerEstadoControlDiario(int $cajaId, int $empresaId): array
    {
        $caja = $this->obtenerCaja($cajaId, $empresaId);
        if ($caja === null) {
            return [
                'caja'               => null,
                'sesion'             => null,
                'esta_abierta'       => false,
                'saldo_inicial'      => 0.0,
                'ingresos_efectivo'  => 0.0,
                'egresos_efectivo'   => 0.0,
                'efectivo_teorico'   => 0.0,
                'otros_medios'       => [],
                'total_otros_medios' => 0.0,
                'movimientos'        => [],
            ];
        }

        $sesion = $this->repository->getSesionAbierta($caja->id, $empresaId);
        if ($sesion === null) {
            return [
                'caja'               => $caja,
                'sesion'             => null,
                'esta_abierta'       => false,
                'saldo_inicial'      => 0.0,
                'ingresos_efectivo'  => 0.0,
                'egresos_efectivo'   => 0.0,
                'efectivo_teorico'   => 0.0,
                'otros_medios'       => [],
                'total_otros_medios' => 0.0,
                'movimientos'        => [],
            ];
        }

        $movimientos = $this->repository->getMovimientosBySesion($sesion->id, $empresaId);
        $totales = $this->repository->calcularTotalesSesion($sesion->id, $empresaId);

        $saldoInicial = $sesion->saldoInicial;
        $ingresosEfectivo = $totales['ingresos_efectivo'];
        $egresosEfectivo = $totales['egresos_efectivo'];
        $efectivoTeorico = round($saldoInicial + $ingresosEfectivo - $egresosEfectivo, 2);

        return [
            'caja'               => $caja,
            'sesion'             => $sesion,
            'esta_abierta'       => true,
            'saldo_inicial'      => $saldoInicial,
            'ingresos_efectivo'  => $ingresosEfectivo,
            'egresos_efectivo'   => $egresosEfectivo,
            'efectivo_teorico'   => $efectivoTeorico,
            'otros_medios'       => $totales['por_medio'],
            'total_otros_medios' => $totales['total_otros_medios'],
            'movimientos'        => $movimientos,
        ];
    }

    /**
     * Registra un movimiento manual (Ingreso o Egreso) en la sesión abierta activa.
     *
     * @param array<string, mixed> $payload
     * @return array{success: bool, movimiento?: CajaMovimiento, error?: string}
     */
    public function registrarMovimientoManual(
        array $payload,
        ?int $usuarioId,
        string $usuario,
        int $empresaId
    ): array {
        $tipo = strtoupper(trim((string)($payload['tipo'] ?? '')));
        if ($tipo !== CajaMovimiento::TIPO_INGRESO && $tipo !== CajaMovimiento::TIPO_EGRESO) {
            return ['success' => false, 'error' => 'Tipo de movimiento no válido (debe ser INGRESO o EGRESO).'];
        }

        $importe = round((float)($payload['importe'] ?? 0.0), 2);
        if ($importe <= 0.0) {
            return ['success' => false, 'error' => 'El importe del movimiento debe ser estrictamente mayor a 0.'];
        }

        $detalle = trim((string)($payload['detalle'] ?? ''));
        if (mb_strlen($detalle) < 3) {
            return ['success' => false, 'error' => 'El detalle del movimiento es obligatorio y debe tener al menos 3 caracteres.'];
        }

        $medioPago = strtolower(trim((string)($payload['medio_pago'] ?? 'efectivo')));
        if (!array_key_exists($medioPago, CajaMovimiento::MEDIOS_PAGO)) {
            return ['success' => false, 'error' => 'El medio de pago seleccionado no es válido.'];
        }

        $categoriaId = !empty($payload['categoria_id']) ? (int)$payload['categoria_id'] : null;
        if ($categoriaId !== null) {
            $cat = $this->repository->getCategoriaById($categoriaId, $empresaId);
            if ($cat === null) {
                return ['success' => false, 'error' => 'La categoría seleccionada no existe.'];
            }
        }

        $cajaId = !empty($payload['caja_id']) ? (int)$payload['caja_id'] : 0;
        $caja = $this->obtenerCaja($cajaId, $empresaId);
        if ($caja === null) {
            return ['success' => false, 'error' => 'Caja no encontrada.'];
        }

        $sesion = $this->repository->getSesionAbierta($caja->id, $empresaId);
        if ($sesion === null) {
            return ['success' => false, 'error' => 'No hay una caja abierta. Debe abrir Caja antes de registrar movimientos.'];
        }

        $observaciones = !empty($payload['observaciones']) ? trim((string)$payload['observaciones']) : null;
        $ahora = !empty($payload['fecha_hora']) ? (string)$payload['fecha_hora'] : date('Y-m-d H:i:s');

        $movimiento = new CajaMovimiento(
            id: 0,
            empresaId: $empresaId,
            sesionId: $sesion->id,
            fechaHora: $ahora,
            tipo: $tipo,
            importe: $importe,
            detalle: $detalle,
            medioPago: $medioPago,
            categoriaId: $categoriaId,
            origenTipo: 'manual',
            origenId: null,
            lineaOrigen: 1,
            usuarioId: $usuarioId,
            usuario: $usuario !== '' ? $usuario : 'sistema',
            observaciones: $observaciones,
            estado: CajaMovimiento::ESTADO_VALIDO,
            createdAt: date('Y-m-d H:i:s')
        );

        try {
            $id = $this->repository->saveMovimiento($movimiento);
            $movimiento->id = $id;
            return ['success' => true, 'movimiento' => $movimiento];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Error al guardar el movimiento: ' . $e->getMessage()];
        }
    }

    /**
     * Genera un reverso / contra-asiento compensatorio de un movimiento.
     * Nunca borra el registro original. Si la sesión original está cerrada,
     * el reverso se asienta en la sesión actualmente abierta.
     *
     * @return array{success: bool, movimiento_reverso?: CajaMovimiento, error?: string}
     */
    public function reversarMovimiento(
        int $movimientoId,
        string $motivo,
        ?int $usuarioId,
        string $usuario,
        int $empresaId
    ): array {
        $cleanMotivo = trim($motivo);
        if (mb_strlen($cleanMotivo) < 3) {
            return ['success' => false, 'error' => 'Debe ingresar un motivo válido para el reverso (mínimo 3 caracteres).'];
        }

        $movOriginal = $this->repository->getMovimientoById($movimientoId, $empresaId);
        if ($movOriginal === null) {
            return ['success' => false, 'error' => 'El movimiento a reversar no existe.'];
        }

        if ($movOriginal->esReversado()) {
            return ['success' => false, 'error' => 'Este movimiento ya se encuentra reversado previamente.'];
        }

        if ($movOriginal->origenTipo === 'empleado_adelanto') {
            return [
                'success' => false,
                'error'   => 'Los movimientos originados por adelantos de sueldo no pueden reversarse de forma independiente desde Caja para mantener la consistencia con el legajo del empleado.',
            ];
        }

        // Buscar caja y sesión abierta activa
        $sesionOrig = $this->repository->getSesionById($movOriginal->sesionId, $empresaId);
        $cajaId = $sesionOrig ? $sesionOrig->cajaId : 1;
        $sesionActual = $this->repository->getSesionAbierta($cajaId, $empresaId);
        if ($sesionActual === null) {
            $cajaDef = $this->obtenerCaja(0, $empresaId);
            $sesionActual = $cajaDef ? $this->repository->getSesionAbierta($cajaDef->id, $empresaId) : null;
        }

        if ($sesionActual === null) {
            return [
                'success' => false,
                'error'   => 'Para reversar un movimiento debe existir una sesión de caja abierta actualmente.',
            ];
        }

        $pdo = Connection::getPdo();
        $iniciarTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciarTx = true;
        }

        try {
            // 1. Marcar original como reversado
            $this->repository->updateMovimientoEstado($movOriginal->id, CajaMovimiento::ESTADO_REVERSADO, $empresaId);

            // 2. Determinar tipo inverso
            $tipoInverso = ($movOriginal->tipo === CajaMovimiento::TIPO_INGRESO)
                ? CajaMovimiento::TIPO_EGRESO
                : CajaMovimiento::TIPO_INGRESO;

            // 3. Buscar categoría "Reverso / Anulación" si existe
            $catReversoId = null;
            $categorias = $this->repository->getCategorias($empresaId, $tipoInverso);
            foreach ($categorias as $cat) {
                if (str_contains(mb_strtolower($cat->nombre), 'reverso') || str_contains(mb_strtolower($cat->nombre), 'anulaci')) {
                    $catReversoId = $cat->id;
                    break;
                }
            }

            $detalleReverso = sprintf("Reverso movimiento #%d\nReversión de: %s (Motivo: %s)",
                $movOriginal->id,
                $movOriginal->getDetalleTitulo(),
                $cleanMotivo
            );
            if (mb_strlen($detalleReverso) > 255) {
                $detalleReverso = mb_substr($detalleReverso, 0, 252) . '...';
            }

            $movReverso = new CajaMovimiento(
                id: 0,
                empresaId: $empresaId,
                sesionId: $sesionActual->id,
                fechaHora: date('Y-m-d H:i:s'),
                tipo: $tipoInverso,
                importe: $movOriginal->importe,
                detalle: $detalleReverso,
                medioPago: $movOriginal->medioPago,
                categoriaId: $catReversoId,
                origenTipo: 'reverso',
                origenId: (string)$movOriginal->id,
                lineaOrigen: 1,
                usuarioId: $usuarioId,
                usuario: $usuario !== '' ? $usuario : 'sistema',
                observaciones: "Motivo: {$cleanMotivo}. Reverso del movimiento original #{$movOriginal->id} ('{$movOriginal->detalle}').",
                movimientoReversadoId: $movOriginal->id,
                estado: CajaMovimiento::ESTADO_VALIDO,
                createdAt: date('Y-m-d H:i:s')
            );

            $idGenerado = $this->repository->saveMovimiento($movReverso);
            $movReverso->id = $idGenerado;

            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'movimiento_reverso' => $movReverso];
        } catch (Throwable $e) {
            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Error al procesar el reverso: ' . $e->getMessage()];
        }
    }

    /**
     * Realiza el arqueo y cierre inmutable de la sesión diaria.
     *
     * @return array{success: bool, sesion?: CajaSesion, error?: string}
     */
    public function cerrarSesion(
        int $sesionId,
        float $efectivoContado,
        ?string $observaciones,
        ?int $usuarioId,
        string $usuario,
        int $empresaId
    ): array {
        if ($efectivoContado < 0.0) {
            return ['success' => false, 'error' => 'El efectivo contado físico no puede ser negativo.'];
        }

        $sesion = $this->repository->getSesionById($sesionId, $empresaId);
        if ($sesion === null) {
            return ['success' => false, 'error' => 'Sesión de caja no encontrada.'];
        }

        if (!$sesion->estaAbierta()) {
            return ['success' => false, 'error' => 'Esta sesión de caja ya fue cerrada previamente y es inmutable.'];
        }

        $pdo = Connection::getPdo();
        $iniciarTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciarTx = true;
        }

        try {
            // Recálculo seguro en el servidor
            $totales = $this->repository->calcularTotalesSesion($sesion->id, $empresaId);
            $ingresosEfectivo = $totales['ingresos_efectivo'];
            $egresosEfectivo = $totales['egresos_efectivo'];
            $efectivoTeorico = round($sesion->saldoInicial + $ingresosEfectivo - $egresosEfectivo, 2);
            $diferencia = round($efectivoContado - $efectivoTeorico, 2);

            $sesion->estado = CajaSesion::ESTADO_CERRADA;
            $sesion->fechaCierre = date('Y-m-d H:i:s');
            $sesion->usuarioCierreId = $usuarioId;
            $sesion->usuarioCierre = $usuario !== '' ? $usuario : 'sistema';
            $sesion->efectivoTeorico = $efectivoTeorico;
            $sesion->efectivoContado = round($efectivoContado, 2);
            $sesion->diferencia = $diferencia;
            $sesion->totalIngresosEfectivo = $ingresosEfectivo;
            $sesion->totalEgresosEfectivo = $egresosEfectivo;
            $sesion->totalOtrosMedios = $totales['total_otros_medios'];
            $sesion->observacionesCierre = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;

            $this->repository->saveSesion($sesion);

            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'sesion' => $sesion];
        } catch (Throwable $e) {
            if ($iniciarTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Error al cerrar la sesión de caja: ' . $e->getMessage()];
        }
    }

    /**
     * Retorna el detalle completo de auditoría para un cierre histórico.
     *
     * @return array{
     *   sesion: ?CajaSesion,
     *   caja: ?Caja,
     *   movimientos: array<int, CajaMovimiento>,
     *   totales: array
     * }|null
     */
    public function obtenerDetalleCierre(int $sesionId, int $empresaId): ?array
    {
        $sesion = $this->repository->getSesionById($sesionId, $empresaId);
        if ($sesion === null) {
            return null;
        }

        $caja = $this->repository->getCajaById($sesion->cajaId, $empresaId);
        $movimientos = $this->repository->getMovimientosBySesion($sesion->id, $empresaId);
        $totales = $this->repository->calcularTotalesSesion($sesion->id, $empresaId);

        return [
            'sesion'      => $sesion,
            'caja'        => $caja,
            'movimientos' => $movimientos,
            'totales'     => $totales,
        ];
    }

    /**
     * Retorna el listado paginado de movimientos con filtros.
     *
     * @param array<string, mixed> $filtros
     * @return array{total: int, movimientos: array<int, CajaMovimiento>}
     */
    public function listarMovimientos(array $filtros, int $empresaId, int $limit = 50, int $offset = 0): array
    {
        $total = $this->repository->contarMovimientos($filtros, $empresaId);
        $movimientos = $this->repository->buscarMovimientos($filtros, $empresaId, $limit, $offset);
        return ['total' => $total, 'movimientos' => $movimientos];
    }

    /**
     * Retorna el listado paginado de sesiones de cierre con filtros.
     *
     * @param array<string, mixed> $filtros
     * @return array{total: int, cierres: array<int, CajaSesion>}
     */
    public function listarCierres(array $filtros, int $empresaId, int $limit = 50, int $offset = 0): array
    {
        $total = $this->repository->contarCierres($filtros, $empresaId);
        $cierres = $this->repository->buscarCierres($filtros, $empresaId, $limit, $offset);
        return ['total' => $total, 'cierres' => $cierres];
    }

    /**
     * Retorna las categorías activas agrupadas o filtradas.
     *
     * @return array<int, CajaCategoria>
     */
    public function obtenerCategorias(int $empresaId, ?string $tipo = null): array
    {
        return $this->repository->getCategorias($empresaId, $tipo);
    }

    /**
     * Busca un movimiento por su origen polimórfico (idempotencia y trazabilidad).
     */
    public function obtenerMovimientoPorOrigen(string $origenTipo, string $origenId, int $lineaOrigen, int $empresaId): ?CajaMovimiento
    {
        return $this->repository->getMovimientoPorOrigen($origenTipo, $origenId, $lineaOrigen, $empresaId);
    }

    /**
     * Registra automáticamente el ingreso de una venta en la sesión de Caja Principal actualmente abierta.
     * Si no hay sesión abierta, arroja RuntimeException.
     * Si el movimiento ya existe para esa venta (idempotencia origen_tipo + origen_id + linea_origen),
     * retorna el movimiento existente sin duplicar.
     */
    public function registrarIngresoVenta(
        string $ventaId,
        int $numeroTicket,
        float $total,
        string $formaPago,
        string $usuario,
        int $empresaId,
        ?int $usuarioId = null,
        ?string $resumenItems = null,
        int $lineaOrigen = 1
    ): ?CajaMovimiento {
        if ($total <= 0.0) {
            return null;
        }
        $lineaOrigen = max(1, $lineaOrigen);

        // 1. Validar que exista Caja Principal y sesión abierta
        $caja = $this->obtenerCaja(0, $empresaId);
        if ($caja === null) {
            throw new RuntimeException('No hay una caja abierta. Debe abrir Caja antes de confirmar la venta.');
        }

        $sesion = $this->obtenerSesionAbierta($caja->id, $empresaId);
        if ($sesion === null) {
            throw new RuntimeException('No hay una caja abierta. Debe abrir Caja antes de confirmar la venta.');
        }

        // 2. Idempotencia: Verificar si ya existe movimiento para esta venta y línea
        $existente = $this->repository->getMovimientoPorOrigen('venta', $ventaId, $lineaOrigen, $empresaId);
        if ($existente !== null) {
            return $existente;
        }

        // 3. Obtener categoría 'Venta' de tipo INGRESO
        $categoriaId = null;
        $categorias = $this->repository->getCategorias($empresaId, CajaMovimiento::TIPO_INGRESO);
        foreach ($categorias as $cat) {
            if (mb_strtolower($cat->nombre) === 'venta') {
                $categoriaId = $cat->id;
                break;
            }
        }
        if ($categoriaId === null && !empty($categorias)) {
            $categoriaId = $categorias[0]->id;
        }

        // 4. Mapear medio de pago
        $medioPago = strtolower(trim($formaPago));
        if (!array_key_exists($medioPago, CajaMovimiento::MEDIOS_PAGO)) {
            $medioPago = 'otro';
        }

        $detalle = 'Venta #' . $numeroTicket;
        if (!empty($resumenItems)) {
            $detalle .= "\n" . trim($resumenItems);
        }
        if (mb_strlen($detalle) > 255) {
            $detalle = mb_substr($detalle, 0, 252) . '...';
        }

        // 5. Instanciar movimiento inmutable
        $movimiento = new CajaMovimiento(
            id: 0,
            empresaId: $empresaId,
            sesionId: $sesion->id,
            fechaHora: date('Y-m-d H:i:s'),
            tipo: CajaMovimiento::TIPO_INGRESO,
            importe: round($total, 2),
            detalle: $detalle,
            medioPago: $medioPago,
            categoriaId: $categoriaId,
            origenTipo: 'venta',
            origenId: $ventaId,
            lineaOrigen: $lineaOrigen,
            usuarioId: $usuarioId,
            usuario: $usuario !== '' ? $usuario : 'sistema',
            observaciones: "Venta confirmada {$detalle}",
            movimientoReversadoId: null,
            estado: CajaMovimiento::ESTADO_VALIDO,
            createdAt: date('Y-m-d H:i:s')
        );

        $id = $this->repository->saveMovimiento($movimiento);
        $movimiento->id = $id;
        return $movimiento;
    }

    /**
     * Registra automáticamente el egreso compensatorio por anulación de venta.
     * Nunca borra el movimiento original; lo marca como reversado y genera un EGRESO.
     * Si la sesión original está cerrada, asienta el reverso en la sesión abierta actual.
     */
    public function registrarEgresoAnulacionVenta(
        string $ventaId,
        int $numeroTicket,
        float $total,
        string $usuario,
        int $empresaId,
        ?int $usuarioId = null,
        string $motivo = '',
        int $lineaOrigen = 1
    ): ?CajaMovimiento {
        $lineaOrigen = max(1, $lineaOrigen);

        // 1. Buscar movimiento de venta original
        $movOriginal = $this->repository->getMovimientoPorOrigen('venta', $ventaId, $lineaOrigen, $empresaId);
        if ($movOriginal === null) {
            // Venta histórica o sin impacto registrado previamente en caja
            return null;
        }

        // 2. Idempotencia: Verificar si ya existe movimiento de anulación para esta venta y línea
        $existente = $this->repository->getMovimientoPorOrigen('venta_anulacion', $ventaId, $lineaOrigen, $empresaId);
        if ($existente !== null) {
            return $existente;
        }

        // 3. Marcar movimiento original como reversado si no lo estaba
        if (!$movOriginal->esReversado()) {
            $this->repository->updateMovimientoEstado($movOriginal->id, CajaMovimiento::ESTADO_REVERSADO, $empresaId);
        }

        // 4. Determinar sesión destino: si la original está cerrada, usar la abierta actual
        $targetSesionId = null;
        $sesionOrig = $this->repository->getSesionById($movOriginal->sesionId, $empresaId);
        if ($sesionOrig !== null && $sesionOrig->estaAbierta()) {
            $targetSesionId = $sesionOrig->id;
        } else {
            $caja = $this->obtenerCaja(0, $empresaId);
            $sesionActual = $caja ? $this->obtenerSesionAbierta($caja->id, $empresaId) : null;
            if ($sesionActual === null) {
                throw new RuntimeException('No hay una caja abierta para asentar la anulación de la venta. Debe abrir Caja antes de anular.');
            }
            $targetSesionId = $sesionActual->id;
        }

        // 5. Categoría para Reverso / Anulación
        $catReversoId = null;
        $categorias = $this->repository->getCategorias($empresaId, CajaMovimiento::TIPO_EGRESO);
        foreach ($categorias as $cat) {
            if (str_contains(mb_strtolower($cat->nombre), 'reverso') || str_contains(mb_strtolower($cat->nombre), 'anulaci')) {
                $catReversoId = $cat->id;
                break;
            }
        }

        $detalle = 'Anulación Venta #' . $numeroTicket;
        $sub = $movOriginal->getDetalleSubtitulo() ?? $movOriginal->getDetalleTitulo();
        if (!empty($sub) && $sub !== ('Venta #' . $numeroTicket)) {
            $detalle .= "\nReversión: " . $sub;
        } else {
            $detalle .= "\nReversión movimiento #" . $movOriginal->id;
        }
        if (mb_strlen($detalle) > 255) {
            $detalle = mb_substr($detalle, 0, 252) . '...';
        }

        $cleanMotivo = trim($motivo);
        $obs = "Anulación Venta #{$numeroTicket}" . ($cleanMotivo !== '' ? ". Motivo: {$cleanMotivo}" : '');

        // 6. Instanciar movimiento compensatorio de EGRESO
        $movCompensatorio = new CajaMovimiento(
            id: 0,
            empresaId: $empresaId,
            sesionId: $targetSesionId,
            fechaHora: date('Y-m-d H:i:s'),
            tipo: CajaMovimiento::TIPO_EGRESO,
            importe: round(min($total, $movOriginal->importe), 2),
            detalle: $detalle,
            medioPago: $movOriginal->medioPago,
            categoriaId: $catReversoId,
            origenTipo: 'venta_anulacion',
            origenId: $ventaId,
            lineaOrigen: $lineaOrigen,
            usuarioId: $usuarioId,
            usuario: $usuario !== '' ? $usuario : 'sistema',
            observaciones: $obs,
            movimientoReversadoId: $movOriginal->id,
            estado: CajaMovimiento::ESTADO_VALIDO,
            createdAt: date('Y-m-d H:i:s')
        );

        $id = $this->repository->saveMovimiento($movCompensatorio);
        $movCompensatorio->id = $id;
        return $movCompensatorio;
    }

    /**
     * Registra en Caja un cobro o seña asociada a un presupuesto confirmado.
     * Exige sesión de Caja abierta e impide duplicados por origen_tipo + origen_id + linea_origen.
     */
    public function registrarIngresoPresupuestoCobro(
        int $cobroId,
        string $presupuestoNumero,
        string $concepto,
        float $importe,
        string $medioPago,
        string $usuario,
        int $empresaId,
        ?int $usuarioId = null,
        ?string $clienteNombre = null,
        ?string $referencia = null
    ): ?CajaMovimiento {
        $importeRedondeado = round($importe, 2);
        if ($importeRedondeado <= 0.0 || $cobroId <= 0) {
            return null;
        }

        // 1. Validar Caja Principal y sesión abierta
        $caja = $this->obtenerCaja(0, $empresaId);
        if ($caja === null) {
            throw new RuntimeException('No hay una caja abierta. Debe abrir Caja antes de registrar cobros de presupuestos.');
        }

        $sesion = $this->obtenerSesionAbierta($caja->id, $empresaId);
        if ($sesion === null) {
            throw new RuntimeException('No hay una caja abierta. Debe abrir Caja antes de registrar cobros de presupuestos.');
        }

        // 2. Idempotencia por origen
        $existente = $this->repository->getMovimientoPorOrigen('presupuesto_cobro', (string)$cobroId, 1, $empresaId);
        if ($existente !== null) {
            return $existente;
        }

        // 3. Categoría 'Cobro cliente' o 'Venta' de tipo INGRESO
        $categoriaId = null;
        $categorias = $this->repository->getCategorias($empresaId, CajaMovimiento::TIPO_INGRESO);
        foreach ($categorias as $cat) {
            $nom = mb_strtolower($cat->nombre);
            if (str_contains($nom, 'cobro') || str_contains($nom, 'anticipo') || str_contains($nom, 'seña')) {
                $categoriaId = $cat->id;
                break;
            }
        }
        if ($categoriaId === null) {
            foreach ($categorias as $cat) {
                if (mb_strtolower($cat->nombre) === 'venta') {
                    $categoriaId = $cat->id;
                    break;
                }
            }
        }
        if ($categoriaId === null && !empty($categorias)) {
            $categoriaId = $categorias[0]->id;
        }

        // 4. Normalizar medio de pago respetando efectivo físico vs medios digitales/tarjetas
        $medioRaw = strtolower(trim($medioPago));
        if ($medioRaw === 'tarjeta') {
            $medioRaw = 'debito';
        }
        if (!array_key_exists($medioRaw, CajaMovimiento::MEDIOS_PAGO)) {
            $medioRaw = 'otro';
        }

        $etiquetaConcepto = ucfirst(trim($concepto) !== '' ? trim($concepto) : 'Cobro');
        $detalle = "{$etiquetaConcepto} Presupuesto #{$presupuestoNumero}";
        if (!empty($clienteNombre)) {
            $detalle .= "\n" . trim($clienteNombre);
        }
        if (mb_strlen($detalle) > 255) {
            $detalle = mb_substr($detalle, 0, 252) . '...';
        }

        $obs = "Cobro Presupuesto #{$presupuestoNumero} ({$etiquetaConcepto})";
        if (!empty($referencia)) {
            $obs .= ' · Ref: ' . trim($referencia);
        }

        $movimiento = new CajaMovimiento(
            id: 0,
            empresaId: $empresaId,
            sesionId: $sesion->id,
            fechaHora: date('Y-m-d H:i:s'),
            tipo: CajaMovimiento::TIPO_INGRESO,
            importe: $importeRedondeado,
            detalle: $detalle,
            medioPago: $medioRaw,
            categoriaId: $categoriaId,
            origenTipo: 'presupuesto_cobro',
            origenId: (string)$cobroId,
            lineaOrigen: 1,
            usuarioId: $usuarioId,
            usuario: $usuario !== '' ? $usuario : 'sistema',
            observaciones: $obs,
            movimientoReversadoId: null,
            estado: CajaMovimiento::ESTADO_VALIDO,
            createdAt: date('Y-m-d H:i:s')
        );

        $id = $this->repository->saveMovimiento($movimiento);
        $movimiento->id = $id;
        return $movimiento;
    }

    /**
     * Genera el EGRESO compensatorio en Caja al reversar un cobro de presupuesto previamente ingresado.
     * Si el cobro es histórico sin impacto en Caja, retorna null sin generar devolución ficticia.
     */
    public function registrarEgresoReversoPresupuestoCobro(
        int $cobroId,
        string $presupuestoNumero,
        float $importe,
        string $usuario,
        int $empresaId,
        ?int $usuarioId = null,
        string $motivo = ''
    ): ?CajaMovimiento {
        if ($cobroId <= 0) {
            return null;
        }

        // 1. Buscar movimiento original en Caja
        $movOriginal = $this->repository->getMovimientoPorOrigen('presupuesto_cobro', (string)$cobroId, 1, $empresaId);
        if ($movOriginal === null) {
            return null;
        }

        // 2. Idempotencia: no generar doble devolución
        $existente = $this->repository->getMovimientoPorOrigen('presupuesto_cobro_reverso', (string)$cobroId, 1, $empresaId);
        if ($existente !== null) {
            return $existente;
        }

        // 3. Sesión destino abierta obligatoria para asentar egreso físico/digital
        $targetSesionId = null;
        $sesionOrig = $this->repository->getSesionById($movOriginal->sesionId, $empresaId);
        if ($sesionOrig !== null && $sesionOrig->estaAbierta()) {
            $targetSesionId = $sesionOrig->id;
        } else {
            $caja = $this->obtenerCaja(0, $empresaId);
            $sesionActual = $caja ? $this->obtenerSesionAbierta($caja->id, $empresaId) : null;
            if ($sesionActual === null) {
                throw new RuntimeException('No hay una caja abierta para asentar el reverso del cobro del presupuesto.');
            }
            $targetSesionId = $sesionActual->id;
        }

        // 4. Marcar original como reversado
        if (!$movOriginal->esReversado()) {
            $this->repository->updateMovimientoEstado($movOriginal->id, CajaMovimiento::ESTADO_REVERSADO, $empresaId);
        }

        // 5. Categoría de Egreso por Reverso / Devolución
        $catReversoId = null;
        $categorias = $this->repository->getCategorias($empresaId, CajaMovimiento::TIPO_EGRESO);
        foreach ($categorias as $cat) {
            $nom = mb_strtolower($cat->nombre);
            if (str_contains($nom, 'reverso') || str_contains($nom, 'anulaci') || str_contains($nom, 'devoluci')) {
                $catReversoId = $cat->id;
                break;
            }
        }

        $cleanMotivo = trim($motivo);
        $detalle = "Reverso cobro Presupuesto #{$presupuestoNumero}";
        if ($cleanMotivo !== '') {
            $detalle .= "\n" . $cleanMotivo;
        }
        if (mb_strlen($detalle) > 255) {
            $detalle = mb_substr($detalle, 0, 252) . '...';
        }

        $montoDevolucion = round(min($importe, $movOriginal->importe), 2);
        $movCompensatorio = new CajaMovimiento(
            id: 0,
            empresaId: $empresaId,
            sesionId: $targetSesionId,
            fechaHora: date('Y-m-d H:i:s'),
            tipo: CajaMovimiento::TIPO_EGRESO,
            importe: $montoDevolucion,
            detalle: $detalle,
            medioPago: $movOriginal->medioPago,
            categoriaId: $catReversoId,
            origenTipo: 'presupuesto_cobro_reverso',
            origenId: (string)$cobroId,
            lineaOrigen: 1,
            usuarioId: $usuarioId,
            usuario: $usuario !== '' ? $usuario : 'sistema',
            observaciones: "Reverso cobro #{$cobroId} Presupuesto #{$presupuestoNumero}" . ($cleanMotivo !== '' ? ". Motivo: {$cleanMotivo}" : ''),
            movimientoReversadoId: $movOriginal->id,
            estado: CajaMovimiento::ESTADO_VALIDO,
            createdAt: date('Y-m-d H:i:s')
        );

        $id = $this->repository->saveMovimiento($movCompensatorio);
        $movCompensatorio->id = $id;
        return $movCompensatorio;
    }
}
