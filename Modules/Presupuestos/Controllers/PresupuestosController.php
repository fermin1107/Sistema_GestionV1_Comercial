<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Controllers;

use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\CondicionesComerciales;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;
use App\Modules\Facturacion\Services\FacturacionQueryService;
use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Clientes\Services\ClienteQueryService;
use App\Modules\Clientes\Services\ClienteService;

/**
 * PresupuestosController
 *
 * Controlador del listado general de presupuestos, filtros de estado, búsqueda,
 * alta manual integrada con Clientes y endpoints API desacoplados.
 */
class PresupuestosController
{
    private PresupuestoRepositoryInterface $repo;
    private FacturacionQueryService $facturacionQuery;
    private ClienteQueryService $clienteQuery;
    private ClienteService $clienteService;
    /** @var array<string, mixed> */
    private array $company;
    private string $storageDir;

    public function __construct(
        ?PresupuestoRepositoryInterface $repo = null,
        ?FacturacionQueryService $facturacionQuery = null,
        ?ClienteQueryService $clienteQuery = null,
        ?ClienteService $clienteService = null
    ) {
        $this->repo = $repo ?? new MySqlPresupuestoRepository();
        $this->facturacionQuery = $facturacionQuery ?? new FacturacionQueryService();
        $this->clienteQuery = $clienteQuery ?? new ClienteQueryService();
        $this->clienteService = $clienteService ?? new ClienteService();
        $config = require dirname(__DIR__, 3) . '/config/app.php';
        $this->company = $config['company'] ?? [];
        $this->storageDir = storage_path('procesados');
    }

    public function getRepository(): PresupuestoRepositoryInterface
    {
        return $this->repo;
    }

