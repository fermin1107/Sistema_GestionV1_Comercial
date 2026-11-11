<?php

declare(strict_types=1);

namespace App\Modules\Stock\Repositories;

use App\Core\Database\Connection;
use App\Modules\Stock\Domain\ItemStock;
use App\Modules\Stock\Domain\MovimientoStock;
use PDO;

/**
 * MySqlStockRepository
 *
 * Implementación de persistencia en MySQL para el módulo Pañol / Stock.
 * Tablas:
 * - `stock_items` (existencias y configuración física)
 * - `stock_movimientos` (historial inmutable / Kardex)
 *
 * Los datos maestros (código, descripción, categoría) se obtienen mediante
 * INNER/LEFT JOIN con `articulos` y `categorias`, preservando la regla
 * de que Stock no duplica el catálogo.
 */
class MySqlStockRepository implements StockRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * @return array<int, ItemStock>
     */
    public function getAllItems(): array
    {
        $sql = 'SELECT si.*,
                       a.codigo AS art_codigo,
                       a.nombre AS art_nombre,
                       a.descripcion AS art_descripcion,
                       a.categoria_id AS art_categoria_id,
                       c.nombre AS cat_nombre
                FROM stock_items si
                LEFT JOIN articulos a ON a.id = si.articulo_id
                LEFT JOIN categorias c ON c.id = a.categoria_id
                ORDER BY si.updated_at DESC, si.id DESC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->hydrateItem($row);
        }

        return $items;
    }

    public function getItemById(string $id, bool $forUpdate = false): ?ItemStock
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }

        $sql = 'SELECT si.*,
                       a.codigo AS art_codigo,
                       a.nombre AS art_nombre,
                       a.descripcion AS art_descripcion,
                       a.categoria_id AS art_categoria_id,
                       c.nombre AS cat_nombre
                FROM stock_items si
                LEFT JOIN articulos a ON a.id = si.articulo_id
                LEFT JOIN categorias c ON c.id = a.categoria_id ';

        $params = [];
        if (ctype_digit($cleanId)) {
            $sql .= 'WHERE si.id = :id OR si.legacy_id = :legacy_id ';
            $params['id'] = (int)$cleanId;
            $params['legacy_id'] = $cleanId;
        } else {
            $sql .= 'WHERE si.legacy_id = :legacy_id ';
            $params['legacy_id'] = $cleanId;
        }

        $sql .= 'LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateItem($row) : null;
    }

    public function getItemByArticuloId(string $articuloId, bool $forUpdate = false): ?ItemStock
    {
        $cleanArtId = trim($articuloId);
        if ($cleanArtId === '') {
            return null;
        }

        $sql = 'SELECT si.*,
                       a.codigo AS art_codigo,
                       a.nombre AS art_nombre,
                       a.descripcion AS art_descripcion,
                       a.categoria_id AS art_categoria_id,
                       c.nombre AS cat_nombre
                FROM stock_items si
                LEFT JOIN articulos a ON a.id = si.articulo_id
                LEFT JOIN categorias c ON c.id = a.categoria_id ';

        $params = [];
        if (ctype_digit($cleanArtId)) {
            $sql .= 'WHERE si.articulo_id = :id OR a.legacy_id = :legacy_id ';
            $params['id'] = (int)$cleanArtId;
            $params['legacy_id'] = $cleanArtId;
        } else {
            $sql .= 'WHERE a.legacy_id = :legacy_id ';
            $params['legacy_id'] = $cleanArtId;
        }

        $sql .= 'LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateItem($row) : null;
    }

    public function getItemByCodigo(string $codigo): ?ItemStock
    {
        $codigoBuscado = trim($codigo);
        if ($codigoBuscado === '') {
            return null;
        }

        $sql = 'SELECT si.*,
                       a.codigo AS art_codigo,
                       a.nombre AS art_nombre,
                       a.descripcion AS art_descripcion,
                       a.categoria_id AS art_categoria_id,
                       c.nombre AS cat_nombre
                FROM stock_items si
                INNER JOIN articulos a ON a.id = si.articulo_id
                LEFT JOIN categorias c ON c.id = a.categoria_id
                WHERE LOWER(a.codigo) = LOWER(:codigo)
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['codigo' => $codigoBuscado]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateItem($row) : null;
    }

    public function saveItem(ItemStock $item): bool
    {
        $articuloId = $this->resolverArticuloId($item->articuloId);
        if ($articuloId === null) {
            throw new \RuntimeException("No se pudo resolver el articulo_id para el ítem de stock: {$item->articuloId}");
        }

        $unidad = trim($item->unidadStock);
        if (!array_key_exists($unidad, ItemStock::UNIDADES_VALIDAS)) {
            $unidad = 'unidad';
        }

        $stockActual = round(max(0.0, $item->stockActual), 4);
        $stockReservado = round(max(0.0, $item->stockReservado), 4);
        $stockMinimo = round(max(0.0, $item->stockMinimo), 4);
        $ubicacion = (isset($item->ubicacion) && trim((string)$item->ubicacion) !== '') ? trim((string)$item->ubicacion) : null;
        $activo = $item->activo ? 1 : 0;

        // Determinar existencia previa por ID numérico, legacy_id o articulo_id
        $existingId = null;
        if (!empty($item->id) && ctype_digit((string)$item->id)) {
            $st = $this->pdo->prepare('SELECT id FROM stock_items WHERE id = :id LIMIT 1');
            $st->execute(['id' => (int)$item->id]);
            $existingId = $st->fetchColumn();
        }
        if ($existingId === false || $existingId === null) {
            if (!empty($item->id) && str_starts_with((string)$item->id, 'stk_')) {
                $st = $this->pdo->prepare('SELECT id FROM stock_items WHERE legacy_id = :leg LIMIT 1');
                $st->execute(['leg' => (string)$item->id]);
                $existingId = $st->fetchColumn();
            }
        }
        if ($existingId === false || $existingId === null) {
            // Unicidad por articulo_id (uk_stock_items_articulo)
            $st = $this->pdo->prepare('SELECT id FROM stock_items WHERE articulo_id = :aid LIMIT 1');
            $st->execute(['aid' => $articuloId]);
            $existingId = $st->fetchColumn();
        }

        if ($existingId !== false && $existingId !== null) {
            // UPDATE
            $sql = 'UPDATE stock_items SET
                articulo_id = :articulo_id,
                unidad_stock = :unidad_stock,
                stock_actual = :stock_actual,
                stock_reservado = :stock_reservado,
                stock_minimo = :stock_minimo,
                ubicacion = :ubicacion,
                activo = :activo,
                updated_at = NOW()
            WHERE id = :id';

            $stmt = $this->pdo->prepare($sql);
            $ok = $stmt->execute([
                'id'              => (int)$existingId,
                'articulo_id'     => $articuloId,
                'unidad_stock'    => $unidad,
                'stock_actual'    => $stockActual,
                'stock_reservado' => $stockReservado,
                'stock_minimo'    => $stockMinimo,
                'ubicacion'       => $ubicacion,
                'activo'          => $activo,
            ]);

            if ($ok) {
                $item->id = (string)$existingId;
                $item->articuloId = (string)$articuloId;
                $item->actualizadoEl = date('Y-m-d H:i:s');
                return true;
            }
            return false;
        }

        // INSERT
        $legacySource = null;
        $legacyId = null;
        if (!empty($item->id) && str_starts_with((string)$item->id, 'stk_')) {
            $legacySource = 'json';
            $legacyId = (string)$item->id;
        }

        $sql = 'INSERT INTO stock_items (
            legacy_source,
            legacy_id,
            articulo_id,
            unidad_stock,
            stock_actual,
            stock_reservado,
            stock_minimo,
            ubicacion,
            activo,
            created_at,
            updated_at
        ) VALUES (
            :legacy_source,
            :legacy_id,
            :articulo_id,
            :unidad_stock,
            :stock_actual,
            :stock_reservado,
            :stock_minimo,
            :ubicacion,
            :activo,
            NOW(),
            NOW()
        )';

        $stmt = $this->pdo->prepare($sql);
        $ok = $stmt->execute([
            'legacy_source'   => $legacySource,
            'legacy_id'       => $legacyId,
            'articulo_id'     => $articuloId,
            'unidad_stock'    => $unidad,
            'stock_actual'    => $stockActual,
            'stock_reservado' => $stockReservado,
            'stock_minimo'    => $stockMinimo,
            'ubicacion'       => $ubicacion,
            'activo'          => $activo,
        ]);

        if ($ok) {
            $newId = (int)$this->pdo->lastInsertId();
            $item->id = (string)$newId;
            $item->articuloId = (string)$articuloId;
            $ahora = date('Y-m-d H:i:s');
            if (empty($item->creadoEl)) {
                $item->creadoEl = $ahora;
            }
            $item->actualizadoEl = $ahora;
            return true;
        }

        return false;
    }

    public function deleteItem(string $id): bool
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return false;
        }

        $itemId = $this->resolverStockItemId($cleanId);
        if ($itemId === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('DELETE FROM stock_items WHERE id = :id');
        return $stmt->execute(['id' => $itemId]);
    }

    public function saveMovimiento(MovimientoStock $movimiento): bool
    {
        $stockItemId = $this->resolverStockItemId($movimiento->itemStockId);
        if ($stockItemId === null) {
            throw new \RuntimeException("No se pudo resolver el stock_item_id para: {$movimiento->itemStockId}");
        }

        // Normalizar tipo para satisfacer el CHECK chk_sm_tipo
        $tipo = MovimientoStock::normalizarTipo($movimiento->tipo);
        if ($tipo === 'AJUSTE') {
            $tipo = $movimiento->cantidad >= 0 ? MovimientoStock::TIPO_AJUSTE_POSITIVO : MovimientoStock::TIPO_AJUSTE_NEGATIVO;
        } elseif ($tipo === 'ENTRADA') {
            $tipo = MovimientoStock::TIPO_COMPRA;
        }

        $cantidad = round(abs($movimiento->cantidad), 4);
        if ($cantidad <= 0.0001) {
            throw new \InvalidArgumentException('La cantidad del movimiento debe ser mayor a 0.');
        }

        $stockAnterior = round(max(0.0, $movimiento->stockAnterior), 4);
        $stockResultante = round(max(0.0, $movimiento->stockResultante), 4);

        // Mapeo de legacy_source y legacy_id
        $legacySource = null;
        $legacyId = null;
        if (!empty($movimiento->id) && str_starts_with($movimiento->id, 'mov_')) {
            $legacySource = 'json';
            $legacyId = $movimiento->id;
        }

        // Validar venta_id relacional si existe
        $ventaId = null;
        if (!empty($movimiento->ventaId) && ctype_digit((string)$movimiento->ventaId)) {
            $stV = $this->pdo->prepare('SELECT id FROM ventas WHERE id = :vid LIMIT 1');
            $stV->execute(['vid' => (int)$movimiento->ventaId]);
            if ($stV->fetchColumn() !== false) {
                $ventaId = (int)$movimiento->ventaId;
            }
        } elseif (!empty($movimiento->referenciaTipo) && $movimiento->referenciaTipo === 'venta' && !empty($movimiento->referenciaId) && ctype_digit((string)$movimiento->referenciaId)) {
            $stV = $this->pdo->prepare('SELECT id FROM ventas WHERE id = :vid LIMIT 1');
            $stV->execute(['vid' => (int)$movimiento->referenciaId]);
            if ($stV->fetchColumn() !== false) {
                $ventaId = (int)$movimiento->referenciaId;
            }
        }

        // Validar usuario_id si existe
        $usuarioId = null;
        $usuarioNom = !empty($movimiento->usuario) ? trim($movimiento->usuario) : 'sistema';
        $stU = $this->pdo->prepare('SELECT id FROM usuarios WHERE usuario = :u LIMIT 1');
        $stU->execute(['u' => $usuarioNom]);
        $uRow = $stU->fetchColumn();
        if ($uRow !== false) {
            $usuarioId = (int)$uRow;
        }

        $motivo = !empty($movimiento->motivo) ? trim($movimiento->motivo) : 'Movimiento de stock';
        $observacion = (isset($movimiento->observacion) && trim((string)$movimiento->observacion) !== '') ? trim((string)$movimiento->observacion) : null;
        $refTipo = (isset($movimiento->referenciaTipo) && trim((string)$movimiento->referenciaTipo) !== '') ? trim((string)$movimiento->referenciaTipo) : null;
        $refId = (isset($movimiento->referenciaId) && trim((string)$movimiento->referenciaId) !== '') ? trim((string)$movimiento->referenciaId) : null;
        $refTexto = (isset($movimiento->referenciaTexto) && trim((string)$movimiento->referenciaTexto) !== '') ? trim((string)$movimiento->referenciaTexto) : null;
        $compraId = (isset($movimiento->compraId) && trim((string)$movimiento->compraId) !== '') ? trim((string)$movimiento->compraId) : null;
        $empleado = (isset($movimiento->empleado) && trim((string)$movimiento->empleado) !== '') ? trim((string)$movimiento->empleado) : null;
        $obra = (isset($movimiento->obra) && trim((string)$movimiento->obra) !== '') ? trim((string)$movimiento->obra) : null;
        $cliente = (isset($movimiento->cliente) && trim((string)$movimiento->cliente) !== '') ? trim((string)$movimiento->cliente) : null;
        $fecha = !empty($movimiento->fecha) ? $movimiento->fecha : date('Y-m-d H:i:s');

        $sql = 'INSERT INTO stock_movimientos (
            legacy_source,
            legacy_id,
            stock_item_id,
            tipo,
            cantidad,
            stock_anterior,
            stock_resultante,
            motivo,
            observacion,
            referencia_tipo,
            referencia_id,
            referencia_texto,
            venta_id,
            compra_id,
            usuario_id,
            usuario,
            empleado,
            obra,
            cliente,
            fecha,
            created_at
        ) VALUES (
            :legacy_source,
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
            NOW()
        )';

        $stmt = $this->pdo->prepare($sql);
        $ok = $stmt->execute([
            'legacy_source'    => $legacySource,
            'legacy_id'        => $legacyId,
            'stock_item_id'    => $stockItemId,
            'tipo'             => $tipo,
            'cantidad'         => $cantidad,
            'stock_anterior'   => $stockAnterior,
            'stock_resultante' => $stockResultante,
            'motivo'           => $motivo,
            'observacion'      => $observacion,
            'referencia_tipo'  => $refTipo,
            'referencia_id'    => $refId,
            'referencia_texto' => $refTexto,
            'venta_id'         => $ventaId,
            'compra_id'        => $compraId,
            'usuario_id'       => $usuarioId,
            'usuario'          => $usuarioNom,
            'empleado'         => $empleado,
            'obra'             => $obra,
            'cliente'          => $cliente,
            'fecha'            => $fecha,
        ]);

        if ($ok) {
            $insertId = (int)$this->pdo->lastInsertId();
            $movimiento->id = (string)$insertId;
            $movimiento->itemStockId = (string)$stockItemId;
            return true;
        }

        return false;
    }

    /**
     * @return array<int, MovimientoStock>
     */
    public function getMovimientosByItemStockId(string $itemStockId): array
    {
        $stockItemId = $this->resolverStockItemId($itemStockId);
        if ($stockItemId === null) {
            return [];
        }

        $sql = 'SELECT sm.*, sm.stock_item_id AS item_stock_id
                FROM stock_movimientos sm
                WHERE sm.stock_item_id = :stock_item_id
                ORDER BY sm.fecha DESC, sm.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['stock_item_id' => $stockItemId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $movimientos = [];
        foreach ($rows as $row) {
            $movimientos[] = MovimientoStock::fromArray($row);
        }

        return $movimientos;
    }

    /**
     * @return array<int, MovimientoStock>
     */
    public function getUltimosMovimientos(int $limite = 50): array
    {
        $sql = 'SELECT sm.*, sm.stock_item_id AS item_stock_id
                FROM stock_movimientos sm
                ORDER BY sm.fecha DESC, sm.id DESC';

        if ($limite > 0) {
            $sql .= ' LIMIT ' . (int)$limite;
        }

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $movimientos = [];
        foreach ($rows as $row) {
            $movimientos[] = MovimientoStock::fromArray($row);
        }

        return $movimientos;
    }

    /**
     * @return array<int, MovimientoStock>
     */
    public function getAllMovimientos(): array
    {
        return $this->getUltimosMovimientos(0);
    }

    /**
     * Resuelve un identificador de artículo (numérico o legacy_id) hacia el BIGINT de articulos.id.
     */
    private function resolverArticuloId(string|int|null $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        $val = trim((string)$raw);
        if ($val === '') {
            return null;
        }

        if (ctype_digit($val)) {
            $stmt = $this->pdo->prepare('SELECT id FROM articulos WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => (int)$val]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int)$id;
            }
        }

        $stmt = $this->pdo->prepare('SELECT id FROM articulos WHERE legacy_id = :legacy_id LIMIT 1');
        $stmt->execute(['legacy_id' => $val]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }

        $stmt = $this->pdo->prepare('SELECT id FROM articulos WHERE LOWER(codigo) = LOWER(:cod) LIMIT 1');
        $stmt->execute(['cod' => $val]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }

        return null;
    }

    /**
     * Resuelve un identificador de ítem de stock (numérico, legacy_id o articulo_id) hacia el BIGINT de stock_items.id.
     */
    private function resolverStockItemId(string|int|null $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        $val = trim((string)$raw);
        if ($val === '') {
            return null;
        }

        if (ctype_digit($val)) {
            $stmt = $this->pdo->prepare('SELECT id FROM stock_items WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => (int)$val]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int)$id;
            }
        }

        $stmt = $this->pdo->prepare('SELECT id FROM stock_items WHERE legacy_id = :legacy_id LIMIT 1');
        $stmt->execute(['legacy_id' => $val]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }

        // Si fue invocado con un articulo_id
        $artId = $this->resolverArticuloId($val);
        if ($artId !== null) {
            $stmt = $this->pdo->prepare('SELECT id FROM stock_items WHERE articulo_id = :aid LIMIT 1');
            $stmt->execute(['aid' => $artId]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int)$id;
            }
        }

        return null;
    }

    /**
     * Hidrata una entidad ItemStock a partir de una fila SQL con JOINs.
     *
     * @param array<string, mixed> $row
     */
    private function hydrateItem(array $row): ItemStock
    {
        $codigo = !empty($row['art_codigo']) ? (string)$row['art_codigo'] : null;
        $descripcion = !empty($row['art_descripcion'])
            ? (string)$row['art_descripcion']
            : (!empty($row['art_nombre']) ? (string)$row['art_nombre'] : null);
        $categoria = !empty($row['cat_nombre']) ? (string)$row['cat_nombre'] : 'Sin categoría';

        $item = new ItemStock(
            id: (string)$row['id'],
            articuloId: (string)$row['articulo_id'],
            codigo: $codigo,
            descripcion: $descripcion,
            categoria: $categoria,
            unidadStock: (string)($row['unidad_stock'] ?? 'unidad'),
            stockActual: (float)($row['stock_actual'] ?? 0.0),
            stockReservado: (float)($row['stock_reservado'] ?? 0.0),
            stockMinimo: (float)($row['stock_minimo'] ?? 0.0),
            ubicacion: (isset($row['ubicacion']) && trim((string)$row['ubicacion']) !== '') ? trim((string)$row['ubicacion']) : null,
            activo: (bool)($row['activo'] ?? true),
            creadoEl: (string)($row['created_at'] ?? ''),
            actualizadoEl: (string)($row['updated_at'] ?? ''),
            itemId: (string)$row['articulo_id']
        );

        if (isset($row['legacy_id']) && $row['legacy_id'] !== null) {
            $item->legacyId = (string)$row['legacy_id'];
        }
        if (isset($row['legacy_source']) && $row['legacy_source'] !== null) {
            $item->legacySource = (string)$row['legacy_source'];
        }

        return $item;
    }
}
