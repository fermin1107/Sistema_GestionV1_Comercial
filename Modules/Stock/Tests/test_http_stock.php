<?php

declare(strict_types=1);

/**
 * Test E2E HTTP para el módulo Pañol / Stock en MuranoV2.
 * Verifica autenticación, navegación del sidebar, vistas HTML, endpoints API y mutaciones.
 */

$baseUrl = 'http://localhost:8000';
$cookieFile = sys_get_temp_dir() . '/cookie_stock_test_' . uniqid() . '.txt';

function httpReq(string $url, string $method = 'GET', array $data = [], ?string $cookieFile = null, bool $asJson = false): array {
    $ch = curl_init();
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
    ];

    if ($cookieFile !== null) {
        $opts[CURLOPT_COOKIEJAR] = $cookieFile;
        $opts[CURLOPT_COOKIEFILE] = $cookieFile;
    }

    $headers = [];
    if ($asJson) {
        $headers[] = 'Accept: application/json';
    }

    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        if ($asJson) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($data);
        } else {
            $opts[CURLOPT_POSTFIELDS] = http_build_query($data);
        }
    }

    if (!empty($headers)) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }

    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    unset($ch);

    $headerStr = substr((string)$response, 0, $headerSize);
    $body = substr((string)$response, $headerSize);

    return [
        'code'    => $httpCode,
        'headers' => $headerStr,
        'body'    => $body,
    ];
}

$passed = 0;
$failed = 0;

function assertHttp(bool $condition, string $description): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$description}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$description}\n";
        $failed++;
    }
}

echo "\n=======================================================\n";
echo " TEST E2E HTTP: MÓDULO PAÑOL / STOCK (MURANOV2)\n";
echo "=======================================================\n\n";

// 1. LOGIN COMO ADMIN
echo "1. Autenticación como Administrador...\n";
$loginRes = httpReq("{$baseUrl}/login", 'POST', [
    'usuario'  => 'admin',
    'password' => 'admin1234',
], $cookieFile);

assertHttp($loginRes['code'] === 302 || $loginRes['code'] === 200, "Login exitoso (HTTP {$loginRes['code']})");

// 2. GET /stock
echo "\n2. Solicitando GET /stock...\n";
$stockRes = httpReq("{$baseUrl}/stock", 'GET', [], $cookieFile);
assertHttp($stockRes['code'] === 200, "Respuesta HTTP 200 OK");
assertHttp(str_contains($stockRes['body'], 'Pañol / Stock'), "Contiene título principal 'Pañol / Stock'");
assertHttp(str_contains($stockRes['body'], 'Control de materiales, accesorios e insumos del taller'), "Contiene subtítulo orientativo");
assertHttp(str_contains($stockRes['body'], 'Valoración Pañol') || str_contains($stockRes['body'], 'Pendiente (Costo'), "Contiene KPI de Valoración Pañol (Pendiente de compras)");
assertHttp(str_contains($stockRes['body'], 'modalMovimientoStock'), "Contiene modal de movimientos");
assertHttp(str_contains($stockRes['body'], 'modalConfigurarStock'), "Contiene modal de configuración");

// 3. VERIFICAR SIDEBAR Y DESAPARICIÓN DE BADGE 'PRÓX.'
echo "\n3. Verificando renderizado del Sidebar...\n";
$posStock = strpos($stockRes['body'], '/stock" class="nav-link');
assertHttp($posStock !== false, "Sidebar contiene enlace descubierto a /stock");
assertHttp(str_contains($stockRes['body'], 'nav-link active'), "El enlace de Pañol / Stock tiene clase 'active'");
if ($posStock !== false) {
    $corteSidebar = substr($stockRes['body'], $posStock, 300);
    assertHttp(!str_contains($corteSidebar, 'PRÓX.'), "Badge 'PRÓX.' eliminado automáticamente al activarse el módulo");
} else {
    assertHttp(false, "No se localizó /stock en el HTML");
}

// 4. API DE ARTÍCULOS PARA AUTOCOMPLETADO
echo "\n4. Probando API Autocompletado /stock/api/articulos...\n";
$apiRes = httpReq("{$baseUrl}/stock/api/articulos?q=m", 'GET', [], $cookieFile, asJson: true);
assertHttp($apiRes['code'] === 200, "API responde 200 OK");
$apiData = json_decode($apiRes['body'], true);
assertHttp(isset($apiData['ok']) && $apiData['ok'] === true, "Respuesta JSON válida con ok: true");
assertHttp(is_array($apiData['resultados']), "Resultados es un array de sugerencias");

