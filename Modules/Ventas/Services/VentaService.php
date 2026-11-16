<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Services;

use App\Core\Auth\Auth;
use App\Core\Database\Connection;
use App\Modules\Articulos\Domain\Articulo;
use App\Modules\Articulos\Services\ArticulosService;
use App\Modules\Caja\Services\CajaService;
use App\Modules\Clientes\Services\ClienteService;
use App\Modules\ListaPrecios\Services\ListaPreciosService;
use App\Modules\Stock\Domain\MovimientoStock;
use App\Modules\Stock\Services\StockService;
use App\Modules\Ventas\Domain\ItemVenta;
use App\Modules\Ventas\Domain\Venta;
use App\Modules\Ventas\Domain\VentaCobro;
use App\Modules\Ventas\Repositories\MySqlVentaRepository;
use App\Modules\Ventas\Repositories\VentaRepositoryInterface;

/**
 * VentaService
 *
 * Capa de servicio y orquestación del TPV / Ventas de mostrador.
 * Respeta la separación arquitectónica:
 * - ArticulosService proporciona identidad técnica y si controla stock.
 * - ListaPreciosService proporciona tarifas comerciales (Público / Empresa).
 * - StockService proporciona disponibilidad física y descuenta inventario.
 * - CajaService asienta en tiempo real los ingresos y reversos en Tesorería.
 * - Ventas coordina los módulos sin acoplarlos.
 */
class VentaService
{
    private VentaRepositoryInterface $repository;
    private ListaPreciosService $listaPreciosService;
    private StockService $stockService;
    private ClienteService $clienteService;
    private ?ArticulosService $articulosService = null;
    private CajaService $cajaService;

    public function __construct(
        ?VentaRepositoryInterface $repository = null,
        ?ListaPreciosService $listaPreciosService = null,
        ?StockService $stockService = null,
        ?ClienteService $clienteService = null,
        ?ArticulosService $articulosService = null,
        ?CajaService $cajaService = null
    ) {
        $this->repository = $repository ?? new MySqlVentaRepository();
        $this->listaPreciosService = $listaPreciosService ?? new ListaPreciosService();
        $this->stockService = $stockService ?? new StockService();
        $this->clienteService = $clienteService ?? new ClienteService();
        $this->articulosService = $articulosService;
        $this->cajaService = $cajaService ?? new CajaService();
    }

    public function getRepository(): VentaRepositoryInterface
    {
        return $this->repository;
    }

    private function getArticulosService(): ArticulosService
    {
        if ($this->articulosService === null) {
            $this->articulosService = new ArticulosService();
        }
        return $this->articulosService;
    }

    /**
     * Búsqueda instantánea de productos y conceptos con información de stock en tiempo real para el TPV.
     *
     * @return array<int, array{
     *     id: string,
     *     codigo: string,
     *     descripcion: string,
     *     categoria: string,
     *     precio: float,
     *     precio_formateado: string,
     *     stock_disponible: ?float,
     *     controla_stock: bool,
     *     unidad: string,
     *     tiene_stock: bool
     * }>
     */
    public function buscarProductosParaTpv(string $termino, int $limite = 25): array
    {
        $encontrados = $this->getArticulosService()->buscarParaVenta($termino, $limite);
        $resultado = [];

        foreach ($encontrados as $item) {
            $controlaStock = (bool)($item['controla_stock'] ?? false);
            $disp = $controlaStock ? (float)($item['stock_actual'] ?? 0.0) : null;
            $esServicio = (($item['tipo_articulo'] ?? '') === Articulo::TIPO_SERVICIO);

            $resultado[] = [
                'id'                => $item['id'],
                'codigo'            => $item['codigo'],
                'descripcion'       => $item['descripcion'] ?? $item['nombre'] ?? '',
                'categoria'         => $item['categoria'] ?? 'General',
                'precio'            => (float)($item['precio_publico'] ?? $item['precio'] ?? 0.0),
                'precio_formateado' => '$ ' . number_format((float)($item['precio_publico'] ?? 0.0), 2, ',', '.'),
                'stock_disponible'  => $disp,
                'controla_stock'    => $controlaStock,
                'es_servicio'       => $esServicio,
                'unidad'            => $item['unidad'] ?? 'u',
                'tiene_stock'       => !$controlaStock || ($disp > 0),
            ];
        }

        return $resultado;
    }

    /**
     * Búsqueda de clientes para el selector del TPV.
     *
     * @return array<int, array{id: string, nombre: string, cuit: ?string, telefono: ?string, direccion: ?string}>
     */
    public function buscarClientesParaTpv(string $termino): array
    {
        $clientes = $this->clienteService->listarClientes($termino, 'activos');
        $lista = [];

        foreach ($clientes as $c) {
            $lista[] = [
                'id'        => $c->id,
                'nombre'    => $c->nombreRazonSocial,
                'cuit'      => $c->cuitDni,
                'telefono'  => $c->telefono,
                'direccion' => $c->direccion,
            ];
        }

        return $lista;
    }

