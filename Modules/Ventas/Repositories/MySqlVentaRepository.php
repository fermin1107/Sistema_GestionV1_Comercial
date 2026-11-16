<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Repositories;

use App\Core\Database\Connection;
use App\Modules\Ventas\Domain\ItemVenta;
use App\Modules\Ventas\Domain\Venta;
use App\Modules\Ventas\Domain\VentaCobro;
use PDO;

/**
 * MySqlVentaRepository
 *
 * Persistencia relacional de ventas en MySQL utilizando las tablas:
 * `ventas`, `venta_items` y `ventas_numerador`.
 */
class MySqlVentaRepository implements VentaRepositoryInterface
{
    private PDO $pdo;
    private ?bool $hasFinCols = null;
    private ?bool $hasCobrosTable = null;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    private function supportsFinCols(): bool
    {
        if ($this->hasFinCols !== null) {
            return $this->hasFinCols;
        }
        try {
            $this->hasFinCols = (bool)$this->pdo->query("SHOW COLUMNS FROM `ventas` LIKE 'monto_cobrado'")->fetch();
        } catch (\Throwable) {
            $this->hasFinCols = false;
        }
        return $this->hasFinCols;
    }

    private function supportsCobrosTable(): bool
    {
        if ($this->hasCobrosTable !== null) {
            return $this->hasCobrosTable;
        }
        try {
            $this->hasCobrosTable = (bool)$this->pdo->query("SHOW TABLES LIKE 'venta_cobros'")->fetch();
        } catch (\Throwable) {
            $this->hasCobrosTable = false;
        }
        return $this->hasCobrosTable;
    }

