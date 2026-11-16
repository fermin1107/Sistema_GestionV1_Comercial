<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Services;

use App\Core\Auth\Auth;
use App\Core\Database\Connection;
use App\Modules\Caja\Services\CajaService;
use App\Modules\Presupuestos\Domain\Cobro;
use App\Modules\Presupuestos\Domain\GestionOperativa;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use PDO;
use RuntimeException;
use Throwable;

/**
 * PresupuestoCobroService
 *
 * Orquesta el registro, reverso e integridad transaccional de cobros/señas de Presupuestos
 * vinculados con CajaService sin duplicaciones ni pérdidas de historial.
 */
class PresupuestoCobroService
{
    public const CONCEPTOS_VALIDOS = ['anticipo', 'refuerzo', 'saldo', 'otro'];
    public const MEDIOS_PAGO_VALIDOS = ['efectivo', 'transferencia', 'tarjeta', 'mercadopago', 'debito', 'credito', 'cheque', 'otro'];

    private PresupuestoRepositoryInterface $repo;
    private CajaService $cajaService;
    private PDO $pdo;

    public function __construct(
        ?PresupuestoRepositoryInterface $repo = null,
        ?CajaService $cajaService = null,
        ?PDO $pdo = null
    ) {
        $this->repo = $repo ?? new MySqlPresupuestoRepository();
        $this->cajaService = $cajaService ?? new CajaService();
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($this->repo instanceof MySqlPresupuestoRepository) {
            $this->pdo = $this->repo->getPdo();
        } else {
            $this->pdo = Connection::getPdo();
        }
    }

