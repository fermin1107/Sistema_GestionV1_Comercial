<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use RuntimeException;

/**
 * DatabaseBackupService
 *
 * Generador autónomo y seguro de respaldos de base de datos MySQL en PHP puro (vía PDO).
 *
 * Características:
 * - 100% independiente de mysqldump, exec(), system() o shell_exec() (ideal para hosting compartido).
 * - Genera archivos .sql estructurados con deshabilitación temporal de FOREIGN_KEY_CHECKS.
 * - Inserción paginada por lotes (streaming/batching) para mínimo uso de memoria RAM.
 * - Almacenamiento seguro en storage/backups/ con protección .htaccess.
 */
class DatabaseBackupService
{
    private PDO $pdo;
    private string $storageDir;

    public function __construct(?PDO $pdo = null, ?string $storageDir = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/backups');
    }

    /**
     * Asegura la existencia del directorio de respaldos y su archivo de protección .htaccess.
     */
    public function ensureStorageDirectory(): void
    {
        if (!is_dir($this->storageDir)) {
            if (!mkdir($this->storageDir, 0755, true) && !is_dir($this->storageDir)) {
                throw new RuntimeException("No se pudo crear el directorio de respaldos: {$this->storageDir}");
            }
        }

        $htaccess = $this->storageDir . '/.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "# Acceso web denegado por seguridad\nDeny from all\n");
        }
    }

    /**
     * Genera un respaldo completo de la base de datos MySQL en formato SQL plano.
     *
     * @param string|null $customFilename Nombre de archivo opcional (sin ruta)
     * @return string Ruta absoluta del archivo de respaldo generado
     */
    public function createBackup(?string $customFilename = null): string
    {
        $this->ensureStorageDirectory();

        $dbnameStmt = $this->pdo->query('SELECT DATABASE()');
        $databaseName = (string)$dbnameStmt->fetchColumn();

        $timestamp = date('Ymd_His');
        $filename = $customFilename ?: "backup_{$databaseName}_{$timestamp}.sql";
        $filepath = $this->storageDir . DIRECTORY_SEPARATOR . $filename;

        $fp = fopen($filepath, 'wb');
        if ($fp === false) {
            throw new RuntimeException("No se pudo abrir el archivo para escritura: {$filepath}");
        }

        try {
            // Cabecera institucional del dump SQL
            $header = "-- ========================================================\n"
                . "-- SISTEMA_GESTIONV1 - RESPALDO AUTOMÁTICO DE BASE DE DATOS\n"
                . "-- Base de datos: `{$databaseName}`\n"
                . "-- Generado el:   " . date('Y-m-d H:i:s') . "\n"
                . "-- Motor:         MySQL / MariaDB via PDO (PHP Dump Autónomo)\n"
                . "-- ========================================================\n\n"
                . "SET NAMES utf8mb4;\n"
                . "SET FOREIGN_KEY_CHECKS = 0;\n"
                . "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n"
                . "SET AUTOCOMMIT = 0;\n"
                . "START TRANSACTION;\n\n";
            fwrite($fp, $header);

            // Obtener todas las tablas
            $tablesStmt = $this->pdo->query('SHOW TABLES');
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $tableName = (string)$table;

                // Estructura de la tabla (CREATE TABLE)
                $createStmt = $this->pdo->query("SHOW CREATE TABLE `{$tableName}`");
                $createRow = $createStmt->fetch(PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? '';

                fwrite($fp, "-- --------------------------------------------------------\n");
                fwrite($fp, "-- Estructura para la tabla `{$tableName}`\n");
                fwrite($fp, "-- --------------------------------------------------------\n");
                fwrite($fp, "DROP TABLE IF EXISTS `{$tableName}`;\n");
                fwrite($fp, $createSql . ";\n\n");

                // Datos de la tabla en lotes
                $countStmt = $this->pdo->query("SELECT COUNT(*) FROM `{$tableName}`");
                $rowCount = (int)$countStmt->fetchColumn();

                if ($rowCount > 0) {
                    fwrite($fp, "-- Volcado de datos para la tabla `{$tableName}` ({$rowCount} filas)\n");

                    $selectStmt = $this->pdo->query("SELECT * FROM `{$tableName}`");
                    $batchSize = 100;
                    $currentBatch = [];

                    while ($row = $selectStmt->fetch(PDO::FETCH_ASSOC)) {
                        $escapedValues = [];
                        foreach ($row as $val) {
                            if ($val === null) {
                                $escapedValues[] = 'NULL';
                            } elseif (is_int($val) || is_float($val)) {
                                $escapedValues[] = (string)$val;
                            } else {
                                $escapedValues[] = $this->pdo->quote((string)$val);
                            }
                        }
                        $currentBatch[] = '(' . implode(', ', $escapedValues) . ')';

                        if (count($currentBatch) >= $batchSize) {
                            fwrite($fp, "INSERT INTO `{$tableName}` VALUES\n" . implode(",\n", $currentBatch) . ";\n");
                            $currentBatch = [];
                        }
                    }

                    if (!empty($currentBatch)) {
                        fwrite($fp, "INSERT INTO `{$tableName}` VALUES\n" . implode(",\n", $currentBatch) . ";\n\n");
                    } else {
                        fwrite($fp, "\n");
                    }
                }
            }

            // Pie y commit
            $footer = "COMMIT;\n"
                . "SET FOREIGN_KEY_CHECKS = 1;\n"
                . "-- Fin del respaldo\n";
            fwrite($fp, $footer);

        } finally {
            fclose($fp);
        }

        return $filepath;
    }

    /**
     * Lista todos los archivos de respaldo disponibles en storage/backups/.
     *
     * @return array<int, array{filename: string, path: string, size_bytes: int, size_formatted: string, created_at: string}>
     */
    public function listBackups(): array
    {
        $this->ensureStorageDirectory();

        $files = glob($this->storageDir . '/*.sql');
        if ($files === false || empty($files)) {
            return [];
        }

        $list = [];
        foreach ($files as $file) {
            $size = (int)filesize($file);
            $mtime = filemtime($file);

            $list[] = [
                'filename' => basename($file),
                'path' => $file,
                'size_bytes' => $size,
                'size_formatted' => $this->formatBytes($size),
                'created_at' => date('Y-m-d H:i:s', $mtime ?: time()),
                'timestamp' => $mtime ?: 0,
            ];
        }

        // Ordenar del más reciente al más antiguo
        usort($list, static fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return array_map(static function ($item) {
            unset($item['timestamp']);
            return $item;
        }, $list);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }
}
