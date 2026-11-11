<?php

declare(strict_types=1);

namespace App\Modules\Stock\Services;

use App\Modules\Articulos\Domain\Articulo;
use App\Modules\Articulos\Services\ArticulosService;
use App\Modules\Stock\Domain\ItemStock;
use App\Modules\Stock\Domain\MovimientoStock;
use App\Modules\Stock\Repositories\MySqlStockRepository;
use App\Modules\Stock\Repositories\StockRepositoryInterface;

/**
 * StockService
 *
 * Lógica de negocio del módulo Pañol / Stock.
 * Administra inventario físico, existencias y movimientos auditables (Kardex).
 * 
 * Regla arquitectónica:
 * Stock depende exclusivamente del catálogo maestro de Artículos.
 * Stock NO depende de Lista de Precios.
 * Articulos es la única fuente de verdad para identidad técnica, descripciones, categorías y proveedores.
 */
class StockService
{
    private StockRepositoryInterface $repository;
    private ?ArticulosService $articulosService = null;

    public function __construct(
        ?StockRepositoryInterface $repository = null,
        mixed $articulosService = null,
        mixed $legacyArg = null
    ) {
        $this->repository = $repository ?? new MySqlStockRepository();
        if ($articulosService instanceof ArticulosService) {
            $this->articulosService = $articulosService;
        } elseif ($legacyArg instanceof ArticulosService) {
            $this->articulosService = $legacyArg;
        }
    }

    public function getRepository(): StockRepositoryInterface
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
     * Retorna el listado consolidado de inventario.
     *
     * @return array<int, array{
     *     item: ItemStock,
     *     articulo: ?Articulo,
     *     codigo: string,
     *     descripcion: string,
     *     categoria: string,
     *     proveedor: string,
     *     precio_unitario: float,
     *     stock_actual: float,
     *     stock_reservado: float,
     *     stock_disponible: float,
     *     stock_minimo: float,
     *     unidad: string,
     *     unidad_legible: string,
     *     ubicacion: string,
     *     estado: string,
     *     valor_estimado: float
     * }>
     */
    public function listarInventario(
        ?string $busqueda = null,
        ?string $categoria = null,
        ?string $proveedor = null,
        ?string $estado = null
    ): array {
        $items = $this->repository->getAllItems();
        $resultado = [];

        $term = $busqueda !== null ? mb_strtolower(trim($busqueda)) : '';
        $catFiltro = $categoria !== null ? mb_strtolower(trim($categoria)) : '';
        $provFiltro = $proveedor !== null ? mb_strtolower(trim($proveedor)) : '';
        $estadoFiltro = $estado !== null ? mb_strtoupper(trim($estado)) : '';

        foreach ($items as $item) {
            if (!$item->activo) {
                continue;
            }

            // Consulta de identidad al Maestro Único de Artículos
            $artMaster = null;
            if (!empty($item->articuloId)) {
                $artMaster = $this->getArticulosService()->obtenerPorId($item->articuloId);
                if ($artMaster !== null && !$artMaster->controlaStock) {
                    continue;
                }
            }

            // Datos de identificación: exclusivamente Articulo (Maestro Único) o ficha propia de Stock
            $codigo = $artMaster?->codigo ?? $item->codigo ?? 'SIN-CODIGO';
            $descripcion = $artMaster?->descripcion ?? $item->descripcion ?? 'Material / Insumo sin descripción';
            $cat = $artMaster?->getEtiquetaCategoria() ?? $item->categoria ?? 'Pañol';
            $prov = $artMaster?->getProveedorLegible() ?? 'Taller / Insumos';
            $precio = (float)($artMaster?->precioPublico ?? ($artMaster?->precio ?? 0.0));
            $ubicacion = $item->ubicacion ?? '—';

            // 1. Filtro de búsqueda (código, descripción o ubicación)
            if ($term !== '') {
                $match = str_contains(mb_strtolower($codigo), $term)
                    || str_contains(mb_strtolower($descripcion), $term)
                    || str_contains(mb_strtolower($ubicacion), $term);
                if (!$match) {
                    continue;
                }
            }

            // 2. Filtro de categoría
            if ($catFiltro !== '' && $catFiltro !== 'todas') {
                if (mb_strtolower($cat) !== $catFiltro) {
                    continue;
                }
            }

            // 3. Filtro de proveedor
            if ($provFiltro !== '' && $provFiltro !== 'todos') {
                if (mb_strtolower($prov) !== $provFiltro) {
                    continue;
                }
            }

            // 4. Filtro de estado
            $itemEstado = $item->getEstado();
            if ($estadoFiltro !== '' && $estadoFiltro !== 'TODOS') {
                if ($estadoFiltro === 'CRITICO') {
                    if (!$item->isCritico()) {
                        continue;
                    }
                } elseif ($itemEstado !== $estadoFiltro) {
                    continue;
                }
            }

            $resultado[] = [
                'item'             => $item,
                'articulo'         => $artMaster,
                'codigo'           => $codigo,
                'descripcion'      => $descripcion,
                'categoria'        => $cat,
                'proveedor'        => $prov,
                'precio_unitario'  => $precio,
                'stock_actual'     => $item->stockActual,
                'stock_reservado'  => $item->stockReservado,
                'stock_disponible' => $item->getStockDisponible(),
                'stock_minimo'     => $item->stockMinimo,
                'unidad'           => $item->unidadStock,
                'unidad_legible'   => $item->getNombreUnidadLegible(),
                'ubicacion'        => $ubicacion,
                'estado'           => $itemEstado,
                'valor_estimado'   => 0.0, // Pendiente de costos de compra (no valorizar con precios comerciales)
            ];
        }

        // Ordenar alfabéticamente por código
        usort($resultado, function (array $a, array $b): int {
            return strnatcasecmp($a['codigo'], $b['codigo']);
        });

        return $resultado;
    }

