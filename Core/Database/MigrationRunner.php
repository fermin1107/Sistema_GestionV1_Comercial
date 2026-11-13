<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use RuntimeException;

/**
 * MigrationRunner
 *
 * Motor central de migraciones versionadas de Sistema_GestionV1.
 *
 * Principios:
 * - `schema_migrations` es infraestructura interna inmutable (no es una migración regular).
 * - Control de integridad criptográfica mediante checksum SHA-256 (CHAR(64)).
 * - Detección estricta de alteraciones posteriores en archivos de migración ya aplicados.
 * - Detección de archivos de migración aplicados que fueron eliminados o renombrados.
 * - Agrupamiento de corridas por lote (`batch`) para rollback ordenado sin tocar la tabla técnica.
 */
class MigrationRunner
{
    private PDO $pdo;
    private string $migrationsPath;

    public function __construct(?PDO $pdo = null, ?string $migrationsPath = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->migrationsPath = $migrationsPath ?? (dirname(__DIR__, 2) . '/database/migrations');
    }

    /**
     * Bootstrap interno de la tabla técnica `schema_migrations`.
     */
    public function ensureMigrationsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `schema_migrations` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `migration` VARCHAR(255) NOT NULL,
            `batch` INT UNSIGNED NOT NULL,
            `checksum` CHAR(64) NOT NULL,
            `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_schema_migrations_migration` (`migration`),
            KEY `idx_schema_migrations_batch` (`batch`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $this->pdo->exec($sql);
    }