$articuloIdParaPrueba = null;
if (!empty($apiData['resultados'])) {
    $articuloIdParaPrueba = $apiData['resultados'][0]['id'];
} else {
    // Si la búsqueda 'm' no trajo resultados, intentar con vacio para traer todos
    $apiAll = httpReq("{$baseUrl}/stock/api/articulos", 'GET', [], $cookieFile, asJson: true);
    $apiAllData = json_decode($apiAll['body'], true);
    if (!empty($apiAllData['resultados'])) {
        $articuloIdParaPrueba = $apiAllData['resultados'][0]['id'];
    }
}

assertHttp(!empty($articuloIdParaPrueba), "Identificador de artículo maestro obtenido: {$articuloIdParaPrueba}");

// 5. CONFIGURAR STOCK
echo "\n5. Configurando stock para artículo ({$articuloIdParaPrueba})...\n";
$cfgRes = httpReq("{$baseUrl}/stock/configurar", 'POST', [
    'articulo_id'   => $articuloIdParaPrueba,
    'unidad_stock'  => 'barra',
    'stock_minimo'  => 10,
    'ubicacion'     => 'A-01',
    'stock_inicial' => 25,
], $cookieFile, asJson: true);

assertHttp($cfgRes['code'] === 200, "Configuración respondida exitosamente (200 OK)");
$cfgData = json_decode($cfgRes['body'], true);
assertHttp(isset($cfgData['success']) && $cfgData['success'] === true, "Retornó success: true");
$itemStockId = $cfgData['item']['id'] ?? null;
assertHttp(!empty($itemStockId), "ID generado de ItemStock: {$itemStockId}");
$stockPrevio = (float)($cfgData['item']['stock_actual'] ?? 0.0);

// 6. REGISTRAR MOVIMIENTO: EGRESO
echo "\n6. Registrando egreso de stock (-5 barras)...\n";
$movRes = httpReq("{$baseUrl}/stock/movimiento", 'POST', [
    'item_stock_id'    => $itemStockId,
    'tipo'             => 'EGRESO',
    'cantidad'         => 5,
    'motivo'           => 'Entrega para taller corte',
    'referencia_tipo'  => 'presupuesto',
    'referencia_id'    => '95288',
    'referencia_texto' => 'Obra UCES',
], $cookieFile, asJson: true);

assertHttp($movRes['code'] === 200, "Movimiento respondido exitosamente (200 OK)");
$movData = json_decode($movRes['body'], true);
assertHttp(isset($movData['success']) && $movData['success'] === true, "Egreso registrado con success: true");
$stockEsperado = $stockPrevio - 5.0;
assertHttp((float)($movData['item']['stock_actual'] ?? 0.0) === $stockEsperado, "Stock resultante actualizado correctamente ({$stockEsperado} barras)");

// 7. CONSULTAR FICHA INDIVIDUAL Y KARDEX
echo "\n7. Consultando ficha individual y Kardex (/stock/item/{$itemStockId})...\n";
$kardexRes = httpReq("{$baseUrl}/stock/item/{$itemStockId}", 'GET', [], $cookieFile);
assertHttp($kardexRes['code'] === 200, "Kardex HTTP 200 OK");
assertHttp(str_contains($kardexRes['body'], 'Libro de Movimientos (Kardex)'), "Contiene título del Libro de Movimientos");
assertHttp(str_contains($kardexRes['body'], 'Entrega para taller corte'), "Kardex muestra el egreso con su motivo");
assertHttp(str_contains($kardexRes['body'], 'Obra UCES'), "Kardex muestra la referencia comercial UCES");
assertHttp(str_contains($kardexRes['body'], '+25,00') || str_contains($kardexRes['body'], '+25'), "Muestra ingreso inicial con signo positivo");
assertHttp(str_contains($kardexRes['body'], '-5,00') || str_contains($kardexRes['body'], '-5'), "Muestra egreso con signo negativo");

// 8. FILTROS Y ESTADO CRÍTICO
echo "\n8. Probando filtros y acceso directo a críticos (/stock?estado=critico)...\n";
$critRes = httpReq("{$baseUrl}/stock?estado=critico", 'GET', [], $cookieFile);
assertHttp($critRes['code'] === 200, "Filtro de críticos HTTP 200 OK");
assertHttp(str_contains($critRes['body'], 'Reposición Crítica'), "Filtro de reposición crítica activo");

// Limpiar cookie temporal
if (file_exists($cookieFile)) {
    unlink($cookieFile);
}

echo "\n=======================================================\n";
echo " RESUMEN E2E: {$passed} PASARON, {$failed} FALLARON\n";
echo "=======================================================\n";

exit($failed === 0 ? 0 : 1);
