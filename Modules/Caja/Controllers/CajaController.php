<?php

declare(strict_types=1);

namespace App\Modules\Caja\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Caja\Domain\CajaMovimiento;
use App\Modules\Caja\Services\CajaService;

class CajaController
{
    private CajaService $service;

    public function __construct(?CajaService $service = null)
    {
        $this->service = $service ?? new CajaService();
    }

    /**
     * GET /caja
     * Pantalla principal: Control Diario en vivo de la caja.
     */
    public function index(): void
    {
        Auth::requirePermission('caja.ver');
        $empresaId = Auth::empresaId();

        $cajaId = !empty($_GET['caja_id']) ? (int)$_GET['caja_id'] : 0;
        $estado = $this->service->obtenerEstadoControlDiario($cajaId, $empresaId);
        $categoriasIngreso = $this->service->obtenerCategorias($empresaId, CajaMovimiento::TIPO_INGRESO);
        $categoriasEgreso = $this->service->obtenerCategorias($empresaId, CajaMovimiento::TIPO_EGRESO);

        $flashSuccess = $_SESSION['flash_caja_success'] ?? null;
        $flashError = $_SESSION['flash_caja_error'] ?? null;
        unset($_SESSION['flash_caja_success'], $_SESSION['flash_caja_error']);

        $pageTitle = 'Control Diario de Caja &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'caja';

        $this->renderView('index', [
            'caja'               => $estado['caja'],
            'sesion'             => $estado['sesion'],
            'estaAbierta'        => $estado['esta_abierta'],
            'saldoInicial'       => $estado['saldo_inicial'],
            'ingresosEfectivo'   => $estado['ingresos_efectivo'],
            'egresosEfectivo'    => $estado['egresos_efectivo'],
            'efectivoTeorico'    => $estado['efectivo_teorico'],
            'otrosMedios'        => $estado['otros_medios'],
            'totalOtrosMedios'   => $estado['total_otros_medios'],
            'movimientos'        => $estado['movimientos'],
            'categoriasIngreso'  => $categoriasIngreso,
            'categoriasEgreso'   => $categoriasEgreso,
            'mediosPago'         => CajaMovimiento::MEDIOS_PAGO,
            'flashSuccess'       => $flashSuccess,
            'flashError'         => $flashError,
            'usuarioActual'      => Auth::username() ?? 'sistema',
        ], $pageTitle, $activeNav);
    }

    /**
     * POST /caja/abrir
     * Apertura de sesión diaria con declaración de saldo inicial.
     */
    public function abrir(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('caja.abrir');
        $empresaId = Auth::empresaId();

        $input = $this->obtenerInput();
        $saldoInicial = (float)($input['saldo_inicial'] ?? 0.0);
        $observaciones = isset($input['observaciones']) ? (string)$input['observaciones'] : null;
        $cajaId = !empty($input['caja_id']) ? (int)$input['caja_id'] : 0;

        $usuarioId = Auth::id() !== null ? (int)Auth::id() : null;
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->abrirSesion($cajaId, $saldoInicial, $observaciones, $usuarioId, $usuario, $empresaId);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode([
                'ok'      => $resultado['success'],
                'sesion'  => isset($resultado['sesion']) ? $resultado['sesion']->jsonSerialize() : null,
                'mensaje' => $resultado['success'] ? 'Caja abierta exitosamente.' : ($resultado['error'] ?? 'Error al abrir caja.'),
                'error'   => $resultado['error'] ?? null,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_caja_success'] = sprintf(
                'Caja abierta correctamente con un saldo inicial de $ %s.',
                number_format($saldoInicial, 2, ',', '.')
            );
        } else {
            $_SESSION['flash_caja_error'] = $resultado['error'] ?? 'No se pudo abrir la caja.';
        }

        redirect('/caja');
    }

