<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * CategoriaImporter
 *
 * Importa las categorías desde `storage/categorias/*.json` hacia la tabla `categorias`.
 * Preserva: legacy_source ('json'), legacy_id, nombre, activo, created_at, updated_at.
 */
class CategoriaImporter
{
    private PDO $pdo;
    private string $storageDir;

    public function __construct(PDO $pdo, ?string $storageDir = null)
    {
        $this->pdo = $pdo;
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/categorias');
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function import(): array
    {
        $files = glob($this->storageDir . '/*.json');
        if ($files === false) {
            throw new RuntimeException("Error al escanear directorio de categorías: {$this->storageDir}");
        }

        $stats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Normalización de booleano/cadena en campo activo (1/0)'
            ],
        ];

        $stmtCheck = $this->pdo->prepare("SELECT id FROM `categorias` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");
        
        $sqlInsert = "INSERT INTO `categorias` (
            `legacy_source`,
            `legacy_id`,
            `nombre`,
            `activo`,
            `created_at`,
            `updated_at`
        ) VALUES (
            'json',
            :legacy_id,
            :nombre,
            :activo,
            :created_at,
            :updated_at
        )";
        $stmtInsert = $this->pdo->prepare($sqlInsert);

        $sqlUpdate = "UPDATE `categorias` SET
            `nombre` = :nombre,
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

            $cat = json_decode($content, true);
            if (!is_array($cat) || empty($cat['id']) || empty($cat['nombre'])) {
                $stats['rechazados']++;
                continue;
            }

            $legacyId = (string)$cat['id'];
            $nombre = trim((string)$cat['nombre']);
            $activo = empty($cat['activo']) ? 0 : 1;
            $createdAt = !empty($cat['created_at']) ? (string)$cat['created_at'] : date('Y-m-d H:i:s');
            $updatedAt = !empty($cat['updated_at']) ? (string)$cat['updated_at'] : date('Y-m-d H:i:s');

            $stmtCheck->execute(['legacy_id' => $legacyId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $stmtUpdate->execute([
                    'id' => (int)$existingId,
                    'nombre' => $nombre,
                    'activo' => $activo,
                    'updated_at' => $updatedAt,
                ]);
                $stats['coincidencias']++;
            } else {
                $stmtInsert->execute([
                    'legacy_id' => $legacyId,
                    'nombre' => $nombre,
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
