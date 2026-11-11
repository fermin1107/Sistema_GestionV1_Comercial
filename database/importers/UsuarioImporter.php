<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * UsuarioImporter
 *
 * Importa los usuarios desde `storage/usuarios/*.json` hacia la tabla `usuarios`.
 * Preserva: legacy_source ('json'), legacy_id, usuario, nombre, password_hash, rol ('admin', 'operador'), activo, timestamps.
 */
class UsuarioImporter
{
    private PDO $pdo;
    private string $storageDir;

    public function __construct(PDO $pdo, ?string $storageDir = null)
    {
        $this->pdo = $pdo;
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/usuarios');
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function import(): array
    {
        $files = glob($this->storageDir . '/*.json');
        if ($files === false) {
            throw new RuntimeException("Error al escanear directorio de usuarios: {$this->storageDir}");
        }

        $stats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Normalización de timestamps ISO 8601 a formato MySQL TIMESTAMP (Y-m-d H:i:s)',
                'Preservación exacta de roles reales (admin, operador)'
            ],
        ];

        $stmtCheck = $this->pdo->prepare("SELECT id FROM `usuarios` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");

        $sqlInsert = "INSERT INTO `usuarios` (
            `legacy_source`,
            `legacy_id`,
            `nombre`,
            `usuario`,
            `password_hash`,
            `rol`,
            `activo`,
            `created_at`,
            `updated_at`
        ) VALUES (
            'json',
            :legacy_id,
            :nombre,
            :usuario,
            :password_hash,
            :rol,
            :activo,
            :created_at,
            :updated_at
        )";
        $stmtInsert = $this->pdo->prepare($sqlInsert);

        $sqlUpdate = "UPDATE `usuarios` SET
            `nombre` = :nombre,
            `usuario` = :usuario,
            `password_hash` = :password_hash,
            `rol` = :rol,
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

            $u = json_decode($content, true);
            if (!is_array($u) || empty($u['id']) || empty($u['usuario']) || empty($u['nombre'])) {
                $stats['rechazados']++;
                continue;
            }

            $legacyId = (string)$u['id'];
            $nombre = trim((string)$u['nombre']);
            $usuario = trim((string)$u['usuario']);
            $passwordHash = (string)$u['password_hash'];
            $rol = in_array($u['rol'] ?? '', ['admin', 'operador'], true) ? (string)$u['rol'] : 'operador';
            $activo = empty($u['activo']) ? 0 : 1;
            
            $createdAt = !empty($u['creado_en']) ? date('Y-m-d H:i:s', strtotime((string)$u['creado_en'])) : date('Y-m-d H:i:s');
            $updatedAt = !empty($u['actualizado_en']) ? date('Y-m-d H:i:s', strtotime((string)$u['actualizado_en'])) : date('Y-m-d H:i:s');

            $stmtCheck->execute(['legacy_id' => $legacyId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $stmtUpdate->execute([
                    'id' => (int)$existingId,
                    'nombre' => $nombre,
                    'usuario' => $usuario,
                    'password_hash' => $passwordHash,
                    'rol' => $rol,
                    'activo' => $activo,
                    'updated_at' => $updatedAt,
                ]);
                $stats['coincidencias']++;
            } else {
                $stmtInsert->execute([
                    'legacy_id' => $legacyId,
                    'nombre' => $nombre,
                    'usuario' => $usuario,
                    'password_hash' => $passwordHash,
                    'rol' => $rol,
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
