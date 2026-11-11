<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * StockImporter
 *
 * Importa los registros de existencias físicas desde `storage/stock/items/*.json` hacia `stock_items`,
 * y los movimientos desde `storage/stock/movimientos/*.json` hacia `stock_movimientos`.
 *
 * Campos como codigo, descripcion, categoria, stock_disponible y estado son tratados como DERIVADOS.
 */
class StockImporter
{
    private PDO $pdo;
    private string $itemsDir;
    private string $movimientosDir;

    public function __construct(
        PDO $pdo,
        ?string $itemsDir = null,
        ?string $movimientosDir = null
    ) {
        $this->pdo = $pdo;
        $this->itemsDir = $itemsDir ?? (dirname(__DIR__, 2) . '/storage/stock/items');
        $this->movimientosDir = $movimientosDir ?? (dirname(__DIR__, 2) . '/storage/stock/movimientos');
    }

    /**
     * @return array{
     *   items: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   movimientos: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     * }
     */
    public function import(): array
    {
        $itemsStats = $this->importItems();
        $movStats = $this->importMovimientos();

        return [
            'items' => $itemsStats,
            'movimientos' => $movStats,
        ];
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function importItems(): array
    {
        $files = glob($this->itemsDir . '/*.json');
        if ($files === false) {
            throw new RuntimeException("Error al escanear directorio de stock items: {$this->itemsDir}");
        }

        $stats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución de articulo_id relacional mediante articulos(legacy_source=\'json\', legacy_id)',
                'Identificación de codigo, descripcion y categoria como DERIVADOS relacionales',
                'Identificación de stock_disponible como DERIVADO aritmético (actual - reservado)',
                'Identificación de estado (NORMAL/BAJO/CRITICO) como DERIVADO lógico dinámico',
                'Mapeo de unidad_stock al conjunto permitido por CHECK chk_si_unidad'
            ],
        ];

        // Mapeo en memoria de articulos por legacy_id
        $artStmt = $this->pdo->query("SELECT legacy_id, id FROM `articulos` WHERE `legacy_source` = 'json'");
        $artMap = [];
        while ($row = $artStmt->fetch(PDO::FETCH_ASSOC)) {
            $artMap[$row['legacy_id']] = (int)$row['id'];
        }

        $stmtCheck = $this->pdo->prepare("SELECT id FROM `stock_items` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");

        $sqlInsert = "INSERT INTO `stock_items` (
            `legacy_source`,
            `legacy_id`,
            `articulo_id`,
            `unidad_stock`,
            `stock_actual`,
            `stock_reservado`,
            `stock_minimo`,
            `ubicacion`,
            `activo`,
            `created_at`,
            `updated_at`
        ) VALUES (
            'json',
            :legacy_id,
            :articulo_id,
            :unidad_stock,
            :stock_actual,
            :stock_reservado,
            :stock_minimo,
            :ubicacion,
            :activo,
            :created_at,
            :updated_at
        )";
        $stmtInsert = $this->pdo->prepare($sqlInsert);

        $sqlUpdate = "UPDATE `stock_items` SET
            `articulo_id` = :articulo_id,
            `unidad_stock` = :unidad_stock,
            `stock_actual` = :stock_actual,
            `stock_reservado` = :stock_reservado,
            `stock_minimo` = :stock_minimo,
            `ubicacion` = :ubicacion,
            `activo` = :activo,
            `updated_at` = :updated_at
        WHERE `id` = :id";
        $stmtUpdate = $this->pdo->prepare($sqlUpdate);

