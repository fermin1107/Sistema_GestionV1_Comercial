<?php

declare(strict_types=1);

echo "=== TEST: RUTAS HTTP Y CONTROLADOR DE FACTURACIÓN ===\n\n";

$baseUrl = 'http://localhost:8000';

$cookieFile = sys_get_temp_dir() . '/cookie_test_facturacion_' . bin2hex(random_bytes(4)) . '.txt';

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

function httpGet(string $url): array {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    unset($ch);
    return ['status' => $status, 'body' => (string)$res, 'content_type' => $contentType];
}

function httpPostMultipart(string $url, array $fields, array $files): array {
    global $cookieFile;
    $ch = curl_init($url);
    $postFields = $fields;
    foreach ($files as $name => $file) {
        $postFields[$name] = new CURLFile($file['path'], $file['type'], $file['name']);
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerLocation = '';
    unset($ch);
    return ['status' => $status, 'body' => (string)$res];
}

function httpPost(string $url, array $data = []): array {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    return ['status' => $status, 'body' => (string)$res];
}

// 1. LISTADO PRINCIPAL /facturacion
echo "1. Probando GET /facturacion...\n";
$resIndex = httpGet("{$baseUrl}/facturacion");
assert($resIndex['status'] === 200, "GET /facturacion debe responder 200 OK");
assert(str_contains($resIndex['body'], 'Facturación'), "Debe incluir el título Facturación");
assert(stripos($resIndex['body'], 'Pendientes de facturar') !== false, "Debe incluir KPI Pendientes");
assert(str_contains($resIndex['body'], 'Facturados'), "Debe incluir KPI Facturados");
assert(str_contains($resIndex['body'], 'tab=pendientes'), "Debe contener tab pendientes");
assert(str_contains($resIndex['body'], 'tab=facturados'), "Debe contener tab facturados");
assert(str_contains($resIndex['body'], 'tab=todos'), "Debe contener tab todos");
echo "✓ Pantalla principal responde HTTP 200 y renderiza KPIs y tabs.\n";

// 2. TABS
echo "\n2. Probando filtros por tabs (?tab=facturados, ?tab=todos)...\n";
$resTabFacturados = httpGet("{$baseUrl}/facturacion?tab=facturados");
assert($resTabFacturados['status'] === 200);

$resTabTodos = httpGet("{$baseUrl}/facturacion?tab=todos");
assert($resTabTodos['status'] === 200);
echo "✓ Navegación por tabs responde correctamente con HTTP 200.\n";

// 3. DETALLE DE PRESUPUESTO CONFIRMADO
echo "\n3. Probando GET /facturacion/{presupuesto_id}...\n";
$targetId = '95289';
$resDetalle = httpGet("{$baseUrl}/facturacion/{$targetId}");
assert($resDetalle['status'] === 200, "GET detalle debe responder 200 OK para un presupuesto confirmado");
assert(str_contains($resDetalle['body'], "Presupuesto #{$targetId}"), "Debe contener el número de presupuesto");
assert(str_contains($resDetalle['body'], 'Adjuntar Factura') || str_contains($resDetalle['body'], 'Factura Asociada'), "Debe mostrar sección de factura");
echo "✓ Detalle de facturación responde HTTP 200.\n";

// 4. PRESUPUESTO INEXISTENTE O NO CONFIRMADO RESPONDE 404
echo "\n4. Probando presupuesto inexistente o inválido...\n";
$res404 = httpGet("{$baseUrl}/facturacion/presupuesto_fake_99999");
assert($res404['status'] === 404, "Presupuesto inexistente debe responder 404");
echo "✓ Presupuesto inexistente responde HTTP 404 Not Found.\n";

// 5. POST ADJUNTAR ARCHIVO INVÁLIDO (NO PDF)
echo "\n5. Probando rechazo de archivo no PDF vía POST...\n";
$txtFile = tempnam(sys_get_temp_dir(), 'test_fake_');
file_put_contents($txtFile, "Contenido no PDF");
$resRechazo = httpPostMultipart("{$baseUrl}/facturacion/{$targetId}/adjuntar", ['observacion' => 'Test'], [
    'archivo_factura' => ['path' => $txtFile, 'type' => 'text/plain', 'name' => 'documento.txt']
]);
@unlink($txtFile);
// Puede redirigir (302) seteando sesión con error o retornar 422
assert($resRechazo['status'] === 302 || $resRechazo['status'] === 422);
echo "✓ Archivo no PDF rechazado adecuadamente.\n";

// 6. POST ADJUNTAR PDF VÁLIDO
echo "\n6. Probando adjuntar PDF válido vía POST...\n";
$pdfFile = tempnam(sys_get_temp_dir(), 'test_real_');
file_put_contents($pdfFile, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
$resAdjuntar = httpPostMultipart("{$baseUrl}/facturacion/{$targetId}/adjuntar", [
    'observacion' => 'Factura A N° 0001-00045892'
], [
    'archivo_factura' => ['path' => $pdfFile, 'type' => 'application/pdf', 'name' => 'Factura-Oficial.pdf']
]);
@unlink($pdfFile);
assert($resAdjuntar['status'] === 302 || $resAdjuntar['status'] === 200, "Adjuntar debe procesar y redirigir");

// Verificar que ahora figura como FACTURADO en el detalle
$resDetallePost = httpGet("{$baseUrl}/facturacion/{$targetId}");
assert(str_contains($resDetallePost['body'], 'FACTURADO'), "El estado debe mostrar FACTURADO");
assert(str_contains($resDetallePost['body'], 'Factura-Oficial.pdf'), "Debe mostrar el nombre original");
echo "✓ PDF válido adjuntado y estado actualizado automáticamente a FACTURADO.\n";

// 7. VER Y DESCARGAR ARCHIVO PDF SERVIDO CONTROLADAMENTE
echo "\n7. Probando servicio controlado de archivo PDF (/facturacion/{id}/archivo)...\n";
$resVer = httpGet("{$baseUrl}/facturacion/{$targetId}/archivo");
assert($resVer['status'] === 200, "Servicio de archivo debe responder 200 OK");
assert(str_contains($resVer['content_type'], 'application/pdf'), "Content-Type debe ser application/pdf");
assert(str_starts_with($resVer['body'], '%PDF'), "El contenido servido debe comenzar con los magic bytes %PDF");
echo "✓ Visualización de archivo servida de forma segura con headers correctos.\n";

$resDescargar = httpGet("{$baseUrl}/facturacion/{$targetId}/archivo?descargar=1");
assert($resDescargar['status'] === 200, "Descarga de archivo debe responder 200 OK");
assert(str_contains($resDescargar['content_type'], 'application/pdf'));
echo "✓ Descarga de archivo servida con HTTP 200.\n";

// 8. REEMPLAZAR FACTURA
echo "\n8. Probando reemplazo de factura (/facturacion/{id}/reemplazar)...\n";
$pdfReemplazo = tempnam(sys_get_temp_dir(), 'test_reemplazo_');
file_put_contents($pdfReemplazo, "%PDF-1.5\nContenido reemplazado\n%%EOF");
$resReemplazar = httpPostMultipart("{$baseUrl}/facturacion/{$targetId}/reemplazar", [
    'observacion' => 'Reemplazo con CAI actualizado'
], [
    'archivo_factura' => ['path' => $pdfReemplazo, 'type' => 'application/pdf', 'name' => 'Factura-Rectificada.pdf']
]);
@unlink($pdfReemplazo);
assert($resReemplazar['status'] === 302 || $resReemplazar['status'] === 200);

$resDetalleReemplazado = httpGet("{$baseUrl}/facturacion/{$targetId}");
assert(str_contains($resDetalleReemplazado['body'], 'Factura-Rectificada.pdf'), "Debe mostrar el nuevo nombre");
echo "✓ Factura reemplazada exitosamente.\n";

// 9. QUITAR FACTURA
echo "\n9. Probando quitar factura (/facturacion/{id}/quitar)...\n";
$resQuitar = httpPost("{$baseUrl}/facturacion/{$targetId}/quitar");
assert($resQuitar['status'] === 302 || $resQuitar['status'] === 200);

$resDetalleQuitar = httpGet("{$baseUrl}/facturacion/{$targetId}");
assert(str_contains($resDetalleQuitar['body'], 'PENDIENTE'), "Debe volver automáticamente al estado PENDIENTE");
echo "✓ Factura eliminada correctamente, presupuesto vuelve a PENDIENTE.\n";

// 10. PREVENCIÓN DE DIRECTORY TRAVERSAL EN RUTA DE ARCHIVO
echo "\n10. Probando prevención de Directory Traversal en endpoint de archivo...\n";
$resTraversal = httpGet("{$baseUrl}/facturacion/..%2f..%2f..%2fconfig/archivo");
assert($resTraversal['status'] === 404 || $resTraversal['status'] === 400, "Debe rechazar directory traversal");
echo "✓ Intento de Directory Traversal bloqueado correctamente.\n";

// 11. ASSETS MODULARES DE FACTURACIÓN
echo "\n11. Probando entrega de assets modulares de Facturación...\n";
$resCss = httpGet("{$baseUrl}/module-assets/Facturacion/css/facturacion.css");
assert($resCss['status'] === 200, "CSS de Facturación debe responder 200 OK");
assert(str_contains($resCss['body'], 'facturacion-kpi-grid'), "Debe contener clases de Facturación");

$resJs = httpGet("{$baseUrl}/module-assets/Facturacion/js/facturacion.js");
assert($resJs['status'] === 200, "JS de Facturación debe responder 200 OK");
echo "✓ Assets /module-assets/Facturacion/css/ y js/ servidos con HTTP 200.\n";

echo "\n=======================================================\n";
echo "✓✓✓ TODOS LOS TESTS HTTP DE FACTURACIÓN PASARON AL 100% ✓✓✓\n";
echo "=======================================================\n";
