<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Cotizador\Services\CotizadorTarifasService;
use App\Modules\Cotizador\Services\CotizadorCoeficientesService;

/**
 * CotizadorPreciosController
 *
 * Administrador independiente de tarifas, líneas de aluminio y modelos del Cotizador.
 * Requiere estrictamente el permiso RBAC `cotizador.precios`.
 */
class CotizadorPreciosController
{
    private CotizadorTarifasService $service;
    private CotizadorCoeficientesService $coefService;

    public function __construct(?CotizadorTarifasService $service = null, ?CotizadorCoeficientesService $coefService = null)
    {
        $this->service = $service ?? new CotizadorTarifasService();
        $this->coefService = $coefService ?? new CotizadorCoeficientesService();
    }

    /**
     * GET /cotizador/precios
     * Pantalla de administración de tarifas en 6 pestañas.
     * Exclusivo para usuarios con rol Admin.
     */
    public function index(): void
    {
        $this->verificarAccesoAdmin();

        $empresaId = Auth::empresaId();
        $tarifasAgrupadas = $this->service->getTarifasAgrupadas($empresaId);
        $configAluminio   = $this->service->getConfigAluminio($empresaId);
        $catalogoTipologias = $this->coefService->getCatalogoTipologias();
        $matrizCoeficientes = $this->coefService->getMatrizCoeficientes($empresaId);
        $lineasAluminio     = $this->coefService->getLineasAluminio($empresaId);

        $flashSuccess = $_SESSION['flash_cotizador_success'] ?? null;
        $flashError   = $_SESSION['flash_cotizador_error'] ?? null;
        $flashErrorsList = $_SESSION['flash_cotizador_errors_list'] ?? [];
        unset($_SESSION['flash_cotizador_success'], $_SESSION['flash_cotizador_error'], $_SESSION['flash_cotizador_errors_list']);

        $activeTipologia = $_SESSION['cotizador_active_tipologia'] ?? 'corrediza';
        if (!isset($catalogoTipologias[$activeTipologia])) {
            $activeTipologia = 'corrediza';
        }
        unset($_SESSION['cotizador_active_tipologia']);

        $pageTitle = 'Configuración de Precios &bull; Cotizador &bull; ' . company('nombre_comercial', 'Murano');
        $activeNav = 'cotizador';
        $extraCss = ['/module-assets/Cotizador/css/cotizador.css?v=20261111_contraste'];
        $extraJs  = ['/module-assets/Cotizador/js/cotizador.js?v=20261113_tipologias_v3'];

        $viewData = [
            'tarifas'            => $tarifasAgrupadas,
            'configAluminio'     => $configAluminio,
            'catalogoTipologias' => $catalogoTipologias,
            'matrizCoeficientes' => $matrizCoeficientes,
            'lineasAluminio'     => $lineasAluminio,
            'activeTipologia'    => $activeTipologia,
            'flashSuccess'       => $flashSuccess,
            'flashError'         => $flashError,
            'flashErrorsList'    => $flashErrorsList,
        ];

        extract($viewData);
        ob_start();
        require dirname(__DIR__) . '/Views/precios.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * POST /cotizador/precios/guardar
     * Persistencia de tarifas editadas desde cualquiera de las pestañas.
     */
    public function guardar(): void
    {
        $this->verificarAccesoAdmin();
        Csrf::validateRequest();

        $empresaId = Auth::empresaId();
        $resultado = $this->service->guardarTarifas($_POST, $empresaId);

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
            $_SESSION['flash_cotizador_errors_list'] = $resultado['errors'] ?? [];
        }

        // Mantener la pestaña activa tras guardar
        if (!empty($_POST['active_tab'])) {
            $_SESSION['cotizador_active_tab'] = trim((string)$_POST['active_tab']);
        }

        header('Location: ' . url('/cotizador/precios'));
        exit;
    }

    /**
     * POST /cotizador/precios/guardar-coeficientes-tipologia
     * Persistencia atómica de coeficientes Base y Altura para una tipología y sus líneas.
     */
    public function guardarCoeficientesTipologia(): void
    {
        $this->verificarAccesoAdmin();
        Csrf::validateRequest();

        $empresaId = Auth::empresaId();
        $isAjax = $this->isAjax();

        $tipologiaCodigo = strtolower(trim((string)($_POST['tipologia_codigo'] ?? '')));
        $lineasData = $_POST['lineas'] ?? [];

        if (!is_array($lineasData)) {
            $lineasData = [];
        }

        $resultado = $this->coefService->guardarCoeficientesTipologia($tipologiaCodigo, $lineasData, $empresaId);

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            $resultado['matriz'] = $this->coefService->getMatrizCoeficientes($empresaId);
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
            $_SESSION['flash_cotizador_errors_list'] = $resultado['errors'] ?? [];
        }

