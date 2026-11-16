<?php

declare(strict_types=1);

namespace App\Modules\ListaPrecios\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\ListaPrecios\Services\ListaPreciosService;
use App\Modules\ListaPrecios\Services\ImportadorListaPreciosService;

/**
 * ListaPreciosController
 *
 * Front controller de la Lista de Precios comercial de MuranoV2.
 * Gestiona el listado, búsquedas dinámicas, altas, ediciones, bajas lógicas,
 * importación de planillas con preview y exportación a CSV.
 */
class ListaPreciosController
{
    private ListaPreciosService $service;
    private ImportadorListaPreciosService $importadorService;
    /** @var array<string, mixed> */
    private array $company;

    public function __construct(
        ?ListaPreciosService $service = null,
        ?ImportadorListaPreciosService $importadorService = null
    ) {
        $this->service = $service ?? new ListaPreciosService();
        $this->importadorService = $importadorService ?? new ImportadorListaPreciosService();
        $this->company = company();
    }

    /**
     * GET /precios
     * Pantalla principal: Listado de conceptos, buscador, filtros y KPIs.
     */
    public function index(): void
    {
        Auth::requirePermission('articulos.ver');
        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $filtroProveedor = isset($_GET['proveedor']) && is_string($_GET['proveedor']) ? trim($_GET['proveedor']) : '';
        $filtroCategoria = isset($_GET['categoria']) && is_string($_GET['categoria']) ? trim($_GET['categoria']) : '';
        $filtroEstado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : 'todos';

        $filtroTipo = isset($_GET['tipo']) && is_string($_GET['tipo']) ? trim($_GET['tipo']) : '';
        if (!in_array($filtroTipo, ['', 'material', 'producto', 'servicio'], true)) {
            $filtroTipo = '';
        }

        $articulos = $this->service->listar(
            busqueda: $busqueda !== '' ? $busqueda : null,
            filtroProveedor: $filtroProveedor !== '' ? $filtroProveedor : null,
            filtroCategoria: $filtroCategoria !== '' ? $filtroCategoria : null,
            filtroEstado: $filtroEstado,
            filtroTipoItem: $filtroTipo !== '' ? $filtroTipo : null
        );

        $metricas = $this->service->obtenerMetricas();
        $proveedores = $this->service->obtenerProveedores();
        $categorias = $this->service->obtenerCategorias();

        $this->renderView('index', [
            'articulos'       => $articulos,
            'metricas'        => $metricas,
            'proveedores'     => $proveedores,
            'categorias'      => $categorias,
            'busqueda'        => $busqueda,
            'filtroProveedor' => $filtroProveedor,
            'filtroCategoria' => $filtroCategoria,
            'filtroEstado'    => $filtroEstado,
            'filtroTipo'      => $filtroTipo,
        ], 'Lista de Precios &bull; ' . ($this->company['nombre_comercial'] ?? 'Sistema de Gestión'), 'precios');
    }

    /**
     * GET /precios/{id}
     * Ficha de detalle del concepto y trazabilidad histórica de precios.
     */
    public function detalle(string $id): void
    {
        Auth::requirePermission('articulos.ver');
        $articulo = $this->service->obtenerPorId($id);
        if ($articulo === null) {
            $this->renderNotFound($id);
            return;
        }

        $historial = $this->service->obtenerHistorial($articulo->id);

        $this->renderView('detalle', [
            'articulo'  => $articulo,
            'historial' => $historial,
        ], 'Detalle: ' . $articulo->codigo . ' &bull; Lista de Precios', 'precios');
    }