        $unidadesValidas = ['u', 'unidad', 'barra', 'm', 'metro', 'm2', 'kg', 'tubo', 'caja', 'paquete', 'rollo', 'plancha'];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                $stats['rechazados']++;
                continue;
            }

            $stk = json_decode($content, true);
            if (!is_array($stk) || empty($stk['id'])) {
                $stats['rechazados']++;
                continue;
            }

            $legacyId = (string)$stk['id'];
            $artLegacyId = (string)($stk['articulo_id'] ?? $stk['item_id'] ?? '');

            if (!isset($artMap[$artLegacyId])) {
                throw new RuntimeException("FK sin resolver: stock item {$legacyId} referencia artículo {$artLegacyId} inexistente en SQL.");
            }
            $articuloId = $artMap[$artLegacyId];

            $rawUnidad = strtolower(trim((string)($stk['unidad_stock'] ?? 'u')));
            $unidadStock = in_array($rawUnidad, $unidadesValidas, true) ? $rawUnidad : 'u';

            $stockActual = isset($stk['stock_actual']) ? (float)$stk['stock_actual'] : 0.0000;
            $stockReservado = isset($stk['stock_reservado']) ? (float)$stk['stock_reservado'] : 0.0000;
            $stockMinimo = isset($stk['stock_minimo']) ? (float)$stk['stock_minimo'] : 0.0000;
            $ubicacion = !empty($stk['ubicacion']) ? trim((string)$stk['ubicacion']) : null;
            $activo = (!isset($stk['activo']) || $stk['activo'] === 1 || $stk['activo'] === '1' || $stk['activo'] === true) ? 1 : 0;

            $createdAt = !empty($stk['creado_el']) ? date('Y-m-d H:i:s', strtotime((string)$stk['creado_el'])) : date('Y-m-d H:i:s');
            $updatedAt = !empty($stk['actualizado_el']) ? date('Y-m-d H:i:s', strtotime((string)$stk['actualizado_el'])) : date('Y-m-d H:i:s');

            $stmtCheck->execute(['legacy_id' => $legacyId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $stmtUpdate->execute([
                    'id' => (int)$existingId,
                    'articulo_id' => $articuloId,
                    'unidad_stock' => $unidadStock,
                    'stock_actual' => $stockActual,
                    'stock_reservado' => $stockReservado,
                    'stock_minimo' => $stockMinimo,
                    'ubicacion' => $ubicacion,
                    'activo' => $activo,
                    'updated_at' => $updatedAt,
                ]);
                $stats['coincidencias']++;
            } else {
                $stmtInsert->execute([
                    'legacy_id' => $legacyId,
                    'articulo_id' => $articuloId,
                    'unidad_stock' => $unidadStock,
                    'stock_actual' => $stockActual,
                    'stock_reservado' => $stockReservado,
                    'stock_minimo' => $stockMinimo,
                    'ubicacion' => $ubicacion,
                    'activo' => $activo,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
                $stats['importados']++;
            }
        }

        return $stats;
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function importMovimientos(): array
    {
        $files = glob($this->movimientosDir . '/*.json');
        if ($files === false) {
            $files = [];
        }

        $stats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución de stock_item_id mediante stock_items(legacy_id)',
                'Preservación de empleado como persona receptora y usuario como operador auditor'
            ],
        ];

        if (empty($files)) {
            return $stats;
        }

        // Cache de stock_items
        $stkStmt = $this->pdo->query("SELECT legacy_id, id FROM `stock_items` WHERE `legacy_source` = 'json'");
        $stkMap = [];
        while ($row = $stkStmt->fetch(PDO::FETCH_ASSOC)) {
            $stkMap[$row['legacy_id']] = (int)$row['id'];
        }

        $stmtCheck = $this->pdo->prepare("SELECT id FROM `stock_movimientos` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");

        $sqlInsert = "INSERT INTO `stock_movimientos` (
            `legacy_source`,
            `legacy_id`,
            `stock_item_id`,
            `tipo`,
            `cantidad`,
            `stock_anterior`,
            `stock_resultante`,
            `motivo`,
            `observacion`,
            `referencia_tipo`,
            `referencia_id`,
            `referencia_texto`,
            `venta_id`,
            `compra_id`,
            `usuario_id`,
            `usuario`,
            `empleado`,
            `obra`,
            `cliente`,
            `fecha`,
            `created_at`
        ) VALUES (
            'json',
            :legacy_id,
            :stock_item_id,
            :tipo,
            :cantidad,
            :stock_anterior,
            :stock_resultante,
            :motivo,
            :observacion,
            :referencia_tipo,
            :referencia_id,
            :referencia_texto,
            :venta_id,
            :compra_id,
            :usuario_id,
            :usuario,
            :empleado,
            :obra,
            :cliente,
            :fecha,
            :created_at
        )";
        $stmtInsert = $this->pdo->prepare($sqlInsert);

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                $stats['rechazados']++;
                continue;
            }

            $m = json_decode($content, true);
            if (!is_array($m) || empty($m['id'])) {
                $stats['rechazados']++;
                continue;
            }

            $legacyId = (string)$m['id'];
            $stkLegacyId = (string)($m['stock_item_id'] ?? '');
            if (!isset($stkMap[$stkLegacyId])) {
                $stats['rechazados']++;
                continue;
            }
            $stockItemId = $stkMap[$stkLegacyId];

            $stmtCheck->execute(['legacy_id' => $legacyId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $stats['coincidencias']++;
            } else {
                $stmtInsert->execute([
                    'legacy_id' => $legacyId,
                    'stock_item_id' => $stockItemId,
                    'tipo' => (string)($m['tipo'] ?? 'INGRESO'),
                    'cantidad' => (float)($m['cantidad'] ?? 0),
                    'stock_anterior' => (float)($m['stock_anterior'] ?? 0),
                    'stock_resultante' => (float)($m['stock_resultante'] ?? 0),
                    'motivo' => (string)($m['motivo'] ?? 'Movimiento legacy'),
                    'observacion' => !empty($m['observacion']) ? (string)$m['observacion'] : null,
                    'referencia_tipo' => !empty($m['referencia_tipo']) ? (string)$m['referencia_tipo'] : null,
                    'referencia_id' => !empty($m['referencia_id']) ? (string)$m['referencia_id'] : null,
                    'referencia_texto' => !empty($m['referencia_texto']) ? (string)$m['referencia_texto'] : null,
                    'venta_id' => null,
                    'compra_id' => !empty($m['compra_id']) ? (string)$m['compra_id'] : null,
                    'usuario_id' => null,
                    'usuario' => !empty($m['usuario']) ? (string)$m['usuario'] : 'sistema',
                    'empleado' => !empty($m['empleado']) ? (string)$m['empleado'] : null,
                    'obra' => !empty($m['obra']) ? (string)$m['obra'] : null,
                    'cliente' => !empty($m['cliente']) ? (string)$m['cliente'] : null,
                    'fecha' => !empty($m['fecha']) ? date('Y-m-d H:i:s', strtotime((string)$m['fecha'])) : date('Y-m-d H:i:s'),
                    'created_at' => !empty($m['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$m['created_at'])) : date('Y-m-d H:i:s'),
                ]);
                $stats['importados']++;
            }
        }

        return $stats;
    }
}
