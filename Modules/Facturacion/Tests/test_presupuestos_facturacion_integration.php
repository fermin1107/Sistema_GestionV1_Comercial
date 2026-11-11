<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Modules\Facturacion\Services\FacturacionQueryService;
use App\Modules\Facturacion\Services\FacturacionService;
use App\Modules\Facturacion\Repositories\MySqlFacturaRepository;
use App\Modules\Presupuestos\Services\PresupuestoQueryService;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

echo "=== TEST: INTEGRACIÓN FACTURACIÓN EN PRESUPUESTOS Y NORMALIZACIÓN DE FECHAS ===\n\n";

$baseUrl = getenv('APP_URL') ?: 'http://localhost/Sistema_GestionV1/public';
$cookieFile = sys_get_temp_dir() . '/cookie_test_int_' . bin2hex(random_bytes(4)) . '.txt';

function httpReq(
    string $url,
    string $method = 'GET',
    ?array $postData = null,
    ?string $cookie = null,
    bool $asJson = false
): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    global $csrfToken;
    $headers = [];
    if ($asJson) {
        $headers[] = 'Accept: application/json';
    }
    if (!empty($csrfToken)) {
        $headers[] = 'X-CSRF-Token: ' . $csrfToken;
    }

    if ($postData !== null) {
        if (!empty($csrfToken) && !isset($postData['_csrf_token'])) {
            $postData['_csrf_token'] = $csrfToken;
        }
        if ($asJson) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        }
    }

    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    if ($cookie !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
    }

    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    return [
        'status' => $status,
        'body'   => (string)$res,
        'json'   => json_decode((string)$res, true) ?? [],
    ];
}

// Obtener token CSRF inicial
$resGetLogin = httpReq("{$baseUrl}/login", 'GET', null, $cookieFile);
preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $resGetLogin['body'], $csrfM);
$csrfToken = $csrfM[1] ?? '';

// Autenticar como admin
$resLogin = httpReq("{$baseUrl}/login", 'POST', ['usuario' => 'admin', 'password' => 'admin1234'], $cookieFile, asJson: true);
assert($resLogin['status'] === 200, "Login admin falló: " . json_encode($resLogin));

function curlGet(string $url): string {
    global $cookieFile;
    $res = httpReq($url, 'GET', null, $cookieFile);
    return $res['body'];
}

// 1. NORMALIZACIÓN DE FECHAS SERIALES EXCEL EN PresupuestoQueryService
echo "1. Probando normalización de fechas en PresupuestoQueryService...\n";
$f1 = PresupuestoQueryService::normalizarFechaVisible('46034', '2026-01-12');
assert($f1 === '12/01/2026', "46034 con normalizada debe dar 12/01/2026, dio: {$f1}");

$f2 = PresupuestoQueryService::normalizarFechaVisible('46034', null);
assert($f2 === '12/01/2026', "Serial 46034 sin normalizada debe dar 12/01/2026, dio: {$f2}");

$f3 = PresupuestoQueryService::normalizarFechaVisible('46032', '2026-01-10');
assert($f3 === '10/01/2026', "46032 debe dar 10/01/2026, dio: {$f3}");

$f4 = PresupuestoQueryService::normalizarFechaVisible('46032', null);
assert($f4 === '10/01/2026', "Serial 46032 sin normalizada debe dar 10/01/2026, dio: {$f4}");

// Verificar que Facturación recibe la fecha normalizada
$pqs = new PresupuestoQueryService();
$resumen95289 = $pqs->obtenerResumen('95289');
assert($resumen95289 !== null);
assert($resumen95289['fecha'] === '10/01/2026', "Presupuesto #95289 debe tener fecha 10/01/2026, tiene: " . $resumen95289['fecha']);

$resumen95291 = $pqs->obtenerResumen('95291');
assert($resumen95291 !== null);
assert($resumen95291['fecha'] === '12/01/2026', "Presupuesto #95291 debe tener fecha 12/01/2026, tiene: " . $resumen95291['fecha']);
echo "✓ Normalización de fecha serial Excel (46034 -> 12/01/2026, 46032 -> 10/01/2026) verificada.\n";

// 2. FacturacionQueryService
echo "\n2. Probando FacturacionQueryService público de solo lectura...\n";
$factQuery = new FacturacionQueryService();
assert(method_exists($factQuery, 'tieneFactura'));
assert(method_exists($factQuery, 'obtenerEstado'));
echo "✓ FacturacionQueryService expone los métodos públicos requeridos.\n";