    /**
     * @return array<int, Venta>
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM `ventas` ORDER BY `fecha` DESC, `numero_ticket` DESC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        return $this->hydrateVentasConItems($rows);
    }

    public function getById(string $id): ?Venta
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }

        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('SELECT * FROM `ventas` WHERE `id` = :id OR `legacy_id` = :leg LIMIT 1');
            $stmt->execute(['id' => (int)$cleanId, 'leg' => $cleanId]);
        } elseif ($this->supportsFinCols()) {
            $stmt = $this->pdo->prepare('SELECT * FROM `ventas` WHERE `legacy_id` = :leg OR `idempotency_key` = :idem LIMIT 1');
            $stmt->execute(['leg' => $cleanId, 'idem' => $cleanId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM `ventas` WHERE `legacy_id` = :leg LIMIT 1');
            $stmt->execute(['leg' => $cleanId]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrateVentaConItems($row);
    }

    public function findByIdempotencyKey(string $idempotencyKey, ?int $empresaId = null): ?Venta
    {
        $cleanKey = trim($idempotencyKey);
        if ($cleanKey === '') {
            return null;
        }

        if ($this->supportsFinCols()) {
            $sql = 'SELECT * FROM `ventas` WHERE (`idempotency_key` = :k1 OR `legacy_id` = :k2)';
            $params = ['k1' => $cleanKey, 'k2' => $cleanKey];
            if ($empresaId !== null && $empresaId > 0) {
                $sql .= ' AND `empresa_id` = :emp';
                $params['emp'] = $empresaId;
            }
            $sql .= ' LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM `ventas` WHERE `legacy_id` = :k LIMIT 1');
            $stmt->execute(['k' => $cleanKey]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateVentaConItems($row) : null;
    }

    public function getByNumeroTicket(int $numero): ?Venta
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `ventas` WHERE `numero_ticket` = :num LIMIT 1');
        $stmt->execute(['num' => $numero]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrateVentaConItems($row);
    }

    public function save(Venta $venta): bool
    {
        $numericId = null;
        if (ctype_digit($venta->id)) {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `ventas` WHERE `id` = :id LIMIT 1');
            $stmt->execute(['id' => (int)$venta->id]);
            $found = $stmt->fetchColumn();
            if ($found !== false) {
                $numericId = (int)$found;
            }
        }

        if ($numericId === null && !empty($venta->id)) {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `ventas` WHERE `legacy_id` = :leg LIMIT 1');
            $stmt->execute(['leg' => $venta->id]);
            $found = $stmt->fetchColumn();
            if ($found !== false) {
                $numericId = (int)$found;
            }
        }

        if ($numericId !== null) {
            if ($this->supportsFinCols()) {
                $stmtUp = $this->pdo->prepare(
                    'UPDATE `ventas` SET
                        `estado`           = :estado,
                        `estado_pago`      = :estado_pago,
                        `forma_pago`       = :forma_pago,
                        `monto_cobrado`    = :monto_cobrado,
                        `saldo_pendiente`  = :saldo_pendiente,
                        `observaciones`    = :observaciones,
                        `anulada_el`       = :anulada_el,
                        `anulada_por`      = :anulada_por,
                        `motivo_anulacion` = :motivo_anulacion,
                        `updated_at`       = NOW()
                     WHERE `id` = :id'
                );

                return $stmtUp->execute([
                    'id'               => $numericId,
                    'estado'           => $venta->estado,
                    'estado_pago'      => $venta->estadoPago,
                    'forma_pago'       => $venta->formaPago,
                    'monto_cobrado'    => round($venta->montoCobrado, 2),
                    'saldo_pendiente'  => round($venta->saldoPendiente, 2),
                    'observaciones'    => $venta->observaciones,
                    'anulada_el'       => $venta->anuladaEl,
                    'anulada_por'      => $venta->anuladaPor,
                    'motivo_anulacion' => $venta->motivoAnulacion,
                ]);
            }

            // Compatibilidad previa a migración 041
            $stmtUp = $this->pdo->prepare(
                'UPDATE `ventas` SET
                    `estado`           = :estado,
                    `estado_pago`      = :estado_pago,
                    `forma_pago`       = :forma_pago,
                    `observaciones`    = :observaciones,
                    `anulada_el`       = :anulada_el,
                    `anulada_por`      = :anulada_por,
                    `motivo_anulacion` = :motivo_anulacion,
                    `updated_at`       = NOW()
                 WHERE `id` = :id'
            );

            return $stmtUp->execute([
                'id'               => $numericId,
                'estado'           => $venta->estado,
                'estado_pago'      => $venta->estadoPago,
                'forma_pago'       => $venta->formaPago,
                'observaciones'    => $venta->observaciones,
                'anulada_el'       => $venta->anuladaEl,
                'anulada_por'      => $venta->anuladaPor,
                'motivo_anulacion' => $venta->motivoAnulacion,
            ]);
        }

        // Inserción de nueva venta
        $clienteId = $this->resolveClienteId($venta->clienteId);
        $usuarioId = $this->resolveUsuarioId($venta->usuario);

        $clienteSnapshot = json_encode([
            'nombre'        => $venta->clienteNombre,
            'cuit'          => $venta->clienteCuit,
            'condicion_iva' => $venta->clienteCondicionIva,
        ], JSON_UNESCAPED_UNICODE);

        $fechaSql = !empty($venta->fecha) ? date('Y-m-d H:i:s', strtotime($venta->fecha)) : date('Y-m-d H:i:s');

        $legacySource = !empty($venta->legacySource) ? $venta->legacySource : null;
        $legacyId = !empty($venta->legacyId) ? $venta->legacyId : null;
        if ($legacySource === null || $legacyId === null) {
            $legacySource = null;
            $legacyId = null;
        }

        $empresaId = $venta->empresaId > 0 ? $venta->empresaId : (function_exists('company') ? (int)company('id', 1) : 1);

        if ($this->supportsFinCols()) {
            $stmtIns = $this->pdo->prepare(
                'INSERT INTO `ventas` (
                    `legacy_source`,
                    `legacy_id`,
                    `numero_ticket`,
                    `fecha`,
                    `empresa_id`,
                    `cliente_id`,
                    `cliente_nombre`,
                    `cliente_cuit`,
                    `cliente_condicion_iva`,
                    `usuario_id`,
                    `usuario`,
                    `subtotal`,
                    `descuento_tipo`,
                    `descuento_valor`,
                    `descuento_monto`,
                    `subtotal_neto`,
                    `iva_porcentaje`,
                    `iva_monto`,
                    `total`,
                    `monto_cobrado`,
                    `saldo_pendiente`,
                    `forma_pago`,
                    `estado_pago`,
                    `estado`,
                    `origen_tipo`,
                    `origen_id`,
                    `cotizacion_id`,
                    `presupuesto_id`,
                    `idempotency_key`,
                    `observaciones`,
                    `anulada_el`,
                    `anulada_por`,
                    `motivo_anulacion`,
                    `cliente_snapshot_json`,
                    `empresa_snapshot_json`,
                    `created_at`,
                    `updated_at`
                ) VALUES (
                    :legacy_source,
                    :legacy_id,
                    :numero_ticket,
                    :fecha,
                    :empresa_id,
                    :cliente_id,
                    :cliente_nombre,
                    :cliente_cuit,
                    :cliente_condicion_iva,
                    :usuario_id,
                    :usuario,
                    :subtotal,
                    :descuento_tipo,
                    :descuento_valor,
                    :descuento_monto,
                    :subtotal_neto,
                    :iva_porcentaje,
                    :iva_monto,
                    :total,
                    :monto_cobrado,
                    :saldo_pendiente,
                    :forma_pago,
                    :estado_pago,
                    :estado,
                    :origen_tipo,
                    :origen_id,
                    :cotizacion_id,
                    :presupuesto_id,
                    :idempotency_key,
                    :observaciones,
                    NULL,
                    NULL,
                    NULL,
                    :cliente_snapshot,
                    NULL,
                    NOW(),
                    NOW()
                )'
            );

            $ok = $stmtIns->execute([
                'legacy_source'         => $legacySource,
                'legacy_id'             => $legacyId,
                'numero_ticket'         => $venta->numeroTicket,
                'fecha'                 => $fechaSql,
                'empresa_id'            => $empresaId,
                'cliente_id'            => $clienteId,
                'cliente_nombre'        => $venta->clienteNombre,
                'cliente_cuit'          => $venta->clienteCuit,
                'cliente_condicion_iva' => $venta->clienteCondicionIva,
                'usuario_id'            => $usuarioId,
                'usuario'               => $venta->usuario,
                'subtotal'              => $venta->subtotal,
                'descuento_tipo'        => $venta->descuentoTipo,
                'descuento_valor'       => $venta->descuentoValor,
                'descuento_monto'       => $venta->descuentoMonto,
                'subtotal_neto'         => $venta->subtotalNeto,
                'iva_porcentaje'        => $venta->ivaPorcentaje,
                'iva_monto'             => $venta->ivaMonto,
                'total'                 => $venta->total,
                'monto_cobrado'         => round($venta->montoCobrado, 2),
                'saldo_pendiente'       => round($venta->saldoPendiente, 2),
                'forma_pago'            => $venta->formaPago,
                'estado_pago'           => $venta->estadoPago,
                'estado'                => $venta->estado,
                'origen_tipo'           => $venta->origenTipo,
                'origen_id'             => $venta->origenId,
                'cotizacion_id'         => $venta->cotizacionId,
                'presupuesto_id'        => $venta->presupuestoId,
                'idempotency_key'       => $venta->idempotencyKey,
                'observaciones'         => $venta->observaciones,
                'cliente_snapshot'      => $clienteSnapshot,
            ]);
        } else {
            $stmtIns = $this->pdo->prepare(
                'INSERT INTO `ventas` (
                    `legacy_source`,
                    `legacy_id`,
                    `numero_ticket`,
                    `fecha`,
                    `empresa_id`,
                    `cliente_id`,
                    `cliente_nombre`,
                    `cliente_cuit`,
                    `cliente_condicion_iva`,
                    `usuario_id`,
                    `usuario`,
                    `subtotal`,
                    `descuento_tipo`,
                    `descuento_valor`,
                    `descuento_monto`,
                    `subtotal_neto`,
                    `iva_porcentaje`,
                    `iva_monto`,
                    `total`,
                    `forma_pago`,
                    `estado_pago`,
                    `estado`,
                    `observaciones`,
                    `anulada_el`,
                    `anulada_por`,
                    `motivo_anulacion`,
                    `cliente_snapshot_json`,
                    `empresa_snapshot_json`,
                    `created_at`,
                    `updated_at`
                ) VALUES (
                    :legacy_source,
                    :legacy_id,
                    :numero_ticket,
                    :fecha,
                    :empresa_id,
                    :cliente_id,
                    :cliente_nombre,
                    :cliente_cuit,
                    :cliente_condicion_iva,
                    :usuario_id,
                    :usuario,
                    :subtotal,
                    :descuento_tipo,
                    :descuento_valor,
                    :descuento_monto,
                    :subtotal_neto,
                    :iva_porcentaje,
                    :iva_monto,
                    :total,
                    :forma_pago,
                    :estado_pago,
                    :estado,
                    :observaciones,
                    NULL,
                    NULL,
                    NULL,
                    :cliente_snapshot,
                    NULL,
                    NOW(),
                    NOW()
                )'
            );

            $ok = $stmtIns->execute([
                'legacy_source'         => $legacySource,
                'legacy_id'             => $legacyId,
                'numero_ticket'         => $venta->numeroTicket,
                'fecha'                 => $fechaSql,
                'empresa_id'            => $empresaId,
                'cliente_id'            => $clienteId,
                'cliente_nombre'        => $venta->clienteNombre,
                'cliente_cuit'          => $venta->clienteCuit,
                'cliente_condicion_iva' => $venta->clienteCondicionIva,
                'usuario_id'            => $usuarioId,
                'usuario'               => $venta->usuario,
                'subtotal'              => $venta->subtotal,
                'descuento_tipo'        => $venta->descuentoTipo,
                'descuento_valor'       => $venta->descuentoValor,
                'descuento_monto'       => $venta->descuentoMonto,
                'subtotal_neto'         => $venta->subtotalNeto,
                'iva_porcentaje'        => $venta->ivaPorcentaje,
                'iva_monto'             => $venta->ivaMonto,
                'total'                 => $venta->total,
                'forma_pago'            => $venta->formaPago,
                'estado_pago'           => $venta->estadoPago,
                'estado'                => $venta->estado,
                'observaciones'         => $venta->observaciones,
                'cliente_snapshot'      => $clienteSnapshot,
            ]);
        }

        if (!$ok) {
            return false;
        }

        $insertedVentaId = (int)$this->pdo->lastInsertId();
        $venta->id = (string)$insertedVentaId;

        // Persistir renglones en `venta_items`
        $stmtItem = $this->pdo->prepare(
            'INSERT INTO `venta_items` (
                `venta_id`,
                `orden`,
                `articulo_id`,
                `codigo`,
                `descripcion`,
                `cantidad`,
                `unidad`,
                `precio_unitario`,
                `subtotal`,
                `es_manual`,
                `created_at`,
                `updated_at`
            ) VALUES (
                :venta_id,
                :orden,
                :articulo_id,
                :codigo,
                :descripcion,
                :cantidad,
                :unidad,
                :precio_unitario,
                :subtotal,
                :es_manual,
                NOW(),
                NOW()
            )'
        );

        $unidadesValidas = ['u', 'unidad', 'barra', 'm', 'metro', 'm2', 'kg', 'tubo', 'caja', 'paquete', 'rollo', 'plancha'];
        foreach ($venta->items as $idx => $it) {
            $artId = $it->esManual ? null : $this->resolveArticuloId($it->articuloId);
            $rawUnidad = strtolower(trim($it->unidad ?? 'u'));
            $unidad = in_array($rawUnidad, $unidadesValidas, true) ? $rawUnidad : 'u';

            $stmtItem->execute([
                'venta_id'        => $insertedVentaId,
                'orden'           => $idx + 1,
                'articulo_id'     => $artId,
                'codigo'          => $it->codigo,
                'descripcion'     => $it->descripcion,
                'cantidad'        => $it->cantidad,
                'unidad'          => $unidad,
                'precio_unitario' => $it->precioUnitario,
                'subtotal'        => $it->subtotal,
                'es_manual'       => $it->esManual ? 1 : 0,
            ]);
        }

        return true;
    }

    /**
     * Retorna el próximo número correlativo de ticket garantizando atomicidad y reserva en MySQL.
     * Regla:
     * - Configuración BASE ajustable desde código: company('ventas.ticket_inicial', Venta::TICKET_INICIAL_DEFAULT)
     * - Si no existen ventas: primer ticket = ticket_inicial
     * - Si existen ventas: MAX(ticket_inicial, MAX(numero_ticket existente) + 1)
     * - Incluye todas las ventas (confirmadas, anuladas, borradores) sin reciclar números.
     * - Concurrencia segura: SELECT ... FROM ventas_numerador WHERE id = 1 FOR UPDATE dentro de transacción.
     */
    public function getNextTicketNumber(): int
    {
        $inTx = $this->pdo->inTransaction();
        if (!$inTx) {
            $this->pdo->beginTransaction();
        }

        try {
            // 1. Bloqueo exclusivo pesimista en ventas_numerador para serializar asignaciones
            $stmt = $this->pdo->prepare('SELECT `ultimo_ticket` FROM `ventas_numerador` WHERE `id` = 1 FOR UPDATE');
            $stmt->execute();
            $val = $stmt->fetchColumn();

            // Garantizar la existencia de la fila id=1
            if ($val === false) {
                $this->pdo->exec('INSERT INTO `ventas_numerador` (`id`, `ultimo_ticket`) VALUES (1, 0) ON DUPLICATE KEY UPDATE `id` = 1');
                $stmt->execute();
                $val = $stmt->fetchColumn();
            }

            $currentNumerator = (int)$val;

            // 2. Base mínima configurable desde código / company.php
            $ticketInicial = (int)company('ventas.ticket_inicial', Venta::TICKET_INICIAL_DEFAULT);
            if ($ticketInicial < 1) {
                $ticketInicial = Venta::TICKET_INICIAL_DEFAULT;
            }

            // 3. Máximo número de ticket existente real en la tabla ventas (incluyendo confirmadas y anuladas)
            $maxVenta = (int)$this->pdo->query('SELECT COALESCE(MAX(`numero_ticket`), 0) FROM `ventas`')->fetchColumn();

            // 4. El punto más alto alcanzado es el mayor entre ventas_numerador y las ventas reales en DB
            $maxAlcanzado = max($currentNumerator, $maxVenta);

            // 5. Correlativo seguro: Si no hay ventas, arranca en ticketInicial; si hay, max(ticketInicial, maxAlcanzado + 1)
            $next = ($maxAlcanzado === 0) ? $ticketInicial : max($ticketInicial, $maxAlcanzado + 1);

            // 6. Actualizar y resincronizar ventas_numerador con el número generado
            $stmtUp = $this->pdo->prepare('UPDATE `ventas_numerador` SET `ultimo_ticket` = :next WHERE `id` = 1');
            $stmtUp->execute(['next' => $next]);

            if (!$inTx) {
                $this->pdo->commit();
            }

            return $next;
        } catch (\Throwable $e) {
            if (!$inTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<int, Venta>
     */
    public function search(
        ?string $termino = null,
        ?string $estado = null,
        ?string $estadoPago = null,
        ?string $formaPago = null,
        ?string $fecha = null,
        ?string $fechaDesde = null,
        ?string $fechaHasta = null
    ): array {
        $sql = 'SELECT DISTINCT v.* FROM `ventas` v';
        $joins = '';
        $where = ['1=1'];
        $params = [];

        if ($estado !== null && $estado !== '' && $estado !== 'todas') {
            $where[] = 'v.`estado` = :estado';
            $params['estado'] = $estado;
        }

        if ($estadoPago !== null && $estadoPago !== '' && $estadoPago !== 'todos') {
            $where[] = 'v.`estado_pago` = :estado_pago';
            $params['estado_pago'] = $estadoPago;
        }

        if ($formaPago !== null && $formaPago !== '' && $formaPago !== 'todas') {
            $where[] = 'v.`forma_pago` = :forma_pago';
            $params['forma_pago'] = $formaPago;
        }

        if ($fecha !== null && $fecha !== '') {
            $where[] = 'DATE(v.`fecha`) = :fecha';
            $params['fecha'] = $fecha;
        }

        if ($fechaDesde !== null && $fechaDesde !== '') {
            $where[] = 'DATE(v.`fecha`) >= :fecha_desde';
            $params['fecha_desde'] = $fechaDesde;
        }

        if ($fechaHasta !== null && $fechaHasta !== '') {
            $where[] = 'DATE(v.`fecha`) <= :fecha_hasta';
            $params['fecha_hasta'] = $fechaHasta;
        }

        $cleanTerm = $termino !== null ? trim($termino) : '';
        if ($cleanTerm !== '') {
            $joins .= ' LEFT JOIN `venta_items` vi ON vi.`venta_id` = v.`id`';
            $where[] = '(
                v.`numero_ticket` LIKE :term1
                OR v.`cliente_nombre` LIKE :term2
                OR vi.`codigo` LIKE :term3
                OR vi.`descripcion` LIKE :term4
                OR v.`legacy_id` LIKE :term5
            )';
            $like = '%' . $cleanTerm . '%';
            $params['term1'] = $like;
            $params['term2'] = $like;
            $params['term3'] = $like;
            $params['term4'] = $like;
            $params['term5'] = $like;
        }

        $fullSql = $sql . $joins . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY v.`fecha` DESC, v.`numero_ticket` DESC';
        $stmt = $this->pdo->prepare($fullSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        return $this->hydrateVentasConItems($rows);
    }

    /**
     * @return array{
     *     ventas_hoy_monto: float,
     *     ventas_hoy_tickets: int,
     *     pendientes_monto: float,
     *     pendientes_tickets: int,
     *     variacion_monto_ayer: float,
     *     variacion_tickets_ayer: float
     * }
     */
    public function getMetricasKpi(): array
    {
        $pendExpr = $this->supportsFinCols() ? 'saldo_pendiente' : 'total';
        $sql = "SELECT
            COALESCE(SUM(CASE WHEN DATE(fecha) = CURDATE() AND estado = 'confirmada' THEN total ELSE 0 END), 0) AS ventas_hoy_monto,
            COALESCE(SUM(CASE WHEN DATE(fecha) = CURDATE() AND estado = 'confirmada' THEN 1 ELSE 0 END), 0) AS ventas_hoy_tickets,
            COALESCE(SUM(CASE WHEN DATE(fecha) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND estado = 'confirmada' THEN total ELSE 0 END), 0) AS ventas_ayer_monto,
            COALESCE(SUM(CASE WHEN DATE(fecha) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND estado = 'confirmada' THEN 1 ELSE 0 END), 0) AS ventas_ayer_tickets,
            COALESCE(SUM(CASE WHEN estado = 'confirmada' AND estado_pago IN ('pendiente', 'parcial') THEN {$pendExpr} ELSE 0 END), 0) AS pendientes_monto,
            COALESCE(SUM(CASE WHEN estado = 'confirmada' AND estado_pago IN ('pendiente', 'parcial') THEN 1 ELSE 0 END), 0) AS pendientes_tickets
        FROM `ventas`";

        $row = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC);

        $ventasHoyMonto   = (float)($row['ventas_hoy_monto'] ?? 0.0);
        $ventasHoyTickets = (int)($row['ventas_hoy_tickets'] ?? 0);
        $ventasAyerMonto  = (float)($row['ventas_ayer_monto'] ?? 0.0);
        $ventasAyerTickets= (int)($row['ventas_ayer_tickets'] ?? 0);
        $pendientesMonto  = (float)($row['pendientes_monto'] ?? 0.0);
        $pendientesTickets= (int)($row['pendientes_tickets'] ?? 0);

        $varMonto = 0.0;
        if ($ventasAyerMonto > 0.0) {
            $varMonto = round((($ventasHoyMonto - $ventasAyerMonto) / $ventasAyerMonto) * 100, 1);
        }

        $varTickets = 0.0;
        if ($ventasAyerTickets > 0) {
            $varTickets = round((($ventasHoyTickets - $ventasAyerTickets) / $ventasAyerTickets) * 100, 1);
        }

        return [
            'ventas_hoy_monto'       => $ventasHoyMonto,
            'ventas_hoy_tickets'     => $ventasHoyTickets,
            'pendientes_monto'       => $pendientesMonto,
            'pendientes_tickets'     => $pendientesTickets,
            'variacion_monto_ayer'   => $varMonto,
            'variacion_tickets_ayer' => $varTickets,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetricsToday(): array
    {
        return $this->getMetricasKpi();
    }

    /**
     * @param array<int, array<string, mixed>> $ventasRows
     * @return array<int, Venta>
     */
    private function hydrateVentasConItems(array $ventasRows): array
    {
        if (empty($ventasRows)) {
            return [];
        }

        $ventaIds = array_column($ventasRows, 'id');
        $placeholders = implode(',', array_fill(0, count($ventaIds), '?'));

        $stmt = $this->pdo->prepare("SELECT * FROM `venta_items` WHERE `venta_id` IN ({$placeholders}) ORDER BY `venta_id` ASC, `orden` ASC, `id` ASC");
        $stmt->execute($ventaIds);
        $itemsRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $itemsByVenta = [];
        foreach ($itemsRows as $ir) {
            $vId = (int)$ir['venta_id'];
            $itemsByVenta[$vId][] = new ItemVenta(
                articuloId: $ir['articulo_id'] !== null ? (string)$ir['articulo_id'] : null,
                codigo: (string)$ir['codigo'],
                descripcion: (string)$ir['descripcion'],
                cantidad: (float)$ir['cantidad'],
                precioUnitario: (float)$ir['precio_unitario'],
                subtotal: (float)$ir['subtotal'],
                esManual: (bool)$ir['es_manual'],
                unidad: (string)($ir['unidad'] ?? 'u')
            );
        }

        $cobrosByVenta = [];
        if ($this->supportsCobrosTable()) {
            $stmtC = $this->pdo->prepare("SELECT * FROM `venta_cobros` WHERE `venta_id` IN ({$placeholders}) ORDER BY `venta_id` ASC, `linea` ASC, `id` ASC");
            $stmtC->execute($ventaIds);
            foreach ($stmtC->fetchAll(PDO::FETCH_ASSOC) as $cr) {
                $cobrosByVenta[(int)$cr['venta_id']][] = VentaCobro::fromArray($cr);
            }
        }

        $hasFinCols = $this->supportsFinCols();
        $ventas = [];
        foreach ($ventasRows as $vr) {
            $vId = (int)$vr['id'];
            $items = $itemsByVenta[$vId] ?? [];
            $cobros = $cobrosByVenta[$vId] ?? [];

            $venta = new Venta(
                id: (string)$vr['id'],
                numeroTicket: (int)$vr['numero_ticket'],
                fecha: (string)$vr['fecha'],
                clienteId: $vr['cliente_id'] !== null ? (string)$vr['cliente_id'] : null,
                clienteNombre: (string)($vr['cliente_nombre'] ?? 'Consumidor final'),
                items: $items,
                subtotal: (float)($vr['subtotal'] ?? 0.0),
                descuentoTipo: (string)($vr['descuento_tipo'] ?? 'porcentaje'),
                descuentoValor: (float)($vr['descuento_valor'] ?? 0.0),
                descuentoMonto: (float)($vr['descuento_monto'] ?? 0.0),
                total: (float)($vr['total'] ?? 0.0),
                formaPago: (string)($vr['forma_pago'] ?? Venta::FORMA_EFECTIVO),
                estadoPago: (string)($vr['estado_pago'] ?? Venta::PAGO_PAGADO),
                estado: (string)($vr['estado'] ?? Venta::ESTADO_CONFIRMADA),
                usuario: (string)($vr['usuario'] ?? 'sistema'),
                observaciones: $vr['observaciones'] !== null ? (string)$vr['observaciones'] : null,
                anuladaEl: $vr['anulada_el'] !== null ? (string)$vr['anulada_el'] : null,
                anuladaPor: $vr['anulada_por'] !== null ? (string)$vr['anulada_por'] : null,
                motivoAnulacion: $vr['motivo_anulacion'] !== null ? (string)$vr['motivo_anulacion'] : null,
                clienteCuit: $vr['cliente_cuit'] !== null ? (string)$vr['cliente_cuit'] : null,
                clienteCondicionIva: (string)($vr['cliente_condicion_iva'] ?? 'Consumidor Final'),
                ivaPorcentaje: isset($vr['iva_porcentaje']) ? (float)$vr['iva_porcentaje'] : 21.0,
                ivaMonto: (float)($vr['iva_monto'] ?? 0.0),
                subtotalNeto: (float)($vr['subtotal_neto'] ?? 0.0),
                creadoEl: (string)($vr['created_at'] ?? ''),
                actualizadoEl: (string)($vr['updated_at'] ?? ''),
                empresaId: isset($vr['empresa_id']) ? (int)$vr['empresa_id'] : (function_exists('company') ? (int)company('id', 1) : 1),
                montoCobrado: $hasFinCols && array_key_exists('monto_cobrado', $vr) ? (float)$vr['monto_cobrado'] : 0.0,
                saldoPendiente: $hasFinCols && array_key_exists('saldo_pendiente', $vr) ? (float)$vr['saldo_pendiente'] : 0.0,
                origenTipo: $hasFinCols && !empty($vr['origen_tipo']) ? (string)$vr['origen_tipo'] : Venta::ORIGEN_MOSTRADOR,
                origenId: $hasFinCols && isset($vr['origen_id']) ? (int)$vr['origen_id'] : null,
                cotizacionId: $hasFinCols && isset($vr['cotizacion_id']) ? (int)$vr['cotizacion_id'] : null,
                presupuestoId: $hasFinCols && isset($vr['presupuesto_id']) ? (int)$vr['presupuesto_id'] : null,
                idempotencyKey: $hasFinCols && isset($vr['idempotency_key']) && $vr['idempotency_key'] !== '' ? (string)$vr['idempotency_key'] : null,
                cobros: $cobros
            );

            $venta->legacyId = $vr['legacy_id'] !== null ? (string)$vr['legacy_id'] : null;
            $venta->legacySource = $vr['legacy_source'] !== null ? (string)$vr['legacy_source'] : null;

            $ventas[] = $venta;
        }

        return $ventas;
    }

    /**
     * @param array<string, mixed> $vr
     */
    private function hydrateVentaConItems(array $vr): Venta
    {
        $vId = (int)$vr['id'];
        $stmt = $this->pdo->prepare('SELECT * FROM `venta_items` WHERE `venta_id` = :vid ORDER BY `orden` ASC, `id` ASC');
        $stmt->execute(['vid' => $vId]);
        $itemsRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($itemsRows as $ir) {
            $items[] = new ItemVenta(
                articuloId: $ir['articulo_id'] !== null ? (string)$ir['articulo_id'] : null,
                codigo: (string)$ir['codigo'],
                descripcion: (string)$ir['descripcion'],
                cantidad: (float)$ir['cantidad'],
                precioUnitario: (float)$ir['precio_unitario'],
                subtotal: (float)$ir['subtotal'],
                esManual: (bool)$ir['es_manual'],
                unidad: (string)($ir['unidad'] ?? 'u')
            );
        }

        $cobros = $this->supportsCobrosTable() ? $this->getCobrosByVentaId($vId) : [];
        $hasFinCols = $this->supportsFinCols();

        $venta = new Venta(
            id: (string)$vr['id'],
            numeroTicket: (int)$vr['numero_ticket'],
            fecha: (string)$vr['fecha'],
            clienteId: $vr['cliente_id'] !== null ? (string)$vr['cliente_id'] : null,
            clienteNombre: (string)($vr['cliente_nombre'] ?? 'Consumidor final'),
            items: $items,
            subtotal: (float)($vr['subtotal'] ?? 0.0),
            descuentoTipo: (string)($vr['descuento_tipo'] ?? 'porcentaje'),
            descuentoValor: (float)($vr['descuento_valor'] ?? 0.0),
            descuentoMonto: (float)($vr['descuento_monto'] ?? 0.0),
            total: (float)($vr['total'] ?? 0.0),
            formaPago: (string)($vr['forma_pago'] ?? Venta::FORMA_EFECTIVO),
            estadoPago: (string)($vr['estado_pago'] ?? Venta::PAGO_PAGADO),
            estado: (string)($vr['estado'] ?? Venta::ESTADO_CONFIRMADA),
            usuario: (string)($vr['usuario'] ?? 'sistema'),
            observaciones: $vr['observaciones'] !== null ? (string)$vr['observaciones'] : null,
            anuladaEl: $vr['anulada_el'] !== null ? (string)$vr['anulada_el'] : null,
            anuladaPor: $vr['anulada_por'] !== null ? (string)$vr['anulada_por'] : null,
            motivoAnulacion: $vr['motivo_anulacion'] !== null ? (string)$vr['motivo_anulacion'] : null,
            clienteCuit: $vr['cliente_cuit'] !== null ? (string)$vr['cliente_cuit'] : null,
            clienteCondicionIva: (string)($vr['cliente_condicion_iva'] ?? 'Consumidor Final'),
            ivaPorcentaje: isset($vr['iva_porcentaje']) ? (float)$vr['iva_porcentaje'] : 21.0,
            ivaMonto: (float)($vr['iva_monto'] ?? 0.0),
            subtotalNeto: (float)($vr['subtotal_neto'] ?? 0.0),
            creadoEl: (string)($vr['created_at'] ?? ''),
            actualizadoEl: (string)($vr['updated_at'] ?? ''),
            empresaId: isset($vr['empresa_id']) ? (int)$vr['empresa_id'] : (function_exists('company') ? (int)company('id', 1) : 1),
            montoCobrado: $hasFinCols && array_key_exists('monto_cobrado', $vr) ? (float)$vr['monto_cobrado'] : 0.0,
            saldoPendiente: $hasFinCols && array_key_exists('saldo_pendiente', $vr) ? (float)$vr['saldo_pendiente'] : 0.0,
            origenTipo: $hasFinCols && !empty($vr['origen_tipo']) ? (string)$vr['origen_tipo'] : Venta::ORIGEN_MOSTRADOR,
            origenId: $hasFinCols && isset($vr['origen_id']) ? (int)$vr['origen_id'] : null,
            cotizacionId: $hasFinCols && isset($vr['cotizacion_id']) ? (int)$vr['cotizacion_id'] : null,
            presupuestoId: $hasFinCols && isset($vr['presupuesto_id']) ? (int)$vr['presupuesto_id'] : null,
            idempotencyKey: $hasFinCols && isset($vr['idempotency_key']) && $vr['idempotency_key'] !== '' ? (string)$vr['idempotency_key'] : null,
            cobros: $cobros
        );

        $venta->legacyId = $vr['legacy_id'] !== null ? (string)$vr['legacy_id'] : null;
        $venta->legacySource = $vr['legacy_source'] !== null ? (string)$vr['legacy_source'] : null;

        return $venta;
    }

    public function saveCobro(VentaCobro $cobro): VentaCobro
    {
        if (!$this->supportsCobrosTable()) {
            return $cobro;
        }

        if ($cobro->linea <= 0) {
            $cobro->linea = $this->getNextLineaCobro($cobro->ventaId);
        }

        $fechaSql = !empty($cobro->fecha) ? date('Y-m-d H:i:s', strtotime($cobro->fecha)) : date('Y-m-d H:i:s');
        $usuarioId = $cobro->usuarioId ?? $this->resolveUsuarioId($cobro->usuario);

        $stmt = $this->pdo->prepare(
            'INSERT INTO `venta_cobros` (
                `empresa_id`,
                `venta_id`,
                `linea`,
                `presupuesto_cobro_id`,
                `caja_movimiento_id`,
                `caja_movimiento_reverso_id`,
                `concepto`,
                `importe`,
                `medio_pago`,
                `fecha`,
                `referencia`,
                `observacion`,
                `estado`,
                `idempotency_key`,
                `usuario_id`,
                `usuario`
            ) VALUES (
                :empresa_id,
                :venta_id,
                :linea,
                :presupuesto_cobro_id,
                :caja_movimiento_id,
                :caja_movimiento_reverso_id,
                :concepto,
                :importe,
                :medio_pago,
                :fecha,
                :referencia,
                :observacion,
                :estado,
                :idempotency_key,
                :usuario_id,
                :usuario
            )'
        );

        $stmt->execute([
            'empresa_id'                 => $cobro->empresaId,
            'venta_id'                   => $cobro->ventaId,
            'linea'                      => $cobro->linea,
            'presupuesto_cobro_id'       => $cobro->presupuestoCobroId,
            'caja_movimiento_id'         => $cobro->cajaMovimientoId,
            'caja_movimiento_reverso_id' => $cobro->cajaMovimientoReversoId,
            'concepto'                   => $cobro->concepto,
            'importe'                    => round($cobro->importe, 2),
            'medio_pago'                 => $cobro->medioPago,
            'fecha'                      => $fechaSql,
            'referencia'                 => $cobro->referencia,
            'observacion'                => $cobro->observacion,
            'estado'                     => $cobro->estado,
            'idempotency_key'            => $cobro->idempotencyKey,
            'usuario_id'                 => $usuarioId,
            'usuario'                    => $cobro->usuario,
        ]);

        $cobro->id = (int)$this->pdo->lastInsertId();
        $cobro->usuarioId = $usuarioId;
        return $cobro;
    }

    /**
     * @return array<int, VentaCobro>
     */
    public function getCobrosByVentaId(int $ventaId): array
    {
        if (!$this->supportsCobrosTable() || $ventaId <= 0) {
            return [];
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `venta_cobros` WHERE `venta_id` = :vid ORDER BY `linea` ASC, `id` ASC');
        $stmt->execute(['vid' => $ventaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $r) => VentaCobro::fromArray($r), $rows);
    }

    public function findCobroByIdempotencyKey(int $ventaId, string $key): ?VentaCobro
    {
        $cleanKey = trim($key);
        if (!$this->supportsCobrosTable() || $ventaId <= 0 || $cleanKey === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `venta_cobros` WHERE `venta_id` = :vid AND `idempotency_key` = :k LIMIT 1');
        $stmt->execute(['vid' => $ventaId, 'k' => $cleanKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? VentaCobro::fromArray($row) : null;
    }

    public function findCobroByPresupuestoCobroId(int $presupuestoCobroId): ?VentaCobro
    {
        if (!$this->supportsCobrosTable() || $presupuestoCobroId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `venta_cobros` WHERE `presupuesto_cobro_id` = :pcid LIMIT 1');
        $stmt->execute(['pcid' => $presupuestoCobroId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? VentaCobro::fromArray($row) : null;
    }

    public function anularCobro(int $cobroId, string $usuario, string $motivo, ?int $reversoId = null): bool
    {
        if (!$this->supportsCobrosTable() || $cobroId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE `venta_cobros`
             SET `estado` = :estado,
                 `caja_movimiento_reverso_id` = COALESCE(:reverso_id, `caja_movimiento_reverso_id`),
                 `anulado_el` = NOW(),
                 `anulado_por` = :anulado_por,
                 `motivo_anulacion` = :motivo,
                 `updated_at` = NOW()
             WHERE `id` = :id AND `estado` = :estado_actual'
        );

        return $stmt->execute([
            'estado'        => VentaCobro::ESTADO_ANULADO,
            'reverso_id'    => $reversoId,
            'anulado_por'   => $usuario,
            'motivo'        => $motivo,
            'id'            => $cobroId,
            'estado_actual' => VentaCobro::ESTADO_VALIDO,
        ]);
    }

    public function getNextLineaCobro(int $ventaId): int
    {
        if (!$this->supportsCobrosTable() || $ventaId <= 0) {
            return 1;
        }

        $sql = $this->pdo->inTransaction()
            ? 'SELECT COALESCE(MAX(`linea`), 0) FROM `venta_cobros` WHERE `venta_id` = :vid FOR UPDATE'
            : 'SELECT COALESCE(MAX(`linea`), 0) FROM `venta_cobros` WHERE `venta_id` = :vid';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['vid' => $ventaId]);
        return ((int)$stmt->fetchColumn()) + 1;
    }

    private function resolveClienteId(?string $clienteId): ?int
    {
        if ($clienteId === null || trim($clienteId) === '') {
            return null;
        }

        $clean = trim($clienteId);
        if (ctype_digit($clean)) {
            return (int)$clean;
        }

        $stmt = $this->pdo->prepare('SELECT `id` FROM `clientes` WHERE `legacy_id` = :leg LIMIT 1');
        $stmt->execute(['leg' => $clean]);
        $found = $stmt->fetchColumn();

        return $found !== false ? (int)$found : null;
    }

    private function resolveArticuloId(?string $articuloId): ?int
    {
        if ($articuloId === null || trim($articuloId) === '') {
            return null;
        }

        $clean = trim($articuloId);
        if (ctype_digit($clean)) {
            return (int)$clean;
        }

        $stmt = $this->pdo->prepare('SELECT `id` FROM `articulos` WHERE `legacy_id` = :leg LIMIT 1');
        $stmt->execute(['leg' => $clean]);
        $found = $stmt->fetchColumn();

        return $found !== false ? (int)$found : null;
    }

    private function resolveUsuarioId(string $usuario): ?int
    {
        $clean = trim($usuario);
        if ($clean === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT `id` FROM `usuarios` WHERE `usuario` = :u LIMIT 1');
        $stmt->execute(['u' => $clean]);
        $found = $stmt->fetchColumn();

        return $found !== false ? (int)$found : null;
    }
}