    public function index(): void
    {
        Auth::requirePermission('presupuestos.ver');

        /** @var array<int, Presupuesto> $todosPresupuestos */
        $todosPresupuestos = $this->repo->getAll();

        // Fallback preventivo de seguridad al presupuesto conocido si glob no detectó registros
        if (empty($todosPresupuestos)) {
            $pDefault = $this->repo->getById('95288');
            if ($pDefault !== null) {
                $todosPresupuestos[] = $pDefault;
            }
        }

        // Ordenar presupuestos en forma decreciente (el registro más reciente primero)
        // Prioridad 1: Fecha real de creación / importación uniforme si existiese en el modelo.
        // Prioridad 2: Número de presupuesto convertido a valor numérico en orden descendente (no string).
        usort($todosPresupuestos, function (Presupuesto $a, Presupuesto $b): int {
            $numA = is_numeric($a->numero) ? (int)$a->numero : (int)preg_replace('/[^0-9]/', '', (string)$a->numero);
            $numB = is_numeric($b->numero) ? (int)$b->numero : (int)preg_replace('/[^0-9]/', '', (string)$b->numero);

            if ($numA !== $numB) {
                return $numB <=> $numA;
            }

            return strcmp((string)$b->numero, (string)$a->numero);
        });

        // Parámetros de filtrado y búsqueda
        $filtroActual = isset($_GET['filtro']) && is_string($_GET['filtro']) ? strtolower(trim($_GET['filtro'])) : 'todos';
        $allowedFiltros = ['todos', 'borradores', 'confirmados', 'anulados'];
        if (!in_array($filtroActual, $allowedFiltros, true)) {
            $filtroActual = 'todos';
        }

        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

        // Conteo de registros por filtro y estadísticas acumuladas según datos reales existentes
        $counts = [
            'todos' => count($todosPresupuestos),
            'borradores' => 0,
            'confirmados' => 0,
            'anulados' => 0,
        ];

        $statsPresupuestos = [
            'borradores' => ['cantidad' => 0, 'monto' => 0.0],
            'aprobados'  => ['cantidad' => 0, 'monto' => 0.0],
            'total'      => ['cantidad' => 0, 'monto' => 0.0],
        ];

        foreach ($todosPresupuestos as $p) {
            $monto = (float)$p->getTotalPresupuesto();
            if ($p->isAnulado()) {
                $counts['anulados']++;
            } elseif ($p->isConfirmado()) {
                $counts['confirmados']++;
                $statsPresupuestos['aprobados']['cantidad']++;
                $statsPresupuestos['aprobados']['monto'] += $monto;
                $statsPresupuestos['total']['cantidad']++;
                $statsPresupuestos['total']['monto'] += $monto;
            } elseif ($p->isBorrador()) {
                $counts['borradores']++;
                $statsPresupuestos['borradores']['cantidad']++;
                $statsPresupuestos['borradores']['monto'] += $monto;
                $statsPresupuestos['total']['cantidad']++;
                $statsPresupuestos['total']['monto'] += $monto;
            }
        }

        // Aplicar filtrado y búsqueda preservando el orden descendente
        $presupuestos = array_values(array_filter($todosPresupuestos, function (Presupuesto $p) use ($filtroActual, $search): bool {
            if ($filtroActual === 'borradores' && !$p->isBorrador()) {
                return false;
            }
            if ($filtroActual === 'confirmados' && (!$p->isConfirmado() || $p->isAnulado())) {
                return false;
            }
            if ($filtroActual === 'anulados' && !$p->isAnulado()) {
                return false;
            }

            if ($search !== '') {
                $term = mb_strtolower($search);
                $num = mb_strtolower($p->numero);
                $cli = mb_strtolower($p->cliente['nombre'] ?? '');
                $obr = mb_strtolower($p->obra['nombre'] ?? '');
                $dir = mb_strtolower($p->obra['direccion_completa'] ?? '');

                if (!str_contains($num, $term) && !str_contains($cli, $term) && !str_contains($obr, $term) && !str_contains($dir, $term)) {
                    return false;
                }
            }

            return true;
        }));

        $totalRegistros = count($todosPresupuestos);

        // Variables del layout maestro
        $company = $this->company;
        $pageTitle = 'Presupuestos &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'presupuestos';
        $extraCss = ['/module-assets/Presupuestos/css/presupuestos.css?v=2'];

        // Servicio de consulta modular de Facturación (solo lectura)
        $facturacionQuery = $this->facturacionQuery;

        // Renderizar vista dentro del layout maestro de Core
        ob_start();
        require dirname(__DIR__) . '/Views/index.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * GET /presupuestos/nuevo
     */
    public function nuevo(): void
    {
        Auth::requirePermission('presupuestos.crear');

        $clientes = $this->clienteQuery->buscar('');
        $company = $this->company;
        $pageTitle = 'Nuevo Presupuesto &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'presupuestos';

        ob_start();
        require dirname(__DIR__) . '/Views/nuevo.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * POST /presupuestos/nuevo
     */
    public function crearManual(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('presupuestos.crear');
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true) ?? $_POST;
        $isJson = (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
            || (!empty($raw) && json_decode($raw, true) !== null);

        $clienteId = isset($payload['cliente_id']) && trim((string)$payload['cliente_id']) !== ''
            ? trim((string)$payload['cliente_id'])
            : null;

        $clienteNombre = trim((string)($payload['cliente_nombre'] ?? ''));
        $clienteCuit = trim((string)($payload['cliente_cuit_dni'] ?? ''));
        $clienteTelefono = trim((string)($payload['cliente_telefono'] ?? ''));
        $clienteEmail = trim((string)($payload['cliente_email'] ?? ''));
        $clienteDireccion = trim((string)($payload['cliente_direccion'] ?? ''));
        $clienteContacto = trim((string)($payload['cliente_contacto'] ?? ''));

        // Si se especificó cliente_id, obtener snapshot fidedigno desde Clientes
        $clienteSnapshot = [
            'id' => $clienteId,
            'nombre' => $clienteNombre !== '' ? $clienteNombre : 'Sin especificar',
            'cuit_dni' => $clienteCuit !== '' ? $clienteCuit : null,
            'direccion' => $clienteDireccion !== '' ? $clienteDireccion : null,
            'contacto' => $clienteContacto !== '' ? $clienteContacto : null,
            'email' => $clienteEmail !== '' ? $clienteEmail : null,
            'telefono' => $clienteTelefono !== '' ? $clienteTelefono : null,
        ];

        if ($clienteId !== null) {
            $cliData = $this->clienteQuery->obtenerPorId($clienteId);
            if ($cliData !== null) {
                $clienteSnapshot['id'] = $cliData['id'];
                $clienteSnapshot['nombre'] = $cliData['nombre_razon_social'];
                $clienteSnapshot['cuit_dni'] = $cliData['cuit_dni'] ?? null;
                $clienteSnapshot['direccion'] = $cliData['direccion'] ?? null;
                $clienteSnapshot['contacto'] = $cliData['contacto'] ?? null;
                $clienteSnapshot['email'] = $cliData['email'] ?? null;
                $clienteSnapshot['telefono'] = $cliData['telefono'] ?? null;
            }
        } elseif ($clienteNombre !== '') {
            // Si no se pasó cliente_id pero se pasaron datos para alta rápida implícita
            $resAlta = $this->clienteService->crearCliente([
                'nombre_razon_social' => $clienteNombre,
                'cuit_dni' => $clienteCuit !== '' ? $clienteCuit : null,
                'telefono' => $clienteTelefono !== '' ? $clienteTelefono : null,
                'email' => $clienteEmail !== '' ? $clienteEmail : null,
                'direccion' => $clienteDireccion !== '' ? $clienteDireccion : null,
                'contacto' => $clienteContacto !== '' ? $clienteContacto : null,
            ]);

            if ($resAlta['success'] && isset($resAlta['cliente'])) {
                $c = $resAlta['cliente'];
                $clienteId = $c->id;
                $clienteSnapshot = [
                    'id' => $c->id,
                    'nombre' => $c->nombreRazonSocial,
                    'cuit_dni' => $c->cuitDni,
                    'direccion' => $c->direccion,
                    'contacto' => $c->contacto,
                    'email' => $c->email,
                    'telefono' => $c->telefono,
                ];
            }
        }

        $obraNombre = trim((string)($payload['obra_nombre'] ?? ''));
        $obraEtapa = trim((string)($payload['obra_etapa'] ?? ''));
        $fecha = !empty($payload['fecha']) && is_string($payload['fecha']) ? trim($payload['fecha']) : date('Y-m-d');
        $observaciones = trim((string)($payload['observaciones'] ?? ''));

        // Generar número correlativo oficial Murano
        $nuevoNumero = $this->repo->generarSiguienteNumero();

        // Defaults comerciales desde company.php (White-Label)
        $condsDefault = company('condiciones_comerciales') ?? [];
        $obsList = [];
        if ($observaciones !== '') {
            $obsList = array_values(array_filter(array_map('trim', explode("\n", $observaciones)), fn ($v) => $v !== ''));
        } elseif (!empty($condsDefault['observaciones_default']) && is_array($condsDefault['observaciones_default'])) {
            $obsList = $condsDefault['observaciones_default'];
        }

        $condiciones = new CondicionesComerciales(
            anticipo: isset($condsDefault['anticipo']) ? (string)$condsDefault['anticipo'] : null,
            saldo: isset($condsDefault['saldo']) ? (string)$condsDefault['saldo'] : null,
            plazoEntrega: isset($condsDefault['plazo_entrega']) ? (string)$condsDefault['plazo_entrega'] : null,
            validez: isset($condsDefault['validez_oferta']) ? (string)$condsDefault['validez_oferta'] : null,
            clausulaAjuste: isset($condsDefault['clausula_ajuste']) ? (string)$condsDefault['clausula_ajuste'] : null,
            observaciones: $obsList
        );

        $presupuesto = new Presupuesto(
            numero: $nuevoNumero,
            fechaOriginal: $fecha,
            fechaNormalizada: $fecha,
            cliente: $clienteSnapshot,
            obra: [
                'nombre' => $obraNombre,
                'etapa' => $obraEtapa,
                'direccion_completa' => trim($obraNombre . ($obraEtapa !== '' ? ' - ' . $obraEtapa : '')),
            ],
            emisor: is_array(company()) ? company() : $this->company,
            tipologias: [],
            totales: [
                'subtotal' => 0.0,
                'subtotal_original' => 0.0,
                'iva_condicion' => '+ IVA',
                'alicuota_iva' => 0.21,
                'iva_calculado' => 0.0,
                'total_calculado' => 0.0,
                'simbolo' => '$',
                'moneda' => 'ARS',
            ],
            condiciones: $condiciones,
            provenance: [
                'creado_en' => date('Y-m-d H:i:s'),
                'tipo' => 'manual',
            ],
            camposEditablesData: null,
            estado: 'borrador',
            fechaAlta: null,
            origen: 'manual',
            gestionOperativa: null,
            clienteId: $clienteId,
            mail: ['estado' => 'no_enviado', 'fecha' => null],
            anulado: false,
            anuladoEn: null,
            anuladoPor: null,
            legacySource: 'manual',
            legacyId: $nuevoNumero
        );

        $saved = $this->repo->save($presupuesto);

        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
            if ($saved) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'id' => $nuevoNumero,
                    'redirect' => url('/presupuestos/' . rawurlencode($nuevoNumero)),
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'No se pudo guardar el presupuesto.'], JSON_UNESCAPED_UNICODE);
            }
            exit;
        }

        redirect('/presupuestos/' . rawurlencode($nuevoNumero));
    }

    /**
     * GET /presupuestos/api/clientes?q=...
     */
    public function apiBuscarClientes(): void
    {
        Auth::requirePermission('presupuestos.ver');
        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $clientes = $this->clienteQuery->buscar($q);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'clientes' => $clientes], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * POST /presupuestos/api/clientes/rapido
     */
    public function apiCrearClienteRapido(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('clientes.crear');
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true) ?? $_POST;

        $res = $this->clienteService->crearCliente($payload);

        header('Content-Type: application/json; charset=utf-8');
        if (!$res['success']) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $res['error'] ?? 'Error de validación.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'cliente' => $res['cliente']->toArray(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