// 3. VERIFICAR INTEGRACIÓN Y RENDERIZADO EN /facturacion
echo "\n3. Probando visualización en /facturacion...\n";

// Comprobar que en confirmados aparece Facturación: Pendiente o Facturado
$repoFact = new MySqlFacturaRepository();
$factService = new FacturacionService($repoFact, $pqs);
$repoPresupuestos = new MySqlPresupuestoRepository();

$pConfirmado = $repoPresupuestos->getById('95289');
assert($pConfirmado !== null && strtolower($pConfirmado->estado) === 'confirmado');

// Caso A: Confirmado sin factura -> Facturación: Pendiente
if ($factQuery->tieneFactura('95289')) {
    $factService->quitarFactura('95289');
}
assert($factQuery->obtenerEstado('95289') === 'pendiente');

$htmlPendiente = curlGet("{$baseUrl}/facturacion");
assert(str_contains($htmlPendiente, 'Pendiente'), "Debe mostrar badge Pendiente para confirmado sin factura");
echo "✓ Confirmado sin factura muestra 'Facturación: Pendiente'.\n";

// Caso B: Confirmado con factura -> Facturación: Facturado
$pdfFile = tempnam(sys_get_temp_dir(), 'test_fac_');
file_put_contents($pdfFile, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
$resAdj = $factService->adjuntarFactura('95289', [
    'name' => 'factura_test_95289.pdf',
    'type' => 'application/pdf',
    'tmp_name' => $pdfFile,
    'error' => UPLOAD_ERR_OK,
    'size' => filesize($pdfFile)
], 'Factura de prueba para integración');
@unlink($pdfFile);
assert($resAdj['success'] === true);
assert($factQuery->tieneFactura('95289') === true);
assert($factQuery->obtenerEstado('95289') === 'facturado');

$htmlFacturado = curlGet("{$baseUrl}/facturacion");
assert(str_contains($htmlFacturado, 'Facturado'), "Debe mostrar badge Facturado para confirmado con factura");
echo "✓ Confirmado con factura muestra 'Facturación: Facturado'.\n";

// Caso C: Borrador no entra al circuito de Facturación
$pBorrador = $repoPresupuestos->getById('95288');
assert($pBorrador !== null && strtolower($pBorrador->estado) === 'borrador');
$htmlBorradores = curlGet("{$baseUrl}/facturacion");
assert(!str_contains($htmlBorradores, '#95288'), "La pantalla de Facturación NUNCA debe listar presupuestos borradores");
echo "✓ Borradores no ingresan al circuito de Facturación.\n";

// Caso D: Quitar factura -> vuelve a Pendiente
$resQuit = $factService->quitarFactura('95289');
assert($resQuit['success'] === true);
assert($factQuery->obtenerEstado('95289') === 'pendiente');

$htmlVuelvePendiente = curlGet("{$baseUrl}/facturacion");
assert(str_contains($htmlVuelvePendiente, 'Pendiente'));
echo "✓ Quitar factura regresa a 'Facturación: Pendiente'.\n";

// Caso E: Presupuesto permanece CONFIRMADO y su Cobranza intacta
$pFinal = $repoPresupuestos->getById('95289');
assert($pFinal !== null);
assert(strtolower($pFinal->estado) === 'confirmado', "Presupuesto permanece CONFIRMADO");
$goFinal = $pFinal->getGestionOperativa();
$cobranzaFinal = $goFinal->getEstadoCobranza($pFinal->getTotalPresupuesto());
assert(!empty($cobranzaFinal), "Cobranza permanece intacta");
echo "✓ El presupuesto permanece CONFIRMADO y su gestión de cobranza permanece intacta.\n";

// Caso F: En Facturación la fecha es visible y no muestra números seriales
$htmlFacturacion = curlGet("{$baseUrl}/facturacion");
assert(!str_contains($htmlFacturacion, '46034'), "Facturación no debe mostrar el serial 46034");
assert(!str_contains($htmlFacturacion, '46032'), "Facturación no debe mostrar el serial 46032");
assert(str_contains($htmlFacturacion, '10/01/2026') || str_contains($htmlFacturacion, '12/01/2026'), "Facturación debe mostrar fechas normalizadas DD/MM/YYYY");
echo "✓ Pantalla de Facturación muestra fechas normalizadas y no seriales de Excel.\n";

@unlink($cookieFile);

echo "\n=======================================================\n";
echo "✓✓✓ TODOS LOS TESTS DE INTEGRACIÓN PASARON AL 100% ✓✓✓\n";
echo "=======================================================\n";
