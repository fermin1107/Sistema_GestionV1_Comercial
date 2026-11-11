<?php

declare(strict_types=1);

namespace App\Modules\Empleados\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Empleados\Services\EmpleadoService;
use Throwable;

class EmpleadosController
{
    private EmpleadoService $service;

    public function __construct(?EmpleadoService $service = null)
    {
        $this->service = $service ?? new EmpleadoService();
    }

    /**
     * GET /empleados
     */
    public function index(): void
    {
        Auth::requirePermission('empleados.ver');

        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $filtroEstado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : 'todos';
        if (!in_array($filtroEstado, ['todos', 'activos', 'inactivos'], true)) {
            $filtroEstado = 'todos';
        }

        $mesYm = isset($_GET['mes']) && is_string($_GET['mes']) && preg_match('/^\d{4}-\d{2}$/', $_GET['mes'])
            ? trim($_GET['mes'])
            : date('Y-m');

        $empresaId = Auth::empresaId();
        $items = $this->service->listarEmpleadosConResumen(
            busqueda: $busqueda !== '' ? $busqueda : null,
            filtroEstado: $filtroEstado,
            mesYm: $mesYm,
            empresaId: $empresaId
        );

        $metricas = $this->service->obtenerMetricasGlobales($mesYm, $empresaId);

        $flashSuccess = $_SESSION['flash_empleados_success'] ?? null;
        $flashError = $_SESSION['flash_empleados_error'] ?? null;
        unset($_SESSION['flash_empleados_success'], $_SESSION['flash_empleados_error']);

        $this->renderView('index', [
            'items'        => $items,
            'metricas'     => $metricas,
            'busqueda'     => $busqueda,
            'filtroEstado' => $filtroEstado,
            'mesActual'    => $mesYm,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], 'Empleados &bull; ' . company('nombre_comercial', 'Murano'));
    }