    /**
     * Obtiene el listado de migraciones ya aplicadas registradas en la base.
     *
     * @return array<string, array{batch: int, checksum: string, executed_at: string}>
     */
    public function getExecutedMigrations(): array
    {
        $this->ensureMigrationsTable();
        $stmt = $this->pdo->query("SELECT migration, batch, checksum, executed_at FROM `schema_migrations` ORDER BY id ASC");
        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[(string)$row['migration']] = [
                'batch' => (int)$row['batch'],
                'checksum' => (string)$row['checksum'],
                'executed_at' => (string)$row['executed_at'],
            ];
        }
        return $results;
    }

    /**
     * Obtiene todos los archivos de migración presentes en el directorio.
     *
     * @return array<string, string> Nombre del archivo (sin extensión) => Ruta absoluta
     */
    public function getAllMigrationFiles(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }

        $files = glob($this->migrationsPath . '/*.php');
        if ($files === false) {
            return [];
        }

        sort($files, SORT_NATURAL);

        $map = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            $map[$name] = $file;
        }

        return $map;
    }

    /**
     * Valida la integridad estricta de las migraciones históricas.
     *
     * Reglas:
     * 1. Ningún archivo ya ejecutado puede haber sido eliminado o renombrado.
     * 2. Ningún archivo ya ejecutado puede haber tenido alteraciones en su contenido (SHA-256 idéntico).
     *
     * @throws RuntimeException Si se detecta desvío de integridad (drift).
     */
    public function validateIntegrity(): void
    {
        $executed = $this->getExecutedMigrations();
        $files = $this->getAllMigrationFiles();

        foreach ($executed as $name => $meta) {
            if (!isset($files[$name])) {
                throw new RuntimeException(
                    "Error de integridad: La migración aplicada [{$name}] no existe en disco. El archivo fue eliminado o renombrado."
                );
            }

            $content = (string)file_get_contents($files[$name]);
            $currentChecksum = hash('sha256', $content);
            if ($currentChecksum !== $meta['checksum']) {
                $normalizedChecksum = hash('sha256', str_replace("\r\n", "\n", $content));
                if ($normalizedChecksum !== $meta['checksum']) {
                    throw new RuntimeException(
                        "Error de integridad: La migración aplicada [{$name}] fue modificada en disco después de haber sido aplicada en la base de datos.\n" .
                        "  Checksum esperado (DB):   {$meta['checksum']}\n" .
                        "  Checksum actual (Disco): {$currentChecksum}"
                    );
                }
            }
        }
    }

    /**
     * Obtiene las migraciones pendientes garantizando previamente la integridad histórica.
     *
     * @return array<string, string>
     */
    public function getPendingMigrations(): array
    {
        $this->validateIntegrity();

        $executed = $this->getExecutedMigrations();
        $all = $this->getAllMigrationFiles();

        $pending = [];
        foreach ($all as $name => $path) {
            if (!isset($executed[$name])) {
                $pending[$name] = $path;
            }
        }

        return $pending;
    }

    /**
     * Ejecuta todas las migraciones pendientes en un nuevo lote (batch).
     *
     * @param (callable(string, PDO): void)|null $onMigrationApplied Hook invocado tras aplicar cada migración individual
     * @return array<int, string> Nombres de las migraciones ejecutadas
     */
    public function migrate(?callable $onMigrationApplied = null): array
    {
        $this->ensureMigrationsTable();
        $pending = $this->getPendingMigrations();

        if (empty($pending)) {
            return [];
        }

        // Determinar el próximo número de lote
        $batchStmt = $this->pdo->query("SELECT COALESCE(MAX(batch), 0) + 1 AS next_batch FROM `schema_migrations`");
        $nextBatch = (int)$batchStmt->fetchColumn();

        $executedNow = [];
        $insertStmt = $this->pdo->prepare(
            "INSERT INTO `schema_migrations` (`migration`, `batch`, `checksum`) VALUES (:migration, :batch, :checksum)"
        );

        foreach ($pending as $name => $path) {
            $checksum = hash_file('sha256', $path);
            if ($checksum === false) {
                throw new RuntimeException("No se pudo calcular el checksum SHA-256 para el archivo [{$path}].");
            }

            $migrationInstance = require $path;

            if (!$migrationInstance instanceof MigrationInterface) {
                throw new RuntimeException("El archivo de migración [{$name}] debe retornar una instancia de " . MigrationInterface::class);
            }

            // Ejecución de la migración
            $migrationInstance->up($this->pdo);

            // Registro en la tabla de control
            $insertStmt->execute([
                ':migration' => $name,
                ':batch' => $nextBatch,
                ':checksum' => $checksum,
            ]);

            $executedNow[] = $name;

            if ($onMigrationApplied !== null) {
                $onMigrationApplied($name, $this->pdo);
            }
        }

        return $executedNow;
    }

    /**
     * Revierte el último lote (batch) de migraciones.
     *
     * Nota: La tabla `schema_migrations` nunca se elimina ni se altera más allá de
     * purgar los registros del lote revertido.
     *
     * @return array<int, string> Nombres de las migraciones revertidas
     */
    public function rollback(): array
    {
        $this->ensureMigrationsTable();

        $batchStmt = $this->pdo->query("SELECT MAX(batch) FROM `schema_migrations`");
        $lastBatch = $batchStmt->fetchColumn();

        if (!$lastBatch) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT migration FROM `schema_migrations` WHERE batch = :batch ORDER BY id DESC");
        $stmt->execute([':batch' => $lastBatch]);
        $migrationsToRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $allFiles = $this->getAllMigrationFiles();
        $deleteStmt = $this->pdo->prepare("DELETE FROM `schema_migrations` WHERE migration = :migration");
        $rolledBack = [];

        foreach ($migrationsToRollback as $name) {
            if (!isset($allFiles[$name])) {
                throw new RuntimeException("Archivo de migración no encontrado en disco para revertir: [{$name}]");
            }

            $path = $allFiles[$name];
            $migrationInstance = require $path;

            if (!$migrationInstance instanceof MigrationInterface) {
                throw new RuntimeException("El archivo de migración [{$name}] debe retornar una instancia de " . MigrationInterface::class);
            }

            $migrationInstance->down($this->pdo);
            $deleteStmt->execute([':migration' => $name]);
            $rolledBack[] = $name;
        }

        return $rolledBack;
    }

    /**
     * Retorna el estado detallado de todas las migraciones conocidas en disco o registradas en BD.
     *
     * @return array<int, array{name: string, status: string, batch: int|null, checksum: string|null, integrity: string, executed_at: string|null}>
     */
    public function status(): array
    {
        $this->ensureMigrationsTable();
        $executed = $this->getExecutedMigrations();
        $files = $this->getAllMigrationFiles();

        $allNames = array_unique(array_merge(array_keys($files), array_keys($executed)));
        sort($allNames, SORT_NATURAL);

        $statusList = [];
        foreach ($allNames as $name) {
            $isExecuted = isset($executed[$name]);
            $fileExists = isset($files[$name]);

            $dbChecksum = $isExecuted ? $executed[$name]['checksum'] : null;
            $diskChecksum = null;
            if ($fileExists) {
                $content = (string)file_get_contents($files[$name]);
                $diskChecksum = hash('sha256', $content);
                if ($isExecuted && $diskChecksum !== $dbChecksum) {
                    $normalizedChecksum = hash('sha256', str_replace("\r\n", "\n", $content));
                    if ($normalizedChecksum === $dbChecksum) {
                        $diskChecksum = $normalizedChecksum;
                    }
                }
            }

            $status = $isExecuted ? 'Aplicada' : 'Pendiente';
            $integrity = 'OK';

            if ($isExecuted && !$fileExists) {
                $integrity = 'DESAPARECIDA';
            } elseif ($isExecuted && $diskChecksum !== $dbChecksum) {
                $integrity = 'MODIFICADA';
            }

            $statusList[] = [
                'name' => $name,
                'status' => $status,
                'batch' => $isExecuted ? $executed[$name]['batch'] : null,
                'checksum' => $dbChecksum ?? $diskChecksum,
                'integrity' => $integrity,
                'executed_at' => $isExecuted ? $executed[$name]['executed_at'] : null,
            ];
        }

        return $statusList;
    }
}