    /**
     * POST /caja/movimientos
     * Registrar un ingreso o egreso manual.
     */
    public function crearMovimientoManual(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('caja.movimientos.crear');
        $empresaId = Auth::empresaId();

        $input = $this->obtenerInput();
        $usuarioId = Auth::id() !== null ? (int)Auth::id() : null;
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->registrarMovimientoManual($input, $usuarioId, $usuario, $empresaId);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode([
                'ok'         => $resultado['success'],
                'movimiento' => isset($resultado['movimiento']) ? $resultado['movimiento']->jsonSerialize() : null,
                'mensaje'    => $resultado['success'] ? 'Movimiento registrado correctamente.' : ($resultado['error'] ?? 'Error al registrar movimiento.'),
                'error'      => $resultado['error'] ?? null,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_caja_success'] = sprintf(
                '%s de $ %s registrado con éxito.',
                $resultado['movimiento']->tipo === CajaMovimiento::TIPO_INGRESO ? 'Ingreso' : 'Egreso',
                number_format($resultado['movimiento']->importe, 2, ',', '.')
            );
        } else {
            $_SESSION['flash_caja_error'] = $resultado['error'] ?? 'Error al registrar el movimiento.';
        }

        redirect('/caja');
    }

    /**
     * POST /caja/movimientos/{id}/reversar
     * Generar contra-asiento de reverso para un movimiento.
     */
    public function reversarMovimiento(string $id): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('caja.movimientos.reversar');
        $empresaId = Auth::empresaId();

        $input = $this->obtenerInput();
        $motivo = (string)($input['motivo'] ?? '');
        $movimientoId = (int)$id;

        $usuarioId = Auth::id() !== null ? (int)Auth::id() : null;
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->reversarMovimiento($movimientoId, $motivo, $usuarioId, $usuario, $empresaId);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode([
                'ok'      => $resultado['success'],
                'reverso' => isset($resultado['movimiento_reverso']) ? $resultado['movimiento_reverso']->jsonSerialize() : null,
                'mensaje' => $resultado['success'] ? 'Movimiento reversado correctamente.' : ($resultado['error'] ?? 'Error al reversar movimiento.'),
                'error'   => $resultado['error'] ?? null,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_caja_success'] = "Movimiento #{$movimientoId} reversado correctamente.";
        } else {
            $_SESSION['flash_caja_error'] = $resultado['error'] ?? 'Error al reversar el movimiento.';
        }

        redirect('/caja');
    }

