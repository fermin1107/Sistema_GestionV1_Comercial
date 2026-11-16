<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Cotizador\Services\CotizadorCalculoService;
use App\Modules\Cotizador\Services\CotizacionesService;
use App\Modules\Cotizador\Services\CotizadorConversionService;
use App\Modules\Cotizador\Services\CotizadorPdfService;
use App\Modules\Clientes\Services\ClienteQueryService;
use Throwable;

/**
 * CotizadorController
 *
 * Front controller de mostrador para el nuevo Módulo Cotizador de MuranoV2.
 * Administra la creación de cotizaciones reactivas, historial, visualización y
 * llamadas a la API de cálculo del backend.
 */
class CotizadorController
{
    private CotizadorCalculoService $calculoService;
    private CotizacionesService $cotizacionesService;
    private ClienteQueryService $clienteQuery;
    private ?CotizadorPdfService $pdfService;
    private CotizadorConversionService $conversionService;

    public function __construct(
        ?CotizadorCalculoService $calculoService = null,
        ?CotizacionesService $cotizacionesService = null,
        ?ClienteQueryService $clienteQuery = null,
        ?CotizadorPdfService $pdfService = null,
        ?CotizadorConversionService $conversionService = null
    ) {
        $this->calculoService = $calculoService ?? new CotizadorCalculoService();
        $this->cotizacionesService = $cotizacionesService ?? new CotizacionesService(null, $this->calculoService);
        $this->clienteQuery = $clienteQuery ?? new ClienteQueryService();
        $this->pdfService = $pdfService;
        $this->conversionService = $conversionService ?? new CotizadorConversionService();
    }