    /**
     * Confirmación atómica de una venta de mostrador.
     *
     * Pasos:
     * 1. Validar carrito e inputs recibidos.
     * 2. Validar existencias físicas en Stock para ítems que controlen inventario.
     * 3. Recalcular todos los subtotales e importes en el servidor (nunca confiar en el JS).
     * 4. Solicitar egresos a Stock como una operación atómica.
     * 5. En caso de fallo en algún egreso, revertir egresos previos (rollback compensatorio).
     * 6. Persistir la venta confirmada con locking seguro temporal + rename.
     *
     * @param array<string, mixed> $payload
     * @return array{success: bool, venta?: Venta, error?: string}
     */
    public function confirmarVenta(array $payload, string $usuario = 'sistema'): array
    {
        $rawItems = $payload['items'] ?? [];
        if (!is_array($rawItems) || empty($rawItems)) {
            return ['success' => false, 'error' => 'El carrito de ventas no contiene ningún producto.'];
        }

        $idempotencyKey = isset($payload['idempotency_key']) && trim((string)$payload['idempotency_key']) !== ''
            ? trim((string)$payload['idempotency_key'])
            : (isset($payload['cart_token']) && trim((string)$payload['cart_token']) !== '' ? trim((string)$payload['cart_token']) : null);

        if ($idempotencyKey !== null) {
            $existente = $this->repository->findByIdempotencyKey($idempotencyKey, $empresaId ?? null)
                ?? $this->repository->getById($idempotencyKey);
            if ($existente !== null) {
                return ['success' => true, 'venta' => $existente, 'duplicado' => true];
            }
        }

        $empresaId = isset($payload['empresa_id']) && (int)$payload['empresa_id'] > 0
            ? (int)$payload['empresa_id']
            : Auth::empresaId();

        // 1. VALIDAR CAJA ABIERTA:
        // Verificar que exista una sesión de Caja abierta correspondiente a la empresa activa y a la Caja Principal.
        // Si no existe, bloquear inmediatamente sin crear sesiones automáticas.
        $cajaPrincipal = $this->cajaService->obtenerCaja(0, $empresaId);
        $sesionCaja = $cajaPrincipal !== null ? $this->cajaService->obtenerSesionAbierta($cajaPrincipal->id, $empresaId) : null;
        if ($sesionCaja === null) {
            return [
                'success' => false,
                'error'   => 'No hay una caja abierta. Debe abrir Caja antes de confirmar la venta.',
            ];
        }

        // 2. Cliente
        $clienteId = isset($payload['cliente_id']) && trim((string)$payload['cliente_id']) !== '' ? trim((string)$payload['cliente_id']) : null;
        $clienteNombre = trim((string)($payload['cliente_nombre'] ?? 'Consumidor final'));
        if ($clienteNombre === '') {
            $clienteNombre = 'Consumidor final';
        }
        $clienteCuit = isset($payload['cliente_cuit']) && trim((string)$payload['cliente_cuit']) !== '' ? trim((string)$payload['cliente_cuit']) : null;
        $clienteCondicionIva = trim((string)($payload['cliente_condicion_iva'] ?? 'Consumidor Final'));
        if ($clienteCondicionIva === '') {
            $clienteCondicionIva = 'Consumidor Final';
        }

        if ($clienteId !== null) {
            $clienteObj = $this->clienteService->obtenerPorId($clienteId);
            if ($clienteObj !== null) {
                $clienteNombre = $clienteObj->nombreRazonSocial;
                if ($clienteCuit === null) {
                    $clienteCuit = $clienteObj->cuitDni;
                }
            }
        }

        // 2. Procesar ítems y verificar disponibilidad de stock en el servidor
        $itemsVenta = [];
        $subtotalServidor = 0.0;
        $egresosRequeridos = []; // [item_stock_id => ['item_venta' => ItemVenta, 'cantidad' => float]]

        foreach ($rawItems as $it) {
            $esManual = !empty($it['es_manual']);
            $articuloId = !empty($it['articulo_id']) 
                ? trim((string)$it['articulo_id']) 
                : (!empty($it['id']) ? trim((string)$it['id']) : null);
            $cantidad = max(0.001, (float)($it['cantidad'] ?? 1.0));
            $precioUnitario = max(0.0, (float)($it['precio_unitario'] ?? $it['precio'] ?? 0.0));
            $codigo = trim((string)($it['codigo'] ?? 'MANUAL'));
            $descripcion = trim((string)($it['descripcion'] ?? 'Producto manual'));
            $unidad = trim((string)($it['unidad'] ?? 'u'));

            if ($esManual || $articuloId === null) {
                // Producto manual/eventual: No controla ni descuenta Stock
                $subtotalLinea = round($cantidad * $precioUnitario, 2);
                $subtotalServidor += $subtotalLinea;

                $itemsVenta[] = new ItemVenta(
                    articuloId: null,
                    codigo: $codigo !== '' ? $codigo : 'MANUAL',
                    descripcion: $descripcion !== '' ? $descripcion : 'Producto manual',
                    cantidad: $cantidad,
                    precioUnitario: $precioUnitario,
                    subtotal: $subtotalLinea,
                    esManual: true,
                    unidad: $unidad
                );
                continue;
            }

            // Identidad desde ArticulosService y tarifas desde ListaPreciosService
            $artMaster = $this->getArticulosService()->obtenerPorId($articuloId);
            $precioMaster = $this->listaPreciosService->obtenerPorId($articuloId);
            if ($artMaster === null && $precioMaster === null) {
                return ['success' => false, 'error' => "El concepto #{$articuloId} no existe en el catálogo maestro."];
            }

            $codigo = $artMaster?->codigo ?? $precioMaster?->codigo ?? 'ART';
            $descripcion = $artMaster?->descripcion ?? $precioMaster?->descripcion ?? 'Artículo';
            $controlaStock = $artMaster ? $artMaster->controlaStock : ($precioMaster ? $precioMaster->controlaStock : false);

            $subtotalLinea = round($cantidad * $precioUnitario, 2);
            $subtotalServidor += $subtotalLinea;

            // Si no controla stock físico (ej: Flete, Colocación, Retiro, Mano de obra):
            // La venta se registra normalmente pero NO genera movimiento físico en Pañol/Stock
            if (!$controlaStock) {
                $itemsVenta[] = new ItemVenta(
                    articuloId: $articuloId,
                    codigo: $codigo,
                    descripcion: $descripcion,
                    cantidad: $cantidad,
                    precioUnitario: $precioUnitario,
                    subtotal: $subtotalLinea,
                    esManual: false,
                    unidad: $artMaster?->unidad ?? $unidad
                );
                continue;
            }

            // Si controla stock, verificar existencia en Pañol
            $itemStock = $this->stockService->obtenerItemPorArticuloId($articuloId);
            if ($itemStock === null) {
                return [
                    'success' => false,
                    'error'   => sprintf(
                        "El artículo '%s' (%s) controla stock pero no tiene registro configurado en el Pañol.",
                        $descripcion,
                        $codigo
                    ),
                ];
            }

            // Producto físico con control de existencias en Pañol / Stock
            $disp = $itemStock->getStockDisponible();
            if ($cantidad > ($disp + 0.0001)) {
                return [
                    'success' => false,
                    'error'   => sprintf(
                        "Stock insuficiente para '%s' (%s): disponible %.2f, solicitado %.2f.",
                        $descripcion,
                        $codigo,
                        $disp,
                        $cantidad
                    ),
                ];
            }

            $itemVenta = new ItemVenta(
                articuloId: $articuloId,
                codigo: $codigo,
                descripcion: $descripcion,
                cantidad: $cantidad,
                precioUnitario: $precioUnitario,
                subtotal: $subtotalLinea,
                esManual: false,
                unidad: $itemStock->unidadStock
            );

            $itemsVenta[] = $itemVenta;
            $egresosRequeridos[] = [
                'item_stock_id' => $itemStock->id,
                'cantidad'      => $cantidad,
                'codigo'        => $codigo,
                'descripcion'   => $descripcion,
            ];
        }

        // 3. Medios y estados de pago
        $formaPago = trim((string)($payload['forma_pago'] ?? 'efectivo'));
        if (!array_key_exists($formaPago, Venta::FORMAS_PAGO_VALIDAS)) {
            $formaPago = 'efectivo';
        }

        $estadoPago = trim((string)($payload['estado_pago'] ?? 'pagado'));
        if (!array_key_exists($estadoPago, Venta::ESTADOS_PAGO_VALIDOS)) {
            $estadoPago = 'pagado';
        }

        // 4. Cálculo seguro del descuento en el backend
        // Validación: Descuento por pago en efectivo aplica únicamente para condición Consumidor Final
        $descuentoTipo = trim((string)($payload['descuento_tipo'] ?? 'porcentaje'));
        $descuentoValor = max(0.0, (float)($payload['descuento_valor'] ?? 0.0));
        $descuentoMonto = 0.0;

        $esConsumidorFinal = (strcasecmp($clienteCondicionIva, 'Consumidor Final') === 0);
        $esEfectivo = ($formaPago === Venta::FORMA_EFECTIVO);

        if ($descuentoValor > 0 && $esConsumidorFinal && $esEfectivo) {
            if ($descuentoTipo === 'monto') {
                $descuentoMonto = min($subtotalServidor, $descuentoValor);
            } else {
                $descuentoTipo = 'porcentaje';
                $descuentoValor = min(100.0, $descuentoValor);
                $descuentoMonto = round($subtotalServidor * ($descuentoValor / 100.0), 2);
            }
        } else {
            $descuentoValor = 0.0;
            $descuentoMonto = 0.0;
        }

        $totalServidor = max(0.0, round($subtotalServidor - $descuentoMonto, 2));

        // 5. IVA
        $ivaPorcentaje = isset($payload['iva_porcentaje']) ? (float)$payload['iva_porcentaje'] : 21.0;
        if ($ivaPorcentaje > 0) {
            $subtotalNeto = round($totalServidor / (1 + ($ivaPorcentaje / 100.0)), 2);
            $ivaMonto = round($totalServidor - $subtotalNeto, 2);
        } else {
            $subtotalNeto = $totalServidor;
            $ivaMonto = 0.0;
        }

        // 5b. Preparar desglose de cobros iniciales y validar montos exactos en centavos
        $totalCents = max(0, (int)round($totalServidor * 100));
        $cobrosSpec = [];
        $cobradoCents = 0;

        if (!empty($payload['cobros']) && is_array($payload['cobros'])) {
            $lineaSeq = 1;
            foreach ($payload['cobros'] as $rawCobro) {
                if (!is_array($rawCobro)) {
                    continue;
                }
                $impCents = max(0, (int)round((float)($rawCobro['importe'] ?? 0.0) * 100));
                if ($impCents <= 0) {
                    continue;
                }

                $medioC = strtolower(trim((string)($rawCobro['medio_pago'] ?? ($rawCobro['forma_pago'] ?? $formaPago))));
                if (!array_key_exists($medioC, Venta::FORMAS_PAGO_VALIDAS)) {
                    $medioC = 'otro';
                }

                $presCobroId = isset($rawCobro['presupuesto_cobro_id']) && (int)$rawCobro['presupuesto_cobro_id'] > 0
                    ? (int)$rawCobro['presupuesto_cobro_id']
                    : null;
                $cajaMovIdExistente = isset($rawCobro['caja_movimiento_id']) && (int)$rawCobro['caja_movimiento_id'] > 0
                    ? (int)$rawCobro['caja_movimiento_id']
                    : null;

                if ($presCobroId !== null) {
                    $yaVinculado = $this->repository->findCobroByPresupuestoCobroId($presCobroId);
                    if ($yaVinculado !== null) {
                        return [
                            'success' => false,
                            'error'   => sprintf('La seña/cobro #%d del presupuesto ya fue vinculada previamente a otra venta.', $presCobroId),
                        ];
                    }
                }

                $conceptoDefault = ($presCobroId !== null)
                    ? VentaCobro::CONCEPTO_SENA_PRESUPUESTO
                    : VentaCobro::CONCEPTO_INICIAL;
                $conceptoC = trim((string)($rawCobro['concepto'] ?? $conceptoDefault));
                if (!array_key_exists($conceptoC, VentaCobro::CONCEPTOS_VALIDOS)) {
                    $conceptoC = $conceptoDefault;
                }

                $cobradoCents += $impCents;
                $cobrosSpec[] = [
                    'linea'                => $lineaSeq++,
                    'importe'              => round($impCents / 100, 2),
                    'importe_cents'        => $impCents,
                    'medio_pago'           => $medioC,
                    'concepto'             => $conceptoC,
                    'presupuesto_cobro_id' => $presCobroId,
                    'caja_movimiento_id'   => $cajaMovIdExistente,
                    'registrar_en_caja'    => ($presCobroId === null) && ($cajaMovIdExistente === null),
                    'referencia'           => isset($rawCobro['referencia']) ? trim((string)$rawCobro['referencia']) : null,
                    'observacion'          => isset($rawCobro['observacion']) ? trim((string)$rawCobro['observacion']) : null,
                    'fecha'                => isset($rawCobro['fecha']) && trim((string)$rawCobro['fecha']) !== '' ? trim((string)$rawCobro['fecha']) : date('Y-m-d H:i:s'),
                    'idempotency_key'      => isset($rawCobro['idempotency_key']) && trim((string)$rawCobro['idempotency_key']) !== '' ? trim((string)$rawCobro['idempotency_key']) : null,
                ];
            }

            if ($cobradoCents > $totalCents && $totalCents > 0) {
                return [
                    'success' => false,
                    'error'   => sprintf(
                        'La suma de los cobros ($ %.2f) supera el total de la venta ($ %.2f).',
                        $cobradoCents / 100,
                        $totalCents / 100
                    ),
                ];
            }

            if (!empty($cobrosSpec)) {
                $formaPago = $cobrosSpec[0]['medio_pago'];
            }
        } else {
            if ($estadoPago === Venta::PAGO_PAGADO) {
                $cobradoCents = array_key_exists('monto_cobrado', $payload)
                    ? min($totalCents, max(0, (int)round((float)$payload['monto_cobrado'] * 100)))
                    : $totalCents;
            } elseif ($estadoPago === Venta::PAGO_PARCIAL) {
                $cobradoCents = min($totalCents, max(0, (int)round((float)($payload['monto_cobrado'] ?? 0.0) * 100)));
            } else {
                $cobradoCents = 0;
            }

            if ($cobradoCents > 0) {
                $cobrosSpec[] = [
                    'linea'                => 1,
                    'importe'              => round($cobradoCents / 100, 2),
                    'importe_cents'        => $cobradoCents,
                    'medio_pago'           => $formaPago,
                    'concepto'             => ($cobradoCents < $totalCents) ? VentaCobro::CONCEPTO_PARCIAL : VentaCobro::CONCEPTO_INICIAL,
                    'presupuesto_cobro_id' => null,
                    'caja_movimiento_id'   => null,
                    'registrar_en_caja'    => true,
                    'referencia'           => null,
                    'observacion'          => null,
                    'fecha'                => date('Y-m-d H:i:s'),
                    'idempotency_key'      => $idempotencyKey !== null ? ($idempotencyKey . '_c1') : null,
                ];
            }
        }

        $origenTipo = trim((string)($payload['origen_tipo'] ?? Venta::ORIGEN_MOSTRADOR));
        if (!in_array($origenTipo, [Venta::ORIGEN_MOSTRADOR, Venta::ORIGEN_COTIZACION, Venta::ORIGEN_PRESUPUESTO], true)) {
            $origenTipo = Venta::ORIGEN_MOSTRADOR;
        }
        $origenId = isset($payload['origen_id']) && (int)$payload['origen_id'] > 0 ? (int)$payload['origen_id'] : null;
        $cotizacionId = isset($payload['cotizacion_id']) && (int)$payload['cotizacion_id'] > 0 ? (int)$payload['cotizacion_id'] : null;
        $presupuestoId = isset($payload['presupuesto_id']) && (int)$payload['presupuesto_id'] > 0 ? (int)$payload['presupuesto_id'] : null;

        // 6. Transacción PDO coordinada e indivisible
        $pdo = null;
        $iniciarTx = false;
        try {
            $pdo = Connection::getPdo();
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $iniciarTx = true;
            }
        } catch (\Throwable) {}

