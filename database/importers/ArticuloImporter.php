<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * ArticuloImporter
 *
 * Importa los artículos desde `storage/articulos/items/*.json` hacia la tabla `articulos`.
 * Resuelve la clave foránea `categoria_id` a través de la relación relacional con `categorias(legacy_id)`.
 * Mapea columnas técnicas y financieras (precios, costos, unidades, flags) normalizando cadenas vacías a NULL.
 */
class ArticuloImporter
{
    private PDO $pdo;
    private string $storageDir;

    public function __construct(PDO $pdo, ?string $storageDir = null)
    {
        $this->pdo = $pdo;
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/articulos/items');
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function import(): array
    {
        $files = glob($this->storageDir . '/*.json');
        if ($files === false) {
            throw new RuntimeException("Error al escanear directorio de artículos: {$this->storageDir}");
        }

        $stats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución relacional de categoria_id mediante categorias(legacy_source=\'json\', legacy_id)',
                'Conversión de cadenas vacías en sku, codigo_barras e imagen_principal a NULL para garantizar índices UNIQUE',
                'Omisión intencional de claves desnormalizadas/derivadas (categoria_nombre, codigo_categoria, tipo_legible)'
            ],
        ];

        // Cache de resolución de categorías por legacy_id
        $catStmt = $this->pdo->query("SELECT legacy_id, id FROM `categorias` WHERE `legacy_source` = 'json'");
        $categoriaMap = [];
        while ($row = $catStmt->fetch(PDO::FETCH_ASSOC)) {
            $categoriaMap[$row['legacy_id']] = (int)$row['id'];
        }

        $stmtCheck = $this->pdo->prepare("SELECT id FROM `articulos` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");

        $sqlInsert = "INSERT INTO `articulos` (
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
            'json',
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
            :created_at,
            :updated_at
        )";
        $stmtInsert = $this->pdo->prepare($sqlInsert);