    /**
     * POST /caja/cerrar
     * Arqueo y cierre definitivo de la sesión de caja.
     */
    public function cerrar(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('caja.cerrar');
        $empresaId = Auth::empresaId();

        $input = $this->obtenerInput();
        $sesionId = (int)($input['sesion_id'] ?? 0);
        $efectivoContado = (float)($input['efectivo_contado'] ?? 0.0);
        $observaciones = isset($input['observaciones']) ? (string)$input['observaciones'] : null;

        $usuarioId = Auth::id() !== null ? (int)Auth::id() : null;
        $usuario = Auth::username() ?? 'sistema';

        $resultado = $this->service->cerrarSesion($sesionId, $efectivoContado, $observaciones, $usuarioId, $usuario, $empresaId);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($resultado['success'] ? 200 : 422);
            echo json_encode([
                'ok'      => $resultado['success'],
                'sesion'  => isset($resultado['sesion']) ? $resultado['sesion']->jsonSerialize() : null,
                'mensaje' => $resultado['success'] ? 'Caja cerrada y arqueada exitosamente.' : ($resultado['error'] ?? 'Error al cerrar caja.'),
                'error'   => $resultado['error'] ?? null,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $dif = (float)$resultado['sesion']->diferencia;
            $msgDif = $dif == 0.0 ? 'Arqueo exacto ($ 0,00).' : ($dif > 0 ? sprintf('Sobrante: $ %s', number_format($dif, 2, ',', '.')) : sprintf('Faltante: $ %s', number_format(abs($dif), 2, ',', '.')));
            $_SESSION['flash_caja_success'] = "Caja cerrada correctamente. {$msgDif}";
            if (!Auth::isAdmin()) {
                redirect('/caja');
            }
            redirect('/caja/cierres/' . rawurlencode((string)$resultado['sesion']->id));
        } else {
            $_SESSION['flash_caja_error'] = $resultado['error'] ?? 'Error al cerrar la caja.';
            redirect('/caja');
        }
    }

    /**
     * GET /caja/movimientos
     * Historial cronológico de todos los movimientos con filtros.
     * Ventas solo visualiza los movimientos del día actual en la zona horaria del sistema.
     */
    public function movimientos(): void
    {
        Auth::requirePermission('caja.historial.ver');
        $empresaId = Auth::empresaId();

        $filtros = [
            'q'            => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : null,
            'tipo'         => isset($_GET['tipo']) && is_string($_GET['tipo']) ? trim($_GET['tipo']) : null,
            'medio_pago'   => isset($_GET['medio_pago']) && is_string($_GET['medio_pago']) ? trim($_GET['medio_pago']) : null,
            'categoria_id' => isset($_GET['categoria_id']) && is_numeric($_GET['categoria_id']) ? (int)$_GET['categoria_id'] : null,
            'estado'       => isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : null,
            'fecha_desde'  => isset($_GET['fecha_desde']) && is_string($_GET['fecha_desde']) ? trim($_GET['fecha_desde']) : null,
            'fecha_hasta'  => isset($_GET['fecha_hasta']) && is_string($_GET['fecha_hasta']) ? trim($_GET['fecha_hasta']) : null,
        ];

        // Restricción para Ventas: fijar obligatoriamente la consulta a los movimientos del día actual
        if (!Auth::isAdmin()) {
            $tz = new \DateTimeZone(date_default_timezone_get() ?: 'America/Argentina/Buenos_Aires');
            $hoy = (new \DateTime('now', $tz))->format('Y-m-d');
            $filtros['fecha_desde'] = $hoy;
            $filtros['fecha_hasta'] = $hoy;
        }

        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $porPagina = 50;
        $offset = ($pagina - 1) * $porPagina;

        $datos = $this->service->listarMovimientos($filtros, $empresaId, $porPagina, $offset);
        $categorias = $this->service->obtenerCategorias($empresaId);

        $flashSuccess = $_SESSION['flash_caja_success'] ?? null;
        $flashError = $_SESSION['flash_caja_error'] ?? null;
        unset($_SESSION['flash_caja_success'], $_SESSION['flash_caja_error']);

        $pageTitle = 'Historial de Movimientos &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'caja_movimientos';

        $this->renderView('movimientos', [
            'movimientos'  => $datos['movimientos'],
            'total'        => $datos['total'],
            'pagina'       => $pagina,
            'porPagina'    => $porPagina,
            'totalPaginas' => max(1, (int)ceil($datos['total'] / $porPagina)),
            'filtros'      => $filtros,
            'categorias'   => $categorias,
            'mediosPago'   => CajaMovimiento::MEDIOS_PAGO,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * GET /caja/cierres
     * Historial de sesiones y arqueos diarios cerrados.
     */
    public function cierres(): void
    {
        Auth::requirePermission('caja.historial.ver');
        if (!Auth::isAdmin()) {
            redirect('/caja');
        }
        $empresaId = Auth::empresaId();

        $filtros = [
            'fecha_desde'    => isset($_GET['fecha_desde']) && is_string($_GET['fecha_desde']) ? trim($_GET['fecha_desde']) : null,
            'fecha_hasta'    => isset($_GET['fecha_hasta']) && is_string($_GET['fecha_hasta']) ? trim($_GET['fecha_hasta']) : null,
            'usuario'        => isset($_GET['usuario']) && is_string($_GET['usuario']) ? trim($_GET['usuario']) : null,
            'con_diferencia' => isset($_GET['con_diferencia']) && is_string($_GET['con_diferencia']) ? trim($_GET['con_diferencia']) : null,
        ];

        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $porPagina = 30;
        $offset = ($pagina - 1) * $porPagina;

        $datos = $this->service->listarCierres($filtros, $empresaId, $porPagina, $offset);

        $flashSuccess = $_SESSION['flash_caja_success'] ?? null;
        $flashError = $_SESSION['flash_caja_error'] ?? null;
        unset($_SESSION['flash_caja_success'], $_SESSION['flash_caja_error']);

        $pageTitle = 'Historial de Cierres de Caja &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'caja_cierres';

        $this->renderView('cierres', [
            'cierres'      => $datos['cierres'],
            'total'        => $datos['total'],
            'pagina'       => $pagina,
            'porPagina'    => $porPagina,
            'totalPaginas' => max(1, (int)ceil($datos['total'] / $porPagina)),
            'filtros'      => $filtros,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ], $pageTitle, $activeNav);
    }

    /**
     * GET /caja/cierres/{id}
     * Detalle inmutable y auditoría de un cierre de sesión.
     */
    public function detalleCierre(string $id): void
    {
        Auth::requirePermission('caja.historial.ver');
        if (!Auth::isAdmin()) {
            redirect('/caja');
        }
        $empresaId = Auth::empresaId();
        $sesionId = (int)$id;

        $detalle = $this->service->obtenerDetalleCierre($sesionId, $empresaId);
        if ($detalle === null || $detalle['sesion'] === null) {
            http_response_code(404);
            $pageTitle = 'Cierre no encontrado &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
            $activeNav = 'caja_cierres';
            $content = '<div style="padding:48px 24px; text-align:center;">'
                . '<h2 style="font-size:22px; font-weight:800; color:#ef4444; margin-bottom:12px;">Cierre de Caja no encontrado</h2>'
                . '<p style="color:#64748b; font-size:14px; margin-bottom:20px;">No se encontró ninguna sesión de caja con el ID: ' . htmlspecialchars($id, ENT_QUOTES) . '</p>'
                . '<a href="' . htmlspecialchars(url('/caja/cierres'), ENT_QUOTES) . '" class="btn btn-secondary">Volver al historial de cierres</a>'
                . '</div>';
            require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
            return;
        }

        $pageTitle = 'Cierre #' . $detalle['sesion']->id . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'caja_cierres';

        $this->renderView('detalle_cierre', [
            'sesion'      => $detalle['sesion'],
            'caja'        => $detalle['caja'],
            'movimientos' => $detalle['movimientos'],
            'totales'     => $detalle['totales'],
        ], $pageTitle, $activeNav);
    }

    /**
     * GET /caja/api/estado
     * Endpoint API JSON que expone el estado de caja para consultas del TPV.
     */
    public function apiEstadoCaja(): void
    {
        Auth::requirePermission('caja.ver');
        $empresaId = Auth::empresaId();
        $cajaId = !empty($_GET['caja_id']) ? (int)$_GET['caja_id'] : 0;

        $estado = $this->service->obtenerEstadoControlDiario($cajaId, $empresaId);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'               => true,
            'esta_abierta'     => $estado['esta_abierta'],
            'sesion_id'        => $estado['sesion']?->id,
            'saldo_inicial'    => $estado['saldo_inicial'],
            'efectivo_teorico' => $estado['efectivo_teorico'],
            'usuario_apertura' => $estado['sesion']?->usuarioApertura,
            'fecha_apertura'   => $estado['sesion']?->fechaApertura,
        ], JSON_UNESCAPED_UNICODE);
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
            throw new \RuntimeException("Vista de caja no encontrada: {$viewFile}");
        }

        ob_start();
        try {
            require $viewFile;
            $content = ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        $extraCss = ['/module-assets/Caja/css/caja.css?v=1'];
        $extraJs = [
            '/module-assets/Caja/js/caja-diario.js?v=1',
            '/module-assets/Caja/js/caja-cierre.js?v=1',
        ];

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
