<?php

declare(strict_types=1);

namespace App\Modules\Clientes\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Clientes\Domain\Cliente;
use App\Modules\Clientes\Services\ClienteService;

/**
 * ClientesController
 *
 * Controlador principal del módulo Clientes.
 * Gestiona el ciclo completo: listado, filtros, búsqueda, alta, edición, detalle y estado.
 */
class ClientesController
{
    private ClienteService $service;
    /** @var array<string, mixed> */
    private array $company;

    public function __construct(?ClienteService $service = null)
    {
        $this->service = $service ?? new ClienteService();
        $this->company = company();
    }

    /**
     * GET /clientes
     */
    public function index(): void
    {
        Auth::requirePermission('clientes.ver');

        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $filtroEstado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : 'todos';
        if (!in_array($filtroEstado, ['todos', 'activos', 'inactivos'], true)) {
            $filtroEstado = 'todos';
        }

        $clientes = $this->service->listarClientes(
            busqueda: $busqueda !== '' ? $busqueda : null,
            filtroEstado: $filtroEstado
        );

        $metricas = $this->service->getMetricas();

        $this->renderView('index', [
            'clientes'     => $clientes,
            'metricas'     => $metricas,
            'busqueda'     => $busqueda,
            'filtroEstado' => $filtroEstado,
        ], 'Clientes &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * GET /clientes/nuevo
     */
    public function nuevo(): void
    {
        Auth::requirePermission('clientes.crear');

        $this->renderView('formulario', [
            'esEdicion' => false,
            'cliente'   => null,
            'error'     => null,
            'datos'     => [],
        ], 'Nuevo Cliente &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * POST /clientes/nuevo
     */
    public function guardarNuevo(): void
    {
        Auth::requirePermission('clientes.crear');
        Csrf::validateRequest();
        $input = $this->obtenerDatosPeticion();
        $resultado = $this->service->crearCliente($input);

        if (!$resultado['success']) {
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error de validación.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $this->renderView('formulario', [
                'esEdicion' => false,
                'cliente'   => null,
                'error'     => $resultado['error'] ?? 'Error de validación.',
                'datos'     => $input,
            ], 'Nuevo Cliente &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
            return;
        }

        /** @var Cliente $cliente */
        $cliente = $resultado['cliente'];

        if ($this->esperaRespuestaJson()) {
            http_response_code(201);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'cliente' => $cliente->toArray(),
                'redirect' => url('/clientes/' . rawurlencode($cliente->id)),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/clientes/' . rawurlencode($cliente->id));
    }

    /**
     * GET /clientes/{id}
     */
    public function detalle(string $id): void
    {
        Auth::requirePermission('clientes.ver');
        $cliente = $this->service->obtenerCliente($id);
        if ($cliente === null) {
            $this->renderNotFound($id);
            return;
        }

        $this->renderView('detalle', [
            'cliente' => $cliente,
        ], htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) . ' &bull; Clientes');
    }

    /**
     * GET /clientes/{id}/editar
     */
    public function editar(string $id): void
    {
        Auth::requirePermission('clientes.editar');
        $cliente = $this->service->obtenerCliente($id);
        if ($cliente === null) {
            $this->renderNotFound($id);
            return;
        }

        $this->renderView('formulario', [
            'esEdicion' => true,
            'cliente'   => $cliente,
            'error'     => null,
            'datos'     => $cliente->toArray(),
        ], 'Editar ' . htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) . ' &bull; Clientes');
    }

    /**
     * POST /clientes/{id}/editar
     */
    public function guardarEdicion(string $id): void
    {
        Auth::requirePermission('clientes.editar');
        Csrf::validateRequest();
        $cliente = $this->service->obtenerCliente($id);
        if ($cliente === null) {
            $this->renderNotFound($id);
            return;
        }

        $input = $this->obtenerDatosPeticion();
        $resultado = $this->service->actualizarCliente($id, $input);

        if (!$resultado['success']) {
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error al actualizar.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $this->renderView('formulario', [
                'esEdicion' => true,
                'cliente'   => $cliente,
                'error'     => $resultado['error'] ?? 'Error al actualizar.',
                'datos'     => $input,
            ], 'Editar ' . htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) . ' &bull; Clientes');
            return;
        }

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'cliente' => $resultado['cliente']->toArray(),
                'redirect' => url('/clientes/' . rawurlencode($id)),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/clientes/' . rawurlencode($id));
    }

    /**
     * POST /clientes/{id}/estado
     */
    public function cambiarEstado(string $id): void
    {
        Auth::requirePermission('clientes.editar');
        Csrf::validateRequest();
        $cliente = $this->service->obtenerCliente($id);
        if ($cliente === null) {
            $this->renderNotFound($id);
            return;
        }

        $input = $this->obtenerDatosPeticion();
        $nuevoEstado = null;
        if (isset($input['activo']) && $input['activo'] !== '') {
            $nuevoEstado = filter_var($input['activo'], FILTER_VALIDATE_BOOLEAN);
        } else {
            $nuevoEstado = !$cliente->activo;
        }

        $resultado = $this->service->cambiarEstado($id, $nuevoEstado);

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'activo'  => $resultado['cliente']->activo,
                'cliente' => $resultado['cliente']->toArray(),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/clientes/' . rawurlencode($id));
    }

    /**
     * POST /clientes/{id}/eliminar
     */
    public function eliminar(string $id): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('clientes.eliminar');

        $cliente = $this->service->obtenerCliente($id);
        if ($cliente === null) {
            $this->renderNotFound($id);
            return;
        }

        $resultado = $this->service->eliminarCliente($id);

        if (!$resultado['success']) {
            $msg = $resultado['error'] ?? 'No se puede eliminar porque posee historial. Puede desactivarlo.';
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'      => false,
                    'success' => false,
                    'error'   => $msg,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            http_response_code(422);
            $this->renderView('detalle', [
                'cliente' => $cliente,
                'error'   => $msg,
            ], 'Cliente: ' . htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) . ' &bull; Clientes');
            return;
        }

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'       => true,
                'success'  => true,
                'redirect' => url('/clientes'),
                'message'  => $resultado['mensaje'] ?? 'Cliente eliminado correctamente.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/clientes');
    }

