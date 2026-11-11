<?php

declare(strict_types=1);

echo "=== INICIANDO HTTP INTEGRATION TESTS GESTIÓN OPERATIVA Y SEGURIDAD ===\n\n";

$baseUrl = 'http://localhost:8000';

$cookieFile = sys_get_temp_dir() . '/cookie_test_operativa_' . bin2hex(random_bytes(4)) . '.txt';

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

    $headers = [];
    if ($asJson) {
        $headers[] = 'Accept: application/json';
    }

    if ($postData !== null) {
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

// Pre-autenticar como admin
$resLogin = httpReq("{$baseUrl}/login", 'POST', ['usuario' => 'admin', 'password' => 'admin1234'], $cookieFile, asJson: true);
assert($resLogin['status'] === 200, "Login debe ser 200");

function httpPost(string $url, array $data): array {
    global $cookieFile;
    return httpReq($url, 'POST', $data, $cookieFile, asJson: true);
}

function httpGet(string $url): array {
    global $cookieFile;
    return httpReq($url, 'GET', null, $cookieFile);
}


// 1. SEGURIDAD: Intentar gestión de cobranza en presupuesto BORRADOR (#95292) -> Debe ser 403
echo "1. Verificando bloqueo de cobranza en borrador (#95292)...\n";
$resBorrador = httpPost("{$baseUrl}/presupuestos/95292?action=operativa_cobro", [
    'concepto' => 'anticipo',
    'importe' => 1000.00
]);
echo "Status recibido: {$resBorrador['status']}\n";
assert($resBorrador['status'] === 403, "Debe rechazar operativa en borrador con 403");
echo "✓ Cobranza bloqueada en borrador (403 Forbidden).\n";

// 2. SEGURIDAD: Intentar modificar items de presupuesto CONFIRMADO (#95289) con save -> Debe ser 403
echo "\n2. Verificando bloqueo de guardado de items en confirmado (#95289)...\n";
$resSaveConfirmado = httpPost("{$baseUrl}/presupuestos/95289?action=save", [
    'tipologias' => []
]);
echo "Status recibido: {$resSaveConfirmado['status']}\n";
assert($resSaveConfirmado['status'] === 403, "Debe rechazar edición técnica en confirmado con 403");
echo "✓ Edición técnica bloqueada en presupuesto confirmado (403 Forbidden).\n";

// 3. REGISTRO DE COBRO EN CONFIRMADO (#95289)
echo "\n3. Registrando cobro manual en presupuesto confirmado (#95289)...\n";
// Primero sobrepago absurdo
$resSobrepago = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_cobro", [
    'concepto' => 'anticipo',
    'importe' => 999999999.00
]);
echo "Status sobrepago: {$resSobrepago['status']}\n";
assert($resSobrepago['status'] === 400, "Debe rechazar sobrepago con 400");
echo "✓ Sobrepago rechazado correctamente por validación de saldo.\n";

// Cobro válido de prueba: $ 500.000
$resCobroOk = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_cobro", [
    'concepto' => 'anticipo',
    'importe' => 500000.00,
    'fecha' => date('Y-m-d'),
    'medio_pago' => 'transferencia',
    'referencia' => 'TRF-BANCO-HTTP-TEST',
    'observacion' => 'Cobro prueba HTTP'
]);
echo "Status cobro ok: {$resCobroOk['status']}\n";
assert($resCobroOk['status'] === 200, "Debe aceptar cobro válido con 200");
$jsonCobro = $resCobroOk['json'];
assert(($jsonCobro['ok'] ?? false) === true);
$idCobroCreado = $jsonCobro['data']['cobro']['id'] ?? '';
assert(!empty($idCobroCreado), "Debe retornar ID de cobro creado");
echo "✓ Cobro registrado exitosamente (ID: {$idCobroCreado}). Total cobrado: $ {$jsonCobro['data']['total_cobrado']}\n";

// 4. VERIFICACIÓN DE VISTAS (HTML) Y AUSENCIA DE FUNCIONALIDADES DESCARTADAS
echo "\n4. Verificando renderizado en plantillas HTML...\n";
$resEditorConfirmado = httpGet("{$baseUrl}/presupuestos/95289");
assert(str_contains($resEditorConfirmado['body'], 'Gestión de Cobranza'), "El editor de confirmado debe incluir Gestión de Cobranza");
assert(!str_contains($resEditorConfirmado['body'], 'FACTURACIÓN'), "El editor NO debe contener bloque de Facturación");
assert(!str_contains($resEditorConfirmado['body'], 'Despacho y Entrega'), "El editor NO debe contener bloque de Entrega");
assert(!str_contains($resEditorConfirmado['body'], 'Estado comercial:'), "El editor NO debe contener label de Estado comercial");
echo "✓ Editor #95289 incluye Gestión de Cobranza y no contiene Facturación, Entrega ni Estado comercial.\n";

$resEditorBorrador = httpGet("{$baseUrl}/presupuestos/95292");
assert(!str_contains($resEditorBorrador['body'], 'Gestión de Cobranza'), "El editor de borrador NO debe incluir Gestión de Cobranza");
echo "✓ Editor #95292 (Borrador) no incluye la sección Gestión de Cobranza.\n";

$resIndex = httpGet("{$baseUrl}/presupuestos");
assert(str_contains($resIndex['body'], 'Cobranza:'), "El listado debe incluir indicador Cobranza");
assert(!str_contains($resIndex['body'], 'Comercial:'), "El listado NO debe incluir indicador Comercial");
assert(!str_contains($resIndex['body'], 'Factura:'), "El listado NO debe incluir indicador Factura");
assert(!str_contains($resIndex['body'], 'Entrega:'), "El listado NO debe incluir indicador Entrega");
assert(preg_match('/>\s*Ver\s*<\/a>/', $resIndex['body']) === 1, "El listado debe incluir acción Ver para confirmados");
assert(preg_match('/>\s*Editar\s*<\/a>/', $resIndex['body']) === 1, "El listado debe incluir acción Editar para borradores");
echo "✓ Listado general contiene indicador Cobranza, acciones 'Ver'/'Editar', y carece de Comercial/Factura/Entrega.\n";

// 5. LIMPIEZA DE COBRO DE PRUEBA
echo "\n5. Eliminando cobro de prueba...\n";
$resDelCobro = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_eliminar_cobro", [
    'id_cobro' => $idCobroCreado
]);
assert($resDelCobro['status'] === 200, "Eliminar cobro debe responder 200");
assert(($resDelCobro['json']['ok'] ?? false) === true);
echo "✓ Cobro de prueba eliminado exitosamente.\n";

echo "\n============================================\n";
echo "✓✓✓ TODOS LOS TESTS HTTP PASARON AL 100% ✓✓✓\n";
echo "============================================\n";