        $sqlUpdate = "UPDATE `articulos` SET
            `codigo` = :codigo,
            `nombre` = :nombre,
            `descripcion` = :descripcion,
            `tipo_articulo` = :tipo_articulo,
            `categoria_id` = :categoria_id,
            `proveedor` = :proveedor,
            `linea` = :linea,
            `sku` = :sku,
            `codigo_barras` = :codigo_barras,
            `precio_publico` = :precio_publico,
            `precio_empresa` = :precio_empresa,
            `costo` = :costo,
            `unidad` = :unidad,
            `largo` = :largo,
            `ancho` = :ancho,
            `peso` = :peso,
            `detalle_tecnico` = :detalle_tecnico,
            `vendible` = :vendible,
            `controla_stock` = :controla_stock,
            `imagen_principal` = :imagen_principal,
            `actualizado_por` = :actualizado_por,
            `activo` = :activo,
            `updated_at` = :updated_at
        WHERE `id` = :id";
        $stmtUpdate = $this->pdo->prepare($sqlUpdate);

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                $stats['rechazados']++;
                continue;
            }

            $art = json_decode($content, true);
            if (!is_array($art) || empty($art['id']) || empty($art['codigo'])) {
                $stats['rechazados']++;
                continue;
            }

            $legacyId = (string)$art['id'];
            $codigo = trim((string)$art['codigo']);
            $nombre = !empty($art['nombre']) ? trim((string)$art['nombre']) : null;
            $descripcion = !empty($art['descripcion']) ? trim((string)$art['descripcion']) : ($nombre ?? $codigo);
            
            $rawTipo = $art['tipo_articulo'] ?? 'material_insumo';
            $tipoArticulo = in_array($rawTipo, ['material_insumo', 'producto_terminado', 'servicio'], true)
                ? $rawTipo
                : 'material_insumo';

            // Resolución relacional de categoría
            $catLegacyId = !empty($art['categoria_id']) ? trim((string)$art['categoria_id']) : null;
            $categoriaId = ($catLegacyId !== null && isset($categoriaMap[$catLegacyId]))
                ? $categoriaMap[$catLegacyId]
                : null;

            $proveedor = !empty($art['proveedor']) ? trim((string)$art['proveedor']) : null;
            $linea = !empty($art['linea']) ? trim((string)$art['linea']) : null;
            $sku = !empty($art['sku']) ? trim((string)$art['sku']) : null;
            $codigoBarras = !empty($art['codigo_barras']) ? trim((string)$art['codigo_barras']) : null;

            $precioPublico = isset($art['precio_publico']) ? (float)$art['precio_publico'] : 0.00;
            $precioEmpresa = isset($art['precio_empresa']) ? (float)$art['precio_empresa'] : 0.00;
            $costo = isset($art['costo']) ? (float)$art['costo'] : 0.00;
            $unidad = !empty($art['unidad']) ? trim((string)$art['unidad']) : 'u';

            $largo = is_numeric($art['largo'] ?? null) ? (float)$art['largo'] : null;
            $ancho = is_numeric($art['ancho'] ?? null) ? (float)$art['ancho'] : null;
            $peso = is_numeric($art['peso'] ?? null) ? (float)$art['peso'] : null;
            $detalleTecnico = !empty($art['detalle_tecnico']) ? trim((string)$art['detalle_tecnico']) : null;

            $vendible = (!isset($art['vendible']) || $art['vendible'] === 1 || $art['vendible'] === '1' || $art['vendible'] === true) ? 1 : 0;
            $controlaStock = (!empty($art['controla_stock']) && ($art['controla_stock'] === 1 || $art['controla_stock'] === '1' || $art['controla_stock'] === true)) ? 1 : 0;
            $imagenPrincipal = !empty($art['imagen_principal']) ? trim((string)$art['imagen_principal']) : null;
            $actualizadoPor = !empty($art['actualizado_por']) ? trim((string)$art['actualizado_por']) : 'sistema';
            $activo = (!empty($art['activo']) && ($art['activo'] === 1 || $art['activo'] === '1' || $art['activo'] === true)) ? 1 : 0;

            $createdAt = !empty($art['created_at']) ? (string)$art['created_at'] : date('Y-m-d H:i:s');
            $updatedAt = !empty($art['updated_at']) ? (string)$art['updated_at'] : (!empty($art['actualizado_el']) ? (string)$art['actualizado_el'] : date('Y-m-d H:i:s'));

            $stmtCheck->execute(['legacy_id' => $legacyId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $stmtUpdate->execute([
                    'id' => (int)$existingId,
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'tipo_articulo' => $tipoArticulo,
                    'categoria_id' => $categoriaId,
                    'proveedor' => $proveedor,
                    'linea' => $linea,
                    'sku' => $sku,
                    'codigo_barras' => $codigoBarras,
                    'precio_publico' => $precioPublico,
                    'precio_empresa' => $precioEmpresa,
                    'costo' => $costo,
                    'unidad' => $unidad,
                    'largo' => $largo,
                    'ancho' => $ancho,
                    'peso' => $peso,
                    'detalle_tecnico' => $detalleTecnico,
                    'vendible' => $vendible,
                    'controla_stock' => $controlaStock,
                    'imagen_principal' => $imagenPrincipal,
                    'actualizado_por' => $actualizadoPor,
                    'activo' => $activo,
                    'updated_at' => $updatedAt,
                ]);
                $stats['coincidencias']++;
            } else {
                $stmtInsert->execute([
                    'legacy_id' => $legacyId,
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'tipo_articulo' => $tipoArticulo,
                    'categoria_id' => $categoriaId,
                    'proveedor' => $proveedor,
                    'linea' => $linea,
                    'sku' => $sku,
                    'codigo_barras' => $codigoBarras,
                    'precio_publico' => $precioPublico,
                    'precio_empresa' => $precioEmpresa,
                    'costo' => $costo,
                    'unidad' => $unidad,
                    'largo' => $largo,
                    'ancho' => $ancho,
                    'peso' => $peso,
                    'detalle_tecnico' => $detalleTecnico,
                    'vendible' => $vendible,
                    'controla_stock' => $controlaStock,
                    'imagen_principal' => $imagenPrincipal,
                    'actualizado_por' => $actualizadoPor,
                    'activo' => $activo,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
                $stats['importados']++;
            }
        }

        return $stats;
    }
}
