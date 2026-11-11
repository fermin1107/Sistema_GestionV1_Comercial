<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Articulos\Domain\Articulo;
use App\Modules\Articulos\Services\ArticulosService;
use App\Modules\Articulos\Services\CategoriaService;
use App\Modules\Stock\Services\StockService;

/**
 * ArticulosController
 *
 * Controlador del maestro único de Artículos de MuranoV2.
 * Administra el catálogo único y centralizado de identidades técnicas y
 * capacidades operativas con guardado directo de precios comerciales.
 */
class ArticulosController
{
    private ArticulosService $articulosService;
    private CategoriaService $categoriaService;
    private StockService $stockService;

    public function __construct(
        ?ArticulosService $articulosService = null,
        ?CategoriaService $categoriaService = null,
        ?StockService $stockService = null
    ) {
        $this->categoriaService = $categoriaService ?? new CategoriaService();
        $this->stockService = $stockService ?? new StockService();
        $this->articulosService = $articulosService ?? new ArticulosService(
            repository: null,
            categoriaService: $this->categoriaService,
            stockService: $this->stockService
        );
    }

    /**
     * Panel principal maestro de Artículos.
     */
    public function index(): void
    {
        Auth::requirePermission('articulos.ver');

        $busqueda = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $filtroTipo = isset($_GET['tipo']) ? trim((string)$_GET['tipo']) : '';
        $filtroProveedor = isset($_GET['proveedor']) ? trim((string)$_GET['proveedor']) : '';
        $filtroCategoria = isset($_GET['categoria']) ? trim((string)$_GET['categoria']) : '';
        $filtroEstado = isset($_GET['estado']) ? trim((string)$_GET['estado']) : 'todos';

        $metricas = $this->articulosService->obtenerMetricas();
        $proveedores = $this->articulosService->obtenerProveedores();
        $categorias = $this->categoriaService->listar();
        $categoriasNombres = array_map(fn($c) => $c->nombre, $categorias);

        $articulos = $this->articulosService->listar(
            busqueda: $busqueda !== '' ? $busqueda : null,
            filtroProveedor: $filtroProveedor !== '' ? $filtroProveedor : null,
            filtroCategoria: $filtroCategoria !== '' ? $filtroCategoria : null,
            filtroEstado: $filtroEstado,
            filtroTipo: $filtroTipo !== '' ? $filtroTipo : null
        );

        $itemsConPrecios = [];
        foreach ($articulos as $art) {
            $stockActual = null;
            $stockMinimo = null;
            $ubicacion = '';
            if ($art->controlaStock) {
                $stockObj = $this->stockService->obtenerItemPorArticuloId($art->id);
                $stockActual = $stockObj?->stockActual ?? 0.0;
                $stockMinimo = $stockObj?->stockMinimo ?? 0.0;
                $ubicacion = $stockObj?->ubicacion ?? '';
            }

            $itemsConPrecios[] = [
                'articulo'                  => $art,
                'precio_publico'            => $art->precioPublico,
                'precio_empresa'            => $art->precioEmpresa,
                'precio_formateado_publico' => '$ ' . number_format($art->precioPublico, 2, ',', '.'),
                'precio_formateado_empresa' => '$ ' . number_format($art->precioEmpresa, 2, ',', '.'),
                'stock_actual'              => $stockActual,
                'stock_minimo'              => $stockMinimo,
                'ubicacion'                 => $ubicacion,
            ];
        }

        $flashSuccess = $_SESSION['flash_articulos_success'] ?? null;
        $flashError   = $_SESSION['flash_articulos_error'] ?? null;
        unset($_SESSION['flash_articulos_success'], $_SESSION['flash_articulos_error']);

        $viewData = [
            'items'             => $itemsConPrecios,
            'metricas'          => $metricas,
            'proveedores'       => $proveedores,
            'categorias'        => $categoriasNombres,
            'categoriasObj'     => $categorias,
            'busqueda'          => $busqueda,
            'filtroTipo'        => $filtroTipo,
            'filtroProveedor'   => $filtroProveedor,
            'filtroCategoria'   => $filtroCategoria,
            'filtroEstado'      => $filtroEstado,
            'flashSuccess'      => $flashSuccess,
            'flashError'        => $flashError,
            'activeNav'         => 'articulos',
            'title'             => 'Artículos · Maestro de Catálogo',
        ];

        extract($viewData);
        ob_start();
        require dirname(__DIR__) . '/Views/index.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * Alta o edición de un artículo y sus tarifas comerciales asociadas.
     */
    public function guardar(): void
    {
        Auth::requirePermission('articulos.editar');
        Csrf::validateRequest();
        $id = isset($_POST['id']) && trim((string)$_POST['id']) !== '' ? trim((string)$_POST['id']) : null;
        $usuario = Auth::user()['name'] ?? 'admin';

        $eliminarImagen = !empty($_POST['eliminar_imagen']) && (string)$_POST['eliminar_imagen'] === '1';
        $imagenPrincipal = trim((string)($_POST['imagen_principal'] ?? ''));

        if ($eliminarImagen) {
            if ($id !== null) {
                $actual = $this->articulosService->obtenerPorId($id);
                if ($actual && !empty($actual->imagenPrincipal)) {
                    $oldPath = dirname(__DIR__, 3) . '/public' . $actual->imagenPrincipal;
                    if (file_exists($oldPath) && is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            }
            $imagenPrincipal = '';
        }

        // Manejo de carga de imagen si se envió archivo
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $uploadsDir = dirname(__DIR__, 3) . '/public/uploads/articulos';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0775, true);
            }
            $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $cleanExt = strtolower($ext);
            if (in_array($cleanExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                // Borrar imagen anterior si existía
                if ($id !== null) {
                    $actual = $this->articulosService->obtenerPorId($id);
                    if ($actual && !empty($actual->imagenPrincipal)) {
                        $oldPath = dirname(__DIR__, 3) . '/public' . $actual->imagenPrincipal;
                        if (file_exists($oldPath) && is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                }
                $nombreArchivo = 'art_' . bin2hex(random_bytes(6)) . '.' . $cleanExt;
                $destino = $uploadsDir . DIRECTORY_SEPARATOR . $nombreArchivo;
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
                    $imagenPrincipal = '/uploads/articulos/' . $nombreArchivo;
                }
            }
        }

        $nombre = trim((string)($_POST['nombre'] ?? $_POST['descripcion'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? $nombre));

        $datos = [
            'id'               => $id,
            'codigo'           => trim((string)($_POST['codigo'] ?? '')),
            'sku'              => trim((string)($_POST['sku'] ?? '')) ?: null,
            'codigo_barras'    => trim((string)($_POST['codigo_barras'] ?? '')) ?: null,
            'nombre'           => $nombre,
            'descripcion'      => $descripcion,
            'imagen_principal' => $imagenPrincipal ?: null,
            'tipo_articulo'    => trim((string)($_POST['tipo_articulo'] ?? $_POST['tipo_item'] ?? Articulo::TIPO_MATERIAL_INSUMO)),
            'unidad'           => trim((string)($_POST['unidad'] ?? 'u')),
            'linea'            => trim((string)($_POST['linea'] ?? '')) ?: null,
            'largo'            => isset($_POST['largo']) && $_POST['largo'] !== '' && (float)$_POST['largo'] > 0
                ? round(((float)$_POST['largo']) / 1000.0, 4)
                : null,
            'ancho'            => isset($_POST['ancho']) && $_POST['ancho'] !== '' && (float)$_POST['ancho'] > 0
                ? round(((float)$_POST['ancho']) / 1000.0, 4)
                : null,
            'peso'             => isset($_POST['peso']) && $_POST['peso'] !== '' ? (float)$_POST['peso'] : null,
            'detalle_tecnico'  => trim((string)($_POST['detalle_tecnico'] ?? $_POST['detalle'] ?? '')) ?: null,
            'categoria_id'     => trim((string)($_POST['categoria_id'] ?? '')) ?: null,
            'categoria'        => trim((string)($_POST['categoria'] ?? '')) ?: null,
            'proveedor'        => trim((string)($_POST['proveedor'] ?? '')) ?: null,
            'precio_publico'   => isset($_POST['precio_publico']) && $_POST['precio_publico'] !== '' ? $this->parsearMoneda($_POST['precio_publico']) : (float)($_POST['precio'] ?? 0.0),
            'precio_empresa'   => isset($_POST['precio_empresa']) && $_POST['precio_empresa'] !== '' ? $this->parsearMoneda($_POST['precio_empresa']) : null,
            'vendible'         => isset($_POST['vendible']) ? (bool)$_POST['vendible'] : false,
            'controla_stock'   => isset($_POST['controla_stock']) ? (bool)$_POST['controla_stock'] : false,
            'activo'           => isset($_POST['activo']) ? (bool)$_POST['activo'] : false,
            'stock_inicial'    => isset($_POST['stock_inicial']) && $_POST['stock_inicial'] !== '' ? (float)$_POST['stock_inicial'] : 0.0,
            'stock_minimo'     => isset($_POST['stock_minimo']) && $_POST['stock_minimo'] !== '' ? (float)$_POST['stock_minimo'] : 0.0,
            'ubicacion'        => trim((string)($_POST['ubicacion'] ?? '')) ?: null,
            'motivo_cambio'    => trim((string)($_POST['motivo_cambio'] ?? '')) ?: null,
        ];

        if (Auth::isAdmin()) {
            $datos['costo'] = isset($_POST['costo']) && $_POST['costo'] !== '' ? $this->parsearMoneda($_POST['costo']) : 0.0;
        } elseif ($id === null) {
            $datos['costo'] = 0.0;
        }
        // Si no es admin y es edición ($id !== null), 'costo' se omite de $datos para preservar el costo preexistente intacto.

        if ($id !== null) {
            $resultado = $this->articulosService->actualizar($id, $datos, $usuario);
        } else {
            $resultado = $this->articulosService->crear($datos, $usuario);
        }

        $esAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && mb_strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if ($esAjax) {
            if (!Auth::isAdmin() && isset($resultado['articulo']) && $resultado['articulo'] instanceof Articulo) {
                $sanitized = clone $resultado['articulo'];
                $sanitized->costo = 0.0;
                $resultado['articulo'] = $sanitized;
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $redirectTo = isset($_POST['redirect_to']) && trim((string)$_POST['redirect_to']) !== ''
            ? trim((string)$_POST['redirect_to'])
            : url('/articulos');

        if ($resultado['ok']) {
            $_SESSION['flash_articulos_success'] = $resultado['mensaje'];
            $_SESSION['flash_precios_success'] = $resultado['mensaje'];
        } else {
            $_SESSION['flash_articulos_error'] = $resultado['mensaje'];
            $_SESSION['flash_precios_error'] = $resultado['mensaje'];
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    /**
     * Alternar estado (activo / inactivo).
     */
    public function toggleEstado(string $id): void
    {
        Auth::requirePermission('articulos.editar');
        Csrf::validateRequest();
        $usuario = Auth::user()['name'] ?? 'admin';
        $resultado = $this->articulosService->toggleEstado($id, $usuario);

        $esAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && mb_strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if ($esAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['ok']) {
            $_SESSION['flash_articulos_success'] = $resultado['mensaje'];
        } else {
            $_SESSION['flash_articulos_error'] = $resultado['mensaje'];
        }

        header('Location: ' . url('/articulos'));
        exit;
    }

    /**
     * POST /articulos/{id}/eliminar
     * Eliminación permanente de un artículo (Solo Administrador).
     */
    public function eliminar(?string $id = null): void
    {
        Auth::requireRole('admin');
        Csrf::validateRequest();
        $targetId = trim((string)($id ?? $_POST['id'] ?? $_GET['id'] ?? ''));

        $esAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && mb_strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if (!Auth::isAdmin()) {
            if ($esAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode([
                    'ok'      => false,
                    'mensaje' => 'Acción denegada: Sólo los administradores pueden eliminar artículos del catálogo.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_articulos_error'] = 'Acción denegada: Sólo los administradores pueden eliminar artículos.';
            header('Location: ' . url('/articulos'));
            exit;
        }

        if ($targetId === '') {
            if ($esAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['ok' => false, 'mensaje' => 'Identificador de artículo no especificado.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_articulos_error'] = 'Identificador de artículo no especificado.';
            header('Location: ' . url('/articulos'));
            exit;
        }

        $usuario = Auth::user()['name'] ?? 'admin';
        $resultado = $this->articulosService->eliminar($targetId, $usuario);

        if ($esAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['ok']) {
            $_SESSION['flash_articulos_success'] = $resultado['mensaje'];
        } else {
            $_SESSION['flash_articulos_error'] = $resultado['mensaje'];
        }

        header('Location: ' . url('/articulos'));
        exit;
    }

    /**
     * GET /articulos/buscar (JSON)
     */
    public function buscar(): void
    {
        Auth::requirePermission('articulos.ver');
        $termino = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $resultados = $this->articulosService->buscar($termino);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($resultados, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function buscarApi(): void
    {
        $this->buscar();
    }

    /**
     * GET /articulos/{id} (JSON)
     */
    public function detalle(string $id): void
    {
        Auth::requirePermission('articulos.ver');
        $art = $this->articulosService->obtenerPorId($id);
        if ($art === null) {
            $art = $this->articulosService->obtenerPorCodigo($id);
        }

        if ($art === null) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(404);
            echo json_encode(['error' => 'Artículo no encontrado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $data = $art->toArray();
        if ($art->largo !== null) {
            $data['largo'] = floor($art->largo * 1000) == $art->largo * 1000 ? (int)($art->largo * 1000) : round($art->largo * 1000, 2);
            $data['largo_mm'] = $data['largo'];
        }
        if ($art->ancho !== null) {
            $data['ancho'] = floor($art->ancho * 1000) == $art->ancho * 1000 ? (int)($art->ancho * 1000) : round($art->ancho * 1000, 2);
            $data['ancho_mm'] = $data['ancho'];
        }
        $data['stock_actual'] = $art->controlaStock ? $this->articulosService->obtenerStockActual($art->id) : 0.0;
        $data['historial_precios'] = $this->articulosService->obtenerHistorialPrecios($art->id);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function detalleApi(string $id): void
    {
        $this->detalle($id);
    }

    /**
     * Parsea un valor monetario eliminando símbolos '$', espacios y separadores de miles.
     */
    private function parsearMoneda(mixed $valor): float
    {
        if (is_numeric($valor)) {
            return (float)$valor;
        }
        if (!is_string($valor)) {
            return 0.0;
        }
        $s = trim($valor);
        if ($s === '') {
            return 0.0;
        }
        $s = preg_replace('/[^\d,.-]/', '', $s);
        if ($s === '') {
            return 0.0;
        }
        if (str_contains($s, '.') && str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, '.')) {
            if (substr_count($s, '.') > 1 || preg_match('/^\d{1,3}\.\d{3}$/', $s)) {
                $s = str_replace('.', '', $s);
            }
        }
        return is_numeric($s) ? (float)$s : 0.0;
    }
}
