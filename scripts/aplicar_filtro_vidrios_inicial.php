<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\Connection;

try {
    $pdo = Connection::getPdo();
    $pdo->beginTransaction();

    echo "=== APLICANDO CLASIFICACIÓN INICIAL DE VIDRIOS ===\n";

    // 1. float_4_mm_ventana -> solamente Ventanas (['ventana'])
    $stmtVentana = $pdo->prepare("SELECT id, empresa_id, codigo, nombre, precio_unitario, parametros_json FROM `cotizador_tarifas` WHERE `categoria` = 'vidrio' AND `codigo` = 'float_4_mm_ventana'");
    $stmtVentana->execute();
    $rowsVentana = $stmtVentana->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rowsVentana as $r) {
        $params = !empty($r['parametros_json']) ? json_decode((string)$r['parametros_json'], true) : [];
        if (!is_array($params)) {
            $params = [];
        }
        $params['usos'] = ['ventana'];
        $newJson = json_encode($params, JSON_UNESCAPED_UNICODE);

        $up = $pdo->prepare("UPDATE `cotizador_tarifas` SET `parametros_json` = :json WHERE `id` = :id");
        $up->execute([':json' => $newJson, ':id' => $r['id']]);
        echo "OK: ID {$r['id']} (Empresa {$r['empresa_id']}) '{$r['nombre']}' configurado exclusivamente para Ventanas.\n";
    }

    // 2. float_4 -> solamente Venta directa (['individual'])
    $stmtDirecta = $pdo->prepare("SELECT id, empresa_id, codigo, nombre, precio_unitario, parametros_json FROM `cotizador_tarifas` WHERE `categoria` = 'vidrio' AND `codigo` = 'float_4'");
    $stmtDirecta->execute();
    $rowsDirecta = $stmtDirecta->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rowsDirecta as $r) {
        $params = !empty($r['parametros_json']) ? json_decode((string)$r['parametros_json'], true) : [];
        if (!is_array($params)) {
            $params = [];
        }
        $params['usos'] = ['individual'];
        $newJson = json_encode($params, JSON_UNESCAPED_UNICODE);

        $up = $pdo->prepare("UPDATE `cotizador_tarifas` SET `parametros_json` = :json WHERE `id` = :id");
        $up->execute([':json' => $newJson, ':id' => $r['id']]);
        echo "OK: ID {$r['id']} (Empresa {$r['empresa_id']}) '{$r['nombre']}' configurado exclusivamente para Venta directa (preservando otros parámetros).\n";
    }

    $pdo->commit();
    echo "=== CLASIFICACIÓN INICIAL APLICADA EXITOSAMENTE ===\n";
} catch (\Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