    /**
     * Retorna las métricas y KPIs generales del inventario.
     *
     * @return array{
     *     total_items: int,
     *     total_articulos: int,
     *     stock_bajo: int,
     *     sin_stock: int,
     *     stock_normal: int,
     *     valor_total_inventario: float,
     *     valor_formateado: string,
     *     valor_pendiente: bool
     * }
     */
    public function obtenerMetricas(): array
    {
        $items = $this->repository->getAllItems();
        $total = 0;
        $bajo = 0;
        $sinStock = 0;
        $normal = 0;

        foreach ($items as $item) {
            if (!$item->activo) {
                continue;
            }

            if (!empty($item->articuloId)) {
                $artMaster = $this->getArticulosService()->obtenerPorId($item->articuloId);
                if ($artMaster !== null && !$artMaster->controlaStock) {
                    continue;
                }
            }

            $total++;
            $estado = $item->getEstado();

            if ($estado === ItemStock::ESTADO_AGOTADO) {
                $sinStock++;
            } elseif ($estado === ItemStock::ESTADO_BAJO) {
                $bajo++;
            } else {
                $normal++;
            }
        }

        return [
            'total_items'            => $total,
            'total_articulos'        => $total,
            'stock_bajo'             => $bajo,
            'sin_stock'              => $sinStock,
            'stock_normal'           => $normal,
            'valor_total_inventario' => 0.0, // No usar precios comerciales para valorizar el inventario
            'valor_formateado'       => 'Pendiente (Costo compras)',
            'valor_pendiente'        => true,
        ];
    }

