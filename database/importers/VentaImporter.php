<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * VentaImporter
 *
 * Importa las ventas comerciales desde `storage/ventas/items/*.json` hacia `ventas` y `venta_items`.
 * Actualiza atómicamente el contador correlativo en `ventas_numerador` comparando el archivo `counter.json`
 * contra el número máximo de ticket registrado en la base de datos (sin decrementos).
 */
class VentaImporter
{
    private PDO $pdo;
    private string $ventasDir;
    private string $counterFile;

    public function __construct(
        PDO $pdo,
        ?string $ventasDir = null,
        ?string $counterFile = null
    ) {
        $this->pdo = $pdo;
        $this->ventasDir = $ventasDir ?? (dirname(__DIR__, 2) . '/storage/ventas/items');
        $this->counterFile = $counterFile ?? (dirname(__DIR__, 2) . '/storage/ventas/counter.json');
    }

    /**
     * @return array{
     *   ventas: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   items: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   numerador: array{counter_json: int, max_ticket_ventas: int, ultimo_ticket_final: int}
     * }
     */
    public function import(): array
    {
        $files = glob($this->ventasDir . '/*.json');
        if ($files === false) {
            throw new RuntimeException("Error al escanear directorio de ventas: {$this->ventasDir}");
        }

        // Ordenar archivos por numero_ticket ascendente
        usort($files, function (string $a, string $b): int {
            $numA = (int)preg_replace('/\D/', '', basename($a));
            $numB = (int)preg_replace('/\D/', '', basename($b));
            return $numA <=> $numB;
        });

        $ventasStats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución de cliente_id por par relacional (legacy_source=\'json\', legacy_id)',
                'Resolución de usuario_id por nick o legacy_id',
                'codigo_ticket no persistido (campo DERIVADO formato #VTA-000XX)',
                'Preservación de snapshots cliente y auditoría de anulación'
            ],
        ];

