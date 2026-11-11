<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Services;

use App\Core\Database\Connection;
use App\Modules\Articulos\Domain\Articulo;
use App\Modules\Articulos\Repositories\ArticuloRepositoryInterface;
use App\Modules\Articulos\Repositories\MySqlArticuloRepository;
use App\Modules\Articulos\Services\CategoriaService;
use App\Modules\ListaPrecios\Domain\HistorialPrecio;
use App\Modules\Stock\Domain\MovimientoStock;
use App\Modules\Stock\Services\StockService;
use PDO;

/**
 * ArticulosService
 *
 * Servicio de negocio del MAESTRO ÚNICO de Artículos de MuranoV2.
 * Administra la identidad técnica, especificaciones físicas y tarifas comerciales.
 *
 * Reglas de Arquitectura:
 * - Articulo es la única entidad de catálogo del sistema.
 * - Stock / Pañol se gestiona de forma desacoplada; stockActual es de solo lectura.
 * - Validación estricta: No se permite desactivar controlaStock si stockActual > 0.
 * - Cambios de precio actualizan directamente el Artículo y registran auditoría en HistorialPrecio.
 */
class ArticulosService
{
    private ArticuloRepositoryInterface $repository;
    private ?CategoriaService $categoriaService = null;
    private ?StockService $stockService = null;

    public function __construct(
        ?ArticuloRepositoryInterface $repository = null,
        mixed $categoriaService = null,
        ?StockService $stockService = null
    ) {
        $this->repository = $repository ?? new MySqlArticuloRepository();
        if ($categoriaService instanceof CategoriaService) {
            $this->categoriaService = $categoriaService;
        }
        $this->stockService = $stockService;
    }

    public function setListaPreciosService(mixed $service): void
    {
        // Compatibilidad con tests o llamadas legacy
    }

    public function getRepository(): ArticuloRepositoryInterface
    {
        return $this->repository;
    }

    public function setCategoriaService(CategoriaService $service): void
    {
        $this->categoriaService = $service;
    }

    public function getCategoriaService(): CategoriaService
    {
        if ($this->categoriaService === null) {
            $this->categoriaService = new CategoriaService();
        }
        return $this->categoriaService;
    }

    public function setStockService(StockService $service): void
    {
        $this->stockService = $service;
    }

    public function getStockService(): StockService
    {
        if ($this->stockService === null) {
            $this->stockService = new StockService();
        }
        return $this->stockService;
    }

    /**
     * @return array<int, Articulo>
     */
    public function listar(
        ?string $busqueda = null,
        ?string $filtroProveedor = null,
        ?string $filtroCategoria = null,
        string $filtroEstado = 'todos',
        ?string $filtroTipo = null
    ): array {
        return $this->repository->search(
            termino: $busqueda,
            filtroProveedor: $filtroProveedor,
            filtroCategoria: $filtroCategoria,
            filtroEstado: $filtroEstado,
            filtroTipo: $filtroTipo
        );
    }

    public function obtenerPorId(string $id): ?Articulo
    {
        return $this->repository->getById($id);
    }

    public function obtenerPorCodigo(string $codigo): ?Articulo
    {
        return $this->repository->getByCodigo($codigo);
    }

    public function obtenerPorSku(string $sku): ?Articulo
    {
        return $this->repository->getBySku($sku);
    }

    public function obtenerPorCodigoBarras(string $codigoBarras): ?Articulo
    {
        return $this->repository->getByCodigoBarras($codigoBarras);
    }

