<?php

declare(strict_types=1);

namespace App\Modules\Etiquetas\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Etiquetas\Domain\FormatoEtiqueta;
use App\Modules\Etiquetas\Services\GeneradorGrillaService;
use App\Modules\Etiquetas\Services\LectorPresupuestoService;

/**
 * EtiquetasController
 *
 * Front controller de fabricación para generación e impresión de etiquetas en MuranoV2.
 */
class EtiquetasController
{
    private LectorPresupuestoService $lectorService;
    private GeneradorGrillaService $grillaService;
    /** @var array<string, mixed> */
    private array $company;

    public function __construct(
        ?LectorPresupuestoService $lectorService = null,
        ?GeneradorGrillaService $grillaService = null
    ) {
        $this->lectorService = $lectorService ?? new LectorPresupuestoService();
        $this->grillaService = $grillaService ?? new GeneradorGrillaService();
        $this->company = company();
    }

    /**
     * GET /etiquetas
     * Listado inicial de búsqueda o ingreso de número de presupuesto.
     */
    public function index(): void
    {
        Auth::requirePermission('presupuestos.ver');
        $presupuestoNumero = isset($_GET['presupuesto']) && is_string($_GET['presupuesto']) ? trim($_GET['presupuesto']) : '';
        if ($presupuestoNumero !== '') {
            $this->generar();
            return;
        }

        $this->renderView('index', [
            'presupuesto' => null,
            'items'       => [],
        ], 'Etiquetas de Fabricación &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * GET /etiquetas/generar
     * Pantalla principal del módulo: datos del presupuesto, selección de aberturas y configuración.
     */
    public function generar(): void
    {
        Auth::requirePermission('presupuestos.ver');
        $numeroPresupuesto = isset($_GET['presupuesto']) ? trim((string)$_GET['presupuesto']) : (isset($_GET['presupuesto_id']) ? trim((string)$_GET['presupuesto_id']) : '');

        if ($numeroPresupuesto === '') {
            redirect('/etiquetas');
        }

        $presupuesto = $this->lectorService->obtenerPresupuesto($numeroPresupuesto);
        if ($presupuesto === null) {
            $this->renderView('no_encontrado', [
                'numero' => $numeroPresupuesto,
            ], 'Presupuesto no encontrado &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
            return;
        }

        $items = $this->lectorService->obtenerItemsParaEtiquetas($presupuesto);

        $this->renderView('generar', [
            'presupuesto' => $presupuesto,
            'items'       => $items,
            'formato'     => FormatoEtiqueta::crearH34165(),
        ], "Etiquetas Presupuesto #{$presupuesto->numero} &bull; " . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * POST /etiquetas/imprimir
     * Renderiza la vista A4 limpia calibrada para impresión directa en papel Húsares H34165.
     */
    public function imprimir(): void
    {
        Auth::requirePermission('presupuestos.ver');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Csrf::validateRequest();
        }
        // Si se seleccionó explícitamente el modo rollo por formulario, delegar a imprimirRollo
        if (($_POST['modo'] ?? ($_GET['modo'] ?? '')) === 'rollo') {
            $this->imprimirRollo();
            return;
        }

        $numero = isset($_POST['presupuesto_numero']) ? trim((string)$_POST['presupuesto_numero']) : (isset($_GET['presupuesto']) ? trim((string)$_GET['presupuesto']) : '');
        $presupuesto = $this->lectorService->obtenerPresupuesto($numero);

        if ($presupuesto === null) {
            redirect('/etiquetas');
        }

        $itemsOriginales = $this->lectorService->obtenerItemsParaEtiquetas($presupuesto);
        $seleccion = $this->procesarSeleccion($itemsOriginales);
        $incluirLogo = isset($_POST['incluir_logo']) ? !empty($_POST['incluir_logo']) : true;

        $resultadoGrilla = $this->grillaService->armarGrillaA4($seleccion);

        // Renderizar vista limpia A4 sin layout contenedor de Murano
        $viewPath = dirname(__DIR__) . '/Views/print_a4.php';
        extract([
            'presupuesto'     => $presupuesto,
            'paginas'         => $resultadoGrilla['paginas'],
            'totalEtiquetas'  => $resultadoGrilla['totalEtiquetas'],
            'totalHojas'      => $resultadoGrilla['totalHojas'],
            'formato'         => $resultadoGrilla['formato'],
            'incluirLogo'     => $incluirLogo,
            'company'         => $this->company,
        ]);

        require $viewPath;
        exit;
    }

    /**
     * POST /etiquetas/imprimir-rollo
     * Renderiza la vista continua individual para impresión en impresora de etiquetas en rollo.
     */
    public function imprimirRollo(): void
    {
        Auth::requirePermission('presupuestos.ver');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Csrf::validateRequest();
        }
        $numero = isset($_POST['presupuesto_numero']) ? trim((string)$_POST['presupuesto_numero']) : (isset($_GET['presupuesto']) ? trim((string)$_GET['presupuesto']) : '');
        $presupuesto = $this->lectorService->obtenerPresupuesto($numero);

        if ($presupuesto === null) {
            redirect('/etiquetas');
        }

        $itemsOriginales = $this->lectorService->obtenerItemsParaEtiquetas($presupuesto);
        $seleccion = $this->procesarSeleccion($itemsOriginales);

        $resultadoRollo = $this->grillaService->armarListaRollo($seleccion);

        // Renderizar vista limpia para rollo continuo
        $viewPath = dirname(__DIR__) . '/Views/print_rollo.php';
        extract([
            'presupuesto'     => $presupuesto,
            'etiquetas'       => $resultadoRollo['etiquetas'],
            'totalEtiquetas'  => $resultadoRollo['totalEtiquetas'],
            'company'         => $this->company,
        ]);

        require $viewPath;
        exit;
    }

    /**
     * Procesa y normaliza los ítems seleccionados y sus cantidades desde la petición.
     *
     * @param array<int, \App\Modules\Etiquetas\Domain\ItemEtiqueta> $itemsOriginales
     * @return array<int, array{item: \App\Modules\Etiquetas\Domain\ItemEtiqueta, cantidad: int}>
     */
    private function procesarSeleccion(array $itemsOriginales): array
    {
        $seleccionadas = $_POST['seleccionadas'] ?? [];
        $cantidades = $_POST['cantidades'] ?? [];

        $seleccion = [];
        foreach ($itemsOriginales as $item) {
            $idx = (string)$item->indice;
            if (isset($seleccionadas[$idx])) {
                $qty = isset($cantidades[$idx]) ? max(1, (int)$cantidades[$idx]) : $item->cantidadEtiquetas;
                $seleccion[] = [
                    'item'     => $item,
                    'cantidad' => $qty,
                ];
            }
        }

        // Si no se marcó ninguna específica (o llamada GET directa), tomar todas
        if (empty($seleccion)) {
            foreach ($itemsOriginales as $item) {
                $seleccion[] = [
                    'item'     => $item,
                    'cantidad' => $item->cantidadEtiquetas,
                ];
            }
        }

        return $seleccion;
    }

    /**
     * Renderiza vistas dentro del layout general de MuranoV2.
     *
     * @param array<string, mixed> $viewData
     */
    private function renderView(string $viewName, array $viewData, string $title): void
    {
        $company = $this->company;
        $pageTitle = $title;
        $activeNav = 'etiquetas';
        $extraCss = ['/module-assets/Etiquetas/css/etiquetas.css?v=1'];
        $extraJs = ['/module-assets/Etiquetas/js/etiquetas.js?v=1'];

        extract($viewData);

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista '{$viewName}' no encontrada en el módulo Etiquetas.");
        }
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }
}