    /**
     * Renderiza una vista inyectándola en el layout maestro de Core.
     *
     * @param array<string, mixed> $viewData
     */
    private function renderView(string $viewName, array $viewData, string $title): void
    {
        $company = $this->company;
        $pageTitle = $title;
        $activeNav = 'clientes';
        $extraCss = ['/module-assets/Clientes/css/clientes.css?v=2'];
        $extraJs = ['/module-assets/Clientes/js/clientes.js?v=2'];

        extract($viewData);

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista '{$viewName}' no encontrada en el módulo Clientes.");
        }
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerDatosPeticion(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_merge($_POST, $decoded);
            }
        }
        return $_POST;
    }

    private function esperaRespuestaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return str_contains($accept, 'application/json') || str_contains($contentType, 'application/json');
    }

    private function renderNotFound(string $id): void
    {
        http_response_code(404);
        $company = $this->company;
        $pageTitle = 'Cliente no encontrado &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'clientes';

        ob_start();
        ?>
        <div class="breadcrumb">
            <a href="<?= url('/') ?>">Inicio</a>
            <span class="separator">/</span>
            <a href="<?= url('/clientes') ?>">Clientes</a>
            <span class="separator">/</span>
            <span class="current">No encontrado</span>
        </div>
        <div style="text-align: center; padding: 60px 20px; max-width: 520px; margin: 0 auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(239,68,68,0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <svg style="width: 32px; height: 32px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: #f8fafc; margin: 0 0 8px 0;">Cliente no encontrado</h1>
            <p style="font-size: 14px; color: #94a3b8; margin: 0 0 24px 0;">
                No existe ningún cliente registrado con el identificador <code><?= htmlspecialchars($id, ENT_QUOTES) ?></code>.
            </p>
            <a href="<?= url('/clientes') ?>" class="btn btn-primary" style="font-weight: 700;">Volver al Directorio de Clientes</a>
        </div>
        <?php
        $content = ob_get_clean();
        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
        exit;
    }
}
