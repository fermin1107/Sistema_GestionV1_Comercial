<?php

declare(strict_types=1);

/**
 * Test Funcional Completo de Operaciones vía Front Controller
 *
 * Prueba:
 * 1. Guardar cambios en borrador (/presupuestos/{id}?action=save)
 * 2. Eliminar ítem en borrador (/presupuestos/{id}?action=save&delete_idx=0)
 * 3. Restaurar ítem en borrador (/presupuestos/{id}?action=save&restore_idx=0)
 * 4. Revertir ítem a importado (/presupuestos/{id}?action=save&revert_idx=0)
 * 5. Restaurar presupuesto completo (/presupuestos/{id}?action=restore)
 * 6. Registrar cobro en confirmado (/presupuestos/{id}?action=operativa_cobro)
 * 7. Cobrar saldo en confirmado (/presupuestos/{id}?action=operativa_cobro)
 * 8. Eliminar cobros en confirmado (/presupuestos/{id}?action=operativa_eliminar_cobro)
 */

$baseUrl = 'http://localhost:8000';
$cookieFile = sys_get_temp_dir() . '/cookie_test_func_' . bin2hex(random_bytes(4)) . '.txt';

function httpPost(string $url, array $data): array {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    $json = json_decode((string)$body, true) ?? [];
    return ['status' => $status, 'json' => $json, 'raw' => $body];
}

// Pre-autenticar como admin
$resLogin = httpPost("{$baseUrl}/login", ['usuario' => 'admin', 'password' => 'admin1234']);
assert($resLogin['status'] === 200, "Login admin falló con status {$resLogin['status']}");

echo "=== INICIO DE PRUEBAS FUNCIONALES COMPLETAS VÍA FRONT CONTROLLER ===\n\n";

// 1. GUARDAR CAMBIOS EN BORRADOR (#332)
echo "1. Probando GUARDAR en borrador #332...\n";
$resSave = httpPost("{$baseUrl}/presupuestos/332?action=save", [
    'tipologias' => [
        [
            'id' => '1',
            'codigo' => 'V1',
            'ancho' => 1550,
            'alto' => 1250,
            'linea' => 'Módena',
            'color' => 'Blanco',
            'vidrio' => 'DVH 4/12/4',
            'subtotal' => 250000.00
        ]
    ]
]);
assert($resSave['status'] === 200, "Guardar debe responder 200");
assert(($resSave['json']['ok'] ?? false) === true, "Respuesta debe tener ok=true");
echo "✓ Guardado exitoso (HTTP 200).\n";

// 2. ELIMINAR Y RESTAURAR ÍTEM EN BORRADOR (#332)
echo "\n2. Probando ELIMINAR ÍTEM en borrador #332...\n";
$resDelItem = httpPost("{$baseUrl}/presupuestos/332?action=save&delete_idx=0", []);
assert($resDelItem['status'] === 200, "Eliminar ítem debe responder 200");
assert(($resDelItem['json']['ok'] ?? false) === true, "Respuesta debe tener ok=true");
echo "✓ Ítem eliminado exitosamente (HTTP 200).\n";

echo "\n3. Probando RESTAURAR ÍTEM en borrador #332...\n";
$resRestoreItem = httpPost("{$baseUrl}/presupuestos/332?action=save&restore_idx=0", []);
assert($resRestoreItem['status'] === 200, "Restaurar ítem debe responder 200");
assert(($resRestoreItem['json']['ok'] ?? false) === true, "Respuesta debe tener ok=true");
echo "✓ Ítem restaurado exitosamente (HTTP 200).\n";

// 4. REVERTIR ÍTEM EN BORRADOR (#332)
echo "\n4. Probando REVERTIR ÍTEM a valores originales en #332...\n";
$resRevertItem = httpPost("{$baseUrl}/presupuestos/332?action=save&revert_idx=0", []);
assert($resRevertItem['status'] === 200, "Revertir ítem debe responder 200");
assert(($resRevertItem['json']['ok'] ?? false) === true, "Respuesta debe tener ok=true");
echo "✓ Ítem revertido exitosamente (HTTP 200).\n";

