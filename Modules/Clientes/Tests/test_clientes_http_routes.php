<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';
require_once dirname(__DIR__, 3) . '/Core/Support/helpers.php';
require_once dirname(__DIR__, 3) . '/tests/TestStorage.php';

use App\Tests\TestStorage;

$testStorage = TestStorage::init('clientes_http_routes');
$baseUrl = TestStorage::resolveBaseUrl();
$cookieFile = $testStorage->createCookieFile();

function httpGet(string $url): array {
    global $cookieFile;
    return httpReq($url, 'GET', null, $cookieFile);
}

function httpPostJson(string $url, array $data): array {
    global $cookieFile;
    return httpReq($url, 'POST', $data, $cookieFile, asJson: true);
}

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

    global $testStorage;
    $allHeaders = $testStorage->getHttpHeaders($headers);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);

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

// Autenticar previamente con httpReq
$resLogin = httpReq("{$baseUrl}/login", 'POST', ['usuario' => 'admin', 'password' => 'admin1234'], $cookieFile, asJson: true);
assert($resLogin['status'] === 200, "Login debe ser exitoso");

// 1. LISTADO GENERAL
echo "1. Probando GET /clientes...\n";
$resList = httpGet("{$baseUrl}/clientes");
if ($resList['status'] !== 200) {
    echo "STATUS: " . $resList['status'] . "\n";
    echo "BODY: " . substr($resList['body'], 0, 500) . "\n";
}
assert($resList['status'] === 200, "GET /clientes debe responder 200");
assert(str_contains($resList['body'], 'Clientes'), "La página debe contener el título Clientes");
assert(str_contains($resList['body'], 'Total Clientes'), "Debe incluir las KPI cards");
echo "✓ Listado responde HTTP 200 y renderiza correctamente.\n";

// 2. FORMULARIO DE ALTA
echo "\n2. Probando GET /clientes/nuevo...\n";
$resNuevo = httpGet("{$baseUrl}/clientes/nuevo");
assert($resNuevo['status'] === 200, "GET /clientes/nuevo debe responder 200");
assert(str_contains($resNuevo['body'], 'Nuevo Cliente'), "Debe mostrar el título Nuevo Cliente");
assert(str_contains($resNuevo['body'], 'nombre_razon_social'), "Debe incluir el campo nombre_razon_social");
echo "✓ Formulario de alta responde HTTP 200.\n";

// 3. POST ALTA CLIENTE
echo "\n3. Probando POST /clientes/nuevo...\n";
$randomCuit = '30-' . mt_rand(10000000, 99999999) . '-4';
$resAlta = httpPostJson("{$baseUrl}/clientes/nuevo", [
    'nombre_razon_social' => 'Constructora Río Bravo S.A.',
    'cuit_dni' => $randomCuit,
    'telefono' => '11-5566-7788',
    'email' => 'riobravo@constructora.com.ar',
    'direccion' => 'Av. del Libertador 5500',
    'contacto' => 'Ing. Suárez'
]);
assert($resAlta['status'] === 201, "POST alta debe responder 201 Created");
assert(!empty($resAlta['json']['success']), "Respuesta debe ser exitosa");
$clienteId = $resAlta['json']['cliente']['id'] ?? '';
assert(!empty($clienteId), "Debe devolver el ID del cliente");
echo "✓ Cliente creado exitosamente con ID: {$clienteId} (HTTP 201).\n";

// 4. IMPEDIR DUPLICADO EXACTO DE CUIT
echo "\n4. Probando rechazo de CUIT duplicado vía POST...\n";
$resDup = httpPostJson("{$baseUrl}/clientes/nuevo", [
    'nombre_razon_social' => 'Otra Empresa Fake',
    'cuit_dni' => $randomCuit
]);
assert($resDup['status'] === 422, "Debe responder 422 Unprocessable Entity");
assert(str_contains($resDup['json']['error'] ?? '', 'Ya existe un cliente registrado'), "Mensaje debe indicar duplicado");
echo "✓ CUIT duplicado rechazado correctamente con HTTP 422.\n";

// 5. DETALLE DE CLIENTE
echo "\n5. Probando GET /clientes/{id}...\n";
$resDetalle = httpGet("{$baseUrl}/clientes/{$clienteId}");
assert($resDetalle['status'] === 200, "GET /clientes/{id} debe responder 200");
assert(str_contains($resDetalle['body'], 'Constructora Río Bravo S.A.'), "Debe contener el nombre del cliente");
assert(str_contains($resDetalle['body'], $randomCuit), "Debe contener el CUIT");
echo "✓ Ficha de detalle responde HTTP 200.\n";

// 6. FORMULARIO DE EDICIÓN
echo "\n6. Probando GET /clientes/{id}/editar...\n";
$resEditView = httpGet("{$baseUrl}/clientes/{$clienteId}/editar");
assert($resEditView['status'] === 200, "GET /clientes/{id}/editar debe responder 200");
assert(str_contains($resEditView['body'], 'Editar Constructora'), "Debe mostrar título de edición");
echo "✓ Formulario de edición responde HTTP 200.\n";

