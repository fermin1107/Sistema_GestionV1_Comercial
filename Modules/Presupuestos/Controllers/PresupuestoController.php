<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Clientes\Services\ClienteService;
use App\Modules\Presupuestos\Domain\Cobro;
use App\Modules\Presupuestos\Domain\Componente;
use App\Modules\Presupuestos\Domain\GestionOperativa;
use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;
use App\Modules\Presupuestos\Services\PresupuestoAdjuntoService;
use App\Modules\Presupuestos\Services\PresupuestoCobroService;

/**
 * PresupuestoController
 *
 * Controlador individual para un presupuesto específico:
 * - Edición y guardado de cambios
 * - Restauración a valores originales importados
 * - Confirmación de alta
 * - Gestión operativa y registro/eliminación de cobranzas
 * - Vista previa de impresión
 * - Servicio seguro de esquemas/imágenes persistidas
 */
class PresupuestoController
{
    private PresupuestoRepositoryInterface $repo;
    private ?PresupuestoCobroService $cobroService = null;
    /** @var array<string, mixed> */
    private array $company;
    private string $storageProcesados;

    public function __construct(
        ?PresupuestoRepositoryInterface $repo = null,
        ?PresupuestoCobroService $cobroService = null
    ) {
        $this->repo = $repo ?? new MySqlPresupuestoRepository();
        $this->cobroService = $cobroService;
        $config = require dirname(__DIR__, 3) . '/config/app.php';
        $this->company = $config['company'] ?? [];
        $this->storageProcesados = storage_path('procesados');
    }

    public function getCobroService(): PresupuestoCobroService
    {
        if ($this->cobroService === null) {
            $this->cobroService = new PresupuestoCobroService($this->repo);
        }
        return $this->cobroService;
    }

    public function getRepository(): PresupuestoRepositoryInterface
    {
        return $this->repo;
    }

    public function handle(?string $id = null): void
    {
        // Comprobar autorización de lectura general antes de servir imágenes o datos
        Auth::requirePermission('presupuestos.ver');

        // 1. Servicio seguro de imágenes persistidas
        if (isset($_GET['img']) && is_string($_GET['img'])) {
            $this->serveImage($_GET['img']);
            return;
        }

        // 2. Repositorio desacoplado (capa de persistencia)
        $id = $id ?? (isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '');
        if ($id === '') {
            redirect('/presupuestos');
            return;
        }
        $presupuesto = $this->repo->getById($id);

        if (!$presupuesto) {
            $this->renderNotFound($id);
            return;
        }

        // 3. Manejo de Acciones POST (Confirmar Alta / Guardar / Restaurar / Cobranza / Adjuntos)
        $action = $_GET['action'] ?? null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Csrf::validateRequest();
            $this->handlePostActions($presupuesto, $action, $id);
            return;
        }

        // 3b. Descarga o visualización segura de ficha PDF adjunta al presupuesto
        if (isset($_GET['adjunto']) && is_numeric($_GET['adjunto'])) {
            $this->serveAdjunto($presupuesto, (int)$_GET['adjunto'], isset($_GET['download']) && $_GET['download'] === '1');
            return;
        }