        $_SESSION['cotizador_active_tab'] = 'tab-aluminio';
        $_SESSION['cotizador_active_tipologia'] = $tipologiaCodigo;

        header('Location: ' . url('/cotizador/precios'));
        exit;
    }

    /**
     * POST /cotizador/precios/nueva
     * Agrega un nuevo producto o tarifa al catálogo del Cotizador.
     */
    public function crear(): void
    {
        $this->verificarAccesoAdmin();
        Csrf::validateRequest();

        $empresaId = Auth::empresaId();
        $resultado = $this->service->crearTarifa($_POST, $empresaId);

        if (!empty($_POST['active_tab'])) {
            $_SESSION['cotizador_active_tab'] = trim((string)$_POST['active_tab']);
        }

        if ($this->isAjax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
        }

        header('Location: ' . url('/cotizador/precios'));
        exit;
    }

    /**
     * POST /cotizador/precios/{id}/editar
     * Edición puntual de datos de una tarifa (nombre, precio, descripción, parámetros).
     */
    public function editar(array $params = []): void
    {
        $this->verificarAccesoAdmin();
        Csrf::validateRequest();

        $id = (int)($params['id'] ?? $_POST['id'] ?? 0);
        $empresaId = Auth::empresaId();
        $resultado = $this->service->actualizarTarifaIndividual($id, $_POST, $empresaId);

        if (!empty($_POST['active_tab'])) {
            $_SESSION['cotizador_active_tab'] = trim((string)$_POST['active_tab']);
        }

        if ($this->isAjax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
        }

        header('Location: ' . url('/cotizador/precios'));
        exit;
    }

    /**
     * POST /cotizador/precios/{id}/eliminar
     * Elimina una tarifa si no tiene cotizaciones, o la desactiva si tiene cotizaciones previas.
     */
    public function eliminar(array $params = []): void
    {
        $this->verificarAccesoAdmin();
        Csrf::validateRequest();

        $id = (int)($params['id'] ?? $_POST['id'] ?? 0);
        $empresaId = Auth::empresaId();
        $resultado = $this->service->eliminarOToggleTarifa($id, $empresaId);

        if (!empty($_POST['active_tab'])) {
            $_SESSION['cotizador_active_tab'] = trim((string)$_POST['active_tab']);
        }

        if ($this->isAjax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
        }

        header('Location: ' . url('/cotizador/precios'));
        exit;
    }

    /**
     * POST /cotizador/precios/{id}/toggle-activo
     * Alterna rápidamente el estado activo / inactivo de una tarifa.
     */
    public function toggleActivo(array $params = []): void
    {
        $this->verificarAccesoAdmin();
        Csrf::validateRequest();

        $id = (int)($params['id'] ?? $_POST['id'] ?? 0);
        $empresaId = Auth::empresaId();
        $resultado = $this->service->toggleActivo($id, $empresaId);

        if (!empty($_POST['active_tab'])) {
            $_SESSION['cotizador_active_tab'] = trim((string)$_POST['active_tab']);
        }

        if ($this->isAjax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($resultado['success']) {
            $_SESSION['flash_cotizador_success'] = $resultado['message'];
        } else {
            $_SESSION['flash_cotizador_error'] = $resultado['message'];
        }

        header('Location: ' . url('/cotizador/precios'));
        exit;
    }

    /**
     * Valida estrictamente que el usuario autenticado disponga del rol Admin y permiso cotizador.precios.
     * Deniega inmediatamente con HTTP 403 Forbidden a cualquier rol no administrativo.
     */
    private function verificarAccesoAdmin(): void
    {
        Auth::requireLogin();

        if (!Auth::isAdmin()) {
            http_response_code(403);
            if ($this->isAjax()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => 'Acceso denegado. La administración de tarifas es exclusiva para Administradores.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            Auth::requireRole('admin');
            exit;
        }

        Auth::requirePermission('cotizador.precios');
    }

    private function isAjax(): bool
    {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
    }
}