        $itemsStats = [
            'fuente' => 0,
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución de articulo_id relacional mediante articulos(legacy_id / codigo)',
                'Regla es_manual: es_manual=1 -> articulo_id NULL / es_manual=0 -> articulo_id NOT NULL',
                'Mapeo y preservación del orden lógico de renglones por venta'
            ],
        ];

        // Mapeos en memoria para resolución de claves foráneas
        $clienteStmt = $this->pdo->query("SELECT legacy_id, id FROM `clientes` WHERE `legacy_source` = 'json'");
        $clienteMap = [];
        while ($row = $clienteStmt->fetch(PDO::FETCH_ASSOC)) {
            $clienteMap[$row['legacy_id']] = (int)$row['id'];
        }

        $usuarioStmt = $this->pdo->query("SELECT id, usuario, legacy_id FROM `usuarios`");
        $usuarioMapNick = [];
        $usuarioMapLegacy = [];
        while ($row = $usuarioStmt->fetch(PDO::FETCH_ASSOC)) {
            $usuarioMapNick[$row['usuario']] = (int)$row['id'];
            if (!empty($row['legacy_id'])) {
                $usuarioMapLegacy[$row['legacy_id']] = (int)$row['id'];
            }
        }

        $artStmt = $this->pdo->query("SELECT id, legacy_id, codigo FROM `articulos`");
        $artMapLegacy = [];
        $artMapCodigo = [];
        while ($row = $artStmt->fetch(PDO::FETCH_ASSOC)) {
            $artMapCodigo[$row['codigo']] = (int)$row['id'];
            if (!empty($row['legacy_id'])) {
                $artMapLegacy[$row['legacy_id']] = (int)$row['id'];
            }
        }

        $stmtCheckVenta = $this->pdo->prepare("SELECT id FROM `ventas` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");

        $sqlInsertVenta = "INSERT INTO `ventas` (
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
            'json',
            :legacy_id,
            :numero_ticket,
            :fecha,
            1,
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
            :anulada_el,
            :anulada_por,
            :motivo_anulacion,
            :cliente_snapshot_json,
            :empresa_snapshot_json,
            :created_at,
            :updated_at
        )";
        $stmtInsertVenta = $this->pdo->prepare($sqlInsertVenta);

        $sqlUpdateVenta = "UPDATE `ventas` SET
            `numero_ticket` = :numero_ticket,
            `fecha` = :fecha,
            `cliente_id` = :cliente_id,
            `cliente_nombre` = :cliente_nombre,
            `cliente_cuit` = :cliente_cuit,
            `cliente_condicion_iva` = :cliente_condicion_iva,
            `usuario_id` = :usuario_id,
            `usuario` = :usuario,
            `subtotal` = :subtotal,
            `descuento_tipo` = :descuento_tipo,
            `descuento_valor` = :descuento_valor,
            `descuento_monto` = :descuento_monto,
            `subtotal_neto` = :subtotal_neto,
            `iva_porcentaje` = :iva_porcentaje,
            `iva_monto` = :iva_monto,
            `total` = :total,
            `forma_pago` = :forma_pago,
            `estado_pago` = :estado_pago,
            `estado` = :estado,
            `observaciones` = :observaciones,
            `anulada_el` = :anulada_el,
            `anulada_por` = :anulada_por,
            `motivo_anulacion` = :motivo_anulacion,
            `cliente_snapshot_json` = :cliente_snapshot_json,
            `empresa_snapshot_json` = :empresa_snapshot_json,
            `updated_at` = :updated_at
        WHERE `id` = :id";
        $stmtUpdateVenta = $this->pdo->prepare($sqlUpdateVenta);

        $stmtDeleteItems = $this->pdo->prepare("DELETE FROM `venta_items` WHERE `venta_id` = :venta_id");

        $sqlInsertItem = "INSERT INTO `venta_items` (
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
            :created_at,
            :updated_at
        )";
        $stmtInsertItem = $this->pdo->prepare($sqlInsertItem);

        $condicionesIvaValidas = ['Consumidor Final', 'Responsable Inscripto', 'Monotributo', 'Exento', 'No Responsable'];
        $formasPagoValidas = ['efectivo', 'transferencia', 'debito', 'credito', 'mercadopago', 'otro'];
        $unidadesValidas = ['u', 'unidad', 'barra', 'm', 'metro', 'm2', 'kg', 'tubo', 'caja', 'paquete', 'rollo', 'plancha'];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                $ventasStats['rechazados']++;
                continue;
            }

            $v = json_decode($content, true);
            if (!is_array($v) || empty($v['id']) || !isset($v['numero_ticket'])) {
                $ventasStats['rechazados']++;
                continue;
            }

            $legacyId = (string)$v['id'];
            $numeroTicket = (int)$v['numero_ticket'];
            $fecha = !empty($v['fecha']) ? date('Y-m-d H:i:s', strtotime((string)$v['fecha'])) : date('Y-m-d H:i:s');

            // Resolución de cliente
            $clienteId = null;
            if (!empty($v['cliente_id'])) {
                if (!isset($clienteMap[$v['cliente_id']])) {
                    throw new RuntimeException("FK sin resolver: cliente {$v['cliente_id']} referenciado en ticket #{$numeroTicket} no existe en tabla clientes.");
                }
                $clienteId = $clienteMap[$v['cliente_id']];
            }

            $clienteNombre = !empty($v['cliente_nombre']) ? trim((string)$v['cliente_nombre']) : 'Consumidor final';
            $clienteCuit = !empty($v['cliente_cuit']) ? trim((string)$v['cliente_cuit']) : null;
            
            $condIvaRaw = trim((string)($v['cliente_condicion_iva'] ?? 'Consumidor Final'));
            $clienteCondicionIva = in_array($condIvaRaw, $condicionesIvaValidas, true) ? $condIvaRaw : 'Consumidor Final';

            // Resolución de usuario
            $usuarioStr = !empty($v['usuario']) ? trim((string)$v['usuario']) : 'sistema';
            $usuarioId = $usuarioMapNick[$usuarioStr] ?? $usuarioMapLegacy[$usuarioStr] ?? null;

            $subtotal = isset($v['subtotal']) ? (float)$v['subtotal'] : 0.00;
            $descuentoTipo = in_array($v['descuento_tipo'] ?? '', ['porcentaje', 'monto'], true) ? $v['descuento_tipo'] : 'porcentaje';
            $descuentoValor = isset($v['descuento_valor']) ? (float)$v['descuento_valor'] : 0.00;
            $descuentoMonto = isset($v['descuento_monto']) ? (float)$v['descuento_monto'] : 0.00;
            $subtotalNeto = isset($v['subtotal_neto']) ? (float)$v['subtotal_neto'] : $subtotal;
            $ivaPorcentaje = isset($v['iva_porcentaje']) ? (float)$v['iva_porcentaje'] : 21.00;
            $ivaMonto = isset($v['iva_monto']) ? (float)$v['iva_monto'] : 0.00;
            $total = isset($v['total']) ? (float)$v['total'] : $subtotal;

            $formaPagoRaw = strtolower(trim((string)($v['forma_pago'] ?? 'efectivo')));
            $formaPago = in_array($formaPagoRaw, $formasPagoValidas, true) ? $formaPagoRaw : 'efectivo';

            $estadoPago = in_array($v['estado_pago'] ?? '', ['pagado', 'pendiente'], true) ? $v['estado_pago'] : 'pagado';
            $estado = in_array($v['estado'] ?? '', ['borrador', 'confirmada', 'anulada'], true) ? $v['estado'] : 'confirmada';
            $observaciones = !empty($v['observaciones']) ? trim((string)$v['observaciones']) : null;

            $anuladaEl = !empty($v['anulada_el']) ? date('Y-m-d H:i:s', strtotime((string)$v['anulada_el'])) : null;
            $anuladaPor = !empty($v['anulada_por']) ? trim((string)$v['anulada_por']) : null;
            $motivoAnulacion = !empty($v['motivo_anulacion']) ? trim((string)$v['motivo_anulacion']) : null;

            $clienteSnapshot = json_encode([
                'nombre' => $clienteNombre,
                'cuit' => $clienteCuit,
                'condicion_iva' => $clienteCondicionIva,
            ], JSON_UNESCAPED_UNICODE);

            $createdAt = !empty($v['creado_el']) ? date('Y-m-d H:i:s', strtotime((string)$v['creado_el'])) : $fecha;
            $updatedAt = !empty($v['actualizado_el']) ? date('Y-m-d H:i:s', strtotime((string)$v['actualizado_el'])) : $fecha;

            $stmtCheckVenta->execute(['legacy_id' => $legacyId]);
            $existingVentaId = $stmtCheckVenta->fetchColumn();

            if ($existingVentaId !== false) {
                $ventaId = (int)$existingVentaId;
                $stmtUpdateVenta->execute([
                    'id' => $ventaId,
                    'numero_ticket' => $numeroTicket,
                    'fecha' => $fecha,
                    'cliente_id' => $clienteId,
                    'cliente_nombre' => $clienteNombre,
                    'cliente_cuit' => $clienteCuit,
                    'cliente_condicion_iva' => $clienteCondicionIva,
                    'usuario_id' => $usuarioId,
                    'usuario' => $usuarioStr,
                    'subtotal' => $subtotal,
                    'descuento_tipo' => $descuentoTipo,
                    'descuento_valor' => $descuentoValor,
                    'descuento_monto' => $descuentoMonto,
                    'subtotal_neto' => $subtotalNeto,
                    'iva_porcentaje' => $ivaPorcentaje,
                    'iva_monto' => $ivaMonto,
                    'total' => $total,
                    'forma_pago' => $formaPago,
                    'estado_pago' => $estadoPago,
                    'estado' => $estado,
                    'observaciones' => $observaciones,
                    'anulada_el' => $anuladaEl,
                    'anulada_por' => $anuladaPor,
                    'motivo_anulacion' => $motivoAnulacion,
                    'cliente_snapshot_json' => $clienteSnapshot,
                    'empresa_snapshot_json' => null,
                    'updated_at' => $updatedAt,
                ]);
                $ventasStats['coincidencias']++;
            } else {
                $stmtInsertVenta->execute([
                    'legacy_id' => $legacyId,
                    'numero_ticket' => $numeroTicket,
                    'fecha' => $fecha,
                    'cliente_id' => $clienteId,
                    'cliente_nombre' => $clienteNombre,
                    'cliente_cuit' => $clienteCuit,
                    'cliente_condicion_iva' => $clienteCondicionIva,
                    'usuario_id' => $usuarioId,
                    'usuario' => $usuarioStr,
                    'subtotal' => $subtotal,
                    'descuento_tipo' => $descuentoTipo,
                    'descuento_valor' => $descuentoValor,
                    'descuento_monto' => $descuentoMonto,
                    'subtotal_neto' => $subtotalNeto,
                    'iva_porcentaje' => $ivaPorcentaje,
                    'iva_monto' => $ivaMonto,
                    'total' => $total,
                    'forma_pago' => $formaPago,
                    'estado_pago' => $estadoPago,
                    'estado' => $estado,
                    'observaciones' => $observaciones,
                    'anulada_el' => $anuladaEl,
                    'anulada_por' => $anuladaPor,
                    'motivo_anulacion' => $motivoAnulacion,
                    'cliente_snapshot_json' => $clienteSnapshot,
                    'empresa_snapshot_json' => null,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
                $ventaId = (int)$this->pdo->lastInsertId();
                $ventasStats['importados']++;
            }

            // Sincronización idempotente de items
            $stmtDeleteItems->execute(['venta_id' => $ventaId]);

            $rawItems = $v['items'] ?? [];
            foreach ($rawItems as $idx => $it) {
                $itemsStats['fuente']++;

                $isManual = !empty($it['es_manual']);
                $artLegacy = !empty($it['articulo_id']) ? (string)$it['articulo_id'] : null;
                $codItem = !empty($it['codigo']) ? trim((string)$it['codigo']) : 'MANUAL';

                $articuloId = null;
                $esManual = 0;

                if ($isManual) {
                    $esManual = 1;
                    $articuloId = null;
                } else {
                    if ($artLegacy !== null && isset($artMapLegacy[$artLegacy])) {
                        $articuloId = $artMapLegacy[$artLegacy];
                        $esManual = 0;
                    } elseif (isset($artMapCodigo[$codItem])) {
                        $articuloId = $artMapCodigo[$codItem];
                        $esManual = 0;
                    } elseif (str_starts_with($codItem, 'SERV-FLETE') && isset($artMapCodigo['SERV-FLETE'])) {
                        // Unificación relacional de variantes históricas de flete a SERV-FLETE
                        $articuloId = $artMapCodigo['SERV-FLETE'];
                        $esManual = 0;
                    } else {
                        throw new RuntimeException("FK sin resolver: artículo {$artLegacy} ({$codItem}) en ticket #{$numeroTicket} no existe en tabla articulos.");
                    }
                }

                $descripcion = !empty($it['descripcion']) ? trim((string)$it['descripcion']) : $codItem;
                $cantidad = isset($it['cantidad']) ? (float)$it['cantidad'] : 1.0000;
                if ($cantidad <= 0) $cantidad = 1.0000;

                $rawUnidadItem = strtolower(trim((string)($it['unidad'] ?? 'u')));
                $unidad = in_array($rawUnidadItem, $unidadesValidas, true) ? $rawUnidadItem : 'u';

                $precioUnitario = isset($it['precio_unitario']) ? (float)$it['precio_unitario'] : 0.0000;
                $subtotalItem = isset($it['subtotal']) ? (float)$it['subtotal'] : ($cantidad * $precioUnitario);

                $stmtInsertItem->execute([
                    'venta_id' => $ventaId,
                    'orden' => $idx + 1,
                    'articulo_id' => $articuloId,
                    'codigo' => $codItem,
                    'descripcion' => $descripcion,
                    'cantidad' => $cantidad,
                    'unidad' => $unidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotalItem,
                    'es_manual' => $esManual,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);

                if ($existingVentaId !== false) {
                    $itemsStats['coincidencias']++;
                } else {
                    $itemsStats['importados']++;
                }
            }
        }

        // Sincronización y ajuste atómico del numerador
        $numeradorStats = $this->actualizarNumerador();

        return [
            'ventas' => $ventasStats,
            'items' => $itemsStats,
            'numerador' => $numeradorStats,
        ];
    }

    /**
     * @return array{counter_json: int, max_ticket_ventas: int, ultimo_ticket_final: int}
     */
    public function actualizarNumerador(): array
    {
        $counterJson = 0;
        if (file_exists($this->counterFile)) {
            $cData = json_decode(file_get_contents($this->counterFile), true);
            if (is_array($cData) && isset($cData['ultimo_numero'])) {
                $counterJson = (int)$cData['ultimo_numero'];
            }
        }

        $maxTicketVentas = (int)$this->pdo->query("SELECT COALESCE(MAX(numero_ticket), 0) FROM `ventas`")->fetchColumn();
        $targetTicket = max($counterJson, $maxTicketVentas);

        $currentTicket = (int)$this->pdo->query("SELECT ultimo_ticket FROM `ventas_numerador` WHERE `id` = 1")->fetchColumn();

        if ($targetTicket > $currentTicket) {
            $stmt = $this->pdo->prepare("UPDATE `ventas_numerador` SET `ultimo_ticket` = :ticket WHERE `id` = 1");
            $stmt->execute(['ticket' => $targetTicket]);
            $currentTicket = $targetTicket;
        }

        return [
            'counter_json' => $counterJson,
            'max_ticket_ventas' => $maxTicketVentas,
            'ultimo_ticket_final' => $currentTicket,
        ];
    }
}