    /**
     * GET /cotizador
     * Pantalla interactiva de mostrador: Selección, Configuración y Resumen.
     */
    public function index(): void
    {
        Auth::requirePermission('cotizador.ver');

        $empresaId = Auth::empresaId();
        $esAdmin = Auth::isAdmin();
        $mapaTarifas = $this->calculoService->getMapaTarifas($empresaId);

        // Seguridad: Para usuarios que no son Admin, no enviar coeficientes, precio base ni desgloses internos
        if (!$esAdmin) {
            unset($mapaTarifas['config_aluminio']);

            foreach ($mapaTarifas as $cat => $items) {
                if (!is_array($items)) {
                    continue;
                }
                foreach ($items as $k => $v) {
                    unset(
                        $mapaTarifas[$cat][$k]['coeficiente_base'],
                        $mapaTarifas[$cat][$k]['coeficiente_altura'],
                        $mapaTarifas[$cat][$k]['coeficiente_b'],
                        $mapaTarifas[$cat][$k]['coeficiente_a'],
                        $mapaTarifas[$cat][$k]['parametros_json']
                    );
                    if ($cat !== 'servicio') {
                        unset($mapaTarifas[$cat][$k]['precio_unitario']);
                    }
                }
            }
        }

        $flashSuccess = $_SESSION['flash_cotizador_success'] ?? null;
        $flashError   = $_SESSION['flash_cotizador_error'] ?? null;
        unset($_SESSION['flash_cotizador_success'], $_SESSION['flash_cotizador_error']);

        $cotizacionEditando = null;
        if (!empty($_SESSION['cotizador_edicion'])) {
            $cotizacionEditando = $_SESSION['cotizador_edicion'];
            unset($_SESSION['cotizador_edicion']);
        }

        $pageTitle = 'Cotizador de Mostrador &bull; ' . company('nombre_comercial', 'Murano');
        $activeNav = 'cotizador';
        $extraCss = ['/module-assets/Cotizador/css/cotizador.css?v=20261113_desglose_espejo'];
        $extraJs  = [
            '/module-assets/Cotizador/js/cotizador-calc.js?v=20261113_desglose_espejo',
            '/module-assets/Cotizador/js/cotizador-ui.js?v=20261113_desglose_espejo',
        ];

        $viewData = [
            'mapaTarifas'        => $mapaTarifas,
            'cotizacionEditando' => $cotizacionEditando,
            'flashSuccess'       => $flashSuccess,
            'flashError'         => $flashError,
            'puedeCrear'         => Auth::can('cotizador.crear'),
            'puedeEditar'        => Auth::can('cotizador.editar'),
            'puedePrecios'       => $esAdmin,
            'esAdmin'            => $esAdmin,
        ];

        extract($viewData);
        ob_start();
        require dirname(__DIR__) . '/Views/index.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * GET /cotizador/{id}/editar
     * Carga una cotización existente en el mostrador para modificar.
     */
    public function editar(string|int $id): void
    {
        Auth::requirePermission('cotizador.editar');

        $empresaId = Auth::empresaId();
        $cotizacion = $this->cotizacionesService->obtenerPorId((int)$id, $empresaId);

        if (!$cotizacion) {
            $_SESSION['flash_cotizador_error'] = "La cotización #{$id} no fue encontrada.";
            header('Location: ' . url('/cotizador/historial'));
            exit;
        }

        if ($cotizacion['estado'] === 'convertida') {
            $_SESSION['flash_cotizador_error'] = "La cotización {$cotizacion['numero']} ya fue convertida a Presupuesto y no puede modificarse.";
            header('Location: ' . url('/cotizador/' . $id));
            exit;
        }

        $_SESSION['cotizador_edicion'] = $cotizacion;
        header('Location: ' . url('/cotizador'));
        exit;
    }

    /**
     * GET /cotizador/{id}
     * Detalle imprimible / visual de cotización guardada.
     */
    public function detalle(string|int $id): void
    {
        Auth::requirePermission('cotizador.ver');

        $empresaId = Auth::empresaId();
        $cotizacion = $this->cotizacionesService->obtenerPorId((int)$id, $empresaId);

        if (!$cotizacion) {
            $_SESSION['flash_cotizador_error'] = "La cotización solicitada no existe.";
            header('Location: ' . url('/cotizador/historial'));
            exit;
        }

        $flashSuccess = $_SESSION['flash_cotizador_success'] ?? null;
        $flashError   = $_SESSION['flash_cotizador_error'] ?? null;
        unset($_SESSION['flash_cotizador_success'], $_SESSION['flash_cotizador_error']);

        $pageTitle = "Cotización {$cotizacion['numero']} &bull; " . company('nombre_comercial', 'Murano');
        $activeNav = 'cotizador';
        $extraCss = ['/module-assets/Cotizador/css/cotizador.css?v=2'];

        $viewData = [
            'cotizacion'     => $cotizacion,
            'flashSuccess'   => $flashSuccess,
            'flashError'     => $flashError,
            'puedeEditar'    => Auth::can('cotizador.editar') && $cotizacion['estado'] !== 'convertida',
            'puedeConvertir' => Auth::can('cotizador.convertir')
                && !in_array((string)$cotizacion['estado'], ['convertida', 'anulada'], true)
                && empty($cotizacion['presupuesto_id'])
                && empty($cotizacion['venta_id']),
            'puedePrecios'   => Auth::isAdmin(),
            'esAdmin'        => Auth::isAdmin(),
        ];

        extract($viewData);
        ob_start();
        require dirname(__DIR__) . '/Views/detalle.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * GET /cotizador/{id}/imprimir
     * Vista comercial formal desacoplada del layout administrativo para impresión o revisión.
     */
    public function imprimir(string|int $id): void
    {
        Auth::requirePermission('cotizador.ver');

        $empresaId = Auth::empresaId();
        $cotizacion = $this->cotizacionesService->obtenerPorId((int)$id, $empresaId);

        if (!$cotizacion) {
            $_SESSION['flash_cotizador_error'] = "La cotización solicitada no existe.";
            header('Location: ' . url('/cotizador/historial'));
            exit;
        }

        $isPdfMode = false;
        require dirname(__DIR__) . '/Views/documento.php';
        exit;
    }

    /**
     * GET /cotizador/{id}/pdf
     * Generación y descarga directa del archivo PDF comercial vía Chrome headless.
     */
    public function pdf(string|int $id): void
    {
        Auth::requirePermission('cotizador.ver');

        $empresaId = Auth::empresaId();
        $cotizacion = $this->cotizacionesService->obtenerPorId((int)$id, $empresaId);

        if (!$cotizacion) {
            $_SESSION['flash_cotizador_error'] = "La cotización solicitada no existe.";
            header('Location: ' . url('/cotizador/historial'));
            exit;
        }

        $this->generarYDescargarPdf($cotizacion, false);
    }

    /**
     * GET /cotizador/publico/{token}
     * Vista pública comercial para clientes sin autenticación requerida.
     */
    public function publico(string $token): void
    {
        $cotizacion = $this->cotizacionesService->obtenerPorToken($token);

        if (!$cotizacion) {
            http_response_code(404);
            echo "<!DOCTYPE html><html lang='es'><head><meta charset='utf-8'><title>Cotización no encontrada</title><style>body{font-family:sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;} .card{background:#1e293b;padding:30px;border-radius:10px;text-align:center;max-width:400px;}</style></head><body><div class='card'><h2>Cotización no encontrada</h2><p style='color:#94a3b8;'>El enlace ingresado no es válido o ha expirado. Por favor consulte a su asesor comercial.</p></div></body></html>";
            exit;
        }

        $isPdfMode = false;
        $isPublicView = true;
        require dirname(__DIR__) . '/Views/documento.php';
        exit;
    }

    /**
     * GET /cotizador/publico/{token}/pdf
     * Descarga pública directa de PDF para clientes sin autenticación requerida.
     */
    public function publicoPdf(string $token): void
    {
        $cotizacion = $this->cotizacionesService->obtenerPorToken($token);

        if (!$cotizacion) {
            http_response_code(404);
            echo "Cotización no encontrada.";
            exit;
        }

        $this->generarYDescargarPdf($cotizacion, true);
    }

    /**
     * POST /cotizador/{id}/marcar-enviada
     * Marca una cotización como enviada tras compartirla por WhatsApp.
     */
    public function marcarEnviada(string|int $id): void
    {
        Auth::requirePermission('cotizador.editar');
        Csrf::validateRequest();
        header('Content-Type: application/json; charset=utf-8');

        $empresaId = Auth::empresaId();
        $ok = $this->cotizacionesService->marcarEnviada((int)$id, $empresaId);

        echo json_encode(['success' => $ok], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * POST /cotizador/{id}/convertir-presupuesto
     * Convierte formalmente la cotización en un Presupuesto conservando precios y snapshots.
     */
    public function convertirPresupuesto(string|int $id): void
    {
        Auth::requirePermission('cotizador.convertir');
        Csrf::validateRequest();

        $cotizacionId = (int)$id;
        $empresaId = Auth::empresaId();
        $user = Auth::user();
        $usuarioId = isset($user['id']) ? (int)$user['id'] : null;
        $usuarioNombre = (string)($user['nombre'] ?? ($user['usuario'] ?? ($user['username'] ?? 'Sistema')));

        $resultado = $this->conversionService->convertirAPresupuesto(
            $cotizacionId,
            $empresaId,
            $usuarioId,
            $usuarioNombre
        );

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')
            || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        $presupuestoUrl = !empty($resultado['presupuesto_numero'])
            ? url('/presupuestos/' . rawurlencode((string)$resultado['presupuesto_numero']))
            : null;
        $detalleUrl = url('/cotizador/' . $cotizacionId);

        if ($isAjax) {
            if (!$resultado['success']) {
                http_response_code(!empty($resultado['already_converted']) ? 409 : 422);
            }
            header('Content-Type: application/json; charset=utf-8');
            $resultado['presupuesto_url'] = $presupuestoUrl;
            $resultado['redirect'] = $detalleUrl;
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
        }

        header('Location: ' . $detalleUrl);
        exit;
    }

    /**
     * Motor canónico de generación y streaming de PDF comercial vía mPDF.
     * Opera de forma unificada tanto en WAMP local como en el hosting DonWeb.
     *
     * @param array<string, mixed> $cotizacion
     * @param bool $isPublicView
     */
    private function generarYDescargarPdf(array $cotizacion, bool $isPublicView = false): void
    {
        $id = $cotizacion['id'] ?? 'doc';

        try {
            if ($this->pdfService === null) {
                $this->pdfService = new CotizadorPdfService();
            }

            $pdfBinary = $this->pdfService->generarPdf($cotizacion, $isPublicView);

            $empresaSlug = (string)company('alias', (string)company('nombre_comercial', 'Murano'));
            $empresaNombreLimpio = preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $empresaSlug)[0] ?: 'Murano');
            $filename = 'Cotizacion_' . $empresaNombreLimpio . '_' . ($cotizacion['numero'] ?? "COT-{$id}") . '.pdf';

            // Parámetro download=1 para forzar descarga directa como archivo adjunto
            $disposition = (!empty($_GET['download']) || !empty($_GET['descargar'])) ? 'attachment' : 'inline';

            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdfBinary));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $pdfBinary;
            exit;
        } catch (\Throwable $e) {
            error_log(sprintf("[%s] Error generando PDF de Cotización #%s: %s", date('Y-m-d H:i:s'), $id, $e->getMessage()));

            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Error al generar PDF</title>';
            echo '<style>body{font-family:sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;} .card{background:#1e293b;padding:30px;border-radius:10px;text-align:center;max-width:480px;border:1px solid #ef4444;} h2{color:#ef4444;margin-top:0;} p{color:#cbd5e1;font-size:14px;line-height:1.5;} a{display:inline-block;margin-top:16px;background:#3b82f6;color:#fff;padding:8px 16px;border-radius:6px;text-decoration:none;font-weight:600;}</style></head>';
            echo '<body><div class="card"><h2>Error al generar el archivo PDF</h2><p>Ocurrió un problema técnico al compilar el documento comercial.</p>';
            echo '<p style="font-size:12px;color:#94a3b8;font-family:monospace;">' . htmlspecialchars($e->getMessage(), ENT_QUOTES) . '</p>';
            if (!$isPublicView) {
                echo '<a href="' . url('/cotizador/' . $id) . '">&larr; Volver a la Cotización</a>';
            }
            echo '</div></body></html>';
            exit;
        }
    }