        // 4. Renderizado de Vistas (Editor o Vista Previa)
        $viewMode = $_GET['view'] ?? 'editor';
        if ($viewMode === 'preview') {
            $this->preview($presupuesto, $id);
        } else {
            $this->editor($presupuesto, $id);
        }
    }

    public function preview(mixed $presupuestoOrId = null, ?string $id = null): void
    {
        if (isset($_GET['img']) && is_string($_GET['img'])) {
            $this->serveImage($_GET['img']);
            return;
        }

        Auth::requirePermission('presupuestos.ver');

        if ($presupuestoOrId instanceof Presupuesto) {
            $presupuesto = $presupuestoOrId;
            $id = $id ?? $presupuesto->numero;
        } else {
            $id = is_string($presupuestoOrId) ? $presupuestoOrId : ($id ?? ($_GET['id'] ?? '95288'));
            $presupuesto = $this->repo->getById($id);
            if (!$presupuesto) {
                $this->renderNotFound($id);
                return;
            }
        }

        $returnUrl = url('/presupuestos/' . urlencode($id));
        require dirname(__DIR__) . '/Views/preview.php';
    }

    public function editor(Presupuesto $presupuesto, string $id): void
    {
        Auth::requirePermission('presupuestos.ver');

        $returnUrl = url('/presupuestos/' . urlencode($id));
        $saveUrl = url('/presupuestos/' . urlencode($id) . '?action=save');
        $restoreUrl = url('/presupuestos/' . urlencode($id) . '?action=restore');
        $confirmUrl = url('/presupuestos/' . urlencode($id) . '?action=confirm');
        $previewUrl = url('/presupuestos/' . urlencode($id) . '/preview');
        $diagnosticUrl = url('/presupuestos/diagnostico');

        $company = $this->company;
        $adjuntosList = (new PresupuestoAdjuntoService())->listarPorPresupuestoNumero($presupuesto->numero);
        $pageTitle = 'Presupuesto #' . $id . ' &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'presupuestos';

        ob_start();
        require dirname(__DIR__) . '/Views/editor.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    private function jsonSuccess(string $message, mixed $data = null, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        $payload = [
            'ok' => true,
            'success' => true,
            'message' => $message,
        ];
        if ($data !== null) {
            $payload['data'] = $data;
            if (is_array($data)) {
                $payload = array_merge($payload, $data);
            }
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function jsonError(string $error, int $statusCode = 400): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'success' => false,
            'error' => $error,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function eliminar(string $id): void
    {
        Csrf::validateRequest();
        if (!Auth::can('presupuestos.eliminar') && !Auth::isAdmin()) {
            Auth::requirePermission('presupuestos.eliminar');
        }

        $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        $cleanId = trim($id);
        $presupuesto = $this->repo->getById($cleanId);
        if ($presupuesto === null) {
            if (!$isAjax) {
                redirect('/presupuestos?error=' . urlencode('Presupuesto no encontrado.'));
            }
            $this->jsonError('Presupuesto no encontrado.', 404);
            return;
        }

        // Si es confirmado o anulado, NO PERMITIR hard delete
        if ($presupuesto->isConfirmado() || $presupuesto->isAnulado()) {
            $msg = 'No se puede eliminar un presupuesto ' . ($presupuesto->isAnulado() ? 'anulado' : 'confirmado') . '. Para presupuestos confirmados debe utilizar la acción Anular.';
            if ($isAjax) {
                $this->jsonError($msg, 422);
                return;
            }

            redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode($msg));
        }

        // Borrador: permitir eliminación física
        $deleted = $this->repo->delete($cleanId);
        if (!$deleted) {
            if (!$isAjax) {
                redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode('No se pudo eliminar el presupuesto borrador.'));
            }
            $this->jsonError('No se pudo eliminar el presupuesto borrador.', 500);
            return;
        }

        if (!$isAjax) {
            redirect('/presupuestos');
        }

        $this->jsonSuccess('Presupuesto eliminado.', [
            'redirect' => url('/presupuestos'),
            'id'       => $cleanId,
        ]);
    }

    public function anular(string $id): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('presupuestos.anular');

        $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        $cleanId = trim($id);
        $presupuesto = $this->repo->getById($cleanId);
        if ($presupuesto === null) {
            if (!$isAjax) {
                redirect('/presupuestos?error=' . urlencode('Presupuesto no encontrado.'));
            }
            $this->jsonError('Presupuesto no encontrado.', 404);
            return;
        }

        if (!$presupuesto->isConfirmado() || $presupuesto->isAnulado()) {
            $msg = 'Solo se pueden anular presupuestos en estado CONFIRMADO que no se encuentren ya anulados.';
            if (!$isAjax) {
                redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode($msg));
            }
            $this->jsonError($msg, 422);
            return;
        }

        $usuario = Auth::username() ?? (Auth::name() ?? 'Usuario');
        $usuarioId = Auth::id() !== null && is_numeric(Auth::id()) ? (int)Auth::id() : null;
        $resAnul = $this->getCobroService()->anularPresupuesto(
            presupuestoIdOrNumero: $cleanId,
            motivo: 'Anulación de presupuesto #' . $presupuesto->numero,
            empresaId: Auth::empresaId(),
            usuarioId: $usuarioId,
            usuario: $usuario
        );

        if (empty($resAnul['success'])) {
            $errMsg = (string)($resAnul['error'] ?? 'Error al anular el presupuesto.');
            $errCode = (int)($resAnul['code'] ?? 500);
            if (!$isAjax) {
                redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode($errMsg));
            }
            $this->jsonError($errMsg, $errCode);
            return;
        }

        $presupuesto = $resAnul['presupuesto'] ?? $presupuesto;

        if (!$isAjax) {
            redirect('/presupuestos/' . urlencode($cleanId));
        }

        $this->jsonSuccess('Presupuesto anulado exitosamente.', [
            'redirect' => url('/presupuestos/' . urlencode($cleanId)),
            'id'       => $cleanId,
            'estado'   => $presupuesto->estado,
        ]);
    }

    public function reabrir(string $id): void
    {
        Csrf::validateRequest();

        $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        $cleanId = trim($id);
        $presupuesto = $this->repo->getById($cleanId);
        if ($presupuesto === null) {
            if (!$isAjax) {
                redirect('/presupuestos?error=' . urlencode('Presupuesto no encontrado.'));
            }
            $this->jsonError('Presupuesto no encontrado.', 404);
            return;
        }

        if ($presupuesto->isAnulado()) {
            Auth::requirePermission('presupuestos.anular');
        } else {
            if (!Auth::can('presupuestos.confirmar') && !Auth::can('presupuestos.editar')) {
                Auth::requirePermission('presupuestos.confirmar');
            }
        }

        if (!$presupuesto->isConfirmado() && !$presupuesto->isAnulado()) {
            $msg = 'Solo se pueden reabrir presupuestos en estado CONFIRMADO o ANULADO.';
            if (!$isAjax) {
                redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode($msg));
            }
            $this->jsonError($msg, 422);
            return;
        }

        if ($presupuesto->getGestionOperativa()->calcularTotalCobrado() > 0.0) {
            $msg = 'No se puede reabrir a borrador un presupuesto con cobros válidos activos. Reversar primero los cobros asociados.';
            if (!$isAjax) {
                redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode($msg));
            }
            $this->jsonError($msg, 409);
            return;
        }

        $presupuesto->reabrir();
        $saved = $this->repo->save($presupuesto);

        if (!$saved) {
            if (!$isAjax) {
                redirect('/presupuestos/' . urlencode($cleanId) . '?error=' . urlencode('Error al guardar el cambio de estado a borrador.'));
            }
            $this->jsonError('Error al guardar el cambio de estado a borrador.', 500);
            return;
        }

        if (!$isAjax) {
            redirect('/presupuestos/' . urlencode($cleanId));
        }

        $this->jsonSuccess('Presupuesto reabierto a borrador exitosamente.', [
            'redirect' => url('/presupuestos/' . urlencode($cleanId)),
            'id'       => $cleanId,
            'estado'   => $presupuesto->estado,
        ]);
    }

    private function handlePostActions(Presupuesto $presupuesto, ?string $action, string $id): void
    {
        if ($action === 'eliminar') {
            $this->eliminar($id);
            return;
        }

        if ($action === 'anular' || $action === 'archivar') {
            $this->anular($id);
            return;
        }

        if ($action === 'reabrir') {
            $this->reabrir($id);
            return;
        }

        if ($action === 'enviar_mail' || $action === 'enviar-mail') {
            Auth::requirePermission('presupuestos.ver');
            $presupuesto->marcarMailEnviado();
            $saved = $this->repo->save($presupuesto);

            $fechaFormateada = '';
            if (!empty($presupuesto->mail['fecha'])) {
                try {
                    $dt = new \DateTime((string)$presupuesto->mail['fecha']);
                    $dt->setTimezone(new \DateTimeZone('America/Argentina/Buenos_Aires'));
                    $fechaFormateada = $dt->format('d/m/Y H:i');
                } catch (\Throwable) {
                    $fechaFormateada = (string)$presupuesto->mail['fecha'];
                }
            }

            if ($saved) {
                $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

                if (!$isAjax && !empty($_SERVER['HTTP_REFERER'])) {
                    header('Location: ' . $_SERVER['HTTP_REFERER']);
                    exit;
                }

                $this->jsonSuccess('Presupuesto marcado como enviado por mail.', [
                    'mail' => $presupuesto->mail,
                    'fecha_formateada' => $fechaFormateada,
                ]);
            } else {
                $this->jsonError('Error al guardar el estado de mail en el archivo JSON.', 500);
            }
        }

        if ($action === 'upload_adjunto') {
            Auth::requirePermission('presupuestos.editar');
            if ($presupuesto->isAnulado()) {
                $this->jsonError('No se permite subir archivos adjuntos en un presupuesto ANULADO.', 403);
            }

            try {
                $service = new PresupuestoAdjuntoService();
                $usuario = $_SESSION['user_username'] ?? ($_SESSION['user']['usuario'] ?? null);
                $adjunto = $service->subirPdf($presupuesto->numero, $_FILES['archivo'] ?? [], is_string($usuario) ? $usuario : null);
                $this->jsonSuccess('Ficha PDF adjuntada con éxito.', [
                    'adjunto' => $adjunto,
                ]);
            } catch (\Throwable $e) {
                $this->jsonError($e->getMessage(), 422);
            }
        }

        if ($action === 'delete_adjunto') {
            Auth::requirePermission('presupuestos.editar');
            if ($presupuesto->isAnulado()) {
                $this->jsonError('No se permite eliminar archivos adjuntos en un presupuesto ANULADO.', 403);
            }

            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            $adjuntoId = (int)($decoded['adjunto_id'] ?? ($_POST['adjunto_id'] ?? ($_GET['adjunto_id'] ?? 0)));

            try {
                $service = new PresupuestoAdjuntoService();
                $ok = $service->eliminar($presupuesto->numero, $adjuntoId);
                if (!$ok) {
                    $this->jsonError('Archivo adjunto no encontrado para este presupuesto.', 404);
                }
                $this->jsonSuccess('Archivo adjunto eliminado.', [
                    'adjunto_id' => $adjuntoId,
                ]);
            } catch (\Throwable $e) {
                $this->jsonError($e->getMessage(), 422);
            }
        }

        if ($action === 'confirm') {
            Auth::requirePermission('presupuestos.confirmar');

            if ($presupuesto->isConfirmado()) {
                $this->jsonError('El presupuesto ya se encuentra confirmado con fecha de alta ' . ($presupuesto->fechaAlta ?? '') . '.', 400);
            }

            if ($presupuesto->tieneItemsIncompletos()) {
                $this->jsonError('No se puede confirmar el alta: existen ítems incompletos en el presupuesto con datos obligatorios faltantes (medidas, cantidad o tipo).', 422);
            }

            $presupuesto->confirmarAlta();
            $saved = $this->repo->save($presupuesto);

            if ($saved) {
                $this->jsonSuccess('¡Alta confirmada exitosamente! El presupuesto ha pasado a estado CONFIRMADO.', [
                    'estado' => $presupuesto->estado,
                    'fecha_alta' => $presupuesto->fechaAlta,
                ]);
            } else {
                $this->jsonError('Error al persistir la confirmación del presupuesto en almacenamiento.', 500);
            }
        }

        if ($action === 'restore') {
            Auth::requirePermission('presupuestos.editar');
            if ($presupuesto->isConfirmado() || $presupuesto->isAnulado()) {
                $this->jsonError('No se puede restaurar: el presupuesto se encuentra en estado ' . strtoupper($presupuesto->estado) . '.', 403);
            }

            $restaurado = $this->repo->restoreImported($id);
            if ($restaurado) {
                $this->jsonSuccess('Presupuesto restaurado exitosamente a los valores importados de Excel.');
            } else {
                $this->jsonError('No se pudo restaurar el presupuesto importado.', 500);
            }
        }

        if ($action === 'add_item') {
            Auth::requirePermission('presupuestos.editar');
            if ($presupuesto->isConfirmado() || $presupuesto->isAnulado()) {
                $this->jsonError('No se permite agregar ítems en un presupuesto en estado ' . strtoupper($presupuesto->estado) . '.', 403);
            }

            $raw = file_get_contents('php://input');
            $payload = json_decode($raw, true) ?? $_POST;

            if (!is_array($payload)) {
                $this->jsonError('Datos inválidos recibidos.', 400);
            }

            $rawCat = trim((string)($payload['categoria_item'] ?? 'abertura'));
            $tipologiasAberturas = [
                'Banderola', 'Corrediza', 'Guillotina', 'Oscilobatiente',
                'Paño Fijo', 'Postigón', 'Proyectante', 'Puerta Curva',
                'Puerta Recta', 'Rebatible Curva', 'Rebatible Recta'
            ];

            $tipologiaElegida = null;
            foreach ($tipologiasAberturas as $tipNom) {
                if (strcasecmp($tipNom, $rawCat) === 0 || (!empty($payload['tipologia_nombre']) && strcasecmp($tipNom, (string)$payload['tipologia_nombre']) === 0)) {
                    $tipologiaElegida = $tipNom;
                    break;
                }
            }

            $cat = mb_strtolower($rawCat, 'UTF-8');
            $validCats = ['abertura', 'mosquitero', 'vidrio', 'espejo', 'mampara', 'premarco', 'accesorio', 'servicio'];
            if (!in_array($cat, $validCats, true) || $tipologiaElegida !== null) {
                $cat = 'abertura';
            }

            $cantidad = max(1, (int)($payload['cantidad'] ?? 1));
            $tipoItem = trim((string)($payload['tipo_item'] ?? ($payload['tipo_abertura'] ?? ($tipologiaElegida ?? ''))));
            if ($tipoItem === '' && $tipologiaElegida !== null) {
                $tipoItem = $tipologiaElegida;
            }
            $desc = trim((string)($payload['descripcion'] ?? ($payload['descripcion_original'] ?? $tipoItem)));
            $ancho = !empty($payload['ancho']) ? (string)$payload['ancho'] : null;
            $alto = !empty($payload['alto']) ? (string)$payload['alto'] : null;
            $anchoMm = ($ancho !== null && is_numeric(str_replace(',', '.', trim($ancho)))) ? (int)round((float)str_replace(',', '.', trim($ancho))) : null;
            $altoMm = ($alto !== null && is_numeric(str_replace(',', '.', trim($alto)))) ? (int)round((float)str_replace(',', '.', trim($alto))) : null;
            $anchoNorm = $anchoMm !== null ? round($anchoMm / 1000.0, 4) : null;
            $altoNorm = $altoMm !== null ? round($altoMm / 1000.0, 4) : null;
            $linea = !empty($payload['linea']) ? (string)$payload['linea'] : null;
            $color = !empty($payload['color']) ? (string)$payload['color'] : null;
            $vidrio = !empty($payload['vidrio']) ? (string)$payload['vidrio'] : null;
            $hojas = isset($payload['cantidad_hojas']) && $payload['cantidad_hojas'] !== '' ? (int)$payload['cantidad_hojas'] : null;
            $espesor = !empty($payload['espesor']) ? (string)$payload['espesor'] : null;
            $terminacion = !empty($payload['terminacion']) ? (string)$payload['terminacion'] : null;
            $observaciones = !empty($payload['observaciones']) ? trim((string)$payload['observaciones']) : null;
            $camposCustom = isset($payload['campos_custom']) && is_array($payload['campos_custom']) ? $payload['campos_custom'] : [];

            $pu = isset($payload['precio_unitario']) && $payload['precio_unitario'] !== '' ? (float)$payload['precio_unitario'] : 0.0;
            $pt = isset($payload['precio_total']) && $payload['precio_total'] !== ''
                ? (float)$payload['precio_total']
                : round($pu * $cantidad, 2);

            $esquema = !empty($payload['esquema']) ? (string)$payload['esquema'] : null;
            if ($esquema === null && $tipologiaElegida !== null) {
                $esquema = 'assets/img/tipologias/' . $tipologiaElegida . '.png';
            }

            $drawing = null;
            if ($esquema !== null && $esquema !== 'sin_esquema') {
                $drawing = [
                    'archivo' => $esquema,
                    'coordenada' => 'REF',
                    'ancho' => 120,
                    'alto' => 90,
                ];
            }

            $idxNuevo = count($presupuesto->tipologias);
            $codigo = !empty($payload['codigo']) ? (string)$payload['codigo'] : (string)($idxNuevo + 1);

            $componentes = [];
            if ($cat === 'abertura') {
                $componentes = [
                    new Componente(
                        nombre: 'Carpintería',
                        descripcion: null,
                        cantidadPorItem: 1.0,
                        precioUnitario: $pu,
                        subtotalOriginal: null,
                        subtotal: round($pu * $cantidad, 2),
                        origen: 'manual',
                        eliminado: false
                    ),
                    new Componente(
                        nombre: 'Vidrio',
                        descripcion: null,
                        cantidadPorItem: 1.0,
                        precioUnitario: 0.0,
                        subtotalOriginal: null,
                        subtotal: 0.0,
                        origen: 'manual',
                        eliminado: false
                    ),
                ];
            }

            $nuevaTipologia = new Tipologia(
                codigo: $codigo,
                cantidad: $cantidad,
                descripcionOriginal: $desc !== '' ? $desc : ucfirst($cat),
                tipoAbertura: $tipoItem !== '' ? $tipoItem : ucfirst($cat),
                cantidadHojas: $hojas,
                anchoOriginal: $ancho,
                altoOriginal: $alto,
                anchoNormalizado: $anchoNorm,
                altoNormalizado: $altoNorm,
                medidasNormalizadas: ($anchoMm !== null && $altoMm !== null),
                linea: $linea,
                color: $color,
                vidrio: $vidrio,
                accesorios: [],
                drawing: $drawing,
                precioUnitario: $pu,
                precioTotal: $pt,
                precioUnitarioOriginal: $pu,
                precioTotalOriginal: $pt,
                componentes: $componentes,
                componentesOriginales: $componentes,
                categoriaItem: $cat,
                tipoItem: $tipoItem !== '' ? $tipoItem : ucfirst($cat),
                espesor: $espesor,
                terminacion: $terminacion,
                observaciones: $observaciones,
                camposCustom: $camposCustom,
                precioUnitarioBase: $pu,
                anchoMm: $anchoMm,
                altoMm: $altoMm
            );

            $presupuesto->addTipologia($nuevaTipologia);
            $presupuesto->recalcularTotales();
            $this->repo->save($presupuesto);

            $this->jsonSuccess('Ítem agregado exitosamente al presupuesto.', [
                'item' => $nuevaTipologia->toArray(),
                'item_index' => $idxNuevo,
                'nuevo_index' => $idxNuevo,
                'totales' => $presupuesto->totales,
            ]);
        }

        if ($action === 'save') {
            Auth::requirePermission('presupuestos.editar');
            if ($presupuesto->isConfirmado() || $presupuesto->isAnulado()) {
                $this->jsonError('No se permite modificar un presupuesto en estado ' . strtoupper($presupuesto->estado) . '. El documento se encuentra en modo consulta / cerrado para edición.', 403);
            }

            // Operaciones sobre una tipología individual por índice vía query string ($_GET)
            if (isset($_GET['revert_idx']) && is_numeric($_GET['revert_idx'])) {
                $rIdx = (int)$_GET['revert_idx'];
                if (isset($presupuesto->tipologias[$rIdx])) {
                    $presupuesto->tipologias[$rIdx]->restaurarOriginales();
                    $presupuesto->recalcularTotales();
                    $this->repo->save($presupuesto);
                    $this->jsonSuccess('Ítem revertido a sus valores originales.', [
                        'totales' => $presupuesto->totales,
                    ]);
                } else {
                    $this->jsonError('Ítem no encontrado para revertir.', 422);
                }
            }

            if (isset($_GET['delete_idx']) && is_numeric($_GET['delete_idx'])) {
                $dIdx = (int)$_GET['delete_idx'];
                if (isset($presupuesto->tipologias[$dIdx])) {
                    $presupuesto->tipologias[$dIdx]->marcarEliminado(true);
                    $presupuesto->recalcularTotales();
                    $this->repo->save($presupuesto);
                    $this->jsonSuccess('Ítem eliminado con éxito.', [
                        'totales' => $presupuesto->totales,
                    ]);
                } else {
                    $this->jsonError('Ítem no encontrado para eliminar.', 422);
                }
            }

            if (isset($_GET['restore_idx']) && is_numeric($_GET['restore_idx'])) {
                $resIdx = (int)$_GET['restore_idx'];
                if (isset($presupuesto->tipologias[$resIdx])) {
                    $presupuesto->tipologias[$resIdx]->marcarEliminado(false);
                    $presupuesto->recalcularTotales();
                    $this->repo->save($presupuesto);
                    $this->jsonSuccess('Ítem restaurado con éxito.', [
                        'totales' => $presupuesto->totales,
                    ]);
                } else {
                    $this->jsonError('Ítem no encontrado para restaurar.', 422);
                }
            }

            // Guardado completo del presupuesto
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            $payload = is_array($decoded) ? $decoded : (!empty($_POST) ? $_POST : null);

            if (!is_array($payload)) {
                $this->jsonError('Datos inválidos recibidos.', 400);
            }

            // Actualizar cabecera
            if (isset($payload['cliente_nombre'])) {
                $nombreCli = trim((string)$payload['cliente_nombre']);
                $presupuesto->actualizarCampo('cliente_nombre', $nombreCli);
                if ($nombreCli !== '') {
                    try {
                        $clienteService = new ClienteService();
                        $cliObj = $clienteService->asegurarCliente([
                            'nombre_razon_social' => $nombreCli,
                        ]);
                        if ($cliObj !== null) {
                            $presupuesto->asignarCliente($cliObj->id, $cliObj->nombreRazonSocial);
                        }
                    } catch (\Throwable) {
                        // Continuar si ocurre error en sincronización secundaria de cliente
                    }
                }
            }
            if (isset($payload['obra_nombre'])) {
                $presupuesto->actualizarCampo('obra_nombre', (string)$payload['obra_nombre']);
            }
            if (isset($payload['obra_etapa'])) {
                $presupuesto->actualizarCampo('obra_etapa', (string)$payload['obra_etapa']);
            }
            if (isset($payload['fecha'])) {
                $presupuesto->actualizarCampo('fecha', (string)$payload['fecha']);
            }

            // Actualizar tipologías
            if (!empty($payload['tipologias']) && is_array($payload['tipologias'])) {
                foreach ($payload['tipologias'] as $i => $tData) {
                    if (!isset($presupuesto->tipologias[$i])) {
                        continue;
                    }
                    $t = $presupuesto->tipologias[$i];

                    if (array_key_exists('eliminado', $tData) && !$presupuesto->isConfirmado()) {
                        $t->marcarEliminado((bool)$tData['eliminado']);
                    }

                    if (array_key_exists('codigo', $tData)) {
                        $t->actualizarCampo('codigo', $tData['codigo']);
                    }
                    if (array_key_exists('cantidad', $tData)) {
                        $t->actualizarCampo('cantidad', (int)$tData['cantidad']);
                    }
                    if (array_key_exists('tipo_abertura', $tData)) {
                        $t->actualizarCampo('tipo_abertura', $tData['tipo_abertura']);
                        if ($t->categoriaItem === 'servicio') {
                            $t->actualizarCampo('tipo_item', $tData['tipo_abertura']);
                            $t->actualizarCampo('descripcion_original', (string)$tData['tipo_abertura']);
                        }
                    }
                    if (array_key_exists('cantidad_hojas', $tData)) {
                        $t->actualizarCampo('cantidad_hojas', $tData['cantidad_hojas']);
                    }
                    if (array_key_exists('ancho', $tData)) {
                        $t->actualizarCampo('ancho', $tData['ancho']);
                    }
                    if (array_key_exists('alto', $tData)) {
                        $t->actualizarCampo('alto', $tData['alto']);
                    }
                    if (array_key_exists('linea', $tData)) {
                        $t->actualizarCampo('linea', $tData['linea']);
                    }
                    if (array_key_exists('color', $tData)) {
                        $t->actualizarCampo('color', $tData['color']);
                    }
                    if (array_key_exists('vidrio', $tData)) {
                        $t->actualizarCampo('vidrio', $tData['vidrio']);
                    }
                    if (array_key_exists('categoria_item', $tData)) {
                        $t->actualizarCampo('categoria_item', $tData['categoria_item']);
                    }
                    if (array_key_exists('tipo_item', $tData)) {
                        $t->actualizarCampo('tipo_item', $tData['tipo_item']);
                    }
                    if (array_key_exists('espesor', $tData)) {
                        $t->actualizarCampo('espesor', $tData['espesor']);
                    }
                    if (array_key_exists('terminacion', $tData)) {
                        $t->actualizarCampo('terminacion', $tData['terminacion']);
                    }
                    if (array_key_exists('observaciones', $tData)) {
                        $t->actualizarCampo('observaciones', $tData['observaciones']);
                    }
                    if (array_key_exists('campos_custom', $tData) && is_array($tData['campos_custom'])) {
                        $t->actualizarCampo('campos_custom', $tData['campos_custom']);
                    }
                    if (array_key_exists('precio_unitario_base', $tData)) {
                        $t->actualizarCampo('precio_unitario_base', (float)$tData['precio_unitario_base']);
                    }

                    if (array_key_exists('componentes', $tData) && is_array($tData['componentes'])) {
                        $nuevosComps = [];
                        foreach ($tData['componentes'] as $cData) {
                            if (is_array($cData) && !empty(trim((string)($cData['nombre'] ?? '')))) {
                                $nuevosComps[] = Componente::fromArray($cData, $t->cantidad);
                            }
                        }
                        if ($t->categoriaItem !== 'abertura' && $presupuesto->origen !== 'winproject') {
                            $nuevosComps = array_values(array_filter($nuevosComps, fn($c) => !$c->isBase()));
                        }
                        $t->componentes = $nuevosComps;
                        $t->recalcularPreciosDesdeComponentes();
                    } else {
                        if ($t->categoriaItem !== 'abertura') {
                            $t->recalcularPreciosDesdeComponentes();
                        }
                    }

                    if (array_key_exists('precio_unitario', $tData) && empty($t->componentes) && $t->categoriaItem === 'abertura') {
                        $t->actualizarCampo('precio_unitario', $tData['precio_unitario']);
                    }
                    if (array_key_exists('precio_total', $tData) && empty($t->componentes) && $t->categoriaItem === 'abertura') {
                        $t->actualizarCampo('precio_total', $tData['precio_total']);
                    }
                    if (array_key_exists('accesorios', $tData) && is_array($tData['accesorios'])) {
                        $t->actualizarAccesorios($tData['accesorios']);
                    }
                }
            }

            // Actualizar totales
            if (!empty($payload['totales']) && is_array($payload['totales'])) {
                if (array_key_exists('subtotal', $payload['totales'])) {
                    $subRaw = (float)$payload['totales']['subtotal'];
                    $subVal = $presupuesto->origen === 'cotizador' ? round($subRaw, 2) : (float)ceil($subRaw);
                    $presupuesto->actualizarCampo('subtotal', $subVal);
                }
                if (array_key_exists('iva_condicion', $payload['totales'])) {
                    $presupuesto->actualizarCampo('iva_condicion', (string)$payload['totales']['iva_condicion']);
                }
                if (array_key_exists('alicuota_iva', $payload['totales'])) {
                    $presupuesto->actualizarCampo('alicuota_iva', (float)$payload['totales']['alicuota_iva']);
                }
                if (array_key_exists('descuento_efectivo_porcentaje', $payload['totales'])) {
                    $presupuesto->actualizarCampo('descuento_efectivo_porcentaje', (float)$payload['totales']['descuento_efectivo_porcentaje']);
                }
                $presupuesto->recalcularTotales();
            }

            // Actualizar condiciones comerciales
            if (!empty($payload['condiciones']) && is_array($payload['condiciones']) && $presupuesto->condiciones) {
                $c = $presupuesto->condiciones;
                if (array_key_exists('anticipo', $payload['condiciones'])) {
                    $c->actualizarCampo('anticipo', (string)$payload['condiciones']['anticipo']);
                }
                if (array_key_exists('saldo', $payload['condiciones'])) {
                    $c->actualizarCampo('saldo', (string)$payload['condiciones']['saldo']);
                }
                if (array_key_exists('plazo_entrega', $payload['condiciones'])) {
                    $c->actualizarCampo('plazo_entrega', (string)$payload['condiciones']['plazo_entrega']);
                }
                if (array_key_exists('validez', $payload['condiciones'])) {
                    $c->actualizarCampo('validez', (string)$payload['condiciones']['validez']);
                }
                if (array_key_exists('clausula_ajuste', $payload['condiciones'])) {
                    $c->actualizarCampo('clausula_ajuste', (string)$payload['condiciones']['clausula_ajuste']);
                }
                if (array_key_exists('observaciones', $payload['condiciones']) && is_array($payload['condiciones']['observaciones'])) {
                    $c->actualizarObservaciones($payload['condiciones']['observaciones']);
                }
            }

            // Recalcular siempre los totales del presupuesto antes de guardar
            $presupuesto->recalcularTotales();

            // Persistir en el repositorio
            $saved = $this->repo->save($presupuesto);

            if ($saved) {
                $this->jsonSuccess('Presupuesto guardado exitosamente.', [
                    'presupuesto' => $presupuesto->toArray(),
                    'totales' => $presupuesto->totales,
                ]);
            } else {
                $this->jsonError('Error al guardar el presupuesto en almacenamiento.', 500);
            }
        }

        // --- GESTIÓN OPERATIVA (Disponible únicamente para presupuestos CONFIRMADOS) ---
        if (is_string($action) && str_starts_with($action, 'operativa_')) {
            if (!$presupuesto->isConfirmado()) {
                $this->jsonError('La gestión operativa solo se encuentra habilitada para presupuestos en estado CONFIRMADO.', 403);
            }

            $gestion = $presupuesto->getGestionOperativa();
            $totalPresupuesto = $presupuesto->getTotalPresupuesto();

            if ($action === 'operativa_estado') {
                Auth::requirePermission('presupuestos.editar');
                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true) ?? $_POST;
                $nuevoEstado = (string)($payload['estado_comercial'] ?? '');
                try {
                    $gestion->actualizarEstadoComercial($nuevoEstado);
                    $this->repo->save($presupuesto);
                    $this->jsonSuccess('Estado comercial actualizado a ' . strtoupper($nuevoEstado) . '.', [
                        'estado_comercial' => $gestion->estadoComercial,
                    ]);
                } catch (\Throwable $e) {
                    $this->jsonError($e->getMessage(), 400);
                }
            }

            if ($action === 'operativa_cobro') {
                if (!Auth::can('caja.movimientos.crear') && !Auth::can('presupuestos.confirmar') && !Auth::isAdmin()) {
                    Auth::requirePermission('presupuestos.confirmar');
                }
                $raw = file_get_contents('php://input');
                $payload = json_decode((string)$raw, true);
                if (!is_array($payload)) {
                    $payload = $_POST;
                }

                $usuario = Auth::username() ?? (Auth::name() ?? 'sistema');
                $usuarioId = Auth::id() !== null && is_numeric(Auth::id()) ? (int)Auth::id() : null;
                $res = $this->getCobroService()->registrarCobro(
                    presupuestoIdOrNumero: $presupuesto->numero ?: $id,
                    payload: $payload,
                    empresaId: Auth::empresaId(),
                    usuarioId: $usuarioId,
                    usuario: $usuario
                );

                if (!empty($res['success'])) {
                    $msg = !empty($res['duplicado']) ? 'Cobro ya registrado previamente (idempotente).' : 'Cobro registrado exitosamente.';
                    $this->jsonSuccess($msg, [
                        'cobro'           => $res['cobro'] ?? [],
                        'duplicado'       => !empty($res['duplicado']),
                        'total_cobrado'   => $res['total_cobrado'] ?? 0.0,
                        'saldo_pendiente' => $res['saldo_pendiente'] ?? $totalPresupuesto,
                        'estado_cobranza' => $res['estado_cobranza'] ?? 'sin_cobros',
                        'cobros'          => $res['cobros'] ?? [],
                    ]);
                } else {
                    $this->jsonError((string)($res['error'] ?? 'No se pudo registrar el cobro.'), (int)($res['code'] ?? 400));
                }
            }

            if ($action === 'operativa_eliminar_cobro') {
                if (!Auth::can('caja.movimientos.reversar') && !Auth::can('presupuestos.anular') && !Auth::isAdmin()) {
                    Auth::requirePermission('presupuestos.anular');
                }
                $raw = file_get_contents('php://input');
                $payload = json_decode((string)$raw, true);
                if (!is_array($payload)) {
                    $payload = $_POST;
                }
                $idCobro = (string)($payload['id_cobro'] ?? '');
                $motivo = trim((string)($payload['motivo'] ?? 'Anulación manual de cobro desde Presupuesto'));
                $usuario = Auth::username() ?? (Auth::name() ?? 'sistema');
                $usuarioId = Auth::id() !== null && is_numeric(Auth::id()) ? (int)Auth::id() : null;

                $res = $this->getCobroService()->reversarCobro(
                    presupuestoIdOrNumero: $presupuesto->numero ?: $id,
                    idCobro: $idCobro,
                    motivo: $motivo,
                    empresaId: Auth::empresaId(),
                    usuarioId: $usuarioId,
                    usuario: $usuario
                );

                if (!empty($res['success'])) {
                    $this->jsonSuccess('Cobro reversado exitosamente.', [
                        'cobro'           => $res['cobro'] ?? [],
                        'duplicado'       => !empty($res['duplicado']),
                        'total_cobrado'   => $res['total_cobrado'] ?? 0.0,
                        'saldo_pendiente' => $res['saldo_pendiente'] ?? $totalPresupuesto,
                        'estado_cobranza' => $res['estado_cobranza'] ?? 'sin_cobros',
                        'cobros'          => $res['cobros'] ?? [],
                    ]);
                } else {
                    $this->jsonError((string)($res['error'] ?? 'Cobro no encontrado.'), (int)($res['code'] ?? 404));
                }
            }
        }
    }

    private function serveImage(string $imgParam): void
    {
        $cleanImg = str_replace(['..', '\\'], ['', '/'], $imgParam);
        $cleanImg = ltrim($cleanImg, '/');

        // 1. Esquemas de referencia estándar en Assets/img/
        $assetsImgDir = realpath(dirname(__DIR__) . '/Assets/img');
        $assetCandidate = realpath(dirname(__DIR__) . '/Assets/img/' . basename($cleanImg));
        if ($assetCandidate && $assetsImgDir && str_starts_with($assetCandidate, $assetsImgDir) && file_exists($assetCandidate)) {
            $ext = strtolower(pathinfo($assetCandidate, PATHINFO_EXTENSION));
            $mime = match($ext) {
                'svg' => 'image/svg+xml',
                'png' => 'image/png',
                default => 'image/jpeg',
            };
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($assetCandidate));
            header('Cache-Control: public, max-age=86400');
            readfile($assetCandidate);
            exit;
        }

        // 2. Planos importados en storage/procesados/
        $allowedBase = realpath($this->storageProcesados);
        $fullImgPath = realpath($this->storageProcesados . DIRECTORY_SEPARATOR . $cleanImg);

        if ($fullImgPath && $allowedBase && str_starts_with($fullImgPath, $allowedBase) && file_exists($fullImgPath)) {
            $ext = strtolower(pathinfo($fullImgPath, PATHINFO_EXTENSION));
            header('Content-Type: ' . ($ext === 'png' ? 'image/png' : 'image/jpeg'));
            header('Content-Length: ' . filesize($fullImgPath));
            header('Cache-Control: public, max-age=86400');
            readfile($fullImgPath);
            exit;
        }

        // 3. Imágenes públicas del sistema (ej. public/assets/img/ o public/assets/img/tipologias/)
        $publicBase = realpath(dirname(__DIR__, 3) . '/public');
        if ($publicBase) {
            $candidates = [
                realpath($publicBase . '/' . $cleanImg),
                realpath($publicBase . '/assets/img/' . $cleanImg),
                realpath($publicBase . '/assets/img/tipologias/' . basename($cleanImg)),
            ];
            foreach ($candidates as $cand) {
                if ($cand && str_starts_with($cand, $publicBase) && file_exists($cand)) {
                    $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
                    $mime = match($ext) {
                        'png' => 'image/png',
                        'svg' => 'image/svg+xml',
                        default => 'image/jpeg',
                    };
                    header('Content-Type: ' . $mime);
                    header('Content-Length: ' . filesize($cand));
                    header('Cache-Control: public, max-age=86400');
                    readfile($cand);
                    exit;
                }
            }
        }

        http_response_code(404);
        exit('Imagen no encontrada.');
    }

    private function serveAdjunto(Presupuesto $presupuesto, int $adjuntoId, bool $download): void
    {
        Auth::requirePermission('presupuestos.ver');

        $service = new PresupuestoAdjuntoService();
        $found = $service->obtenerParaServir($presupuesto->numero, $adjuntoId);
        if ($found === null) {
            http_response_code(404);
            exit('Archivo adjunto no encontrado.');
        }

        $path = $found['path'];
        $nombre = str_replace(['"', "\r", "\n"], '', (string)$found['row']['nombre_original']);
        if ($nombre === '') {
            $nombre = 'ficha.pdf';
        }

        header('Content-Type: application/pdf');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($path);
        exit;
    }

    private function renderNotFound(string $id): void
    {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Presupuesto no encontrado</title></head><body style="font-family:sans-serif; background:#0f172a; color:#f8fafc; padding:40px; text-align:center;">';
        echo '<h1>Presupuesto #' . htmlspecialchars($id, ENT_QUOTES) . ' no encontrado</h1>';
        echo '<p style="color:#94a3b8;">No se encontró el presupuesto en el sistema.</p>';
        echo '<p><a href="' . htmlspecialchars(url('/'), ENT_QUOTES) . '" style="color:#38bdf8;">Volver al Inicio</a> &bull; <a href="' . htmlspecialchars(url('/presupuestos/diagnostico'), ENT_QUOTES) . '" style="color:#94a3b8;">Diagnóstico Técnico</a></p>';
        echo '</body></html>';
        exit;
    }
}