// 7. POST EDICIÓN
echo "\n7. Probando POST /clientes/{id}/editar...\n";
$resEdit = httpPostJson("{$baseUrl}/clientes/{$clienteId}/editar", [
    'nombre_razon_social' => 'Constructora Río Bravo S.A. (Actualizada)',
    'cuit_dni' => $randomCuit,
    'telefono' => '11-9988-7766',
    'email' => 'nuevo@constructora.com.ar',
    'direccion' => 'Av. del Libertador 5500, Piso 8'
]);
assert($resEdit['status'] === 200, "POST edición debe responder 200");
assert($resEdit['json']['cliente']['nombre_razon_social'] === 'Constructora Río Bravo S.A. (Actualizada)');
echo "✓ Edición procesada y confirmada exitosamente.\n";

// 8. POST CAMBIAR ESTADO Y CICLO DE VIDA ACTIVO/INACTIVO
echo "\n8. Probando POST /clientes/{id}/estado (desactivar/activar y persistencia)...\n";
// Desactivar
$resDesactivar = httpPostJson("{$baseUrl}/clientes/{$clienteId}/estado", ['activo' => false]);
assert($resDesactivar['status'] === 200, "POST desactivar debe responder 200");
assert($resDesactivar['json']['activo'] === false, "Debe quedar inactivo en respuesta");

// Verificar repository físico en MySQL (sin escribir en JSON)
$jsonFile = storage_path('clientes/cliente_' . $clienteId . '.json');
assert(!file_exists($jsonFile), "No debe escribirse archivo JSON (dual-write prohibido)");
$stmtCheck = \App\Core\Database\Connection::getPdo()->prepare('SELECT activo FROM clientes WHERE id = :id');
$stmtCheck->execute(['id' => (int)$clienteId]);
assert((int)$stmtCheck->fetchColumn() === 0, "MySQL debe persistir activo = 0");

// GET detalle muestra INACTIVO
$resDetalleInactivo = httpGet("{$baseUrl}/clientes/{$clienteId}");
assert($resDetalleInactivo['status'] === 200, "GET detalle inactivo debe responder 200");
assert(str_contains($resDetalleInactivo['body'], 'badge-cliente-inactivo'), "Detalle debe mostrar badge INACTIVO");
assert(str_contains($resDetalleInactivo['body'], 'Activar'), "Detalle debe ofrecer botón Activar");

// GET listado muestra Inactivos
$resListInactivos = httpGet("{$baseUrl}/clientes?estado=inactivos");
assert($resListInactivos['status'] === 200, "GET listado inactivos debe responder 200");
assert(str_contains($resListInactivos['body'], (string)$clienteId), "Cliente debe figurar en pestaña Inactivos");
echo "✓ Desactivación exitosa: persistencia MySQL confirmada, GET detalle muestra INACTIVO y listado lo incluye en Inactivos.\n";

// Activar nuevamente
$resActivar = httpPostJson("{$baseUrl}/clientes/{$clienteId}/estado", ['activo' => true]);
assert($resActivar['status'] === 200, "POST activar debe responder 200");
assert($resActivar['json']['activo'] === true, "Debe quedar activo en respuesta");

// Verificar repository físico en MySQL
$stmtCheck->execute(['id' => (int)$clienteId]);
assert((int)$stmtCheck->fetchColumn() === 1, "MySQL debe persistir activo = 1");

// GET detalle muestra ACTIVO
$resDetalleActivo = httpGet("{$baseUrl}/clientes/{$clienteId}");
assert($resDetalleActivo['status'] === 200, "GET detalle activo debe responder 200");
assert(str_contains($resDetalleActivo['body'], 'badge-cliente-activo'), "Detalle debe mostrar badge ACTIVO");
assert(str_contains($resDetalleActivo['body'], 'Desactivar'), "Detalle debe ofrecer botón Desactivar");
echo "✓ Activación exitosa: persistencia MySQL confirmada, GET detalle muestra ACTIVO y botón Desactivar.\n";

// 9. CLIENTE INEXISTENTE DEBE RESPONDER 404
echo "\n9. Probando cliente inexistente...\n";
$res404 = httpGet("{$baseUrl}/clientes/cli_inexistente_99999");
assert($res404['status'] === 404, "Cliente inexistente debe retornar 404");
echo "✓ Cliente inexistente responde 404 Not Found.\n";

// 10. ASSETS ESTÁTICOS EXCLUSIVOS DEL MÓDULO
echo "\n10. Probando servicio seguro de assets del módulo...\n";
$resCss = httpGet("{$baseUrl}/module-assets/Clientes/css/clientes.css");
assert($resCss['status'] === 200, "CSS del módulo debe responder 200");
assert(str_contains($resCss['body'], 'clientes-header-row'), "El contenido debe ser el CSS de Clientes");

$resJs = httpGet("{$baseUrl}/module-assets/Clientes/js/clientes.js");
assert($resJs['status'] === 200, "JS del módulo debe responder 200");
echo "✓ Assets /module-assets/Clientes/css/ y js/ servidos con HTTP 200.\n";

// Limpieza de datos de prueba en MySQL
\App\Core\Database\Connection::getPdo()->prepare('DELETE FROM clientes WHERE id = :id')->execute(['id' => (int)$clienteId]);
echo "\n✓ Limpieza de datos de prueba completada.\n";

echo "\n=======================================================\n";
echo "✓✓✓ TODOS LOS TESTS HTTP DE CLIENTES PASARON AL 100% ✓✓✓\n";
echo "=======================================================\n";