    /**
     * Configura o da de alta un ítem en Stock.
     * La vinculación con Lista de Precios es opcional.
     * Puede recibir:
     * - 'articulo_id' (o 'lista_precio_id'): ID del concepto comercial (opcional)
     * - 'codigo': código del material / insumo
     * - 'descripcion': nombre / detalle del material
     * - 'categoria': rubro o categoría de pañol
     * - 'unidad_stock': unidad física de medida
     * - 'stock_minimo': umbral crítico
     * - 'ubicacion': ubicación en taller/estante
     * - 'stock_inicial': saldo inicial (genera ingreso en Kardex)
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, item?: ItemStock, error?: string}
     */
    public function configurarItem(array $datos, string $usuario = 'sistema'): array
    {
        $articuloId = trim((string)($datos['articulo_id'] ?? $datos['lista_precio_id'] ?? ''));
        if ($articuloId === '') {
            $articuloId = null;
        }

        $codigo = trim((string)($datos['codigo'] ?? ''));
        $descripcion = trim((string)($datos['descripcion'] ?? ''));
        $categoria = isset($datos['categoria']) ? trim((string)$datos['categoria']) : null;

        // Si se vinculó a un Artículo del catálogo maestro, verificar y adoptar valores por defecto
        if ($articuloId !== null) {
            $artMaster = $this->getArticulosService()->obtenerPorId($articuloId);
            if ($artMaster !== null && !$artMaster->controlaStock) {
                return ['success' => false, 'error' => 'El artículo especificado no controla stock físico (es un servicio o concepto no inventariable).'];
            }
            if ($artMaster === null) {
                return ['success' => false, 'error' => 'El artículo especificado no existe en el catálogo maestro.'];
            }
            if ($codigo === '') {
                $codigo = $artMaster->codigo;
            }
            if ($descripcion === '') {
                $descripcion = $artMaster->descripcion ?: $artMaster->nombre;
            }
            if ($categoria === null || $categoria === '') {
                $categoria = $artMaster->categoria;
            }
        } else {
            // Material independiente de Pañol (tornillos, burletes, consumibles)
            if ($descripcion === '') {
                return ['success' => false, 'error' => 'Debe ingresar una descripción o nombre para el material/insumo.'];
            }
            if ($codigo === '') {
                $codigo = 'STK-' . strtoupper(bin2hex(random_bytes(3)));
            }
        }

        $unidad = trim((string)($datos['unidad_stock'] ?? 'unidad'));
        if (!array_key_exists($unidad, ItemStock::UNIDADES_VALIDAS)) {
            $unidad = 'unidad';
        }

        $stockMinimo = max(0.0, (float)($datos['stock_minimo'] ?? 0.0));
        $ubicacion = isset($datos['ubicacion']) ? trim((string)$datos['ubicacion']) : null;
        if ($ubicacion === '') {
            $ubicacion = null;
        }

        $stockActualDeseado = null;
        if (isset($datos['stock_actual']) && $datos['stock_actual'] !== '' && is_numeric($datos['stock_actual'])) {
            $stockActualDeseado = max(0.0, (float)$datos['stock_actual']);
        } elseif (isset($datos['stock_inicial']) && $datos['stock_inicial'] !== '' && is_numeric($datos['stock_inicial'])) {
            $stockActualDeseado = max(0.0, (float)$datos['stock_inicial']);
        }

        if ($stockActualDeseado !== null) {
            $stockActualDeseado = round($stockActualDeseado, 4);
            if (abs($stockActualDeseado - round($stockActualDeseado)) < 0.0001) {
                $stockActualDeseado = (float)round($stockActualDeseado);
            }
        }

        // Verificar si ya existe ItemStock por articuloId o por código
        $existente = null;
        if ($articuloId !== null) {
            $existente = $this->repository->getItemByArticuloId($articuloId);
        }
        if ($existente === null && $codigo !== '') {
            $existente = $this->repository->getItemByCodigo($codigo);
        }

        if ($existente !== null) {
            $existente->codigo = $codigo;
            $existente->descripcion = $descripcion;
            if ($categoria !== null) {
                $existente->categoria = $categoria;
            }
            if ($articuloId !== null) {
                $existente->articuloId = $articuloId;
            }
            $existente->unidadStock = $unidad;
            $existente->stockMinimo = $stockMinimo;
            $existente->ubicacion = $ubicacion;
            $existente->actualizadoEl = date('Y-m-d H:i:s');

            // Si se definió un stock actual y es diferente al stock actual registrado, registrar movimiento de ajuste
            if ($stockActualDeseado !== null && abs($stockActualDeseado - $existente->stockActual) > 0.0001) {
                $diff = $stockActualDeseado - $existente->stockActual;
                $tipoMov = $diff > 0 ? MovimientoStock::TIPO_AJUSTE_POSITIVO : MovimientoStock::TIPO_AJUSTE_NEGATIVO;
                $cantAbs = abs($diff);
                $motivo = sprintf('Ajuste de inventario en configuración (de %.2f a %.2f)', $existente->stockActual, $stockActualDeseado);

                $mov = new MovimientoStock(
                    id: 'mov_' . bin2hex(random_bytes(5)),
                    itemStockId: $existente->id,
                    tipo: $tipoMov,
                    cantidad: $cantAbs,
                    stockAnterior: $existente->stockActual,
                    stockResultante: $stockActualDeseado,
                    motivo: $motivo,
                    observacion: $motivo,
                    referenciaTipo: 'ajuste_configuracion',
                    referenciaId: $existente->id,
                    referenciaTexto: 'Ajuste en configuración de stock',
                    usuario: $usuario,
                    fecha: date('Y-m-d H:i:s')
                );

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
                    $existente->stockActual = $stockActualDeseado;
                    $existente->recalcularEstado();
                    $ok = $this->repository->saveItem($existente);
                    if (!$ok) {
                        throw new \RuntimeException('No se pudo guardar la configuración de stock.');
                    }
                    $this->repository->saveMovimiento($mov);
                    if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                        $pdo->commit();
                    }
                    return ['success' => true, 'item' => $existente];
                } catch (\Throwable $e) {
                    if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    return ['success' => false, 'error' => $e->getMessage()];
                }
            }

