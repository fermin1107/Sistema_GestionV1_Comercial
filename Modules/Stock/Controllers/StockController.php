<?php

declare(strict_types=1);

namespace App\Modules\Stock\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Stock\Domain\ItemStock;
use App\Modules\Stock\Domain\MovimientoStock;
use App\Modules\Stock\Services\StockService;

/**
 * StockController
 *
 * Controlador principal del módulo Pañol / Stock.
 */
class StockController
{
    private StockService $service;

    public function __construct(?StockService $service = null)
    {
        $this->service = $service ?? new StockService();
    }

    /**
     * GET /stock
     * Listado general de existencias, KPIs y filtros.
     */
    public function index(): void
    {
        Auth::requirePermission('stock.ver');

        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : null;
        $categoria = isset($_GET['categoria']) && is_string($_GET['categoria']) ? trim($_GET['categoria']) : null;
        $proveedor = isset($_GET['proveedor']) && is_string($_GET['proveedor']) ? trim($_GET['proveedor']) : null;
        $estado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : null;

        $inventario = $this->service->listarInventario(
            busqueda: $busqueda,
            categoria: $categoria,
            proveedor: $proveedor,
            estado: $estado
        );

        $metricas = $this->service->obtenerMetricas();
        $categorias = $this->service->obtenerCategorias();
        $proveedores = $this->service->obtenerProveedores();

        $flashSuccess = $_SESSION['flash_stock_success'] ?? null;
        $flashError = $_SESSION['flash_stock_error'] ?? null;
        unset($_SESSION['flash_stock_success'], $_SESSION['flash_stock_error']);

        $pageTitle = 'Pañol / Stock &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'stock';

        $this->renderView('index', [
            'inventario'   => $inventario,
            'metricas'     => $metricas,
            'categorias'   => $categorias,
            'proveedores'  => $proveedores,
            'busqueda'     => $busqueda ?? '',
            'catFiltro'    => $categoria ?? '',
            'provFiltro'   => $proveedor ?? '',
            'estadoFiltro' => $estado ?? '',
            'unidades'     => ItemStock::UNIDADES_VALIDAS,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * GET /stock/item/{id}
     * Ficha individual y Kardex cronológico de movimientos.
     */
    public function kardex(string $id): void
    {
        Auth::requirePermission('stock.ver');
        $kardex = $this->service->obtenerKardex($id);
        if ($kardex === null) {
            $this->renderNotFound($id);
            return;
        }

        $flashSuccess = $_SESSION['flash_stock_success'] ?? null;
        $flashError = $_SESSION['flash_stock_error'] ?? null;
        unset($_SESSION['flash_stock_success'], $_SESSION['flash_stock_error']);

        $artDesc = $kardex['articulo']?->descripcion ?? 'Artículo';
        $pageTitle = 'Kardex ' . $kardex['item']->id . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'stock';

        $this->renderView('kardex', [
            'item'         => $kardex['item'],
            'articulo'     => $kardex['articulo'],
            'movimientos'  => $kardex['movimientos'],
            'valorEstimado'=> $kardex['valor_estimado'],
            'unidades'     => ItemStock::UNIDADES_VALIDAS,
            'tiposMov'     => MovimientoStock::TIPOS_VALIDOS,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * POST /stock/configurar
     * Configuración inicial o modificación de stock para un artículo.
     */
    public function configurar(): void
    {
        Auth::requirePermission('stock.ajustar');
        Csrf::validateRequest();
        $input = $this->obtenerInput();
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->configurarItem($input, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_stock_success'] = 'Configuración de stock guardada exitosamente.';
        } else {
            $_SESSION['flash_stock_error'] = $resultado['error'] ?? 'Error al configurar stock.';
        }

        redirect('/stock');
    }

    /**
     * POST /stock/movimiento
     * Registra un movimiento de stock (Ingreso, Egreso, Ajuste Positivo o Negativo).
     */
    public function movimiento(): void
    {
        Csrf::validateRequest();
        $input = $this->obtenerInput();
        $tipo = strtolower(trim((string)($input['tipo'] ?? $input['tipo_movimiento'] ?? '')));
        if (str_starts_with($tipo, 'ajuste')) {
            Auth::requirePermission('stock.ajustar');
        } else {
            Auth::requirePermission('stock.movimientos');
        }

        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->registrarMovimiento($input, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            $respData = $resultado;
            if ($resultado['success'] && isset($resultado['item'])) {
                $respData['stock_actual'] = (float)$resultado['item']->stockActual;
                $respData['unidad_stock'] = (string)$resultado['item']->unidadStock;
            }
            echo json_encode($respData, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_stock_success'] = sprintf(
                'Movimiento de stock registrado: %s (%s). Nuevo saldo: %s %s',
                $resultado['movimiento']->motivo,
                $resultado['movimiento']->getEtiquetaSigno(),
                ItemStock::formatearCantidad($resultado['item']->stockActual),
                htmlspecialchars($resultado['item']->unidadStock, ENT_QUOTES)
            );
        } else {
            $_SESSION['flash_stock_error'] = $resultado['error'] ?? 'Error al registrar movimiento.';
        }

        $redirectUrl = !empty($input['redirect_kardex']) && !empty($input['item_stock_id'])
            ? '/stock/item/' . rawurlencode((string)$input['item_stock_id'])
            : '/stock';

        redirect($redirectUrl);
    }

    /**
     * POST /stock/entregar
     * Entrega de material del pañol a un empleado para una obra/trabajo.
     */
    public function entregar(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('stock.movimientos');

        $input = $this->obtenerInput();
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->entregarMaterial($input, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_stock_success'] = $resultado['mensaje'] ?? 'Entrega de material registrada exitosamente.';
        } else {
            $_SESSION['flash_stock_error'] = $resultado['error'] ?? 'Error al entregar material.';
        }

        redirect('/stock');
    }

    /**
     * POST /stock/devolver
     * Devolución de sobrante de material de una obra/empleado al pañol.
     */
    public function devolver(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('stock.movimientos');

        $input = $this->obtenerInput();
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->devolverMaterial($input, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_stock_success'] = $resultado['mensaje'] ?? 'Devolución de material registrada exitosamente.';
        } else {
            $_SESSION['flash_stock_error'] = $resultado['error'] ?? 'Error al registrar devolución.';
        }

        redirect('/stock');
    }

    /**
     * GET /stock/consumo-obra
     * Consulta JSON del consumo neto de materiales de una obra.
     */
    public function consumoObra(): void
    {
        Auth::requirePermission('stock.ver');
        $obra = isset($_GET['obra']) && is_string($_GET['obra']) ? trim($_GET['obra']) : '';
        if ($obra === '') {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Debe especificar el nombre de la obra.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $balance = $this->service->obtenerConsumoObra($obra);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'data' => $balance], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * GET /stock/api/articulos
     * Endpoint API para buscar artículos en los modales de movimiento o configuración.
     */
    public function buscarArticulosApi(): void
    {
        Auth::requirePermission('stock.ver');
        $termino = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $resultados = $this->service->buscarArticulosParaStock($termino, 30);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'total'      => count($resultados),
            'resultados' => $resultados,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function renderNotFound(string $id): void
    {
        http_response_code(404);
        $pageTitle = 'Ítem de stock no encontrado &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'stock';

        $content = '<div style="padding:48px 24px; text-align:center;">'
            . '<h2 style="font-size:22px; font-weight:800; color:#ef4444; margin-bottom:12px;">Ítem de Stock no encontrado</h2>'
            . '<p style="color:#64748b; font-size:14px; margin-bottom:20px;">No se localizó ningún registro de pañol con identificador: <code>' . htmlspecialchars($id, ENT_QUOTES) . '</code></p>'
            . '<a href="' . htmlspecialchars(url('/stock'), ENT_QUOTES) . '" class="btn btn-secondary">Volver al Pañol / Stock</a>'
            . '</div>';

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
        exit;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderView(string $viewName, array $data, string $pageTitle, string $activeNav): void
    {
        extract($data, EXTR_SKIP);

        $viewFile = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewFile)) {
            throw new \RuntimeException("Vista de stock no encontrada: {$viewFile}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $extraCss = ['/module-assets/Stock/css/stock.css?v=3'];
        $extraJs = ['/module-assets/Stock/js/stock.js?v=2'];

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerInput(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        return $_POST;
    }

    private function esperaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($accept, 'application/json') || strtolower($xReq) === 'xmlhttprequest';
    }
}
