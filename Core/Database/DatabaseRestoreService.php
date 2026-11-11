<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use RuntimeException;
use Throwable;

/**
 * DatabaseRestoreService
 *
 * Servicio de restauración de respaldos SQL de emergencia para Sistema_GestionV1.
 *
 * Características de seguridad y compatibilidad:
 * - 100% independiente de mysql, mysqldump, exec(), shell_exec(), system() o proc_open().
 * - Ejecución pura en PHP vía PDO con streaming por lotes (bajo uso de memoria RAM).
 * - Validación estricta contra Directory Traversal (solo archivos .sql dentro de storage/backups/).
 * - Generación OBLIGATORIA de un respaldo preventivo de emergencia antes de aplicar cualquier cambio.
 * - Desactivación temporal de FOREIGN_KEY_CHECKS garantizando su reactivación en bloque finally.
 * - Detención inmediata ante cualquier fallo en una sentencia SQL.
 * - Registro de auditoría técnica en storage/logs/database_restore.log.
 */
class DatabaseRestoreService
{
    private PDO $pdo;
    private string $storageDir;
    private DatabaseBackupService $backupService;
    private string $logsDir;
    private string $logFile;

    public function __construct(
        ?PDO $pdo = null,
        ?string $storageDir = null,
        ?DatabaseBackupService $backupService = null,
        ?string $logsDir = null
    ) {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/backups');
        $this->backupService = $backupService ?? new DatabaseBackupService($this->pdo, $this->storageDir);
        $this->logsDir = $logsDir ?? (dirname(__DIR__, 2) . '/storage/logs');
        $this->logFile = $this->logsDir . '/database_restore.log';
    }