            $ok = $this->repository->saveItem($existente);
            return $ok
                ? ['success' => true, 'item' => $existente]
                : ['success' => false, 'error' => 'No se pudo guardar la configuración de stock.'];
        }

        $stockInicialReal = $stockActualDeseado ?? 0.0;

        // Crear nuevo ItemStock
        $nuevoId = 'stk_' . bin2hex(random_bytes(5));
        $item = new ItemStock(
            id: $nuevoId,
            articuloId: $articuloId,
            codigo: $codigo,
            descripcion: $descripcion,
            categoria: $categoria,
            unidadStock: $unidad,
            stockActual: $stockInicialReal,
            stockReservado: 0.0,
            stockMinimo: $stockMinimo,
            ubicacion: $ubicacion,
            activo: true
        );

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
            $ok = $this->repository->saveItem($item);
            if (!$ok) {
                throw new \RuntimeException('Error al persistir la configuración de stock.');
            }

            // Si se definió un stock inicial mayor a 0, registrar movimiento de auditoría en Kardex
            if ($stockInicialReal > 0.0001) {
                $movInicial = new MovimientoStock(
                    id: 'mov_' . bin2hex(random_bytes(5)),
                    itemStockId: $item->id,
                    tipo: MovimientoStock::TIPO_INGRESO,
                    cantidad: $stockInicialReal,
                    stockAnterior: 0.0,
                    stockResultante: $stockInicialReal,
                    motivo: 'Inventario / Carga inicial de existencias',
                    referenciaTipo: 'inventario_inicial',
                    referenciaId: $item->id,
                    referenciaTexto: 'Alta de ítem en Pañol / Stock',
                    usuario: $usuario,
                    fecha: date('Y-m-d H:i:s')
                );
                $this->repository->saveMovimiento($movInicial);
            }

            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return ['success' => true, 'item' => $item];
        } catch (\Throwable $e) {
            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Alias de compatibilidad para configurarItem.
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, item?: ItemStock, error?: string}
     */
    public function configurarStock(array $datos, string $usuario = 'sistema'): array
    {
        return $this->configurarItem($datos, $usuario);
    }

    /**
     * Registra un movimiento auditable en el Kardex (INGRESO, EGRESO, AJUSTE_POSITIVO, AJUSTE_NEGATIVO).
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, movimiento?: MovimientoStock, item?: ItemStock, error?: string}
     */
    public function registrarMovimiento(array $datos, string $usuario = 'sistema'): array
    {
        $itemStockId = trim((string)($datos['item_stock_id'] ?? ''));
        $item = null;
        if ($itemStockId !== '') {
            $item = $this->repository->getItemById($itemStockId);
        }

        if ($item === null) {
            // Intentar buscar por item_id o articulo_id canónico
            $artId = trim((string)($datos['item_id'] ?? $datos['articulo_id'] ?? ''));
            if ($artId !== '') {
                $item = $this->repository->getItemByArticuloId($artId);
                if ($item === null) {
                    $artMaster = $this->getArticulosService()->obtenerPorId($artId);
                    if ($artMaster !== null && $artMaster->controlaStock) {
                        $resCfg = $this->configurarItem([
                            'articulo_id'  => $artMaster->id,
                            'codigo'       => $artMaster->codigo,
                            'descripcion'  => $artMaster->descripcion ?: $artMaster->nombre,
                            'unidad_stock' => $artMaster->unidad,
                        ], $usuario);
                        $item = $resCfg['item'] ?? null;
                    }
                }
            }
        }

        if ($item === null) {
            return ['success' => false, 'error' => 'No se encontró el ítem de stock especificado.'];
        }

        $tipoRaw = trim((string)($datos['tipo'] ?? $datos['tipo_movimiento'] ?? ''));
        $tipo = MovimientoStock::normalizarTipo($tipoRaw);

        // Si es AJUSTE genérico, resolver a POSITIVO o NEGATIVO según la diferencia o signo
        if ($tipo === MovimientoStock::TIPO_AJUSTE) {
            $diferencia = null;
            if (isset($datos['diferencia']) && is_numeric($datos['diferencia'])) {
                $diferencia = (float)$datos['diferencia'];
            } elseif (isset($datos['stock_fisico']) && is_numeric($datos['stock_fisico'])) {
                $diferencia = (float)$datos['stock_fisico'] - $item->stockActual;
            } elseif (isset($datos['signo']) && $datos['signo'] === '-') {
                $diferencia = -1 * abs((float)($datos['cantidad'] ?? 0.0));
            } elseif (isset($datos['cantidad'])) {
                $diferencia = (float)$datos['cantidad'];
            }

            if ($diferencia === null || abs($diferencia) < 0.0001) {
                return ['success' => false, 'error' => 'La diferencia de ajuste no puede ser cero.'];
            }

            if ($diferencia > 0) {
                $tipo = MovimientoStock::TIPO_AJUSTE_POSITIVO;
                $datos['cantidad'] = $diferencia;
            } else {
                $tipo = MovimientoStock::TIPO_AJUSTE_NEGATIVO;
                $datos['cantidad'] = abs($diferencia);
            }
        }

        if (!array_key_exists($tipo, MovimientoStock::TIPOS_VALIDOS)) {
            return ['success' => false, 'error' => "El tipo de movimiento '{$tipoRaw}' no es válido."];
        }

        $cantidad = (float)($datos['cantidad'] ?? 0.0);
        if ($cantidad <= 0.0001) {
            return ['success' => false, 'error' => 'La cantidad debe ser mayor a 0.'];
        }

        $motivo = trim((string)($datos['motivo'] ?? $datos['observacion'] ?? ''));
        if ($motivo === '') {
            $motivo = MovimientoStock::TIPOS_VALIDOS[$tipo] ?? 'Movimiento de stock';
        }

        // Gestión transaccional con bloqueo de concurrencia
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
            // Si el repositorio soporta bloqueo (MySqlStockRepository), bloquear fila con FOR UPDATE
            if ($this->repository instanceof MySqlStockRepository) {
                $itemBloqueado = $this->repository->getItemById($item->id, true);
                if ($itemBloqueado !== null) {
                    $item = $itemBloqueado;
                }
            }

            $stockAnterior = $item->stockActual;
            $stockResultante = $stockAnterior;

            // Movimiento temporal para evaluar signo con regla semántica
            $tmpMov = new MovimientoStock(
                id: 'tmp',
                itemStockId: $item->id,
                tipo: $tipo,
                cantidad: $cantidad,
                stockAnterior: $stockAnterior,
                stockResultante: $stockResultante,
                motivo: $motivo
            );

            if ($tmpMov->esPositivo()) {
                $stockResultante = round($stockAnterior + $cantidad, 4);
            } else {
                // Egreso, Venta, Entrega Interna, Ajuste Negativo: Validar existencia suficiente
                if ($cantidad > ($stockAnterior + 0.0001)) {
                    if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    return [
                        'success' => false,
                        'error'   => sprintf(
                            'Existencia insuficiente. Stock actual: %s %s. Solicitado: %s %s.',
                            ItemStock::formatearCantidad($stockAnterior),
                            $item->getNombreUnidadLegible(),
                            ItemStock::formatearCantidad($cantidad),
                            $item->getNombreUnidadLegible()
                        ),
                    ];
                }
                $stockResultante = round($stockAnterior - $cantidad, 4);
            }

            if (abs($stockResultante - round($stockResultante)) < 0.0001) {
                $stockResultante = (float)round($stockResultante);
            }

            // Crear movimiento auditable con trazabilidad completa
            $movId = 'mov_' . bin2hex(random_bytes(5));
            $observacion = !empty($datos['observacion'])
                ? trim((string)$datos['observacion'])
                : (!empty($datos['referencia_texto']) ? trim((string)$datos['referencia_texto']) : $motivo);

            $movimiento = new MovimientoStock(
                id: $movId,
                itemStockId: $item->id,
                tipo: $tipo,
                cantidad: $cantidad,
                stockAnterior: $stockAnterior,
                stockResultante: $stockResultante,
                motivo: $motivo,
                referenciaTipo: !empty($datos['referencia_tipo']) ? trim((string)$datos['referencia_tipo']) : null,
                referenciaId: !empty($datos['referencia_id']) ? trim((string)$datos['referencia_id']) : null,
                referenciaTexto: !empty($datos['referencia_texto']) ? trim((string)$datos['referencia_texto']) : null,
                usuario: $usuario,
                fecha: date('Y-m-d H:i:s'),
                itemId: $item->getItemId(),
                observacion: $observacion,
                empleado: !empty($datos['empleado']) ? trim((string)$datos['empleado']) : null,
                obra: !empty($datos['obra']) ? trim((string)$datos['obra']) : null,
                cliente: !empty($datos['cliente']) ? trim((string)$datos['cliente']) : null,
                ventaId: !empty($datos['venta_id']) ? trim((string)$datos['venta_id']) : null,
                compraId: !empty($datos['compra_id']) ? trim((string)$datos['compra_id']) : null
            );

            // Guardar movimiento y actualizar ítem atómicamente
            $okMov = $this->repository->saveMovimiento($movimiento);
            if (!$okMov) {
                throw new \RuntimeException('Error al guardar el movimiento en el Kardex.');
            }

            $item->stockActual = $stockResultante;
            $item->actualizadoEl = date('Y-m-d H:i:s');
            $okItem = $this->repository->saveItem($item);
            if (!$okItem) {
                throw new \RuntimeException('Error al actualizar existencias en stock_items.');
            }

            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return [
                'success'      => true,
                'stock_actual' => (float)$item->stockActual,
                'unidad_stock' => (string)$item->unidadStock,
                'movimiento'   => $movimiento,
                'item'         => $item,
            ];
        } catch (\Throwable $e) {
            if ($iniciarTx && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Entrega de material del pañol a un empleado para una obra/trabajo determinado.
     * Genera egresos de existencias de tipo ENTREGA_INTERNA identificando empleado y obra.
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, movimientos?: array<int, MovimientoStock>, mensaje?: string, error?: string}
     */
    public function entregarMaterial(array $datos, string $usuario = 'sistema'): array
    {
        $empleado = trim((string)($datos['empleado'] ?? ''));
        if ($empleado === '') {
            return ['success' => false, 'error' => 'Debe identificar al empleado que retira el material.'];
        }

        $obra = !empty($datos['obra']) ? trim((string)$datos['obra']) : null;
        $observacionGeneral = !empty($datos['observacion']) ? trim((string)$datos['observacion']) : null;

        // Normalizar lista de ítems: soporta entrega en lote o ítem individual
        $lineas = [];
        if (!empty($datos['items']) && is_array($datos['items'])) {
            $lineas = $datos['items'];
        } elseif (isset($datos['cantidad'])) {
            $lineas = [$datos];
        }

        if (empty($lineas)) {
            return ['success' => false, 'error' => 'No se indicaron ítems para la entrega de material.'];
        }

        // 1. Pre-validación: existencia suficiente en todos los ítems antes de mutar
        $itemsValidados = [];
        foreach ($lineas as $idx => $linea) {
            $cant = (float)($linea['cantidad'] ?? 0.0);
            if ($cant <= 0.0001) {
                return ['success' => false, 'error' => 'La cantidad para la línea #' . ($idx + 1) . ' debe ser mayor a 0.'];
            }

            $itemStockId = trim((string)($linea['item_stock_id'] ?? ''));
            $item = null;
            if ($itemStockId !== '') {
                $item = $this->repository->getItemById($itemStockId);
            }
            if ($item === null) {
                $itemId = trim((string)($linea['item_id'] ?? $linea['articulo_id'] ?? ''));
                if ($itemId !== '') {
                    $item = $this->repository->getItemByArticuloId($itemId);
                }
            }

            if ($item === null) {
                return ['success' => false, 'error' => 'No se encontró el ítem de stock para la línea #' . ($idx + 1) . '.'];
            }

            if ($cant > ($item->stockActual + 0.0001)) {
                $nombre = $item->descripcion ?? $item->codigo ?? 'Ítem';
                return [
                    'success' => false,
                    'error'   => sprintf(
                        "Stock insuficiente para '%s': disponible %.2f %s, solicitado %.2f %s.",
                        $nombre,
                        $item->stockActual,
                        $item->getNombreUnidadLegible(),
                        $cant,
                        $item->getNombreUnidadLegible()
                    ),
                ];
            }

            $itemsValidados[] = [
                'item'        => $item,
                'cantidad'    => $cant,
                'observacion' => !empty($linea['observacion']) ? trim((string)$linea['observacion']) : $observacionGeneral,
            ];
        }

        // 2. Ejecutar egresos de entrega interna
        $movimientos = [];
        $egresosEjecutados = [];

        foreach ($itemsValidados as $val) {
            $item = $val['item'];
            $cant = $val['cantidad'];
            $obs = $val['observacion'] ?? ($obra !== null ? "Entrega para obra: {$obra}" : "Entrega interna de pañol");

            $res = $this->registrarMovimiento([
                'item_stock_id'    => $item->id,
                'tipo'             => MovimientoStock::TIPO_ENTREGA_INTERNA,
                'cantidad'         => $cant,
                'motivo'           => "Entrega interna a {$empleado}" . ($obra ? " (Obra: {$obra})" : ''),
                'observacion'      => $obs,
                'empleado'         => $empleado,
                'obra'             => $obra,
                'referencia_tipo'  => 'entrega_interna',
                'referencia_texto' => "Empleado: {$empleado}" . ($obra ? " | Obra: {$obra}" : ''),
            ], $usuario);

            if (!$res['success']) {
                // Revertir compensatoriamente
                foreach ($egresosEjecutados as $prev) {
                    $this->registrarMovimiento([
                        'item_stock_id'   => $prev['item_id'],
                        'tipo'            => MovimientoStock::TIPO_INGRESO,
                        'cantidad'        => $prev['cantidad'],
                        'motivo'          => 'Reversión por fallo en entrega de material',
                        'referencia_tipo' => 'rollback_entrega',
                    ], $usuario);
                }
                return ['success' => false, 'error' => $res['error'] ?? 'Error al procesar la entrega.'];
            }

            $movimientos[] = $res['movimiento'];
            $egresosEjecutados[] = ['item_id' => $item->id, 'cantidad' => $cant];
        }

        return [
            'success'     => true,
            'movimientos' => $movimientos,
            'mensaje'     => sprintf('Entrega de %d ítem(s) registrada correctamente a %s.', count($movimientos), $empleado),
        ];
    }

    /**
     * Devolución interna de material sobrante por un empleado desde una obra/trabajo.
     * Genera un ingreso de existencias de tipo DEVOLUCION_INTERNA.
     *
     * @param array<string, mixed> $datos
     * @return array{success: bool, movimiento?: MovimientoStock, movimientos?: array<int, MovimientoStock>, mensaje?: string, error?: string}
     */
    public function devolverMaterial(array $datos, string $usuario = 'sistema'): array
    {
        $empleado = trim((string)($datos['empleado'] ?? ''));
        if ($empleado === '') {
            return ['success' => false, 'error' => 'Debe indicar el empleado que devuelve el material.'];
        }

        $obra = !empty($datos['obra']) ? trim((string)$datos['obra']) : null;
        $observacionGeneral = !empty($datos['observacion']) ? trim((string)$datos['observacion']) : null;

        $lineas = [];
        if (!empty($datos['items']) && is_array($datos['items'])) {
            $lineas = $datos['items'];
        } elseif (isset($datos['cantidad'])) {
            $lineas = [$datos];
        }

        if (empty($lineas)) {
            return ['success' => false, 'error' => 'No se indicaron ítems para la devolución de material.'];
        }

        $movimientos = [];
        foreach ($lineas as $idx => $linea) {
            $cant = (float)($linea['cantidad'] ?? 0.0);
            if ($cant <= 0.0001) {
                return ['success' => false, 'error' => 'La cantidad de devolución en la línea #' . ($idx + 1) . ' debe ser mayor a 0.'];
            }

            $itemStockId = trim((string)($linea['item_stock_id'] ?? ''));
            $item = null;
            if ($itemStockId !== '') {
                $item = $this->repository->getItemById($itemStockId);
            }
            if ($item === null) {
                $itemId = trim((string)($linea['item_id'] ?? $linea['articulo_id'] ?? ''));
                if ($itemId !== '') {
                    $item = $this->repository->getItemByArticuloId($itemId);
                }
            }

            if ($item === null) {
                return ['success' => false, 'error' => 'No se encontró el ítem de stock para la línea #' . ($idx + 1) . '.'];
            }

            $obs = !empty($linea['observacion']) ? trim((string)$linea['observacion']) : ($observacionGeneral ?? ($obra ? "Devolución de obra: {$obra}" : 'Devolución interna de pañol'));

            $res = $this->registrarMovimiento([
                'item_stock_id'    => $item->id,
                'tipo'             => MovimientoStock::TIPO_DEVOLUCION_INTERNA,
                'cantidad'         => $cant,
                'motivo'           => "Devolución interna de {$empleado}" . ($obra ? " (Obra: {$obra})" : ''),
                'observacion'      => $obs,
                'empleado'         => $empleado,
                'obra'             => $obra,
                'referencia_tipo'  => 'devolucion_interna',
                'referencia_texto' => "Empleado: {$empleado}" . ($obra ? " | Obra: {$obra}" : ''),
            ], $usuario);

            if (!$res['success']) {
                return ['success' => false, 'error' => $res['error'] ?? 'Error al procesar la devolución.'];
            }

            $movimientos[] = $res['movimiento'];
        }

        return [
            'success'     => true,
            'movimiento'  => $movimientos[0] ?? null,
            'movimientos' => $movimientos,
            'mensaje'     => sprintf('Devolución de material registrada correctamente para %s.', $empleado),
        ];
    }

    /**
     * Retorna el balance de consumo neto de materiales de una obra:
     * Material entregado, material devuelto y consumo neto.
     *
     * @return array{
     *     obra: string,
     *     consumos: array<int, array{
     *         item_stock_id: string,
     *         item_id: ?string,
     *         codigo: string,
     *         descripcion: string,
     *         entregado: float,
     *         devuelto: float,
     *         consumo_neto: float,
     *         unidad: string
     *     }>,
     *     total_movimientos: int
     * }
     */
    public function obtenerConsumoObra(string $obra): array
    {
        $obraLimpia = trim($obra);
        $todos = $this->repository->getAllMovimientos();
        $consumos = [];
        $totalMovs = 0;

        foreach ($todos as $mov) {
            if ($mov->obra === null || mb_strtolower(trim($mov->obra)) !== mb_strtolower($obraLimpia)) {
                continue;
            }

            $totalMovs++;
            $stk = $this->repository->getItemById($mov->itemStockId);
            $key = $mov->itemStockId;

            if (!isset($consumos[$key])) {
                $consumos[$key] = [
                    'item_stock_id' => $mov->itemStockId,
                    'item_id'       => $stk?->getItemId(),
                    'codigo'        => $stk?->codigo ?? 'S/C',
                    'descripcion'   => $stk?->descripcion ?? 'Material de pañol',
                    'entregado'     => 0.0,
                    'devuelto'      => 0.0,
                    'consumo_neto'  => 0.0,
                    'unidad'        => $stk?->getNombreUnidadLegible() ?? 'u',
                ];
            }

            $tipoNorm = strtoupper($mov->tipo);
            if ($tipoNorm === MovimientoStock::TIPO_ENTREGA_INTERNA || $tipoNorm === MovimientoStock::TIPO_EGRESO) {
                $consumos[$key]['entregado'] += $mov->cantidad;
            } elseif ($tipoNorm === MovimientoStock::TIPO_DEVOLUCION_INTERNA || $tipoNorm === MovimientoStock::TIPO_INGRESO) {
                $consumos[$key]['devuelto'] += $mov->cantidad;
            }

            $consumos[$key]['consumo_neto'] = max(0.0, $consumos[$key]['entregado'] - $consumos[$key]['devuelto']);
        }

        return [
            'obra'              => $obraLimpia,
            'consumos'          => array_values($consumos),
            'total_movimientos' => $totalMovs,
        ];
    }

    /**
     * Retorna el Kardex cronológico y datos del ítem de stock.
     *
     * @return array{
     *     item: ItemStock,
     *     articulo: ?Articulo,
     *     concepto_precio: ?Articulo,
     *     movimientos: array<int, MovimientoStock>,
     *     valor_estimado: float
     * }|null
     */
    public function obtenerKardex(string $itemStockId): ?array
    {
        $item = $this->repository->getItemById($itemStockId);
        if ($item === null) {
            $item = $this->repository->getItemByArticuloId($itemStockId);
        }
        if ($item === null) {
            $artMaster = $this->getArticulosService()->obtenerPorId($itemStockId);
            if ($artMaster !== null && $artMaster->controlaStock) {
                $resCfg = $this->configurarItem([
                    'articulo_id'  => $artMaster->id,
                    'codigo'       => $artMaster->codigo,
                    'descripcion'  => $artMaster->descripcion ?: $artMaster->nombre,
                    'unidad_stock' => $artMaster->unidad,
                ], 'sistema');
                $item = $resCfg['item'] ?? null;
            }
        }
        if ($item === null) {
            return null;
        }

        $artMaster = null;
        if (!empty($item->articuloId)) {
            $artMaster = $this->getArticulosService()->obtenerPorId($item->articuloId);
        }

        $movimientos = $this->repository->getMovimientosByItemStockId($item->id);
        $precio = (float)($artMaster?->precioPublico ?? ($artMaster?->precio ?? 0.0));

        return [
            'item'            => $item,
            'articulo'        => $artMaster,
            'concepto_precio' => $artMaster,
            'movimientos'     => $movimientos,
            'valor_estimado'  => $item->stockActual * $precio,
        ];
    }

    /**
     * Busca artículos en el catálogo maestro para el modal de vincular stock o autocompletado.
     *
     * @return array<int, array{
     *     id: string,
     *     codigo: string,
     *     descripcion: string,
     *     categoria: string,
     *     proveedor: string,
     *     precio: float,
     *     precio_formateado: string,
     *     tiene_stock: bool,
     *     item_stock_id: ?string,
     *     stock_actual: float,
     *     stock_disponible: float,
     *     unidad: string
     * }>
     */
    public function buscarArticulosParaStock(string $termino, int $limite = 30): array
    {
        $articulos = $this->getArticulosService()->buscar($termino, $limite);
        $resultado = [];

        foreach ($articulos as $art) {
            // Regla: Stock solo consume artículos donde controla_stock = true
            if (isset($art['controla_stock']) && !$art['controla_stock']) {
                continue;
            }

            $itemStock = $this->repository->getItemByArticuloId($art['id']);
            $precio = (float)($art['precio_publico'] ?? ($art['precio'] ?? 0.0));
            $resultado[] = [
                'id'                => $art['id'],
                'codigo'            => $art['codigo'],
                'descripcion'       => $art['descripcion'] ?: ($art['nombre'] ?? ''),
                'categoria'         => $art['categoria'] ?? 'General',
                'proveedor'         => $art['proveedor'] ?? '—',
                'precio'            => $precio,
                'precio_formateado' => '$ ' . number_format($precio, 2, ',', '.'),
                'tiene_stock'       => $itemStock !== null,
                'item_stock_id'     => $itemStock?->id,
                'stock_actual'      => $itemStock?->stockActual ?? 0.0,
                'stock_disponible'  => $itemStock?->getStockDisponible() ?? 0.0,
                'unidad'            => $itemStock?->getNombreUnidadLegible() ?? ($art['unidad'] ?? 'Unidad (u)'),
            ];
        }

        return $resultado;
    }

    /**
     * Retorna el ítem de stock por su ID interno.
     */
    public function obtenerItemPorId(string $id): ?ItemStock
    {
        return $this->repository->getItemById($id);
    }

    /**
     * Retorna el ítem de stock asociado a un ID de lista de precios.
     */
    public function obtenerItemPorArticuloId(string $articuloId): ?ItemStock
    {
        return $this->repository->getItemByArticuloId($articuloId);
    }

    /**
     * Retorna el ítem de stock asociado a un código directo.
     */
    public function obtenerItemPorCodigo(string $codigo): ?ItemStock
    {
        return $this->repository->getItemByCodigo($codigo);
    }

    /**
     * Retorna el saldo actual de stock físico para un artículo.
     */
    public function obtenerStock(string $articuloId): float
    {
        $item = $this->repository->getItemByArticuloId($articuloId);
        if ($item === null) {
            $item = $this->repository->getItemByCodigo($articuloId);
        }
        return $item !== null ? (float)$item->stockActual : 0.0;
    }

    public function obtenerStockPorArticuloId(string $articuloId): float
    {
        return $this->obtenerStock($articuloId);
    }

    /**
     * Retorna todas las categorías existentes.
     *
     * @return array<int, string>
     */
    public function obtenerCategorias(): array
    {
        $nombres = [];
        $cats = $this->getArticulosService()->obtenerCategorias();
        foreach ($cats as $c) {
            $nom = is_array($c)
                ? (string)($c['nombre'] ?? $c['etiqueta'] ?? '')
                : (is_object($c) ? (string)($c->nombre ?? '') : (string)$c);
            if ($nom !== '' && !in_array($nom, $nombres, true)) {
                $nombres[] = $nom;
            }
        }
        foreach ($this->repository->getAllItems() as $it) {
            if (!empty($it->categoria) && !in_array($it->categoria, $nombres, true)) {
                $nombres[] = $it->categoria;
            }
        }
        sort($nombres);
        return $nombres;
    }

    /**
     * Retorna todos los proveedores existentes.
     *
     * @return array<int, string>
     */
    public function obtenerProveedores(): array
    {
        return $this->getArticulosService()->obtenerProveedores();
    }
}