    /**
     * Registra una seña o pago parcial/saldo de un presupuesto confirmado y su ingreso en Caja
     * dentro de una única transacción PDO indivisible.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function registrarCobro(
        string|int $presupuestoIdOrNumero,
        array $payload,
        ?int $empresaId = null,
        ?int $usuarioId = null,
        ?string $usuario = null
    ): array {
        $concepto = strtolower(trim((string)($payload['concepto'] ?? 'anticipo')));
        if (!in_array($concepto, self::CONCEPTOS_VALIDOS, true)) {
            return ['success' => false, 'code' => 422, 'error' => 'Concepto de cobro inválido.'];
        }

        $medioPago = strtolower(trim((string)($payload['medio_pago'] ?? 'transferencia')));
        if (!in_array($medioPago, self::MEDIOS_PAGO_VALIDOS, true)) {
            return ['success' => false, 'code' => 422, 'error' => 'Medio de pago inválido para cobros de presupuestos.'];
        }

        $importeCents = (int)round((float)($payload['importe'] ?? 0.0) * 100);
        if ($importeCents <= 0) {
            return ['success' => false, 'code' => 422, 'error' => 'El importe del cobro debe ser estrictamente mayor a cero.'];
        }
        $importeFloat = round($importeCents / 100, 2);

        $fecha = !empty($payload['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$payload['fecha'])
            ? (string)$payload['fecha']
            : date('Y-m-d');
        $referencia = isset($payload['referencia']) && trim((string)$payload['referencia']) !== ''
            ? trim((string)$payload['referencia'])
            : null;
        $observacion = isset($payload['observacion']) && trim((string)$payload['observacion']) !== ''
            ? trim((string)$payload['observacion'])
            : null;
        $idempotencyKey = isset($payload['idempotency_key']) && trim((string)$payload['idempotency_key']) !== ''
            ? substr(trim((string)$payload['idempotency_key']), 0, 64)
            : null;

        $usuarioEfectivo = $usuario ?? (Auth::username() ?? (Auth::name() ?? 'sistema'));
        $usuarioIdEfectivo = $usuarioId ?? (Auth::id() !== null && is_numeric(Auth::id()) ? (int)Auth::id() : null);

        $iniciarTx = !$this->pdo->inTransaction();
        if ($iniciarTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $pRow = $this->lockPresupuestoRow((string)$presupuestoIdOrNumero);
            if ($pRow === null) {
                throw new RuntimeException('Presupuesto no encontrado.', 404);
            }

            $presupuestoDbId = (int)$pRow['id'];
            $presupuestoNumero = (string)$pRow['numero'];
            $empresaPresupuesto = (int)$pRow['empresa_id'];

            if ($empresaId !== null && $empresaId > 0 && $empresaPresupuesto !== $empresaId) {
                throw new RuntimeException('El presupuesto no pertenece a la empresa activa.', 403);
            }
            $empresaEfectiva = $empresaId !== null && $empresaId > 0 ? $empresaId : $empresaPresupuesto;

            if ((string)$pRow['estado'] !== 'confirmado') {
                throw new RuntimeException('Solo se pueden registrar cobros sobre presupuestos en estado CONFIRMADO.', 403);
            }

            // Verificar idempotencia previa dentro de la transacción bloqueada
            if ($idempotencyKey !== null) {
                $dupRow = $this->findCobroByIdempotencyKey($presupuestoDbId, $idempotencyKey);
                if ($dupRow !== null) {
                    $resumen = $this->construirResumenCobranza($presupuestoDbId, (float)$pRow['total_calculado']);
                    if ($iniciarTx && $this->pdo->inTransaction()) {
                        $this->pdo->commit();
                    }
                    return array_merge([
                        'success'   => true,
                        'duplicado' => true,
                        'cobro'     => $this->hydrateCobroRow($dupRow)->toArray(),
                    ], $resumen);
                }
            }

            // Calcular saldo exacto en centavos sobre cobros válidos
            $totalCents = max(0, (int)round((float)$pRow['total_calculado'] * 100));
            $cobradoValidoCents = $this->sumCobrosValidosCents($presupuestoDbId);
            $saldoCents = max(0, $totalCents - $cobradoValidoCents);

            if ($importeCents > $saldoCents) {
                throw new RuntimeException(sprintf(
                    'El importe ($ %s) excede el saldo pendiente ($ %s). No se permite saldo negativo ni sobrepago accidental.',
                    number_format($importeCents / 100, 2, ',', '.'),
                    number_format($saldoCents / 100, 2, ',', '.')
                ), 400);
            }

            // Insertar registro de cobro en presupuesto_cobros
            $legacyId = 'cob_' . bin2hex(random_bytes(6));
            $cobroId = $this->insertCobroRow([
                'legacy_source'   => 'json',
                'legacy_id'       => $legacyId,
                'presupuesto_id'  => $presupuestoDbId,
                'concepto'        => $concepto,
                'importe'         => $importeFloat,
                'fecha'           => $fecha,
                'medio_pago'      => $medioPago,
                'referencia'      => $referencia,
                'observacion'     => $observacion,
                'estado'          => Cobro::ESTADO_VALIDO,
                'usuario_id'      => $usuarioIdEfectivo,
                'usuario'         => $usuarioEfectivo,
                'idempotency_key' => $idempotencyKey,
            ]);

            $clienteSnapshot = json_decode((string)($pRow['cliente_snapshot_json'] ?? '[]'), true);
            $clienteNombre = trim((string)($pRow['cliente_nombre'] ?? ($clienteSnapshot['nombre'] ?? ($clienteSnapshot['razon_social'] ?? ''))));

            // Registrar ingreso financiero real en Caja
            $movCaja = $this->cajaService->registrarIngresoPresupuestoCobro(
                cobroId: $cobroId,
                presupuestoNumero: $presupuestoNumero,
                concepto: $concepto,
                importe: $importeFloat,
                medioPago: $medioPago,
                usuario: $usuarioEfectivo,
                empresaId: $empresaEfectiva,
                usuarioId: $usuarioIdEfectivo,
                clienteNombre: $clienteNombre !== '' ? $clienteNombre : null,
                referencia: $referencia
            );

            if ($movCaja === null || $movCaja->id <= 0) {
                throw new RuntimeException('No se pudo registrar el movimiento financiero en Caja.', 500);
            }

            // Vincular caja_movimiento_id en presupuesto_cobros
            if ($this->supportsCobrosExtendidos()) {
                $stmtLink = $this->pdo->prepare("UPDATE `presupuesto_cobros` SET `caja_movimiento_id` = :cmid WHERE `id` = :cid");
                $stmtLink->execute(['cmid' => $movCaja->id, 'cid' => $cobroId]);
            }

            $resumen = $this->construirResumenCobranza($presupuestoDbId, (float)$pRow['total_calculado']);
            $cobroCreado = $this->findCobroById($cobroId);

            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return array_merge([
                'success' => true,
                'cobro'   => $cobroCreado ? $cobroCreado->toArray() : [],
            ], $resumen);
        } catch (Throwable $e) {
            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            // Idempotencia ante colisión de concurrencia por uq_pc_idempotency
            if ($idempotencyKey !== null && (str_contains($e->getMessage(), 'uq_pc_idempotency') || str_contains($e->getMessage(), '1062'))) {
                $pRowReload = $this->findPresupuestoRow((string)$presupuestoIdOrNumero);
                if ($pRowReload !== null) {
                    $dupRow = $this->findCobroByIdempotencyKey((int)$pRowReload['id'], $idempotencyKey);
                    if ($dupRow !== null) {
                        $resumen = $this->construirResumenCobranza((int)$pRowReload['id'], (float)$pRowReload['total_calculado']);
                        return array_merge([
                            'success'   => true,
                            'duplicado' => true,
                            'cobro'     => $this->hydrateCobroRow($dupRow)->toArray(),
                        ], $resumen);
                    }
                }
            }

            $code = (int)$e->getCode();
            if ($code < 400 || $code > 599) {
                $code = 400;
            }
            return [
                'success' => false,
                'code'    => $code,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Reversa un cobro individual conservando intacto su historial y asentando el egreso
     * compensatorio en Caja solamente si existió ingreso previo en Caja.
     *
     * @return array<string, mixed>
     */
    public function reversarCobro(
        string|int $presupuestoIdOrNumero,
        string|int $idCobro,
        string $motivo = 'Reverso solicitado por operador',
        ?int $empresaId = null,
        ?int $usuarioId = null,
        ?string $usuario = null
    ): array {
        $cleanMotivo = trim($motivo);
        if ($cleanMotivo === '') {
            $cleanMotivo = 'Reverso solicitado por operador';
        }
        $usuarioEfectivo = $usuario ?? (Auth::username() ?? (Auth::name() ?? 'sistema'));
        $usuarioIdEfectivo = $usuarioId ?? (Auth::id() !== null && is_numeric(Auth::id()) ? (int)Auth::id() : null);

        $iniciarTx = !$this->pdo->inTransaction();
        if ($iniciarTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $pRow = $this->lockPresupuestoRow((string)$presupuestoIdOrNumero);
            if ($pRow === null) {
                throw new RuntimeException('Presupuesto no encontrado.', 404);
            }

            $presupuestoDbId = (int)$pRow['id'];
            $presupuestoNumero = (string)$pRow['numero'];
            $empresaPresupuesto = (int)$pRow['empresa_id'];

            if ($empresaId !== null && $empresaId > 0 && $empresaPresupuesto !== $empresaId) {
                throw new RuntimeException('El presupuesto no pertenece a la empresa activa.', 403);
            }
            $empresaEfectiva = $empresaId !== null && $empresaId > 0 ? $empresaId : $empresaPresupuesto;

            $cobroRow = $this->lockCobroRow($presupuestoDbId, (string)$idCobro);
            if ($cobroRow === null) {
                throw new RuntimeException('Cobro no encontrado.', 404);
            }

            $cobroDbId = (int)$cobroRow['id'];
            $estadoActual = (string)($cobroRow['estado'] ?? Cobro::ESTADO_VALIDO);
            if ($estadoActual === Cobro::ESTADO_REVERSADO) {
                $resumen = $this->construirResumenCobranza($presupuestoDbId, (float)$pRow['total_calculado']);
                if ($iniciarTx && $this->pdo->inTransaction()) {
                    $this->pdo->commit();
                }
                return array_merge([
                    'success'   => true,
                    'duplicado' => true,
                    'cobro'     => $this->hydrateCobroRow($cobroRow)->toArray(),
                ], $resumen);
            }

            // Verificar que la seña no esté ya aplicada a una venta activa
            if ($this->cobroVinculadoAVentaActiva($cobroDbId)) {
                throw new RuntimeException('No se puede reversar este cobro porque ya fue aplicado a una venta confirmada.', 409);
            }

            $reversoId = null;
            if (!empty($cobroRow['caja_movimiento_id'])) {
                $movRev = $this->cajaService->registrarEgresoReversoPresupuestoCobro(
                    cobroId: $cobroDbId,
                    presupuestoNumero: $presupuestoNumero,
                    importe: (float)$cobroRow['importe'],
                    usuario: $usuarioEfectivo,
                    empresaId: $empresaEfectiva,
                    usuarioId: $usuarioIdEfectivo,
                    motivo: $cleanMotivo
                );
                $reversoId = $movRev?->id;
            }

            if ($this->supportsCobrosExtendidos()) {
                $stmtUpd = $this->pdo->prepare(
                    "UPDATE `presupuesto_cobros`
                     SET `estado` = :estado,
                         `caja_movimiento_reverso_id` = COALESCE(:rev_id, `caja_movimiento_reverso_id`),
                         `anulado_el` = NOW(),
                         `anulado_por` = :anulado_por,
                         `motivo_anulacion` = :motivo
                     WHERE `id` = :id"
                );
                $stmtUpd->execute([
                    'estado'      => Cobro::ESTADO_REVERSADO,
                    'rev_id'      => $reversoId,
                    'anulado_por' => $usuarioEfectivo,
                    'motivo'      => $cleanMotivo,
                    'id'          => $cobroDbId,
                ]);
            }

            $resumen = $this->construirResumenCobranza($presupuestoDbId, (float)$pRow['total_calculado']);
            $cobroReversado = $this->findCobroById($cobroDbId);

            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return array_merge([
                'success' => true,
                'cobro'   => $cobroReversado ? $cobroReversado->toArray() : [],
            ], $resumen);
        } catch (Throwable $e) {
            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $code = (int)$e->getCode();
            if ($code < 400 || $code > 599) {
                $code = 400;
            }
            return [
                'success' => false,
                'code'    => $code,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Anula un presupuesto confirmado y reversa sus cobros vigentes generando devolución
     * en Caja únicamente cuando existió movimiento real en Caja (sin devoluciones ficticias).
     *
     * @return array<string, mixed>
     */
    public function anularPresupuesto(
        string|int $presupuestoIdOrNumero,
        string $motivo = 'Anulación de presupuesto',
        ?int $empresaId = null,
        ?int $usuarioId = null,
        ?string $usuario = null,
        bool $reversarCobrosEnCaja = true
    ): array {
        $cleanMotivo = trim($motivo) !== '' ? trim($motivo) : 'Anulación de presupuesto';
        $usuarioEfectivo = $usuario ?? (Auth::username() ?? (Auth::name() ?? 'Usuario'));
        $usuarioIdEfectivo = $usuarioId ?? (Auth::id() !== null && is_numeric(Auth::id()) ? (int)Auth::id() : null);

        $iniciarTx = !$this->pdo->inTransaction();
        if ($iniciarTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $pRow = $this->lockPresupuestoRow((string)$presupuestoIdOrNumero);
            if ($pRow === null) {
                throw new RuntimeException('Presupuesto no encontrado.', 404);
            }

            $presupuestoDbId = (int)$pRow['id'];
            $empresaPresupuesto = (int)$pRow['empresa_id'];
            if ($empresaId !== null && $empresaId > 0 && $empresaPresupuesto !== $empresaId) {
                throw new RuntimeException('El presupuesto no pertenece a la empresa activa.', 403);
            }
            $empresaEfectiva = $empresaId !== null && $empresaId > 0 ? $empresaId : $empresaPresupuesto;

            $presupuesto = $this->repo->getById((string)$pRow['numero']) ?? $this->repo->getById((string)$presupuestoDbId);
            if ($presupuesto === null || !$presupuesto->isConfirmado() || $presupuesto->isAnulado()) {
                throw new RuntimeException('Solo se pueden anular presupuestos en estado CONFIRMADO que no se encuentren ya anulados.', 422);
            }

            if ($this->presupuestoTieneVentaActiva($presupuestoDbId)) {
                throw new RuntimeException('No se puede anular un presupuesto que ya tiene una venta activa asociada.', 409);
            }

            if ($reversarCobrosEnCaja) {
                $stmtCob = $this->pdo->prepare("SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid ORDER BY `id` ASC FOR UPDATE");
                $stmtCob->execute(['pid' => $presupuestoDbId]);
                foreach ($stmtCob->fetchAll(PDO::FETCH_ASSOC) as $cobRow) {
                    $estadoCob = (string)($cobRow['estado'] ?? Cobro::ESTADO_VALIDO);
                    if ($estadoCob !== Cobro::ESTADO_VALIDO) {
                        continue;
                    }
                    $revRes = $this->reversarCobro(
                        presupuestoIdOrNumero: $presupuestoDbId,
                        idCobro: (int)$cobRow['id'],
                        motivo: $cleanMotivo,
                        empresaId: $empresaEfectiva,
                        usuarioId: $usuarioIdEfectivo,
                        usuario: $usuarioEfectivo
                    );
                    if (empty($revRes['success'])) {
                        throw new RuntimeException((string)($revRes['error'] ?? 'No se pudo reversar un cobro al anular el presupuesto.'), (int)($revRes['code'] ?? 400));
                    }
                }
                // Rehidratar presupuesto actualizado tras reversos
                $presupuesto = $this->repo->getById((string)$pRow['numero']) ?? $presupuesto;
            }

            $presupuesto->anular($usuarioEfectivo);
            if (!$this->repo->save($presupuesto)) {
                throw new RuntimeException('Error al guardar el estado anulado en el presupuesto.', 500);
            }

            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return [
                'success'     => true,
                'presupuesto' => $presupuesto,
                'estado'      => $presupuesto->estado,
            ];
        } catch (Throwable $e) {
            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $code = (int)$e->getCode();
            if ($code < 400 || $code > 599) {
                $code = 400;
            }
            return [
                'success' => false,
                'code'    => $code,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Retorna los cobros válidos del presupuesto formateados para su vinculación posterior
     * con `venta_cobros` (Bloque 4) sin volver a ingresar dinero en Caja.
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerCobrosValidosParaVenta(int $presupuestoId): array
    {
        if ($presupuestoId <= 0) {
            return [];
        }

        $ext = $this->supportsCobrosExtendidos();
        $sql = $ext
            ? "SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid AND `estado` = 'valido' ORDER BY `fecha` ASC, `id` ASC"
            : "SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid ORDER BY `fecha` ASC, `id` ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['pid' => $presupuestoId]);

        $salida = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $rc) {
            $cajaMovId = $ext && !empty($rc['caja_movimiento_id']) ? (int)$rc['caja_movimiento_id'] : null;
            $medio = (string)$rc['medio_pago'];
            if ($medio === 'tarjeta') {
                $medio = 'debito';
            }
            $salida[] = [
                'presupuesto_cobro_id'  => (int)$rc['id'],
                'caja_movimiento_id'    => $cajaMovId,
                'tiene_caja_movimiento' => $cajaMovId !== null,
                'concepto'              => 'sena_presupuesto',
                'importe'               => round((float)$rc['importe'], 2),
                'medio_pago'            => $medio,
                'fecha'                 => (string)$rc['fecha'],
                'referencia'            => $rc['referencia'] !== null ? (string)$rc['referencia'] : null,
                'observacion'           => $rc['observacion'] !== null ? (string)$rc['observacion'] : null,
            ];
        }

        return $salida;
    }

    private function lockPresupuestoRow(string $idOrNumero): ?array
    {
        $clean = trim($idOrNumero);
        if ($clean === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `numero` = :num LIMIT 1 FOR UPDATE");
        $stmt->execute(['num' => $clean]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }

        if (ctype_digit($clean)) {
            $stmt = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `id` = :id LIMIT 1 FOR UPDATE");
            $stmt->execute(['id' => (int)$clean]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }

        return null;
    }

    private function findPresupuestoRow(string $idOrNumero): ?array
    {
        $clean = trim($idOrNumero);
        $stmt = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `numero` = :num LIMIT 1");
        $stmt->execute(['num' => $clean]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }
        if (ctype_digit($clean)) {
            $stmt = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => (int)$clean]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        }
        return null;
    }

    private function lockCobroRow(int $presupuestoDbId, string $idCobro): ?array
    {
        $clean = trim($idCobro);
        if ($clean === '') {
            return null;
        }

        $numericId = null;
        if (ctype_digit($clean)) {
            $numericId = (int)$clean;
        } elseif (str_starts_with($clean, 'cob_') && ctype_digit(substr($clean, 4))) {
            $numericId = (int)substr($clean, 4);
        }

        if ($numericId !== null) {
            $stmt = $this->pdo->prepare("SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid AND (`legacy_id` = :lid OR `id` = :id) LIMIT 1 FOR UPDATE");
            $stmt->execute(['pid' => $presupuestoDbId, 'lid' => $clean, 'id' => $numericId]);
        } else {
            $stmt = $this->pdo->prepare("SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid AND `legacy_id` = :lid LIMIT 1 FOR UPDATE");
            $stmt->execute(['pid' => $presupuestoDbId, 'lid' => $clean]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function findCobroByIdempotencyKey(int $presupuestoDbId, string $key): ?array
    {
        if ($this->supportsCobrosExtendidos()) {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM `presupuesto_cobros`
                 WHERE `presupuesto_id` = :pid AND (`idempotency_key` = :k1 OR `legacy_id` = :k2)
                 LIMIT 1"
            );
            $stmt->execute(['pid' => $presupuestoDbId, 'k1' => $key, 'k2' => $key]);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM `presupuesto_cobros`
                 WHERE `presupuesto_id` = :pid AND `legacy_id` = :k
                 LIMIT 1"
            );
            $stmt->execute(['pid' => $presupuestoDbId, 'k' => $key]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function findCobroById(int $cobroId): ?Cobro
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `presupuesto_cobros` WHERE `id` = :id LIMIT 1");
        $stmt->execute(['id' => $cobroId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateCobroRow($row) : null;
    }

    private function sumCobrosValidosCents(int $presupuestoDbId): int
    {
        $sql = $this->supportsCobrosExtendidos()
            ? "SELECT `importe` FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid AND `estado` = 'valido'"
            : "SELECT `importe` FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['pid' => $presupuestoDbId]);

        $sum = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $imp) {
            $sum += max(0, (int)round((float)$imp * 100));
        }
        return $sum;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function insertCobroRow(array $data): int
    {
        if ($this->supportsCobrosExtendidos()) {
            $stmt = $this->pdo->prepare(
                "INSERT INTO `presupuesto_cobros` (
                    `legacy_source`, `legacy_id`, `presupuesto_id`,
                    `concepto`, `importe`, `fecha`, `medio_pago`,
                    `referencia`, `observacion`, `estado`,
                    `usuario_id`, `usuario`, `idempotency_key`, `created_at`
                 ) VALUES (
                    :legacy_source, :legacy_id, :presupuesto_id,
                    :concepto, :importe, :fecha, :medio_pago,
                    :referencia, :observacion, :estado,
                    :usuario_id, :usuario, :idempotency_key, NOW()
                 )"
            );
            $stmt->execute([
                'legacy_source'   => $data['legacy_source'],
                'legacy_id'       => $data['legacy_id'],
                'presupuesto_id'  => $data['presupuesto_id'],
                'concepto'        => $data['concepto'],
                'importe'         => $data['importe'],
                'fecha'           => $data['fecha'],
                'medio_pago'      => $data['medio_pago'],
                'referencia'      => $data['referencia'],
                'observacion'     => $data['observacion'],
                'estado'          => $data['estado'],
                'usuario_id'      => $data['usuario_id'],
                'usuario'         => $data['usuario'],
                'idempotency_key' => $data['idempotency_key'],
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                "INSERT INTO `presupuesto_cobros` (
                    `legacy_source`, `legacy_id`, `presupuesto_id`,
                    `concepto`, `importe`, `fecha`, `medio_pago`,
                    `referencia`, `observacion`, `created_at`
                 ) VALUES (
                    :legacy_source, :legacy_id, :presupuesto_id,
                    :concepto, :importe, :fecha, :medio_pago,
                    :referencia, :observacion, NOW()
                 )"
            );
            $stmt->execute([
                'legacy_source'  => $data['legacy_source'],
                'legacy_id'      => $data['legacy_id'],
                'presupuesto_id' => $data['presupuesto_id'],
                'concepto'       => $data['concepto'],
                'importe'        => $data['importe'],
                'fecha'          => $data['fecha'],
                'medio_pago'     => $data['medio_pago'],
                'referencia'     => $data['referencia'],
                'observacion'    => $data['observacion'],
            ]);
        }

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>
     */
    private function construirResumenCobranza(int $presupuestoDbId, float $totalPresupuesto): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid ORDER BY `fecha` ASC, `id` ASC");
        $stmt->execute(['pid' => $presupuestoDbId]);
        $cobros = array_map(fn(array $rc) => $this->hydrateCobroRow($rc), $stmt->fetchAll(PDO::FETCH_ASSOC));

        $gestion = new GestionOperativa(cobros: $cobros);
        return [
            'total_cobrado'   => $gestion->calcularTotalCobrado(),
            'saldo_pendiente' => $gestion->calcularSaldoPendiente($totalPresupuesto),
            'estado_cobranza' => $gestion->getEstadoCobranza($totalPresupuesto),
            'cobros'          => array_map(fn(Cobro $c) => $c->toArray(), $cobros),
        ];
    }

    /**
     * @param array<string, mixed> $rc
     */
    private function hydrateCobroRow(array $rc): Cobro
    {
        $ext = $this->supportsCobrosExtendidos();
        return new Cobro(
            id: (string)($rc['legacy_id'] ?: ('cob_' . $rc['id'])),
            concepto: (string)$rc['concepto'],
            importe: round((float)$rc['importe'], 2),
            fecha: (string)$rc['fecha'],
            medioPago: (string)$rc['medio_pago'],
            referencia: $rc['referencia'] !== null ? (string)$rc['referencia'] : null,
            observacion: $rc['observacion'] !== null ? (string)$rc['observacion'] : null,
            creadoEn: (string)($rc['created_at'] ?? ''),
            dbId: (int)$rc['id'],
            presupuestoId: (int)$rc['presupuesto_id'],
            cajaMovimientoId: $ext && isset($rc['caja_movimiento_id']) ? (int)$rc['caja_movimiento_id'] : null,
            cajaMovimientoReversoId: $ext && isset($rc['caja_movimiento_reverso_id']) ? (int)$rc['caja_movimiento_reverso_id'] : null,
            estado: $ext && !empty($rc['estado']) ? (string)$rc['estado'] : Cobro::ESTADO_VALIDO,
            idempotencyKey: $ext && !empty($rc['idempotency_key']) ? (string)$rc['idempotency_key'] : null,
            usuarioId: $ext && isset($rc['usuario_id']) ? (int)$rc['usuario_id'] : null,
            usuario: $ext && !empty($rc['usuario']) ? (string)$rc['usuario'] : null,
            anuladoEl: $ext && !empty($rc['anulado_el']) ? (string)$rc['anulado_el'] : null,
            anuladoPor: $ext && !empty($rc['anulado_por']) ? (string)$rc['anulado_por'] : null,
            motivoAnulacion: $ext && !empty($rc['motivo_anulacion']) ? (string)$rc['motivo_anulacion'] : null
        );
    }

    private function cobroVinculadoAVentaActiva(int $cobroDbId): bool
    {
        try {
            $hasVc = (bool)$this->pdo->query("SHOW TABLES LIKE 'venta_cobros'")->fetch();
            if (!$hasVc) {
                return false;
            }
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM `venta_cobros`
                 WHERE `presupuesto_cobro_id` = :cid AND `estado` = 'valido'"
            );
            $stmt->execute(['cid' => $cobroDbId]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    private function presupuestoTieneVentaActiva(int $presupuestoDbId): bool
    {
        try {
            $stmtPres = $this->pdo->prepare("SHOW COLUMNS FROM `presupuestos` LIKE 'venta_id'");
            $stmtPres->execute();
            if ($stmtPres->fetch()) {
                $stmtV = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM `ventas` v
                     WHERE v.`presupuesto_id` = :pid AND v.`estado` <> 'anulada'"
                );
                $stmtV->execute(['pid' => $presupuestoDbId]);
                if ((int)$stmtV->fetchColumn() > 0) {
                    return true;
                }
            }
        } catch (Throwable) {
            // Ignorar si columnas de Bloque 1 aún no existen
        }
        return false;
    }

    private function supportsCobrosExtendidos(): bool
    {
        if ($this->repo instanceof MySqlPresupuestoRepository) {
            return $this->repo->supportsCobrosExtendidos();
        }
        try {
            return (bool)$this->pdo->query("SHOW COLUMNS FROM `presupuesto_cobros` LIKE 'caja_movimiento_id'")->fetch();
        } catch (Throwable) {
            return false;
        }
    }
}