    /**
     * Búsqueda general para Cotizador y Presupuestos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscar(string $termino, int $limite = 20): array
    {
        $encontrados = $this->repository->search(
            termino: $termino,
            filtroEstado: 'activos'
        );

        if ($limite > 0) {
            $encontrados = array_slice($encontrados, 0, $limite);
        }

        return array_map(function (Articulo $art): array {
            return [
                'id'                   => $art->id,
                'articulo_id'          => $art->id,
                'codigo'               => $art->codigo,
                'sku'                  => $art->sku,
                'codigo_barras'        => $art->codigoBarras,
                'nombre'               => $art->nombre,
                'descripcion'          => $art->descripcion,
                'tipo_articulo'        => $art->tipoArticulo,
                'tipo_legible'         => $art->getTipoArticuloLegible(),
                'unidad'               => $art->unidad,
                'costo'                => $art->costo,
                'precio'               => $art->precioPublico,
                'precio_publico'       => $art->precioPublico,
                'precio_empresa'       => $art->precioEmpresa,
                'precio_formateado'    => '$ ' . number_format($art->precioPublico, 2, ',', '.'),
                'linea'                => $art->linea,
                'largo'                => $art->largo !== null ? (floor($art->largo * 1000) == $art->largo * 1000 ? (int)($art->largo * 1000) : round($art->largo * 1000, 2)) : null,
                'ancho'                => $art->ancho !== null ? (floor($art->ancho * 1000) == $art->ancho * 1000 ? (int)($art->ancho * 1000) : round($art->ancho * 1000, 2)) : null,
                'peso'                 => $art->peso,
                'vendible'             => $art->vendible,
                'controla_stock'       => $art->controlaStock,
                'tiene_datos_tecnicos' => $art->tieneDatosTecnicos(),
                'detalle_tecnico'      => $art->getDetalleTecnicoLegible(),
                'categoria_id'         => $art->categoriaId,
                'categoria'            => $art->getEtiquetaCategoria(),
                'proveedor'            => $art->getProveedorLegible(),
                'imagen_principal'     => $art->imagenPrincipal,
            ];
        }, $encontrados);
    }

    /**
     * Búsqueda para TPV de Ventas (artículos activos y vendibles).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarParaVenta(string $termino, int $limite = 20): array
    {
        $todos = $this->repository->search(termino: $termino, filtroEstado: 'activos');
        $resultado = [];

        foreach ($todos as $art) {
            if (!$art->vendible) {
                continue;
            }

            $stockActual = 0.0;
            if ($art->controlaStock) {
                $stockActual = $this->obtenerStockActual($art->id);
            }

            $resultado[] = [
                'id'                   => $art->id,
                'articulo_id'          => $art->id,
                'codigo'               => $art->codigo,
                'sku'                  => $art->sku,
                'codigo_barras'        => $art->codigoBarras,
                'nombre'               => $art->nombre,
                'descripcion'          => $art->descripcion,
                'tipo_articulo'        => $art->tipoArticulo,
                'precio_publico'       => $art->precioPublico,
                'precio_empresa'       => $art->precioEmpresa,
                'precio'               => $art->precioPublico,
                'precio_formateado'    => '$ ' . number_format($art->precioPublico, 2, ',', '.'),
                'unidad'               => $art->unidad,
                'controla_stock'       => $art->controlaStock,
                'stock_actual'         => $stockActual,
                'categoria'            => $art->getEtiquetaCategoria(),
                'imagen_principal'     => $art->imagenPrincipal,
            ];

            if ($limite > 0 && count($resultado) >= $limite) {
                break;
            }
        }

        return $resultado;
    }

    /**
     * Retorna el saldo actual de existencias físicas consultando StockService.
     * Articulo jamás almacena este valor internamente.
     */
    public function obtenerStockActual(string $articuloId): float
    {
        try {
            return $this->getStockService()->obtenerStock($articuloId);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    /**
     * Creación de un Artículo en el maestro único.
     *
     * @param array<string, mixed> $datos
     * @return array{ok: bool, mensaje: string, articulo?: Articulo}
     */
    public function crear(array $datos, string $usuario = 'sistema'): array
    {
        $codigo = trim((string)($datos['codigo'] ?? ''));
        $nombre = trim((string)($datos['nombre'] ?? $datos['descripcion'] ?? ''));
        $descripcion = trim((string)($datos['descripcion'] ?? $nombre));

        if ($codigo === '') {
            return ['ok' => false, 'mensaje' => 'El código del artículo es obligatorio.'];
        }
        if ($nombre === '') {
            return ['ok' => false, 'mensaje' => 'El nombre o descripción del artículo es obligatorio.'];
        }

        // Nota: Se permiten códigos comerciales repetidos (identificación por ID)

        // Verificar unicidad de SKU si se especifica
        $sku = isset($datos['sku']) && trim((string)$datos['sku']) !== '' ? trim((string)$datos['sku']) : null;
        if ($sku !== null) {
            $conSku = $this->repository->getBySku($sku);
            if ($conSku !== null) {
                return ['ok' => false, 'mensaje' => "Ya existe un artículo registrado con el SKU '{$sku}'."];
            }
        }

        // Verificar unicidad de código de barras si se especifica
        $codigoBarras = isset($datos['codigo_barras']) && trim((string)$datos['codigo_barras']) !== '' ? trim((string)$datos['codigo_barras']) : null;
        if ($codigoBarras !== null) {
            $conCB = $this->repository->getByCodigoBarras($codigoBarras);
            if ($conCB !== null) {
                return ['ok' => false, 'mensaje' => "Ya existe un artículo con el código de barras '{$codigoBarras}'."];
            }
        }

        // Resolver categoría
        $categoriaId = isset($datos['categoria_id']) && trim((string)$datos['categoria_id']) !== '' ? trim((string)$datos['categoria_id']) : null;
        $categoriaNombre = isset($datos['categoria']) && trim((string)$datos['categoria']) !== '' ? trim((string)$datos['categoria']) : null;
        $codigoCategoria = isset($datos['codigo_categoria']) && trim((string)$datos['codigo_categoria']) !== '' ? trim((string)$datos['codigo_categoria']) : null;

        if ($categoriaId !== null) {
            $cat = $this->getCategoriaService()->obtenerPorId($categoriaId);
            if ($cat !== null) {
                $categoriaNombre = $cat->nombre;
            }
        } elseif ($categoriaNombre !== null) {
            $cat = $this->getCategoriaService()->obtenerPorNombre($categoriaNombre);
            if ($cat !== null) {
                $categoriaId = $cat->id;
            } else {
                $resCat = $this->getCategoriaService()->crear($categoriaNombre, true);
                if ($resCat['ok'] && isset($resCat['categoria'])) {
                    $categoriaId = $resCat['categoria']->id;
                }
            }
        }

        $tipo = isset($datos['tipo_articulo']) ? (string)$datos['tipo_articulo'] : (string)($datos['tipo_item'] ?? Articulo::TIPO_MATERIAL_INSUMO);
        $unidad = isset($datos['unidad']) && trim((string)$datos['unidad']) !== '' ? trim((string)$datos['unidad']) : 'u';
        $linea = isset($datos['linea']) && trim((string)$datos['linea']) !== '' ? trim((string)$datos['linea']) : null;
        $largo = isset($datos['largo']) && $datos['largo'] !== null && $datos['largo'] !== '' && (float)$datos['largo'] > 0 ? (float)$datos['largo'] : null;
        $ancho = isset($datos['ancho']) && $datos['ancho'] !== null && $datos['ancho'] !== '' && (float)$datos['ancho'] > 0 ? (float)$datos['ancho'] : null;
        $peso = isset($datos['peso']) && $datos['peso'] !== null && $datos['peso'] !== '' && (float)$datos['peso'] > 0 ? (float)$datos['peso'] : null;
        $detalleTecnico = isset($datos['detalle_tecnico']) && trim((string)$datos['detalle_tecnico']) !== ''
            ? trim((string)$datos['detalle_tecnico'])
            : (isset($datos['detalle']) && trim((string)$datos['detalle']) !== '' ? trim((string)$datos['detalle']) : null);

        $proveedor = isset($datos['proveedor']) && trim((string)$datos['proveedor']) !== '' ? trim((string)$datos['proveedor']) : null;
        $activo = isset($datos['activo']) ? (bool)$datos['activo'] : true;
        $vendible = isset($datos['vendible']) ? (bool)$datos['vendible'] : true;

        $tipoNormalizado = Articulo::normalizarTipo($tipo);
        $controlaStock = isset($datos['controla_stock']) ? (bool)$datos['controla_stock'] : ($tipoNormalizado !== Articulo::TIPO_SERVICIO);

        $costo = max(0.0, (float)($datos['costo'] ?? 0.0));
        $precioPub = max(0.0, (float)($datos['precio_publico'] ?? ($datos['precio'] ?? 0.0)));
        $precioEmp = max(0.0, (float)($datos['precio_empresa'] ?? $precioPub));
        $imagenPrincipal = isset($datos['imagen_principal']) && trim((string)$datos['imagen_principal']) !== '' ? trim((string)$datos['imagen_principal']) : null;

        $id = isset($datos['id']) && trim((string)$datos['id']) !== '' ? trim((string)$datos['id']) : null;

        try {
            $articulo = Articulo::crear(
                codigo: $codigo,
                descripcion: $descripcion,
                tipoArticulo: $tipoNormalizado,
                precioPublico: $precioPub,
                precioEmpresa: $precioEmp,
                categoria: $categoriaNombre,
                codigoCategoria: $codigoCategoria,
                proveedor: $proveedor,
                unidad: $unidad,
                linea: $linea,
                largo: $largo,
                peso: $peso,
                vendible: $vendible,
                controlaStock: $controlaStock,
                activo: $activo,
                actualizadoPor: $usuario,
                id: $id,
                sku: $sku,
                codigoBarras: $codigoBarras,
                nombre: $nombre,
                imagenPrincipal: $imagenPrincipal,
                categoriaId: $categoriaId,
                costo: $costo,
                ancho: $ancho,
                detalleTecnico: $detalleTecnico
            );

            $guardado = $this->repository->save($articulo);
            if (!$guardado) {
                return ['ok' => false, 'mensaje' => 'No se pudo guardar el archivo del artículo.'];
            }

            // Registrar movimiento inicial de Kardex o inicializar ficha de stock si controla stock
            $stockInicial = isset($datos['stock_inicial']) && is_numeric($datos['stock_inicial']) ? (float)$datos['stock_inicial'] : 0.0;
            if ($controlaStock) {
                try {
                    $this->getStockService()->configurarItem([
                        'articulo_id'   => $articulo->id,
                        'codigo'        => $articulo->codigo,
                        'descripcion'   => $articulo->nombre,
                        'categoria'     => $articulo->categoria,
                        'unidad_stock'  => $articulo->unidad,
                        'stock_minimo'  => (float)($datos['stock_minimo'] ?? 0.0),
                        'ubicacion'     => $datos['ubicacion'] ?? null,
                        'stock_inicial' => $stockInicial,
                    ], $usuario);
                } catch (\Throwable $e) {
                    // Log error but don't fail article creation
                }
            }

            // Registrar en HistorialPrecio si tiene tarifas iniciales
            if ($precioPub > 0 || $precioEmp > 0) {
                $this->registrarHistorialPrecio(HistorialPrecio::crear(
                    articuloId: $articulo->id,
                    precioAnterior: null,
                    precioNuevo: $precioPub,
                    usuario: $usuario,
                    motivo: 'Alta inicial de tarifas',
                    tarifa: 'ambos',
                    precioEmpresaAnterior: null,
                    precioEmpresaNuevo: $precioEmp
                ));
            }

            return [
                'ok'       => true,
                'mensaje'  => 'Artículo creado exitosamente.',
                'articulo' => $articulo,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Actualización de identidad técnica y tarifas de un Artículo.
     *
     * @param array<string, mixed> $datos
     * @return array{ok: bool, mensaje: string, articulo?: Articulo}
     */
    public function actualizar(string $id, array $datos, string $usuario = 'sistema'): array
    {
        $articulo = $this->repository->getById($id);
        if ($articulo === null) {
            return ['ok' => false, 'mensaje' => 'El artículo solicitado no existe.'];
        }

        // 1. Validar código no vacío y asignación (se permiten códigos repetidos)
        if (isset($datos['codigo'])) {
            $nuevoCodigo = trim((string)$datos['codigo']);
            if ($nuevoCodigo === '') {
                return ['ok' => false, 'mensaje' => 'El código no puede estar vacío.'];
            }
            $articulo->codigo = $nuevoCodigo;
        }

        // 2. Validar unicidad de SKU
        if (array_key_exists('sku', $datos)) {
            $nuevoSku = trim((string)$datos['sku']);
            if ($nuevoSku !== '' && mb_strtolower($nuevoSku) !== mb_strtolower($articulo->sku ?? '')) {
                $conMismoSku = $this->repository->getBySku($nuevoSku);
                if ($conMismoSku !== null && $conMismoSku->id !== $articulo->id) {
                    return ['ok' => false, 'mensaje' => "El SKU '{$nuevoSku}' ya pertenece a otro artículo."];
                }
            }
            $articulo->sku = $nuevoSku !== '' ? $nuevoSku : null;
        }

        // 3. Validar unicidad de código de barras
        if (array_key_exists('codigo_barras', $datos)) {
            $nuevoCB = trim((string)$datos['codigo_barras']);
            if ($nuevoCB !== '' && mb_strtolower($nuevoCB) !== mb_strtolower($articulo->codigoBarras ?? '')) {
                $conMismoCB = $this->repository->getByCodigoBarras($nuevoCB);
                if ($conMismoCB !== null && $conMismoCB->id !== $articulo->id) {
                    return ['ok' => false, 'mensaje' => "El código de barras '{$nuevoCB}' ya pertenece a otro artículo."];
                }
            }
            $articulo->codigoBarras = $nuevoCB !== '' ? $nuevoCB : null;
        }

        // 4. Nombre y Descripción
        if (isset($datos['nombre'])) {
            $nom = trim((string)$datos['nombre']);
            if ($nom !== '') {
                $articulo->nombre = $nom;
            }
        }
        if (isset($datos['descripcion'])) {
            $desc = trim((string)$datos['descripcion']);
            if ($desc !== '') {
                $articulo->descripcion = $desc;
                if (empty($articulo->nombre)) {
                    $articulo->nombre = $desc;
                }
            }
        }

        // 5. Categoría
        if (array_key_exists('categoria_id', $datos)) {
            $catId = trim((string)$datos['categoria_id']);
            if ($catId !== '') {
                $cat = $this->getCategoriaService()->obtenerPorId($catId);
                if ($cat !== null) {
                    $articulo->categoriaId = $cat->id;
                    $articulo->categoria = $cat->nombre;
                }
            } else {
                $articulo->categoriaId = null;
            }
        } elseif (array_key_exists('categoria', $datos)) {
            $catNom = trim((string)$datos['categoria']);
            if ($catNom !== '') {
                $cat = $this->getCategoriaService()->obtenerPorNombre($catNom);
                if ($cat !== null) {
                    $articulo->categoriaId = $cat->id;
                    $articulo->categoria = $cat->nombre;
                } else {
                    $articulo->categoria = $catNom;
                }
            }
        }

        if (array_key_exists('codigo_categoria', $datos)) {
            $articulo->codigoCategoria = $datos['codigo_categoria'] !== null && trim((string)$datos['codigo_categoria']) !== ''
                ? trim((string)$datos['codigo_categoria'])
                : null;
        }

        // 6. Tipo de artículo
        if (isset($datos['tipo_articulo']) || isset($datos['tipo_item'])) {
            $t = (string)($datos['tipo_articulo'] ?? $datos['tipo_item']);
            $articulo->tipoArticulo = Articulo::normalizarTipo($t);
        }

        // 7. Unidad y especificaciones técnicas
        if (isset($datos['unidad'])) {
            $u = trim((string)$datos['unidad']);
            $articulo->unidad = $u !== '' ? $u : 'u';
        }
        if (array_key_exists('linea', $datos)) {
            $l = trim((string)$datos['linea']);
            $articulo->linea = $l !== '' ? $l : null;
        }
        if (array_key_exists('largo', $datos)) {
            $articulo->largo = isset($datos['largo']) && $datos['largo'] !== null && $datos['largo'] !== '' && (float)$datos['largo'] > 0
                ? round((float)$datos['largo'], 4)
                : null;
        }
        if (array_key_exists('ancho', $datos)) {
            $articulo->ancho = isset($datos['ancho']) && $datos['ancho'] !== null && $datos['ancho'] !== '' && (float)$datos['ancho'] > 0
                ? round((float)$datos['ancho'], 4)
                : null;
        }
        if (array_key_exists('peso', $datos)) {
            $articulo->peso = isset($datos['peso']) && $datos['peso'] !== null && $datos['peso'] !== '' && (float)$datos['peso'] > 0
                ? round((float)$datos['peso'], 4)
                : null;
        }
        if (array_key_exists('detalle_tecnico', $datos)) {
            $dt = trim((string)$datos['detalle_tecnico']);
            $articulo->detalleTecnico = $dt !== '' ? $dt : null;
        } elseif (array_key_exists('detalle', $datos)) {
            $dt = trim((string)$datos['detalle']);
            $articulo->detalleTecnico = $dt !== '' ? $dt : null;
        }

        // 8. Proveedor, imagen
        if (array_key_exists('proveedor', $datos)) {
            $p = trim((string)$datos['proveedor']);
            $articulo->proveedor = $p !== '' ? $p : null;
        }
        if (array_key_exists('imagen_principal', $datos)) {
            $img = trim((string)$datos['imagen_principal']);
            $articulo->imagenPrincipal = $img !== '' ? $img : null;
        }

        // 9. Flags operativos: vendible, activo
        if (array_key_exists('activo', $datos)) {
            $articulo->activo = (bool)$datos['activo'];
        }
        if (array_key_exists('vendible', $datos)) {
            $articulo->vendible = (bool)$datos['vendible'];
        }

        // 10. CRÍTICO: Validación de controla_stock
        if (array_key_exists('controla_stock', $datos)) {
            $deseaControlar = (bool)$datos['controla_stock'];
            if (!$deseaControlar && $articulo->controlaStock) {
                // Se intenta apagar controlaStock: verificar existencia física actual
                $stockActual = $this->obtenerStockActual($articulo->id);
                if ($stockActual > 0.0001) {
                    return [
                        'ok'      => false,
                        'mensaje' => sprintf(
                            'No es posible desactivar el control de stock de un artículo que posee existencias físicas mayores a cero (%.2f %s). Realice primero un ajuste de egreso en el Pañol / Stock.',
                            $stockActual,
                            $articulo->unidad
                        )
                    ];
                }
            }
            $articulo->controlaStock = $deseaControlar;
        }

        // 11. Costo
        if (isset($datos['costo'])) {
            $articulo->costo = max(0.0, round((float)$datos['costo'], 2));
        }

        // 12. Precios y trazabilidad en HistorialPrecio
        $precioPubAnt = $articulo->precioPublico;
        $precioEmpAnt = $articulo->precioEmpresa;
        $huboCambioPrecio = false;

        if (isset($datos['precio_publico']) || isset($datos['precio'])) {
            $nuevoPub = round(isset($datos['precio_publico']) ? (float)$datos['precio_publico'] : (float)$datos['precio'], 2);
            if (abs($articulo->precioPublico - $nuevoPub) > 0.001) {
                $articulo->precioPublico = $nuevoPub;
                $articulo->precio = $nuevoPub;
                $huboCambioPrecio = true;
            }
        }

        if (isset($datos['precio_empresa'])) {
            $nuevoEmp = round((float)$datos['precio_empresa'], 2);
            if (abs($articulo->precioEmpresa - $nuevoEmp) > 0.001) {
                $articulo->precioEmpresa = $nuevoEmp;
                $huboCambioPrecio = true;
            }
        }

        $articulo->actualizadoEl = date('Y-m-d H:i:s');
        $articulo->actualizadoPor = trim($usuario) !== '' ? trim($usuario) : 'sistema';

        $pdo = null;
        $inTx = false;
        try {
            $pdo = Connection::getPdo();
            $inTx = $pdo->inTransaction();
            if (!$inTx) {
                $pdo->beginTransaction();
            }
        } catch (\Throwable) {
            $pdo = null;
        }

        try {
            $ok = $this->repository->save($articulo);
            if (!$ok) {
                if ($pdo && !$inTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['ok' => false, 'mensaje' => 'No se pudo guardar la actualización del artículo.'];
            }

            // Actualizar datos de Pañol / Stock si corresponde
            if ($articulo->controlaStock) {
                try {
                    $stockService = $this->getStockService();
                    $itemStock = $stockService->obtenerItemPorArticuloId($articulo->id);
                    if ($itemStock !== null) {
                        $cambioStock = false;
                        if (array_key_exists('stock_minimo', $datos) && $datos['stock_minimo'] !== null && $datos['stock_minimo'] !== '') {
                            $itemStock->stockMinimo = max(0.0, round((float)$datos['stock_minimo'], 2));
                            $cambioStock = true;
                        }
                        if (array_key_exists('ubicacion', $datos) && $datos['ubicacion'] !== null) {
                            $itemStock->ubicacion = trim((string)$datos['ubicacion']);
                            $cambioStock = true;
                        }
                        if ($cambioStock) {
                            $stockService->getRepository()->saveItem($itemStock);
                        }
                    }
                } catch (\Throwable $e) {
                    // Silencioso
                }
            }

            // Si cambiaron tarifas, registrar en HistorialPrecio
            if ($huboCambioPrecio) {
                $motivo = isset($datos['motivo_cambio']) && is_string($datos['motivo_cambio']) && trim($datos['motivo_cambio']) !== ''
                    ? trim($datos['motivo_cambio'])
                    : 'Actualización de tarifas';

                $this->registrarHistorialPrecio(HistorialPrecio::crear(
                    articuloId: $articulo->id,
                    precioAnterior: $precioPubAnt,
                    precioNuevo: $articulo->precioPublico,
                    usuario: $usuario,
                    motivo: $motivo,
                    tarifa: 'ambos',
                    precioEmpresaAnterior: $precioEmpAnt,
                    precioEmpresaNuevo: $articulo->precioEmpresa
                ));
            }

            if ($pdo && !$inTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($pdo && !$inTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'ok'       => true,
            'mensaje'  => 'Artículo actualizado exitosamente.',
            'articulo' => $articulo,
        ];
    }

    /**
     * Actualización comercial rápida de tarifas desde Lista de Precios.
     *
     * @return array{ok: bool, mensaje: string, articulo?: Articulo}
     */
    public function actualizarPrecios(
        string $id,
        float $precioPub,
        float $precioEmp,
        string $usuario = 'sistema',
        string $motivo = 'Actualización de tarifas'
    ): array {
        return $this->actualizar($id, [
            'precio_publico' => $precioPub,
            'precio_empresa' => $precioEmp,
            'motivo_cambio'  => $motivo
        ], $usuario);
    }

    public function toggleEstado(string $id, string $usuario = 'sistema'): array
    {
        $articulo = $this->repository->getById($id);
        if ($articulo === null) {
            return ['ok' => false, 'mensaje' => 'El artículo no existe.'];
        }

        $articulo->activo = !$articulo->activo;
        $articulo->actualizadoEl = date('Y-m-d H:i:s');
        $articulo->actualizadoPor = $usuario;

        $ok = $this->repository->save($articulo);
        if (!$ok) {
            return ['ok' => false, 'mensaje' => 'No se pudo guardar el cambio de estado.'];
        }

        $accion = $articulo->activo ? 'activado' : 'desactivado';
        return [
            'ok'       => true,
            'mensaje'  => "Artículo '{$articulo->codigo}' {$accion} con éxito.",
            'articulo' => $articulo,
        ];
    }

    /**
     * Verifica si un artículo posee existencias físicas, movimientos en Kardex,
     * ventas históricas o referencias en presupuestos que impidan su eliminación.
     */
    public function tieneReferenciasHistoricas(Articulo $articulo): bool
    {
        $artId = $articulo->id;
        $cod = $articulo->codigo;

        // 1. Stock físico actual mayor a cero
        $stockActual = $this->obtenerStockActual($artId);
        if ($stockActual > 0.0001) {
            return true;
        }

        // 2. Comprobación en base de datos MySQL (stock_items, stock_movimientos, venta_items)
        try {
            $pdo = Connection::getPdo();
            $numericId = ctype_digit($artId) ? (int)$artId : null;
            if ($numericId === null) {
                $stmt = $pdo->prepare('SELECT id FROM articulos WHERE legacy_id = :leg OR codigo = :cod LIMIT 1');
                $stmt->execute(['leg' => $artId, 'cod' => $cod]);
                $found = $stmt->fetchColumn();
                if ($found !== false) {
                    $numericId = (int)$found;
                }
            }

            if ($numericId !== null) {
                // Stock físico en tabla stock_items
                $stmt = $pdo->prepare('SELECT stock_actual FROM stock_items WHERE articulo_id = :id LIMIT 1');
                $stmt->execute(['id' => $numericId]);
                $stockDb = $stmt->fetchColumn();
                if ($stockDb !== false && (float)$stockDb > 0.0001) {
                    return true;
                }

                // Movimientos Kardex en stock_movimientos
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM stock_movimientos sm
                     JOIN stock_items si ON si.id = sm.stock_item_id
                     WHERE si.articulo_id = :id'
                );
                $stmt->execute(['id' => $numericId]);
                if ((int)$stmt->fetchColumn() > 0) {
                    return true;
                }

                // Ventas registradas en venta_items
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM venta_items WHERE articulo_id = :id OR codigo = :cod'
                );
                $stmt->execute(['id' => $numericId, 'cod' => $cod]);
                if ((int)$stmt->fetchColumn() > 0) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Silencioso
        }

        // 3. Verificación de respaldo en Kardex de servicio Stock si existe
        try {
            $itemStock = $this->getStockService()->obtenerItemPorArticuloId($artId);
            if ($itemStock !== null) {
                $stockRepo = $this->getStockService()->getRepository();
                if (method_exists($stockRepo, 'getMovimientosByItemStockId')) {
                    $movs = $stockRepo->getMovimientosByItemStockId($itemStock->id);
                    if (!empty($movs)) {
                        return true;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Silencioso
        }

        // 4. Verificación de respaldo en ventas históricas JSON si existieran
        $ventasDir = storage_path('ventas/items');
        if (is_dir($ventasDir)) {
            $archivosVentas = scandir($ventasDir) ?: [];
            foreach ($archivosVentas as $arch) {
                if ($arch === '.' || $arch === '..' || !str_ends_with($arch, '.json')) {
                    continue;
                }
                $content = file_get_contents($ventasDir . DIRECTORY_SEPARATOR . $arch);
                if ($content === false) continue;
                $vta = json_decode($content, true);
                if (!empty($vta['items']) && is_array($vta['items'])) {
                    foreach ($vta['items'] as $it) {
                        if (($it['articulo_id'] ?? null) === $artId || ($it['codigo'] ?? null) === $cod) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    public function eliminar(string $id, string $usuario = 'sistema'): array
    {
        $cleanId = trim($id);
        $articulo = $this->repository->getById($cleanId);
        if ($articulo === null) {
            $articulo = $this->repository->getByCodigo($cleanId);
        }

        if ($articulo === null) {
            return ['ok' => false, 'mensaje' => 'El artículo solicitado no existe.'];
        }

        // Protección obligatoria: no eliminar artículos con movimientos o referencias históricas
        if ($this->tieneReferenciasHistoricas($articulo)) {
            return [
                'ok'      => false,
                'mensaje' => 'Este artículo posee movimientos o referencias históricas. Podés desactivarlo, pero no eliminarlo.',
            ];
        }

        $codigo = $articulo->codigo;
        $artId = $articulo->id;

        // Limpiar archivo físico de imagen si existe
        if (!empty($articulo->imagenPrincipal)) {
            $imgPath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public' . $articulo->imagenPrincipal;
            if (file_exists($imgPath) && is_file($imgPath)) {
                @unlink($imgPath);
            }
        }

        // Limpiar registro de Pañol / Stock si existiera antes de borrar el artículo (respetar FK)
        try {
            $stockService = $this->getStockService();
            $itemStock = $stockService->obtenerItemPorArticuloId($artId);
            if ($itemStock !== null) {
                $stockService->getRepository()->deleteItem($itemStock->id);
            }
        } catch (\Throwable $e) {
            // Silencioso
        }

        $ok = $this->repository->delete($artId);
        if (!$ok) {
            return ['ok' => false, 'mensaje' => "No se pudo eliminar el artículo '{$codigo}' del almacenamiento."];
        }

        return [
            'ok'      => true,
            'mensaje' => "Artículo '{$codigo}' eliminado definitivamente.",
        ];
    }

    /**
     * Registra un cambio en el historial de tarifas conectando a MySQL articulo_precio_historial.
     */
    public function registrarHistorialPrecio(HistorialPrecio $historial): bool
    {
        $cleanId = trim($historial->articuloId);
        if ($cleanId === '') {
            return false;
        }

        try {
            $pdo = Connection::getPdo();
            $numericArtId = null;
            if (ctype_digit($cleanId)) {
                $numericArtId = (int)$cleanId;
            } else {
                $stmt = $pdo->prepare('SELECT `id` FROM `articulos` WHERE `legacy_id` = :leg LIMIT 1');
                $stmt->execute(['leg' => $cleanId]);
                $found = $stmt->fetchColumn();
                if ($found !== false) {
                    $numericArtId = (int)$found;
                }
            }

            if ($numericArtId !== null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO `articulo_precio_historial` (
                        `articulo_id`,
                        `tarifa`,
                        `precio_anterior`,
                        `precio_nuevo`,
                        `precio_empresa_anterior`,
                        `precio_empresa_nuevo`,
                        `motivo`,
                        `usuario`,
                        `fecha`,
                        `created_at`
                    ) VALUES (
                        :articulo_id,
                        :tarifa,
                        :precio_anterior,
                        :precio_nuevo,
                        :precio_empresa_anterior,
                        :precio_empresa_nuevo,
                        :motivo,
                        :usuario,
                        NOW(),
                        NOW()
                    )'
                );

                $stmt->execute([
                    'articulo_id'             => $numericArtId,
                    'tarifa'                  => $historial->tarifa ?? 'general',
                    'precio_anterior'         => $historial->precioAnterior,
                    'precio_nuevo'            => $historial->precioNuevo,
                    'precio_empresa_anterior' => $historial->precioEmpresaAnterior,
                    'precio_empresa_nuevo'    => $historial->precioEmpresaNuevo,
                    'motivo'                  => $historial->motivo ?? 'Actualización de tarifas',
                    'usuario'                 => trim($historial->usuario) !== '' ? trim($historial->usuario) : 'sistema',
                ]);
            }
        } catch (\Throwable $e) {
            // Silencioso para no romper la operación principal
        }

        return true;
    }

    /**
     * Retorna el historial de cambios de tarifas para un artículo consultando MySQL.
     *
     * @return array<int, HistorialPrecio>
     */
    public function obtenerHistorialPrecios(string $articuloId): array
    {
        $cleanId = trim($articuloId);
        if ($cleanId === '') {
            return [];
        }

        try {
            $pdo = Connection::getPdo();
            $numericArtId = null;
            if (ctype_digit($cleanId)) {
                $numericArtId = (int)$cleanId;
            } else {
                $stmt = $pdo->prepare('SELECT `id` FROM `articulos` WHERE `legacy_id` = :leg LIMIT 1');
                $stmt->execute(['leg' => $cleanId]);
                $found = $stmt->fetchColumn();
                if ($found !== false) {
                    $numericArtId = (int)$found;
                }
            }

            if ($numericArtId !== null) {
                $stmt = $pdo->prepare('SELECT * FROM `articulo_precio_historial` WHERE `articulo_id` = :id ORDER BY `fecha` DESC, `id` DESC');
                $stmt->execute(['id' => $numericArtId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($rows)) {
                    return array_map(function (array $r) use ($cleanId): HistorialPrecio {
                        $r['id'] = 'hp_' . (string)($r['id'] ?? '');
                        $r['articulo_id'] = (string)$cleanId;
                        return HistorialPrecio::fromArray($r);
                    }, $rows);
                }
            }
        } catch (\Throwable $e) {
            // Silencioso
        }

        return [];
    }

    /**
     * @return array<int, string>
     */
    public function obtenerCategorias(): array
    {
        return $this->getCategoriaService()->obtenerNombres();
    }

    /**
     * @return array<int, string>
     */
    public function obtenerProveedores(): array
    {
        $provs = [];
        foreach ($this->repository->getAll() as $item) {
            if ($item->proveedor !== null && !in_array($item->proveedor, $provs, true)) {
                $provs[] = $item->proveedor;
            }
        }
        sort($provs);
        return $provs;
    }

    public function obtenerMetricas(): array
    {
        $todos = $this->repository->getAll();
        $total = count($todos);
        $activos = 0;
        $materiales = 0;
        $productosTerminados = 0;
        $servicios = 0;

        foreach ($todos as $item) {
            if ($item->activo) {
                $activos++;
            }
            if ($item->tipoArticulo === Articulo::TIPO_MATERIAL_INSUMO) {
                $materiales++;
            } elseif ($item->tipoArticulo === Articulo::TIPO_PRODUCTO_TERMINADO) {
                $productosTerminados++;
            } elseif ($item->tipoArticulo === Articulo::TIPO_SERVICIO) {
                $servicios++;
            }
        }

        return [
            'total'                => $total,
            'activos'              => $activos,
            'inactivos'            => $total - $activos,
            'materiales_insumos'   => $materiales,
            'productos_terminados' => $productosTerminados,
            'servicios'            => $servicios,
        ];
    }
}