    /**
     * POST /precios/guardar
     * Alta o edición de concepto con validaciones y recálculo.
     */
    public function guardar(): void
    {
        Csrf::validateRequest();

        if (!Auth::isAdmin() && !Auth::can('precios.modificar')) {
            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode([
                    'ok'      => false,
                    'mensaje' => 'Acceso denegado: no tiene permisos para modificar precios desde este módulo.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_precios_error'] = 'Acceso denegado: no tiene permisos para modificar precios desde este módulo.';
            redirect('/precios');
        }

        $input = $this->obtenerInput();
        $id = isset($input['id']) && trim((string)$input['id']) !== '' ? trim((string)$input['id']) : null;
        $usuario = Auth::username() ?? (Auth::user()['name'] ?? 'admin');

        $precioPub = isset($input['precio_publico']) && $input['precio_publico'] !== '' ? (float)$input['precio_publico'] : (float)($input['precio'] ?? 0.0);
        $precioEmp = isset($input['precio_empresa']) && $input['precio_empresa'] !== '' ? (float)$input['precio_empresa'] : $precioPub;
        $motivo = isset($input['motivo_cambio']) && trim((string)$input['motivo_cambio']) !== '' ? trim((string)$input['motivo_cambio']) : 'Actualización de tarifas';

        if ($id !== null) {
            // Si la llamada proviene de la actualización rápida de tarifas
            if (empty($input['codigo']) && empty($input['nombre']) && empty($input['descripcion'])) {
                $res = $this->service->actualizarPrecios($id, $precioPub, $precioEmp, $usuario, $motivo);
            } else {
                $nombre = trim((string)($input['nombre'] ?? ''));
                $descripcion = trim((string)($input['descripcion'] ?? ''));
                if ($nombre === '' && $descripcion !== '') {
                    $nombre = $descripcion;
                } elseif ($descripcion === '' && $nombre !== '') {
                    $descripcion = $nombre;
                }

                $datos = [
                    'precio_publico'   => $precioPub,
                    'precio_empresa'   => $precioEmp,
                    'motivo_cambio'    => $motivo,
                ];
                if (!empty($input['codigo'])) $datos['codigo'] = trim((string)$input['codigo']);
                if ($nombre !== '') {
                    $datos['nombre'] = $nombre;
                    $datos['descripcion'] = $descripcion;
                }
                if (!empty($input['unidad'])) $datos['unidad'] = trim((string)$input['unidad']);

                $res = $this->service->actualizar($id, $datos, $usuario);
            }
        } else {
            $res = ['ok' => false, 'mensaje' => 'Las altas de catálogo se realizan exclusivamente en el módulo de Artículos.'];
        }

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($res['ok'] ? 200 : 422);
            echo json_encode([
                'ok'                        => $res['ok'],
                'mensaje'                   => $res['mensaje'],
                'precio_publico'            => $precioPub,
                'precio_empresa'            => $precioEmp,
                'precio_publico_formateado' => '$ ' . number_format($precioPub, 2, ',', '.'),
                'precio_empresa_formateado' => '$ ' . number_format($precioEmp, 2, ',', '.'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($res['ok']) {
            $_SESSION['flash_precios_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_precios_error'] = $res['mensaje'];
        }

        redirect('/precios');
    }

    /**
     * POST /precios/{id}/estado
     * Alternar estado de activación (baja lógica).
     */
    public function toggleEstado(string $id): void
    {
        Csrf::validateRequest();

        if (!Auth::isAdmin()) {
            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode([
                    'ok'      => false,
                    'mensaje' => 'Acceso denegado.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_precios_error'] = 'Acceso denegado.';
            redirect('/precios');
        }

        $usuario = Auth::username() ?? 'sistema';
        $res = $this->service->toggleEstado($id, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($res['ok'] ? 200 : 422);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($res['ok']) {
            $_SESSION['flash_precios_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_precios_error'] = $res['mensaje'];
        }

        redirect('/precios');
    }

    /**
     * POST /precios/{id}/eliminar
     * Eliminación permanente de un ítem de lista de precios (Solo Administrador).
     */
    public function eliminar(?string $id = null): void
    {
        Csrf::validateRequest();
        $targetId = trim((string)($id ?? $_POST['id'] ?? $_GET['id'] ?? ''));

        if (!Auth::isAdmin()) {
            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode([
                    'ok'      => false,
                    'mensaje' => 'Acceso denegado: solo los administradores pueden eliminar ítems de la lista de precios.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_precios_error'] = 'Acceso denegado: solo administradores pueden eliminar ítems de la lista de precios.';
            redirect('/precios');
        }

        if ($targetId === '') {
            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(422);
                echo json_encode([
                    'ok'      => false,
                    'mensaje' => 'Identificador de ítem no especificado.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_precios_error'] = 'Identificador de ítem no especificado.';
            redirect('/precios');
        }

        $usuario = Auth::username() ?? 'admin';
        $res = $this->service->eliminar($targetId, $usuario);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($res['ok'] ? 200 : 422);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($res['ok']) {
            $_SESSION['flash_precios_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_precios_error'] = $res['mensaje'];
        }

        redirect('/precios');
    }

    /**
     * GET /precios/buscar
     * API JSON para Cotizador, Presupuestos y TPV de Ventas.
     * Permite seleccionar tarifa según tipo de cliente (?tipo_cliente=publico|empresa).
     */
    public function buscarApi(): void
    {
        Auth::requirePermission('articulos.ver');
        $termino = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $tipoCliente = isset($_GET['tipo_cliente']) && is_string($_GET['tipo_cliente'])
            ? trim($_GET['tipo_cliente'])
            : (isset($_GET['tarifa']) && is_string($_GET['tarifa']) ? trim($_GET['tarifa']) : null);

        $resultados = $this->service->buscar($termino, 20, $tipoCliente);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'total'      => count($resultados),
            'resultados' => $resultados,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * GET /precios/importar
     * Pantalla de importación y actualización masiva.
     */
    public function vistaImportar(): void
    {
        if (!Auth::isAdmin()) {
            $_SESSION['flash_precios_error'] = 'Acceso denegado a la importación de precios.';
            redirect('/precios');
        }

        $proveedores = $this->service->obtenerProveedores();

        $this->renderView('importar', [
            'proveedores' => $proveedores,
        ], 'Importar Lista de Precios &bull; ' . ($this->company['nombre_comercial'] ?? 'Sistema de Gestión'), 'precios');
    }

    /**
     * POST /precios/importar/preview
     * Vista previa y análisis previo de planilla subida.
     */
    public function previewImportar(): void
    {
        Csrf::validateRequest();

        if (!Auth::isAdmin()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'Acceso denegado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (empty($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(422);
            echo json_encode([
                'ok'      => false,
                'mensaje' => 'No se recibió ningún archivo o ocurrió un error al subirlo.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $tmpPath = $_FILES['archivo']['tmp_name'];
        $opciones = [
            'proveedor'  => isset($_POST['proveedor']) && trim((string)$_POST['proveedor']) !== '' ? trim((string)$_POST['proveedor']) : null,
            'incluyeIva' => !empty($_POST['incluye_iva']),
        ];

        $resultado = $this->importadorService->previsualizar($tmpPath, $opciones);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'        => true,
            'resultado' => $resultado,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * POST /precios/importar/confirmar
     * Confirmación definitiva y aplicación de la lista.
     */
    public function confirmarImportar(): void
    {
        Csrf::validateRequest();

        if (!Auth::isAdmin()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'Acceso denegado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $input = $this->obtenerInput();
        $payloadKey = trim((string)($input['payloadKey'] ?? ''));
        $usuario = Auth::username() ?? 'sistema';

        if ($payloadKey === '') {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(422);
            echo json_encode([
                'ok'      => false,
                'mensaje' => 'Clave de previsualización requerida.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $res = $this->importadorService->aplicarImportacion($payloadKey, $usuario);

        header('Content-Type: application/json; charset=utf-8');
        http_response_code($res['ok'] ? 200 : 422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * GET /precios/exportar
     * Descarga de CSV filtrado.
     */
    public function exportarCsv(): void
    {
        Auth::requirePermission('articulos.ver');
        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : null;
        $proveedor = isset($_GET['proveedor']) && is_string($_GET['proveedor']) ? trim($_GET['proveedor']) : null;
        $categoria = isset($_GET['categoria']) && is_string($_GET['categoria']) ? trim($_GET['categoria']) : null;
        $estado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : 'todos';
        $tipo = isset($_GET['tipo']) && is_string($_GET['tipo']) ? trim($_GET['tipo']) : null;

        $csv = $this->service->generarCsvExportacion($busqueda, $proveedor, $categoria, $estado, $tipo);

        $filename = 'lista_precios_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $csv;
        exit;
    }

    private function renderNotFound(string $id): void
    {
        http_response_code(404);
        $pageTitle = 'Concepto no encontrado &bull; ' . ($this->company['nombre_comercial'] ?? 'Sistema de Gestión');
        $activeNav = 'precios';

        $content = '<div style="padding:48px 24px; text-align:center;">'
            . '<h2 style="font-size:22px; font-weight:800; color:#ef4444; margin-bottom:12px;">Concepto no encontrado</h2>'
            . '<p style="color:#64748b; font-size:14px; margin-bottom:20px;">No se encontró ningún registro en la Lista de Precios con identificador: <code>' . htmlspecialchars($id, ENT_QUOTES) . '</code></p>'
            . '<a href="' . htmlspecialchars(url('/precios'), ENT_QUOTES) . '" class="btn btn-secondary">Volver a la Lista de Precios</a>'
            . '</div>';

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
        exit;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderView(string $view, array $data, string $pageTitle, string $activeNav): void
    {
        extract($data);
        $company = $this->company;
        $extraCss = [
            '/module-assets/ListaPrecios/css/lista-precios.css?v=3',
            '/module-assets/ListaPrecios/css/articulos.css?v=3',
        ];
        $extraJs = [
            '/module-assets/ListaPrecios/js/lista-precios.js?v=2',
            '/module-assets/ListaPrecios/js/articulos.js?v=2',
        ];

        ob_start();
        $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            echo "Vista {$view} no encontrada.";
        }
        $content = (string)ob_get_clean();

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
            $data = json_decode($raw ?: '', true);
            return is_array($data) ? $data : [];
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
