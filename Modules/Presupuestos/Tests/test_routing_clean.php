<?php

declare(strict_types=1);

$urls = [
    '/' => 200,
    '/presupuestos' => 200,
    '/presupuestos/332' => 200,
    '/presupuestos/332/preview' => 200,
    '/presupuestos/95288' => 200,
    '/presupuestos/importar' => 200,
    '/presupuestos/diagnostico' => 200,
    '/module-assets/Presupuestos/css/presupuestos.css' => 200,
    '/module-assets/Presupuestos/js/presupuestos.js' => 200,
];

echo "=== VERIFICANDO RUTAS LIMPIAS DEL FRONT CONTROLLER ===\n";

$allOk = true;

foreach ($urls as $path => $expectedCode) {
    $url = 'http://localhost:8000' . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    $isOk = ($code === $expectedCode);
    if (!$isOk) {
        $allOk = false;
    }

    echo sprintf("Ruta: %-50s => HTTP %d [%s]\n", $path, $code, $isOk ? 'OK' : 'FALLÓ');
}

// Probar una ruta 404
$url404 = 'http://localhost:8000/ruta-inexistente-12345';
$ch = curl_init($url404);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
unset($ch);
echo sprintf("Ruta: %-50s => HTTP %d [%s]\n", '/ruta-inexistente-12345', $code, $code === 404 ? 'OK' : 'FALLÓ');

if ($allOk && $code === 404) {
    echo "\n✓✓✓ TODAS LAS RUTAS LIMPIAS RESPONDEN CORRECTAMENTE ✓✓✓\n";
} else {
    echo "\n✗ AL MENOS UNA RUTA NO RESPONDIÓ COMO SE ESPERABA ✗\n";
    exit(1);
}