    /**
     * POST /empleados
     */
    public function guardar(): void
    {
        Auth::requirePermission('empleados.crear');

        if (!Csrf::validate()) {
            $this->responderError('Sesión o token CSRF inválido. Por favor recargá la página.', 403);
            return;
        }

        $datos = $this->obtenerDatosPeticion();
        if (!Auth::isAdmin()) {
            unset($datos['sueldo_referencia']);
        }

        try {
            $empresaId = Auth::empresaId();
            $id = $this->service->crearEmpleado($datos, $empresaId);

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'id' => $id, 'message' => 'Empleado creado exitosamente.']);
                exit;
            }

            $_SESSION['flash_empleados_success'] = 'Empleado registrado correctamente.';
            header('Location: ' . url('/empleados/' . $id));
            exit;
        } catch (Throwable $e) {
            $this->responderError($e->getMessage(), 400);
        }
    }

    /**
     * GET /empleados/{id}
     *
     * @param array<string, mixed> $params
     */
    public function detalle(array $params = []): void
    {
        Auth::requirePermission('empleados.ver');

        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            $this->renderNotFound(0);
            return;
        }

        $mesYm = isset($_GET['mes']) && is_string($_GET['mes']) && preg_match('/^\d{4}-\d{2}$/', $_GET['mes'])
            ? trim($_GET['mes'])
            : date('Y-m');

        $ficha = $this->service->obtenerFichaEmpleado($id, $mesYm);
        if (!$ficha) {
            $this->renderNotFound($id);
            return;
        }

        $flashSuccess = $_SESSION['flash_empleados_success'] ?? null;
        $flashError = $_SESSION['flash_empleados_error'] ?? null;
        unset($_SESSION['flash_empleados_success'], $_SESSION['flash_empleados_error']);

        $this->renderView('detalle', [
            'empleado'     => $ficha['empleado'],
            'metricas'     => $ficha['metricas'],
            'saldo'        => $ficha['saldo'],
            'movimientos'  => $ficha['movimientos'],
            'mesActual'    => $mesYm,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], htmlspecialchars($ficha['empleado']->nombre, ENT_QUOTES) . ' &bull; Ficha de Empleado');
    }

    /**
     * POST /empleados/{id}/editar
     *
     * @param array<string, mixed> $params
     */
    public function actualizar(array $params = []): void
    {
        Auth::requirePermission('empleados.editar');

        if (!Csrf::validate()) {
            $this->responderError('Token CSRF inválido.', 403);
            return;
        }

        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));
        $datos = $this->obtenerDatosPeticion();
        if (!Auth::isAdmin()) {
            unset($datos['sueldo_referencia']);
        }

        try {
            $this->service->actualizarEmpleado($id, $datos);

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'message' => 'Datos actualizados con éxito.']);
                exit;
            }

            $_SESSION['flash_empleados_success'] = 'Empleado actualizado correctamente.';
            header('Location: ' . url('/empleados/' . $id));
            exit;
        } catch (Throwable $e) {
            $this->responderError($e->getMessage(), 400);
        }
    }

    /**
     * POST /empleados/{id}/adelanto
     *
     * @param array<string, mixed> $params
     */
    public function registrarAdelanto(array $params = []): void
    {
        Auth::requirePermission('empleados.movimientos');

        if (!Csrf::validate()) {
            $this->responderError('Token CSRF inválido.', 403);
            return;
        }

        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));
        $datos = $this->obtenerDatosPeticion();

        $fecha = trim((string)($datos['fecha'] ?? date('Y-m-d')));
        $importe = (float)($datos['importe'] ?? 0.0);
        $medioPago = trim((string)($datos['medio_pago'] ?? 'efectivo'));
        $observacion = !empty($datos['observacion']) ? trim((string)$datos['observacion']) : null;
        $createdBy = Auth::name() ?? Auth::username() ?? 'Sistema';
        $rawUid = Auth::id();
        $usuarioId = ($rawUid !== null && is_numeric((string)$rawUid)) ? (int)$rawUid : null;
        $empresaId = (int)Auth::empresaId();

        try {
            $this->service->registrarAdelanto(
                empleadoId: $id,
                fecha: $fecha,
                importe: $importe,
                observacion: $observacion,
                createdBy: $createdBy,
                medioPago: $medioPago,
                usuarioId: $usuarioId,
                empresaId: $empresaId
            );

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'message' => 'Adelanto registrado exitosamente.']);
                exit;
            }

            $mensajeExito = ($medioPago === 'transferencia')
                ? 'Adelanto registrado por transferencia bancaria y asentado en Caja.'
                : 'Adelanto registrado en efectivo con egreso en Caja.';

            $_SESSION['flash_empleados_success'] = $mensajeExito;
            header('Location: ' . url('/empleados/' . $id));
            exit;
        } catch (Throwable $e) {
            $this->responderError($e->getMessage(), 400);
        }
    }

    /**
     * POST /empleados/{id}/tardanza
     *
     * @param array<string, mixed> $params
     */
    public function registrarTardanza(array $params = []): void
    {
        Auth::requirePermission('empleados.movimientos');

        if (!Csrf::validate()) {
            $this->responderError('Token CSRF inválido.', 403);
            return;
        }

        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));
        $datos = $this->obtenerDatosPeticion();

        $fecha = trim((string)($datos['fecha'] ?? date('Y-m-d')));
        $minutos = (int)($datos['minutos'] ?? 0);
        $observacion = !empty($datos['observacion']) ? trim((string)$datos['observacion']) : null;
        $createdBy = Auth::name() ?? Auth::username() ?? 'Sistema';

        try {
            $this->service->registrarTardanza($id, $fecha, $minutos, $observacion, $createdBy);

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'message' => 'Llegada tarde registrada exitosamente.']);
                exit;
            }

            $_SESSION['flash_empleados_success'] = 'Llegada tarde registrada.';
            header('Location: ' . url('/empleados/' . $id));
            exit;
        } catch (Throwable $e) {
            $this->responderError($e->getMessage(), 400);
        }
    }

    /**
     * POST /empleados/{id}/estado
     *
     * @param array<string, mixed> $params
     */
    public function toggleEstado(array $params = []): void
    {
        Auth::requirePermission('empleados.editar');

        if (!Csrf::validate()) {
            $this->responderError('Token CSRF inválido.', 403);
            return;
        }

        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));
        $datos = $this->obtenerDatosPeticion();
        $activo = (bool)($datos['activo'] ?? false);

        try {
            $this->service->cambiarEstado($id, $activo);

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'activo' => $activo]);
                exit;
            }

            $_SESSION['flash_empleados_success'] = $activo ? 'Empleado reactivado.' : 'Empleado desactivado.';
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/empleados');
            header('Location: ' . $referer);
            exit;
        } catch (Throwable $e) {
            $this->responderError($e->getMessage(), 400);
        }
    }

    /**
     * POST /empleados/{id}/eliminar
     *
     * @param array<string, mixed> $params
     */
    public function eliminar(array $params = []): void
    {
        Auth::requirePermission('empleados.eliminar');

        if (!Csrf::validate()) {
            $this->responderError('Token CSRF inválido.', 403);
            return;
        }

        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));

        try {
            $this->service->eliminarEmpleado($id);

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'message' => 'Empleado eliminado definitivamente.']);
                exit;
            }

            $_SESSION['flash_empleados_success'] = 'Empleado y sus registros asociados fueron eliminados definitivamente.';
            header('Location: ' . url('/empleados'));
            exit;
        } catch (Throwable $e) {
            $this->responderError($e->getMessage(), 400);
        }
    }

    /**
     * @param array<string, mixed> $viewData
     */
    private function renderView(string $viewName, array $viewData, string $title): void
    {
        $company = company();
        $pageTitle = $title;
        $activeNav = 'empleados';
        $extraCss = ['/module-assets/Empleados/css/empleados.css?v=1'];
        $extraJs = ['/module-assets/Empleados/js/empleados.js?v=1'];

        extract($viewData);

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista '{$viewName}' no encontrada en el módulo Empleados.");
        }
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    private function renderNotFound(int $id): void
    {
        http_response_code(404);
        $company = company();
        $pageTitle = 'Empleado no encontrado &bull; ' . company('nombre_comercial', 'Murano');
        $activeNav = 'empleados';

        ob_start();
        ?>
        <div class="breadcrumb">
            <a href="<?= url('/') ?>">Inicio</a>
            <span class="separator">/</span>
            <a href="<?= url('/empleados') ?>">Empleados</a>
            <span class="separator">/</span>
            <span class="current">No encontrado</span>
        </div>
        <div style="text-align: center; padding: 60px 20px; max-width: 520px; margin: 0 auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(239,68,68,0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <svg style="width: 32px; height: 32px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 8px 0;">Empleado no encontrado</h1>
            <p style="font-size: 14px; color: #64748b; margin: 0 0 24px 0;">
                No existe ningún empleado registrado con el identificador <code>#<?= $id ?></code>.
            </p>
            <a href="<?= url('/empleados') ?>" class="btn btn-primary" style="font-weight: 700;">Volver al Directorio de Empleados</a>
        </div>
        <?php
        $content = ob_get_clean();
        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
        exit;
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

    private function responderError(string $mensaje, int $codigoHttp = 400): void
    {
        http_response_code($codigoHttp);
        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => $mensaje]);
            exit;
        }

        $_SESSION['flash_empleados_error'] = $mensaje;
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/empleados');
        header('Location: ' . $referer);
        exit;
    }
}