    /**
     * GET /cotizador/historial
     * Listado e historial de cotizaciones de mostrador con filtros.
     */
    public function historial(): void
    {
        Auth::requirePermission('cotizador.ver');

        $empresaId = Auth::empresaId();
        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : null;
        $estado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : null;

        $cotizaciones = $this->cotizacionesService->listarHistorial($empresaId, $q, $estado);

        $flashSuccess = $_SESSION['flash_cotizador_success'] ?? null;
        $flashError   = $_SESSION['flash_cotizador_error'] ?? null;
        unset($_SESSION['flash_cotizador_success'], $_SESSION['flash_cotizador_error']);

        $pageTitle = 'Historial de Cotizaciones &bull; ' . company('nombre_comercial', 'Murano');
        $activeNav = 'cotizador';
        $extraCss = ['/module-assets/Cotizador/css/cotizador.css?v=2'];

        $viewData = [
            'cotizaciones' => $cotizaciones,
            'busqueda'     => $q ?? '',
            'estadoFiltro' => $estado ?? 'todos',
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
            'puedeCrear'   => Auth::can('cotizador.crear'),
            'puedeEditar'  => Auth::can('cotizador.editar'),
            'puedePrecios' => Auth::isAdmin(),
            'esAdmin'      => Auth::isAdmin(),
        ];

        extract($viewData);
        ob_start();
        require dirname(__DIR__) . '/Views/historial.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * POST /cotizador/api/calcular
     * API para validación y recálculo determinista de ítem en backend.
     */
    public function apiCalcularItem(): void
    {
        Auth::requirePermission('cotizador.ver');
        Csrf::validateRequest();
        header('Content-Type: application/json; charset=utf-8');

        $inputRaw = file_get_contents('php://input');
        $data = json_decode($inputRaw, true);

        if (!is_array($data)) {
            $data = $_POST;
        }

        try {
            $empresaId = Auth::empresaId();
            $tarifas = $this->calculoService->getMapaTarifas($empresaId);
            $calculo = $this->calculoService->calcularItem($data, $tarifas);

            if (!Auth::isAdmin()) {
                // Seguridad: Para no-administradores, omitir coeficientes, costos y desgloses internos
                $calculo['desglose'] = [
                    'ancho_m'       => $calculo['ancho_m'] ?? null,
                    'alto_m'        => $calculo['alto_m'] ?? null,
                    'superficie_m2' => $calculo['desglose']['superficie_m2'] ?? ($calculo['desglose']['superficie_vidrio'] ?? ($calculo['desglose']['superficie'] ?? null)),
                    'perimetro_m'   => $calculo['desglose']['perimetro_m'] ?? ($calculo['desglose']['perimetro_ml'] ?? null),
                ];
            }

            echo json_encode(['success' => true, 'calculo' => $calculo], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    /**
     * GET /cotizador/api/clientes
     * Búsqueda modular y desacoplada de clientes.
     */
    public function apiBuscarClientes(): void
    {
        Auth::requirePermission('cotizador.ver');
        header('Content-Type: application/json; charset=utf-8');

        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $clientes = $this->clienteQuery->buscar($q);

        echo json_encode(['success' => true, 'clientes' => $clientes], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * POST /cotizador/guardar
     * Guarda o actualiza cotización (borrador o final).
     */
    public function guardar(): void
    {
        // Si viene por JSON (fetch/AJAX)
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json'));

        $inputRaw = file_get_contents('php://input');
        $payload = json_decode($inputRaw, true);

        if (!is_array($payload)) {
            $payload = $_POST;
        }

        // Validación de permisos según alta o edición
        $esEdicion = !empty($payload['id']) && (int)$payload['id'] > 0;
        if ($esEdicion) {
            Auth::requirePermission('cotizador.editar');
        } else {
            Auth::requirePermission('cotizador.crear');
        }

        // Validación CSRF
        Csrf::validateRequest();

        $empresaId = Auth::empresaId();
        $user = Auth::user();
        $usuarioId = $user['id'] ?? null;
        $usuarioNombre = $user['nombre'] ?? ($user['username'] ?? 'Mostrador');

        $resultado = $this->cotizacionesService->guardarCotizacion($payload, $empresaId, $usuarioId ? (int)$usuarioId : null, (string)$usuarioNombre);

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            if ($resultado['success']) {
                $_SESSION['flash_cotizador_success'] = $resultado['message'];
                $resultado['redirect'] = url('/cotizador/' . $resultado['cotizacion_id']);
            }
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
            header('Location: ' . url('/cotizador/' . $resultado['cotizacion_id']));
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
            header('Location: ' . url('/cotizador'));
        }
        exit;
    }
}