        try {
            $nuevoId = 'vta_' . bin2hex(random_bytes(5));
            $numeroTicket = $this->repository->getNextTicketNumber();

            $venta = new Venta(
                id: $nuevoId,
                numeroTicket: $numeroTicket,
                clienteId: $clienteId,
                clienteNombre: $clienteNombre,
                subtotal: $subtotalServidor,
                descuentoTipo: $descuentoTipo,
                descuentoValor: $descuentoValor,
                descuentoMonto: $descuentoMonto,
                total: $totalServidor,
                formaPago: $formaPago,
                estadoPago: $estadoPago,
                estado: Venta::ESTADO_CONFIRMADA,
                items: $itemsVenta,
                usuario: $usuario,
                observaciones: isset($payload['observaciones']) ? trim((string)$payload['observaciones']) : null,
                clienteCuit: $clienteCuit,
                clienteCondicionIva: $clienteCondicionIva,
                ivaPorcentaje: $ivaPorcentaje,
                ivaMonto: $ivaMonto,
                subtotalNeto: $subtotalNeto,
                fecha: date('Y-m-d H:i:s'),
                empresaId: $empresaId,
                origenTipo: $origenTipo,
                origenId: $origenId,
                cotizacionId: $cotizacionId,
                presupuestoId: $presupuestoId,
                idempotencyKey: $idempotencyKey
            );

            $venta->sincronizarEstadoFinanciero(round($cobradoCents / 100, 2));

            if ($idempotencyKey !== null) {
                $venta->legacySource = 'pos_cart';
                $venta->legacyId = $idempotencyKey;
            }

            // Persistir cabecera y renglones de venta
            $guardado = $this->repository->save($venta);
            if (!$guardado) {
                throw new \RuntimeException('No se pudo guardar el registro de la venta en el almacenamiento.');
            }

            // Ejecutar egresos en Stock dentro de la misma transacción PDO compartida
            $ticketCode = $venta->getCodigoTicket();
            foreach ($egresosRequeridos as $req) {
                $resMov = $this->stockService->registrarMovimiento([
                    'item_stock_id'    => $req['item_stock_id'],
                    'tipo'             => MovimientoStock::TIPO_EGRESO,
                    'cantidad'         => $req['cantidad'],
                    'motivo'           => "Venta mostrador {$ticketCode}",
                    'observacion'      => "Venta mostrador {$ticketCode} - Cliente: {$venta->clienteNombre}",
                    'cliente'          => $venta->clienteNombre,
                    'venta_id'         => $venta->id,
                    'referencia_tipo'  => 'venta',
                    'referencia_id'    => $venta->id,
                    'referencia_numero'=> $ticketCode,
                    'referencia_texto' => $venta->clienteNombre,
                ], $usuario);

                if (!$resMov['success']) {
                    throw new \RuntimeException('Fallo al descontar stock para ' . $req['descripcion'] . ': ' . ($resMov['error'] ?? 'Error desconocido'));
                }
            }

            // Registrar cobros individuales y sus ingresos en Caja sin duplicar señas ya ingresadas
            $usuarioId = Auth::id() ? (int)Auth::id() : null;
            $resumenItems = $this->generarResumenItemsParaCaja($venta);
            $ventaNumericId = ctype_digit((string)$venta->id) ? (int)$venta->id : 0;

            foreach ($cobrosSpec as $spec) {
                $cajaMovId = $spec['caja_movimiento_id'];

                if (!empty($spec['registrar_en_caja']) && $spec['importe'] > 0.0) {
                    $movCaja = $this->cajaService->registrarIngresoVenta(
                        ventaId: $venta->id,
                        numeroTicket: $venta->numeroTicket,
                        total: $spec['importe'],
                        formaPago: $spec['medio_pago'],
                        usuario: $usuario,
                        empresaId: $empresaId,
                        usuarioId: $usuarioId,
                        resumenItems: $resumenItems,
                        lineaOrigen: (int)$spec['linea']
                    );
                    if ($movCaja !== null && $movCaja->id > 0) {
                        $cajaMovId = $movCaja->id;
                    }
                }

                $cobroEntity = new VentaCobro(
                    empresaId: $empresaId,
                    ventaId: $ventaNumericId,
                    linea: (int)$spec['linea'],
                    presupuestoCobroId: $spec['presupuesto_cobro_id'],
                    cajaMovimientoId: $cajaMovId,
                    concepto: $spec['concepto'],
                    importe: $spec['importe'],
                    medioPago: $spec['medio_pago'],
                    fecha: $spec['fecha'],
                    referencia: $spec['referencia'],
                    observacion: $spec['observacion'],
                    estado: VentaCobro::ESTADO_VALIDO,
                    idempotencyKey: $spec['idempotency_key'],
                    usuarioId: $usuarioId,
                    usuario: $usuario
                );

                if ($ventaNumericId > 0) {
                    $cobroEntity = $this->repository->saveCobro($cobroEntity);
                }
                $venta->cobros[] = $cobroEntity;
            }

            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'venta' => $venta];
        } catch (\Throwable $e) {
            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Registrar el error técnico en log para diagnóstico
            error_log('[Ventas] Error al confirmar venta: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            $rawMsg = $e->getMessage();
            if ($idempotencyKey !== null && (
                str_contains($rawMsg, 'uq_ventas_idempotency')
                || str_contains($rawMsg, 'uq_ventas_legacy')
                || (str_contains($rawMsg, '1062') && (str_contains($rawMsg, 'idempotency') || str_contains($rawMsg, 'legacy')))
            )) {
                $existente = $this->repository->findByIdempotencyKey($idempotencyKey, $empresaId ?? null)
                    ?? $this->repository->getById($idempotencyKey);
                if ($existente !== null) {
                    return ['success' => true, 'venta' => $existente, 'duplicado' => true];
                }
            }

            if (str_contains($rawMsg, 'uk_ventas_numero_ticket') || (str_contains($rawMsg, '1062') && str_contains($rawMsg, 'numero_ticket'))) {
                $userMsg = 'No se pudo generar el número de ticket. Intente nuevamente.';
            } elseif (str_contains($rawMsg, 'SQLSTATE') || str_contains($rawMsg, 'Integrity constraint violation')) {
                $userMsg = 'Ocurrió un error al procesar la venta en la base de datos. Intente nuevamente.';
            } else {
                $userMsg = $rawMsg;
            }

            return ['success' => false, 'error' => $userMsg];
        }
    }

    /**
     * Anula una venta confirmada y genera los movimientos de INGRESO compensatorios en Kardex.
     * Nunca borra el registro original ni el egreso histórico.
     *
     * @return array{success: bool, venta?: Venta, error?: string}
     */
    public function anularVenta(string $ventaId, string $motivo = '', string $usuario = 'sistema', ?int $empresaId = null): array
    {
        $pdo = null;
        $iniciarTx = false;
        try {
            $pdo = Connection::getPdo();
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $iniciarTx = true;
            }
        } catch (\Throwable) {}

        try {
            $venta = $this->repository->getById($ventaId);
            if ($venta === null) {
                throw new \RuntimeException('Venta no encontrada.');
            }

            if ($venta->esAnulada()) {
                throw new \RuntimeException('La venta ya se encuentra anulada previamente.');
            }

            $cleanMotivo = trim($motivo);
            if ($cleanMotivo === '') {
                $cleanMotivo = 'Anulación solicitada por operador';
            }

            $venta->estado = Venta::ESTADO_ANULADA;
            $venta->anuladaEl = date('Y-m-d H:i:s');
            $venta->anuladaPor = $usuario;
            $venta->motivoAnulacion = $cleanMotivo;
            $venta->actualizadoEl = date('Y-m-d H:i:s');

            $guardado = $this->repository->save($venta);
            if (!$guardado) {
                throw new \RuntimeException('No se pudo actualizar el estado de la venta.');
            }

            // Reintegro de existencias a Stock
            foreach ($venta->items as $item) {
                if ($item->esManual || $item->articuloId === null) {
                    continue;
                }

                $artMaster = $this->listaPreciosService->obtenerPorId($item->articuloId);
                if ($artMaster !== null && !$artMaster->controlaStock) {
                    continue;
                }

                $itemStock = $this->stockService->obtenerItemPorArticuloId($item->articuloId);
                if ($itemStock === null) {
                    continue;
                }

                $resMov = $this->stockService->registrarMovimiento([
                    'item_stock_id'    => $itemStock->id,
                    'tipo'             => MovimientoStock::TIPO_INGRESO,
                    'cantidad'         => $item->cantidad,
                    'motivo'           => sprintf('Anulación de venta %s: %s', $venta->getCodigoTicket(), $cleanMotivo),
                    'observacion'      => sprintf('Anulación de venta %s: %s', $venta->getCodigoTicket(), $cleanMotivo),
                    'referencia_tipo'  => 'venta_anulacion',
                    'referencia_id'    => $venta->id,
                    'referencia_numero'=> $venta->getCodigoTicket(),
                    'referencia_texto' => $venta->clienteNombre,
                    'cliente'          => $venta->clienteNombre,
                    'venta_id'         => $venta->id,
                ], $usuario);

                if (!$resMov['success']) {
                    throw new \RuntimeException('Fallo al reintegrar stock para ' . $item->descripcion . ': ' . ($resMov['error'] ?? ''));
                }
            }

            // Reintegro financiero compensatorio en Caja (EGRESO sin borrar original)
            $empresaId = $empresaId ?? ($venta->empresaId > 0 ? $venta->empresaId : (Auth::empresaId() ?: 1));
            $usuarioId = Auth::id() ? (int)Auth::id() : null;

            if (!empty($venta->cobros)) {
                foreach ($venta->cobros as $cobro) {
                    if (!$cobro->esValido()) {
                        continue;
                    }

                    $reversoId = null;
                    if ($cobro->presupuestoCobroId === null) {
                        $movReverso = $this->cajaService->registrarEgresoAnulacionVenta(
                            ventaId: $venta->id,
                            numeroTicket: $venta->numeroTicket,
                            total: $cobro->importe,
                            usuario: $usuario,
                            empresaId: $empresaId,
                            usuarioId: $usuarioId,
                            motivo: $cleanMotivo,
                            lineaOrigen: $cobro->linea
                        );
                        $reversoId = $movReverso?->id;
                    }

                    if ($cobro->id > 0) {
                        $this->repository->anularCobro($cobro->id, $usuario, $cleanMotivo, $reversoId);
                    }
                    $cobro->estado = VentaCobro::ESTADO_ANULADO;
                    $cobro->cajaMovimientoReversoId = $reversoId;
                    $cobro->anuladoEl = date('Y-m-d H:i:s');
                    $cobro->anuladoPor = $usuario;
                    $cobro->motivoAnulacion = $cleanMotivo;
                }

                $venta->sincronizarEstadoFinanciero();
                $this->repository->save($venta);
            } elseif ($venta->estadoPago !== Venta::PAGO_PENDIENTE) {
                $this->cajaService->registrarEgresoAnulacionVenta(
                    ventaId: $venta->id,
                    numeroTicket: $venta->numeroTicket,
                    total: $venta->total,
                    usuario: $usuario,
                    empresaId: $empresaId,
                    usuarioId: $usuarioId,
                    motivo: $cleanMotivo,
                    lineaOrigen: 1
                );
                $venta->montoCobrado = 0.0;
                $venta->saldoPendiente = 0.0;
                if ($venta->total > 0.0) {
                    $venta->estadoPago = Venta::PAGO_PENDIENTE;
                }
                $this->repository->save($venta);
            } else {
                $venta->saldoPendiente = 0.0;
                $this->repository->save($venta);
            }

            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'venta' => $venta];
        } catch (\Throwable $e) {
            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Registra un cobro parcial o cancelación de saldo sobre una venta confirmada existente.
     * Garantiza precisión exacta en centavos, idempotencia por clave y asiento en Caja en la misma transacción.
     *
     * @param array<string, mixed> $payload
     * @return array{success: bool, venta?: Venta, cobro?: VentaCobro, duplicado?: bool, error?: string}
     */
    public function registrarCobro(string $ventaId, array $payload, string $usuario = 'sistema'): array
    {
        $importeCents = max(0, (int)round((float)($payload['importe'] ?? 0.0) * 100));
        if ($importeCents <= 0) {
            return ['success' => false, 'error' => 'El importe del cobro debe ser mayor a cero.'];
        }

        $medioPago = strtolower(trim((string)($payload['medio_pago'] ?? ($payload['forma_pago'] ?? Venta::FORMA_EFECTIVO))));
        if (!array_key_exists($medioPago, Venta::FORMAS_PAGO_VALIDAS)) {
            $medioPago = Venta::FORMA_EFECTIVO;
        }

        $idemKey = isset($payload['idempotency_key']) && trim((string)$payload['idempotency_key']) !== ''
            ? trim((string)$payload['idempotency_key'])
            : null;

        $pdo = null;
        $iniciarTx = false;
        try {
            $pdo = Connection::getPdo();
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $iniciarTx = true;
            }
        } catch (\Throwable) {}

        try {
            $venta = $this->repository->getById($ventaId);
            if ($venta === null) {
                throw new \RuntimeException('Venta no encontrada.');
            }
            if ($venta->esAnulada()) {
                throw new \RuntimeException('No se puede registrar un cobro sobre una venta anulada.');
            }

            $ventaNumericId = ctype_digit((string)$venta->id) ? (int)$venta->id : 0;

            if ($idemKey !== null && $ventaNumericId > 0) {
                $cobroExistente = $this->repository->findCobroByIdempotencyKey($ventaNumericId, $idemKey);
                if ($cobroExistente !== null) {
                    if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                        $pdo->commit();
                    }
                    return ['success' => true, 'venta' => $venta, 'cobro' => $cobroExistente, 'duplicado' => true];
                }
            }

            // Recalcular saldo actual de forma autoritativa
            if (!empty($venta->cobros)) {
                $venta->sincronizarEstadoFinanciero();
            }
            $saldoCents = max(0, (int)round($venta->saldoPendiente * 100));
            if ($saldoCents <= 0) {
                throw new \RuntimeException('La venta ya se encuentra totalmente pagada (sin saldo pendiente).');
            }
            if ($importeCents > $saldoCents) {
                throw new \RuntimeException(sprintf(
                    'El importe ingresado ($ %.2f) supera el saldo pendiente ($ %.2f).',
                    $importeCents / 100,
                    $saldoCents / 100
                ));
            }

            $importeFloat = round($importeCents / 100, 2);
            $empresaId = $venta->empresaId > 0 ? $venta->empresaId : (Auth::empresaId() ?: 1);
            $usuarioId = Auth::id() ? (int)Auth::id() : null;

            $linea = $ventaNumericId > 0
                ? $this->repository->getNextLineaCobro($ventaNumericId)
                : (count($venta->cobros) + 1);

            $resumenItems = $this->generarResumenItemsParaCaja($venta);
            $movCaja = $this->cajaService->registrarIngresoVenta(
                ventaId: $venta->id,
                numeroTicket: $venta->numeroTicket,
                total: $importeFloat,
                formaPago: $medioPago,
                usuario: $usuario,
                empresaId: $empresaId,
                usuarioId: $usuarioId,
                resumenItems: $resumenItems,
                lineaOrigen: $linea
            );

            $conceptoDefault = ($importeCents === $saldoCents) ? VentaCobro::CONCEPTO_SALDO : VentaCobro::CONCEPTO_PARCIAL;
            $concepto = trim((string)($payload['concepto'] ?? $conceptoDefault));
            if (!array_key_exists($concepto, VentaCobro::CONCEPTOS_VALIDOS)) {
                $concepto = $conceptoDefault;
            }

            $cobro = new VentaCobro(
                empresaId: $empresaId,
                ventaId: $ventaNumericId,
                linea: $linea,
                cajaMovimientoId: $movCaja?->id,
                concepto: $concepto,
                importe: $importeFloat,
                medioPago: $medioPago,
                fecha: isset($payload['fecha']) && trim((string)$payload['fecha']) !== '' ? trim((string)$payload['fecha']) : date('Y-m-d H:i:s'),
                referencia: isset($payload['referencia']) ? trim((string)$payload['referencia']) : null,
                observacion: isset($payload['observacion']) ? trim((string)$payload['observacion']) : null,
                estado: VentaCobro::ESTADO_VALIDO,
                idempotencyKey: $idemKey,
                usuarioId: $usuarioId,
                usuario: $usuario
            );

            if ($ventaNumericId > 0) {
                $cobro = $this->repository->saveCobro($cobro);
            }

            $venta->cobros[] = $cobro;
            $venta->sincronizarEstadoFinanciero();
            $venta->actualizadoEl = date('Y-m-d H:i:s');
            $this->repository->save($venta);

            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'venta' => $venta, 'cobro' => $cobro];
        } catch (\Throwable $e) {
            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($idemKey !== null && isset($ventaNumericId) && $ventaNumericId > 0) {
                $msg = $e->getMessage();
                if (str_contains($msg, 'uq_vc_idempotency') || (str_contains($msg, '1062') && str_contains($msg, 'idempotency'))) {
                    $cobroExistente = $this->repository->findCobroByIdempotencyKey($ventaNumericId, $idemKey);
                    $ventaRecargada = $this->repository->getById($ventaId);
                    if ($cobroExistente !== null && $ventaRecargada !== null) {
                        return ['success' => true, 'venta' => $ventaRecargada, 'cobro' => $cobroExistente, 'duplicado' => true];
                    }
                }
            }

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Genera un resumen conciso y legible de los ítems de la venta para el libro diario de Caja.
     * Ejemplo 1 ítem: "Mosquitero corredizo 1,20 × 1,00"
     * Ejemplo múltiples: "3 artículos · Mosquitero, Vidrio 3+3, Colocación"
     */
    public function generarResumenItemsParaCaja(Venta $venta): string
    {
        $items = $venta->items;
        if (empty($items)) {
            return '';
        }

        if (count($items) === 1) {
            return trim($items[0]->descripcion);
        }

        $count = count($items);
        $nombres = [];
        foreach ($items as $it) {
            $desc = trim($it->descripcion);
            if ($desc !== '' && !in_array($desc, $nombres, true)) {
                $nombres[] = $desc;
            }
        }
        $lista = implode(', ', $nombres);
        if (mb_strlen($lista) > 160) {
            $lista = mb_substr($lista, 0, 157) . '...';
        }

        return sprintf('%d artículos · %s', $count, $lista);
    }

    /**
     * @return array<int, Venta>
     */
    public function listarVentas(
        ?string $termino = null,
        ?string $estado = null,
        ?string $estadoPago = null,
        ?string $formaPago = null,
        ?string $fecha = null,
        ?string $fechaDesde = null,
        ?string $fechaHasta = null
    ): array {
        return $this->repository->search(
            termino: $termino,
            estado: $estado,
            estadoPago: $estadoPago,
            formaPago: $formaPago,
            fecha: $fecha,
            fechaDesde: $fechaDesde,
            fechaHasta: $fechaHasta
        );
    }

    public function obtenerVentaPorId(string $id): ?Venta
    {
        return $this->repository->getById($id);
    }

    /**
     * Alias de compatibilidad para obtención de venta.
     */
    public function obtenerVenta(string $id): ?Venta
    {
        return $this->obtenerVentaPorId($id);
    }

    /**
     * Retorna las métricas y KPIs para el tablero del TPV.
     *
     * @return array{
     *     ventas_hoy: float,
     *     ventas_hoy_formateado: string,
     *     tickets_hoy: int,
     *     pendientes_cobro: float,
     *     pendientes_cobro_formateado: string,
     *     stock_critico: int
     * }
     */
    public function obtenerKpisTpv(): array
    {
        return $this->obtenerMetricasDashboard();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerMetricasDashboard(): array
    {
        $kpisRepo = $this->repository->getMetricasKpi();
        $metricasStock = $this->stockService->obtenerMetricas();
        $critico = ($metricasStock['stock_bajo'] ?? 0) + ($metricasStock['sin_stock'] ?? 0);

        return [
            'ventas_hoy_monto'            => (float)($kpisRepo['ventas_hoy_monto'] ?? 0.0),
            'ventas_hoy_formateado'       => '$ ' . number_format((float)($kpisRepo['ventas_hoy_monto'] ?? 0.0), 2, ',', '.'),
            'ventas_hoy_tickets'          => (int)($kpisRepo['ventas_hoy_tickets'] ?? 0),
            'variacion_monto_ayer'        => (float)($kpisRepo['variacion_monto_ayer'] ?? 0.0),
            'variacion_tickets_ayer'      => (float)($kpisRepo['variacion_tickets_ayer'] ?? 0.0),
            'pendientes_monto'            => (float)($kpisRepo['pendientes_monto'] ?? 0.0),
            'pendientes_formateado'       => '$ ' . number_format((float)($kpisRepo['pendientes_monto'] ?? 0.0), 2, ',', '.'),
            'pendientes_tickets'          => (int)($kpisRepo['pendientes_tickets'] ?? 0),
            'stock_critico'               => $critico,
            'stock_critico_total'         => $critico,
        ];
    }
}