// 5. RESTAURAR VALORES ORIGINALES EN BORRADOR (#332)
echo "\n5. Probando RESTAURAR a valores importados en #332...\n";
$resRestore = httpPost("{$baseUrl}/presupuestos/332?action=restore", []);
assert($resRestore['status'] === 200, "Restaurar debe responder 200");
assert(($resRestore['json']['ok'] ?? false) === true, "Respuesta debe tener ok=true");
echo "✓ Presupuesto restaurado a importado exitosamente (HTTP 200).\n";

// 6. REGISTRAR COBRO EN CONFIRMADO (#95289)
echo "\n6. Probando REGISTRAR COBRO en confirmado #95289...\n";
$resCobro = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_cobro", [
    'concepto' => 'anticipo',
    'importe' => 1500000.00,
    'fecha' => date('Y-m-d'),
    'medio_pago' => 'transferencia',
    'referencia' => 'TEST-ROUTING-01',
    'observacion' => 'Cobro prueba Front Controller'
]);
assert($resCobro['status'] === 200, "Registrar cobro debe responder 200");
assert(($resCobro['json']['ok'] ?? false) === true, "Cobro debe ser exitoso");
$cobroId = $resCobro['json']['data']['cobro']['id'] ?? '';
assert(!empty($cobroId), "Debe devolver ID del cobro creado");
echo "✓ Cobro registrado con ID: {$cobroId} (HTTP 200).\n";

// 7. COBRAR SALDO RESTANTE EN CONFIRMADO (#95289)
$saldoRestante = (float)($resCobro['json']['data']['saldo_pendiente'] ?? 0.0);
echo "\n7. Probando COBRAR SALDO ($ " . number_format($saldoRestante, 2, ',', '.') . ") en #95289...\n";
$resCobroSaldo = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_cobro", [
    'concepto' => 'saldo',
    'importe' => $saldoRestante,
    'fecha' => date('Y-m-d'),
    'medio_pago' => 'transferencia',
    'referencia' => 'TEST-SALDO-TOTAL',
    'observacion' => 'Cancelación total'
]);
assert($resCobroSaldo['status'] === 200, "Cobrar saldo debe responder 200");
assert(($resCobroSaldo['json']['ok'] ?? false) === true, "Cobrar saldo debe ser exitoso");
assert(($resCobroSaldo['json']['data']['estado_cobranza'] ?? '') === 'cobrado', "Estado de cobranza debe ser 'cobrado'");
$cobroSaldoId = $resCobroSaldo['json']['data']['cobro']['id'] ?? '';
echo "✓ Saldo total cobrado. Estado de cobranza: 'cobrado' (HTTP 200).\n";

// 8. ELIMINAR COBROS DE PRUEBA (#95289)
echo "\n8. Probando ELIMINAR COBRO (saldo) en #95289...\n";
$resDel1 = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_eliminar_cobro", [
    'id_cobro' => $cobroSaldoId
]);
assert($resDel1['status'] === 200, "Eliminar cobro saldo debe responder 200");
assert(($resDel1['json']['data']['estado_cobranza'] ?? '') === 'parcial', "Estado debe volver a 'parcial'");
echo "✓ Cobro de saldo eliminado. Estado vuelto a 'parcial' (HTTP 200).\n";

echo "\n9. Probando ELIMINAR COBRO (anticipo inicial) en #95289...\n";
$resDel2 = httpPost("{$baseUrl}/presupuestos/95289?action=operativa_eliminar_cobro", [
    'id_cobro' => $cobroId
]);
assert($resDel2['status'] === 200, "Eliminar anticipo debe responder 200");
echo "✓ Cobro de anticipo eliminado (HTTP 200).\n";

@unlink($cookieFile);

echo "\n=================================================================\n";
echo "✓✓✓ TODAS LAS OPERACIONES FUNCIONALES PASARON EXITOSAMENTE (100%) ✓✓✓\n";
echo "=================================================================\n";
