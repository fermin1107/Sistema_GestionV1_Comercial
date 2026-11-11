<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Ventas\Domain\Venta;
use App\Modules\Ventas\Services\VentaService;

/**
 * VentasController
 *
 * Controlador principal del módulo Ventas (TPV / Mostrador e Historial).
 */
class VentasController
{
    private VentaService $service;

    public function __construct(?VentaService $service = null)
    {
        $this->service = $service ?? new VentaService();
    }

    /**
     * GET /ventas
     * Pantalla principal del TPV de mostrador.
     */
    public function index(): void
    {
        Auth::requirePermission('ventas.ver');
        $kpis = $this->service->obtenerKpisTpv();
        $clientesRecientes = $this->service->buscarClientesParaTpv('');

        $flashSuccess = $_SESSION['flash_ventas_success'] ?? null;
        $flashError = $_SESSION['flash_ventas_error'] ?? null;
        unset($_SESSION['flash_ventas_success'], $_SESSION['flash_ventas_error']);

        $pageTitle = 'Ventas Mostrador &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'ventas';

        $this->renderView('tpv', [
            'kpis'                     => $kpis,
            'clientesRecientes'        => $clientesRecientes,
            'formasPago'               => Venta::FORMAS_PAGO_VALIDAS,
            'estadosPago'              => Venta::ESTADOS_PAGO_VALIDOS,
            'descuentoEfectivoDefault' => (float)company('ventas.descuento_efectivo_consumidor_final', 0.0),
            'flashSuccess'             => $flashSuccess,
            'flashError'               => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * GET /ventas/historial
     * Listado cronológico de tickets y ventas realizadas.
     */
    public function historial(): void
    {
        Auth::requirePermission('ventas.ver');
        $termino = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : null;
        $estado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : null;
        $estadoPago = isset($_GET['estado_pago']) && is_string($_GET['estado_pago']) ? trim($_GET['estado_pago']) : null;
        $formaPago = isset($_GET['forma_pago']) && is_string($_GET['forma_pago']) ? trim($_GET['forma_pago']) : null;
        $fecha = isset($_GET['fecha']) && is_string($_GET['fecha']) ? trim($_GET['fecha']) : null;

        $ventas = $this->service->listarVentas(
            termino: $termino,
            estado: $estado,
            estadoPago: $estadoPago,
            formaPago: $formaPago,
            fecha: $fecha
        );
        $kpis = $this->service->obtenerKpisTpv();

        $flashSuccess = $_SESSION['flash_ventas_success'] ?? null;
        $flashError = $_SESSION['flash_ventas_error'] ?? null;
        unset($_SESSION['flash_ventas_success'], $_SESSION['flash_ventas_error']);

        $pageTitle = 'Historial de Ventas &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'ventas';

        $this->renderView('historial', [
            'ventas'       => $ventas,
            'kpis'         => $kpis,
            'termino'      => $termino ?? '',
            'estado'       => $estado ?? '',
            'estadoPago'   => $estadoPago ?? '',
            'formaPago'    => $formaPago ?? '',
            'fecha'        => $fecha ?? '',
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * GET /ventas/{id}
     * Detalle del ticket de venta.
     */
    public function detalle(string $id): void
    {
        Auth::requirePermission('ventas.ver');
        $venta = $this->service->obtenerVenta($id);
        if ($venta === null) {
            $this->renderNotFound($id);
            return;
        }

        $flashSuccess = $_SESSION['flash_ventas_success'] ?? null;
        $flashError = $_SESSION['flash_ventas_error'] ?? null;
        unset($_SESSION['flash_ventas_success'], $_SESSION['flash_ventas_error']);

        $pageTitle = 'Ticket ' . $venta->getCodigoTicket() . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'ventas';

        $this->renderView('detalle', [
            'venta'        => $venta,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * POST /ventas/confirmar
     * Confirmación atómica de venta desde el TPV.
     */
    public function confirmar(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('ventas.crear');
        $input = $this->obtenerInput();
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->confirmarVenta($input, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode([
                'ok'      => $resultado['success'],
                'venta'   => isset($resultado['venta']) ? $resultado['venta']->toArray() : null,
                'error'   => $resultado['error'] ?? null,
                'mensaje' => $resultado['success'] ? 'Venta confirmada exitosamente.' : ($resultado['error'] ?? 'Error al procesar venta.'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_ventas_success'] = sprintf(
                'Venta %s confirmada con éxito ($ %s).',
                $resultado['venta']->getCodigoTicket(),
                number_format($resultado['venta']->total, 2, ',', '.')
            );
            redirect('/ventas/' . rawurlencode($resultado['venta']->id));
        } else {
            $_SESSION['flash_ventas_error'] = $resultado['error'] ?? 'Error al confirmar la venta.';
            redirect('/ventas');
        }
    }

    /**
     * POST /ventas/anular
     * Anula una venta y compensa el stock en el Kardex.
     */
    public function anular(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('ventas.anular');

        $input = $this->obtenerInput();
        $ventaId = trim((string)($input['venta_id'] ?? ''));
        $motivo = trim((string)($input['motivo'] ?? 'Anulación manual'));
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->anularVenta($ventaId, $motivo, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode([
                'ok'      => $resultado['success'],
                'venta'   => isset($resultado['venta']) ? $resultado['venta']->toArray() : null,
                'error'   => $resultado['error'] ?? null,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_ventas_success'] = 'Venta ' . $resultado['venta']->getCodigoTicket() . ' anulada correctamente. Las existencias fueron reintegradas al Kardex.';
        } else {
            $_SESSION['flash_ventas_error'] = $resultado['error'] ?? 'Error al anular la venta.';
        }

        redirect('/ventas/historial');
    }

    /**
     * GET /ventas/api/productos
     * Endpoint API para búsqueda instantánea en TPV con stock en vivo.
     */
    public function buscarProductosApi(): void
    {
        Auth::requirePermission('ventas.ver');
        $termino = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $productos = $this->service->buscarProductosParaTpv($termino, 30);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'total'      => count($productos),
            'resultados' => $productos,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * GET /ventas/api/clientes
     * Endpoint API para búsqueda de clientes en el selector TPV.
     */
    public function buscarClientesApi(): void
    {
        Auth::requirePermission('ventas.ver');
        $termino = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $clientes = $this->service->buscarClientesParaTpv($termino);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'total'      => count($clientes),
            'resultados' => $clientes,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function renderNotFound(string $id): void
    {
        http_response_code(404);
        $pageTitle = 'Ticket no encontrado &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'ventas';

        $content = '<div style="padding:48px 24px; text-align:center;">'
            . '<h2 style="font-size:22px; font-weight:800; color:#ef4444; margin-bottom:12px;">Ticket de Venta no encontrado</h2>'
            . '<p style="color:#64748b; font-size:14px; margin-bottom:20px;">No se localizó ninguna venta con el identificador: <code>' . htmlspecialchars($id, ENT_QUOTES) . '</code></p>'
            . '<a href="' . htmlspecialchars(url('/ventas'), ENT_QUOTES) . '" class="btn btn-secondary">Volver al TPV</a>'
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
            throw new \RuntimeException("Vista de ventas no encontrada: {$viewFile}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $extraCss = ['/module-assets/Ventas/css/ventas.css?v=2'];
        $extraJs = ['/module-assets/Ventas/js/ventas-tpv.js?v=3'];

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
            $decoded = json_decode((string)$raw, true);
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
