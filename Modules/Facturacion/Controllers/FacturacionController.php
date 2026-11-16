<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Facturacion\Services\FacturacionService;

/**
 * FacturacionController
 *
 * Controlador principal para el módulo Facturación de MuranoV2.
 * Administra el listado por pestañas (Pendientes, Facturados, Todos),
 * la carga de comprobantes PDF, visualización, descarga, reemplazo y remoción segura.
 */
class FacturacionController
{
    private FacturacionService $service;
    /** @var array<string, mixed> */
    private array $company;

    public function __construct(?FacturacionService $service = null)
    {
        $this->service = $service ?? new FacturacionService();
        $this->company = company();
    }

    /**
     * GET /facturacion
     */
    public function index(): void
    {
        Auth::requirePermission('facturacion.ver');
        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? trim($_GET['tab']) : 'pendientes';
        if (!in_array($tab, ['pendientes', 'facturados', 'todos'], true)) {
            $tab = 'pendientes';
        }

        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

        $presupuestos = match ($tab) {
            'facturados' => $this->service->listarFacturados($busqueda !== '' ? $busqueda : null),
            'todos'      => $this->service->listarTodos($busqueda !== '' ? $busqueda : null),
            default      => $this->service->listarPendientes($busqueda !== '' ? $busqueda : null),
        };

        $metricas = $this->service->getMetricas();

        if (!Auth::isAdmin()) {
            $metricas = [
                'pendientes_count'  => 0,
                'facturados_count'  => 0,
                'total_count'       => 0,
                'importe_pendiente' => 0.0,
                'importe_facturado' => 0.0,
                'importe_total'     => 0.0,
            ];
        }

        $this->renderView('index', [
            'presupuestos' => $presupuestos,
            'metricas'     => $metricas,
            'tab'          => $tab,
            'busqueda'     => $busqueda,
        ], 'Facturación &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * GET /facturacion/{presupuesto_id}
     */
    public function detalle(string $presupuestoId): void
    {
        Auth::requirePermission('facturacion.ver');
        $detalle = $this->service->obtenerDetalle($presupuestoId);
        if ($detalle === null) {
            $this->renderNotFound($presupuestoId);
            return;
        }

        $this->renderView('detalle', [
            'presupuesto'        => $detalle['presupuesto'],
            'factura'            => $detalle['factura'],
            'estadoFacturacion'  => $detalle['estado_facturacion'],
            'error'              => null,
            'success'            => null,
        ], 'Facturación Presupuesto #' . $detalle['presupuesto']['numero'] . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * POST /facturacion/{presupuesto_id}/adjuntar
     */
    public function adjuntar(string $presupuestoId): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('facturacion.adjuntar');

        $file = $_FILES['archivo'] ?? ($_FILES['archivo_factura'] ?? []);
        $observacion = isset($_POST['observacion']) && is_string($_POST['observacion']) ? $_POST['observacion'] : null;

        $resultado = $this->service->adjuntarFactura($presupuestoId, $file, $observacion);

        if (!$resultado['success']) {
            if ($this->esperaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error de validación.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            http_response_code(422);
            $detalle = $this->service->obtenerDetalle($presupuestoId);
            $this->renderView('detalle', [
                'presupuesto'       => $detalle['presupuesto'] ?? ['id' => $presupuestoId, 'numero' => $presupuestoId, 'cliente' => '', 'obra' => '', 'total' => 0.0, 'fecha' => ''],
                'factura'           => null,
                'estadoFacturacion' => 'PENDIENTE',
                'error'             => $resultado['error'] ?? 'Error de validación al adjuntar factura.',
                'success'           => null,
            ], 'Facturación #' . $presupuestoId . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
            return;
        }

        if ($this->esperaJson()) {
            http_response_code(201);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'factura' => $resultado['factura']->toArray(),
                'redirect' => url('/facturacion/' . rawurlencode($presupuestoId)),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/facturacion/' . rawurlencode($presupuestoId));
    }

    /**
     * GET /facturacion/{presupuesto_id}/archivo
     */
    public function servirArchivo(string $presupuestoId): void
    {
        Auth::requirePermission('facturacion.ver');
        $info = $this->service->obtenerRutaArchivoSegura($presupuestoId);
        if ($info === null) {
            http_response_code(404);
            exit('Archivo de factura no encontrado o acceso denegado.');
        }

        $filePath = $info['path'];
        $nombreDescarga = $info['nombre_original'];
        $esDescarga = (isset($_GET['download']) && $_GET['download'] === '1') || (isset($_GET['descargar']) && $_GET['descargar'] === '1');

        $disposition = $esDescarga ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($nombreDescarga) . '"');
        header('Content-Length: ' . (string)$info['size']);
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');

        readfile($filePath);
        exit;
    }

    /**
     * POST /facturacion/{presupuesto_id}/reemplazar
     */
    public function reemplazar(string $presupuestoId): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('facturacion.adjuntar');

        $file = $_FILES['archivo'] ?? ($_FILES['archivo_factura'] ?? []);
        $observacion = isset($_POST['observacion']) && is_string($_POST['observacion']) ? $_POST['observacion'] : null;

        $resultado = $this->service->reemplazarFactura($presupuestoId, $file, $observacion);

        if (!$resultado['success']) {
            if ($this->esperaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error al reemplazar factura.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            http_response_code(422);
            $detalle = $this->service->obtenerDetalle($presupuestoId);
            $this->renderView('detalle', [
                'presupuesto'       => $detalle['presupuesto'],
                'factura'           => $detalle['factura'],
                'estadoFacturacion' => $detalle['estado_facturacion'],
                'error'             => $resultado['error'] ?? 'Error al reemplazar factura.',
                'success'           => null,
            ], 'Facturación #' . $presupuestoId . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
            return;
        }

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'factura' => $resultado['factura']->toArray(),
                'redirect' => url('/facturacion/' . rawurlencode($presupuestoId)),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/facturacion/' . rawurlencode($presupuestoId));
    }

    /**
     * POST /facturacion/{presupuesto_id}/quitar
     */
    public function quitar(string $presupuestoId): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('facturacion.eliminar');

        $resultado = $this->service->quitarFactura($presupuestoId);

        if (!$resultado['success']) {
            if ($this->esperaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error al quitar factura.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/facturacion/' . rawurlencode($presupuestoId));
        }

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Factura quitada exitosamente. El presupuesto volvió a PENDIENTE.',
                'redirect' => url('/facturacion'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/facturacion?tab=pendientes');
    }

    /**
     * Renderiza una vista dentro del layout maestro de Core.
     *
     * @param array<string, mixed> $viewData
     */
    private function renderView(string $viewName, array $viewData, string $title): void
    {
        $company = $this->company;
        $pageTitle = $title;
        $activeNav = 'facturacion';
        $extraCss = ['/module-assets/Facturacion/css/facturacion.css?v=2'];
        $extraJs = ['/module-assets/Facturacion/js/facturacion.js?v=2'];

        extract($viewData);

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista '{$viewName}' no encontrada en el módulo Facturación.");
        }
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    private function esperaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return str_contains($accept, 'application/json') || str_contains($contentType, 'application/json');
    }

    private function renderNotFound(string $presupuestoId): void
    {
        http_response_code(404);
        $company = $this->company;
        $pageTitle = 'Presupuesto no encontrado &bull; Facturación';
        $activeNav = 'facturacion';

        ob_start();
        ?>
        <div class="breadcrumb">
            <a href="<?= url('/') ?>">Inicio</a>
            <span class="separator">/</span>
            <a href="<?= url('/facturacion') ?>">Facturación</a>
            <span class="separator">/</span>
            <span class="current">No encontrado</span>
        </div>
        <div style="text-align: center; padding: 60px 20px; max-width: 520px; margin: 0 auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(239,68,68,0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <svg style="width: 32px; height: 32px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: #f8fafc; margin: 0 0 8px 0;">Presupuesto no encontrado</h1>
            <p style="font-size: 14px; color: #94a3b8; margin: 0 0 24px 0;">
                No existe ningún presupuesto confirmado registrado con el identificador <code><?= htmlspecialchars($presupuestoId, ENT_QUOTES) ?></code>.
            </p>
            <a href="<?= url('/facturacion') ?>" class="btn btn-primary" style="font-weight: 700;">Volver a Facturación</a>
        </div>
        <?php
        $content = ob_get_clean();
        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
        exit;
    }
}
