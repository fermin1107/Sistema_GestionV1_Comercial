<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Repositories;

use App\Core\Database\Connection;
use App\Modules\Articulos\Domain\Articulo;
use PDO;

/**
 * MySqlArticuloRepository
 *
 * Implementación de persistencia basada en MySQL para el maestro de Artículos.
 * Fuente de verdad runtime: tabla `articulos`.
 *
 * Características:
 * - Resolución transparente de ID numérico (BIGINT) e ID legacy ('art_...').
 * - Resolución de categoría mediante `LEFT JOIN categorias` (sin duplicar texto).
 * - Mapeo estricto de tipos, unicidad de código/SKU/código de barras.
 * - Normalización de cadenas vacías a NULL para campos opcionales.
 */
class MySqlArticuloRepository implements ArticuloRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    public function getById(string $id): ?Articulo
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }

        $sql = 'SELECT a.*, c.nombre AS categoria_nombre
                FROM `articulos` a
                LEFT JOIN `categorias` c ON c.id = a.categoria_id';

        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare($sql . ' WHERE a.id = :id OR a.legacy_id = :legacy_id LIMIT 1');
            $stmt->execute(['id' => (int)$cleanId, 'legacy_id' => $cleanId]);
        } else {
            $stmt = $this->pdo->prepare($sql . ' WHERE a.legacy_id = :legacy_id LIMIT 1');
            $stmt->execute(['legacy_id' => $cleanId]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getByCodigo(string $codigo): ?Articulo
    {
        $clean = trim($codigo);
        if ($clean === '') {
            return null;
        }

        $sql = 'SELECT a.*, c.nombre AS categoria_nombre
                FROM `articulos` a
                LEFT JOIN `categorias` c ON c.id = a.categoria_id
                WHERE LOWER(TRIM(a.codigo)) = LOWER(TRIM(:codigo))
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['codigo' => $clean]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getBySku(string $sku): ?Articulo
    {
        $clean = trim($sku);
        if ($clean === '') {
            return null;
        }

        $sql = 'SELECT a.*, c.nombre AS categoria_nombre
                FROM `articulos` a
                LEFT JOIN `categorias` c ON c.id = a.categoria_id
                WHERE LOWER(TRIM(a.sku)) = LOWER(TRIM(:sku))
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['sku' => $clean]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getByCodigoBarras(string $codigoBarras): ?Articulo
    {
        $clean = trim($codigoBarras);
        if ($clean === '') {
            return null;
        }

        $sql = 'SELECT a.*, c.nombre AS categoria_nombre
                FROM `articulos` a
                LEFT JOIN `categorias` c ON c.id = a.categoria_id
                WHERE TRIM(a.codigo_barras) = TRIM(:cb)
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['cb' => $clean]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    /**
     * @return array<int, Articulo>
     */
    public function getAll(): array
    {
        $sql = 'SELECT a.*, c.nombre AS categoria_nombre
                FROM `articulos` a
                LEFT JOIN `categorias` c ON c.id = a.categoria_id
                ORDER BY a.codigo ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @return array<int, Articulo>
     */
    public function search(
        ?string $termino = null,
        ?string $filtroProveedor = null,
        ?string $filtroCategoria = null,
        string $filtroEstado = 'todos',
        ?string $filtroTipo = null
    ): array {
        $conditions = [];
        $params = [];

        // Filtro estado
        if ($filtroEstado === 'activos') {
            $conditions[] = 'a.activo = 1';
        } elseif ($filtroEstado === 'inactivos') {
            $conditions[] = 'a.activo = 0';
        }

        // Filtro tipo
        if ($filtroTipo !== null && trim($filtroTipo) !== '') {
            $tipoNorm = Articulo::normalizarTipo(trim($filtroTipo));
            $conditions[] = 'a.tipo_articulo = :tipo';
            $params['tipo'] = $tipoNorm;
        }

        // Filtro proveedor
        if ($filtroProveedor !== null && trim($filtroProveedor) !== '') {
            $conditions[] = 'a.proveedor LIKE :proveedor';
            $params['proveedor'] = '%' . trim($filtroProveedor) . '%';
        }

        // Filtro categoría
        if ($filtroCategoria !== null && trim($filtroCategoria) !== '') {
            $catTrim = trim($filtroCategoria);
            if (ctype_digit($catTrim)) {
                $conditions[] = '(a.categoria_id = :cat_id OR c.nombre LIKE :cat_nom)';
                $params['cat_id'] = (int)$catTrim;
                $params['cat_nom'] = '%' . $catTrim . '%';
            } else {
                $conditions[] = '(c.nombre LIKE :cat_nom OR c.legacy_id = :cat_leg)';
                $params['cat_nom'] = '%' . $catTrim . '%';
                $params['cat_leg'] = $catTrim;
            }
        }

        // Filtro de búsqueda general
        if ($termino !== null && trim($termino) !== '') {
            $term = '%' . trim($termino) . '%';
            $searchConds = [
                'a.codigo LIKE :term_cod',
                'a.nombre LIKE :term_nom',
                'a.descripcion LIKE :term_desc',
                'a.sku LIKE :term_sku',
                'a.codigo_barras LIKE :term_cb',
                'a.proveedor LIKE :term_prov',
                'a.linea LIKE :term_lin',
                'c.nombre LIKE :term_cat',
            ];
            $params['term_cod'] = $term;
            $params['term_nom'] = $term;
            $params['term_desc'] = $term;
            $params['term_sku'] = $term;
            $params['term_cb'] = $term;
            $params['term_prov'] = $term;
            $params['term_lin'] = $term;
            $params['term_cat'] = $term;

            $conditions[] = '(' . implode(' OR ', $searchConds) . ')';
        }

        $sql = 'SELECT a.*, c.nombre AS categoria_nombre
                FROM `articulos` a
                LEFT JOIN `categorias` c ON c.id = a.categoria_id';

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY a.codigo ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function save(Articulo $articulo): bool
    {
        $cleanId = trim($articulo->id);

        // 1. Resolver categoria_id numérico hacia la tabla categorias
        $categoriaId = $this->resolverCategoriaId($articulo->categoriaId, $articulo->categoria);

        // 2. Determinar si el artículo ya existe en MySQL
        $existenteId = null;
        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `articulos` WHERE `id` = :id LIMIT 1');
            $stmt->execute(['id' => (int)$cleanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $existenteId = (int)$row['id'];
            }
        } elseif ($cleanId !== '') {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `articulos` WHERE `legacy_id` = :legacy_id LIMIT 1');
            $stmt->execute(['legacy_id' => $cleanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $existenteId = (int)$row['id'];
            }
        }

        // Normalización de valores
        $nombre = $this->nullIfEmpty($articulo->nombre) ?? trim($articulo->descripcion);
        $descripcion = trim($articulo->descripcion) !== '' ? trim($articulo->descripcion) : $nombre;
        $sku = $this->nullIfEmpty($articulo->sku);
        $codigoBarras = $this->nullIfEmpty($articulo->codigoBarras);
        $proveedor = $this->nullIfEmpty($articulo->proveedor);
        $linea = $this->nullIfEmpty($articulo->linea);
        $detalleTecnico = $this->nullIfEmpty($articulo->detalleTecnico);
        $imagenPrincipal = $this->nullIfEmpty($articulo->imagenPrincipal);
        $actualizadoPor = trim($articulo->actualizadoPor) !== '' ? trim($articulo->actualizadoPor) : 'sistema';

        if ($existenteId !== null) {
            // UPDATE
            $stmt = $this->pdo->prepare(
                'UPDATE `articulos` SET
                    `codigo`           = :codigo,
                    `nombre`           = :nombre,
                    `descripcion`      = :descripcion,
                    `tipo_articulo`    = :tipo_articulo,
                    `categoria_id`     = :categoria_id,
                    `proveedor`        = :proveedor,
                    `linea`            = :linea,
                    `sku`              = :sku,
                    `codigo_barras`    = :codigo_barras,
                    `precio_publico`   = :precio_publico,
                    `precio_empresa`   = :precio_empresa,
                    `costo`            = :costo,
                    `unidad`           = :unidad,
                    `largo`            = :largo,
                    `ancho`            = :ancho,
                    `peso`             = :peso,
                    `detalle_tecnico`  = :detalle_tecnico,
                    `vendible`         = :vendible,
                    `controla_stock`   = :controla_stock,
                    `imagen_principal` = :imagen_principal,
                    `actualizado_por`  = :actualizado_por,
                    `activo`           = :activo,
                    `updated_at`       = NOW()
                WHERE `id` = :id'
            );

            $ok = $stmt->execute([
                'codigo'           => trim($articulo->codigo),
                'nombre'           => $nombre,
                'descripcion'      => $descripcion,
                'tipo_articulo'    => $articulo->tipoArticulo,
                'categoria_id'     => $categoriaId,
                'proveedor'        => $proveedor,
                'linea'            => $linea,
                'sku'              => $sku,
                'codigo_barras'    => $codigoBarras,
                'precio_publico'   => $articulo->precioPublico,
                'precio_empresa'   => $articulo->precioEmpresa,
                'costo'            => $articulo->costo,
                'unidad'           => trim($articulo->unidad) !== '' ? trim($articulo->unidad) : 'u',
                'largo'            => $articulo->largo,
                'ancho'            => $articulo->ancho,
                'peso'             => $articulo->peso,
                'detalle_tecnico'  => $detalleTecnico,
                'vendible'         => $articulo->vendible ? 1 : 0,
                'controla_stock'   => $articulo->controlaStock ? 1 : 0,
                'imagen_principal' => $imagenPrincipal,
                'actualizado_por'  => $actualizadoPor,
                'activo'           => $articulo->activo ? 1 : 0,
                'id'               => $existenteId,
            ]);

            if ($ok) {
                $articulo->id = (string)$existenteId;
                return true;
            }
            return false;
        }

        // INSERT
        $legacyId = !ctype_digit($cleanId) && $cleanId !== '' ? $cleanId : null;
        $legacySource = $legacyId !== null ? 'json' : null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO `articulos` (
                `legacy_source`,
                `legacy_id`,
                `codigo`,
                `nombre`,
                `descripcion`,
                `tipo_articulo`,
                `categoria_id`,
                `proveedor`,
                `linea`,
                `sku`,
                `codigo_barras`,
                `precio_publico`,
                `precio_empresa`,
                `costo`,
                `unidad`,
                `largo`,
                `ancho`,
                `peso`,
                `detalle_tecnico`,
                `vendible`,
                `controla_stock`,
                `imagen_principal`,
                `actualizado_por`,
                `activo`,
                `created_at`,
                `updated_at`
            ) VALUES (
                :legacy_source,
                :legacy_id,
                :codigo,
                :nombre,
                :descripcion,
                :tipo_articulo,
                :categoria_id,
                :proveedor,
                :linea,
                :sku,
                :codigo_barras,
                :precio_publico,
                :precio_empresa,
                :costo,
                :unidad,
                :largo,
                :ancho,
                :peso,
                :detalle_tecnico,
                :vendible,
                :controla_stock,
                :imagen_principal,
                :actualizado_por,
                :activo,
                NOW(),
                NOW()
            )'
        );

        $ok = $stmt->execute([
            'legacy_source'    => $legacySource,
            'legacy_id'        => $legacyId,
            'codigo'           => trim($articulo->codigo),
            'nombre'           => $nombre,
            'descripcion'      => $descripcion,
            'tipo_articulo'    => $articulo->tipoArticulo,
            'categoria_id'     => $categoriaId,
            'proveedor'        => $proveedor,
            'linea'            => $linea,
            'sku'              => $sku,
            'codigo_barras'    => $codigoBarras,
            'precio_publico'   => $articulo->precioPublico,
            'precio_empresa'   => $articulo->precioEmpresa,
            'costo'            => $articulo->costo,
            'unidad'           => trim($articulo->unidad) !== '' ? trim($articulo->unidad) : 'u',
            'largo'            => $articulo->largo,
            'ancho'            => $articulo->ancho,
            'peso'             => $articulo->peso,
            'detalle_tecnico'  => $detalleTecnico,
            'vendible'         => $articulo->vendible ? 1 : 0,
            'controla_stock'   => $articulo->controlaStock ? 1 : 0,
            'imagen_principal' => $imagenPrincipal,
            'actualizado_por'  => $actualizadoPor,
            'activo'           => $articulo->activo ? 1 : 0,
        ]);

        if ($ok) {
            $newId = (string)$this->pdo->lastInsertId();
            $articulo->id = $newId;
            return true;
        }

        return false;
    }

    public function delete(string $id): bool
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return false;
        }

        if (ctype_digit($cleanId)) {
            $stmtHist = $this->pdo->prepare('DELETE FROM `articulo_precio_historial` WHERE `articulo_id` = :id');
            $stmtHist->execute(['id' => (int)$cleanId]);

            $stmt = $this->pdo->prepare('DELETE FROM `articulos` WHERE `id` = :id OR `legacy_id` = :legacy_id');
            $stmt->execute(['id' => (int)$cleanId, 'legacy_id' => $cleanId]);
        } else {
            $stmtArt = $this->pdo->prepare('SELECT `id` FROM `articulos` WHERE `legacy_id` = :legacy_id LIMIT 1');
            $stmtArt->execute(['legacy_id' => $cleanId]);
            $numId = $stmtArt->fetchColumn();
            if ($numId) {
                $stmtHist = $this->pdo->prepare('DELETE FROM `articulo_precio_historial` WHERE `articulo_id` = :id');
                $stmtHist->execute(['id' => (int)$numId]);
            }

            $stmt = $this->pdo->prepare('DELETE FROM `articulos` WHERE `legacy_id` = :legacy_id');
            $stmt->execute(['legacy_id' => $cleanId]);
        }

        return $stmt->rowCount() > 0;
    }

    /**
     * Resuelve el categoria_id entero hacia la tabla `categorias`.
     * Nunca devuelve strings 'cat_...' para articulos.categoria_id.
     */
    private function resolverCategoriaId(?string $categoriaId, ?string $categoriaNombre): ?int
    {
        if ($categoriaId !== null) {
            $cleanCat = trim($categoriaId);
            if (ctype_digit($cleanCat)) {
                return (int)$cleanCat;
            }
            if ($cleanCat !== '') {
                $stmt = $this->pdo->prepare('SELECT `id` FROM `categorias` WHERE `legacy_id` = :leg LIMIT 1');
                $stmt->execute(['leg' => $cleanCat]);
                $found = $stmt->fetchColumn();
                if ($found !== false) {
                    return (int)$found;
                }
            }
        }

        if ($categoriaNombre !== null && trim($categoriaNombre) !== '') {
            $stmt = $this->pdo->prepare('SELECT `id` FROM `categorias` WHERE LOWER(TRIM(`nombre`)) = LOWER(TRIM(:nom)) LIMIT 1');
            $stmt->execute(['nom' => trim($categoriaNombre)]);
            $found = $stmt->fetchColumn();
            if ($found !== false) {
                return (int)$found;
            }
        }

        return null;
    }

    private function hydrate(array $row): Articulo
    {
        $articulo = new Articulo(
            id: (string)$row['id'],
            codigo: (string)$row['codigo'],
            descripcion: (string)$row['descripcion'],
            tipoArticulo: (string)($row['tipo_articulo'] ?? Articulo::TIPO_MATERIAL_INSUMO),
            precioPublico: (float)($row['precio_publico'] ?? 0.0),
            precioEmpresa: (float)($row['precio_empresa'] ?? 0.0),
            categoriaId: isset($row['categoria_id']) && $row['categoria_id'] !== null ? (string)$row['categoria_id'] : null,
            proveedor: $this->nullIfEmpty($row['proveedor'] ?? null),
            unidad: isset($row['unidad']) && trim((string)$row['unidad']) !== '' ? trim((string)$row['unidad']) : 'u',
            linea: $this->nullIfEmpty($row['linea'] ?? null),
            largo: isset($row['largo']) && $row['largo'] !== null ? (float)$row['largo'] : null,
            ancho: isset($row['ancho']) && $row['ancho'] !== null ? (float)$row['ancho'] : null,
            peso: isset($row['peso']) && $row['peso'] !== null ? (float)$row['peso'] : null,
            detalleTecnico: $this->nullIfEmpty($row['detalle_tecnico'] ?? null),
            vendible: (bool)($row['vendible'] ?? true),
            controlaStock: (bool)($row['controla_stock'] ?? true),
            activo: (bool)($row['activo'] ?? true),
            nombre: (string)($row['nombre'] ?? $row['descripcion']),
            sku: $this->nullIfEmpty($row['sku'] ?? null),
            codigoBarras: $this->nullIfEmpty($row['codigo_barras'] ?? null),
            imagenPrincipal: $this->nullIfEmpty($row['imagen_principal'] ?? null),
            costo: (float)($row['costo'] ?? 0.0),
            actualizadoEl: (string)($row['updated_at'] ?? ''),
            actualizadoPor: (string)($row['actualizado_por'] ?? 'sistema'),
            createdAt: (string)($row['created_at'] ?? ''),
            updatedAt: (string)($row['updated_at'] ?? ''),
            categoria: $this->nullIfEmpty($row['categoria_nombre'] ?? null),
            codigoCategoria: null
        );

        if (!empty($row['legacy_id'])) {
            $articulo->legacyId = (string)$row['legacy_id'];
            $articulo->legacySource = (string)($row['legacy_source'] ?? 'json');
        }

        return $articulo;
    }

    private function nullIfEmpty(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim($val);
        return $trimmed === '' ? null : $trimmed;
    }
}