    /**
     * Asegura la existencia del directorio de logs y su archivo .htaccess de protección.
     */
    public function ensureLogsDirectory(): void
    {
        if (!is_dir($this->logsDir)) {
            if (!mkdir($this->logsDir, 0755, true) && !is_dir($this->logsDir)) {
                throw new RuntimeException("No se pudo crear el directorio de logs: {$this->logsDir}");
            }
        }

        $htaccess = $this->logsDir . '/.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "# Acceso web denegado por seguridad\nDeny from all\n");
        }
    }

    /**
     * Valida de forma estricta que el nombre de archivo pertenezca únicamente a storage/backups/
     * y sea un archivo .sql válido y existente.
     *
     * @param string $filename
     * @return string Ruta absoluta validada del archivo
     * @throws RuntimeException
     */
    public function validateBackupFilename(string $filename): string
    {
        $clean = trim($filename);

        if ($clean === '') {
            throw new RuntimeException("Debe especificar un archivo de respaldo.");
        }

        // 1. Prohibir traversal relativo o barras de directorio
        if (basename($clean) !== $clean || str_contains($clean, '/') || str_contains($clean, '\\') || str_contains($clean, '..')) {
            throw new RuntimeException("Nombre de archivo no válido o intento de navegación no permitida (Directory Traversal).");
        }

        // 2. Extensión estrictamente .sql
        if (!str_ends_with(strtolower($clean), '.sql')) {
            throw new RuntimeException("Solo se permite restaurar archivos con extensión .sql.");
        }

        // 3. Comprobar existencia física dentro del directorio de backups
        $fullPath = $this->storageDir . DIRECTORY_SEPARATOR . $clean;
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            throw new RuntimeException("El archivo de respaldo especificado no existe en el almacenamiento: {$clean}");
        }

        // 4. Validar ruta canónica real
        $realBackupDir = realpath($this->storageDir);
        $realFilePath = realpath($fullPath);

        if ($realBackupDir === false || $realFilePath === false || !str_starts_with($realFilePath, $realBackupDir)) {
            throw new RuntimeException("Acceso denegado: El archivo no se encuentra dentro del directorio autorizado de respaldos.");
        }

        return $realFilePath;
    }

    /**
     * Ejecuta el circuito completo de restauración de un respaldo SQL.
     *
     * Secuencia:
     * 1. Validar archivo.
     * 2. Crear respaldo de emergencia obligatorio (si falla, aborta sin tocar la base).
     * 3. Ejecutar sentencias SQL con streaming y control de foreign keys.
     * 4. Verificar conexión y tabla schema_migrations.
     * 5. Registrar log de auditoría.
     *
     * @param string $filename Nombre del archivo dentro de storage/backups/
     * @param string $adminUser Nombre o usuario del administrador que ejecuta la acción
     * @return array{success: bool, restored_file: string, emergency_backup: string, duration_seconds: float, statements_executed: int}
     * @throws RuntimeException
     */
    public function restore(string $filename, string $adminUser = 'admin'): array
    {
        $startTime = microtime(true);
        $validatedPath = $this->validateBackupFilename($filename);
        $safeFilename = basename($validatedPath);

        // 1. Generación de Respaldo de Emergencia Obligatorio
        $dbnameStmt = $this->pdo->query('SELECT DATABASE()');
        $databaseName = (string)$dbnameStmt->fetchColumn();
        $emergencyFilename = "backup_pre_restore_{$databaseName}_" . date('Ymd_His') . ".sql";

        try {
            $emergencyPath = $this->backupService->createBackup($emergencyFilename);
            $emergencyName = basename($emergencyPath);
        } catch (Throwable $e) {
            $this->writeLog($adminUser, $safeFilename, 'NO_GENERADO', 'ERROR', 0.0, "Fallo al crear respaldo preventivo de emergencia: " . $e->getMessage());
            throw new RuntimeException("No se pudo iniciar la restauración: Falló la creación del respaldo preventivo de emergencia obligatoria. Detalle: " . $e->getMessage(), 0, $e);
        }

        // 2. Ejecutar restauración SQL
        $statementsCount = 0;
        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(300);
            }

            $statementsCount = $this->executeSqlFile($validatedPath);

            // 3. Verificaciones de integridad post-restauración
            $pingOk = (bool)$this->pdo->query('SELECT 1')->fetchColumn();
            if (!$pingOk) {
                throw new RuntimeException("La base de datos no responde tras la restauración.");
            }

            // Comprobar existencia de schema_migrations
            $hasSchemaMigrations = (bool)$this->pdo->query("SHOW TABLES LIKE 'schema_migrations'")->fetchColumn();
            if (!$hasSchemaMigrations) {
                throw new RuntimeException("El respaldo restaurado no contiene la tabla técnica 'schema_migrations'.");
            }

            // Validar que el runner pueda inicializar su estado sin excepciones críticas
            $runner = new MigrationRunner($this->pdo);
            $runner->getExecutedMigrations();

            $duration = round(microtime(true) - $startTime, 2);
            $this->writeLog($adminUser, $safeFilename, $emergencyName, 'OK', $duration, "Restauración exitosa ({$statementsCount} sentencias ejecutadas).");

            return [
                'success'             => true,
                'restored_file'       => $safeFilename,
                'emergency_backup'    => $emergencyName,
                'duration_seconds'    => $duration,
                'statements_executed' => $statementsCount,
            ];

        } catch (Throwable $e) {
            $duration = round(microtime(true) - $startTime, 2);
            $errorMsg = "Fallo durante la restauración del respaldo [{$safeFilename}]: " . $e->getMessage();
            $this->writeLog($adminUser, $safeFilename, $emergencyName, 'ERROR', $duration, $errorMsg);

            throw new RuntimeException($errorMsg . " (El estado previo fue resguardado en {$emergencyName})", 0, $e);
        }
    }

    /**
     * Parsea y ejecuta de forma segura el archivo SQL en streaming, respetando comillas,
     * escapes y delimitadores sin cargar todo el archivo en memoria.
     *
     * @param string $filepath
     * @return int Cantidad de sentencias ejecutadas
     */
    private function executeSqlFile(string $filepath): int
    {
        $fp = fopen($filepath, 'rb');
        if ($fp === false) {
            throw new RuntimeException("No se pudo abrir el archivo para lectura: {$filepath}");
        }

        $statementsCount = 0;
        $buffer = '';
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $isEscaped = false;

        // Desactivar temporalmente FOREIGN_KEY_CHECKS durante la restauración
        $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

        try {
            while (!feof($fp)) {
                $chunk = fread($fp, 65536);
                if ($chunk === false || $chunk === '') {
                    break;
                }

                $len = strlen($chunk);
                for ($i = 0; $i < $len; $i++) {
                    $char = $chunk[$i];

                    if ($isEscaped) {
                        $buffer .= $char;
                        $isEscaped = false;
                        continue;
                    }

                    if ($char === '\\') {
                        $buffer .= $char;
                        $isEscaped = true;
                        continue;
                    }

                    if ($char === "'" && !$inDoubleQuote) {
                        $inSingleQuote = !$inSingleQuote;
                        $buffer .= $char;
                        continue;
                    }

                    if ($char === '"' && !$inSingleQuote) {
                        $inDoubleQuote = !$inDoubleQuote;
                        $buffer .= $char;
                        continue;
                    }

                    if ($char === ';' && !$inSingleQuote && !$inDoubleQuote) {
                        $stmt = trim($buffer);
                        $buffer = '';

                        $cleanStmt = $this->stripComments($stmt);
                        if ($cleanStmt !== '') {
                            $this->pdo->exec($cleanStmt);
                            $statementsCount++;
                        }
                        continue;
                    }

                    $buffer .= $char;
                }
            }

            // Procesar cualquier residuo final
            $trailing = trim($buffer);
            if ($trailing !== '') {
                $cleanTrailing = $this->stripComments($trailing);
                if ($cleanTrailing !== '') {
                    $this->pdo->exec($cleanTrailing);
                    $statementsCount++;
                }
            }
        } finally {
            fclose($fp);

            // Garantizar SIEMPRE la reactivación de FOREIGN_KEY_CHECKS
            try {
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            } catch (Throwable) {
                // Silenciar en caso de desconexión forzada
            }
        }

        return $statementsCount;
    }

    /**
     * Limpia comentarios SQL (-- o #) que no estén dentro de literales de cadena.
     */
    private function stripComments(string $sql): string
    {
        $lines = explode("\n", $sql);
        $cleanLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                continue;
            }
            $cleanLines[] = $line;
        }

        return trim(implode("\n", $cleanLines));
    }

    /**
     * Escribe una línea de auditoría en el archivo de log.
     */
    private function writeLog(
        string $adminUser,
        string $selectedBackup,
        string $emergencyBackup,
        string $result,
        float $duration,
        string $detail
    ): void {
        try {
            $this->ensureLogsDirectory();
            $timestamp = date('Y-m-d H:i:s');
            $logLine = sprintf(
                "[%s] Admin: %s | Backup: %s | Emergencia: %s | Duracion: %.2fs | Resultado: %s | Detalle: %s%s",
                $timestamp,
                $adminUser,
                $selectedBackup,
                $emergencyBackup,
                $duration,
                $result,
                $detail,
                PHP_EOL
            );
            @file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // No interrumpir la aplicación si falla el log
        }
    }

    /**
     * Retorna las últimas entradas del archivo de log de restauraciones.
     *
     * @param int $maxLines
     * @return array<int, string>
     */
    public function getLogEntries(int $maxLines = 50): array
    {
        if (!file_exists($this->logFile)) {
            return [];
        }

        $content = @file_get_contents($this->logFile);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $lines = array_filter(explode(PHP_EOL, trim($content)));
        $reversed = array_reverse($lines);

        return array_slice($reversed, 0, $maxLines);
    }
}
